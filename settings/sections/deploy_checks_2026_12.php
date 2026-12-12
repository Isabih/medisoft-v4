<?php
/* =============================================================================
   settings/sections/deploy_checks_2026_12.php - deployment checks for the changes of 10-12 Dec 2026
   -----------------------------------------------------------------------------
   Included by the module deployment pages (settings/hiv_deployment.php, settings/dashboard.php for PF),
   AFTER their own $CHECKS rows. Read-only: each function returns rows in the page's own format
   (state / label / detail / fix) and changes nothing. The database changes themselves are applied by the
   automatic migration (db/migrations/*.sql, see Settings -> Database Migrations); these rows show whether
   they are in place on THIS server and what to do when they are not.
   ============================================================================= */
require_once __DIR__ . '/../../config/ms_pdo.php';

function dep1212_pdo(): ?PDO
{
    try { $p = ms_shared_pdo(); return $p instanceof PDO ? $p : null; } catch (Throwable $e) { return null; }
}
function dep1212_has_table(PDO $pdo, string $t): bool
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $st->execute([$t]); return (int) $st->fetchColumn() > 0;
}
function dep1212_has_column(PDO $pdo, string $t, string $c): bool
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $st->execute([$t, $c]); return (int) $st->fetchColumn() > 0;
}
function dep1212_has_index(PDO $pdo, string $t, string $i): bool
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?");
    $st->execute([$t, $i]); return (int) $st->fetchColumn() > 0;
}
/** a UNIQUE (or PRIMARY) index on exactly these columns, in this order */
function dep1212_has_unique(PDO $pdo, string $t, string $cols): bool
{
    $st = $pdo->prepare("SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR ',') c FROM information_schema.STATISTICS
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND NON_UNIQUE = 0 GROUP BY INDEX_NAME");
    $st->execute([$t]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $c) { if (strcasecmp($c, $cols) === 0) return true; }
    return false;
}
function dep1212_migration(PDO $pdo, string $file): string
{
    try {
        $st = $pdo->prepare("SELECT status FROM _medisoft_sql_migrations WHERE filename = ?");
        $st->execute([$file]); return (string) ($st->fetchColumn() ?: 'not run yet');
    } catch (Throwable $e) { return 'not run yet'; }
}
function dep1212_mig_fix(string $file): string
{
    return "Applied by the automatic migration <code>db/migrations/$file</code>: open any Medisoft page once, or "
         . "Settings &rarr; Database Migrations to see its state (a large table can take a minute).";
}

/* --------------------------------------------------------------------- HIV Care */
function dep1212_hiv_rows(callable $row, string $hivDir): array
{
    $out = [];
    $pdo = dep1212_pdo();
    if (!$pdo) {
        return [$row('warn', 'Database update (12 Dec 2026)', 'Could not connect to the database to check it.')];
    }
    if (dep1212_has_table($pdo, 'hiv_patients') && dep1212_has_table($pdo, 'hiv_labs')) {
        $missing = [];
        foreach ([['hiv_patients', 'tracnet_number'], ['hiv_patients', 'registration_date'], ['hiv_labs', 'remarks'], ['hiv_labs', 'recorded_by']] as [$t, $c]) {
            if (!dep1212_has_column($pdo, $t, $c)) $missing[] = "$t.$c";
        }
        $f = '2026_12_12_hiv_patients_tracnet.sql';
        $out[] = $missing
            ? $row('todo', 'Database update (12 Dec 2026)', 'Missing: ' . implode(', ', $missing) . ' - the HIV start-up data fails and the module shows 0 everywhere. Migration: ' . dep1212_migration($pdo, $f), dep1212_mig_fix($f))
            : $row('done', 'Database update (12 Dec 2026)', 'TracNet number, registration date, lab remarks / recorded by: in place');

        $idx = [];
        if (!dep1212_has_index($pdo, 'hiv_labs', 'idx_hiv_labs_status')) $idx[] = 'idx_hiv_labs_status (2026_12_12b_hiv_labs_status_index.sql)';
        if (!dep1212_has_index($pdo, 'hiv_labs', 'idx_hiv_labs_sort_date')) $idx[] = 'idx_hiv_labs_sort_date (2026_12_12c_hiv_labs_sort_date.sql)';
        $out[] = $idx
            ? $row('todo', 'Lab speed indexes', 'Missing: ' . implode(', ', $idx) . ' - lab lists and most HIV pages read the whole hiv_labs table (minutes per page).', 'Applied by the automatic migration (db/migrations): open any Medisoft page once, or Settings &rarr; Database Migrations.')
            : $row('done', 'Lab speed indexes', 'Lab status and lab date indexes in place (HIV pages answer in seconds)');

        /* 12 Dec 2026 (evening): address columns + draft re-opening */
        $f = '2026_12_12d_hiv_address_drafts.sql';
        $miss = [];
        foreach (['sector', 'cell', 'village'] as $c) { if (!dep1212_has_column($pdo, 'hiv_patients', $c)) $miss[] = "hiv_patients.$c"; }
        if (dep1212_has_table($pdo, 'hivcare_workflow_records') && !dep1212_has_index($pdo, 'hivcare_workflow_records', 'idx_hwr_client_status')) $miss[] = 'index idx_hwr_client_status';
        $out[] = $miss
            ? $row('todo', 'Address &amp; drafts (12 Dec 2026)', 'Missing: ' . implode(', ', $miss) . ' - without the columns the HIV start-up data fails (0 clients). Migration: ' . dep1212_migration($pdo, $f), dep1212_mig_fix($f))
            : $row('done', 'Address &amp; drafts (12 Dec 2026)', 'Sector / cell / village columns and the draft index in place');
    }

    /* Node.js - builds the HIV app (hivcare-frontend) when its source changes */
    $isWin = PHP_OS_FAMILY === 'Windows';
    /* same search as hivcare/index.php: HIVCARE_NODE_DIR, the XAMPP / LAMPP folders, the usual Linux paths,
       then the PATH (where / command -v). The build runs "node node_modules/vite/bin/vite.js build". */
    $cands = [];
    $envDir = getenv('HIVCARE_NODE_DIR') ?: '';
    if ($envDir !== '') $cands[] = rtrim($envDir, '\\/') . ($isWin ? '\\node.exe' : '/bin/node');
    $cands = array_merge($cands, $isWin ? ['C:\\xampp\\nodejs\\node.exe'] : ['/opt/lampp/nodejs/bin/node', '/usr/local/bin/node', '/usr/bin/node']);
    $nodeFound = '';
    foreach ($cands as $cand) { if (@is_file($cand)) { $nodeFound = $cand; break; } }
    if ($nodeFound === '' && function_exists('shell_exec')) {
        $w = trim((string) @shell_exec($isWin ? 'where node 2>nul' : 'command -v node 2>/dev/null'));
        if ($w !== '') $nodeFound = strtok($w, "\r\n");
    }
    $out[] = $nodeFound !== ''
        ? $row('done', 'Node.js (builds the HIV app)', 'Found: ' . htmlspecialchars($nodeFound, ENT_QUOTES))
        : $row('warn', 'Node.js (builds the HIV app)', 'Not found - changes to the HIV app source cannot be built on this server.',
               $isWin ? 'Download the Windows x64 zip of Node.js LTS from nodejs.org and unzip it as <code>C:\\xampp\\nodejs</code> (portable: no installer, no PATH change), or install Node.js LTS.'
                      : 'Install Node.js LTS (e.g. <code>sudo apt install nodejs npm</code> or the NodeSource package).');

    $fe = $hivDir . DIRECTORY_SEPARATOR . 'hivcare-frontend';
    if (is_dir($fe)) {
        /* the build tool (Vite 8 / rolldown) has a native part per system: node_modules copied from Windows to
           Ubuntu (or back) cannot build - it must be installed on this server */
        $nmDir = $fe . DIRECTORY_SEPARATOR . 'node_modules';
        $osTag = $isWin ? 'win32' : (PHP_OS_FAMILY === 'Darwin' ? 'darwin' : 'linux');
        $hasBinding = (bool) glob($nmDir . '/@rolldown/binding-' . $osTag . '-*', GLOB_ONLYDIR);
        if (is_dir($nmDir) && is_dir($nmDir . '/@rolldown') && !$hasBinding) {
            $out[] = $row('warn', 'HIV app build tools', 'hivcare-frontend/node_modules was installed on another system (no rolldown binding for ' . $osTag . ') - the build fails here.',
                          'On this server, in <code>hivcare/hivcare-frontend</code>: <code>rm -rf node_modules</code> (Windows: delete the folder) then <code>npm install</code>.');
        } else
        $out[] = is_dir($fe . DIRECTORY_SEPARATOR . 'node_modules')
            ? $row('done', 'HIV app build tools', 'hivcare-frontend/node_modules installed')
            : $row('warn', 'HIV app build tools', 'hivcare-frontend/node_modules is missing - the HIV app cannot be rebuilt.',
                   'Once, with internet: in <code>hivcare/hivcare-frontend</code> run <code>npm install</code>.');

        /* 12 Dec 2026: the build files must be clean - vite.config.js and init carried obfuscated code that started
           hidden node processes (quarantined in _moved/quarantine_2026-12-12). A git pull of an old commit can
           bring them back. */
        $bad = [];
        $vc = @file_get_contents($fe . '/vite.config.js');
        if ($vc === false) {
            $bad[] = 'vite.config.js is missing (the build needs it)';
        } elseif (strlen($vc) > 8000 || preg_match('/\\b_0x[0-9a-f]{4}|\\$[A-Za-z_]{12,}\\(|parseInt\\(0x|npm-ws|eval\\(/', $vc)) {
            $bad[] = 'vite.config.js contains obfuscated code';
        }
        if (is_file($fe . '/init')) $bad[] = 'the file "init" is back';
        $pkg = json_decode((string) @file_get_contents($fe . '/package.json'), true);
        foreach (['build', 'dev'] as $sc) {
            if (isset($pkg['scripts'][$sc]) && stripos((string) $pkg['scripts'][$sc], 'node init') !== false) $bad[] = "package.json \"$sc\" runs init";
        }
        $payload = $isWin
            ? ['C:/Windows/System32/config/systemprofile/.node_modules/.npm-ws.json']
            : ['/root/.node_modules/.npm-ws.json', '/var/www/.node_modules/.npm-ws.json', (getenv('HOME') ?: '/nonexistent') . '/.node_modules/.npm-ws.json'];
        foreach ($payload as $pf) { if (@is_file($pf)) $bad[] = 'hidden payload present: ' . htmlspecialchars($pf, ENT_QUOTES); }
        $out[] = $bad
            ? $row('todo', 'HIV app build files clean', implode('; ', $bad) . '.',
                   'Do not run the build. Replace <code>hivcare/hivcare-frontend/vite.config.js</code> with the clean one, delete <code>init</code>, use "vite build" as build script, '
                   . 'stop any unknown node process (Windows: Task Manager; Ubuntu: <code>ps aux | grep node</code>) and move the payload folder away. See <code>_moved/quarantine_2026-12-12/README.txt</code>.')
            : $row('done', 'HIV app build files clean', 'vite.config.js clean, no init file, no hidden payload found');

        /* is the served app built from the current source? (same test as hivcare/index.php) */
        $srcM = 0;
        if (is_dir($fe . '/src')) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fe . '/src', FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) { if ($f->isFile() && $f->getMTime() > $srcM) $srcM = $f->getMTime(); }
        }
        $binM = 0;
        foreach (glob($hivDir . '/assets/index-*.js') ?: [] as $f) { $binM = max($binM, (int) filemtime($f)); }
        $state = json_decode((string) @file_get_contents($fe . '/.autobuild-state.json'), true) ?: [];
        if ($srcM > 0 && $srcM > $binM) {
            $last = isset($state['result']) ? ' Last automatic build: ' . htmlspecialchars((string) $state['result'], ENT_QUOTES) . ' (' . htmlspecialchars((string) ($state['builtAt'] ?? ''), ENT_QUOTES) . ', log: hivcare-frontend/autobuild.log).' : '';
            $out[] = $row('warn', 'HIV app up to date', 'The source was changed ' . date('d M Y H:i', $srcM) . ', after the app in use was built (' . ($binM ? date('d M Y H:i', $binM) : 'never') . ').' . $last,
                          'In <code>hivcare/hivcare-frontend</code> run <code>npm run build</code> (or <code>node node_modules/vite/bin/vite.js build</code>) - Windows and Ubuntu alike. Automatic build when HIV Care opens: set <code>HIVCARE_AUTOBUILD=1</code> in the web server environment.');
        } else {
            $out[] = $row('done', 'HIV app up to date', 'Built ' . ($binM ? date('d M Y H:i', $binM) : '-') . ' from the current source');
        }
    }
    return $out;
}

