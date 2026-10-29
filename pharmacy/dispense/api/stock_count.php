<?php
/**
 * Physical stock count (initial-stock checklist) - Dispensing copy.
 *
 * This is the same one-time initial-stock-count feature as pharmacy/stock/api/stock_count.php,
 * exposed here too so a pharmacist working the dispensing counter (their default landing page)
 * doesn't have to switch to the Stock module to enter counts. It reads and writes the exact same
 * facility-wide tables - there is only ever one stock count in progress for a facility, never a
 * separate one per module - so a count started from Stock and one continued from here are the
 * same session, and finishing it here marks it done everywhere. Only the module-local wiring
 * (auth bootstrap, role gate) is duplicated, matching this codebase's convention of self-contained
 * per-module api/ folders; the RMS/stock-count table-definition/helper functions are required in
 * place from the Stock module rather than copied, so there is one definition of them, not two.
 *
 * A medicine can have more than one batch physically on the shelf at once (older stock next to a
 * newer delivery, say), so counting is per BATCH, not just per product: each batch gets its own
 * line (batchno, expdate, counted_qty). Re-entering the same batch number for a product edits that
 * one line (UNIQUE(session_id, prod_id, batchno) in ensure_stock_count_tables()); a different batch
 * number is a new line, never a duplicate of an existing one. A product's displayed "counted qty"
 * is the sum of all its batch lines in the session.
 *
 * The checklist is built from rms_products (the national RMS catalogue) inner-joined to
 * rms_product_map, so only RMS items already linked to a local product show up. An RMS item with
 * no local match yet is left off entirely - link it first from Stock > RMS > Consumption mapping.
 *
 * Counting is staged in stock_count_sessions / stock_count_lines and never touches products/stock
 * directly - that keeps a count that runs over hours or days, done by more than one person, from
 * ever leaving the live store balance (which dispensing and billing read from) half-updated. Only
 * `action=finalize` writes to the real `stock` ledger (one row per batch line, so batch/expiry make
 * it into the ledger correctly), and only a store manager (level 3) can do it.
 *
 *   GET  stock_count.php                        -> checklist (every mapped rms_products row,
 *                                                   each with its batch lines counted so far in
 *                                                   this session) + progress
 *   POST stock_count.php?action=save             -> body {prod_id, batchno, expdate, counted_qty}
 *                                                   (any logged-in user) - adds or edits one batch line
 *   POST stock_count.php?action=remove_line      -> body {line_id} - removes one not-yet-applied
 *                                                   batch line (any logged-in user; mis-entries only)
 *   POST stock_count.php?action=finalize          -> writes every counted batch line into the live
 *                                                   stock ledger (level 3 only)
 *
 * GET also returns `migrated`: true once this facility has ever finalized a full count (i.e. a
 * stock_count_sessions row has gone to status='closed'). The UI uses this to flash the "pending"
 * nav badge only for the one-time initial-stock migration - after that first count is done, a
 * later routine recount's pending items stay a calm, non-urgent badge instead of nagging forever.
 */
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/../../stock/api/_rms_tables.php';
require __DIR__ . '/../../stock/api/_rms_sync_lib.php';
require __DIR__ . '/../../stock/api/_stock_count_tables.php';
ensure_rms_tables($pdo);
rms_cons_tables($pdo);
ensure_stock_count_tables($pdo);

function require_stock_manager()
{
    if (!isset($_SESSION['levels']) || (string) $_SESSION['levels'] !== '3') {
        fail('Stock management requires level-3 access', 403, ['code' => 'forbidden']);
    }
}

function last_stock_row(PDO $pdo, $prodId)
{
    $st = $pdo->prepare('SELECT stock_id, balance, batchno, expdate, date FROM stock WHERE prod_id = ? ORDER BY stock_id DESC LIMIT 1');
    $st->execute([(int) $prodId]);
    return $st->fetch() ?: null;
}

$action = (string) param('action', '');
$latestSql = 'SELECT s.prod_id, s.balance
              FROM stock s
              JOIN (SELECT prod_id, MAX(stock_id) AS mx FROM stock GROUP BY prod_id) l
                ON l.prod_id = s.prod_id AND l.mx = s.stock_id';

