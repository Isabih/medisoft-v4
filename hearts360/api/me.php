<?php
/**
 * GET api/me.php - who is signed in. Always 200; nulls when signed out, so the
 * UI can learn the login state (every other endpoint answers 401 code:auth).
 *
 * Identity is Medisoft's PHP session, hydrated from the host users table by
 * current_user() (includes/auth.php). No module token exists any more.
 */
define('NCD_PUBLIC_ENDPOINT', true);
require_once __DIR__ . '/../includes/bootstrap.php';

safe_endpoint(function (): void {
    require_method(['GET']);
    $u = current_user();

    /* The facility this install runs in: the Medisoft `address` table (the one row Medisoft itself prints on its
       forms), not a name typed into the pages. `hc` is the health centre, `hospital` the district hospital it reports
       to. Signed-in users only; a signed-out caller learns nothing about the facility. */
    $facility = null;
    if ($u) {
        try {
            $a = run_select('SELECT province, district, hospital, hc, fosaid FROM ' . MEDISOFT_DB . '.address ORDER BY address_id ASC LIMIT 1');
            if (!empty($a[0])) {
                $hc = trim((string) ($a[0]['hc'] ?? ''));
                $hospital = trim((string) ($a[0]['hospital'] ?? ''));
                $facility = [
                    'name'     => $hc !== '' ? $hc : $hospital,
                    'hospital' => $hospital,
                    'district' => trim((string) ($a[0]['district'] ?? '')),
                    'province' => trim((string) ($a[0]['province'] ?? '')),
                    'fosaid'   => trim((string) ($a[0]['fosaid'] ?? '')),
                ];
            }
        } catch (Throwable $e) { $facility = null; }
    }

    json_response(['ok' => true, 'data' => [
        'name'            => $u['full_name'] ?? null,
        'post'            => $u['post'] ?? null,
        'user_id'         => $u['id'] ?? null,
        'username'        => $u['username'] ?? null,
        'education_level' => $u['education_level'] ?? null,
        'role'            => $u['role'] ?? null,
        'display_role'    => $u['display_role'] ?? null,
        'source'          => $u ? 'medisoft' : null,
        'facility'        => $facility,
    ]]);
}, 'me');
