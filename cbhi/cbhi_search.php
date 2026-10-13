<?php
session_start();
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
include(__DIR__ . '/../link.php');

// Check authentication
if (!isset($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['valid_user'];
$name = $_SESSION['name'];

// Get search parameter
$search = isset($_GET['search']) ? trim(mysqli_real_escape_string($link, $_GET['search'])) : '';

// Date filtering
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Pagination parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

// Build search condition
$search_condition = '';
if ($search != '') {
    $search_condition = "AND (o.voucher_rssb LIKE '%$search%' OR p.beneficiary LIKE '%$search%' OR p.insurance_code LIKE '%$search%' OR o.client_id LIKE '%$search%')";
}

// Main query for search results
$sql_main = "SELECT
                o.client_id,
                o.date,
                p.beneficiary,
                p.insurance_code,
                MAX(vn.ver_status) as ver_status,
                MAX(vn.notes) as notes,
                MAX(o.voucher_rssb) as voucher_rssb,
                MAX(vn.verified_at) as verified_at,
                MAX(vn.verified_by) as verified_by,
                SUM(CASE WHEN o.type = 'consultation' THEN o.quantity * o.unityp ELSE 0 END) as cat_cons,
                SUM(CASE WHEN o.type = 'laboratoire' THEN o.quantity * o.unityp ELSE 0 END) as cat_lab,
                SUM(CASE WHEN o.type = 'med' THEN o.quantity * o.unityp ELSE 0 END) as cat_med,
                SUM(CASE WHEN o.type = 'consommable' THEN o.quantity * o.unityp ELSE 0 END) as cat_consum,
                SUM(CASE WHEN o.type = 'soins' THEN o.quantity * o.unityp ELSE 0 END) as cat_soins,
                SUM(CASE WHEN o.type = 'hospitalisation' THEN o.quantity * o.unityp ELSE 0 END) as cat_hosp,
                SUM(CASE WHEN o.type = 'ambulance' THEN o.quantity * o.unityp ELSE 0 END) as cat_amb,
                SUM(CASE WHEN o.type = 'TM' THEN o.quantity * o.unityp ELSE 0 END) as cat_tm,
                SUM(o.quantity * o.unityp) as total_amount
             FROM orders o
             JOIN patients p ON o.client_id = p.patient_id
             LEFT JOIN cbhi_verification_notes vn ON (o.client_id = vn.client_id AND o.date = vn.visit_date)
             WHERE o.date BETWEEN '$start_date' AND '$end_date' AND o.deleted = 0 AND o.insured = 1 $search_condition
             GROUP BY o.client_id, o.date, p.beneficiary, p.insurance_code
             HAVING MAX(o.voucher_rssb) IS NOT NULL AND MAX(o.voucher_rssb) != ''
             ORDER BY o.date DESC, MAX(o.time) DESC
             LIMIT $per_page OFFSET $offset";
$res_main = mysqli_query($link, $sql_main);

// Get total count for pagination
$sql_count = "SELECT COUNT(DISTINCT CONCAT(o.client_id, '-', o.date)) as total
              FROM orders o
              JOIN patients p ON o.client_id = p.patient_id
              LEFT JOIN cbhi_verification_notes vn ON (o.client_id = vn.client_id AND o.date = vn.visit_date)
              WHERE o.date BETWEEN '$start_date' AND '$end_date' AND o.deleted = 0 AND o.insured = 1 $search_condition
              HAVING MAX(o.voucher_rssb) IS NOT NULL AND MAX(o.voucher_rssb) != ''";
$count_result = mysqli_query($link, $sql_count);
$count_row = mysqli_fetch_assoc($count_result);
$total_records = $count_row['total'];
$total_pages = ceil($total_records / $per_page);

$display_range = date('d M Y', strtotime($start_date)) . ' - ' . date('d M Y', strtotime($end_date));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CBHI Search Results</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2563eb;
            --secondary: #10b981;
            --success: #16a34a;
            --danger: #dc2626;
            --warning: #f59e0b;
            --pending: #f97316;
            --bg: #f8fafc;
            --card: #ffffff;
            --border: #e2e8f0;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --sidebar: #0f172a;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Outfit', sans-serif; background-color: #f0f2f9; color: var(--text-main); line-height: 1.5; display: flex; min-height: 100vh; }

        .sidebar { width: 280px; background: var(--sidebar); color: white; padding: 32px 20px; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 100; }
        .logo-area { display: flex; align-items: center; gap: 12px; margin-bottom: 40px; padding: 0 12px; }
        .logo-area img { height: 40px; border-radius: 8px; }
        .logo-text { font-size: 20px; font-weight: 700; }
        
        .nav-menu { flex: 1; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: #94a3b8; text-decoration: none; border-radius: 12px; margin-bottom: 8px; font-weight: 500; transition: all 0.2s; }
        .nav-link:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3); }

        .sidebar-footer { border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px; }

        .main-wrapper { flex: 1; margin-left: 280px; padding: 32px; min-width: 0; }
        
        .page-header { margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .page-header h1 { font-size: 24px; font-weight: 700; color: #0f172a; }
        .page-header p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

        .data-panel { background: var(--card); border-radius: 12px; border: 1px solid var(--border); overflow: hidden; }
        .panel-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; background: #f8fafc; }
        .panel-title { font-weight: 700; font-size: 18px; color: #0f172a; }
        
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 1200px; }
        th { text-align: left; padding: 10px 16px; font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; background: #f8fafc; border-bottom: 1px solid var(--border); }
        td { padding: 10px 16px; border-bottom: 1px solid var(--border); font-size: 14px; vertical-align: middle; }
        tr:hover { background: #fbfcfd; }
        
        .status-pill { padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
        .status-0 { background: #f1f5f9; color: var(--text-muted); }
        .status-1 { background: #dcfce7; color: var(--success); }
        .status-2 { background: #fee2e2; color: var(--danger); }
        .status-3 { background: #fef9c3; color: var(--warning); }

        .btn-action { width: 32px; height: 32px; border-radius: 6px; border: 1px solid var(--border); background: white; cursor: pointer; color: var(--text-muted); display: flex; align-items: center; justify-content: center; transition: all 0.2s; text-decoration: none; }
        .btn-action:hover { background: #f8fafc; color: var(--primary); border-color: var(--primary); }

        .pagination { display: flex; justify-content: center; align-items: center; gap: 8px; padding: 20px; border-top: 1px solid var(--border); }
        .page-link { width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border-radius: 6px; border: 1px solid var(--border); font-size: 13px; font-weight: 600; text-decoration: none; color: var(--text-main); transition: all 0.2s; }
        .page-link.active { background: var(--primary); color: white; border-color: var(--primary); }
        .page-link:hover:not(.active) { background: #f8fafc; }

        .btn { padding: 8px 16px; border-radius: 6px; border: none; font-weight: 600; font-size: 13px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-secondary { background: white; border: 1px solid var(--border); color: var(--text-main); }
        .btn-secondary:hover { background: #f8fafc; }
    </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>
<body>
    <div class="sidebar">
        <div class="logo-area">
            <img src="../Medisoft logo.jpeg" alt="Medisoft Logo" style="height: 40px; border-radius: 8px;">
            <div style="display: flex; flex-direction: column;">
                <span class="logo-text" style="line-height: 1;">Medisoft</span>
                <span style="font-size: 10px; color: #94a3b8; font-weight: 500;">CBHI CLAIMS</span>
            </div>
        </div>
        <div class="nav-menu">
            <?= cbhi_nav_links('') ?>
        </div>
        <div class="sidebar-footer">
            <span data-ms-lang-slot></span>
            <a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-wrapper">
        <div class="page-header">
            <div>
                <h1><i class="fas fa-search" style="margin-right: 12px; color: var(--primary);"></i>Search Results</h1>
                <p>Search across all CBHI claims data</p>
            </div>
            <div style="display: flex; gap: 12px;">
                <form method="GET" style="display: flex; gap: 8px;">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by Voucher, Name, or Code..." style="padding: 8px 12px; border: 1px solid var(--border); border-radius: 4px; font-size: 13px; width: 250px;">
                    <button type="submit" class="btn btn-primary" style="padding: 8px 16px; font-size: 13px;"><i class="fas fa-search"></i> Search</button>
                </form>
                <a href="cbhi_dash.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>

        <div class="data-panel">
            <div class="panel-header">
                <div class="panel-title">
                    <?php if ($search): ?>
                        Results for "<?= htmlspecialchars($search) ?>" (<?= $total_records ?> found)
                    <?php else: ?>
                        All Claims (<?= $total_records ?> total)
                    <?php endif; ?>
                </div>
                <div style="font-size: 13px; color: var(--text-muted);">
                    Period: <?= $display_range ?>
                </div>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Voucher</th>
                            <th>Beneficiary</th>
                            <th>Insurance Code</th>
                            <th>Visit Date</th>
                            <th>Total Amount</th>
                            <th>Consultation</th>
                            <th>Laboratory</th>
                            <th>Medication</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($res_main) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($res_main)): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['voucher_rssb'] ?: '-') ?></strong></td>
                                <td><?= htmlspecialchars($row['beneficiary']) ?></td>
                                <td><?= htmlspecialchars($row['insurance_code']) ?></td>
                                <td><?= date('d M Y', strtotime($row['date'])) ?></td>
                                <td style="font-weight: 600;">RWF <?= number_format($row['total_amount']) ?></td>
                                <td>RWF <?= number_format($row['cat_cons']) ?></td>
                                <td>RWF <?= number_format($row['cat_lab']) ?></td>
                                <td>RWF <?= number_format($row['cat_med']) ?></td>
                                <td>
                                    <span class="status-pill status-<?= $row['ver_status'] ?? 0 ?>">
                                        <?php 
                                        $status = $row['ver_status'] ?? 0;
                                        echo $status == 1 ? 'Verified' : ($status == 2 ? 'Rejected' : ($status == 3 ? 'Flagged' : 'Pending'));
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="approvebill.php?client_id=<?= $row['client_id'] ?>&visit_date=<?= $row['date'] ?>" class="btn-action" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fas fa-search" style="font-size: 48px; margin-bottom: 16px; opacity: 0.5;"></i>
                                    <p style="font-size: 16px;">No results found</p>
                                    <p style="font-size: 13px;">Try a different search term or adjust the date range</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?search=<?= urlencode($search) ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&page=<?= $page - 1 ?>" class="page-link"><i class="fas fa-chevron-left"></i></a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="page-link active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?search=<?= urlencode($search) ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&page=<?= $i ?>" class="page-link"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?search=<?= urlencode($search) ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&page=<?= $page + 1 ?>" class="page-link"><i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
