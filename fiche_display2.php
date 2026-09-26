<?php
include(__DIR__ . '/link.php'); 
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get client_id from URL
$client_id = $_GET['client_id'] ?? null;
if (!$client_id) {
    die("client_id is required");
}

// Call the API — host + app root derived from the request instead of
// hardcoded (this file is at the install root), so it still resolves after
// the app is moved to a different vhost/directory.
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$appRoot = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$api_url = "{$isHttps}://{$host}{$appRoot}/app/api/fiches/fiche_display2_api.php?client_id=" . $client_id;
$response = file_get_contents($api_url);
if (!$response) {
    die("API call failed");
}

$data = json_decode($response, true);
if (!$data || !$data['status']) {
    die($data['message'] ?? "Invalid API response");
}

// Extract data
$address = $data['address'];
$patient = $data['patient'];
$district = $data['district']['district'] ?? 'Unknown';
$sector = $data['sector']['sector'] ?? 'Unknown';
$cellule = $data['cell']['cell'] ?? 'Unknown';
$orders = $data['orders'];
?>

<!DOCTYPE html>
<html dir="ltr" lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="shortcut icon" href="img/icon.jpg" type="image/x-icon" />
    <link href="dist/css/style.min.css" rel="stylesheet">
    <title>.::FICHE::.</title>
    <style>
        .section1 { width: 30%; display: inline-block; float: left; }
        .second { margin-top: 20px; width: 50%; float: left; }
        .third { margin-top: 11%; width: 20%; float: left; }
        @page { size: 25cm 27.7cm; margin: 25mm 35mm 25mm 35mm; }
    </style>
</head>
<body style="background-color:#777;">
    <div class="container" style="background-color:#FFF;">
        <div style="position:relative;width:95%;left:20px;">
            
            <!-- Address Section -->
            <div class="section1">
                <br /><br />
                <strong>
                    REPUBLIC OF RWANDA <br />
                    <img src="img/header.JPG" /><br />
                    MINISTRY OF HEALTH<br />
                    <?php echo strtoupper($address['district'] ?? 'Unknown') . '&nbsp;DISTRICT<br>'; ?>
                    <?php echo strtoupper($address['hc'] ?? 'Unknown') . '&nbsp;HC<br>'; ?>
                </strong>
            </div>

            <!-- Patient Info -->
            <div class="second">
                <br>
                <h3><u>FICHE DU PATIENT </u><font color='blue'>/<?php echo $patient['patient_id']; ?></font></h3><br>

                <table style="border-collapse: collapse;" width="90%" border="0" cellspacing="0" cellpadding="0">
                    <tr>
                        <td width="120"><strong>Nom et prenom :</strong></td>
                        <td width="200"><strong><?php echo $patient['beneficiary']; ?></strong></td>
                    </tr>
                    <tr>
                        <td><strong>Chef de famille :</strong></td>
                        <td><strong><?php echo $patient['chef'] ?: 'N/A'; ?></strong></td>
                    </tr>
                    <tr>
                        <td><strong>No :</strong></td>
                        <td><strong><?php echo $patient['tel']; ?></strong></td>
                    </tr>
                    <tr>
                        <td><strong>Age :</strong></td>
                        <td><strong><?php echo $patient['age']; ?></strong></td>
                    </tr>
                    <tr>
                        <td><strong>Sex :</strong></td>
                        <td><strong><?php echo $patient['sex']; ?></strong></td>
                    </tr>
                </table>
            </div>

            <!-- Location Info -->
            <div class="third">
                <table>
                    <tr>
                        <td><strong>District :</strong></td>
                        <td><strong><?php echo $district; ?></strong></td>
                    </tr>
                    <tr>
                        <td><strong>Sector :</strong></td>
                        <td><strong><?php echo $sector; ?></strong></td>
                    </tr>
                    <tr>
                        <td><strong>Cellule :</strong></td>
                        <td><strong><?php echo $cellule; ?></strong></td>
                    </tr>
                </table>
            </div>

            <br>

            <!-- Orders Table -->
            <center>
            <table width="90%" style="overflow:auto;" class="table table-striped table-hover table-sm table-bordered text-dark" cellspacing="0" cellpadding="0">
                <thead bgcolor="#000" style="color:#FFF;">
                    <th>Date<br>Lab Tech<br>User</th>
                    <th>Interrogatoire + Diagnostic<br>&nbsp;</th>    
                    <th>Examens complemantaires<br>&nbsp;</th>    
                    <th>Traitment<br>&nbsp;</th>                    
                </thead>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td style="text-align:center;">
                            <div style="border-bottom:1px solid rgb(222,226,230);"><?php echo $order['date']; ?></div>
                            <div style="border-bottom:1px solid rgb(222,226,230);"><?php echo $order['lab_tech']; ?></div>
                            <?php echo $order['user']; ?>
                        </td>
                        <td>
                            <?php
                                if (!empty($order['diagnostics'])) {
                                    foreach ($order['diagnostics'] as $diag) {
                                        echo "-" . $diag . "<br>";
                                    }
                                } else {
                                    echo "";
                                }
                            ?>
                        </td>
                        <td>
                            <?php
                                foreach ($order['exams'] as $exam) {
                                    echo "-" . $exam . "<br>";
                                }
                            ?>
                        </td>
                        <td>
                            <?php
                                foreach ($order['treatments'] as $treat) {
                                    echo "-" . $treat . "<br>";
                                }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
            </center>

        </div>
    </div>
</body>
</html>