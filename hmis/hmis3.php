<?php
include(__DIR__ . '/../link.php');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>


  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link href="../bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link href="dist/css/style.min.css" rel="stylesheet">
  <link href="../bootstrap/css/jquery.dataTables.min.css">

  <!--<link href="css.css" rel="stylesheet" type="text/css" media="screen" />-->
  <title>.::HMIS::.</title>

<body>
  <br>
  <div class="container">
    <table border="1" id="diagsTable" class="display">
      <thead>
        <tr style="background-color:#111;color:#ccc;text-align:center;">
          <th rowspan="2">No</th>
          <th rowspan="2">DIGNOSTICS</th>
          <th colspan="2">7 Days - 2 Months</th>
        </tr>
        <tr style="background-color:#111;color:#ccc;text-align:center;">
          <th>Male</th>
          <th>Female</th>
        </tr>
      </thead>
      <tbody>

        <?php
        $i = 0;
        // $r="SELECT DISTINCT diagnostic,diagnostic.id FROM diagnostic,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diagnostic.id AND diagnostic.diagnostic!='' AND (datediff(NOW(),age) <= 7 OR (datediff(NOW(),age) >= 7 AND datediff(NOW(),age) <= 60) OR (datediff(NOW(),age) >= 60 AND datediff(NOW(),age) <= 1770)) ORDER BY diagnostic";

        $r = "SELECT DISTINCT french,diags.id FROM diags,diag_client,patients WHERE patients.patient_id=diag_client.client_id AND diags.id=diag_client.diag_id AND diags.french!='' AND (datediff(diag_client.date,age) > 7 AND datediff(diag_client.date,age) <= 60) AND diag_client.date BETWEEN '$d1' AND '$d2' ORDER BY french ";
        $rt = mysqli_query($link, $r);
        if (!$rt) {
          die('Error ' . mysqli_error($link));
        }
        while ($row = mysqli_fetch_array($rt, MYSQLI_ASSOC)) {
          $i++;
          $id = $row['id'];
          $d = $row['french'];
          echo '<tr>';
          echo '<td>' . $i . '</td>';
          echo '<td>' . $d . '</td>';
          // $ra="SELECT count(diag_id) AS c FROM diagnostic,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diagnostic.id AND diag_id=$id AND sex='M' AND datediff(diag_client.date,age) > 1825";
          $ra = "SELECT count(diag_id) AS c FROM diags,diag_client,patients WHERE patients.patient_id=diag_client.client_id AND diag_client.diag_id=diags.id AND diag_client.diag_id=$id AND sex=1 AND (datediff(diag_client.date,age) > 7 AND datediff(diag_client.date,age) <= 60) AND diag_client.date BETWEEN '$d1' AND '$d2'";
          $rta = mysqli_query($link, $ra);
          if (!$rta) {
            die('Error ' . mysqli_error($link));
          }
          while ($rowa = mysqli_fetch_array($rta, MYSQLI_ASSOC)) {
            // $d=$rowa['diagnostic'];
            $t = $rowa['c'];
            echo '<td>' . $t . '</td>';
          }

          $ra = "SELECT count(diag_id) AS c FROM diags,diag_client,patients WHERE patients.patient_id=diag_client.client_id AND diag_client.diag_id=diags.id AND diag_client.diag_id=$id AND sex=2 AND (datediff(diag_client.date,age) > 7 AND datediff(diag_client.date,age) <= 60) AND diag_client.date BETWEEN '$d1' AND '$d2'";
          $rta = mysqli_query($link, $ra);
          if (!$rta) {
            die('Error ' . mysqli_error($link));
          }
          while ($rowa = mysqli_fetch_array($rta, MYSQLI_ASSOC)) {
            // $d=$rowa['diagnostic'];
            $t = $rowa['c'];
            echo '<td>' . $t . '</td>';
          }

          echo '</tr>';
        }
        ?>
      </tbody>
    </table>
  </div>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
  <script>
    $(document).ready(function() {
      $('#diagsTable').DataTable();
    });
  </script>
</body>

</html>