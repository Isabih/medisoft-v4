<?php
    /**
     * api/auth/logout.php
     *
     * Logs the user out by destroying their session.
     * Returns a JSON response indicating success.
     */
    session_start();

    header('Content-Type: application/json');

    // Unset all session variables
    $_SESSION = [];

    // Destroy the session
    session_destroy();

    // Respond with JSON
    echo json_encode([
        'status' => 'success',
        'message' => 'User logged out successfully.'
    ]);
    exit;
?>
