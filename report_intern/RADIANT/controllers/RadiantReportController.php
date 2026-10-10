<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once __DIR__ . '/../config/Database.php';
include_once __DIR__ . '/../models/RadiantReportModel.php';

class RadiantReportController {
    public function fetchRadiantOrders() {
        $database = new Database();
        $db = $database->connect();
        
        if($db === null) {
            http_response_code(500);
            echo json_encode(array(
                "status" => "error",
                "message" => "Database connection failed.",
                "timestamp" => date('Y-m-d H:i:s')
            ));
            return;
        }
        
        $radiantReport = new RadiantReport($db);
        
        // Get parameters
        $period = isset($_GET['period']) ? $_GET['period'] : null;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;

        try {
            $stmt = $radiantReport->getRadiantOrders($period, $limit);
            $orders = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                array_push($orders, $row);
            }
            
            http_response_code(200);
            echo json_encode(array(
                "status" => "success",
                "insurance" => "RADIANT",
                "period_filter" => $period ?? "all periods",
                "total_orders" => count($orders),
                "limit" => $limit,
                "timestamp" => date('Y-m-d H:i:s'),
                "data" => $orders
            ));
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(array(
                "status" => "error", 
                "message" => "Database error: " . $e->getMessage(),
                "timestamp" => date('Y-m-d H:i:s')
            ));
        }
    }

    public function fetchRadiantOrdersByType() {
        $database = new Database();
        $db = $database->connect();
        
        if($db === null) {
            http_response_code(500);
            echo json_encode(array(
                "status" => "error",
                "message" => "Database connection failed.",
                "timestamp" => date('Y-m-d H:i:s')
            ));
            return;
        }
        
        $radiantReport = new RadiantReport($db);
        $period = isset($_GET['period']) ? $_GET['period'] : null;

        try {
            $stmt = $radiantReport->getRadiantOrdersByType($period);
            $type_data = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                array_push($type_data, $row);
            }
            
            http_response_code(200);
            echo json_encode(array(
                "status" => "success",
                "insurance" => "RADIANT",
                "period_filter" => $period ?? "all periods",
                "total_types" => count($type_data),
                "timestamp" => date('Y-m-d H:i:s'),
                "data" => $type_data
            ));
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(array(
                "status" => "error", 
                "message" => "Database error: " . $e->getMessage(),
                "timestamp" => date('Y-m-d H:i:s')
            ));
        }
    }

    public function fetchRadiantOrdersSummary() {
        $database = new Database();
        $db = $database->connect();
        
        if($db === null) {
            http_response_code(500);
            echo json_encode(array(
                "status" => "error",
                "message" => "Database connection failed.",
                "timestamp" => date('Y-m-d H:i:s')
            ));
            return;
        }
        
        $radiantReport = new RadiantReport($db);
        $period = isset($_GET['period']) ? $_GET['period'] : null;

        try {
            $summary = $radiantReport->getRadiantOrdersSummary($period);
            
            if($summary) {
                http_response_code(200);
                echo json_encode(array(
                    "status" => "success",
                    "insurance" => "RADIANT",
                    "period_filter" => $period ?? "all periods",
                    "timestamp" => date('Y-m-d H:i:s'),
                    "summary" => $summary
                ));
            } else {
                http_response_code(404);
                echo json_encode(array(
                    "status" => "no_data",
                    "message" => "No RADIANT orders found",
                    "period" => $period,
                    "timestamp" => date('Y-m-d H:i:s')
                ));
            }
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(array(
                "status" => "error", 
                "message" => "Database error: " . $e->getMessage(),
                "timestamp" => date('Y-m-d H:i:s')
            ));
        }
    }

    public function fetchRadiantOrdersByDateRange() {
        $database = new Database();
        $db = $database->connect();
        
        if($db === null) {
            http_response_code(500);
            echo json_encode(array(
                "status" => "error",
                "message" => "Database connection failed.",
                "timestamp" => date('Y-m-d H:i:s')
            ));
            return;
        }
        
        $radiantReport = new RadiantReport($db);
        
        $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
        $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

        try {
            $stmt = $radiantReport->getRadiantOrdersByDateRange($start_date, $end_date);
            $date_data = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                array_push($date_data, $row);
            }
            
            http_response_code(200);
            echo json_encode(array(
                "status" => "success",
                "insurance" => "RADIANT",
                "date_range" => array(
                    "start" => $start_date,
                    "end" => $end_date
                ),
                "total_days" => count($date_data),
                "timestamp" => date('Y-m-d H:i:s'),
                "data" => $date_data
            ));
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(array(
                "status" => "error", 
                "message" => "Database error: " . $e->getMessage(),
                "timestamp" => date('Y-m-d H:i:s')
            ));
        }
    }

    public function fetchRadiantPatientOrders() {
        $database = new Database();
        $db = $database->connect();
        
        if($db === null) {
            http_response_code(500);
            echo json_encode(array(
                "status" => "error",
                "message" => "Database connection failed.",
                "timestamp" => date('Y-m-d H:i:s')
            ));
            return;
        }
        
        $radiantReport = new RadiantReport($db);
        
        $patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
        $period = isset($_GET['period']) ? $_GET['period'] : null;

        if ($patient_id <= 0) {
            http_response_code(400);
            echo json_encode(array(
                "status" => "error",
                "message" => "Patient ID is required and must be a positive number",
                "timestamp" => date('Y-m-d H:i:s')
            ));
            return;
        }

        try {
            $stmt = $radiantReport->getRadiantPatientOrders($patient_id, $period);
            $orders = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                array_push($orders, $row);
            }
            
            http_response_code(200);
            echo json_encode(array(
                "status" => "success",
                "insurance" => "RADIANT",
                "patient_id" => $patient_id,
                "period_filter" => $period ?? "all periods",
                "total_orders" => count($orders),
                "timestamp" => date('Y-m-d H:i:s'),
                "data" => $orders
            ));
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(array(
                "status" => "error", 
                "message" => "Database error: " . $e->getMessage(),
                "timestamp" => date('Y-m-d H:i:s')
            ));
        }
    }
}