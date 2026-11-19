<?php
// Excel report for PCMI data based on the specified filters (age range and date range).

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../models/reports/ClientpcmiReportModel.php';
require_once __DIR__ . '/../controllers/reports/ClientpcmiReportController.php';

$db = (new Database())->connect();
$model = new ClientpcmiReportModel($db);
$controller = new ClientpcmiReportController($model);

$response = $controller->index(
    $_GET['color'] ?? null,
    $_GET['date_from'] ?? null,
    $_GET['date_to'] ?? null
);

if (!$response['success']) {
    http_response_code(422);
    echo $response['message'];
    exit;
}

$color = $response['filters']['color'];
$dateFrom = $response['filters']['date_from'];
$dateTo = $response['filters']['date_to'];
$data = $response['data'];

$label = match ($color) {
    'white' => 'PCMI | 2 Months - 5 Years',
    'red' => 'PCMI | 7 Days - 2 Months',
    'yellow' => 'PCMI | 0 - 7 Days',
    default => $color,
};

$filename = "pcmi_report_{$color}_{$dateFrom}_to_{$dateTo}.xls";

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

echo '<table border="1">';
echo '<tr><th colspan="' . ($color === 'white' ? 25 : 24) . '">' . e($label . ' | From ' . $dateFrom . ' To ' . $dateTo) . '</th></tr>';
echo '<tr>';
echo '<th>No</th><th>CID</th><th>Beneficiary</th><th>District</th><th>Sector</th><th>Cell</th><th>Village</th><th>Sex</th><th>D.O.B</th><th>Age</th><th>Z/HZ/HD</th><th>Outcome</th><th>Insurance</th><th>Date</th><th>Service</th><th>Temperature</th>';
if ($color === 'white') echo '<th>MUAC</th>';
echo '<th>Complaints</th><th>Diagnosis</th><th>Medicines</th><th>Exams</th><th>Acts</th><th>Température ≥37,5°C</th><th>New/Old Case</th><th>Consultant</th>';
echo '</tr>';

foreach ($data as $row) {
    echo '<tr>';
    echo '<td>' . e((string)$row['no']) . '</td>';
    echo '<td>' . e((string)$row['client_id']) . '</td>';
    echo '<td>' . e((string)$row['beneficiary']) . '</td>';
    echo '<td>' . e((string)$row['district']) . '</td>';
    echo '<td>' . e((string)$row['sector']) . '</td>';
    echo '<td>' . e((string)$row['cell']) . '</td>';
    echo '<td>' . e((string)$row['village']) . '</td>';
    echo '<td>' . e((string)$row['sex']) . '</td>';
    echo '<td>' . e((string)$row['dob']) . '</td>';
    echo '<td>' . e((string)$row['age_label']) . '</td>';
    echo '<td>' . e((string)$row['department']) . '</td>';
    echo '<td>' . e(implode(', ', $row['outcomes'] ?? [])) . '</td>';
    echo '<td>' . e((string)$row['insurance']) . '</td>';
    echo '<td>' . e((string)$row['date']) . '</td>';
    echo '<td>' . e((string)$row['service']) . '</td>';
    echo '<td>' . e(implode(', ', $row['temperature'] ?? [])) . '</td>';
    if ($color === 'white') {
        echo '<td>' . e(implode(', ', $row['muac'] ?? [])) . '</td>';
    }
    echo '<td>' . e(implode(', ', $row['complaints'] ?? [])) . '</td>';
    echo '<td>' . e(implode(', ', $row['diagnosis'] ?? [])) . '</td>';

    $meds = [];
    foreach (($row['medicines'] ?? []) as $m) {
        $meds[] = ($m['description'] ?? '') . ' (Qtty=' . ($m['quantity'] ?? '') . ')';
    }
    echo '<td>' . e(implode(' | ', $meds)) . '</td>';

    $exams = [];
    foreach (($row['exams'] ?? []) as $ex) {
        $exams[] = ($ex['exam'] ?? '') . ' - ' . ($ex['result'] ?? '');
    }
    echo '<td>' . e(implode(' | ', $exams)) . '</td>';

    $acts = [];
    foreach (($row['acts'] ?? []) as $a) {
        $acts[] = ($a['act'] ?? '') . ' (Qtty=' . ($a['quantity'] ?? '') . ')';
    }
    echo '<td>' . e(implode(' | ', $acts)) . '</td>';

    echo '<td>' . e((string)$row['fever_status']) . '</td>';
    echo '<td>' . e(implode(', ', $row['case_type'] ?? [])) . '</td>';
    echo '<td>' . e(implode(', ', $row['consultants'] ?? [])) . '</td>';
    echo '</tr>';
}
echo '</table>';