<!DOCTYPE html>
<html lang="en" dir="ltr">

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
            background-image: url('../img/31.jpg');
            background-size: cover;
            background-attachment: fixed;
            font-family: 'Arial', sans-serif;
        }
    </style>
</head>

<body>
    <?php include "sections/sidenav.html"; ?>
    <div class="container-fluid">
        <div class="container">
            <!-- header section -->
            <?php
            include "../link2.php";
            require "../php/reports-header.php";
            // require "sections/manage_weekly.php";
            createHeaderDash('home', 'HMIS indicators', 'Diagnosis');
            ?>
            <div class="row p-2" id="captureArea" style="background: rgba(156, 227, 236, 0.95); border-radius: 15px;">
            <?php include(__DIR__ . '/../hmis/hmis_indicator(diags).php'); ?>
            </div>
        </div>
    </div>

    </div>
    </div>
</body>

</html>