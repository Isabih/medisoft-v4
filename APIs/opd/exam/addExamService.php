<?php
    /**
     * addExamService.php
     * 
     * API endpoint to add exam service for a client.
     * Expected POST parameters:
     *   - client_id (int)
     *   - product (string) : The exam product
     *   - insu (string) : Insurance type
     *   - date (string) : Date of exam (YYYY-MM-DD)
     *   - service (int) : Service ID
     *   - period (string) : Period of the exam (F-Y)
     *   - category (string) : Category of the exam
     * 
     * Response:
     *   JSON with success or error message.
     */

    header('Content-Type: application/json');
    ini_set('display_errors', 1); // Enable displaying of errors
    ini_set('display_startup_errors', 1); // Display startup errors
    error_reporting(E_ALL); // Report all errors

    include('../../../link.php'); // Adjust the link to your database connection

    // Start the session
    session_start();

    // Check if the user is authenticated
    if (!isset($_SESSION['valid_user'])) {
        echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
        exit;
    }

    // Retrieve POST parameters
    $client_id = isset($_POST['client_id']) ? intval($_POST['client_id']) : null;
    $product = isset($_POST['product']) ? $_POST['product'] : null;
    $insu = isset($_POST['insu']) ? $_POST['insu'] : null;
    $date = isset($_POST['date']) ? $_POST['date'] : null;
    $service = isset($_POST['service']) ? intval($_POST['service']) : null;
    $period = isset($_POST['period']) ? $_POST['period'] : null;
    $categorie = isset($_POST['categorie']) ? $_POST['categorie'] : null;

    if (!$client_id || !$product || !$insu || !$date || !$service || !$period || !$categorie) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
        exit;
    }

    // Format date to match the database format
    $date_formatted = date('Ymd', strtotime($date));

    // Get user ID from session
    $user_id = $_SESSION['user_id']; 

    // Check if the exam is already added for this client on the specified date
    $checkExistingQuery = "SELECT * FROM orders WHERE item = '$product' AND client_id = $client_id AND date = '$date_formatted'";
    $checkExistingResult = mysqli_query($link, $checkExistingQuery);
    if (!$checkExistingResult) {
        echo json_encode(['status' => 'error', 'message' => 'Error checking for existing service: ' . mysqli_error($link)]);
        exit;
    }

    if (mysqli_num_rows($checkExistingResult) > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Item already added!']);
        exit;
    }

    // Get the exam price based on insurance
    $priceQuery = "SELECT * FROM acts WHERE act = '$product' LIMIT 1";
    $priceResult = mysqli_query($link, $priceQuery);
    if (!$priceResult) {
        echo json_encode(['status' => 'error', 'message' => 'Error retrieving exam data: ' . mysqli_error($link)]);
        exit;
    }

    $exam = mysqli_fetch_array($priceResult, MYSQLI_ASSOC);
    $tarif = 0;

    switch ($insu) {
        case 'MUSA':
            $tarif = $exam['ta'];
            break;
        case 'MEDIPLAN':
            $tarif = $exam['tb'];
            break;
        case 'SANLAM':
            $tarif = $exam['tc'];
            break;
        case 'RADIANT':
            $tarif = $exam['td'];
            break;
        case 'RSSB':
            $tarif = $exam['te'];
            break;
        case 'MMI':
            $tarif = $exam['tb'];
            break;
        case 'UR':
            $tarif = $exam['tb'];
            break;
        case 'PRIVE':
            $tarif = $exam['td'];
            break;
        case 'PRISONER':
            $tarif = $exam['td'];
            break;
        default:
            $tarif = $exam['ta'];
            break;
    }

    // Insert the exam service into the orders table
    $insertQuery = "INSERT INTO orders (client_id, item, quantity, unityp, period, date, service, insured, status, type, user)
                    VALUES ($client_id, '$product', 1, $tarif, '$period', '$date_formatted', $service, 1, 'finished', 'laboratoire', $user_id)";

    $insertResult = mysqli_query($link, $insertQuery);
    if (!$insertResult) {
        echo json_encode(['status' => 'error', 'message' => 'Error inserting exam service: ' . mysqli_error($link)]);
        exit;
    }

    // Return success message
    echo json_encode(['status' => 'success', 'message' => 'Exam service added successfully']);
?>
