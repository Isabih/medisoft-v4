<?php
session_start();
include(__DIR__ . '/link.php');

if (!isset($_SESSION['valid_user'])) {
    header("Location: login.php");
    exit;
}
error_reporting(E_ERROR | E_PARSE);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Diagnostic/Exam Report</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Styles -->
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link href="bootstrap/css/jquery.dataTables.min.css" rel="stylesheet">
    <link href="dist/css/style.min.css" rel="stylesheet">

    <style>
        .button {
            border: none;
            display: inline-block;
            border-radius: 4px;
            background-color: #069;
            color: #fff;
            text-align: center;
            font-size: 16px;
            padding: 7px;
            width: auto;
            transition: all 0.5s;
            cursor: pointer;
            margin: 2px;
        }

        .button span {
            cursor: pointer;
            display: inline-block;
            position: relative;
            transition: 0.5s;
        }

        .button span:after {
            content: 'OK';
            position: absolute;
            opacity: 0;
            top: 0;
            right: 20px;
            transition: 0.5s;
        }

        /* .button:hover span { padding-right: 25px;} */
        .button:hover span:after {
            opacity: 1;
            right: 0;

            right: 0;
            border: 1px solid #069;
            height: 22px;
            border: 1px solid #069;
            font-size: 16px;
        }

        .button:hover {
            background-color: #0056b3;
            color: white;
        }
    </style>

    <!-- Scripts -->
</head>

