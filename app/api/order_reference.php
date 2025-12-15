<?php
require_once __DIR__ . '/../models/Orders.php';
require_once __DIR__ . '/../models/Diagnostic.php';
require_once __DIR__ . '/../models/Diagnostic.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json");

class OrdersAPI
{
    private $diagModel;
    private $ordersModel;

    public function __construct()
    {
        $this->ordersModel = new Orders();
        $this->diagModel = new Diagnostic();
    }

    public function handleRequest()
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $input = json_decode(file_get_contents("php://input"), true);
        $ref = json_decode(file_get_contents("php://input"), true);

        switch ($method) {
            case 'POST':
                $this->handlePost($input);
                break;
            case 'PUT':
                $this->updateRef($ref);
                // You can implement PUT logic if needed
                break;
            case 'DELETE':
                // You can implement DELETE logic if needed
                break;
            case 'GET':
                $this->getOrders();
                break;
            default:
                http_response_code(405);
                echo json_encode(["message" => "Method not allowed"]);
                break;
        }
    }

    private function handlePost($input)
    {
        if (!$input) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid JSON input"]);
            return;
        }

        // First insert the order
        $orderData = [
            "client_id" => $input['client_id'] ?? null,
            "diag_id" => $input['diag_id'] ?? null,
            "diag_id_sec" => $input['diag_id_sec'] ?? null,
            "date" => $input['date'] ?? date('Y-m-d'),
            "ref" => $input['ref'] ?? null,
            "user" => $input['user'] ?? null,
            "online" => $input['online'] ?? date('F-Y'),
            "rhie_status" => $input['rhie_status'] ?? 'finished',
        ];

        // $orderResult = $this->ordersModel->insertOrder($orderData);
        if($orderData['ref']!==null){
            require_once __DIR__ . '/../../link.php';
            $clientId = $orderData['client_id'];
            $vdate = $orderData['date'];
            $reff = $orderData['ref'];
            
                $retval_last = mysqli_query($link, "SELECT * FROM patients WHERE patient_id=$clientId");
                if (!$retval_last) { die('Could not get data: 78' . mysqli_error($link)); }
                while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
                    $cname = $rowlast['beneficiary'];
                    $date_of_birth = $rowlast['age'];
                    $gend = $rowlast['sex'];
                    if($gend==1){ $gender = 'Male'; }else{ $gender = 'Female'; }                    
                    $tel = $rowlast['tel'];
                    $dist = $rowlast['district'];
                    $sect = $rowlast['sector'];
                    $cellu = $rowlast['cellule'];
                    $villa = $rowlast['village'];
                    $nida = $rowlast['nida'];
                    $country = 'Rwanda';
                    $registration_location = '69579a67-e862-4700-ac31-84d47f0751e3';

                     $retval_dist = mysqli_query($link, "SELECT district FROM districts_client WHERE district_id=$dist");
                        if (!$retval_dist) { die('Could not get data: 89' . mysqli_error($link)); }
                        while ($rowdist = mysqli_fetch_array($retval_dist, MYSQLI_ASSOC)) {
                            $district = $rowdist['district'];
                        }

                     $retval_sect = mysqli_query($link, "SELECT sector FROM sectors_client WHERE sector_id=$sect");
                        if (!$retval_sect) { die('Could not get data: 95' . mysqli_error($link)); }
                        while ($rowsect = mysqli_fetch_array($retval_sect, MYSQLI_ASSOC)) {
                            $sector = $rowsect['sector'];
                        }

                     $retval_cell = mysqli_query($link, "SELECT cell FROM cells_client WHERE cell_id=$cellu");
                        if (!$retval_cell) { die('Could not get data: 78' . mysqli_error($link)); }
                        while ($rowcell = mysqli_fetch_array($retval_cell, MYSQLI_ASSOC)) {
                            $cell = $rowcell['cell'];
                        }

                     $retval_vill = mysqli_query($link, "SELECT village FROM villages WHERE village_id=$villa");
                        if (!$retval_vill) { die('Could not get data: 78' . mysqli_error($link)); }
                        while ($rowvill = mysqli_fetch_array($retval_vill, MYSQLI_ASSOC)) {
                            $village = $rowvill['village'];
                        }

                }
                $fullName = $cname;
                $nameParts = explode(" ", $fullName);

                $first_name = '';
                $middle_name = '';
                $last_name = '';

                switch (count($nameParts)) {
                    case 2:
                        [$first_name, $last_name] = $nameParts;
                        break;
                    case 3:
                        [$first_name, $middle_name, $last_name] = $nameParts;
                        break;
                    default:
                    
                        $first_name = $nameParts[0];
                        $last_name = array_pop($nameParts);
                        $middle_name = implode(" ", array_slice($nameParts, 1));
                        break;
                }

