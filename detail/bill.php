<input type="hidden" id="code" value="<?php echo $code; ?>" />
<input type="hidden" id="date" value="<?php echo $date; ?>" />
<input type="hidden" id="insu" value="<?php echo $insu; ?>" />
<input type="hidden" id="percentage" value="<?php echo $perc; ?>" />
<input type="hidden" id="categorie" value="<?php echo $cat; ?>" />
<?php
include(__DIR__ . '/../link.php');
session_start();
//error_reporting(E_ERROR | E_PARSE);
$user = $_SESSION['name'];
$paid = 0;
if (isset($_POST['paid'])) {
	$paid = 1;
}
//get info about the client 
$client_id = $_GET['id'];
$client_idd = $_GET['id'];
$date = $_GET['date'];
$catt = $_GET['cat'];
$clientinfo = "SELECT p.beneficiary, ip.categorie, i.insurance FROM patients p
LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
LEFT JOIN insurances i ON ip.insu_id = i.id
WHERE patient_id=$client_id ";
$retvalmed1 = mysqli_query($link, $clientinfo);
if (!$retvalmed1) {
	die('Could not get data: ' . mysqli_error($link));
}
while ($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
	$name = $row['beneficiary'];
	$cat = $row['categorie'];
	$insu = $row['insurance'];
}
// end of getting info about the client 
//get the address of health facility
$med1 = "SELECT *  FROM address ";
$retvalmed1 = mysqli_query($link, $med1);
if (!$retvalmed1) {
	die('Could not get data: ' . mysqli_error($link));
}
while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
	$ds = $rowmed1['district'];
	$hc = $rowmed1['hc'];
}
//end of address
function tm($insu, $total_in, $cat, $total, $total_not, $client_id, $date, $user, $no, $name, $paid, $tamb)
{
	require_once('../link2.php'); // Make sure this includes the Database class

	$database = new Database();
	$conn = $database->connect();

	global $ticket;
	global $item;
	global $type;
	global $due_insu;
	global $due_client;

	$period = date("F-Y", strtotime($date));

	if (in_array($insu, ['MUSA', 'PRIVE', 'Save the Children', 'PRISONER'])) {
		$ticket = 0;
	}

	if ($insu == 'PRIVE' || $insu == 'GBV') {
		$cat = 0;
	}

	$item = 'TM-' . $insu;
	$type = 'TM';

	$ticket = ($total_in * ($cat / 100)) - $tamb;
	$due = $total_in - $ticket;

	$due_client = $ticket + $total_not + $tamb;

	if ($insu == 'PRIVE' || $insu == 'GBV') {
		$due_client = $total;
	} elseif ($insu == 'INDIGENT') {
		$due_client = 0;
	}

	if ($paid == 1) {
		if (!in_array($insu, ['PRIVE', 'MUSA', 'Save the Children', 'PRISONER', 'GBV'])) {
			if ($ticket > 0) {
				$stmt = $conn->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, period, date, insured, user) VALUES (:client_id, :item, :type, 1, :unityp, :period, :date, 0, :user)");
				$stmt->execute([':client_id' => $client_id, ':item' => $item, ':type' => $type, ':unityp' => $ticket, ':period' => $period, ':date' => $date, ':user' => $user]);
			}

			// Get the inserted order_id
			$stmt = $conn->prepare("SELECT order_id FROM orders WHERE client_id = :client_id AND type = 'TM' AND date = :date ORDER BY order_id DESC LIMIT 1");
			$stmt->execute([
				':client_id' => $client_id,
				':date' => $date
			]);
			$order_id = $stmt->fetchColumn();

			if ($ticket > 0 && $order_id) {
				$stmt = $conn->prepare("INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date,active) VALUES (:receipt_id, :client_id, :order_id, :receipt_date, :active)");
				$stmt->execute([
					':receipt_id' => $no,
					':client_id' => $client_id,
					':order_id' => $order_id,
					':receipt_date' => $date,
					':active' => $order_id
				]);
			}
		}
	}
}


