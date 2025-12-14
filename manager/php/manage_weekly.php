<?php
/**
 * COMPLETE manage_weekly.php file
 * 
 * IMPORTANT: Place a copy of this file in BOTH locations:
 * 1. dashboard/php/manage_weekly.php
 * 2. dashboard/sections/manage_weekly.php
 * 
 * Or just use ONE location and update weekly.php to only require it once
 */

// Prevent function redeclaration if file is included twice
if (!function_exists('hc')) {

function hc($link)
{
    $address = mysqli_query($link, "SELECT * FROM address");
    if (!$address) {
        die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowaddress = mysqli_fetch_array($address, MYSQLI_ASSOC)) {
        $hc = $rowaddress['hc'];
        return $hc;
    }
    return "Health Facility"; // Default if no data
}

/**
 * Get diagnosis count for a specific disease and date range
 * THIS IS THE KEY FUNCTION - It now actually queries the database
 */
function select_diagnosis($from, $to, $age, $diagno)
{
    global $link;
    
    // Sanitize inputs
    $from = mysqli_real_escape_string($link, $from);
    $to = mysqli_real_escape_string($link, $to);
    $diagno = mysqli_real_escape_string($link, $diagno);
    
    // Query to count cases
    $sql = mysqli_query($link, "SELECT COUNT(diag_id) AS diag_id 
                                FROM diag_client, patients 
                                WHERE patients.patient_id = diag_client.client_id 
                                AND diag_id = '$diagno' 
                                AND diag_client.date BETWEEN '$from' AND '$to'");
    
    if ($sql) {
        while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $q = $row['diag_id'];
            return $q;
        }
    }
    return 0;
}

/**
 * Get death count for a specific disease and date range
 */
function select_deaths($from, $to, $diagno)
{
    global $link;
    
    $from = mysqli_real_escape_string($link, $from);
    $to = mysqli_real_escape_string($link, $to);
    $diagno = mysqli_real_escape_string($link, $diagno);
    
    // Try multiple ways to find deaths based on your database structure
    
    // Method 1: Check if diag_client has outcome column
    $sql = mysqli_query($link, "SELECT COUNT(DISTINCT dc.client_id) AS deaths
                                FROM diag_client dc
                                INNER JOIN patients p ON p.patient_id = dc.client_id
                                WHERE dc.diag_id = '$diagno' 
                                AND dc.date BETWEEN '$from' AND '$to'
                                AND dc.outcome IN ('death', 'died', 'deceased', 'Death', 'Died', 'Deceased')");
    
    if ($sql && mysqli_num_rows($sql) > 0) {
        $row = mysqli_fetch_assoc($sql);
        if ($row['deaths'] > 0) {
            return (int)$row['deaths'];
        }
    }
    
    // Method 2: Check diags table for outcomes
    $sql2 = mysqli_query($link, "SELECT COUNT(DISTINCT dc.client_id) AS deaths
                                 FROM diag_client dc
                                 INNER JOIN diags d ON d.id = dc.diag_id
                                 WHERE dc.diag_id = '$diagno' 
                                 AND dc.date BETWEEN '$from' AND '$to'
                                 AND (d.outcome = 'death' OR d.outcome = 'died')");
    
    if ($sql2 && mysqli_num_rows($sql2) > 0) {
        $row = mysqli_fetch_assoc($sql2);
        if ($row['deaths'] > 0) {
            return (int)$row['deaths'];
        }
    }
    
    // Method 3: Check if there's a deaths column directly
    $sql3 = mysqli_query($link, "SELECT SUM(deaths) AS total_deaths
                                 FROM diag_client
                                 WHERE diag_id = '$diagno' 
                                 AND date BETWEEN '$from' AND '$to'");
    
    if ($sql3 && mysqli_num_rows($sql3) > 0) {
        $row = mysqli_fetch_assoc($sql3);
        if ($row['total_deaths'] > 0) {
            return (int)$row['total_deaths'];
        }
    }
    
    return 0;
}

/**
 * Render table header with four columns
 */
function th_four($col1, $col2, $col3, $col4)
{
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th style='width: 5%; text-align: center; padding: 8px; border: 1px solid #333;'>$col1</th>";
    echo "<th style='width: 60%; padding: 8px; border: 1px solid #333;'>$col2</th>";
    echo "<th style='width: 17.5%; text-align: center; padding: 8px; border: 1px solid #333;'>$col3</th>";
    echo "<th style='width: 17.5%; text-align: center; padding: 8px; border: 1px solid #333;'>$col4</th>";
    echo "</tr>";
}

/**
 * Render table header spanning all columns
 */
function th_head($title)
{
    echo "<tr style='background-color: #d0d0d0;'>";
    echo "<th colspan='4' style='padding: 10px; text-align: center; font-size: 16px; border: 1px solid #333;'>$title</th>";
    echo "</tr>";
}

/**
 * Render three-column row (for facility info)
 */
function td_three($rowNum, $label, $value)
{
    echo "<tr>";
    echo "<td style='width: 5%; text-align: center; padding: 8px; border: 1px solid #333;'><strong>$rowNum</strong></td>";
    echo "<td style='width: 60%; padding: 8px; border: 1px solid #333;'>$label</td>";
    echo "<td style='width: 35%; padding: 8px; border: 1px solid #333;'><strong>" . htmlspecialchars($value) . "</strong></td>";
    echo "</tr>";
}

/**
 * Render disease data row with REAL data from database
 * THIS IS THE MAIN FUNCTION THAT SHOWS DATA
 */
function td_four($num, $disease, $from, $to, $age, $diagno)
{
    global $link;
    
    // Get actual case count from database
    $cases = select_diagnosis($from, $to, $age, $diagno);
    
    // Get actual death count from database
    $deaths = select_deaths($from, $to, $diagno);
    
    // Display the row with REAL data
    echo "<tr>";
    if ($num != '') {
        echo "<td style='width: 5%; text-align: center; padding: 8px; border: 1px solid #333;'><strong>$num</strong></td>";
    } else {
        echo "<td style='width: 5%; text-align: center; padding: 8px; border: 1px solid #333;'></td>";
    }
    echo "<td style='width: 60%; padding: 8px; border: 1px solid #333;'>" . htmlspecialchars($disease) . "</td>";
    
    // Show cases with styling
    if ($cases > 0) {
        echo "<td style='width: 17.5%; text-align: center; padding: 8px; border: 1px solid #333;'><strong style='color: #007bff;'>$cases</strong></td>";
    } else {
        echo "<td style='width: 17.5%; text-align: center; padding: 8px; border: 1px solid #333; color: #999;'>0</td>";
    }
    
    // Show deaths with styling
    if ($deaths > 0) {
        echo "<td style='width: 17.5%; text-align: center; padding: 8px; border: 1px solid #333;'><strong style='color: #dc3545;'>$deaths</strong></td>";
    } else {
        echo "<td style='width: 17.5%; text-align: center; padding: 8px; border: 1px solid #333; color: #999;'>0</td>";
    }
    
    echo "</tr>";
}

/**
 * Render signature/verification row
 */
function td_last_four($label1, $value1, $label2, $value2)
{
    echo "<tr>";
    echo "<td colspan='2' style='padding: 15px; border: 1px solid #333;'><strong>$label1:</strong> $value1</td>";
    echo "<td colspan='2' style='padding: 15px; border: 1px solid #333;'><strong>$label2:</strong> $value2</td>";
    echo "</tr>";
}

/**
 * Calculate epidemiological week number
 */
function getEpiWeek($date)
{
    $timestamp = strtotime($date);
    return date('W', $timestamp);
}

} // End of function_exists check
?>