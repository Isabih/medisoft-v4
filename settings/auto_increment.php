<?php
/**
 * settings/auto_increment.php — Find base tables with no PRIMARY KEY and
 * (optionally) add AUTO_INCREMENT + PRIMARY KEY on the first integer column.
 *
 * Uses link2.php DB credentials. Preview on load; one-click Apply runs ALTERs.
 * Skips tables that already have a PK or an AUTO_INCREMENT column, and tables
 * whose first column is not an integer (listed under Skipped).
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
require_once __DIR__ . '/../link2.php';

if (empty($_SESSION['hz_settings_csrf'])) {
    $_SESSION['hz_settings_csrf'] = bin2hex(random_bytes(16));
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
/** @var mysqli $link */
$conn = $link;
if (!($conn instanceof mysqli) || $conn->connect_errno) {
    http_response_code(500);
    echo 'Database connection unavailable.';
    exit;
}
$conn->set_charset('utf8mb4');
$dbName = defined('DB_NAME') ? (string) DB_NAME : (string) $conn->query('SELECT DATABASE()')->fetch_row()[0];

/**
 * @return array{statements: array<string,string>, skipped: list<array{0:string,1:string,2:string,3:string}>}
 */
function hz_ai_scan(mysqli $conn): array
{
    $statements = [];
    $skipped = [];
    $tables = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
    while ($row = $tables->fetch_row()) {
        $table = (string) $row[0];
        $t = '`' . str_replace('`', '``', $table) . '`';

        if ($conn->query("SHOW KEYS FROM $t WHERE Key_name = 'PRIMARY'")->num_rows > 0) {
            continue;
        }

        $columns = $conn->query("SHOW COLUMNS FROM $t")->fetch_all(MYSQLI_ASSOC);
        if (!$columns) {
            $skipped[] = [$table, '—', '—', 'no columns'];
            continue;
        }

        foreach ($columns as $col) {
            if (stripos((string) $col['Extra'], 'auto_increment') !== false) {
                $skipped[] = [$table, (string) $col['Field'], (string) $col['Type'], 'already has auto_increment column'];
                continue 2;
            }
        }

        $first = $columns[0];
        if (!preg_match('/^(tinyint|smallint|mediumint|int|bigint)\b/i', (string) $first['Type'])) {
            $skipped[] = [$table, (string) $first['Field'], (string) $first['Type'], 'first column is not an integer'];
            continue;
        }

        $c = '`' . str_replace('`', '``', (string) $first['Field']) . '`';
        $statements[$table] = "ALTER TABLE $t CHANGE $c $c {$first['Type']} NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY ($c);";
    }

    return ['statements' => $statements, 'skipped' => $skipped];
}

$runResult = null;
$flash = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'apply') {
    $token = (string) ($_POST['csrf'] ?? '');
    $okToken = is_string($_SESSION['hz_settings_csrf'] ?? null)
        && hash_equals($_SESSION['hz_settings_csrf'], $token);
    if (!$okToken) {
        $flash = ['kind' => 'danger', 'text' => 'Invalid security token. Refresh and try again.'];
    } elseif (empty($_POST['confirm'])) {
        $flash = ['kind' => 'warning', 'text' => 'Tick the confirmation box before applying.'];
    } else {
        $scan = hz_ai_scan($conn);
        $ok = 0;
        $failed = [];
        $log = [];
        try {
            $conn->query("SET SESSION sql_mode = CONCAT(@@sql_mode, ',NO_AUTO_VALUE_ON_ZERO')");
            $conn->query('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($scan['statements'] as $table => $sql) {
                try {
                    $conn->query($sql);
                    $ok++;
                    $log[] = ['ok' => true, 'table' => $table, 'msg' => 'OK'];
                } catch (mysqli_sql_exception $e) {
                    $failed[] = $table;
                    $log[] = ['ok' => false, 'table' => $table, 'msg' => $e->getMessage()];
                }
            }
            $conn->query('SET FOREIGN_KEY_CHECKS = 1');
        } catch (Throwable $e) {
            $flash = ['kind' => 'danger', 'text' => 'Apply stopped: ' . $e->getMessage()];
        }
        $runResult = ['ok' => $ok, 'failed' => $failed, 'log' => $log];
        if ($flash === null) {
            $flash = [
                'kind' => count($failed) ? 'warning' : 'success',
                'text' => "Done: $ok succeeded, " . count($failed) . ' failed.',
            ];
        }
        // Refresh CSRF after destructive action
        $_SESSION['hz_settings_csrf'] = bin2hex(random_bytes(16));
    }
}

$scan = hz_ai_scan($conn);
$statements = $scan['statements'];
$skipped = $scan['skipped'];
$needCount = count($statements);

$hz_settings_page = 'auto-increment';
$hz_settings_crumb = 'Auto Increment / Primary Keys';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>Auto Increment &middot; Settings &middot; Medisoft</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/css/settings.css') ?: '1' ?>">
  <link rel="stylesheet" href="settings/css/deployments.css?v=<?= @filemtime(__DIR__ . '/css/deployments.css') ?: '1' ?>">
