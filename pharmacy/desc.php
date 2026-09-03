<?php
include('../link.php'); 

$tables = ["orders", "delivery_confirmations", "delivery_confirmation_items", "products", "stock", "purchase_orders", "purchase_order_items"];

// foreach ($tables as $table) {
//     echo "Description of table: $table\n";
//     $result = mysqli_query($link, "DESCRIBE $table");

//     if ($result) {
//         while ($row = mysqli_fetch_assoc($result)) {
//             echo $row['Field'] . " - " . $row['Type'] . " - " . $row['Null'] . " - " . $row['Key'] . " - " . $row['Default'] . " - " . $row['Extra'] . "\n";
//         }
//     } else {
//         echo "Error describing table $table: " . mysqli_error($link) . "\n";
//     }
//     echo "\n"; // spacing between tables
// }

echo "<!DOCTYPE html>
<html>
<head>
    <title>MySQL Table Descriptions</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { color: #333; }
        table { border-collapse: collapse; width: 80%; margin-bottom: 30px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>";

foreach ($tables as $table) {
    echo "<h2>Description of table: $table</h2>";
    $result = mysqli_query($link, "DESCRIBE $table");

    if ($result) {
        echo "<table>";
        echo "<tr>
                <th>Field</th>
                <th>Type</th>
                <th>Null</th>
                <th>Key</th>
                <th>Default</th>
                <th>Extra</th>
              </tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>
                    <td>{$row['Field']}</td>
                    <td>{$row['Type']}</td>
                    <td>{$row['Null']}</td>
                    <td>{$row['Key']}</td>
                    <td>{$row['Default']}</td>
                    <td>{$row['Extra']}</td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Error describing table $table: " . mysqli_error($link) . "</p>";
    }
}

echo "</body></html>";

// Close connection
mysqli_close($link);
?>
