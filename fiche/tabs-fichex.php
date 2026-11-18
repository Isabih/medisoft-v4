<?php 
include(__DIR__ . '/../link.php'); 
session_start();

if (!$_SESSION['name']) {
   header("Location: ../login.php");
   exit;
}

$_SESSION['timeout'] = time();
$name = $_SESSION['name'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MUSA Forms Dashboard</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
        }

        .content-area {
            padding: 20px;
        }

        iframe {
            width: 100%;
            height: 85vh;
            border: none;
            border-radius: 12px;
            background: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .topbar {
            background: white;
            padding: 10px 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        /* SIDEBAR CONTAINER */
        .sidebar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
            height: fit-content;
        }

        /* SIDEBAR LINKS */
        .sidebar a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            color: #4a5568;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid transparent;
            margin-bottom: 0.5rem;
        }

        .sidebar a i {
            margin-right: 10px;
        }

        /* 12 Nov 2026: the project navy instead of the red-to-teal gradient */
        .sidebar h5 { color: #1B3B6F; font-weight: 700; letter-spacing: .02em; }

        .sidebar a:hover {
            background: #E4EAF4;
            color: #1B3B6F;
        }

        .sidebar a.active {
            background: #1B3B6F;
            color: white;
            box-shadow: 0 4px 12px rgba(27, 59, 111, 0.28);
        }

        /* 12 Nov 2026: the whole left panel in the project navy (white text, translucent hover / active), like the Settings and Billing sidebars */
        .sidebar { background: linear-gradient(180deg, #1B3B6F 0%, #122C56 100%); backdrop-filter: none; box-shadow: 0 6px 20px rgba(18, 44, 86, 0.28); }
        .sidebar h5 { color: #fff; }
        .sidebar a { color: rgba(255, 255, 255, 0.82); }
        .sidebar a:hover { background: rgba(255, 255, 255, 0.12); color: #fff; }
        .sidebar a.active { background: rgba(255, 255, 255, 0.20); color: #fff; font-weight: 600; box-shadow: inset 3px 0 0 #FFC857; }
    </style>
</head>

<body>

<div class="container-fluid">
    <div class="row">

        <!-- LEFT SIDEBAR -->
        <div class="col-md-3 col-lg-2 sidebar">

            <h5 class="text-center mb-4">MUSA FORMS</h5>

            <a href="#" class="active" onclick="loadPage('../musa_formx.php', this)">
                <i class="bi bi-search"></i> MUSA Form Finder
            </a>

            <a href="#" onclick="loadPage('formsx.php', this)">
                <i class="bi bi-file-earmark-text"></i> MUSA Souches
            </a>

            <a href="#" onclick="loadPage('rssb_clients.php', this)">
                <i class="bi bi-people"></i> RAMA Souches
            </a>

            <a href="#" onclick="loadPage('mmi_clients.php', this)">
                <i class="bi bi-person-badge"></i> MMI Souches
            </a>

            <a href="#" onclick="loadPage('../fiche_printedx.php', this)">
                <i class="bi bi-printer"></i> Printed MUSA Forms
            </a>

            <a href="#" onclick="loadPage('./rssb_test_night.php', this)">
                <i class="bi bi-database"></i> RSSB DATA
            </a>

            <!-- 2026-09-30: patient signatures for a selected day (signatures_musa.php) -->
            <a href="#" onclick="loadPage('signatures_musa.php', this)">
                <i class="bi bi-pen"></i> Signatures
            </a>

            <a href="#" onclick="loadPage('update_nurses.php', this)">
                <i class="bi bi-person-gear"></i> Update Nurses
            </a>

        </div>

        <!-- RIGHT CONTENT -->
        <div class="col-md-9 col-lg-10">

            <!-- TOP BAR -->
          

            <!-- CONTENT AREA -->
            <div class="content-area">
                <iframe id="mainFrame" src="../musa_formx.php"></iframe>
            </div>

        </div>

    </div>
</div>

<script>
function loadPage(url, element) {

    document.getElementById('mainFrame').src = url;

    document.querySelectorAll('.sidebar a').forEach(link => {
        link.classList.remove('active');
    });

    element.classList.add('active');
}
</script>

</body>
</html>