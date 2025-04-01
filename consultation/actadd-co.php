<?php
session_start();
include('../link.php');

if (isset($_GET['product'])) {
    // Build API URL and query parameters
    $apiUrl = "http://localhost/medisoft/APIs/opd/exam/addExamService.php";
    
    $params = [
        "product" => $_GET['product'],
        "act"     => isset($_GET['act']) ? $_GET['act'] : '',
        "id"      => $_GET['id'],
        "insu"    => $_GET['insu'],
        "date"    => $_GET['date'],
        "service" => $_GET['service']
    ];
    
    $queryString = http_build_query($params);
    $fullUrl = $apiUrl . "?" . $queryString;
    
    // Call the API using cURL and pass the session cookie along
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $fullUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // Pass the current session cookie so the API receives the session data.
    curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
    $apiResponse = curl_exec($ch);
    
    if (curl_errno($ch)) {
        echo "<p>cURL error: " . curl_error($ch) . "</p>";
    }
    curl_close($ch);
    
    $result = json_decode($apiResponse, true);
    
    if ($result['status'] == "success") {
        // Based on the order type, include the proper view.
        if ($result['order_type'] == "consultation") {
            include('cons.php');
        } elseif ($result['order_type'] == "laboratoire") {
            include('lab-co1.php');
        }
        echo "<p>" . $result['message'] . "</p>";
    } else {
        // Display error message
        echo "<p style='color:red;'>" . $result['message'] . "</p>";
        // If duplicate error and type provided, include the respective view.
        if (isset($result['type'])) {
            if ($result['type'] == "consultation") {
                include('cons.php');
            } elseif ($result['type'] == "laboratoire") {
                include('lab-co1.php');
            }
        }
    }
}
?>
