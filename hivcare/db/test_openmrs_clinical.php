<?php
/**
 * Test script to explore OpenMRS clinical data structure
 */
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);

$host = '192.168.1.15';
$dbname = 'openmrs';
$dbuser = 'medisoft';
$dbpass = 'Medisoft@123';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    echo "=== OpenMRS Clinical Data Structure ===\n\n";

    // Check concept 856 (Viral Load)
    echo "Concept 856 (Viral Load):\n";
    $vlConcept = $pdo->query("SELECT concept_id, uuid, short_name, description FROM concept WHERE concept_id = 856")->fetch();
    if ($vlConcept) {
        $desc = $vlConcept['description'] ? substr($vlConcept['description'], 0, 50) : '';
        echo "- ID: {$vlConcept['concept_id']}, UUID: {$vlConcept['uuid']}, Short: {$vlConcept['short_name']}, Desc: $desc\n";

        // Sample viral load observations
        $vlObs = $pdo->query("
            SELECT o.*, p.person_id
            FROM obs o
            JOIN patient_program pp ON o.person_id = pp.patient_id
            JOIN person p ON pp.patient_id = p.person_id
            WHERE o.concept_id = 856 AND pp.program_id = 2 AND o.voided = 0
            LIMIT 5
        ")->fetchAll();
        echo "Sample viral load observations:\n";
        foreach ($vlObs as $obs) {
            $value = $obs['value_text'] ?? $obs['value_numeric'] ?? '';
            echo "- Person: {$obs['person_id']}, Value: $value, Date: {$obs['obs_datetime']}\n";
        }
    } else {
        echo "- Concept 856 not found\n";
    }
    echo "\n";

    // Search for regimen concepts
    echo "Regimen-related concepts:\n";
    $regimenConcepts = $pdo->query("
        SELECT concept_id, uuid, short_name, description
        FROM concept
        WHERE short_name LIKE '%regimen%' OR short_name LIKE '%treatment%' OR short_name LIKE '%current%'
        OR description LIKE '%regimen%' OR description LIKE '%treatment%'
        LIMIT 20
    ")->fetchAll();
    foreach ($regimenConcepts as $concept) {
        $desc = $concept['description'] ? substr($concept['description'], 0, 50) : '';
        echo "- ID: {$concept['concept_id']}, Short: {$concept['short_name']}, Desc: $desc\n";
    }
    echo "\n";

    // Check concept 5096 (most common obs)
    echo "Concept 5096 (most common):\n";
    $concept5096 = $pdo->query("SELECT concept_id, uuid, short_name, description FROM concept WHERE concept_id = 5096")->fetch();
    if ($concept5096) {
        $desc = $concept5096['description'] ? substr($concept5096['description'], 0, 100) : '';
        echo "- ID: {$concept5096['concept_id']}, Short: {$concept5096['short_name']}, Desc: $desc\n";
    }
    echo "\n";

    // Search for ARV in descriptions
    echo "ARV-related concepts:\n";
    $arvConcepts = $pdo->query("
        SELECT concept_id, uuid, short_name, description
        FROM concept
        WHERE description LIKE '%arv%' OR description LIKE '%antiretroviral%' OR description LIKE '%zidovudine%'
        OR description LIKE '%lamivudine%' OR description LIKE '%efavirenz%'
        LIMIT 20
    ")->fetchAll();
    foreach ($arvConcepts as $concept) {
        $desc = $concept['description'] ? substr($concept['description'], 0, 50) : '';
        echo "- ID: {$concept['concept_id']}, Short: {$concept['short_name']}, Desc: $desc\n";
    }
    echo "\n";

    // Count obs by concept for HIV patients
    echo "Obs count by concept:\n";
    $obsCount = $pdo->query("
        SELECT c.concept_id, c.short_name, c.description, COUNT(*) as count
        FROM obs o
        JOIN concept c ON o.concept_id = c.concept_id
        JOIN patient_program pp ON o.person_id = pp.patient_id
        WHERE pp.program_id = 2 AND o.voided = 0
        GROUP BY c.concept_id, c.short_name, c.description
        ORDER BY count DESC
        LIMIT 30
    ")->fetchAll();
    foreach ($obsCount as $row) {
        $name = $row['short_name'] ?: ($row['description'] ? substr($row['description'], 0, 60) : "Concept {$row['concept_id']}");
        echo "- ID {$row['concept_id']}: $name ({$row['count']})\n";
    }
    echo "\n";

    // Get full descriptions for top 10 concepts
    echo "Full descriptions for top 10 concepts:\n";
    $topConcepts = $pdo->query("
        SELECT c.concept_id, c.short_name, c.description
        FROM obs o
        JOIN concept c ON o.concept_id = c.concept_id
        JOIN patient_program pp ON o.person_id = pp.patient_id
        WHERE pp.program_id = 2 AND o.voided = 0
        GROUP BY c.concept_id, c.short_name, c.description
        ORDER BY COUNT(*) DESC
        LIMIT 10
    ")->fetchAll();
    foreach ($topConcepts as $row) {
        echo "- ID {$row['concept_id']}: " . ($row['description'] ?: 'No description') . "\n";
    }
    echo "\n";

    // Check for drug_order table
    echo "Drug order table:\n";
    $drugOrderExists = $pdo->query("SHOW TABLES LIKE 'drug_order'")->fetchAll();
    if (!empty($drugOrderExists)) {
        $drugOrderStructure = $pdo->query("DESCRIBE drug_order")->fetchAll();
        echo "- Drug order table structure:\n";
        foreach ($drugOrderStructure as $col) {
            echo "  - {$col['Field']} ({$col['Type']})\n";
        }
        $drugOrders = $pdo->query("SELECT * FROM drug_order LIMIT 5")->fetchAll();
        echo "Sample drug orders:\n";
        foreach ($drugOrders as $order) {
            $discontinued = $order['discontinued'] ?? 'N/A';
            echo "- Order ID: {$order['order_id']}, Drug: {$order['drug_inventory_id']}, Discontinued: $discontinued\n";
        }
    } else {
        echo "- Drug order table does not exist\n";
    }
    echo "\n";

    // Check for order table
    echo "Order table:\n";
    $orderExists = $pdo->query("SHOW TABLES LIKE 'order'")->fetchAll();
    if (!empty($orderExists)) {
        $orderStructure = $pdo->query("DESCRIBE `order`")->fetchAll();
        echo "- Order table exists\n";
        foreach ($orderStructure as $col) {
            echo "  - {$col['Field']} ({$col['Type']})\n";
        }
    } else {
        echo "- Order table does not exist\n";
    }
    echo "\n";

    // Sample encounters
    echo "Sample encounter records:\n";
    $sampleEnc = $pdo->query("
        SELECT e.*, et.name as encounter_type
        FROM encounter e
        JOIN encounter_type et ON e.encounter_type = et.encounter_type_id
        JOIN patient_program pp ON e.patient_id = pp.patient_id
        WHERE pp.program_id = 2
        LIMIT 5
    ")->fetchAll();
    foreach ($sampleEnc as $enc) {
        echo "- Patient: {$enc['patient_id']}, Type: {$enc['encounter_type']}, Date: {$enc['encounter_datetime']}\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
