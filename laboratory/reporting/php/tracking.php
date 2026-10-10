<!DOCTYPE html>
<html>

<head>
  <title>MySQL Data Table</title>
  <style>
    td{
	margin:2px;
	}
    .total{
	background:#FEFEFE;
	}
  </style>
</head>

<body>

  <table border="1" style="border-collapse: collapse;">
    <caption>Data Since 2023-10-01</caption>
    <tr style="background:#333; color:white;">
      <th>Table </th>
      <th>Date Entered</th>
      <th>Items</th>
      <th>Total Number</th>
    </tr>

    <?php

    function reporting($table, $id)
    {
      // Replace with your actual database credentials
      $host = "156.67.73.101";
      $username = "u162674201_admin";
      $password = "Raymond1";
      $database = "u162674201_medisoft";

      // Create a connection to the MySQL database
      $conn = new mysqli($host, $username, $password, $database);

      // Check the connection
      if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
      }

      // Define the date to filter records
      $startDate = "2023-10-01";

      $sql = "SELECT COUNT(DISTINCT date) AS order_date FROM $table WHERE date >= ? ";
      $stmt = $conn->prepare($sql);
      $stmt->bind_param("s", $startDate);
      $stmt->execute();
      $result = $stmt->get_result();
      while ($row1 = $result->fetch_assoc()) {
        $num = $row1['order_date'];
      }
      echo "<tr>";
      echo "<td rowspan='" . ($num + 1) . "'>" . $table . "</td>";
      echo "</tr>";

      $sql_tot = "SELECT COUNT($id) AS order_tot FROM $table WHERE date >= ? ";
      $stmt = $conn->prepare($sql_tot);
      $stmt->bind_param("s", $startDate);
      $stmt->execute();
      $result = $stmt->get_result();
      while ($row2 = $result->fetch_assoc()) {
        $tot = $row2['order_tot'];
      }
      $firstRow = true;
      $sql = "SELECT date, COUNT($id) AS order_count FROM $table WHERE date >= ? GROUP BY date";
      $stmt = $conn->prepare($sql);
      $stmt->bind_param("s", $startDate);
      $stmt->execute();
      $result = $stmt->get_result();
      // Display the data in the table
      while ($row = $result->fetch_assoc()) {
        echo "<tr>";

        echo "<td>" . $row['date'] . "</td>";
        echo "<td>" . $row['order_count'] . "</td>";
        if ($firstRow) {
          echo "<td class='total' rowspan='" . ($num + 1) . "'>" . $tot . "</td>";
          $firstRow = false;
        }
        echo "</tr>";
      }
      $conn->close();
    }
    reporting('patients', 'patient_id');
    reporting('orders', 'order_id');
    // reporting('orders1', 'order_id');
    reporting('diag_client', 'id');
    reporting('evaluations', 'id');
    reporting('evaluations_old', 'id');
    reporting('evaluations_red', 'id');
    reporting('lab_results', 'test_id');
    reporting('receipt', 'receipt_id');
    // reporting('products', 'prod_id');
    reporting('posologie', 'id');    
	?>
  </table>

</body>

</html>