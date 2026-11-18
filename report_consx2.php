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
    <title>Diagnostic Report - Medisoft HIS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="bootstrap/css/jquery.dataTables.min.css" rel="stylesheet">
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">

    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .modern-container {
            padding: 20px;
            max-width: 100%;
            margin: 0 auto;
        }

        .report-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .filter-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .modern-form-control {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .modern-form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .modern-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .modern-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
            color: white;
        }

        .table-container {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
            overflow-x: auto;
        }

        .modern-table {
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
        }

        .modern-table thead th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            font-weight: 600;
            padding: 1rem 0.75rem;
            border: none;
            font-size: 0.875rem;
        }

        .modern-table tbody td {
            padding: 0.75rem;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
            font-size: 0.875rem;
        }

        .modern-table tbody tr:hover {
            background-color: #f7fafc;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-positive {
            background: #fed7d7;
            color: #c53030;
        }

        .status-negative {
            background: #c6f6d5;
            color: #2f855a;
        }

        .status-no-result {
            background: #fbb6ce;
            color: #b83280;
        }

        .status-no-data {
            background: #fbd38d;
            color: #c05621;
        }

        .filter-row {
            display: flex;
            gap: 1rem;
            align-items: end;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #4a5568;
        }

        @media (max-width: 768px) {
            .modern-container {
                padding: 10px;
            }

            .filter-row {
                flex-direction: column;
            }

            .filter-group {
                min-width: 100%;
            }
        }
    </style>
</head>

