<?php
/** GET me.php: the logged-in user for the topbar chip. */
require __DIR__ . '/_bootstrap.php';

$facility = '';
try {
    $row = $pdo->query('SELECT hc, hospital, district FROM address LIMIT 1')->fetch();
    if ($row) {
        $facility = trim($row['hc'] ?: $row['hospital'] ?: '');
    }
} catch (Exception $e) {
    $facility = '';
}

ok([
    'id'            => $ME['id'],
    'name'          => $ME['name'],
    'role'          => $ME['role'],
    'display_role'  => ucfirst($ME['role']),
    'levels'        => $ME['levels'],
    'can_manage'    => $ME['levels'] === '3',
    'facility_name' => $facility,
]);
