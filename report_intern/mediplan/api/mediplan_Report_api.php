<?php
//
require_once '../controllers/MediplanReportController.php';

$controller = new MediplanReportController();

// Handle different request types
$request_method = $_SERVER['REQUEST_METHOD'] ?? 'GET'; // Default to GET for CLI testing

if ($request_method === 'GET') {
    if (isset($_GET['action'])) {
        switch ($_GET['action']) {
            case 'type':
                $controller->fetchOrdersByType();
                break;
            case 'summary':
                $controller->fetchOrdersSummary();
                break;
            case 'date_range':
                $controller->fetchOrdersByDateRange();
                break;
            case 'search':
                $controller->searchOrders();
                break;
            case 'period':
            default:
                $controller->fetchOrdersByPeriod();
                break;
        }
    } else {
        // Default to orders by period
        $controller->fetchOrdersByPeriod();
    }
} else {
    http_response_code(405);
    echo json_encode(array(
        "status" => "error",
        "message" => "Method not allowed. Use GET request.",
        "allowed_methods" => ["GET"],
        "available_endpoints" => [
            "/orders_report.php" => "Orders by period (default)",
            "/orders_report.php?action=type" => "Orders grouped by type",
            "/orders_report.php?action=summary" => "Orders summary statistics",
            "/orders_report.php?action=date_range" => "Orders by date range",
            "/orders_report.php?action=search&q=search_term" => "Search orders",
            "parameters" => [
                "period" => "Specify period (e.g., January-2026)",
                "limit" => "Limit number of results (default: 100)",
                "type" => "Filter by order type",
                "start_date" => "Start date for date range (YYYY-MM-DD)",
                "end_date" => "End date for date range (YYYY-MM-DD)",
                "q" => "Search term for search functionality"
            ]
        ]
    ));
}
?>