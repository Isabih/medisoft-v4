<?php
session_start();
if (!$_SESSION['valid_user']) {
    header("Location: ../login.php");
    exit;
}

require "../link.php";
?>
<!DOCTYPE html>
<html>
<head>
    <title>Disease ID Finder</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            padding: 20px; 
            background: #f5f5f5; 
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 { 
            color: #333; 
            border-bottom: 3px solid #007bff;
            padding-bottom: 10px;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 20px 0;
        }
        th { 
            background: #007bff; 
            color: white; 
            padding: 12px;
            text-align: left;
            position: sticky;
            top: 0;
        }
        td { 
            padding: 10px; 
            border: 1px solid #ddd; 
        }
        tr:nth-child(even) { 
            background: #f9f9f9; 
        }
        tr:hover { 
            background: #e3f2fd; 
        }
        .disease-id { 
            background: #28a745; 
            color: white; 
            padding: 5px 10px; 
            border-radius: 5px;
            font-weight: bold;
            display: inline-block;
            min-width: 50px;
            text-align: center;
        }
        .search-box {
            margin: 20px 0;
            padding: 20px;
            background: #e3f2fd;
            border-radius: 8px;
        }
        .search-box input {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            border: 2px solid #007bff;
            border-radius: 5px;
        }
        .stats {
            background: #fff3cd;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #ffc107;
        }
        .no-data {
            color: #999;
            font-style: italic;
        }
        .copy-btn {
            background: #17a2b8;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
        }
        .copy-btn:hover {
            background: #138496;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Find Your Disease IDs</h1>
        
        <div class="stats">
            <strong>📊 Quick Stats:</strong>
            <?php
            $total_diseases = mysqli_query($link, "SELECT COUNT(*) as total FROM diagnostic");
            $total = mysqli_fetch_assoc($total_diseases)['total'];
            
            $with_cases = mysqli_query($link, "SELECT COUNT(DISTINCT diag_id) as total FROM diag_client");
            $cases = mysqli_fetch_assoc($with_cases)['total'];
            
            echo "Total Diseases in System: <strong>$total</strong> | ";
            echo "Diseases with Cases: <strong>$cases</strong>";
            ?>
        </div>

        <div class="search-box">
            <form method="GET">
                <input type="text" 
                       name="search" 
                       placeholder="🔎 Type to search: malaria, measles, cholera, etc..." 
                       value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>"
                       autofocus>
            </form>
        </div>

        <?php
        $search = isset($_GET['search']) ? mysqli_real_escape_string($link, $_GET['search']) : '';
        
        $where = "";
        if ($search != '') {
            $where = "WHERE d.diagnostic LIKE '%$search%'";
        }
        
        // Get all diseases with case counts
        $query = "SELECT 
                    d.id, 
                    d.diagnostic,
                    COUNT(dc.diag_id) as total_cases,
                    MAX(dc.date) as last_case_date,
                    MIN(dc.date) as first_case_date
                  FROM diagnostic d 
                  LEFT JOIN diag_client dc ON d.id = dc.diag_id 
                  $where
                  GROUP BY d.id, d.diagnostic
                  ORDER BY total_cases DESC, d.diagnostic ASC";
        
        $result = mysqli_query($link, $query);
        
        if ($result && mysqli_num_rows($result) > 0) {
            echo "<p><strong>Found: " . mysqli_num_rows($result) . " disease(s)</strong></p>";
            
            echo "<table>";
            echo "<thead>";
            echo "<tr>";
            echo "<th style='width: 10%;'>ID</th>";
            echo "<th style='width: 45%;'>Disease Name</th>";
            echo "<th style='width: 15%;'>Total Cases</th>";
            echo "<th style='width: 15%;'>First Case</th>";
            echo "<th style='width: 15%;'>Last Case</th>";
            echo "</tr>";
            echo "</thead>";
            echo "<tbody>";
            
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<tr>";
                echo "<td><span class='disease-id'>" . $row['id'] . "</span></td>";
                echo "<td><strong>" . htmlspecialchars($row['diagnostic']) . "</strong></td>";
                
                if ($row['total_cases'] > 0) {
                    echo "<td style='color: #28a745; font-weight: bold;'>" . $row['total_cases'] . " cases</td>";
                    echo "<td>" . ($row['first_case_date'] ?: '-') . "</td>";
                    echo "<td>" . ($row['last_case_date'] ?: '-') . "</td>";
                } else {
                    echo "<td class='no-data'>No cases</td>";
                    echo "<td class='no-data'>-</td>";
                    echo "<td class='no-data'>-</td>";
                }
                
                echo "</tr>";
            }
            
            echo "</tbody>";
            echo "</table>";
        } else {
            echo "<div class='stats' style='background: #f8d7da; border-color: #dc3545;'>";
            echo "❌ No diseases found matching '<strong>$search</strong>'";
            echo "</div>";
        }
        ?>

        <div class="stats" style="background: #d4edda; border-color: #28a745; margin-top: 30px;">
            <h3>📝 How to Use These IDs:</h3>
            <ol>
                <li>Search for the disease you need (e.g., "malaria", "measles")</li>
                <li>Look at the green <span class='disease-id' style='font-size: 12px;'>ID</span> number</li>
                <li>Open your <code>weekly.php</code> file</li>
                <li>Find the disease line and replace the last number with this ID</li>
            </ol>
            <p><strong>Example:</strong></p>
            <code>td_four(3, 'Simple Malaria', $from, $to, '', <span style='background: yellow;'>50</span>); // Change 50 to the actual ID you found</code>
        </div>

        <div style="margin-top: 30px; padding: 20px; background: #e3f2fd; border-radius: 5px;">
            <h3>🎯 Common IDSR Diseases to Search:</h3>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
                <a href="?search=malaria" style="padding: 10px; background: white; text-decoration: none; color: #007bff; border-radius: 5px; text-align: center;">🔎 Malaria</a>
                <a href="?search=measles" style="padding: 10px; background: white; text-decoration: none; color: #007bff; border-radius: 5px; text-align: center;">🔎 Measles</a>
                <a href="?search=cholera" style="padding: 10px; background: white; text-decoration: none; color: #007bff; border-radius: 5px; text-align: center;">🔎 Cholera</a>
                <a href="?search=pneumonia" style="padding: 10px; background: white; text-decoration: none; color: #007bff; border-radius: 5px; text-align: center;">🔎 Pneumonia</a>
                <a href="?search=diarr" style="padding: 10px; background: white; text-decoration: none; color: #007bff; border-radius: 5px; text-align: center;">🔎 Diarrhea</a>
                <a href="?search=meningitis" style="padding: 10px; background: white; text-decoration: none; color: #007bff; border-radius: 5px; text-align: center;">🔎 Meningitis</a>
                <a href="?search=rabies" style="padding: 10px; background: white; text-decoration: none; color: #007bff; border-radius: 5px; text-align: center;">🔎 Rabies</a>
                <a href="?search=typhoid" style="padding: 10px; background: white; text-decoration: none; color: #007bff; border-radius: 5px; text-align: center;">🔎 Typhoid</a>
                <a href="?search=covid" style="padding: 10px; background: white; text-decoration: none; color: #007bff; border-radius: 5px; text-align: center;">🔎 COVID-19</a>
            </div>
            <div style="margin-top: 15px; text-align: center;">
                <a href="?" style="padding: 12px 30px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; display: inline-block;">📋 Show All Diseases</a>
            </div>
        </div>
    </div>
</body>
</html>