<div class="row col-md-12">
  <?php
  echo '<table width="100%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
    
    <tr>
    <td colspan="11">
    </td>
    </tr>
    <tr bgcolor="#CCCCCC" >
    <td>BENEFICARY</td>
    <td>CODE</td>
    <td colspan="">CAT</td>
    <td colspan="">AGE</td>
    <td colspan="">SEXE</td>
    
    <td colspan="3"></td>';
  $code = $_POST['client'];
  $i = 0;
  $defper = "SELECT * FROM patients p
  LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
  LEFT JOIN insurances i ON ip.insu_id = i.id
  WHERE insurance_code ='$code' OR patient_id='$code' OR beneficiary LIKE'%$code%'  ORDER BY patient_id DESC LIMIT 1000 ";
  $retvalper = mysqli_query($link, $defper);
  if (!$retvalper) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
    $id = $defrowper['patient_id'];
    $client_id = $defrowper['patient_id'];
    $insurance = $defrowper['insurance'];
    $i++;
    echo '<tbody id="tableBody">';
    if ($i % 2 == 0)
      echo '<tr bgcolor="#D9FFD9">';
    else
      echo '<tr>';
    if ($service == 22)
      echo '<form action="../laboratory/laboratory.php" method="post" target="_parent">';
    else
      echo '<form action="../pharmacy/pointage.php" method="post" target="_parent">';

    echo '<td>' . $defrowper['beneficiary'] . '</td>';
    echo '<td>' . $id . '</td>';
    echo '<td>' . $defrowper['categorie'] . '</td>';
    echo '<td>' . $defrowper['age'] . '</td>';
    echo '<td>' . $defrowper['sex'] . '</td>';
    echo '<td>
      <input type="hidden" name="code" value="' . $id . '">
      <input type="hidden" name="service" value="22">
      <input type="hidden" name="pending" value="0">
      <input type="hidden" name="insu" value="' . $insurance . '">
      <input type="date" name="date" size="8" value="' . date('Y-m-d') . '"></td>';
    echo ' <td><button class="button" name="search"><span>Ok </span></button></td>';
    echo '</form>';

    echo '</tr></tbody>';
  }
  echo '</table>';

  ?>
</div>

<!-- Bootstrap JS -->

<script src="../assets/libs/jquery/dist/jquery.min.js"></script>
<script src="../js/jquery-3.5.1.slim.min.js"></script>
<!-- Bootstrap tether Core JavaScript -->
<script src="../assets/libs/popper.js/dist/umd/popper.min.js"></script>
<script src="../assets/libs/bootstrap/dist/js/bootstrap.min.js"></script>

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