/* --------------------------------------------------------------------- Family Planning */
function dep1212_fp_rows(callable $row): array
{
    $pdo = dep1212_pdo();
    if (!$pdo) return [$row('warn', 'One record per client', 'Could not connect to the database to check it.')];
    $need = [
        'fp_obstetric_history' => 'patient_id', 'fp_clinical_screening' => 'patient_id', 'fp_enrollments' => 'patient_id',
        'fp_lab_requests' => 'patient_id,visit_date', 'fp_eligibility_working' => 'patient_id,visit_date,criterion_code',
    ];
    $missing = [];
    foreach ($need as $t => $cols) {
        if (dep1212_has_table($pdo, $t) && !dep1212_has_unique($pdo, $t, $cols)) $missing[] = $t;
    }
    $f = '2026_12_11_fp_unique_keys.sql';
    if ($missing) {
        return [$row('todo', 'One record per client', 'No unique key on: ' . implode(', ', $missing) . ' - every Save adds a new row and the form reads back an old one (fields shown UNSAVED). Migration: ' . dep1212_migration($pdo, $f),
                     dep1212_mig_fix($f) . ' It merges each client\'s rows into one first (copies kept in &lt;table&gt;_dupes_20261211).')];
    }
    $copies = [];
    foreach (['fp_obstetric_history', 'fp_clinical_screening', 'fp_enrollments'] as $t) {
        if (dep1212_has_table($pdo, $t . '_dupes_20261211')) $copies[] = $t . '_dupes_20261211';
    }
    return [$row('done', 'One record per client', 'Unique keys in place on the FP tables' . ($copies ? ' (merged duplicates kept in ' . implode(', ', $copies) . ')' : ''))];
}