<body>
    <div class="modern-container">

        <div class="filter-card">
            <form method="post" target="_blank" >
                <div class="filter-row">
                    <div class="filter-group">
                        <label class="filter-label">Healthcare Provider</label>
                        <?php
                        $products = "SELECT DISTINCT user, fullname FROM orders, users WHERE orders.user=users.id ORDER BY orders.user ASC";
                        $retval = mysqli_query($link, $products);
                        echo '<select class="form-control modern-form-control" name="user">';
                        while ($row = mysqli_fetch_assoc($retval)) {
                            echo '<option value="' . $row['user'] . '">' . $row['fullname'] . '</option>';
                        }
                        echo '</select>';
                        ?>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">From Date</label>
                        <input type="date" name="p1" class="form-control modern-form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">To Date</label>
                        <input type="date" name="p2" class="form-control modern-form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="filter-group">
                        <button type="submit" class="modern-btn">
                            <i class="fas fa-search me-2"></i>Generate Report
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-container">
            <?php if (isset($_POST['p1'], $_POST['p2'])): ?>
                <div class="mb-3 text-center">
                    <h5 class="text-muted">Report Period: <strong><?= $_POST['p1'] ?></strong> to <strong><?= $_POST['p2'] ?></strong></h5>
                </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table id="reportConsTable" class="table modern-table" width="100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Client ID</th>
                            <th>Beneficiary</th>
                            <th>District</th>
                            <th>Sector</th>
                            <th>Cell</th>
                            <th>Village</th>
                            <th>Sex</th>
                            <th>D.O.B</th>
                            <th>Age</th>
                            <th>Z/HZ/HD</th>
                            <th>Outcome</th>
                            <th>Insurance</th>
                            <th>Date</th>
                            <th>Service</th>
                            <th>Temperature</th>
                            <th>Complaint</th>
                            <th>Diagnosis</th>
                            <th>Medicine</th>
                            <th>Exams/Results</th>
                            <th>Acts</th>
                            <th>Fever History</th>
                            <th>Case Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $i = 0;
                        $j = 0;
                        $tot = 0;
                        if (isset($_POST['user'], $_POST['p1'], $_POST['p2']) && $_POST['p1'] !== '' && $_POST['p2'] !== '') {
                            $user = $_POST['user'];
                            $p1 = $_POST['p1'];
                            $p2 = $_POST['p2'];


                            $med = "SELECT DISTINCT 
                        o.client_id AS client_id,
                        p.beneficiary,
                        i.insurance,
                        p.sector,
                        p.cellule,
                        p.village,
                        p.sex,
                        p.age,
                        p.department_aff,
                        o.date,
                        o.service AS service
                    FROM 
                        orders o
                    JOIN 
                        patients p ON o.client_id = p.patient_id
                    LEFT JOIN 
                        insurance_patients ip ON p.insurance_id = ip.id
                    LEFT JOIN 
                        insurances i ON ip.insu_id = i.id
                    WHERE 
                        o.user = '$user'
                        AND o.date BETWEEN '$p1' AND '$p2'
                    ORDER BY 
                        o.date;
                    ";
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
                                $sector = $rowmed['sector'];
                                $village_id = $rowmed['village'];
                                $cellule = $rowmed['cellule'];
                                $cell_id = $rowmed['cellule'];
                                $dob = $rowmed['age'];
                                $insur = $rowmed['insurance'];
                                $servic = $rowmed['service'];
                                $datex = $rowmed['date'];
                                $agedate = $dob;
                                // $age=strtotime($agedate);
                                $today = date('Y-m-d');
                                $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                                $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                                $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
                                $sexe = $rowmed['sex'];
                                switch ($servic) {
                                    case "1":
                                        $service1 = 'OPD ADULTS';
                                        break;
                                    case "2":
                                        $service1 = 'CPN';
                                        break;
                                    case "3":
                                        $service1 = 'OPTHALMOLOGY';
                                        break;
                                    case "4":
                                        $service1 = 'PF';
                                        break;
                                    case "5":
                                        $service1 = 'Maternity';
                                        break;
                                    case "6":
                                        $service1 = 'ARV';
                                        break;
                                    case "7":
                                        $service1 = 'OPD KIDS';
                                        break;
                                    case "8":
                                        $service1 = 'SURGERY';
                                        break;
                                    case "9":
                                        $service1 = 'DENTISTRY';
                                        break;
                                    case "10":
                                        $service1 = 'NCDs';
                                        break;
                                    case "11":
                                        $service1 = 'MENTAL HEALTH';
                                        break;
                                    case "12":
                                        $service1 = 'BABYL';
                                        break;
                                    case "13":
                                        $service1 = 'EMERGENCY';
                                        break;
                                    case "14":
                                        $service1 = 'ECHOGRAPHY';
                                        break;
                                    case "15":
                                        $service1 = 'PHYSIOTHERAPY';
                                        break;
                                    // case "16":
                                    //   $service1 = 'OPTHALMOLOGY';
                                    //   break;
                                    default:
                                        //echo "No Insurance";
                                }
                                if ($sexe == 1) {
                                    $sexe = 'M';
                                } elseif ($sexe == 2) {
                                    $sexe = 'F';
                                }

                                if ($insur !== 'MUSA') {
                                    $department = 'Z';
                                } else {
                                    $department = $rowmed['department_aff'];
                                }
                                //echo '<tr>
                                if ($i % 2 == 0)
                                    echo '<tr bgcolor="#D9FFD9">';
                                else
                                    echo '<tr>';
                                echo '<td>' . $i . '</td>';
                                echo '<td><span class="badge bg-primary">' . $client . '</span></td>';
                                echo '<td><strong>' . $ben . '</strong></td>';

                                echo '<td>';
                                $retval_las = mysqli_query($link, "SELECT sector, district FROM sectors_client, districts_client WHERE sectors_client.district_id = districts_client.district_id AND sectors_client.sector_id = $sector");
                                if (!$retval_las) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
                                    echo '<span class="text-muted">' . $rowlas['district'] . '</span>';
                                }
                                echo '</td>';

                                echo '<td>';
                                $retval_las = mysqli_query($link, "SELECT sector, district FROM sectors_client, districts_client WHERE sectors_client.district_id = districts_client.district_id AND sectors_client.sector_id = $sector");
                                if (!$retval_las) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
                                    echo '<span class="text-muted">' . $rowlas['sector'] . '</span>';
                                }
                                echo '</td>';
                                $chkStmt = $dbh->prepare("SELECT * FROM villages WHERE village_id = :vill");
                                $chkStmt->bindParam(":vill", $village_id, PDO::PARAM_INT);
                                if ($chkStmt->execute()) {
                                    $result = $chkStmt->fetch(PDO::FETCH_ASSOC);
                                    $vil = $result['village'];
                                    $cell_id = $result['cell_id'];
                                    $ckStt = $dbh->prepare("SELECT * FROM cells_client WHERE cell_id = :cell");
                                    $ckStt->bindParam(":cell", $cell_id, PDO::PARAM_INT);
                                    if ($ckStt->execute()) {
                                        $resultt = $ckStt->fetch(PDO::FETCH_ASSOC);
                                        $cel = $resultt['cell'];
                                    }
                                } else {
                                    $error = $chkStmt->errorInfo();
                                    echo "Error: " . $error[2];
                                }
                                ///
                                echo '<td>' . $cel . '</td>';
                                echo '<td>' . $vil . '</td>';
                                echo '<td><span class="badge ' . ($sexe == 'M' ? 'bg-info' : 'bg-warning') . '">' . $sexe . '</span></td>';
                                echo '<td class="text-muted small">' . $dob . '</td>';

                                if ($years != 0 && $months >= 12) {
                                    echo '<td><span class="badge bg-success">' . $years . ' Years</span></td>';
                                } elseif ($months != 0 && $months < 12) {
                                    echo '<td><span class="badge bg-info">' . $months . ' Months</span></td>';
                                } elseif ($days != 0 && $days <= 31 && $months == 0) {
                                    echo '<td><span class="badge bg-warning">' . $days . ' Days</span></td>';
                                }

                                echo '<td><span class="badge bg-secondary">' . $department . '</span></td>';
                                echo '<td>';
                                $query = "SELECT indicator_id FROM evaluations_old WHERE indicator_id IN (21, 22, 23, 24, 25) AND evaluations_old.client_id=$client AND  evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                                $result = mysqli_query($link, $query);
                                if ($result) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        switch ($row['indicator_id']) {
                                            case 21:
                                                echo '<span class="status-badge status-positive">A</span> ';
                                                break;
                                            case 22:
                                                echo '<span class="status-badge status-negative">H</span> ';
                                                break;
                                            case 23:
                                                echo '<span class="status-badge status-positive">R</span> ';
                                                break;
                                            case 24:
                                                echo '<span class="status-badge status-negative">C</span> ';
                                                break;
                                            case 25:
                                                echo '<span class="status-badge status-no-result">D</span> ';
                                                break;
                                            default:
                                                echo '<span class="status-badge status-no-data">No Outcome</span>';
                                                break;
                                        }
                                    }
                                }
                                echo '</td>';

                                echo '<td><span class="badge bg-info">' . $insur . '</span></td>';
                                echo '<td class="text-muted small">' . $datex . '</td>';
                                echo '<td><span class="badge bg-primary">' . $service1 . '</span></td>';
                                echo '<td>';
                                $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=37 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                                $retvalp = mysqli_query($link, $med);
                                if (!$retvalp) {
                                    die('Could not get data5: ' . mysqli_error($link));
                                }
                                if (mysqli_num_rows($retvalp) > 0) {
                                    while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                                        echo '<span class="badge bg-danger">' . $defrowpr['value'] . '°C</span> ';
                                    }
                                } else {
                                    echo '<span class="status-badge status-no-data">NO TEMP</span>';
                                }
                                echo '</td>';

                                echo '<td>';
                                $medd = "SELECT DISTINCT plaintes.plainte FROM evaluations_old, plaintes WHERE evaluations_old.indicator_id=9 AND evaluations_old.value=plaintes.id AND evaluations_old.date='$datex' AND evaluations_old.client_id='$client' AND evaluations_old.date BETWEEN '$p1' AND '$p2' ORDER BY plaintes.plainte DESC";
                                $retvalp = mysqli_query($link, $medd);
                                if (!$retvalp) {
                                    die('Could not get data5: ' . mysqli_error($link));
                                }
                                if (mysqli_num_rows($retvalp) > 0) {
                                    while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                                        echo '<small class="text-muted">• ' . $defrowpr['plainte'] . '</small><br>';
                                    }
                                } else {
                                    echo '<span class="status-badge status-no-data">NO COMPLAINT</span>';
                                }
                                echo '</td>';
                                echo '<td>';
                                $med1 = "SELECT diagnostic FROM diag_client,diagnostic WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diagnostic.id AND diag_client.date BETWEEN '$p1' AND '$p2' ";
                                $retvalmed1 = mysqli_query($link, $med1);
                                if (!$retvalmed1) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
                                    echo '- ' . $rowmed1['diagnostic'] . '<br>';
                                }
                                echo '</td>';
                                echo '<td>';

                                $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$servic' ORDER BY orders.item ASC ";

                                $retvalper = mysqli_query($link, $defper);
                                if (!$retvalper) {
                                    die('Could not get data3: ' . mysqli_error($link));
                                }
                                while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                                    echo ' - ' . $defrowper['description'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
                                }
                                echo '</td>';
                                echo '<td>';
                                if ($color == 'opd') {
                                    $retvalmed1 = mysqli_query($link, "SELECT english,date FROM diag_client,diags WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diags.id AND diag_client.date BETWEEN '$p1' AND '$p2'");

                                    $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
                                } elseif ($color == 'opd_only') {
                                    $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
                                } else {
                                    $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$service' ORDER BY orders.item ASC ";
                                }
                                $retvalper = mysqli_query($link, $defper);
                                if (!$retvalper) {
                                    die('Could not get data3: ' . mysqli_error($link));
                                }
                                while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                                    echo ' - ' . $defrowper['description'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
                                }
                                echo '</td>';
                                echo '<td>';
                                $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$client AND orders.type='laboratoire' AND orders.date BETWEEN '$p1' AND '$p2' AND orders.date='$datex'";
                                $retval = mysqli_query($link, $products);
                                if (!$retval) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                    $j++;
                                    $itm = $row['item'];
                                    $clts = $row['client_id'];

                                    echo '<div style=" border-bottom:1px solid #000;"><b>&nbsp;- ' . $row['act'] . '</b>';

                                    $pos = "SELECT pos_neg_result, comment, client_id, date FROM lab_results WHERE exam_id='$itm' AND client_id=$clts";
                                    $retval1 = mysqli_query($link, $pos);

                                    if (!$retval1) {
                                        die('Could not get data: ' . mysqli_error($link));
                                    }

                                    $found = false; // Add this flag

                                    while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                                        $azm = $rowp['pos_neg_result'];
                                        $azc = $rowp['comment'];
                                        $clt = $rowp['client_id'];
                                        $found = true;

                                        if ($azm == 1 && $clt == $clts) {
                                            echo '<b>(<font color="red">Positive</font>)</b></div><br>';
                                        } elseif ($azm == 3 && $clt == $clts) {
                                            echo '<b>(<font color="green">Negative</font>)</b></div><br>';
                                        } elseif ($azc != '' && $clt == $clts) {
                                            echo '<b>(<font color="blue">' . $azc . '</font>)</b></div><br>';
                                        }
                                    }

                                    if (!$found) {
                                        // No rows were returned
                                        echo '<b>(<font color="red">No results</font>)</b>';
                                    }


                                    // echo'<br>';			 				  
                                }
                                echo '</td>';
                                echo '<td width="75">';
                                $defper = "SELECT * FROM orders,acts WHERE orders.date='$datex' AND orders.client_id=$client AND orders.date BETWEEN '$p1' AND '$p2'AND orders.item=acts.act_id AND orders.type='soins' ORDER BY item ASC";
                                $retvalper = mysqli_query($link, $defper);
                                if (!$retvalper) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                                    echo ' - ' . $defrowper['act'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
                                }
                                echo '</td>';
                                echo '<td width="75">';
                                $med = "SELECT * FROM evaluations_old WHERE evaluations_old.client_id = $client AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                                $retvalp = mysqli_query($link, $med);
                                if (!$retvalp) {
                                    die('Could not get data5: ' . mysqli_error($link));
                                }
                                if (mysqli_num_rows($retvalp) > 0) {
                                    while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                                        if ($defrowpr['indicator_id'] == 35)
                                            echo ' - YES <br>';
                                        if ($defrowpr['indicator_id'] == 36)
                                            echo ' - NO <br>';
                                    }
                                }
                                echo '</td>';
                                echo '<td width="75">';
                                $med = "SELECT * FROM evaluations_old WHERE evaluations_old.client_id = $client AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                                $retvalp = mysqli_query($link, $med);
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
                                echo '</td>';
                                echo '<td>';
                                echo '</tr>';
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="js/jquery-3.6.0.min.js"></script>
    <script src="js/jquery.dataTables.min.js"></script>
    <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#reportConsTable').DataTable({
                "pageLength": 25,
                "responsive": true,
                "scrollX": true,
                "order": [
                    [0, "desc"]
                ],
                "language": {
                    "search": "Search records:",
                    "lengthMenu": "Show _MENU_ entries",
                    "info": "Showing _START_ to _END_ of _TOTAL_ entries",
                    "paginate": {
                        "first": "First",
                        "last": "Last",
                        "next": "Next",
                        "previous": "Previous"
                    }
                }
            });
        });
    </script>
</body>

</html>