function open_session(PDO $pdo)
{
    $st = $pdo->query("SELECT s.id, s.started_at, s.note, u.fullname AS started_by_name
                        FROM stock_count_sessions s LEFT JOIN users u ON u.id = s.started_by
                        WHERE s.status = 'open' ORDER BY s.id DESC LIMIT 1");
    return $st->fetch() ?: null;
}

/* One flat DB row per (product, batch line); null batch fields when the product has no lines
   yet in this session. Grouped in PHP (not SQL) into one checklist entry per product, each
   carrying a `batches` array - simpler and safer than aggregating a variable-length list in SQL. */
function group_count_rows(array $flatRows)
{
    $out = [];
    foreach ($flatRows as $p) {
        $prodId = (int) $p['prod_id'];
        if (!isset($out[$prodId])) {
            $out[$prodId] = [
                'prod_id'       => $prodId,
                'description'   => $p['material_description'],
                'rssb_npc_code' => $p['rssb_npc_code'],
                'rms_npc_code'  => $p['npc_code'],
                'program'       => $p['program'],
                'store_balance' => $p['store_balance'] === null ? null : (int) $p['store_balance'],
                'batches'       => [],
            ];
        }
        if ($p['line_id'] !== null) {
            $out[$prodId]['batches'][] = [
                'id'          => (int) $p['line_id'],
                'batchno'     => $p['batchno'],
                'expdate'     => $p['expdate'],
                'counted_qty' => (int) $p['counted_qty'],
                'counted_by'  => $p['counted_by_name'],
                'counted_at'  => $p['counted_at'],
                'applied'     => $p['applied_at'] !== null,
            ];
        }
    }

    return array_values(array_map(function (array $row) {
        $batches = $row['batches'];
        if (!$batches) {
            $row['counted_qty'] = null;
            $row['variance']    = null;
            $row['counted_by']  = null;
            $row['counted_at']  = null;
            $row['applied']     = false;
            return $row;
        }
        /* the most recently touched batch line stands in for "the system balance around when
           this product was counted" - used for the variance shown here, and mirrored by
           finalize()'s own conflict check below. */
        $reference = $batches[0];
        foreach ($batches as $b) { if ($b['counted_at'] > $reference['counted_at']) $reference = $b; }

        $total = 0; $allApplied = true;
        foreach ($batches as $b) { $total += $b['counted_qty']; if (!$b['applied']) $allApplied = false; }

        $row['counted_qty'] = $total;
        $row['counted_by']  = $reference['counted_by'];
        $row['counted_at']  = $reference['counted_at'];
        $row['applied']     = $allApplied;
        $row['variance']    = null;   // filled in by the caller, which knows system_balance_at_count per batch
        return $row;
    }, $out));
}

/* --------------------------------------------------------------------- GET */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sess = open_session($pdo);
    $sessionId = $sess ? (int) $sess['id'] : 0;

    $st = $pdo->prepare("SELECT r.npc_code, m.rssb_npc_code, r.material_description, r.program, m.prod_id, ls.balance AS store_balance,
                                 l.id AS line_id, l.batchno, l.expdate, l.counted_qty, l.system_balance_at_count,
                                 l.counted_at, l.applied_at, u.fullname AS counted_by_name
                          FROM rms_products r
                          INNER JOIN rms_product_map m ON m.rms_npc_code = r.npc_code
                          LEFT JOIN ($latestSql) ls ON ls.prod_id = m.prod_id
                          LEFT JOIN stock_count_lines l ON l.prod_id = m.prod_id AND l.session_id = ?
                          LEFT JOIN users u ON u.id = l.counted_by
                          ORDER BY r.material_description ASC, l.id ASC");
    $st->execute([$sessionId]);
    $flat = $st->fetchAll();

    /* variance needs each batch's own system_balance_at_count, kept alongside (not exposed
       per-batch to the client - only the aggregate matters there). */
    $snapshotByProd = [];
    foreach ($flat as $p) {
        if ($p['line_id'] === null) continue;
        $prodId = (int) $p['prod_id'];
        $snap = (int) $p['system_balance_at_count'];
        if (!isset($snapshotByProd[$prodId]) || $p['counted_at'] > $snapshotByProd[$prodId]['at']) {
            $snapshotByProd[$prodId] = ['at' => $p['counted_at'], 'snap' => $snap];
        }
    }

    $rows = group_count_rows($flat);
    foreach ($rows as &$r) {
        if ($r['counted_qty'] !== null && isset($snapshotByProd[$r['prod_id']])) {
            $r['variance'] = $r['counted_qty'] - $snapshotByProd[$r['prod_id']]['snap'];
        }
    }
    unset($r);

    $counted = 0;
    foreach ($rows as $r) { if ($r['counted_qty'] !== null) $counted++; }

    $migrated = (bool) $pdo->query("SELECT EXISTS(SELECT 1 FROM stock_count_sessions WHERE status = 'closed')")->fetchColumn();

    ok($rows, [
        'session'  => $sess ? ['id' => (int) $sess['id'], 'started_at' => $sess['started_at'], 'started_by_name' => $sess['started_by_name'], 'note' => $sess['note']] : null,
        'progress' => ['total' => count($rows), 'counted' => $counted, 'pending' => count($rows) - $counted],
        'migrated' => $migrated,
    ]);
}

/* ------------------------------------------------------------------ save */
if ($action === 'save') {
    $prod       = (int) param('prod_id', 0);
    $batchno    = trim((string) param('batchno', ''));
    $expdate    = trim((string) param('expdate', ''));
    $countedRaw = param('counted_qty', null);

    if ($prod <= 0) fail('Choose a product');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expdate)) fail('Enter the expiry date');
    if ($countedRaw === null || $countedRaw === '' || !is_numeric($countedRaw) || (int) $countedRaw < 0 || (string) (int) $countedRaw !== trim((string) $countedRaw)) {
        fail('Enter a whole number, 0 or more');
    }
    $counted = (int) $countedRaw;

    $chk = $pdo->prepare('SELECT prod_id FROM products WHERE prod_id = ?');
    $chk->execute([$prod]);
    if (!$chk->fetch()) fail('Product not found', 404);

    try {
        $pdo->beginTransaction();

        $sess = open_session($pdo);
        if ($sess) {
            $sessionId = (int) $sess['id'];
        } else {
            $ins = $pdo->prepare("INSERT INTO stock_count_sessions (started_by, started_at, status) VALUES (?, NOW(), 'open')");
            $ins->execute([$ME['id']]);
            $sessionId = (int) $pdo->lastInsertId();
        }

        $exSt = $pdo->prepare('SELECT applied_at FROM stock_count_lines WHERE session_id = ? AND prod_id = ? AND batchno = ?');
        $exSt->execute([$sessionId, $prod, $batchno]);
        $ex = $exSt->fetch();
        if ($ex && $ex['applied_at'] !== null) {
            $pdo->rollBack();
            fail('This batch was already finalized in this count - start a new count to change it');
        }

        $last = last_stock_row($pdo, $prod);
        $liveBalance = $last ? (int) $last['balance'] : 0;

        $up = $pdo->prepare('INSERT INTO stock_count_lines (session_id, prod_id, batchno, expdate, counted_qty, system_balance_at_count, counted_by, counted_at)
                              VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                              ON DUPLICATE KEY UPDATE expdate = VALUES(expdate), counted_qty = VALUES(counted_qty), system_balance_at_count = VALUES(system_balance_at_count),
                                                       counted_by = VALUES(counted_by), counted_at = NOW()');
        $up->execute([$sessionId, $prod, $batchno, $expdate, $counted, $liveBalance, $ME['id']]);
        $lineId = (int) ($pdo->lastInsertId() ?: 0);

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail('Could not save: ' . $e->getMessage(), 500);
    }

    ok([
        'prod_id'     => $prod,
        'batchno'     => $batchno,
        'expdate'     => $expdate,
        'counted_qty' => $counted,
        'counted_by'  => $ME['name'],
        'session_id'  => $sessionId,
    ], ['message' => 'Saved']);
}