//generating the receipt number
$no = 0;
$number = "SELECT receipt_id  FROM receipts  ORDER BY receipt_id DESC LIMIT 1";
$retvalmed1 = mysqli_query($link, $number);
if (!$retvalmed1) {
	die('Could not get data: ' . mysqli_error($link));
}
while ($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
	$no = $row['receipt_id'];
}
$no = $no + 1;
function prive($client_id, $date, $insu, $no, $client_idd, $name, $user, $paid, $cat)
{
	require_once('../link2.php');
	$database = new Database();
	$pdo = $database->connect();

	global $total, $total_not, $total_in, $tamb;
	$total = $total_not = $total_in = $tamb = 0;

	try {
		if (in_array($insu, ['MUSA', 'Save the Children', 'PRISONER'])) {
			$stmt = $pdo->prepare("SELECT * FROM orders WHERE client_id = :client_id AND date = :date AND (insured = 0 OR type = 'ambulance') AND status = 0");
		} else {
			$stmt = $pdo->prepare("SELECT * FROM orders WHERE client_id = :client_id AND date = :date AND status = 0");
		}
		$stmt->execute(['client_id' => $client_id, 'date' => $date]);
		$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

		foreach ($orders as $row) {
			$item = $row['item'];
			$qtty = $row['quantity'];
			$unitp = $row['unityp'];
			$order_id = $row['order_id'];
			$typ = $row['type'];
			$insured = $row['insured'];

			// Determine query based on type
			if (in_array($typ, ['soins', 'consultation', 'laboratoire', 'hospitalisation'])) {
				$actsSQL = "SELECT * FROM orders, acts WHERE orders.client_id = :client_id AND orders.item = :item AND orders.item = acts.act_id AND orders.date = :date AND orders.status = 0 AND orders.order_id = :order_id";
				if (in_array($insu, ['MUSA', 'Save the Children', 'PRISONER'])) {
					$actsSQL .= " AND orders.insured = 0";
				}
				$stmtActs = $pdo->prepare($actsSQL);
				$stmtActs->execute([
					'client_id' => $client_id,
					'item' => $item,
					'date' => $date,
					'order_id' => $order_id
				]);
				foreach ($stmtActs as $rowz) {
					if (!in_array($item, [10, 11, 12, 113, 114, 115, 110, 111, 112, 127, 125, 124, 126, 133, 130, 131, 132])) {
						echo $rowz['act'] . " ({$rowz['quantity']}x{$rowz['unityp']})=" . ($rowz['unityp'] * $rowz['quantity']) . "<br>";
					}
				}
			}

			if ($typ === 'ambulance') {
				$ambuSQL = "SELECT * FROM orders, acts WHERE orders.client_id = :client_id AND orders.item = :item AND orders.item = acts.act_id AND orders.date = :date AND orders.status = 0 AND orders.order_id = :order_id";
				if (in_array($insu, ['MUSA', 'Save the Children', 'PRISONER'])) {
					$ambuSQL .= " AND orders.type = 'ambulance'";
				}
				$stmtAmbu = $pdo->prepare($ambuSQL);
				$stmtAmbu->execute([
					'client_id' => $client_id,
					'item' => $item,
					'date' => $date,
					'order_id' => $order_id
				]);
				foreach ($stmtAmbu as $rowz) {
					if ($insu === 'MUSA' || $insu === 'Save the Children' || $insu === 'PRISONER') {
						if ($cat != 1) {
							echo "TM-Ambulance ({$rowz['quantity']}x{$rowz['unityp']})*10%=" . (($rowz['unityp'] * $rowz['quantity']) * 0.1) . "<br>";
						}
					} else {
						echo $rowz['act'] . " ({$rowz['quantity']}x{$rowz['unityp']})=" . ($rowz['unityp'] * $rowz['quantity']) . "<br>";
					}
				}
			}

			if ($typ === 'TM') {
				echo "{$item} ({$qtty}x{$unitp})=" . ($unitp * $qtty) . "<br>";
			}

			if ($typ === 'consommable') {
				$consSQL = "SELECT * FROM orders, consommables WHERE orders.client_id = :client_id AND orders.item = :item AND orders.item = consommables.id AND orders.date = :date AND orders.status = 0 AND orders.order_id = :order_id";
				if (in_array($insu, ['MUSA', 'Save the Children', 'PRISONER'])) {
					$consSQL .= " AND orders.insured = 0";
				}
				$stmtCons = $pdo->prepare($consSQL);
				$stmtCons->execute([
					'client_id' => $client_id,
					'item' => $item,
					'date' => $date,
					'order_id' => $order_id
				]);
				foreach ($stmtCons as $roz) {
					if ($item != 288) {
						echo $roz['name_consommable'] . " ({$roz['quantity']}x{$roz['unityp']})=" . ($roz['unityp'] * $roz['quantity']) . "<br>";
					}
				}
			}

			if ($typ === 'med') {
				$medSQL = "SELECT * FROM orders, products WHERE orders.client_id = :client_id AND orders.item = :item AND orders.item = products.prod_id AND orders.date = :date AND orders.status = 0 AND orders.order_id = :order_id";
				if (in_array($insu, ['MUSA', 'Save the Children', 'PRISONER'])) {
					$medSQL .= " AND orders.insured = 0";
				}
				$stmtMed = $pdo->prepare($medSQL);
				$stmtMed->execute([
					'client_id' => $client_id,
					'item' => $item,
					'date' => $date,
					'order_id' => $order_id
				]);
				foreach ($stmtMed as $rozt) {
					echo $rozt['description'] . " ({$rozt['quantity']}x{$rozt['unityp']})=" . ($rozt['unityp'] * $rozt['quantity']) . "<br>";
				}
			}

			// Billing calculations
			if ($typ == 'ambulance' && $cat > 1 && $cat != 100) {
				$tot = ($qtty * $unitp) / 10;
			} elseif ($typ == 'ambulance' && $cat == 1) {
				$tot = 0;
			} else {
				$tot = $qtty * $unitp;
			}

			$total += $tot;

			if ($typ == 'ambulance' && $cat == 15) {
				$tamb = ($qtty * $unitp) * 0.15;
			}

			if ($insured == 1) {
				$total_in += $qtty * $unitp;
			} elseif ($insured == 0) {
				$total_not += $tot;
			}

			// Receipt insert
			if ($paid == 1) {
				$insertSQL = "INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date,active) VALUES (:receipt_id, :client_id, :order_id, :receipt_date, :active)";
				$stmtInsert = $pdo->prepare($insertSQL);

				if (in_array($insu, ['PRIVE', 'MUSA', 'Save the Children', 'PRISONER'])) {
					if ($typ == 'ambulance' && $cat == 1) {
						// skip
					} elseif ($typ == 'ambulance' && $cat == 100) {
						$stmtInsert->execute([
							':receipt_id' => $no,
							':client_id' => $client_id,
							':order_id' => $order_id,
							':receipt_date' => $date,
							':active' => $order_id
						]);
					} elseif ($typ == 'ambulance') {
						$mamba = ($unitp * $qtty) * 0.1;
						$stmtInsert->execute([
							':receipt_id' => $no,
							':client_id' => $client_id,
							':order_id' => $order_id,
							':receipt_date' => $date,
							':active' => $order_id
						]);
					} else {
						$stmtInsert->execute([
							':receipt_id' => $no,
							':client_id' => $client_id,
							':order_id' => $order_id,
							':receipt_date' => $date,
							':active' => $order_id
						]);
					}
				} else {
					if ($insured == 0) {
						$stmtInsert->execute([
							':receipt_id' => $no,
							':client_id' => $client_id,
							':order_id' => $order_id,
							':receipt_date' => $date,
							':active' => $order_id
						]);
					} elseif ($typ == 'ambulance') {
						$stmtInsert->execute([
							':receipt_id' => $no,
							':client_id' => $client_id,
							':order_id' => $order_id,
							':receipt_date' => $date,
							':active' => $order_id
						]);
					}
				}
			}
		}
	} catch (PDOException $e) {
		die("PDO Error: " . $e->getMessage());
	}
}

