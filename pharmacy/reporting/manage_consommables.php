<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Laboratory - Home</title>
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
        background-color: #CCCCCC;
        padding: 20px;
        border-radius: 5px;
    }

    .btn-custom {
        background-color: #007bff;
        /* Bootstrap primary color */
        color: #fff;
        border: none;
    }

    .btn-custom:hover {
        background-color: #0056b3;
        /* Darker primary color */
    }

    .print {
        background-color: #007bff;
        color: #fff;
        border: none;
        cursor: pointer;
        padding: 0.5em;
        margin: 0.5em 0.5em 0.5em;
    }
    </style>
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>

<body>
    <?php include "../section/sidenav-reporting.html"; ?>
    <div class="container-fluid">
        <div class="container" style="height: 95vh; overflow: auto;">
            <!-- header section -->
            <?php
			require "../../php/header.php";
			require "../../link.php";
			createHeaderPharmacy('home', $_SESSION['name'], 'Consommation medicament');
			?>
            <!-- header section end -->

            <!-- form content -->
            <!-- <div class="row"> -->
            <div style="width:100%; height:575px; border: 1px solid #09F; overflow:auto;background-color:#FFF;">
                <div class="container mt-5">
                    <div class="form-container">
                        <form action="manage_consommables.php" method="post">
                            <div class="form-row align-items-center">
                                <div class="col-auto">
                                    <label class="sr-only" for="startDate">Period: From</label>
                                    <input type="date" class="form-control mb-2" id="startDate" name="p1"
                                        value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="col-auto">
                                    <label class="sr-only" for="endDate">To</label>
                                    <input type="date" class="form-control mb-2" id="endDate" name="p2"
                                        value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="col-auto">
                                    <button type="submit" class="btn btn-custom mb-2">OK</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <?php
					if (isset($_POST['p1']) && ($_POST['p2'])) {
						$p1 = $_POST['p1'];
						$p2 = $_POST['p2'];
						echo '<form action="print_consommation.php" method="POST" target="_blank">';
						echo '<input type="hidden"  name="p1" value="' . $p1 . '">';
						echo '<input type="hidden"  name="p2" value="' . $p2 . '">';
						echo '<button class="print" ><span>Print</span></button></form>';
					}
					?>
                    <!-- <div class="container mt-5"> -->
                    <table class="table table-bordered table-striped" style="font-size: 15px;">
                        <?php
						if (isset($_POST['p1']) && isset($_POST['p2'])) {
							$p1 = $_POST['p1'];
							$p2 = $_POST['p2'];
							echo '<thead class="thead-light">
                        <tr>
                            <th colspan="6">From: <b><i><u>' . htmlspecialchars($p1) . '</u></i> To: <i><u>' . htmlspecialchars($p2) . '</u></i></b></th>
                        </tr>
                      </thead>';
						}
						?>
                        <thead class="thead-dark">
                            <tr>
                                <th>No</th>
                                <th>DESIGNATION</th>
                                <th>CONSUMED QTY</th>
                                <th>AMOUNT</th>
                                <th>ACTUAL STOCK</th>
                                <th>STOCK VALUE</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php {
								$i = 0;
								$firstprev = 0;
								//find the month
								$tot = 0;
								$totstock = 0;
								// Get the list of medicines consumed in the given period

								if (isset($_POST['p1']) && isset($_POST['p2'])) {
									$p1 = $_POST['p1'];
									$p2 = $_POST['p2'];
								} else {
									$p1 = date('Y-m-d');
									$p2 = date('Y-m-d');
								}
								$med = "SELECT DISTINCT item,description FROM orders,products WHERE orders.item=products.prod_id AND orders.date BETWEEN '$p1' AND '$p2' AND orders.type='med' AND products.code NOT IN ('0000') ORDER BY description ASC";
								$retvalmed = mysqli_query($link, $med);
								if (! $retvalmed) {
									die('Could not get data: 1' . mysqli_error($link));
								}
								while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
									$i++;
									if ($i % 2 == 0)
										echo '<tr bgcolor="#D9FFD9">';
									else
										echo '<tr>';
									$med = $rowmed['item'];
									$pod = $rowmed['description'];
									echo '<td>' . $i . '</td>';
									echo '<td>' . $pod . '</td>';
									$med1 = "SELECT SUM(orders.quantity) AS total_qty, orders.unityp,products.prod_id, products.qtty  FROM orders, products WHERE orders.type='med' AND orders.item='$med' AND orders.date BETWEEN '$p1' AND '$p2' AND products.description='$pod' AND products.code NOT IN ('0000') GROUP BY products.prod_id, orders.unityp,products.qtty";
									$retvalmed1 = mysqli_query($link, $med1);
									if (!$retvalmed1) {
										die('Could not get data: 2' . mysqli_error($link));
									}
									while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
										$pro_id = $rowmed1['prod_id'];

										$conso = $rowmed1['total_qty'];
										$medcost = $conso * $rowmed1['unityp'];
										echo '<td class="text-danger font-weight-bold">' . $conso  . '</td>';
										echo '<td>' . number_format($medcost, 2) . '</td>';

										// Get the quantity remaining for products
										$section = "SELECT SUM(order_qtty) AS totalreq FROM req, req_code WHERE req.prod_id='$pro_id' AND req_code.date BETWEEN '$p1' AND '$p2' ";
										$retval = mysqli_query($link, $section);
										if (!$retval) {
											die('Could not get data: 3' . mysqli_error($link));
										}
										$totalreq = 0;
										while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
											$totalreq = $row['totalreq'];
										}
										$section = "SELECT prev_qtty FROM req, req_code WHERE req.prod_id='$pro_id' AND req_code.date BETWEEN '$p1' AND '$p2' ORDER BY req_code.time DESC LIMIT 1  ";
										$retval = mysqli_query($link, $section);
										if (!$retval) {
											die('Could not get data: 4' . mysqli_error($link));
										}
										while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
											$firstprev = $row['prev_qtty'];
										}
										$a = $totalreq + $firstprev;
										$rest = $a - $conso;
										echo '<td>' . $rowmed1['qtty'] . '</td>';
										$stockcost = $rowmed1['qtty'] * $rowmed1['unityp'];
										echo '<td>' . number_format($stockcost, 2) . '</td>';
									}
									$tot += $medcost;
									$totstock += $stockcost;
									echo '</tr>';
								}
								echo '<tfoot class="thead-light">
                            <tr>
                                <th colspan="3">TOTAL</th>
                                <td><strong>' . number_format($tot, 2) . '</strong></td>
                                <td></td>
                                <td><strong>' . number_format($totstock, 2) . '</strong></td>
                            </tr>
                          </tfoot>';
							}
							?>
                        </tbody>
                    </table>
                </div>
                <br />
            </div>
            <!-- &nbsp;&nbsp;&nbsp;UNDERCOSTRUCTION -->
        </div>

    </div>
    </div>
</body>

</html>