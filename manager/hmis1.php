<?php
//manager/hmis1.php
?>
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
            background: rgba(40, 120, 131, 0.95);
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 240px; /* sidebar width */
            height: 100vh;
            z-index: 1000;
        }

        .main-content {
            margin-left: 240px; /* exactly where sidebar ends */
            width: calc(100% - 240px);
            min-height: 100vh;
            padding-left: 150px;
            padding-top: 15px;
            box-sizing: border-box;
             background: rgba(67, 168, 182, 0.95);
        }

        .content-box {
            background: #F5F5F5;
            border-radius: 4px;
            padding-left: 5px;
            min-height: calc(100vh - 30px);
        }

        #captureArea {
            width: 100%;
            margin-left: 0px;
            margin-bottom: 50px;
        }
    </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>
    <?php include "sections/sidenav.html"; 
   include "../link2.php";
    ?>

    <div class="main-content">
        <div class="content-box p-4">
            <?php
         
            require "../php/reports-header.php";
            createHeaderDash('home', 'HMIS indicators', 'Diagnosis');
            
            ?>

            <div class="row p-3" id="captureArea">
                <?php include(__DIR__ . '/../hmis/hmis_indicator(diags).php'); ?>
            </div>
        </div>
    </div>
</body>
</html>