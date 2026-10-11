<?php
require __DIR__ . '/../includes/bootstrap.php';

/** v2: facilities.name (+ geography via admin_units). Shapes preserved via aliases. */
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    safe_endpoint(function (): void {
        $rows = run_select('SELECT f.*, f.name AS facility_name, sec.name AS sector, dist.name AS district
            FROM ncd_facilities f
            LEFT JOIN ncd_admin_units sec ON sec.id = f.admin_unit_id
            LEFT JOIN ncd_admin_units dist ON dist.id = sec.parent_id
            WHERE f.is_active = 1 ORDER BY f.name');
        json_response(['ok' => true, 'data' => $rows]);
    }, 'facilities');
}

protected_endpoint(function () use ($method): void {
    if ($method === 'POST') {
        $body = request_json();
        require_payload_fields($body, ['facility_name']);
        $id = run_insert('INSERT INTO ncd_facilities (facility_code, name, facility_type, is_active, created_at, updated_at)
            VALUES (:code, :name, :type, 1, NOW(), NOW())', [
            'code' => $body['facility_code'] ?? null, 'name' => $body['facility_name'],
            'type' => $body['facility_type'] ?? 'health_center',
        ]);
        audit('create_facility', 'facility', $id);
        json_response(['ok' => true, 'id' => $id], 201);
    }

    if ($method === 'PATCH') {
        $body = request_json();
        require_payload_fields($body, ['id']);
        $map = ['facility_code' => 'facility_code', 'facility_name' => 'name', 'facility_type' => 'facility_type'];
        $fields = []; $params = ['id' => $body['id']];
        foreach ($map as $in => $col) {
            if (array_key_exists($in, $body)) { $fields[] = "$col = :$col"; $params[$col] = $body[$in]; }
        }
        if (!$fields) { json_error('No updatable fields supplied', 422); }
        db()->prepare('UPDATE ncd_facilities SET ' . implode(', ', $fields) . ', updated_at=NOW() WHERE id=:id')->execute($params);
        audit('update_facility', 'facility', (int) $body['id']);
        json_response(['ok' => true]);
    }

    if ($method === 'DELETE') {
        $id = require_query_param('id');
        db()->prepare('UPDATE ncd_facilities SET is_active=0, updated_at=NOW() WHERE id=:id')->execute(['id' => $id]);
        audit('deactivate_facility', 'facility', (int) $id);
        json_response(['ok' => true]);
    }

    require_method(['GET', 'POST', 'PATCH', 'DELETE']);
}, 'facilities', ['admin']);
