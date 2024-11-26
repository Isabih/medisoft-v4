<div class="row col-md-8">
<input type="text" size="9" id="searchInput" class="form-control m-1 border border-secondary rounded" placeholder="Search...">
</div>
<?php

echo '<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">

<tr>
<td colspan="11">
</td>
</tr>
<tr bgcolor="#CCCCCC" >
<td>BENEFICARY</td>
<td>CODE</td>

<td>INSURANCE CODE </td>
<td colspan="">CAT</td>
<td colspan="">CHEF DE F.</td>
<td colspan="">AGE</td>
<td colspan="">SEXE</td>
<td colspan="">REG DATE</td>
<td colspan="3"></td>';
$code = $_POST['client'];
$i = 0;
$defper = "SELECT * FROM clients WHERE insurance_code ='$code' OR client_id='$code' OR beneficiary LIKE'%$code%'  ORDER BY client_id DESC LIMIT 1000 ";
$retvalper = mysqli_query($link, $defper);
if (!$retvalper) {
	die('Could not get data: ' . mysqli_error($link));
}

while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
	$id = $defrowper['client_id'];
	$client_id = $defrowper['client_id'];
	$insurance = $defrowper['insurance'];
	$i++;
	echo'<tbody id="tableBody">';
	if ($i % 2 == 0)
		echo '<tr bgcolor="#D9FFD9">';
	else
		echo '<tr>';
	echo '<form action="details.php" method="post" target="_parent">';
	echo '<td>' . $defrowper['beneficiary'] . '</td>';
	echo '<td>' . $id . '</td>';
	echo '<td>' . $defrowper['insurance_code'] . '</td>';
	echo '<td>' . $defrowper['categorie'] . '</td>';
	echo '<td>' . $defrowper['chef'] . '</td>';
	echo '<td>' . $defrowper['age'] . '</td>';
	echo '<td>' . $defrowper['sex'] . '</td>';
	echo '<td>' . $defrowper['date'] . '</td>';
	echo '<td><input type="hidden" name="code" value="' . $id . '">
				   <input type="date" name="date" size="8" value="' . date('Y-m-d') . '"></td>';
	echo ' <td><button class="button" ><span>Ok </span></button></td>';
	echo '</form>';
	echo '<td><a style="text-decoration:none;" class="button" href="nu1.php?client_id2=' . $client_id . '"<span>Update </span> </a></td>';
	echo '</tr></tbody>';
}
echo '</table>';
echo '
		<form action="find.php" method="post">
		<input type="hidden" name="client2" value="' . $code . '">
		<button class="button" ><span>Other family members </span></button>
		</form>';
?>
    <!-- Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.3/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
	<script type="text/javascript">
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.getElementById('tableBody');

    searchInput.addEventListener('input', function() {
      const searchValue = this.value.toLowerCase();

      // Loop through each row in the table body
      const rows = tableBody.getElementsByTagName('tr');
      for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');

        // Check if any cell in the row contains the search value
        let found = false;
        for (let j = 0; j < cells.length; j++) {
          const cellValue = cells[j].textContent.toLowerCase();
          if (cellValue.includes(searchValue)) {
            found = true;
            break;
          }
        }

        // Show or hide the row based on search result
        if (found) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      }
    });
  </script>
	<?php
	if (isset($_GET['client_id'])) {
		echo $_GET['client_id'];
	}
	?>



