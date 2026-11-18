
    <?php
		// error_reporting(E_ERROR | E_PARSE);
		// include('../link.php');
		if (isset($_POST['period'])) {
			$period = $_POST['period'];
		}
		$date = date("Y-m-d", strtotime($period));
		$date2 = date("Y-m-t", strtotime($period));
		function bytype($period, $date, $typ)
		{
			include('../link1.php');
			$date2 = date("Y-m-t", strtotime($period));
			$h = 0;
			$gtotc = 0;
			$medt = 0;
			$medcost = 0;
			$j = 0;
			$qtte2 = 0;
			$med = "SELECT DISTINCT item FROM receipt WHERE type='$typ' AND date='$date'";
			$retvalmed = mysqli_query($con, $med);
			if (! $retvalmed) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
				$med = $rowmed['item'];
				$med1 = "SELECT qtty,unitp,item FROM receipt WHERE item='$med' AND date='$date'";
				$retvalmed1 = mysqli_query($con, $med1);
				if (! $retvalmed1) {
					die('Could not get data: ' . mysqli_error($con));
				}
				while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
					$j++;
					$qtte = $rowmed1['qtty'];
					$qtte2 += $qtte;
					$medcost = $rowmed1['qtty'] * $rowmed1['unitp'];
					$medt += $medcost;
				}
				// $medt+=$medcost;
			}
			return $medt;
		}
		function tout($period, $date, $item)
		{
			include('../link1.php');
			$date2 = date("Y-m-t", strtotime($period));
			$h = 0;
			$gtotc = 0;
			$medt = 0;
			$medcost = 0;
			$j = 0;
			$qtte2 = 0;
			$med = "SELECT DISTINCT item FROM receipt WHERE item='$item'";
			$retvalmed = mysqli_query($con, $med);
			if (! $retvalmed) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
				$med = $rowmed['item'];
				$med1 = "SELECT qtty,unitp,item FROM receipt WHERE item='$med' AND date='$date'";
				$retvalmed1 = mysqli_query($con, $med1);
				if (! $retvalmed1) {
					die('Could not get data: ' . mysqli_error($con));
				}
				while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
					$j++;
					$qtte = $rowmed1['qtty'];
					$qtte2 += $qtte;
					$medcost = $rowmed1['qtty'] * $rowmed1['unitp'];
					$medt += $medcost;
				}
				// $medt+=$medcost;
			}
			return $medt;
		}

		?>
    <?php
		function columner($num, $name, $period, $item)
		{
			echo '<tr >';
			echo '<td width="20"><strong>' . $num . '</strong></td>';
			echo '<td><strong>' . $name . '</strong></td>';
			$date = date("Y-m-d", strtotime($period));
			$date2 = date("Y-m-t", strtotime($period));
			$dt = date('d', strtotime($date2));
			// if($date2)
			$gcarnet = 0;
			while ($date <= $date2) {
				$carnet = tout($period, $date, $item);
				echo '<td colspan="">' . $carnet . '</td>';
				$date++;
				$gcarnet += $carnet;
			}
			if ($dt == 30)
			echo '<td colspan="">0</td>';
			if ($dt == 28){
				echo '<td colspan="">0</td>';
				echo '<td colspan="">0</td>';
				echo '<td colspan="">0</td>';
			}
			if ($dt == 29){
				echo '<td colspan="">0</td>';
				echo '<td colspan="">0</td>';
			}

			echo '<td><strong>' . $gcarnet . '</strong></td>';
			echo '</tr>';
		}
		?>
