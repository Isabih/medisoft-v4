<?php
require __DIR__ . '/../includes/bootstrap.php';

/**
 * Users - READ ONLY view of Medisoft's users table (2026-09-22).
 *
 *   GET api/users.php        active-looking Medisoft accounts with their module role
 *   GET api/users.php?id=ID  one account
 *
 * Creating, editing or deactivating accounts is done in Medisoft
 * (usercontrolx.php); the module has no user table of its own any more.
 */
safe_endpoint(function (): void {
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method !== 'GET') {
        json_error('User accounts are managed in Medisoft (Users application), not in the NCD module', 410, ['code' => 'medisoft_users']);
    }
    $sql = 'SELECT id, fullname AS full_name, username, post, education_level FROM users';
    $params = [];
    if ($id = query_param('id')) { $sql .= ' WHERE id = :id'; $params['id'] = (int) $id; }
    $sql .= ' ORDER BY fullname';
    $rows = run_select($sql, $params);
    foreach ($rows as &$r) {
        $r['role'] = ncd_role_for_post($r['post'] ?? null);
        $r['display_role'] = display_role_label($r['post'] ?? null, $r['education_level'] ?? null);
        $r['is_active'] = $r['role'] !== null ? 1 : 0;
    }
    unset($r);
    json_response(['ok' => true, 'data' => $id ? ($rows[0] ?? null) : $rows]);
}, 'users');
