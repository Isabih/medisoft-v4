<?php
/**
 * care/api/lib/bootstrap.php — what every care/ API endpoint starts with (7 Oct 2026).
 *   require_once __DIR__ . '/lib/bootstrap.php';
 * gives: the login guard (api_auth_guard.php), $dbh (link.php), the clinical rules (hz_clinical.php),
 * the host conventions (host.php), the column readers (read.php) and the JSON envelope (respond.php).
 * Order matters: the guard first (it answers 401 before anything else), the DB second.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../../api_auth_guard.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../link.php';        // $dbh (PDO)
require_once __DIR__ . '/../hz_clinical.php';
require_once __DIR__ . '/host.php';
require_once __DIR__ . '/read.php';
require_once __DIR__ . '/respond.php';
