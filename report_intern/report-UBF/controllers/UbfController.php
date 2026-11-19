<?php
// Controller responsible for handling UBF insurance reports
class UbfController {
    private $reportData;

    public function __construct($db) {
        $this->reportData = new UbfModel($db);
    }

    // Get all UBF data with calculations - MODIFIED TO ACCEPT PERIOD PARAMETER
    public function getAllUBFData($period = null) {
        try {
            // Get category filter if provided (optional)
            $category = isset($_GET['category']) ? $_GET['category'] : null;
            
            // Pass period to the model
            $result = $this->reportData->getUBFData($period, $category);
            
            $data = array();
            $summary = [
                'total_amount_sum' => 0,
                'fifteen_percent_sum' => 0,
                'eightyfive_percent_sum' => 0,
                'consultation_sum' => 0,
                'laboratoire_sum' => 0,
                'hospitalization_sum' => 0,
                'soins_sum' => 0,
                'ambulance_sum' => 0,
                'consommable_sum' => 0,
                'med_sum' => 0,
                'TM_sum' => 0
            ];
            
            while($row = $result->fetch(PDO::FETCH_ASSOC)) {
                // Compute totals if not provided by the query
                if (!isset($row['total_amount']) && isset($row['quantity'], $row['unityp'])) {
                    $row['total_amount'] = $row['quantity'] * $row['unityp'];
                }
                if (!isset($row['fifteen_percent']) && isset($row['total_amount'])) {
                    $row['fifteen_percent'] = $row['total_amount'] * 0.15;
                }
                if (!isset($row['eightyfive_percent']) && isset($row['total_amount'])) {
                    $row['eightyfive_percent'] = $row['total_amount'] * 0.85;
                }

                // Add to summary totals
                $summary['total_amount_sum'] += $row['total_amount'];
                $summary['fifteen_percent_sum'] += $row['fifteen_percent'];
                $summary['eightyfive_percent_sum'] += $row['eightyfive_percent'];
                
                // Sum by service type
                switch($row['type']) {
                    case 'consultation':
                        $summary['consultation_sum'] += $row['total_amount'];
                        break;
                    case 'laboratoire':
                        $summary['laboratoire_sum'] += $row['total_amount'];
                        break;
                    case 'hospitalization':
                        $summary['hospitalization_sum'] += $row['total_amount'];
                        break;
                    case 'soins':
                        $summary['soins_sum'] += $row['total_amount'];
                        break;
                    case 'ambulance':
                        $summary['ambulance_sum'] += $row['total_amount'];
                        break;
                    case 'consommable':
                        $summary['consommable_sum'] += $row['total_amount'];
                        break;
                    case 'med':
                        $summary['med_sum'] += $row['total_amount'];
                        break;
                    case 'TM':
                        $summary['TM_sum'] += $row['total_amount'];
                        break;
                }
                
                array_push($data, $row);
            }
            
            // Get period info for response
            $periodInfo = $period ? $period : 'all_periods';
            
            // Add summary to response
            $response = [
                'period' => $periodInfo,
                'total_records' => count($data),
                'details' => $data,
                'summary' => [
                    'grand_total_amount' => round($summary['total_amount_sum'], 2),
                    'total_fifteen_percent' => round($summary['fifteen_percent_sum'], 2),
                    'total_eightyfive_percent' => round($summary['eightyfive_percent_sum'], 2),
                    'by_service_type' => [
                        'consultation' => round($summary['consultation_sum'], 2),
                        'laboratoire' => round($summary['laboratoire_sum'], 2),
                        'hospitalization' => round($summary['hospitalization_sum'], 2),
                        'soins' => round($summary['soins_sum'], 2),
                        'ambulance' => round($summary['ambulance_sum'], 2),
                        'consommable' => round($summary['consommable_sum'], 2),
                        'med' => round($summary['med_sum'], 2),
                        'TM' => round($summary['TM_sum'], 2)
                    ]
                ]
            ];
            
            return $this->sendResponse(200, 'Success', $response);
        } catch(Exception $e) {
            $code = strpos($e->getMessage(), 'category') !== false ? 400 : 500;
            return $this->sendResponse($code, 'Error: ' . $e->getMessage(), null);
        }
    }

    // Get detailed summary with calculations - MODIFIED TO ACCEPT PERIOD
    public function getDetailedSummary($period = null) {
        try {
            $period = isset($_GET['period']) ? $_GET['period'] : $period;
            
            $result = $this->reportData->getUBFDetailedSummary($period);
            $data = $result->fetch(PDO::FETCH_ASSOC);
            
            // Add calculated fields if not null
            if($data) {
                $data['period'] = $period ?: 'all_periods';
                $data['fifteen_percent_total'] = round($data['total_amount'] * 0.15, 2);
                $data['eightyfive_percent_total'] = round($data['total_amount'] * 0.85, 2);
                
                $data['fifteen_percent_breakdown'] = [
                    'consultation' => round($data['consultation_total'] * 0.15, 2),
                    'laboratoire' => round($data['laboratoire_total'] * 0.15, 2),
                    'hospitalization' => round($data['hospitalization_total'] * 0.15, 2),
                    'soins' => round($data['soins_total'] * 0.15, 2),
                    'ambulance' => round($data['ambulance_total'] * 0.15, 2),
                    'consommable' => round($data['consommable_total'] * 0.15, 2),
                    'med' => round($data['med_total'] * 0.15, 2),
                    'TM' => round($data['TM_total'] * 0.15, 2)
                ];
                
                $data['eightyfive_percent_breakdown'] = [
                    'consultation' => round($data['consultation_total'] * 0.85, 2),
                    'laboratoire' => round($data['laboratoire_total'] * 0.85, 2),
                    'hospitalization' => round($data['hospitalization_total'] * 0.85, 2),
                    'soins' => round($data['soins_total'] * 0.85, 2),
                    'ambulance' => round($data['ambulance_total'] * 0.85, 2),
                    'consommable' => round($data['consommable_total'] * 0.85, 2),
                    'med' => round($data['med_total'] * 0.85, 2),
                    'TM' => round($data['TM_total'] * 0.85, 2)
                ];
            }
            
            return $this->sendResponse(200, 'Success', $data);
        } catch(Exception $e) {
            $code = strpos($e->getMessage(), 'category') !== false ? 400 : 500;
            return $this->sendResponse($code, 'Error: ' . $e->getMessage(), null);
        }
    }