<<<<<<< HEAD
                // require_once __DIR__ . '/OpenMRS/process_registration.php';

            // echo json_encode(["message" => "Ref is there", "ref" => $orderData['ref'], "fname" => $first_name, "mname" => $middle_name, "lname" => $last_name, "date_of_birth" => $date_of_birth, "gender" => $gender, "district" => $district, "sector" => $sector, "cell" => $cell, "village" => $village]);
        }
        $diagResult = $this->diagModel->insertdiagnostic($orderData);
        // $diagResult = 0;
=======
                require_once __DIR__ . '/OpenMRS/process_registration.php';

            // echo json_encode(["message" => "Ref is there", "ref" => $orderData['ref'], "fname" => $first_name, "mname" => $middle_name, "lname" => $last_name, "date_of_birth" => $date_of_birth, "gender" => $gender, "district" => $district, "sector" => $sector, "cell" => $cell, "village" => $village]);
        }
        // $diagResult = $this->diagModel->insertdiagnostic($orderData);
        $diagResult = 0;
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

        if ($diagResult['status'] === 'success') {
            http_response_code(201);
            echo json_encode(["message" => "Order created", "diag_client_id" => $diagResult['diag_client_id']]);
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Error inserting order", "error" => $diagResult['message']]);
        }
    }

    private function getOrders()
    {
        // Check if the client_id is set in the GET request
        if (!isset($_GET['client_id'])) {
            http_response_code(400);
            echo json_encode(["message" => "Client ID required"]);
            return;
        }

        // Sanitize and validate the client_id (ensure it's numeric)
        $client_id = filter_var($_GET['client_id'], FILTER_SANITIZE_NUMBER_INT);
        if (!is_numeric($client_id) || $client_id <= 0) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid client ID"]);
            return;
        }

        // Sanitize the date and service parameters (if present)
        $date = isset($_GET['date']) ? $_GET['date'] : null;
        $service = isset($_GET['service']) ? $_GET['service'] : null;

        // Validate the date format (YYYY-MM-DD)
        if ($date && !preg_match("/^\d{4}-\d{2}-\d{2}$/", $date)) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid date format. Use YYYY-MM-DD."]);
            return;
        }

        // Sanitize service parameter if present (ensure it's numeric)
        if ($service && !is_numeric($service)) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid service ID"]);
            return;
        }

        // Get orders from the model (this assumes you have a method `getHospitalOrders`)
        $orders = $this->diagModel->getReferOrders($client_id, $date, $service);

        // Check if the orders were successfully fetched
        if ($orders === false) {
            http_response_code(500);
            echo json_encode(["message" => "Error fetching orders"]);
            return;
        }

        // Return the orders as JSON
        echo json_encode($orders);
    }
    private function updateRef($ref)
    {
        if (!$ref) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid JSON input"]);
            return;
        }

        $refData = [
            "client_id" => $ref['client_id'] ?? null,
            "id" => $ref['id'] ?? null,
            "date" => $ref['date'] ?? date('Y-m-d'),
        ];


        // Call model method to update
        $result = $this->diagModel->updateRef($refData);

        // Send appropriate response
        if ($result['status'] === 'success') {
            http_response_code(200);
            echo json_encode($result);
        } else {
            http_response_code(500);
            echo json_encode($result);
        }
    }
    
}

$api = new OrdersAPI();
$api->handleRequest();