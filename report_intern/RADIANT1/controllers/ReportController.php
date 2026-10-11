<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

// include_once '../config/Database.php';
include_once '../models/Report.php';

class ReportController {
    public function fetchReport() {
        $database = new Database();
        $db = $database->connect();
        
      
        if($db === null) {
            http_response_code(500);
            echo json_encode(array(
                "message" => "Database connection failed. The remote server may be unreachable or experiencing issues. Please contact your system administrator.",
                "error_type" => "database_connection",
                "timestamp" => date('Y-m-d H:i:s')
            ));
            return;
        }
        
        $report = new Report($db);

        try {
            $stmt = $report->getRadiantData(null);
            $data_arr = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
               
                $total = $row['consultation'] + $row['laboratory'] + $row['drugs'];
                $row['total_100'] = $total;
                $row['net_radiant'] = $total - $row['ticket_moderateur'];
                
                array_push($data_arr, $row);
            }
            
            if(count($data_arr) > 0) {
                http_response_code(200);
                echo json_encode($data_arr);
            } else {
                http_response_code(404);
                echo json_encode(array(
                    "message" => "No data found.",
                ));
            }
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(array("message" => "Database error: " . $e->getMessage()));
        }
    }

    public function fetchRadiantReport() {
        $database = new Database();
        $db = $database->connect();
        
        // Check if database connection failed
        if($db === null) {
            http_response_code(500);
            echo json_encode(array(
                "message" => "Database connection failed. The remote server may be unreachable or experiencing issues. Please contact your system administrator.",
                "error_type" => "database_connection",
                "timestamp" => date('Y-m-d H:i:s')
            ));
            return;
        }
        
        $report = new Report($db);

        try {
            $stmt = $report->getRadiantData(null);
            $data_arr = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                
                $total = $row['consultation'] + $row['laboratory'] + $row['drugs'];
                $row['total_100'] = $total;
                $row['net_radiant'] = $total - $row['ticket_moderateur'];
                
                array_push($data_arr, $row);
            }
            
            if(count($data_arr) > 0) {
                http_response_code(200);
                echo json_encode($data_arr);
            } else {
                http_response_code(404);
                echo json_encode(array(
                    "message" => "No Radiant data found.",
                ));
            }
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(array("message" => "Database error: " . $e->getMessage()));
        }
    }
}