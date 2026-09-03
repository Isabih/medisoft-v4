<?php
include '../link.php'; 

$tables = ["rmss", "table2", "table3", "table4"];

foreach ($tables as $table) {
    echo "Description of table: $table\n";
    $result = $link->query("DESCRIBE $table");

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            echo $row['Field'] . " - " . $row['Type'] . " - " . $row['Null'] . " - " . $row['Key'] . " - " . $row['Default'] . " - " . $row['Extra'] . "\n";
        }
    } else {
        echo "Error describing table $table: " . $link->error . "\n";
    }
    echo "\n"; // spacing between tables
}

// Close connection
$link->close();
?>
