<?php
/**
 * Shared API authentication guard for the ANC and maternity (labour-guide) endpoints.
 *
 * Require this file as the FIRST statement of any endpoint that reads, writes or
 * deletes patient data, before any other output or database access:
 *
 *     require __DIR__ . '/../api_auth_guard.php';      // labour-guide/*
 *     require __DIR__ . '/../../api_auth_guard.php';   // anc/api/*  and  anc/sections/*
 *
 * The host login (authentificating.php) sets $_SESSION['valid_user'] (the username)
 * and $_SESSION['user_id'] for every logged-in user; logout.php clears them. We gate
 * on valid_user -- the same key logout.php and the pcmi API already use. The guard
 * starts the session itself (only if one is not already active, so it is safe to
 * include from a page that has already called session_start()), and answers 401 JSON
 * and stops when there is no logged-in session.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'code' => 'auth', 'message' => 'Not logged in']);
    exit;
}