    // Get detailed category breakdown - MODIFIED TO ACCEPT PERIOD
    public function getCategoryBreakdown($period = null) {
        try {
            $period = isset($_GET['period']) ? $_GET['period'] : $period;
            
            $result = $this->reportData->getUBFByCategoryDetailed($period);
            
            $data = array();
            $grandTotal = [
                'category' => 'GRAND TOTAL',
                'patient_count' => 0,
                'order_count' => 0,
                'consultation_total' => 0,
                'laboratoire_total' => 0,
                'hospitalization_total' => 0,
                'soins_total' => 0,
                'ambulance_total' => 0,
                'consommable_total' => 0,
                'med_total' => 0,
                'TM_total' => 0,
                'category_total' => 0,
                'fifteen_percent' => 0,
                'eightyfive_percent' => 0
            ];
            
            while($row = $result->fetch(PDO::FETCH_ASSOC)) {
                if($row['category'] !== null) {
                    array_push($data, $row);
                    
                    // Add to grand total
                    $grandTotal['patient_count'] += $row['patient_count'];
                    $grandTotal['order_count'] += $row['order_count'];
                    $grandTotal['consultation_total'] += $row['consultation_total'];
                    $grandTotal['laboratoire_total'] += $row['laboratoire_total'];
                    $grandTotal['hospitalization_total'] += $row['hospitalization_total'];
                    $grandTotal['soins_total'] += $row['soins_total'];
                    $grandTotal['ambulance_total'] += $row['ambulance_total'];
                    $grandTotal['consommable_total'] += $row['consommable_total'];
                    $grandTotal['med_total'] += $row['med_total'];
                    $grandTotal['TM_total'] += $row['TM_total'];
                    $grandTotal['category_total'] += $row['category_total'];
                    $grandTotal['fifteen_percent'] += $row['fifteen_percent'];
                    $grandTotal['eightyfive_percent'] += $row['eightyfive_percent'];
                }
            }
            
            // Round grand total values
            foreach($grandTotal as $key => $value) {
                if($key !== 'category') {
                    $grandTotal[$key] = round($value, 2);
                }
            }
            
            $response = [
                'period' => $period ?: 'all_periods',
                'categories' => $data,
                'grand_total' => $grandTotal
            ];
            
            return $this->sendResponse(200, 'Success', $response);
        } catch(Exception $e) {
            $code = strpos($e->getMessage(), 'category') !== false ? 400 : 500;
            return $this->sendResponse($code, 'Error: ' . $e->getMessage(), null);
        }
    }

    // Get period breakdown - MODIFIED TO ACCEPT PERIOD
    public function getPeriodBreakdown($period = null) {
        try {
            $period = isset($_GET['period']) ? $_GET['period'] : $period;
            
            $result = $this->reportData->getUBFByPeriod($period);
            
            $data = array();
            $overallTotal = [
                'total_all_periods' => 0,
                'total_fifteen_percent' => 0,
                'total_eightyfive_percent' => 0
            ];
            
            while($row = $result->fetch(PDO::FETCH_ASSOC)) {
                $overallTotal['total_all_periods'] += $row['daily_total'];
                $overallTotal['total_fifteen_percent'] += $row['daily_fifteen_percent'];
                $overallTotal['total_eightyfive_percent'] += $row['daily_eightyfive_percent'];
                array_push($data, $row);
            }
            
            $overallTotal['total_all_periods'] = round($overallTotal['total_all_periods'], 2);
            $overallTotal['total_fifteen_percent'] = round($overallTotal['total_fifteen_percent'], 2);
            $overallTotal['total_eightyfive_percent'] = round($overallTotal['total_eightyfive_percent'], 2);
            
            $response = [
                'requested_period' => $period ?: 'all_periods',
                'periods' => $data,
                'overall_totals' => $overallTotal
            ];
            
            return $this->sendResponse(200, 'Success', $response);
        } catch(Exception $e) {
            $code = strpos($e->getMessage(), 'category') !== false ? 400 : 500;
            return $this->sendResponse($code, 'Error: ' . $e->getMessage(), null);
        }
    }

    // Send JSON response
    private function sendResponse($statusCode, $message, $data) {
        http_response_code($statusCode);
        echo json_encode([
            'status' => $statusCode,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }
}
?>