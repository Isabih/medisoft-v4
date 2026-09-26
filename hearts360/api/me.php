<?php
/**
 * GET api/me.php - who is signed in. Always 200; nulls when signed out, so the
 * UI can learn the login state (every other endpoint answers 401 code:auth).
 *
 * Identity is Medisoft's PHP session, hydrated from the host users table by
 * current_user() (includes/auth.php). No module token exists any more.
 */
define('NCD_PUBLIC_ENDPOINT', true);
require_once __DIR__ . '/../includes/bootstrap.php';

safe_endpoint(function (): void {
    require_method(['GET']);
    $u = current_user();
    json_response(['ok' => true, 'data' => [
        'name'            => $u['full_name'] ?? null,
        'post'            => $u['post'] ?? null,
        'user_id'         => $u['id'] ?? null,
        'username'        => $u['username'] ?? null,
        'education_level' => $u['education_level'] ?? null,
        'role'            => $u['role'] ?? null,
        'display_role'    => $u['display_role'] ?? null,
        'source'          => $u ? 'medisoft' : null,
    ]]);
}, 'me');
