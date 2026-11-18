<?php
require_once "../../link2.php";

$db = (new Database())->connect();

// Default dates (today)
$from = $_GET['from'] ?? date("Y-m-d");
$to   = $_GET['to']   ?? date("Y-m-d");

$sql = "SELECT 
        l.client_id,
        l.exam_id,
        l.pos_neg_result,
        l.exam,
        d.diag_id,
        l.comment,
        l.date
    FROM lab_results l
    LEFT JOIN diag_client d 
        ON d.client_id = l.client_id 
        AND d.date = l.date 
        AND d.deleted = 0
    WHERE l.date BETWEEN ? AND ?
      AND d.diag_id IN (1, 84)
    ORDER BY l.date DESC
";

$stmt = $db->prepare($sql);
$stmt->execute([$from, $to]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper: translate pos_neg_result
function resultText($value, $comment)
{
    switch($value) {
        case 1: return "<span class='text-danger fw-bold'>Positive</span>";
        case 3: return "<span class='text-success fw-bold'>Negative</span>";
        case 2: return "<span class='text-primary'>Comment: $comment</span>";
        default: return "N/A";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Lab Report Filtered</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">
    <h3 class="mb-4">Lab Results Report (Filtered)</h3>

    <!-- Date Filter Form -->
    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-4">
            <label>From Date</label>
            <input type="date" name="from" value="<?= $from ?>" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label>To Date</label>
            <input type="date" name="to" value="<?= $to ?>" class="form-control" required>
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <button class="btn btn-primary w-100">Filter</button>
        </div>
    </form>

    <div class="mb-3">
        <a href="lab_report_pdf.php?from=<?= $from ?>&to=<?= $to ?>" class="btn btn-danger btn-sm">Download PDF</a>
        <a href="lab_report_excel.php?from=<?= $from ?>&to=<?= $to ?>" class="btn btn-success btn-sm">Download Excel</a>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>Date</th>
                        <th>Client ID</th>
                        <th>Exam ID</th>
                        <th>Exam</th>
                        <th>Result</th>
                        <th>Diag ID</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($data as $row): ?>
                    <tr>
                        <td><?= $row['date'] ?></td>
                        <td><?= $row['client_id'] ?></td>
                        <td><?= $row['exam_id'] ?></td>
                        <td><?= $row['exam'] ?></td>
                        <td><?= resultText($row['pos_neg_result'], $row['comment']) ?></td>
                        <td><?= $row['diag_id'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>

            </table>
        </div>
    </div>
</div>

</body>
</html>
