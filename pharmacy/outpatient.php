<!DOCTYPE html>
<html lang="en">
<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="../fontawesome-free-5.15.3-web/fontawesome-free-5.15.3-web/css/fontawesome.min.css">
<link rel="stylesheet" href="../fontawesome-free-5.15.3-web/fontawesome-free-5.15.3-web/css/solid.min.css">
<?php

include __DIR__ . '/../link.php';

if (isset($_GET['client_id'])) {
  $client_id = $_GET['client_id'];

  $update_sql = "UPDATE orders SET discharge = 9 WHERE client_id = $client_id";

  if ($link->query($update_sql) === TRUE) {
    echo "Client with ID $client_id discharged successfully.";
  } else {
    echo "Error updating orders: " . $link->error;
  }
}

$sql = "SELECT DISTINCT c.client_id, c.beneficiary, c.tel FROM patients c JOIN orders o ON c.client_id = o.client_id WHERE o.discharge = 2";

$result = $link->query($sql); ?>
<div class="bg-white border border-secondary" style="-webkit-border-radius: 5px;width:fit-content;height: 725px;margin-bottom:5px;">

  <div class="m-1 bg-light p-1" style="width:fit-content;height: 650px; overflow-y: auto;">
    <table border="1" style="font-size:15px; border-collapse: collapse;">
      <thead>
        <table border='1'>
          <tr>
            <th>NO</th>
            <th width="60">CODE</th>
            <th width="100">BENEFICIARY</th>
            <th>TELEPHONE</th>
            <th>CONFIRM</th>
          </tr>
      </thead>

      <tbody id="tableBody">
        <?php
        if ($result->num_rows > 0) {

          $i = 0;

          while ($row = $result->fetch_assoc()) {
            $client_id = $row['client_id'];
            $i++;
            echo "<tr>
                <td>" . $i . "</td>
                <td>" . $row["client_id"] . "</td>
                <td>" . $row["beneficiary"] . "</td>
                <td>" . $row["tel"] . "</td>
                <td><form method='GET' action=''>
                    <input type='hidden' name='client_id' value='$client_id'>";
            echo '  <button class="btn btn text-white" style="background: blue; opacity: 0.6" type="submit">Confirm</button>
                </form></td>';
            "</tr>";
            '</tbody>';
          }
          echo "</table>";
        } else {
          echo "0 results";
        }

        $link->close();
        ?>
  </div>
</div>

</html>