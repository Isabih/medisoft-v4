<?php
    /**
     * api/auth/login.php
     *
     * A lightweight login API endpoint using PDO.
     * Receives POST requests with 'username' and 'password',
     * validates credentials, initializes the session, and returns a JSON response.
     *
     * @package MedisoftV2\Api\Auth
     */

    session_start();
    header('Content-Type: application/json');

    // Enable error reporting for development. Remove or disable in production.
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    // DEBUG_MODE flag – set to false in production.
    define('DEBUG_MODE', true);

    // Include the database configuration.
    require_once __DIR__ . '/../../config/db.php';

    /**
     * Sends a JSON response and terminates the script.
     *
     * @param string $status  The response status ('success' or 'error').
     * @param mixed  $payload The response message or data.
     */
    function sendResponse(string $status, $payload): void {
        echo json_encode(['status' => $status, 'data' => $payload]);
        exit;
    }

    // Allow only POST requests.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendResponse('error', 'Invalid request method. Only POST requests are allowed.');
    }

    try {
        // Retrieve and sanitize input.
        if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
            $input = json_decode(file_get_contents('php://input'), true);
            $username = isset($input['username']) ? trim($input['username']) : '';
            $password = isset($input['password']) ? trim($input['password']) : '';
        } else {
            $username = isset($_POST['username']) ? trim($_POST['username']) : '';
            $password = isset($_POST['password']) ? trim($_POST['password']) : '';
        }

        if (empty($username) || empty($password)) {
            sendResponse('error', 'Both username and password are required.');
        }

        // Hash the password using MD5.
        // Note: For production, consider using password_hash()/password_verify() for enhanced security.
        $hashedPassword = md5($password);

        // Prepare and execute the query to fetch the user.
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username AND password = :password LIMIT 1");
        $stmt->execute(['username' => $username, 'password' => $hashedPassword]);
        $user = $stmt->fetch();

        if (!$user) {
            sendResponse('error', 'Invalid username or password.');
        }
        if (isset($user['is_active']) && (int) $user['is_active'] === 0) {   // 19 Nov 2026
            sendResponse('error', 'This account has been deactivated.');
        }

        // Retrieve additional configuration (e.g., from the "address" table).
        $stmt2 = $pdo->query("SELECT percentage FROM address LIMIT 1");
        $addressResult = $stmt2->fetch();
        $percentage = $addressResult ? $addressResult['percentage'] : null;

        // Initialize session variables.
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['valid_user'] = $user['username'];
        $_SESSION['name']       = $user['fullname'];
        $_SESSION['post']       = $user['post'];
        $_SESSION['levels']     = $user['levels'];
        $_SESSION['percentage'] = $percentage;

        // Optionally set additional session flags based on the user's role.
        // (For brevity, not all role handling is repeated here.)
        if (strtolower($user['post']) === 'admin') {
            $_SESSION['adm'] = 'admin';
        }

        // Return a successful JSON response.
        sendResponse('success', [
            'message' => 'Login successful.',
            'user'    => [
                'id'         => $user['id'],
                'fullname'   => $user['fullname'],
                'username'   => $user['username'],
                'post'       => $user['post'],
                'levels'     => $user['levels'],
                'percentage' => $percentage,
            ],
        ]);

    } catch (PDOException $pdoEx) {
        $errorDetails = 'Database error: ' . $pdoEx->getMessage();
        if (DEBUG_MODE) {
            $errorDetails .= ' in ' . $pdoEx->getFile() . ' on line ' . $pdoEx->getLine();
        }
        sendResponse('error', $errorDetails);
    } catch (Exception $ex) {
        $errorDetails = 'Error: ' . $ex->getMessage();
        if (DEBUG_MODE) {
            $errorDetails .= ' in ' . $ex->getFile() . ' on line ' . $ex->getLine();
        }
        sendResponse('error', $errorDetails);
    }
?>