/* -------------------------------------------------------------- remove_line */
if ($action === 'remove_line') {
    $lineId = (int) param('line_id', 0);
    if ($lineId <= 0) fail('Choose a batch line');

    $sess = open_session($pdo);
    if (!$sess) fail('No stock count is in progress');

    $chk = $pdo->prepare('SELECT applied_at FROM stock_count_lines WHERE id = ? AND session_id = ?');
    $chk->execute([$lineId, (int) $sess['id']]);
    $row = $chk->fetch();
    if (!$row) fail('Batch line not found', 404);
    if ($row['applied_at'] !== null) fail('This batch was already finalized - it cannot be removed');

    $pdo->prepare('DELETE FROM stock_count_lines WHERE id = ?')->execute([$lineId]);
    ok(['line_id' => $lineId], ['message' => 'Removed']);
}

/* -------------------------------------------------------------- finalize */
if ($action === 'finalize') {
    require_stock_manager();

    try {
        $pdo->beginTransaction();

        $sess = $pdo->query("SELECT id FROM stock_count_sessions WHERE status = 'open' ORDER BY id DESC LIMIT 1")->fetch();
        if (!$sess) { $pdo->rollBack(); fail('No stock count is in progress'); }
        $sessionId = (int) $sess['id'];

        $linesSt = $pdo->prepare('SELECT * FROM stock_count_lines WHERE session_id = ? AND applied_at IS NULL ORDER BY prod_id, id');
        $linesSt->execute([$sessionId]);
        $lines = $linesSt->fetchAll();

        $byProd = [];
        foreach ($lines as $l) { $byProd[(int) $l['prod_id']][] = $l; }

        $applied = 0;
        $conflicts = [];
        $today = date('Y-m-d');

        foreach ($byProd as $prodId => $prodLines) {
            $last = last_stock_row($pdo, $prodId);
            $liveBalance = $last ? (int) $last['balance'] : 0;

            /* the most recently saved batch line for this product stands in for "what the system
               said right before we finished counting it" - if anything moved the live balance since
               then (a delivery landed mid-count, say), skip the whole product rather than guess. */
            $reference = $prodLines[0];
            foreach ($prodLines as $l) { if ($l['counted_at'] > $reference['counted_at']) $reference = $l; }
            $expected = (int) $reference['system_balance_at_count'];

            if ($liveBalance !== $expected) {
                $conflicts[] = ['prod_id' => $prodId, 'description' => null];
                continue;
            }

            /* One stock row per batch line, so batch/expiry land correctly in the ledger. Together
               they reconcile the product to exactly what was counted: the first row absorbs the
               difference from the old live balance, each further row just adds its own batch on
               top, and the last row's balance is the new true total (sum of every batch counted). */
            $running = 0;
            foreach ($prodLines as $i => $l) {
                $counted = (int) $l['counted_qty'];
                $running += $counted;
                $received = ($i === 0) ? ($counted - $liveBalance) : $counted;

                $insStock = $pdo->prepare('INSERT INTO stock (prod_id, date, from_to, batchno, expdate, received, balance, user) VALUES (?,?,?,?,?,?,?,?)');
                $insStock->execute([$prodId, $today, 'Stock count', $l['batchno'], $l['expdate'], $received, $running, $ME['id']]);

                $upLine = $pdo->prepare('UPDATE stock_count_lines SET applied_at = NOW() WHERE id = ?');
                $upLine->execute([$l['id']]);

                $applied++;
            }
        }

        $leftSt = $pdo->prepare('SELECT COUNT(*) AS c FROM stock_count_lines WHERE session_id = ? AND applied_at IS NULL');
        $leftSt->execute([$sessionId]);
        $left = (int) $leftSt->fetch()['c'];

        if ($left === 0) {
            $close = $pdo->prepare("UPDATE stock_count_sessions SET status = 'closed', closed_by = ?, closed_at = NOW() WHERE id = ?");
            $close->execute([$ME['id'], $sessionId]);
        }

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail('Could not finalize: ' . $e->getMessage(), 500);
    }

    ok(
        ['applied' => $applied, 'conflicts' => $conflicts, 'session_closed' => $left === 0],
        ['message' => $applied . ' batch line(s) updated' . ($left ? ', ' . $left . ' need a recount (changed while counting)' : '')]
    );
}

fail('Unknown action', 404);
