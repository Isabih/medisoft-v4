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

    include("includes/header.php");
?>
    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/sidebar.php' ?>
    </div>
<?php include("includes/footer.php"); ?>
