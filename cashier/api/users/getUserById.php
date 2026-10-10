<?php
    /**
     * api/users/getUserById.php
     *
     * Retrieves user details by ID.
     *
     * @package MedisoftV2\Api\Users
     */

    session_start();
    header('Content-Type: application/json');

    require_once __DIR__ . '/../../config/db.php';

    // Validate request
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid or missing user ID.'
        ]);
        exit;
    }

    $id = (int) $_GET['id'];

    try {
        $stmt = $pdo->prepare("SELECT id, fullname AS name, post AS role, username FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            echo json_encode([
                'status' => 'error',
                'message' => 'User not found.'
            ]);
            exit;
        }

        echo json_encode([
            'status' => 'success',
            'data' => $user
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message'=> 'Database error: ' . $e->getMessage()
        ]);
        exit;
    }