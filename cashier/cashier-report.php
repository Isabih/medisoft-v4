<?php
    // Include the authorization check.
    include("config/checkAuth.php");

    // Define allowed roles for this page.
    checkAuthorization([
        "admin",
        "doctor",
        "manager",
        "titulaire",
        "pharmacist",
        "laboratin",
        "dentist",
        "midwife",
        "nurse",
        "babyl",
        "verification",
        "accountant"
    ]);

    header("Content-Type: text/html; charset=utf-8");
    
    $from = isset($_GET['from']) ? $_GET['from'] : date('Y-m-d');
    $to = isset($_GET['to']) ? $_GET['to'] : date('Y-m-d');

    include("includes/header.php");
?>

    <?php include 'pages/cashier/reports/incomeReportFull.php' ?>
    

<?php include("includes/footer.php"); ?>