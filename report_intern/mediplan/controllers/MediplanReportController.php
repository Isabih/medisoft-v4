<?php
// controllers/MediplanReportController.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../../link2.php';
include_once '../models/MediplanReportModel.php';

class MediplanReportController {
    public function fetchOrdersByPeriod() {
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
        
        $orderReport = new MediplanReportModel($db);
        
        // Get parameters
        $period = isset($_GET['period']) ? $_GET['period'] : null;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;

        try {
            $stmt = $orderReport->getOrdersByPeriod($period, $limit);
            $orders = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                array_push($orders, $row);
            }
            
            if(count($orders) > 0) {
                http_response_code(200);
                echo json_encode(array(
                    "status" => "success",
                    "period" => $period,
                    "total_orders" => count($orders),
                    "limit" => $limit,
                    "timestamp" => date('Y-m-d H:i:s'),
                    "data" => $orders
                ));
            } else {
                http_response_code(404);
                echo json_encode(array(
                    "status" => "no_data",
                    "message" => "No orders found for period: " . $period,
                    "period" => $period,
                    "timestamp" => date('Y-m-d H:i:s')
                ));
            }
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(array(
                "status" => "error", 
                "message" => "Database error: " . $e->getMessage(),
                "period" => $period,
                "timestamp" => date('Y-m-d H:i:s')
            ));
        }
    }

    public function fetchOrdersByType() {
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
        
        $orderReport = new MediplanReportModel($db);
        
        $period = isset($_GET['period']) ? $_GET['period'] : null;
        $type = isset($_GET['type']) ? $_GET['type'] : null;

        try {
            $stmt = $orderReport->getOrdersByType($period, $type);
            $type_data = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                array_push($type_data, $row);
            }
            
            http_response_code(200);
            echo json_encode(array(
                "status" => "success",
                "period" => $period,
                "type_filter" => $type ?? "all",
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

    public function fetchOrdersSummary() {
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
        
        $orderReport = new MediplanReportModel($db);
        $period = isset($_GET['period']) ? $_GET['period'] : null;

        try {
            $stmt = $orderReport->getOrdersSummary($period);
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($summary) {
                http_response_code(200);
                echo json_encode(array(
                    "status" => "success",
                    "period" => $period,
                    "timestamp" => date('Y-m-d H:i:s'),
                    "summary" => $summary
                ));
            } else {
                http_response_code(404);
                echo json_encode(array(
                    "status" => "no_data",
                    "message" => "No summary data found for period: " . $period,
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

    public function fetchOrdersByDateRange() {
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
        
        $orderReport = new MediplanReportModel($db);
        
        $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
        $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

        try {
            $stmt = $orderReport->getOrdersByDateRange($start_date, $end_date);
            $date_data = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                array_push($date_data, $row);
            }
            
            http_response_code(200);
            echo json_encode(array(
                "status" => "success",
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

    public function searchOrders() {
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
        
        $orderReport = new MediplanReportModel($db);
        
        $search_term = isset($_GET['q']) ? $_GET['q'] : '';
        $period = isset($_GET['period']) ? $_GET['period'] : null;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;

        if (empty($search_term)) {
            http_response_code(400);
            echo json_encode(array(
                "status" => "error",
                "message" => "Search term (q) is required",
                "timestamp" => date('Y-m-d H:i:s')
            ));
            return;
        }

        try {
            $stmt = $orderReport->searchOrders($search_term, $period, $limit);
            $results = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                array_push($results, $row);
            }
            
            http_response_code(200);
            echo json_encode(array(
                "status" => "success",
                "search_term" => $search_term,
                "period_filter" => $period ?? "all",
                "total_results" => count($results),
                "limit" => $limit,
                "timestamp" => date('Y-m-d H:i:s'),
                "data" => $results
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