<body style="overflow:auto;">
    </head>

    <body style="overflow:auto;">

        <h3>Diagnostic par utilisateur</h3>

        <!-- FORM -->
        <form method="post">
            <table bgcolor="#CCC" border="0" style="font-size:15px; border-collapse: collapse;">
                <tr>
                    <td>
                        <?php
                        $products = "SELECT DISTINCT user, fullname FROM orders, users WHERE orders.user=users.id ORDER BY orders.user ASC";
                        $retval = mysqli_query($link, $products);
                        echo '<select class="form-control" style="width:200px;" name="user">';
                        while ($row = mysqli_fetch_assoc($retval)) {
                            echo '<option value="' . $row['user'] . '">' . $row['fullname'] . '</option>';
                        }
                        echo '</select>';
                        ?>
                    </td>
                    <td>Period: From</td>
                    <td>
                        <input type="date" name="p1" value="<?= date('Y-m-d') ?>">&nbsp;To&nbsp;
                        <input type="date" name="p2" value="<?= date('Y-m-d') ?>">
                    </td>
                    <td>
                        <button class="button"><span>OK</span></button>
            </table>
            </tr>
            </table>
        </form>

        <hr />

        <!-- REPORT TABLE -->
        <table id="reportConsTable" class="display" width="100%" border="1">
            <thead>
                <tr bgcolor="#AAD5FF">
                    <?php
                    if (isset($_POST['p1'], $_POST['p2'])) {
                        $user = $_POST['user'];
                        $p1 = $_POST['p1'];
                        $p2 = $_POST['p2'];
                        echo '<th colspan="27" style="text-align:center;">From <u>' . $p1 . '</u> To <u>' . $p2 . '</u></th>';
                    }
                    ?>
                </tr>
                <tr bgcolor="#CCC">
                    <th>No</th>
                    <th>CLIENT ID</th>
                    <th>BENEFICIARY</th>
                    <th>DISTRICT</th>
                    <th>SECTOR</th>
                    <th>CELL</th>
                    <th>VILLAGE</th>
                    <th>SEX</th>
                    <th>D.O.B</th>
                    <th>AGE</th>
                    <th>Z/HZ/HD</th>
                    <th>Résultats [A,H,R,C,D]</th>
                    <th>INSURANCE</th>
                    <th>DATE</th>
                    <th>SERVICE</th>
                    <th>TEMPERATURE</th>
                    <th>COMPLAINTS</th>
                    <th>DIAGNOSTICS</th>
                    <th>MEDICINES</th>
                    <th>EXAMS</th>
                    <th>ACTS</th>
                    <th>HISTORY OF FEVER</th>
                    <th>New/Old Case</th>
                    <th>CONSULTANT</th>
                    <th>RECORDS</th>
                    <th>DIAGNOSTICS</th>
                    <th>LABORATORY</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (isset($_POST['p1'], $_POST['p2'])) {
                    $i = 0;
                    $med = "SELECT DISTINCT o.client_id, i.insurance, sector, cellule, village, beneficiary, sex, age, department_aff, service, o.date 
                FROM orders o 
                JOIN patients p ON o.client_id = p.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE o.user='$user' AND o.date BETWEEN '$p1' AND '$p2'
                ORDER BY o.date";
                    $retvalmed = mysqli_query($link, $med);

                    while ($rowmed = mysqli_fetch_assoc($retvalmed)) {
                        $i++;
                        $client = $rowmed['client_id'];
                        $ben = $rowmed['beneficiary'];
                        $sector = $rowmed['sector'];
                        $dob = $rowmed['age'];
                        $insur = $rowmed['insurance'];
                        $servic = $rowmed['service'];
                        $datex = $rowmed['date'];
                        $sexe = ($rowmed['sex'] == 1) ? 'M' : 'F';

                        // AGE CALCULATION
                        $today = date('Y-m-d');
                        $years = round((strtotime($today) - strtotime($dob)) / 60 / 60 / 24 / 30 / 12, 0);
                        $months = round((strtotime($today) - strtotime($dob)) / 60 / 60 / 24 / 30, 0);
                        $days = round((strtotime($today) - strtotime($dob)) / 60 / 60 / 24, 0);

                        $department = ($insur != 'MUSA') ? 'Z' : $rowmed['department_aff'];

                        echo ($i % 2 == 0) ? '<tr bgcolor="#D9FFD9">' : '<tr>';
                        echo "<td>$i</td>";
                        echo "<td>$client</td>";
                        echo "<td>$ben</td>";

                        // DISTRICT/SECTOR/CELL/VILLAGE
                        $result_sector = mysqli_fetch_assoc(mysqli_query($link, "SELECT sectors_client.sector, districts_client.district FROM sectors_client JOIN districts_client ON sectors_client.district_id = districts_client.district_id WHERE sectors_client.sector_id = $sector"));
                        $cell_village = mysqli_fetch_assoc(mysqli_query($link, "SELECT cells_client.cell, villages.village FROM villages JOIN cells_client ON villages.cell_id = cells_client.cell_id WHERE villages.village_id=" . $rowmed['village']));

                        echo "<td>{$result_sector['district']}</td>";
                        echo "<td>{$result_sector['sector']}</td>";
                        echo "<td>{$cell_village['cell']}</td>";
                        echo "<td>{$cell_village['village']}</td>";
                        echo "<td>$sexe</td>";
                        echo "<td>$dob</td>";

                        if ($years != 0 && $months >= 12) echo "<td>$years Years</td>";
                        elseif ($months != 0 && $months < 12) echo "<td>$months Months</td>";
                        else echo "<td>$days Days</td>";

                        echo "<td>$department</td>";

                        // OUTCOMES
                        $outcomes = mysqli_query($link, "SELECT indicator_id FROM evaluations_old WHERE client_id=$client AND date='$datex' AND indicator_id IN (21,22,23,24,25)");
                        echo "<td>";
                        while ($row = mysqli_fetch_assoc($outcomes)) {
                            switch ($row['indicator_id']) {
                                case 21:
                                    echo "A<br>";
                                    break;
                                case 22:
                                    echo "H<br>";
                                    break;
                                case 23:
                                    echo "R<br>";
                                    break;
                                case 24:
                                    echo "C<br>";
                                    break;
                                case 25:
                                    echo "D<br>";
                                    break;
                                default:
                                    echo "No Outcome<br>";
                                    break;
                            }
                        }
                        echo "</td>";

                        echo "<td>$insur</td>";
                        echo "<td>$datex</td>";
                        echo "<td>$servic</td>";

                        // TEMPERATURE
                        $temp = mysqli_query($link, "SELECT value FROM evaluations_old
             WHERE client_id=$client AND indicator_id=37 AND date='$datex'");
                        echo "<td>";
                        if (mysqli_num_rows($temp) > 0) {
                            while ($t = mysqli_fetch_assoc($temp)) {
                                echo $t['value'] . "<br>";
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO TEMPERATURE</span>';
                        }
                        echo "</td>";

                        // COMPLAINTS
                        $complaints = mysqli_query($link, "SELECT comment FROM evaluations_old 
            WHERE client_id=$client AND indicator_id=9 AND date='$datex'");
                        echo "<td>";
                        if (mysqli_num_rows($complaints) > 0) {
                            while ($c = mysqli_fetch_assoc($complaints)) {
                                echo $c['comment'] . "<br>";
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO MUAC</span>';
                        }
                        echo "</td>";

                        // DIAGNOSTICS
                        $diagnostics = mysqli_query($link, "SELECT english,date FROM diag_client,diags 
            WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diags.id 
            AND diag_client.date BETWEEN '$p1' AND '$p2'");
                        echo "<td>";
                        if (mysqli_num_rows($diagnostics) > 0) {
                            while ($c = mysqli_fetch_assoc($diagnostics)) {
                                echo $c['comment'] . "<br>";
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO MUAC</span>';
                        }
                        echo "</td>";

                        // MEDICINES
                        $medecines = mysqli_query($link, "SELECT description FROM products 
            JOIN orders ON products.prod_id=orders.item 
            WHERE orders.client_id=$client AND orders.date='$datex' AND orders.type='med'   
            ORDER BY orders.item ASC");
                        echo "<td>";
                        if (mysqli_num_rows($medecines) > 0) {
                            while ($d = mysqli_fetch_assoc($medecines)) {
                                echo $d['description'] . "<br>";
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO MEDICINES</span>';
                        }

                        // EXAMS     
                        $exams = mysqli_query($link, "SELECT english FROM diag_client 
                        JOIN diags ON diag_client.diag_id=diags.id 
                         WHERE client_id=$client AND date='$datex'");
                        echo "<td>";
                        while ($d = mysqli_fetch_assoc($exams)) echo $d['english'] . "<br>";
                        echo "</td>";

                        // ACTS     
                        $acts = mysqli_query($link, "SELECT * FROM orders,acts WHERE orders.date='$datex'
                         AND orders.client_id=$client AND orders.date ='$datex' AND orders.item=acts.act_id 
                         AND orders.type='soins' ORDER BY item ASC");
                        echo "<td>";
                        if (mysqli_num_rows($acts) > 0) {
                            while ($t = mysqli_fetch_assoc($acts)) {
                                echo $t['value'] . "<br>";
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO acts</span>';
                        }
                        echo "</td>";



                        // HISTORY     
                        $history = mysqli_query($link, "SELECT value FROM evaluations_old 
                        WHERE evaluations_old.client_id = $client 
                        AND evaluations_old.date ='$datex' AND evaluations_old.date='$datex'");
                        echo "<td>";
                        if (mysqli_num_rows($history) > 0) {
                            while ($t = mysqli_fetch_assoc($history)) {
                                echo $t['value'] . "<br>";
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO HISTORY</span>';
                        }
                        echo "</td>";

                        // NEW/OLD CASES     
                        $case = mysqli_query($link, "SELECT value FROM evaluations_old 
                        WHERE evaluations_old.client_id = $client AND evaluations_old.date ='$datex'");
                        $retvalp = mysqli_query($link, $case);
                        if (!$retvalp) {
                            die('Could not get data5: ' . mysqli_error($link));
                        }
                        if (mysqli_num_rows($retvalp) > 0) {
                            while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                                if ($defrowpr['indicator_id'] == 2)
                                    echo ' - NC <br>';
                                if ($defrowpr['indicator_id'] == 3)
                                    echo ' - AC <br>';
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO CASE</span>';
                        }

                        // CONSULTANT     
                        $diagnostics = mysqli_query($link, "SELECT english FROM diag_client 
            JOIN diags ON diag_client.diag_id=diags.id 
            WHERE client_id=$client AND date='$datex'");
                        echo "<td>";
                        while ($d = mysqli_fetch_assoc($diagnostics)) echo $d['english'] . "<br>";
                        echo "</td>";

                        // RECORDS     
                        $diagnostics = mysqli_query($link, "SELECT english FROM diag_client 
            JOIN diags ON diag_client.diag_id=diags.id 
            WHERE client_id=$client AND date='$datex'");
                        echo "<td>";
                        while ($d = mysqli_fetch_assoc($diagnostics)) echo $d['english'] . "<br>";
                        echo "</td>";

                        // DIAGNOSTICS     
                        $diagnostics = mysqli_query($link, "SELECT english FROM diag_client 
            JOIN diags ON diag_client.diag_id=diags.id 
            WHERE client_id=$client AND date='$datex'");
                        echo "<td>";
                        while ($d = mysqli_fetch_assoc($diagnostics)) echo $d['english'] . "<br>";
                        echo "</td>";

                        // LABORATORY     
                        $lab = mysqli_query($link, "SELECT * FROM orders 
                        JOIN acts ON acts.act_id=orders.item
                        WHERE client_id=$client AND orders.type='laboratoire' AND orders.date='$datex'");
                        echo "<td>";
                        while ($d = mysqli_fetch_assoc($lab)) echo $d['lab'] . "<br>";
                        echo "</td>";


                        // Remaining columns (MEDICINES, EXAMS, ACTS, etc.) can follow the same logic
                        // echo "<td>MEDICINES</td><td>EXAMS</td>EXAMS<td></td><td>HISTORY</td><td>NEW/OLD</td><td>CONSULTANT</td>";
                        // echo "<td><a href='histor.php?client=$client' target='_blank'>RECORDS</a></td>";
                        // echo "<td>DIAGNOSTICS</td><td>LABORATORY</td>";

                        echo "</tr>";
                    }
                }
                ?>
            </tbody>
        </table>

        <script>
            $(document).ready(function() {
                $('#reportConsTable').DataTable({
                    "pageLength": 25
                });
            });