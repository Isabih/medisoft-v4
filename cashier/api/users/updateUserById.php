<?php

	/**
	 * api/users/updateUserById.php
	 *
	 * Updates user name by ID.
	 *
	 * @package MedisoftV2\Api\Users
	 */

	session_start();
	header('Content-Type: application/json');

	require_once __DIR__ . '/../../config/db.php';

	$input = json_decode(file_get_contents('php://input'), true);

	if (!isset($input['id']) || !is_numeric($input['id']) || empty($input['name'])) {
	    echo json_encode([
	        'status' => 'error',
	        'message' => 'Invalid input. Please provide a valid ID and name.'
	    ]);
	    exit;
	}

	$id = (int) $input['id'];
	$name = trim($input['name']);

	try {
	    $stmt = $pdo->prepare("UPDATE users SET fullname = ? WHERE id = ?");
	    $stmt->execute([$name, $id]);

	    if ($stmt->rowCount() === 0) {
	        echo json_encode([
	            'status' => 'error',
	            'message' => 'No changes made or user not found.'
	        ]);
	        exit;
	    }

	    echo json_encode([
	        'status' => 'success',
	        'message' => 'User updated successfully.'
	    ]);
	} catch (PDOException $e) {
	    http_response_code(500);
	    echo json_encode([
	        'status' => 'error',
	        'message'=> 'Database error: ' . $e->getMessage()
	    ]);
	    exit;
	}
