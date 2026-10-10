<?php
/**
 * CBHI Invoice Data API
 * Fetches invoice data for the selected date range
 */

session_start();
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
error_reporting(0);
ini_set('display_errors', 0);

include(__DIR__ . '/../link.php');

header('Content-Type: application/json');

// Get date range parameters
$start_date = mysqli_real_escape_string($link, $_GET['start_date'] ?? date('Y-m-01'));
$end_date = mysqli_real_escape_string($link, $_GET['end_date'] ?? date('Y-m-d'));

$response = [
    'success' => true,
    'invoice_number' => 'INV-' . date('YmdHis'),
    'invoice_date' => date('Y/m/d'),
    'period' => date('Y/m', strtotime($start_date)),
    'facility' => [
        'name' => 'Kinyinya Health Center',
        'fosa' => '20111010',
        'type' => 'Health Center',
        'category' => 'Non-Medicalise'
    ],
    'bank' => [
        'name' => 'BPR',
        'account_name' => 'CENTRE DE SANTE KINYINYA',
        'account_number' => '401103397810123'
    ],
    'location' => [
        'address' => 'KIGALI CITY, GASABO, KINYINYA, TABA, MURAMA'
    ],
    'summary' => [
        'total_patients' => 0,
        'total_claims' => 0,
        'vouchers' => 0,
        'total_amount' => 'RWF 0'
    ],
    'items' => [],
    'totals' => [
        'subtotal' => 'RWF 0',
        'discount' => 'RWF 0',
        'grand_total' => 'RWF 0'
    ]
];

try {
    // Fetch total patients and claims for the period
    $claims_sql = "SELECT 
                    COUNT(DISTINCT o.client_id) as total_patients,
                    COUNT(DISTINCT CONCAT(o.client_id, '-', o.date)) as total_claims,
                    SUM(o.quantity * o.unityp) as total_amount
                   FROM orders o
                   WHERE o.date BETWEEN '$start_date' AND '$end_date'
                   AND o.deleted = 0";
    
    $claims_result = mysqli_query($link, $claims_sql);
    if ($claims_result) {
        $claims_data = mysqli_fetch_assoc($claims_result);
        $response['summary']['total_patients'] = $claims_data['total_patients'] ?? 0;
        $response['summary']['total_claims'] = $claims_data['total_claims'] ?? 0;
        $response['summary']['total_amount'] = 'RWF ' . number_format($claims_data['total_amount'] ?? 0);
        
        $total_amount = $claims_data['total_amount'] ?? 0;
        $response['totals']['subtotal'] = 'RWF ' . number_format($total_amount);
        $response['totals']['discount'] = 'RWF 0';
        $response['totals']['grand_total'] = 'RWF ' . number_format($total_amount);
    }

    // Fetch breakdown by specific categories
    $category_sql = "SELECT 
                     CASE 
                        WHEN o.category = 'consultation' THEN 'Consultations'
                        WHEN o.category = 'lab' THEN 'Laboratory test'
                        WHEN o.category = 'imagerie' OR o.category = 'imaging' THEN 'Medical imaging'
                        WHEN o.category = 'hosp' THEN 'Hospitalisation'
                        WHEN o.category = 'soins' AND o.category NOT IN ('consultation', 'lab') THEN 'Procedure'
                        WHEN o.category = 'ambulance' THEN 'Ambulance'
                        WHEN o.category = 'med' THEN 'Medicine'
                        WHEN o.category = 'consum' THEN 'Other consumables'
                        ELSE 'Other services'
                     END as description,
                     COUNT(*) as quantity,
                     AVG(o.unityp) as unit_price,
                     SUM(o.quantity * o.unityp) as amount
                    FROM orders o
                    WHERE o.date BETWEEN '$start_date' AND '$end_date'
                    AND o.deleted = 0
                    GROUP BY 
                     CASE 
                        WHEN o.category = 'consultation' THEN 'Consultations'
                        WHEN o.category = 'lab' THEN 'Laboratory test'
                        WHEN o.category = 'imagerie' OR o.category = 'imaging' THEN 'Medical imaging'
                        WHEN o.category = 'hosp' THEN 'Hospitalisation'
                        WHEN o.category = 'soins' AND o.category NOT IN ('consultation', 'lab') THEN 'Procedure'
                        WHEN o.category = 'ambulance' THEN 'Ambulance'
                        WHEN o.category = 'med' THEN 'Medicine'
                        WHEN o.category = 'consum' THEN 'Other consumables'
                        ELSE 'Other services'
                     END
                    ORDER BY amount DESC";
    
    $category_result = mysqli_query($link, $category_sql);
    if ($category_result) {
        while ($row = mysqli_fetch_assoc($category_result)) {
            $response['items'][] = [
                'description' => $row['description'],
                'quantity' => $row['quantity'],
                'unit_price' => 'RWF ' . number_format($row['unit_price'], 0),
                'amount' => 'RWF ' . number_format($row['amount'])
            ];
        }
    }

    // Ensure all categories are present even if zero
    $required_categories = [
        'Consultations',
        'Laboratory test',
        'Medical imaging',
        'Hospitalisation',
        'Procedure',
        'Ambulance',
        'Medicine',
        'Other consumables'
    ];

    $existing_descriptions = array_column($response['items'], 'description');
    
    // Sort items to maintain order
    $ordered_items = [];
    foreach ($required_categories as $category) {
        $found = false;
        foreach ($response['items'] as $item) {
            if ($item['description'] === $category) {
                $ordered_items[] = $item;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $ordered_items[] = [
                'description' => $category,
                'quantity' => 0,
                'unit_price' => 'RWF 0',
                'amount' => '0'
            ];
        }
    }
    $response['items'] = $ordered_items;

    // Calculate totals
    $subtotal = 0;
    foreach ($response['items'] as $item) {
        $amount = floatval(str_replace(',', '', $item['amount']));
        $subtotal += $amount;
    }
    
    // Add co-payment rows (placeholder - adjust based on your data)
    $patient_copay = 0; // Calculate from your actual data
    $indigent_copay = 0;
    $total_copay = $patient_copay + $indigent_copay;
    $tax = 0;
    $total_billed = $subtotal - $total_copay;
    $total_rssb = $total_billed;
    
    $response['items'][] = ['description' => 'Patient co-payment', 'quantity' => 0, 'unit_price' => 'RWF 0', 'amount' => number_format($patient_copay)];
    $response['items'][] = ['description' => 'Indigent co-payment', 'quantity' => 0, 'unit_price' => 'RWF 0', 'amount' => number_format($indigent_copay)];
    $response['items'][] = ['description' => 'Total co-pay', 'quantity' => 0, 'unit_price' => 'RWF 0', 'amount' => number_format($total_copay)];
    $response['items'][] = ['description' => 'Tax', 'quantity' => 0, 'unit_price' => 'RWF 0', 'amount' => number_format($tax)];
    $response['items'][] = ['description' => 'Total billed amount (100%)', 'quantity' => 0, 'unit_price' => 'RWF 0', 'amount' => number_format($total_billed)];
    $response['items'][] = ['description' => 'Total Amount billed to RSSB', 'quantity' => 0, 'unit_price' => 'RWF 0', 'amount' => number_format($total_rssb) . ' RWF'];
    
    $response['summary']['total_amount'] = 'RWF ' . number_format($total_rssb);
    $response['totals']['subtotal'] = 'RWF ' . number_format($subtotal);
    $response['totals']['discount'] = 'RWF ' . number_format($total_copay);
    $response['totals']['grand_total'] = 'RWF ' . number_format($total_rssb);

} catch (Exception $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
?>
