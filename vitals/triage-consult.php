<!DOCTYPE html>
<html lang="en" dir="ltr">
<?php
include_once __DIR__ . '/../link_base_url.php';

?>
<head>
    <meta charset="utf-8">
    <title>Dashboard - Home</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <script src="../bootstrap/js/jquery.min.js"></script>
    <script src="../bootstrap/js/bootstrap.min.js"></script>
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../css/sidenav-home.css">
    <link rel="stylesheet" href="../css/sidemenu.css">

    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }
    </style>
    	<script>
		const base_url = "<?= BASE_URL ?>";
	</script>
</head>

<body>

    <div class="container-fluid">
        <?php include __DIR__ . "/sections/sidenav.php"; ?>
        <div class="container me-5">

            <?php
            require __DIR__ . "/../php/reports-header.php";
            // createHeaderDash('home', 'Dashboard', 'Underconstraction');
            ?>
        </div>

        <div class="row">

            <!-- DASHBOARD CONTENT INCLUDED (ADDED ONLY) -->
            <!-- <?php //include "../rhie/views/dashboard.php"; 
                    ?> -->
            <!-- END DASHBOARD INCLUDE -->

        </div>


    </div>
</body>

</html>