<?php
require '../../../link.php';
require 'manage_exam.php';
// require '../../../PHPOffice';

if (!isset($_POST['item_id'], $_POST['date1'], $_POST['date2'])) {
    die("Missing parameters");
}

$choice = $_POST['item_id'];
$date1 = $_POST['date1'];
$date2 = $_POST['date2'];

// Set headers to prompt Excel download
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=lab_report_" . date("Y-m-d") . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// Output table structure
// Get item name
$act_query = mysqli_query($link, "SELECT act FROM acts WHERE act_id = $choice");
$act_row = mysqli_fetch_assoc($act_query);
$exam_name = strtoupper(substr($act_row['act'], 0, 40));

// Optional: Add styling for Excel
echo "<style>
  table {
    border-collapse: collapse;
    width: 100%;
    font-family: Arial, sans-serif;
    font-size: 12px;
  }
  th, td {
    border: 1px solid #444;
    padding: 5px;
    text-align: left;
  }
  th {
    background-color: #f2f2f2;
    font-weight: bold;
  }
  tr:nth-child(even) {
    background-color: #f9f9f9;
  }
</style>";

// Output report title
echo "<h2>Lab Report: $exam_name</h2>";
echo "<p><strong>Date Range:</strong> $date1 to $date2</p>";

// Output table
echo "<table border='1'>";
echo "<thead>";
title(); // Outputs table headers
echo "</thead>";
echo "<tbody>";
exrep3($link, $choice, $date1, $date2); // Outputs all data rows
echo "</tbody>";
echo "</table>";

?>
