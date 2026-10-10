<?php
require '../vendor/autoload.php'; // PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\IOFactory;

$pdo = new PDO("mysql:host=localhost;dbname=remera;charset=utf8mb4", 'root', 'raymond1');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Table Definitions
$pdo->exec("
    CREATE TABLE IF NOT EXISTS cbhi_tariff (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rhic VARCHAR(255),
        speciality VARCHAR(255),
        ichi_code VARCHAR(255),
        procedure_name TEXT,
        health_posts DECIMAL(10,2),
        health_centers DECIMAL(10,2),
        medicalized_health_centers DECIMAL(10,2),
        district_hospitals DECIMAL(10,2),
        provincial_hospitals DECIMAL(10,2),
        l2th DECIMAL(10,2),
        specialized_uth_hospitals DECIMAL(10,2)
    );

    CREATE TABLE IF NOT EXISTS rama_tariff (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rhic VARCHAR(255),
        speciality VARCHAR(255),
        ichi_code VARCHAR(255),
        procedure_name TEXT,
        health_centers DECIMAL(10,2),
        medicalized_health_centers DECIMAL(10,2),
        district_hospitals DECIMAL(10,2),
        provincial_hospitals DECIMAL(10,2),
        l2th DECIMAL(10,2),
        specialized_uth_hospitals DECIMAL(10,2)
    );

    CREATE TABLE IF NOT EXISTS private_tariff (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rhic VARCHAR(255),
        speciality VARCHAR(255),
        ichi_code VARCHAR(255),
        procedure_name TEXT,
        health_centers DECIMAL(10,2),
        medicalized_health_centers DECIMAL(10,2),
        district_hospitals DECIMAL(10,2),
        provincial_hospitals DECIMAL(10,2),
        l2th DECIMAL(10,2),
        specialized_uth_hospitals DECIMAL(10,2)
    );
");

// Load Excel file
$spreadsheet = IOFactory::load('Final Tariff Tables - Public.xlsx');

// Sheet and table mapping
$map = [
    'CBHI' => [
        'table' => 'cbhi_tariff',
        'columns' => ['rhic', 'speciality', 'ichi_code', 'procedure_name', 'health_posts', 'health_centers', 'medicalized_health_centers', 'district_hospitals', 'provincial_hospitals', 'l2th', 'specialized_uth_hospitals']
    ],
    'RAMA' => [
        'table' => 'rama_tariff',
        'columns' => ['rhic', 'speciality', 'ichi_code', 'procedure_name', 'health_centers', 'medicalized_health_centers', 'district_hospitals', 'provincial_hospitals', 'l2th', 'specialized_uth_hospitals']
    ],
    'Private Insurance' => [
        'table' => 'private_tariff',
        'columns' => ['rhic', 'speciality', 'ichi_code', 'procedure_name', 'health_centers', 'medicalized_health_centers', 'district_hospitals', 'provincial_hospitals', 'l2th', 'specialized_uth_hospitals']
    ]
];

// Insert data from each sheet
foreach ($map as $sheetName => $info) {
    $sheet = $spreadsheet->getSheetByName($sheetName);
    if (!$sheet) continue;

    $rows = $sheet->toArray();
    $columns = $info['columns'];
    $table = $info['table'];

    for ($i = 2; $i < count($rows); $i++) { // start from row 3 (0-based index)
        $data = array_slice($rows[$i], 0, count($columns));
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $query = "INSERT INTO $table (" . implode(',', $columns) . ") VALUES ($placeholders)";
        $stmt = $pdo->prepare($query);
        $stmt->execute($data);
    }
}

echo "All data imported successfully.";
?>
