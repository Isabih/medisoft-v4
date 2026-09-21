<?php
/** GET me.php: the logged-in user for the topbar chip, with the dispensing permission. */
require __DIR__ . '/_bootstrap.php';
$facility = '';
try { $r = $pdo->query('SELECT hc, hospital FROM address LIMIT 1')->fetch(); if ($r) $facility = trim($r['hc'] ?: $r['hospital'] ?: ''); } catch (Exception $e) {}
ok(['id' => $ME['id'], 'name' => $ME['name'], 'role' => $ME['role'], 'display_role' => ucfirst($ME['role']), 'can_dispense' => can_dispense(), 'facility_name' => $facility]);
