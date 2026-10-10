<?php
require 'Database.php'; // your Database class file

try {
    // Connect to the database
    $db = new Database();
    $conn = $db->connect();

    // Choose which table to view
    $table = 'labour_care_entries'; // change to 'pregnancy_history' if you want

    // Prepare and execute the query
    $sql = "SELECT * FROM $table ORDER BY id DESC LIMIT 20";
    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo "<p>No records found in <strong>$table</strong>.</p>";
        exit;
    }

    // Display the results in a Bootstrap-styled table
    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>View ' . htmlspecialchars($table) . '</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="p-4">
        <div class="container">
            <h3 class="mb-4 text-primary">Table: ' . htmlspecialchars($table) . '</h3>
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm">
                    <thead class="table-dark"><tr>';

    // Table headers
    foreach (array_keys($rows[0]) as $col) {
        echo '<th>' . htmlspecialchars($col) . '</th>';
    }

    echo '</tr></thead><tbody>';

    // Table rows
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $val) {
            echo '<td>' . htmlspecialchars($val ?? '') . '</td>';
        }
        echo '</tr>';
    }

    echo '</tbody></table></div></div></body></html>';
} catch (PDOException $e) {
    echo 'Database error: ' . htmlspecialchars($e->getMessage());
}
?>