</head>
<body class="hz-body hz-set-page">
  <div class="hz-app">
    <?php include __DIR__ . '/layout/sidebar.php'; ?>
    <div class="hz-main">
      <?php include __DIR__ . '/layout/topbar.php'; ?>
      <main class="hz-content">
        <div class="hz-rp-head">
          <div class="hz-set-head-text">
            <h1 class="hz-rp-h1">Auto Increment / Primary Keys</h1>
            <p class="hz-set-sub">Find tables in <strong><?= htmlspecialchars($dbName) ?></strong> with no primary key, and optionally restore <code>AUTO_INCREMENT</code> + <code>PRIMARY KEY</code> on the first integer column — same check that fixed reception / patient list stalls.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
            <a class="hz-btn hz-btn-sm" href="settings/auto_increment.php"><i class="fas fa-sync-alt"></i> Refresh preview</a>
          </div>
        </div>

        <div class="hz-dep">
          <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['kind']) ?>"><?= htmlspecialchars($flash['text']) ?></div>
          <?php endif; ?>

          <div class="card shadow mb-3">
            <div class="card-body">
              <div class="row">
                <div class="col-6 col-md-3 mb-2">
                  <div class="tile <?= $needCount ? 'mid' : 'ok' ?>">
                    <div class="lbl"><i class="fas fa-key"></i> Need PK / AI</div>
                    <div class="val"><?= (int) $needCount ?></div>
                    <div class="sub">tables to alter</div>
                  </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                  <div class="tile <?= $skipped ? 'wait' : 'ok' ?>">
                    <div class="lbl"><i class="fas fa-ban"></i> Skipped</div>
                    <div class="val"><?= count($skipped) ?></div>
                    <div class="sub">need manual review</div>
                  </div>
                </div>
                <div class="col-12 col-md-6 mb-2 d-flex align-items-center">
                  <?php if ($needCount === 0): ?>
                    <p class="text-success mb-0"><i class="fas fa-check-circle"></i> Every scanned base table already has a primary key (or was skipped). Nothing to apply.</p>
                  <?php else: ?>
                    <form method="post" class="w-100" onsubmit="return window.confirm('Apply AUTO_INCREMENT + PRIMARY KEY to <?= (int) $needCount ?> table(s) in <?= htmlspecialchars($dbName, ENT_QUOTES) ?>?\\n\\nTake a backup first. Duplicate ids in the first column will fail that table.');">
                      <input type="hidden" name="action" value="apply">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['hz_settings_csrf']) ?>">
                      <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="confirm" value="1" id="aiConfirm" required>
                        <label class="form-check-label" for="aiConfirm">I have a backup and want to alter these <?= (int) $needCount ?> table(s).</label>
                      </div>
                      <button type="submit" class="btn btn-primary"><i class="fas fa-bolt"></i> Apply all with one click</button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>

          <?php if ($runResult): ?>
          <div class="card shadow mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-terminal"></i> Apply log</h5></div>
            <div class="card-body p-0">
              <pre class="bg-light border-0 m-0 p-3" style="max-height:280px;overflow:auto"><?php
                foreach ($runResult['log'] as $line) {
                    echo htmlspecialchars(($line['ok'] ? 'OK      ' : 'FAILED  ') . $line['table'] . '  ' . $line['msg']) . "\n";
                }
              ?></pre>
            </div>
          </div>
          <?php endif; ?>

          <div class="card shadow mb-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
              <h5 class="mb-0"><i class="fas fa-list"></i> Preview — tables that would be altered</h5>
              <span class="text-muted small"><?= (int) $needCount ?> statement(s)</span>
            </div>
            <div class="card-body p-0">
              <?php if (!$needCount): ?>
                <p class="text-muted p-3 mb-0">None.</p>
              <?php else: ?>
                <div class="table-responsive">
                  <table class="table table-sm checks mb-0">
                    <thead><tr><th>Table</th><th>SQL</th></tr></thead>
                    <tbody>
                      <?php foreach ($statements as $table => $sql): ?>
                        <tr>
                          <td><code><?= htmlspecialchars($table) ?></code></td>
                          <td><code class="small"><?= htmlspecialchars($sql) ?></code></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="card shadow mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Skipped (manual decision)</h5></div>
            <div class="card-body p-0">
              <?php if (!$skipped): ?>
                <p class="text-muted p-3 mb-0">None.</p>
              <?php else: ?>
                <div class="table-responsive">
                  <table class="table table-sm checks mb-0">
                    <thead><tr><th>Table</th><th>Column</th><th>Type</th><th>Reason</th></tr></thead>
                    <tbody>
                      <?php foreach ($skipped as [$table, $field, $type, $reason]): ?>
                        <tr>
                          <td><code><?= htmlspecialchars($table) ?></code></td>
                          <td><?= htmlspecialchars($field) ?></td>
                          <td><?= htmlspecialchars($type) ?></td>
                          <td><?= htmlspecialchars($reason) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <p class="small text-muted">Connected via <code>link2.php</code> → database <strong><?= htmlspecialchars($dbName) ?></strong>. Tables that already have a primary key are not listed.</p>
        </div>
      </main>
    </div>
  </div>
</body>
</html>
