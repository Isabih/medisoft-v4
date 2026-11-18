<?php
/**
 * DATABASE DIAGNOSTIC TOOL
 * 
 * INSTRUCTIONS:
 * 1. Create a new file called "database_diagnostic.php" in your project
 * 2. Copy this entire code into it
 * 3. Visit it in your browser
 * 4. Send me the output
 */

session_start();
if (!$_SESSION['valid_user']) {
  header("Location: ../login.php");
  exit;
}

require "../link.php"; // Your database connection

?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Diagnostic Tool</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .section { background: white; padding: 20px; margin: 20px 0; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .section h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
        th { background: #007bff; color: white; }
        .info { background: #d1ecf1; padding: 10px; border-left: 4px solid #0c5460; margin: 10px 0; }
        .error { background: #f8d7da; padding: 10px; border-left: 4px solid #721c24; margin: 10px 0; }
        .success { background: #d4edda; padding: 10px; border-left: 4px solid #155724; margin: 10px 0; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
        pre { background: #f4f4f4; padding: 15px; overflow-x: auto; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>🔍 Database Diagnostic Tool</h1>
    <div class="info">
        <strong>Purpose:</strong> This tool will help us understand your database structure so we can fix the Weekly Report.
    </div>

    <?php
    // Check database connection
    echo "<div class='section'>";
    echo "<h2>1. Database Connection</h2>";
    if (isset($link) && $link) {
        echo "<div class='success'>✓ Database connection successful!</div>";
        echo "<p>Connection variable name: <code>\$link</code></p>";
    } elseif (isset($conn) && $conn) {
        $link = $conn;
        echo "<div class='success'>✓ Database connection successful!</div>";
        echo "<p>Connection variable name: <code>\$conn</code> (we'll use this)</p>";
    } elseif (isset($db) && $db) {
        $link = $db;
        echo "<div class='success'>✓ Database connection successful!</div>";
        echo "<p>Connection variable name: <code>\$db</code> (we'll use this)</p>";
    } else {
        echo "<div class='error'>✗ No database connection found!</div>";
        exit;
    }
    echo "</div>";

    // List all tables
    echo "<div class='section'>";
    echo "<h2>2. Available Tables</h2>";
    $tables_query = mysqli_query($link, "SHOW TABLES");
    if ($tables_query) {
        echo "<table>";
        echo "<tr><th>#</th><th>Table Name</th><th>Row Count</th></tr>";
        $i = 1;
        $all_tables = [];
        while ($table = mysqli_fetch_array($tables_query)) {
            $table_name = $table[0];
            $all_tables[] = $table_name;
            
            $count_query = mysqli_query($link, "SELECT COUNT(*) as total FROM `$table_name`");
            $count = mysqli_fetch_assoc($count_query)['total'];
            
            echo "<tr>";
            echo "<td>$i</td>";
            echo "<td><strong>$table_name</strong></td>";
            echo "<td>$count rows</td>";
            echo "</tr>";
            $i++;
        }
        echo "</table>";
    }
    echo "</div>";

    // Find patient-related tables
    echo "<div class='section'>";
    echo "<h2>3. Patient/Consultation Related Tables</h2>";
    $patient_keywords = ['patient', 'consultation', 'visit', 'diagnosis', 'record', 'case'];
    $found_tables = [];
    
    foreach ($all_tables as $table) {
        foreach ($patient_keywords as $keyword) {
            if (stripos($table, $keyword) !== false) {
                $found_tables[] = $table;
                break;
            }
        }
    }
    
    if (count($found_tables) > 0) {
        echo "<div class='success'>Found " . count($found_tables) . " relevant table(s):</div>";
        echo "<ul>";
        foreach ($found_tables as $table) {
            echo "<li><strong>$table</strong></li>";
        }
        echo "</ul>";
    } else {
        echo "<div class='info'>No tables found with common patient/consultation keywords. Showing all tables above.</div>";
    }
    echo "</div>";

    // Show structure of key tables
    echo "<div class='section'>";
    echo "<h2>4. Table Structures (Column Details)</h2>";
    
    $tables_to_check = count($found_tables) > 0 ? $found_tables : array_slice($all_tables, 0, 5);
    
    foreach ($tables_to_check as $table) {
        echo "<h3>Table: <code>$table</code></h3>";
        
        $columns_query = mysqli_query($link, "SHOW COLUMNS FROM `$table`");
        if ($columns_query) {
            echo "<table>";
            echo "<tr><th>Column Name</th><th>Data Type</th><th>Null</th><th>Key</th><th>Extra</th></tr>";
            
            while ($col = mysqli_fetch_assoc($columns_query)) {
                echo "<tr>";
                echo "<td><code>{$col['Field']}</code></td>";
                echo "<td>{$col['Type']}</td>";
                echo "<td>{$col['Null']}</td>";
                echo "<td>{$col['Key']}</td>";
                echo "<td>{$col['Extra']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Show sample data
            $sample_query = mysqli_query($link, "SELECT * FROM `$table` LIMIT 1");
            if ($sample_query && mysqli_num_rows($sample_query) > 0) {
                echo "<h4>Sample Record:</h4>";
                $sample = mysqli_fetch_assoc($sample_query);
                echo "<pre>" . print_r($sample, true) . "</pre>";
            }
        }
        echo "<hr>";
    }
    echo "</div>";

    // Search for disease-related columns
    echo "<div class='section'>";
    echo "<h2>5. Disease Identification Columns</h2>";
    echo "<p>Looking for columns that might contain disease codes/IDs...</p>";
    
    $disease_columns = [];
    foreach ($all_tables as $table) {
        $columns_query = mysqli_query($link, "SHOW COLUMNS FROM `$table`");
        while ($col = mysqli_fetch_assoc($columns_query)) {
            $col_name = $col['Field'];
            if (stripos($col_name, 'disease') !== false || 
                stripos($col_name, 'diagnosis') !== false || 
                stripos($col_name, 'icd') !== false ||
                stripos($col_name, 'condition') !== false) {
                $disease_columns[] = "$table.$col_name";
                
                // Get sample values
                $sample = mysqli_query($link, "SELECT DISTINCT `$col_name` FROM `$table` LIMIT 10");
                echo "<div class='info'>";
                echo "<strong>Found: <code>$table.$col_name</code></strong><br>";
                echo "Sample values: ";
                $values = [];
                while ($row = mysqli_fetch_array($sample)) {
                    if ($row[0]) $values[] = $row[0];
                }
                echo implode(", ", $values);
                echo "</div>";
            }
        }
    }
    
    if (count($disease_columns) == 0) {
        echo "<div class='error'>No disease-related columns found. Please check your database manually.</div>";
    }
    echo "</div>";

    // Search for date columns
    echo "<div class='section'>";
    echo "<h2>6. Date Columns</h2>";
    echo "<p>Looking for date columns in relevant tables...</p>";
    
    foreach ($tables_to_check as $table) {
        $columns_query = mysqli_query($link, "SHOW COLUMNS FROM `$table`");
        $date_cols = [];
        while ($col = mysqli_fetch_assoc($columns_query)) {
            $type = strtolower($col['Type']);
            if (strpos($type, 'date') !== false || strpos($type, 'time') !== false) {
                $date_cols[] = $col['Field'];
            }
        }
        
        if (count($date_cols) > 0) {
            echo "<div class='info'>";
            echo "<strong>Table <code>$table</code> has date columns:</strong><br>";
            echo implode(", ", array_map(function($c) { return "<code>$c</code>"; }, $date_cols));
            echo "</div>";
        }
    }
    echo "</div>";

    // Search for outcome/status columns
    echo "<div class='section'>";
    echo "<h2>7. Outcome/Status Columns</h2>";
    echo "<p>Looking for columns that track patient outcomes...</p>";
    
    foreach ($tables_to_check as $table) {
        $columns_query = mysqli_query($link, "SHOW COLUMNS FROM `$table`");
        while ($col = mysqli_fetch_assoc($columns_query)) {
            $col_name = $col['Field'];
            if (stripos($col_name, 'outcome') !== false || 
                stripos($col_name, 'status') !== false || 
                stripos($col_name, 'result') !== false ||
                stripos($col_name, 'death') !== false) {
                
                // Get sample values
                $sample = mysqli_query($link, "SELECT DISTINCT `$col_name` FROM `$table` WHERE `$col_name` IS NOT NULL LIMIT 10");
                echo "<div class='info'>";
                echo "<strong>Found: <code>$table.$col_name</code></strong><br>";
                echo "Possible values: ";
                $values = [];
                while ($row = mysqli_fetch_array($sample)) {
                    if ($row[0]) $values[] = $row[0];
                }
                echo implode(", ", $values);
                echo "</div>";
            }
        }
    }
    echo "</div>";

    // Generate suggested query
    echo "<div class='section'>";
    echo "<h2>8. 🎯 Next Steps</h2>";
    echo "<div class='info'>";
    echo "<p><strong>Based on the information above, please send me:</strong></p>";
    echo "<ol>";
    echo "<li>Which table contains the patient/consultation records?</li>";
    echo "<li>Which column contains the disease ID/code?</li>";
    echo "<li>Which column contains the date?</li>";
    echo "<li>Which column (if any) contains death/outcome information?</li>";
    echo "</ol>";
    echo "<p>With this information, I can write the exact query for your system!</p>";
    echo "</div>";
    echo "</div>";
    ?>

</body>
</html>