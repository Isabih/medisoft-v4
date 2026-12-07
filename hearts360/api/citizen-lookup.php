<?php
/* =============================================================================
   citizen-lookup.php — resolve a citizen from the national registry (HIE)
   -----------------------------------------------------------------------------
   Ported from medisoft/insurances/create_upids.php so Hearts360 uses the SAME
   registry call Medisoft already uses, instead of asking staff to retype names.

   A national ID encodes birth year and sex, nothing else — a person's names and
   their UPI exist only in the registry. So both are fetched, never derived.

     POST api/citizen-lookup.php   { "document_number": "1197...", "document_type": "NID" }
     GET  api/citizen-lookup.php?document_number=1197...

   Returns, on success:
     { ok: true, data: { upid, surname, post_names, full_name, sex,
                         date_of_birth, district, sector, cell, father_name,
                         document_type, document_number } }

   Credentials are NOT copied here: config/hie.php is loaded from the Medisoft
   install (with a Hearts360-local override if one exists), so the HIE username,
   password and URL stay in one place to rotate.
   ============================================================================= */
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

require_method(['GET', 'POST']);
safe_endpoint(function (): void {

    // ---- credentials ------------------------------------------------------
    // Local override first, then the sibling Medisoft install.
    $hieConfigs = [
        __DIR__ . '/../config/hie.php',
        __DIR__ . '/../../config/hie.php',            // module inside the Medisoft install, whatever it's named
    ];
    $hie_url = $hie_username = $hie_password = null;
    $loaded = false;
    foreach ($hieConfigs as $cfg) {
        if (is_file($cfg)) { require $cfg; $loaded = true; break; }
    }
    if (!$loaded || empty($hie_url) || empty($hie_username)) {
        json_error('HIE is not configured on this server (config/hie.php not found or incomplete).', 503);
    }

    // ---- input ------------------------------------------------------------
    $body   = ($_SERVER['REQUEST_METHOD'] === 'POST') ? request_json() : [];
    $docNum = trim((string) ($body['document_number'] ?? query_param('document_number', '')));
    $docType = strtoupper(trim((string) ($body['document_type'] ?? query_param('document_type', 'NID'))));
    if ($docType === '') { $docType = 'NID'; }

    if ($docType === 'NID' && !preg_match('/^\d{16}$/', $docNum)) {
        json_error('A National ID must be exactly 16 digits.', 422);
    }
    if ($docNum === '') { json_error('document_number is required', 422); }

    // ---- facility id, as Medisoft sends it --------------------------------
    $fid = run_select('SELECT fosaid FROM ' . MEDISOFT_DB . '.address WHERE address_id = 1 LIMIT 1');
    $fosaid = $fid[0]['fosaid'] ?? null;
    if (!$fosaid) { json_error('Facility FOSA id is not set (medisoft address.fosaid).', 503); }
    // FOUR digits, matching formatNumber() in medisoft/insurances/create_upids.php.
    // Padding to five made the registry answer HTTP 400.
    $fosaid = (string) (int) $fosaid;
    if (strlen($fosaid) < 4) { $fosaid = str_pad($fosaid, 4, '0', STR_PAD_LEFT); }

    // ---- call the registry ------------------------------------------------
    if ($docType === 'UPI') {
        $url = rtrim($hie_url, '/') . '/clientregistry/Patient?identifier=' . urlencode($docNum);
        $payload = null;
    } else {
        $url = rtrim($hie_url, '/') . '/api/v1/citizens/getCitizen';
        $payload = json_encode([
            'documentType'   => $docType,
            'documentNumber' => $docNum,
            'fosaid'         => $fosaid,
        ]);
    }

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, $hie_username . ':' . $hie_password);
    // Bounded, so a slow registry cannot hang the registration screen.
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    // The HIE gateway presents a self-signed certificate this host cannot verify -
    // same bypass the rest of Medisoft uses for internal HIE calls (fetch_citizen.php,
    // generate_imported_upids.php, FhirApi.php …). Without it every lookup fails.
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload),
        ]);
    }
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        json_error('Could not reach the registry. Check the internet connection and try again.', 504,
                   ['detail' => substr($curlErr, 0, 120)]);
    }
    if ($httpCode !== 200) {
        // Pass the registry's own reason through: a 400 means it refused the
        // payload, and its body says which field it disliked.
        $detail = is_string($response) ? substr(trim($response), 0, 300) : '';
        json_error('Registry returned HTTP ' . $httpCode . '. Check the ID and try again.', 502,
                   ['registry_status' => $httpCode, 'registry_body' => $detail, 'fosaid_sent' => $fosaid]);
    }

    $result = json_decode($response, true);
    if (!is_array($result)) { json_error('Registry returned an unreadable response.', 502); }

    // ---- normalise --------------------------------------------------------
    // NOTE: medisoft/insurances/create_upids.php reads the citizen into
    // $citizen but then echoes fields off an undefined $apiData, so its JSON
    // comes back with empty name/dob/upid. Fixed here by using one variable.
    $out = null;

    if ($docType === 'UPI') {
        $res = $result['entry'][0]['resource'] ?? null;
        if ($res) {
            $ids = [];
            foreach (($res['identifier'] ?? []) as $i) {
                if (isset($i['system'])) { $ids[$i['system']] = $i['value'] ?? null; }
            }
            $out = [
                'upid'            => $res['id'] ?? null,
                'surname'         => $res['name'][0]['family'] ?? '',
                'post_names'      => $res['name'][0]['given'][0] ?? '',
                'sex'             => $res['gender'] ?? '',
                'date_of_birth'   => $res['birthDate'] ?? '',
                'photo'           => (string) ($res['photo'][0]['data'] ?? ''),
                'district'        => $res['address'][0]['city'] ?? '',
                'sector'          => '',
                'cell'            => '',
                'father_name'     => '',
                'document_type'   => 'NID',
                'document_number' => $ids['NID'] ?? $docNum,
            ];
        }
    } elseif (($result['status'] ?? '') === 'ok' && !empty($result['data'])) {
        $c = $result['data'];
        // Explicit multi-format parse - strtotime() fails on DD/MM/YYYY and on
        // failure date('Y-m-d', false) silently yields 1970-01-01. Never emit an
        // epoch date: unparsable input passes through raw so callers can decide.
        $dob = '';
        $rawDob = trim((string) ($c['dateOfBirth'] ?? ''));
        if ($rawDob !== '') {
            $dob = null;
            if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $rawDob, $mm) && checkdate((int) $mm[2], (int) $mm[3], (int) $mm[1])) {
                $dob = sprintf('%04d-%02d-%02d', $mm[1], $mm[2], $mm[3]);                       // YYYY-MM-DD (ISO / FHIR birthDate)
            } elseif (preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/', $rawDob, $mm)) {
                // Rwanda uses day-first; try DD/MM/YYYY then MM/DD/YYYY
                if (checkdate((int) $mm[2], (int) $mm[1], (int) $mm[3]))      $dob = sprintf('%04d-%02d-%02d', $mm[3], $mm[2], $mm[1]);
                elseif (checkdate((int) $mm[1], (int) $mm[2], (int) $mm[3]))  $dob = sprintf('%04d-%02d-%02d', $mm[3], $mm[1], $mm[2]);
            } elseif (preg_match('/^\d{10,13}$/', $rawDob)) {
                $ts = (int) substr($rawDob, 0, 10);                                            // unix / ms timestamp
                $dob = date('Y-m-d', $ts);
            } else {
                $ts = strtotime($rawDob);                                                      // last resort, only if valid
                if ($ts !== false && $ts > 0) $dob = date('Y-m-d', $ts);
            }
            if ($dob === null) $dob = $rawDob;                                                 // unknown format: keep raw
        }
        $out = [
            'upid'            => $c['upi'] ?? null,
            'surname'         => $c['surName'] ?? '',
            'post_names'      => $c['postNames'] ?? '',
            'sex'             => $c['sex'] ?? '',
            'date_of_birth'   => $dob,
            'district'        => $c['domicileDistrict'] ?? '',
            'sector'          => $c['domicileSector'] ?? '',
            'cell'            => $c['domicileCell'] ?? '',
            'father_name'     => $c['fatherName'] ?? '',
            'photo'           => is_string($c['photo'] ?? null) ? $c['photo'] : '',
            'document_type'   => $docType,
            'document_number' => $c['documentNumber'] ?? $docNum,
        ];
    }

    if (!$out) {
        json_error('No citizen found for that ID. Check the number and try again.', 404);
    }

    $out['full_name'] = trim(trim((string) $out['surname']) . ' ' . trim((string) $out['post_names']));
    json_response(['ok' => true, 'data' => $out]);

}, 'citizen-lookup');
