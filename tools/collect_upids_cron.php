#!/usr/bin/env php
<?php
/**
 * UPID auto-collector for cron (CLI).
 *
 * Example crontab (every 5 minutes):
 *   0,5,10,15,20,25,30,35,40,45,50,55 * * * * /path/to/php /path/to/tools/collect_upids_cron.php >> /path/to/tools/logs/collect_upids_cron.log 2>&1
 *
 * Optional web cron (URL with secret key):
 *   https://yoursite/medisoft/tools/collect_upids_cron.php?key=YOUR_SECRET
 * Set COLLECT_UPID_CRON_KEY in tools/collect_upids_cron.env.php (copy from .example).
 */

declare(strict_types=1);

$isCli = php_sapi_name() === 'cli';

if (!$isCli) {
  $envFile = __DIR__ . '/collect_upids_cron.env.php';
  $cronKey = '';
  if (is_readable($envFile)) {
    $cfg = require $envFile;
    $cronKey = (string) ($cfg['key'] ?? '');
  }
  $provided = (string) ($_GET['key'] ?? $_SERVER['HTTP_X_CRON_KEY'] ?? '');
  if ($cronKey === '' || !hash_equals($cronKey, $provided)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Forbidden\n";
    exit(1);
  }
  header('Content-Type: text/plain; charset=utf-8');
}

define('APP_ROOT', realpath(__DIR__ . '/..'));

require_once APP_ROOT . '/link2.php';
require_once APP_ROOT . '/config/hie.php';
require_once __DIR__ . '/CollectUpidService.php';

$logDir = __DIR__ . '/logs';
if (!is_dir($logDir)) {
  @mkdir($logDir, 0755, true);
}

$lockFile = $logDir . '/collect_upids_cron.lock';
$lockFp = fopen($lockFile, 'c');
if ($lockFp === false) {
  cronOut('ERROR: Cannot open lock file.');
  exit(1);
}

if (!flock($lockFp, LOCK_EX | LOCK_NB)) {
  cronOut('SKIP: Previous run still in progress.');
  exit(0);
}

$limit = 25;
if ($isCli && isset($argv[1]) && is_numeric($argv[1])) {
  $limit = max(1, min(100, (int) $argv[1]));
}

try {
  $database = new Database();
  $pdo = $database->connect();
  if (!$pdo) {
    throw new RuntimeException('Database connection failed.');
  }

  $service = new CollectUpidService($pdo, [
    'url' => $GLOBALS['hie_url'] ?? '',
    'username' => $GLOBALS['hie_username'] ?? '',
    'password' => $GLOBALS['hie_password'] ?? '',
  ]);

  $pendingBefore = $service->countInvalidUpids();
  cronOut('START pending=' . $pendingBefore . ' limit=' . $limit);

  if ($pendingBefore === 0) {
    cronOut('IDLE: Nothing to collect.');
    exit(0);
  }

  $result = $service->collectPending($limit);

  cronOut(sprintf(
    'DONE updated=%d failed=%d processed=%d remaining=%d',
    (int) ($result['updated'] ?? 0),
    (int) ($result['failed'] ?? 0),
    (int) ($result['processed'] ?? 0),
    (int) ($result['remaining'] ?? 0)
  ));

  foreach ($result['results'] ?? [] as $row) {
    $label = $row['patient_label'] ?? ('upid_id ' . ($row['upid_id'] ?? '?'));
    if (!empty($row['success'])) {
      cronOut(sprintf(
        '  OK %s: %s -> %s',
        $label,
        $row['before']['upid'] ?? '?',
        $row['after']['upid'] ?? '?'
      ));
    } else {
      cronOut('  FAIL ' . $label . ': ' . ($row['message'] ?? 'unknown error'));
    }
  }

  exit(0);
} catch (Throwable $e) {
  cronOut('ERROR: ' . $e->getMessage());
  exit(1);
} finally {
  flock($lockFp, LOCK_UN);
  fclose($lockFp);
}

function cronOut(string $message): void
{
  $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
  echo $line . PHP_EOL;
}
