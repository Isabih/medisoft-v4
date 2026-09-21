<?php
/**
 * Physical stock count (initial-stock checklist).
 *
 * The checklist is built from rms_products (the national RMS catalogue) inner-joined
 * to rms_product_map (the same mapping table the RMS consumption reporting already
 * uses), so only RMS items already linked to a local product show up here. An RMS
 * item with no local prod_id yet is left off the list entirely — there is nowhere to
 * write a count for it, and prod_id is not auto-increment, so one can't be safely
 * invented here. Link it first from RMS > Consumption mapping, and it will appear
 * on the next refresh.
 *
 * Counting is staged in stock_count_sessions / stock_count_lines and never touches
 * products/stock directly — that keeps a count that runs over hours or days, done
 * by more than one person, from ever leaving the live store balance (which
 * dispensing and billing read from) half-updated. Only `action=finalize` writes to
 * the real `stock` ledger, and only a store manager (level 3) can do it.
 *
 * A product can only ever have one row per session (UNIQUE(session_id, prod_id) in
 * the migration) — re-entering it is an upsert, so it edits that row instead of
 * recording it twice.
 *
 *   GET  stock_count.php                       → checklist (every mapped rms_products row + this session's counts) + progress
 *   POST stock_count.php?action=save            → body {prod_id, counted_qty}   (any logged-in user)
 *   POST stock_count.php?action=finalize         → writes counted lines into the live stock ledger (level 3 only)
 *
 * GET also returns `migrated`: true once this facility has ever finalized a full
 * count (i.e. a stock_count_sessions row has gone to status='closed'). The UI uses
 * this to flash the "pending" nav badge only for the one-time initial-stock
 * migration — after that first count is done, a later routine recount's pending
 * items stay a calm, non-urgent badge instead of nagging forever.
 */
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_rms_tables.php';
require __DIR__ . '/_rms_sync_lib.php';
ensure_rms_tables($pdo);
rms_cons_tables($pdo);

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

function shape_count_row(array $p)
{
    $store    = $p['store_balance'] === null ? null : (int) $p['store_balance'];
    $counted  = $p['counted_qty'] === null ? null : (int) $p['counted_qty'];
    $applied  = $p['applied_at'] !== null;
    $variance = $counted === null ? null : $counted - (int) $p['system_balance_at_count'];
    return [
        'prod_id'       => (int) $p['prod_id'],
        'description'   => $p['material_description'],
        'code'          => $p['npc_code'],
        'program'       => $p['program'],
        'store_balance' => $store,
        'counted_qty'   => $counted,
        'variance'      => $variance,
        'counted_by'    => $p['counted_by_name'],
        'counted_at'    => $p['counted_at'],
        'applied'       => $applied,
    ];
}

/* --------------------------------------------------------------------- GET */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sess = open_session($pdo);
    $sessionId = $sess ? (int) $sess['id'] : 0;

    $st = $pdo->prepare("SELECT r.npc_code, r.material_description, r.program, m.prod_id, ls.balance AS store_balance,
                                 l.counted_qty, l.system_balance_at_count, l.counted_at, l.applied_at,
                                 u.fullname AS counted_by_name
                          FROM rms_products r
                          INNER JOIN rms_product_map m ON m.npc_code = r.npc_code
                          LEFT JOIN ($latestSql) ls ON ls.prod_id = m.prod_id
                          LEFT JOIN stock_count_lines l ON l.prod_id = m.prod_id AND l.session_id = ?
                          LEFT JOIN users u ON u.id = l.counted_by
                          ORDER BY r.material_description ASC");
    $st->execute([$sessionId]);
    $rows = array_map('shape_count_row', $st->fetchAll());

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
    $prod = (int) param('prod_id', 0);
    $countedRaw = param('counted_qty', null);

    if ($prod <= 0) fail('Choose a product');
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

        $exSt = $pdo->prepare('SELECT applied_at FROM stock_count_lines WHERE session_id = ? AND prod_id = ?');
        $exSt->execute([$sessionId, $prod]);
        $ex = $exSt->fetch();
        if ($ex && $ex['applied_at'] !== null) {
            $pdo->rollBack();
            fail('This product was already finalized in this count — start a new count to change it');
        }

        $last = last_stock_row($pdo, $prod);
        $liveBalance = $last ? (int) $last['balance'] : 0;

        $up = $pdo->prepare('INSERT INTO stock_count_lines (session_id, prod_id, counted_qty, system_balance_at_count, counted_by, counted_at)
                              VALUES (?, ?, ?, ?, ?, NOW())
                              ON DUPLICATE KEY UPDATE counted_qty = VALUES(counted_qty), system_balance_at_count = VALUES(system_balance_at_count),
                                                       counted_by = VALUES(counted_by), counted_at = NOW()');
        $up->execute([$sessionId, $prod, $counted, $liveBalance, $ME['id']]);

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail('Could not save: ' . $e->getMessage(), 500);
    }

    ok([
        'prod_id'       => $prod,
        'counted_qty'   => $counted,
        'store_balance' => $liveBalance,
        'variance'      => $counted - $liveBalance,
        'counted_by'    => $ME['name'],
        'session_id'    => $sessionId,
    ], ['message' => 'Saved']);
}

/* -------------------------------------------------------------- finalize */
if ($action === 'finalize') {
    require_stock_manager();

    try {
        $pdo->beginTransaction();

        $sess = $pdo->query("SELECT id FROM stock_count_sessions WHERE status = 'open' ORDER BY id DESC LIMIT 1")->fetch();
        if (!$sess) { $pdo->rollBack(); fail('No stock count is in progress'); }
        $sessionId = (int) $sess['id'];

        $linesSt = $pdo->prepare('SELECT * FROM stock_count_lines WHERE session_id = ? AND applied_at IS NULL');
        $linesSt->execute([$sessionId]);
        $lines = $linesSt->fetchAll();

        $applied = 0;
        $conflicts = [];
        $today = date('Y-m-d');

        foreach ($lines as $l) {
            $prodId = (int) $l['prod_id'];
            $last = last_stock_row($pdo, $prodId);
            $liveBalance = $last ? (int) $last['balance'] : 0;
            $expected = (int) $l['system_balance_at_count'];

            if ($liveBalance !== $expected) {
                /* Something else (a delivery, another adjustment) touched this product's balance since it
                   was counted — do not blindly overwrite it. Leave the line unapplied so it stays visible
                   as "needs a recount" and gets picked up by the next save + finalize. */
                $conflicts[] = ['prod_id' => $prodId, 'description' => null];
                continue;
            }

            $counted = (int) $l['counted_qty'];
            $received = $counted - $liveBalance;

            $insStock = $pdo->prepare('INSERT INTO stock (prod_id, date, from_to, batchno, expdate, received, balance, user) VALUES (?,?,?,?,?,?,?,?)');
            $insStock->execute([$prodId, $today, 'Stock count', null, null, $received, $counted, $ME['id']]);

            $upLine = $pdo->prepare('UPDATE stock_count_lines SET applied_at = NOW() WHERE id = ?');
            $upLine->execute([$l['id']]);

            $applied++;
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

    cache_clear();   /* the dashboard figures changed */
    ok(
        ['applied' => $applied, 'conflicts' => $conflicts, 'session_closed' => $left === 0],
        ['message' => $applied . ' product(s) updated' . ($left ? ', ' . $left . ' changed since counting and need a recount' : '')]
    );
}

fail('Unknown action', 404);
