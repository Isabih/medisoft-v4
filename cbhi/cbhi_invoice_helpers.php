<?php

function cbhi_invoice_facility()
{
    return [
        'name' => 'Kinyinya',
        'fosa' => '20111010',
        'type' => 'Health Center',
        'category' => 'Non-Medicalise',
        'bank' => 'BPR',
        'account_name' => 'CENTRE DE SANTE KINYINYA',
        'account_number' => '401103397810123',
        'address' => 'KIGALI CITY, GASABO, KINYINYA, TABA, MURAMA'
    ];
}

function cbhi_approval_note_text()
{
    $fullName = trim((string)($_SESSION['name'] ?? ''));
    if ($fullName === '') {
        $fullName = trim((string)($_SESSION['valid_user'] ?? 'System User'));
    }

    $facility = cbhi_invoice_facility();
    $facilityName = trim((string)($facility['name'] ?? ''));
    $facilityType = trim((string)($facility['type'] ?? ''));
    if ($facilityName === '') {
        $facilityName = $facilityType !== '' ? $facilityType : 'Health Center';
    } elseif ($facilityType !== '' && stripos($facilityName, $facilityType) === false) {
        $facilityName = trim($facilityName . ' ' . $facilityType);
    }

    return "Done by : $fullName at $facilityName, on " . date('j F Y');
}

function cbhi_verification_note_for_status($status, $note)
{
    $note = trim((string)$note);
    if ((int)$status === 1 && ($note === '' || strcasecmp($note, 'Approved from CBHI command center') === 0 || strcasecmp($note, 'Approved from list') === 0)) {
        return cbhi_approval_note_text();
    }

    return $note;
}

function cbhi_invoice_amount($amount)
{
    $amount = (float)$amount;
    $decimals = abs($amount - round($amount)) > 0.004 ? 2 : 0;
    return number_format($amount, $decimals);
}

function cbhi_invoice_rows($link, $sql)
{
    $res = mysqli_query($link, $sql);
    if (!$res) {
        throw new Exception(mysqli_error($link));
    }

    $rows = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $rows[] = $row;
    }
    return $rows;
}

function cbhi_invoice_one($link, $sql)
{
    $rows = cbhi_invoice_rows($link, $sql);
    return $rows[0] ?? [];
}

function cbhi_invoice_data($link, $start_date, $end_date)
{
    $start = mysqli_real_escape_string($link, $start_date);
    $end = mysqli_real_escape_string($link, $end_date);
    $where = "o.date BETWEEN '$start' AND '$end' AND o.deleted = 0 AND o.insured = 1";

    $summary = cbhi_invoice_one($link, "SELECT
            COUNT(DISTINCT o.client_id) AS total_patients,
            COUNT(DISTINCT CONCAT(o.client_id, '-', o.date)) AS total_claims,
            COALESCE(SUM(o.quantity * o.unityp), 0) AS subtotal
        FROM orders o
        WHERE $where");

    $category_rows = cbhi_invoice_rows($link, "SELECT
            CASE
                WHEN o.type = 'consultation' THEN 'Consultations'
                WHEN o.type = 'laboratoire' THEN 'Laboratory test'
                WHEN o.type IN ('imagerie', 'imaging', 'radiologie', 'radiology') THEN 'Medical imaging'
                WHEN o.type = 'hospitalisation' THEN 'Hospitalisation'
                WHEN o.type = 'soins' THEN 'Procedure'
                WHEN o.type = 'ambulance' THEN 'Ambulance'
                WHEN o.type = 'med' THEN 'Medicine'
                WHEN o.type = 'consommable' THEN 'Other consumables'
                ELSE 'Other services'
            END AS description,
            COALESCE(SUM(o.quantity * o.unityp), 0) AS amount
        FROM orders o
        WHERE $where
        GROUP BY description");

    $amounts = [];
    foreach ($category_rows as $row) {
        $amounts[$row['description']] = (float)$row['amount'];
    }

    $category_order = [
        'Consultations',
        'Laboratory test',
        'Medical imaging',
        'Hospitalisation',
        'Procedure',
        'Ambulance',
        'Medicine',
        'Other consumables'
    ];

    $items = [];
    $subtotal = 0;
    foreach ($category_order as $description) {
        $amount = $amounts[$description] ?? 0;
        $subtotal += $amount;
        $items[] = [
            'description' => $description,
            'amount' => $amount,
            'amount_label' => cbhi_invoice_amount($amount),
            'section' => 'category'
        ];
    }

    $copay = cbhi_invoice_one($link, "SELECT
            COALESCE(SUM(CASE
                WHEN UPPER(COALESCE(i.insurance, '')) = 'INDIGENT'
                     OR COALESCE(ip.categorie, 0) = 1
                THEN o.quantity * o.unityp
                ELSE 0
            END), 0) AS indigent_copay,
            COALESCE(SUM(CASE
                WHEN UPPER(COALESCE(i.insurance, '')) = 'INDIGENT'
                     OR COALESCE(ip.categorie, 0) = 1
                THEN 0
                ELSE o.quantity * o.unityp
            END), 0) AS patient_copay
        FROM orders o
        LEFT JOIN patients p ON p.patient_id = o.client_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        WHERE o.date BETWEEN '$start' AND '$end'
          AND o.deleted = 0
          AND o.type = 'TM'");

    $patient_copay = (float)($copay['patient_copay'] ?? 0);
    $indigent_copay = (float)($copay['indigent_copay'] ?? 0);
    $total_copay = $patient_copay + $indigent_copay;
    $tax = 0;
    $total_billed = $subtotal;
    $rssb_total = max(0, $total_billed - $patient_copay);

    $total_rows = [
        ['description' => 'Patient co-payment', 'amount' => $patient_copay, 'currency' => true],
        ['description' => 'Indigent co-payment', 'amount' => $indigent_copay, 'currency' => true],
        ['description' => 'Total co-pay', 'amount' => $total_copay, 'currency' => true],
        ['description' => 'Tax', 'amount' => $tax, 'currency' => true],
        ['description' => 'Total billed amount (100%)', 'amount' => $total_billed, 'currency' => false],
        ['description' => 'Total Amount billed to RSSB', 'amount' => $rssb_total, 'currency' => true, 'emphasis' => true]
    ];

    foreach ($total_rows as $row) {
        $label = cbhi_invoice_amount($row['amount']);
        if (!empty($row['currency'])) {
            $label .= ' RWF';
        }
        $items[] = [
            'description' => $row['description'],
            'amount' => $row['amount'],
            'amount_label' => $label,
            'emphasis' => !empty($row['emphasis']),
            'section' => !empty($row['emphasis']) ? 'total' : 'summary'
        ];
    }

    return [
        'facility' => cbhi_invoice_facility(),
        'invoice_date' => date('Y/m/d'),
        'period' => date('Y/m', strtotime($start)),
        'status' => 'Payment initiated',
        'summary' => [
            'total_patients' => (int)($summary['total_patients'] ?? 0),
            'total_claims' => (int)($summary['total_claims'] ?? 0),
            'total_amount' => $rssb_total,
            'subtotal' => $subtotal,
            'patient_copay' => $patient_copay,
            'indigent_copay' => $indigent_copay,
            'total_copay' => $total_copay,
            'tax' => $tax,
            'total_billed' => $total_billed,
            'rssb_total' => $rssb_total
        ],
        'categories' => array_slice($items, 0, count($category_order)),
        'items' => $items
    ];
}
