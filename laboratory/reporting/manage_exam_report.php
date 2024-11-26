<?php
session_start();
include ('../../link.php');
if (!$_SESSION['valid_user']) {
    header("Location: ../../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Laboratory - Print Previews</title>
    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
    <script src="../../bootstrap/js/jquery.min.js"></script>
    <script src="../../bootstrap/js/bootstrap.min.js"></script>
    <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../../css/sidenav-home.css">
    <link rel="stylesheet" href="../../css/home-sidenav.css">

    <style>
        body {
            margin: 0;
            padding: 0;
            background-image: url('../../img/31.jpg');
            background-size: cover;
            background-attachment: fixed;
            font-family: 'Arial', sans-serif;
        }

        .form-heading {
            background-color: #007bff;
            color: #fff;
            padding: 10px;
            margin-bottom: 20px;
        }

        .form-container {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>
    <?php
    include "../sections/sidenav-reporting.html";
    // include "php/manage_edit.php";
    ?>
    <div class="container-fluid">
        <div class="container" style="height: 95vh; overflow: auto;">
            <!-- header section -->
            <?php
            require "../../php/header.php";
            createHeaderReporting('home', $_SESSION['name'], $_SESSION['post']);
            ?>

            <div class="form-container">
                <h3 class="form-heading">Exam Reports</h3>
                <form action="../../examin/report.php" method="post" target="_blank">
                    <div class="row">
                        <div class="col-md-4">
                            <label>Select Exam:</label>
                            <select class="form-control" name="item">
                                <option value=""></option>
                                <option value="biochimie">Biochimie</option>
                                <option value="cpn">CPN</option>
                                <option value="ecbu">ECBU</option>
                                <option value="nfs">FBC/NFS</option>
                                <option value="GE">G.E</option>
                                <option value="hepatitis">Hepatitis</option>
                                <option value="hiv">H.I.V</option>
                                <option value="Selles/Stool">Selles/Stool</option>
                                <option value="rpr">RPR</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>From:</label>
                            <input type="date" class="form-control" value="<?php echo date('Y-m-d') ?>" name="date1">
                        </div>
                        <div class="col-md-3">
                            <label>To:</label>
                            <input type="date" class="form-control" value="<?php echo date('Y-m-d') ?>" name="date2">
                        </div>
                        <div class="col-md-2">
                            <label>&nbsp;</label><br>
                            <button type="submit" class="btn btn-primary btn-block">OK</button>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </div>

</body>

</html>

