<?php
    /**
     * api/users/addUser.php
     *
     * Creates a new user record from JSON POST data and returns JSON status.
     *
     * @package MedisoftV2\Api\Users
     */

    session_start();
    header('Content-Type: application/json');

    // Include PDO connection
    require_once __DIR__ . '/../../config/db.php';

    try {
        // Only allow POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['status'=>'error','message'=>'Method Not Allowed']);
            exit;
        }

        // Decode JSON payload
        $input = json_decode(file_get_contents('php://input'), true);
        $fullname = trim($input['name']   ?? '');
        $post     = trim($input['post']   ?? '');
        $username = trim($input['username'] ?? '');
        $password = $input['password']     ?? '';
        $password2= $input['confirm']      ?? '';

        // Validate required fields
        if ($fullname === '' || $post === '' || $username === '' || $password === '' || $password2 === '') {
            http_response_code(400);
            echo json_encode(['status'=>'error','message'=>'All fields are required.']);
            exit;
        }
        if ($password !== $password2) {
            http_response_code(422);
            echo json_encode(['status'=>'error','message'=>'Passwords do not match.']);
            exit;
        }

        // Hash password (md5 for compatibility; consider password_hash in future)
        $hashed = md5($password);

        // Prepare insert (id is auto-increment)
        $stmt = $pdo->prepare("
            INSERT INTO users (fullname, post, username, password)
            VALUES (:fullname, :post, :username, :password)
        ");
        $stmt->execute([
            'fullname' => $fullname,
            'post'     => $post,
            'username' => $username,
            'password' => $hashed
        ]);

        echo json_encode([
            'status'=>'success',
            'message'=>'User created successfully.'
        ]);
        exit;
    }
    catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'status'=>'error',
            'message'=>'Database error: '.$e->getMessage()
        ]);
        exit;
    }
?>
