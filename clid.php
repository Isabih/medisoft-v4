<?php
include('link.php');
$code = $_REQUEST['codec']; ?>
<table width="98%" border="1" style="font-size:15px; border-collapse: collapse;" bgcolor="#FFFFFF" cellspacing="0"
	cellpadding="0">
	<tr bgcolor="#CCCCCC">
		<td>BENEFICARY</td>
		<td>CODE</td>
		<td>INSURANCE CODE </td>
		<td colspan="">CAT</td>
		<td colspan="">CHEF DE F.</td>
		<td colspan="">AGE</td>
		<td colspan="">SEXE</td>
		<!--<td colspan="">REG DATE</td>	-->
		<td colspan="">&nbsp;</td>
		<?php
		$i = 0;
		$defper = "SELECT * FROM clients WHERE insurance_code LIKE'%$code%'  ORDER BY client_id DESC LIMIT 1000 ";
		$retvalper = mysqli_query($link, $defper);
		if (!$retvalper) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
			$id = $defrowper['client_id'];
			$insuranceCode = $defrowper['insurance_code'];

			// Check if the client has a UPI
			$upiQuery = "SELECT * FROM upids WHERE client_id = '$id'";
			$upiResult = mysqli_query($link, $upiQuery);
			$upiExists = mysqli_num_rows($upiResult) > 0;

			// Generate UPI if it doesn't exist
			if (!$upiExists) {
				$data = json_encode([
					"documentType" => "NID",
					"documentNumber" => $insuranceCode,
					"fosaid" => "0022"
				]);

				$apiUrl = 'http://197.243.24.138:5001/api/v1/citizens/getCitizen';
				$username = 'medisoft';
				$password = 'medisoft@hie2024';

				$ch = curl_init($apiUrl);
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
				curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
				curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
				curl_setopt($ch, CURLOPT_HTTPHEADER, [
					'Content-Type: application/json',
					'Content-Length: ' . strlen($data)
				]);

				$response = curl_exec($ch);
				$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
				curl_close($ch);

				if ($httpCode == 200) {
					$apiResponse = json_decode($response, true);

					if ($apiResponse['status'] === 'ok') {
						$upi = $apiResponse['data']['upi'];

						// Insert the UPI into `upids`
						$insertUpidQuery = "INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES ('$upi', 'NID', '$insuranceCode', $id, 1)";
						mysqli_query($link, $insertUpidQuery);

						// Update `nida` field in `clients`
						$updateClientQuery = "UPDATE clients SET nida = '$insuranceCode' WHERE client_id = '$id'";
						mysqli_query($link, $updateClientQuery);
					}
				}
			}

			$i++;
			if ($i % 2 == 0)
				echo '<tr bgcolor="#D9FFD9">';
			else
				echo '<tr>';
			echo '<td>' . $defrowper['beneficiary'] . '</td>';
			echo '<td>' . $id . '</td>';
			echo '<td>' . $defrowper['insurance_code'] . '</td>';
			echo '<td>' . $defrowper['categorie'] . '</td>';
			echo '<td>' . $defrowper['chef'] . '</td>';
			echo '<td>' . $defrowper['age'] . '</td>';
			echo '<td>' . $defrowper['sex'] . '</td>';
			echo ' <td>
					<a target="_parent" href="../details.php?code1=' . $id . '&date=' . date('Y-m-d') . '">
						<span class="btn bg-success text-white m-1 px-2 py-1 rounded">Ok</span>
					</a>
				   </td>';
			echo '</tr>';
		}
		?>
<<<<<<< HEAD
</table>
=======
</table>
>>>>>>> 80967287328da0c06408fa5e8377798d05f79383
