<?php
// Setup script for CBHI verification table
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
include(__DIR__ . '/../link.php');

echo "<h2>CBHI Verification Database Setup</h2>";

// Check if table exists
$check_table = "SHOW TABLES LIKE 'cbhi_verification_notes'";
$result = mysqli_query($link, $check_table);

if (mysqli_num_rows($result) > 0) {
    echo "<p style='color: green; font-size: 18px;'>✅ Table 'cbhi_verification_notes' already exists.</p>";
    
    // Check if columns exist
    $check_columns = "SHOW COLUMNS FROM cbhi_verification_notes";
    $columns_result = mysqli_query($link, $check_columns);
    $existing_columns = [];
    
    while ($row = mysqli_fetch_assoc($columns_result)) {
        $existing_columns[] = $row['Field'];
    }
    
    $required_columns = ['id', 'client_id', 'visit_date', 'ver_status', 'notes', 'voucher_rssb', 'verified_by', 'verified_at', 'created_at'];
    $missing_columns = array_diff($required_columns, $existing_columns);
    
    if (!empty($missing_columns)) {
        echo "<p style='color: orange;'>⚠️ Missing columns: " . implode(', ', $missing_columns) . "</p>";
        echo "<p>Please run the SQL setup script to add missing columns.</p>";
    } else {
        echo "<p style='color: green;'>✅ All required columns exist.</p>";
    }
    
    // Show existing data
    $data_check = "SELECT COUNT(*) as count FROM cbhi_verification_notes";
    $data_result = mysqli_query($link, $data_check);
    $data_row = mysqli_fetch_assoc($data_result);
    echo "<p>Current records in table: " . $data_row['count'] . "</p>";
    
} else {
    echo "<p style='color: orange;'>⚠️ Table 'cbhi_verification_notes' does not exist. Creating now...</p>";
    
    // Create the table
    $create_table = "CREATE TABLE `cbhi_verification_notes` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `client_id` varchar(50) NOT NULL,
      `visit_date` date NOT NULL,
      `ver_status` int(1) DEFAULT 0 COMMENT '0=Pending, 1=Approved, 2=Rejected, 3=Flagged',
      `notes` text DEFAULT NULL,
      `voucher_rssb` varchar(100) DEFAULT NULL,
      `verified_by` varchar(100) DEFAULT NULL,
      `verified_at` datetime DEFAULT NULL,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`),
      UNIQUE KEY `unique_visit` (`client_id`, `visit_date`),
      KEY `idx_client_id` (`client_id`),
      KEY `idx_visit_date` (`visit_date`),
      KEY `idx_ver_status` (`ver_status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (mysqli_query($link, $create_table)) {
        echo "<p style='color: green; font-size: 18px;'>✅ Table 'cbhi_verification_notes' created successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating table: " . mysqli_error($link) . "</p>";
    }
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li><a href='cbhi_dash.php'>Go to CBHI Dashboard</a></li>";
echo "<li><a href='cbhi_verify.php'>Go to Verification Page</a></li>";
echo "<li><a href='cbhi_errors.php'>Go to Error Panel</a></li>";
echo "<li><a href='cbhi_reports.php'>Go to Reports Page</a></li>";
echo "</ol>";
?>
