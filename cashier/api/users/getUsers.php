<?php
    /**
     * api/users/getUsersApi.php
     *
     * Retrieves all users from the database and returns a JSON array.
     *
     * @package MedisoftV2\Api\Users
     */

    session_start();
    header('Content-Type: application/json');

    // Include PDO connection
    require_once __DIR__ . '/../../config/db.php';

    try {
        // Prepare and execute query
        $stmt = $pdo->query("
            SELECT 
                id,
                fullname AS name,
                post      AS role,
                username,
                signature,
                levels    AS level
            FROM users
        ");
        $users = $stmt->fetchAll();

        echo json_encode([
            'status' => 'success',
            'data'   => $users
        ]);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message'=> 'Database error: ' . $e->getMessage()
        ]);
        exit;
    }
?>
