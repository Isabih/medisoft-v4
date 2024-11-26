<?php

include 'db.php';

function getPeriods()
{
	global $link;
	$query = "SELECT DISTINCT period FROM orders ORDER BY date DESC";
	$stmt = $link->query($query);

	if (!$stmt) {
		die('Could not get data: ' . $link->errorInfo()[2]);
	}

	$periods = [];
	while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
		$periods[] = $row['period'];
	}

	return $periods;
}

// Function to get items and descriptions for a given period
function getItemsAndDescriptions($period)
{
	global $link;
	$query = "SELECT DISTINCT item, description FROM orders JOIN products ON orders.item = products.prod_id  WHERE orders.period = :period AND orders.type = 'med' ORDER BY description";
	$stmt = $link->prepare($query);
	$stmt->execute(['period' => $period]);

	return $stmt->fetchAll(PDO::FETCH_OBJ);
}

// Function to get quantities for a specific item, date, and period
function getQuantities($item, $date, $description)
{
	global $link;
	$query = "SELECT SUM(orders.quantity) AS sum, orders.unityp, products.prod_id FROM orders, products  WHERE orders.type = 'med' AND orders.item = :item AND orders.date = :date AND products.description = :description";
	$stmt = $link->prepare($query);
	$stmt->execute(['item' => $item, 'date' => $date, 'description' => $description]);
	return $stmt->fetchAll(PDO::FETCH_OBJ);
}

// Function to get the total quantity for a specific item and period
function getTotalQuantity($item, $period)
{
	global $link;
	$query = "SELECT SUM(quantity) AS tot  FROM orders, products WHERE orders.item = products.prod_id AND orders.period = :period AND orders.type = 'med' AND orders.item = :item  ORDER BY description";
	$stmt = $link->prepare($query);
	$stmt->execute(['period' => $period, 'item' => $item]);
	return $stmt->fetch(PDO::FETCH_OBJ);
}
// End for daily queries
// queries for Inventory

function generateForm()
{
	global $link;
	return '
    <form action="inv_print.php" method="post" target="_blank">
			<input type="hidden" name="req_code" value="7">
			<button class="btn btn-dark m-2"><span>Rémise et reprise</span></button>
    </form>';
}

function getProducts($pdo)
{
	global $link;
	$query = "SELECT * FROM products ORDER BY description";
	$stmt = $pdo->prepare($query);
	$stmt->execute();
	return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function displayProductTable($products)
{
	global $link;
	$i = 0;
	$total = 0;
?>
	<div class="m-2" style="width:99.9%; height:650px;border: 1px solid #09F; overflow:auto;background-color:#FFF;">
		<table width="100%" border="0" style="font-size:17px; border:1 solid #CCC; border-collapse: collapse;" cellspacing="0" cellpadding="0">
			<tr bgcolor="#AAD5FF"></tr>
			<tr bgcolor="#CCCCCC">
				<th width="10">No</th>
				<th width="300">DESIGNATION</th>
				<th>UNIT PRICE</th>
				<th>STOCK QUANTITY</th>
				<th>VALUE IN RWF</th>
			</tr>
		<?php
		foreach ($products as $row) {
			$i++;
			$bgColor = ($i % 2 == 0) ? '#D9FFD9' : '#FFF';
			$value = $row['unit_price'] * $row['qtty'];
			$total += $value;
			echo '<tr bgcolor="' . $bgColor . '">';
			echo '<td><center>' . $i . '</center></td>';
			echo '<td>' . htmlspecialchars($row['description']) . '</td>';
			echo '<td style="text-align:right;padding-right:30px;">' . number_format($row['unit_price'], 2, ',', '.') . '</td>';
			echo '<td style="text-align:right;padding-right:30px;">' . number_format($row['qtty'], 0, ',', '.') . '</td>';
			echo '<td style="text-align:right;padding-right:30px;">' . number_format($value, 0, ',', '.') . '</td>';
			echo '</tr>';
		}

		echo '<tr bgcolor="#CCCCCC">';
		echo '<th>TOTAL</th> <th></th> <th></th><th></th>';
		echo '<th style="text-align:right;padding-right:30px;">' . number_format($total, 0, ',', '.') . '</th>';
		echo '</tr></table>';
	echo '</div>';
}
	// 
	function getAddressDetails($link)
	{
		global $link;
		$query = "SELECT * FROM address LIMIT 1";
		$stmt = $link->prepare($query);
		$stmt->execute();
		return $stmt->fetch(PDO::FETCH_ASSOC);
	}

	function getProductsInv($link)
	{
		global $link;
		$query = "SELECT * FROM products ORDER BY description ASC";
		$stmt = $link->prepare($query);
		$stmt->execute();
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

		?>