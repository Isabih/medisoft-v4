<!DOCTYPE html
    PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <title>.::MEDICAMENTS</title>
    <?php
	error_reporting(E_ERROR | E_PARSE);
	session_start();
	if (!$_SESSION['name']) {
		header("Location: login.php");
		exit;
	}
	$name = $_SESSION['name'];
	?>
    <?php
	include(__DIR__ . '/link.php');
	?>
    <style>
    .coment:hover {
        box-shadow: 0px 0px 10px 0px #000;
        background-color: #C5E2E2;
    }

    .button {
        border: hidden;
        display: inline-block;
        border-radius: 4px;
        background-color: #069;
        color: #FFFFFF;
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
        content: '»';
        position: absolute;
        opacity: 0;
        top: 0;
        right: -20px;
        transition: 0.5s;
    }

    .button:hover span {
        padding-right: 25px;
    }

    .button:hover span:after {
        opacity: 1;
        right: 0;
    }

    input,
    select {
        border: 1px solid #069;
        height: 22px;
        padding-left: 30px;
        font-size: 16px;
    }
    </style>
</head>

<body bgcolor="">
    <?php
	if (isset($_POST['receipt'])) {
		$receipt = (int) $_POST['receipt']; // Cast to integer for security
		$i = 1;
		$tm = 0;

		$query = "SELECT receipts.*, patients.* 
        FROM receipts 
        LEFT JOIN patients ON receipts.client_id = patients.patient_id 
        WHERE receipts.receipt_id = $receipt 
        LIMIT 1
    ";

		$result = mysqli_query($link, $query);

		if (!$result) {
			die('Could not get data: ' . mysqli_error($link));
		}

		if ($row = mysqli_fetch_assoc($result)) {
			$id     = $row['patient_id'];
			$date   = $row['receipt_date'];
			$cname  = $row['beneficiary'];
			$active = $row['active'];
			$tm2    = mb_substr($row['item'], 0, 2);

			if ($tm2 === 'TM' && $tm == 0) {
				$tm = $row['unitp'];
			}

			echo '<strong>Name:</strong> ' . htmlspecialchars($cname) . '<br>';
			echo '<strong>Date:</strong> ' . htmlspecialchars($date) . '<br>';
			echo '<strong>client:</strong> ' . htmlspecialchars($id) . '<br>';
			echo '<strong>Receipt#:</strong> ' . htmlspecialchars($row['receipt_id']) . '<br>';
		} else {
			echo 'No data found for receipt #' . htmlspecialchars($receipt);
		}
	}
	?>

    <?php
	function fetchSingleValue($link, $query, $column)
	{
		$res = mysqli_query($link, $query);
		if ($res && $row = mysqli_fetch_assoc($res)) {
			return $row[$column] ?? 'N/A';
		}
		return 'N/A';
	}

	if (isset($_POST['receipt'])):
	?>
    <br />
    <table width="100%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
        <tr bgcolor="#D7D7D7">
            <td><strong>NO.</strong></td>
            <td><strong>Item description</strong></td>
            <td><strong>Qtty</strong></td>
            <td><strong>U. Price</strong></td>
            <td><strong>Total</strong></td>
        </tr>

        <?php
			$receipt = (int) $_POST['receipt'];
			$i = 1;
			$gt = 0;
			$active = 1;

			$orderQuery = "
			SELECT o.*, r.active AS receipt_active, r.why
			FROM orders o
			JOIN receipts r ON o.order_id = r.order_id
			WHERE o.deleted = 0 AND r.deleted = 0 AND r.receipt_id = $receipt
			ORDER BY o.item ASC
		";

			$result = mysqli_query($link, $orderQuery);
			if (!$result) {
				die('Could not get data: ' . mysqli_error($link));
			}

			while ($row = mysqli_fetch_assoc($result)) {
				$item = $row['item'];
				$typ = $row['type'];
				$qtty = $row['qtty'];
				$unitp = $row['unitp'];
				$total = $qtty * $unitp;

				switch ($typ) {
					case 'consommable':
						$produc = "SELECT name_consommable FROM consommables WHERE id = '$item'";
						$label = fetchSingleValue($link, $produc, 'name_consommable');
						break;

					case 'med':
						$produc = "SELECT description FROM products WHERE prod_id = '$item'";
						$label = fetchSingleValue($link, $produc, 'description');
						break;

					case 'TM':
						$label = ($item == 'MUSA-TM') ? $item : 'TM-Ambulance';
						break;

					case 'soins':
					case 'ambulance':
					case 'consultation':
					case 'laboratoire':
					case 'hospitalisation':
						$skip = [10, 11, 12, 113, 114, 115, 110, 111, 112, 127, 125, 124, 126, 133, 130, 131, 132];
						if (in_array($item, $skip)) continue 2;
						$produc = "SELECT act FROM acts WHERE act_id = '$item'";
						$label = fetchSingleValue($link, $produc, 'act');
						break;

					default:
						$label = 'Unknown';
				}

				echo "<tr>
				<td>$i</td>
				<td>" . htmlspecialchars($label) . "</td>
				<td>$qtty</td>
				<td>$unitp</td>
				<td>$total</td>
			</tr>";

				$gt += $total;
				$i++;
			}
			?>
    </table>
    <?php endif; ?>
    <?php if (isset($_POST['receipt'])): ?>
    <br />
    <?php endif; ?>

    <br />
    <?php
	if (isset($_POST['receipt'])) :
		$receipt = $_POST['receipt'];
		$i = 1;
		$gt = 0;
	?>
    <?php endif ?>
    <?php if (isset($_POST['receipt'])): ?>
    <table class="table table-bordered table-striped table-sm">
        <thead class="table-secondary">
            <tr>
                <th>NO.</th>
                <th>Item description</th>
                <th>Quantity</th>
                <th>U. Price</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php
				$receipt = $_POST['receipt'];
				$products = "SELECT o.item AS item_code, o.unityp, o.quantity, o.type, r.active,
							co.name_consommable, pr.description, a.act
					FROM orders o
					INNER JOIN receipts r ON o.order_id = r.order_id
					INNER JOIN patients p ON o.client_id = p.patient_id
					INNER JOIN insurances i ON i.id = p.insurance_id
					INNER JOIN users u ON u.id = o.user
					LEFT JOIN consommables co ON co.id = o.item AND o.type = 'consommable'
					LEFT JOIN products pr ON pr.prod_id = o.item AND o.type = 'med'
					LEFT JOIN acts a ON a.act_id = o.item AND o.type IN ('soins','ambulance','consultation','laboratoire','hospitalisation')
					WHERE r.receipt_id = $receipt AND o.deleted = 0";

				$retval = mysqli_query($link, $products);
				if (!$retval) {
					die('Could not get data: ' . mysqli_error($link));
				}


				$i = 1;
				$gt = 0;
				$excluded = [10, 11, 12, 113, 114, 115, 110, 111, 112, 127, 125, 124, 126, 133, 130, 131, 132];

				while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
					$desc = '';
					$qty = $row['quantity'];
					$unit = $row['unityp'];
					$typ = $row['type'];
					$itmz = $row['item_code'];

					if ($typ == 'consommable') {
						$desc = $row['name_consommable'];
					} elseif ($typ == 'med') {
						$desc = $row['description'];
					} elseif ($typ == 'TM') {
						$desc = ($itmz == 'MUSA-TM') ? 'MUSA-TM' : 'TM-Ambulance';
					} elseif (in_array($typ, ['soins', 'ambulance', 'consultation', 'laboratoire', 'hospitalisation'])) {
						if (in_array($itmz, $excluded)) continue;
						$desc = $row['act'];
					}

					if ($desc != '') {
						$total = $qty * $unit;
						echo "<tr>
						<td>{$i}</td>
						<td>{$desc}</td>
						<td>{$qty}</td>
						<td>{$unit}</td>
						<td>{$total}</td>
					  </tr>";
						$i++;
						$gt += $total;
					}
				}
				?>
        </tbody>
        <tfoot class="table-light">
            <tr>
                <td colspan="4"><strong>Total</strong></td>
                <td><strong><?= number_format($gt, 2) ?></strong></td>
            </tr>
        </tfoot>
    </table>

    <!-- Bootstrap Form Inputs -->
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Tel</label>
            <input type="text" name="tel" class="form-control">
        </div>
        <div class="col-md-6">
            <label class="form-label">District</label>
            <input type="text" name="district" class="form-control">
        </div>
        <div class="col-md-6">
            <label class="form-label">Secteur</label>
            <input type="text" name="sec" class="form-control">
        </div>
        <div class="col-md-6">
            <label class="form-label">Cellule</label>
            <input type="text" name="cell" class="form-control">
        </div>
        <div class="col-md-6">
            <label class="form-label">Village</label>
            <input type="text" name="village" class="form-control">
        </div>
        <div class="col-md-6">
            <label class="form-label">Montant total à payer</label>
            <input type="text" name="amount" class="form-control" value="<?= $gt ?>" readonly>
        </div>
        <div class="col-md-6">
            <label class="form-label">Montant disponible</label>
            <input type="text" name="dispo" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Date</label>
            <input type="text" name="date" class="form-control" value="<?= date('Y-m-d') ?>">
        </div>
    </div>
    <?php endif; ?>

    <?php
	if (!empty($reason)) {
		echo '<div class="alert alert-danger fw-bold mb-3">';
		echo 'NB: CANCELED due: ' . htmlspecialchars($reason);
		echo '</div>';
	}

	if (isset($_POST['receipt'])) {
		$_SESSION['cname'] = $cname;
		$_SESSION['name'] = $name;
		$_SESSION['tm'] = $tm;
		$_SESSION['gt'] = $gt;

		// Start the container for buttons
		echo '<div class="d-flex align-items-center gap-3 mb-3">';

		// Print button with icon
		$printUrl = "receipt_copy.php?receipt=" . urlencode($receipt) . "&client_id=" . urlencode($id) . "&cname=" . urlencode($cname);
		echo '<a href="' . $printUrl . '" onclick="return hs.htmlExpand(this, { objectType: \'iframe\' })" title="Print Receipt">';
		echo '<img src="img/print-button.png" width="24" height="24" alt="Print">';
		echo '</a>';

		// Check permissions
		if (in_array($_SESSION['acc'], ['accountant']) || in_array($_SESSION['titu'], ['titulaire']) || in_array($_SESSION['adm'], ['admin'])) {
			// Cancel Receipt Form
			echo '<form action="d.php" method="POST" class="m-0">';
			echo '<input type="hidden" name="creceipt" value="' . htmlspecialchars($receipt) . '">';
			echo '<input type="hidden" name="gt" value="' . htmlspecialchars($gt) . '">';
			echo '<input type="hidden" name="cancel" value="1">';
			echo '<button type="submit" class="btn btn-danger btn-sm">Cancel</button>';
			echo '</form>';

			// Register Debt Form
			echo '<form action="d.php" method="POST" class="m-0">';
			echo '<input type="hidden" name="creceipt" value="' . htmlspecialchars($receipt) . '">';
			echo '<input type="hidden" name="client_id" value="' . htmlspecialchars($id) . '">';
			echo '<input type="hidden" name="date" value="' . htmlspecialchars($date) . '">';
			echo '<input type="hidden" name="gt" value="' . htmlspecialchars($gt) . '">';
			echo '<input type="hidden" name="dette" value="1">';
			echo '<button type="submit" class="btn btn-warning btn-sm">Register Debt1</button>';
			echo '</form>';
		} else {
			echo '<span class="text-success fs-5 fw-semibold">';
			echo 'To Cancel a Receipt or to Register a Debt, Ask permission from The Accountant or Titulaire!';
			echo '</span>';
		}

		echo '</div>';
	}
	?>

    <div class="coment p-3 rounded shadow position-absolute"
        style="left: 383px; top: 6px; max-width: 400px; background: #fff;">
        <?php
		if (!empty($reason)) {
			echo '<div class="alert alert-danger fw-bold">NB: CANCELED due: ' . htmlspecialchars($reason) . '</div><br>';
		}

		if (isset($_POST['receipt'])) {
			$_SESSION['cname'] = $cname;
			$_SESSION['name'] = $name;
			$_SESSION['tm'] = $tm;
			$_SESSION['gt'] = $gt;

			// Print and action buttons container
			echo '<div class="d-flex align-items-center gap-2 mb-3">';

			// Print button
			$printUrl = "receipt_copy.php?receipt=" . urlencode($receipt) . "&client_id=" . urlencode($id) . "&cname=" . urlencode($cname);
			echo '<a href="' . $printUrl . '" onclick="return hs.htmlExpand(this, { objectType: \'iframe\' })" title="Print Receipt">';
			echo '<img src="img/print-button.png" width="24" height="24" alt="Print">';
			echo '</a>';

			// Permissions for Cancel and Debt
			if (in_array($_SESSION['acc'], ['accountant']) || in_array($_SESSION['titu'], ['titulaire']) || in_array($_SESSION['adm'], ['admin'])) {
				// Cancel form
				echo '<form action="d.php" method="POST" class="m-0">';
				echo '<input type="hidden" name="creceipt" value="' . htmlspecialchars($receipt) . '">';
				echo '<input type="hidden" name="gt" value="' . htmlspecialchars($gt) . '">';
				echo '<input type="hidden" name="cancel" value="1">';
				echo '<button type="submit" class="btn btn-danger btn-sm">Cancel</button>';
				echo '</form>';

				// Dette form
				echo '<form action="d.php" method="POST" class="m-0">';
				echo '<input type="hidden" name="creceipt" value="' . htmlspecialchars($receipt) . '">';
				echo '<input type="hidden" name="client_id" value="' . htmlspecialchars($id) . '">';
				echo '<input type="hidden" name="date" value="' . htmlspecialchars($date) . '">';
				echo '<input type="hidden" name="gt" value="' . htmlspecialchars($gt) . '">';
				echo '<input type="hidden" name="dette" value="1">';
				echo '<button type="submit" class="btn btn-warning btn-sm">Register Debt</button>';
				echo '</form>';
			} else {
				echo '<span class="text-success fs-6 fw-semibold">';
				echo 'To Cancel a Receipt or to Register a Debt, Ask permission from The Accountant or Titulaire!';
				echo '</span>';
			}
			echo '</div>';
		}

		if (isset($_POST['cancel'])) {
			$creceipt = $_POST['creceipt'];
			$gt = $_POST['gt'];
		?>
        <form action="d.php" method="post" class="mb-3">
            <strong>REASON TO CANCEL (#<?= htmlspecialchars($creceipt) ?>, Amount: <?= htmlspecialchars($gt) ?>
                FRW)</strong>
            <hr>
            <input type="hidden" name="receipt" value="<?= htmlspecialchars($creceipt) ?>" />
            <textarea name="why" rows="5" class="form-control mb-2" required></textarea>
            <button type="submit" class="btn btn-danger">Cancel Receipt</button>
        </form>
        <?php
		}

		if (isset($_POST['why'])) {
			$receipt = $_POST['receipt'];
			$why = mysqli_real_escape_string($link, $_POST['why']);

			$update = mysqli_query($link, "UPDATE receipts SET deleted = 2, deleted_at = NOW(), active = 0, why = '$why' WHERE receipt_id = $receipt");
			if (!$update) {
				die('Could not update receipt: ' . mysqli_error($link));
			}

			echo '<div class="alert alert-success">Invoice canceled successfully.</div>';

			// Fetch related order details for recyclebin insertion
			$products = "SELECT o.client_id, r.receipt_date, r.receipt_id, o.item, o.quantity, o.unityp, r.why, p.insured 
                 FROM orders o
                 LEFT JOIN receipts r ON o.order_id = r.order_id
                 LEFT JOIN patients p ON o.client_id = p.patient_id
                 WHERE r.receipt_id = $receipt";

			$retval = mysqli_query($link, $products);
			if (!$retval) {
				die('Could not get data: ' . mysqli_error($link));
			}

			while ($row = mysqli_fetch_assoc($retval)) {
				$id_cli = $row['client_id'];
				$gt = $row['quantity'] * $row['unityp']; // corrected calculation
				$user = $_SESSION['name'];
				$date = date('Y-m-d');
				$period = date("F-Y", strtotime($date));
				$type = 'Receipt-#' . $receipt;
				$reason = mysqli_real_escape_string($link, $why);
				$insured_cli = $row['insured'];

				$insertRecycle = mysqli_query($link, "INSERT INTO recyclebin (client_id, item, type, quantity, unityp, period, date, status, insured, user, reason) VALUES ($id_cli, '$type', 'Receipt', 1, $gt, '$period', '$date', 0, 0, '$user', '$reason')");
				if (!$insertRecycle) {
					die('Could not insert into recyclebin: ' . mysqli_error($link));
				}
			}
		} elseif (isset($_POST['dette'])) {
			$creceipt = $_POST['creceipt'];
			$gt = $_POST['gt'];
			$id = $_POST['client_id'];

			// Fetch previous client data
			$sql = "SELECT p.beneficiary, p.nida, p.tel, p.district, p.sector, p.cellule, p.village, o.client_id
            FROM orders o
            LEFT JOIN receipts r ON o.order_id = r.order_id
            LEFT JOIN patients p ON o.client_id = p.patient_id
            WHERE o.client_id = $id
            ORDER BY r.receipt_date DESC LIMIT 1";

			$prev_data = mysqli_query($link, $sql);
			$prev = mysqli_fetch_assoc($prev_data);

			// Fetch location names safely
			function getLocationName($link, $table, $fieldId, $id)
			{
				$result = mysqli_query($link, "SELECT $fieldId FROM $table WHERE {$fieldId}_id = '$id'");
				if ($row = mysqli_fetch_assoc($result)) {
					return htmlspecialchars($row[$fieldId]);
				}
				return '';
			}

			$district_name = getLocationName($link, 'districts_client', 'district', $prev['district'] ?? '');
			$sector_name = getLocationName($link, 'sectors_client', 'sector', $prev['sector'] ?? '');
			$cell_name = getLocationName($link, 'cells_client', 'cell', $prev['cellule'] ?? '');
			$village_name = getLocationName($link, 'villages', 'village', $prev['village'] ?? '');

		?>
        <form action="d.php" method="post" class="mb-3">
            <table class="table table-borderless">
                <tr>
                    <td>No.IDss</td>
                    <td>
                        <input type="text" name="nid" value="<?= htmlspecialchars($prev['nida'] ?? '') ?>"
                            class="form-control" />
                        <input type="hidden" name="receipt" value="<?= htmlspecialchars($creceipt) ?>" />
                        <input type="hidden" name="client_id" value="<?= htmlspecialchars($id) ?>" />
                    </td>
                </tr>
                <tr>
                    <td>Tel</td>
                    <td><input type="text" name="tel" value="<?= htmlspecialchars($prev['tel'] ?? '') ?>"
                            class="form-control" /></td>
                </tr>
                <tr>
                    <td>District</td>
                    <td>
                        <input type="hidden" name="district" value="<?= htmlspecialchars($prev['district'] ?? '') ?>" />
                        <?= $district_name ?>
                    </td>
                </tr>
                <tr>
                    <td>Secteur</td>
                    <td>
                        <input type="hidden" name="sec" value="<?= htmlspecialchars($prev['sector'] ?? '') ?>" />
                        <?= $sector_name ?>
                    </td>
                </tr>
                <tr>
                    <td>Cellule</td>
                    <td>
                        <input type="hidden" name="cell" value="<?= htmlspecialchars($prev['cellule'] ?? '') ?>" />
                        <?= $cell_name ?>
                    </td>
                </tr>
                <tr>
                    <td>Village</td>
                    <td>
                        <input type="hidden" name="village" value="<?= htmlspecialchars($prev['village'] ?? '') ?>" />
                        <?= $village_name ?>
                    </td>
                </tr>
                <tr>
                    <td>Montant total à payer</td>
                    <td><input type="text" size="15" value="<?= htmlspecialchars($gt) ?>" name="amount"
                            class="form-control" /></td>
                </tr>
                <tr>
                    <td>Montant disponible</td>
                    <td><input type="text" size="15" name="dispo" required class="form-control" /></td>
                </tr>
                <tr>
                    <td>Date</td>
                    <td><input type="date" size="15" value="<?= date('Y-m-d') ?>" name="date" class="form-control" />
                    </td>
                </tr>
                <tr>
                    <td>Date de payement</td>
                    <td><input type="date" size="15" value="<?= date('Y-m-d') ?>" name="pdate" class="form-control" />
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td><button class="btn btn-primary">Enregistrer</button></td>
                </tr>
            </table>
        </form>
        <?php
		} elseif (isset($_POST['dispo'])) {
			// Sanitize input
			$client_id = intval($_POST['client_id']);
			$receipt = intval($_POST['receipt']);
			$nid = mysqli_real_escape_string($link, $_POST['nid']);
			$tel = mysqli_real_escape_string($link, $_POST['tel']);
			$district = mysqli_real_escape_string($link, $_POST['district']);
			$sec = mysqli_real_escape_string($link, $_POST['sec']);
			$cell = mysqli_real_escape_string($link, $_POST['cell']);
			$village = mysqli_real_escape_string($link, $_POST['village']);
			$amount = floatval($_POST['amount']);
			$dispo = floatval($_POST['dispo']);
			$reste = $amount - $dispo;
			$pdate = mysqli_real_escape_string($link, $_POST['pdate']);
			$date = mysqli_real_escape_string($link, $_POST['date']);
			$user = mysqli_real_escape_string($link, $_SESSION['name']);
			$period = date("F-Y", strtotime($date));

			// Insert into dettes2
			$a = mysqli_query($link, "INSERT INTO dettes2 (receipt_id, client_id, nid, tel, district, sector, cell, village, total, paid, reste, pdate, period, date, user) 
        VALUES ($receipt, $client_id, '$nid', '$tel', '$district', '$sec', '$cell', '$village', $amount, $dispo, $reste, '$pdate', '$period', '$date', '$user')");

			if (!$a) {
				die('Could not insert into dettes2: ' . mysqli_error($link));
			}

			// Insert into orders table
			$item = 'debts';
			$type = 'debts';
			$unityp = $reste;

			$c = mysqli_query($link, "INSERT INTO orders (client_id, item, type, unityp, date, period) 
        VALUES ($client_id, '$item', '$type', $unityp, '$date', '$period')");

			if (!$c) {
				die('Could not insert into orders: ' . mysqli_error($link));
			}

			$order_id = mysqli_insert_id($link);

			// Insert into receipts table
			$b = mysqli_query($link, "INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date, active, deleted) 
        VALUES ($receipt, $client_id, $order_id, '$date', 3, 3)");

			if (!$b) {
				die('Could not insert into receipts: ' . mysqli_error($link));
			}

			echo '<div class="alert alert-success" style="font-size:20px;">Une dette de:<b>' . htmlspecialchars($reste) . '</b> a été éffectué avec succés!</div>';
		}
		?>
    </div>

</body>

</html>