?>
<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
    <style>
    .printme {
        background-color: #CCC;
    }

    .button {
        border: hidden;
        display: inline-block;
        border-radius: 4px;
        background-color: #096;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        padding: 10px;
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
        content: '>>';
        position: absolute;
        opacity: 0;
        top: 0;
        right: -20px;
        transition: 0.5s;
    }

    .button:hover span {
        padding-right: 25px;
    }

    .button1 {

        border: hidden;
        display: inline-block;
        border-radius: 4px;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        padding: 3px;
        width: auto;
        transition: all 0.5s;
        cursor: pointer;
        margin: 2px;
        background-image: url(img/print-button.png);
        background-repeat: no-repeat;
    }

    .button1 span {
        cursor: pointer;
        display: inline-block;
        position: relative;
        transition: 0.5s;
    }

    .button:hover span:after {
        opacity: 1;
        right: 0;
    }

    .test:hover {
        background-color: #F4F4F4;
    }

    input,
    select {
        border: 1px solid #069;
        height: 17px;
        padding-left: 30px;
        font-size: 16px;
    }
    </style>

    <script>
    function printDiv(printme) {
        var printContents = document.getElementById(printme).innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
    }
    </script>
</head>

<body>

    <?php
	if ($paid == 0) {

	?>
    <div class="printme" id="printMe"
        style="position: fixed; background-color:#FFF;  overflow: auto; height: 220px; box-shadow:0px 0px  10px 0px;  width: 230px; top: 1px; border:solid 3px #000000; left:10px;">

        <?php
	}

	if ($paid == 1) {
		?>
        <div class="printme" id="printMe"
            style="position: fixed; background-color:#FFF;  overflow: auto; height: 220px; box-shadow:0px 0px  10px 0px;  width: 230px; top: 1px; border:solid 3px #00CC00; left:10px;">

            <?php
		}

			?>

            <font size="-2" face="Tahoma, Geneva, sans-serif">
                <center>
                    <strong>RECEIPT</strong><br />
                    -------------------------------------<br />
                    <!-- _________________________<br /> -->
                    <table class="table table-sm table-borderless mb-1">
                        <tbody id="orders-body" class=" justify-content-between "></tbody>
                    </table>
                    -------------------------------------<br />

                    <div class="d-flex justify-content-between ">
                        <span><strong>TOTAL</strong></span>
                        <span id="total-amount"><strong>0 RWF</strong></span>
                    </div>
                    <?php if (!in_array($insu, ['PRIVE', 'MUSA'])) : ?>
                    <div class="d-flex justify-content-between">
                        <span><strong>Total (insured):</strong></span>
                        <span id="total-insured"><strong>0 RWF</strong></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span><strong>Total (not insured):</strong></span>
                        <span id="total-not-insured"><strong>0 RWF</strong></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span><strong>TM:</strong></span>
                        <span id="tm-amount"><strong>0 RWF</strong></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span><strong>TM-Ambulance:</strong></span>
                        <span id="tm-ambulance-amount"><strong>0 RWF</strong></span>
                    </div>
                    <div class="d-flex justify-content-between h6">
                        <span><strong>TOTAL DUE:</strong></span>
                        <span id="tot-due-amount"><strong>0 RWF</strong></span>
                    </div>
                    <?php endif; ?>

                    <hr style="border:1px solid #000;" />
                    Dateeeee: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?><br />
                    By: <?php echo $_SESSION['name'] ?? ''; ?><br />
                </center>
            </font>
        </div>
        <?php
			if ($paid == 1)
				mysqli_query($link, "UPDATE orders SET status ='1'  WHERE client_id =$client_id AND date='$date'");
			?>

        <?php
			//3£££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££333
			$user = $_SESSION['name'];
			$levels = null;
			$query = "SELECT * FROM users WHERE username='$user'";
			$retvalmed = mysqli_query($link, $query);
			if (!$retvalmed) {
				die('Could not get data: ' . mysqli_error($link));
			}

			while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
				$fullname = $rowmed['fullname'];
				$post = $rowmed['post'];
				$username = $rowmed['username'];
				$levels = $rowmed['levels'];
				$user = $_SESSION['name'];
			}

			//3££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££
			if ($paid == 1) {
			?>
        <button style="position: absolute; left: 221px; top: 100px;" class="button"
            onclick="printDiv('printMe')"><span>Print</span></button>
        <?php
			}
			?>
        <?php
			//3£££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££333
			$user = $_SESSION['name'];
			$query = "SELECT * FROM users WHERE username='$user'";
			$retvalmed = mysqli_query($link, $query);
			if (!$retvalmed) {
				die('Could not get data: ' . mysqli_error($link));
			}
			while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
				$fullname = $rowmed['fullname'];
				$post = $rowmed['post'];
				$username = $rowmed['username'];
				$levels = $rowmed['levels'];
				$user = $_SESSION['name'];
			}

			//3££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££
			if ($paid == 0 && $total > 0) {
			?>
        <form action="bill.php?id=<?php echo $client_id; ?>&date=<?php echo $date; ?>" method="post">
            <input type="hidden" name="paid" value="1">
            <button style="position: absolute; left: 247px; top: 3px;" class="button"><span>PAYER</span></button>
        </form>
        <?php
			}
			?>
        <!-- <a href="fiche_display_client.php?client=<?= $client_id; ?>" style="position: absolute; left: 247px; top: 180px;" class="button" target="_blank"><span>PRINT FICHE DU PATIENT</span></a> -->
</body>

</html>