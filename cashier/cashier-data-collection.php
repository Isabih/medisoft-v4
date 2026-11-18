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

    $period = $_GET['period'] ?? '';

    if (!$period) {
        echo "<p style='color:red'>Missing period parameter.</p>";
        exit;
    }

    include("includes/header.php");
?>

    <?php include 'pages/cashier/reports/dataCollectionSummary.php' ?>
    

<?php include("includes/footer.php"); ?>