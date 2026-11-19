<?php
declare(strict_types=1);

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

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PCMI Report Print</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        h2 { margin: 0 0 12px; text-align: center; }
        .range { margin-bottom: 12px; font-weight: bold; text-align: center; }
        table { width: 100%; border-collapse: collapse; font-size: 10px; }
        th, td { border: 1px solid #000; padding: 4px; vertical-align: top; }
        th { background: #ddd; }
        ul { margin: 0; padding-left: 15px; }
        .actions { margin-bottom: 16px; text-align: right; }
        .btn {
            display: inline-block; padding: 8px 12px; background: #b91c1c;
            color: white; text-decoration: none; border-radius: 6px;
        }
        @media print {
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button class="btn" onclick="window.print()">Save / Print as PDF</button>
    </div>

    <h2>PCMI Report</h2>
    <div class="range"><?php echo e($label . ' | From ' . $dateFrom . ' To ' . $dateTo); ?></div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>CID</th>
                <th>Beneficiary</th>
                <th>District</th>
                <th>Sector</th>
                <th>Cell</th>
                <th>Village</th>
                <th>Sex</th>
                <th>D.O.B</th>
                <th>Age</th>
                <th>Z/HZ/HD</th>
                <th>Outcome</th>
                <th>Insurance</th>
                <th>Date</th>
                <th>Service</th>
                <th>Temperature</th>
                <?php if ($color === 'white'): ?>
                    <th>MUAC</th>
                <?php endif; ?>
                <th>Complaints</th>
                <th>Diagnosis</th>
                <th>Medicines</th>
                <th>Exams</th>
                <th>Acts</th>
                <th>Temp ≥37.5°C</th>
                <th>New/Old Case</th>
                <th>Consultant</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($data as $row): ?>
            <tr>
                <td><?php echo e((string)$row['no']); ?></td>
                <td><?php echo e((string)$row['client_id']); ?></td>
                <td><?php echo e((string)$row['beneficiary']); ?></td>
                <td><?php echo e((string)$row['district']); ?></td>
                <td><?php echo e((string)$row['sector']); ?></td>
                <td><?php echo e((string)$row['cell']); ?></td>
                <td><?php echo e((string)$row['village']); ?></td>
                <td><?php echo e((string)$row['sex']); ?></td>
                <td><?php echo e((string)$row['dob']); ?></td>
                <td><?php echo e((string)$row['age_label']); ?></td>
                <td><?php echo e((string)$row['department']); ?></td>
                <td><?php echo e(implode(', ', $row['outcomes'] ?? [])); ?></td>
                <td><?php echo e((string)$row['insurance']); ?></td>
                <td><?php echo e((string)$row['date']); ?></td>
                <td><?php echo e((string)$row['service']); ?></td>
                <td><?php echo e(implode(', ', $row['temperature'] ?? [])); ?></td>
                <?php if ($color === 'white'): ?>
                    <td><?php echo e(implode(', ', $row['muac'] ?? [])); ?></td>
                <?php endif; ?>
                <td><?php echo e(implode(', ', $row['complaints'] ?? [])); ?></td>
                <td><?php echo e(implode(', ', $row['diagnosis'] ?? [])); ?></td>
                <td>
                    <?php
                    $meds = [];
                    foreach (($row['medicines'] ?? []) as $m) {
                        $meds[] = ($m['description'] ?? '') . ' (Qtty=' . ($m['quantity'] ?? '') . ')';
                    }
                    echo e(implode(' | ', $meds));
                    ?>
                </td>
                <td>
                    <?php
                    $exams = [];
                    foreach (($row['exams'] ?? []) as $ex) {
                        $exams[] = ($ex['exam'] ?? '') . ' - ' . ($ex['result'] ?? '');
                    }
                    echo e(implode(' | ', $exams));
                    ?>
                </td>
                <td>
                    <?php
                    $acts = [];
                    foreach (($row['acts'] ?? []) as $a) {
                        $acts[] = ($a['act'] ?? '') . ' (Qtty=' . ($a['quantity'] ?? '') . ')';
                    }
                    echo e(implode(' | ', $acts));
                    ?>
                </td>
                <td><?php echo e((string)$row['fever_status']); ?></td>
                <td><?php echo e(implode(', ', $row['case_type'] ?? [])); ?></td>
                <td><?php echo e(implode(', ', $row['consultants'] ?? [])); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <script>
        window.onload = function () {
            setTimeout(() => window.print(), 300);
        };
    </script>
</body>
</html>