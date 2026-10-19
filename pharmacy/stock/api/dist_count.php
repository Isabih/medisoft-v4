<?php
/**
 * Physical distribution (counter) count - store side entry point.
 *
 * A separate, independent count from the store-side stock_count.php: same idea (staged in its
 * own session/lines tables, never touching live data until Finalize; batch/expiry captured per
 * line, same as the store count), but counted against the counter's own live quantity
 * (products.qtty) instead of the store's stock ledger, and never summed or combined with the
 * store count - they answer different questions ("what's on the store shelf" vs "what's at the
 * dispensing counter"). See claude/pharmacy-initial-stock-count-design.md, "Phase 2", for the
 * design discussion (this was explicitly deferred out of Phase 1 and built as its own step).
 *
 * The checklist is the same medicine list as the store count - rms_products inner-joined to
 * rms_product_map, so only RMS items already linked to a local product show up (link one first
 * from RMS > Consumption mapping) - but the "system quantity" column reads products.qtty, not a
 * stock balance. A medicine can have more than one batch physically at the counter at once, so
 * counting is per BATCH, exactly like the store count: each batch gets its own line (batchno,
 * expdate, counted_qty); re-entering the same batch number edits that one line
 * (UNIQUE(session_id, prod_id, batchno) in ensure_dist_count_tables()); a different batch number
 * is a new line. A product's displayed "counted qty" is the sum of its batch lines.
 *
 * Finalize writes straight to products (qtty = the new counted total, plus batchno/expdate from
 * whichever counted batch expires soonest - the locked decision from Phase 2's scoping, since
 * products can only ever hold one batch's info in those flat columns, not a ledger). There is no
 * distribution ledger to insert into - the counter has never tracked movements the way stock
 * does, only a live quantity - so unlike the store count's finalize, this one has no `stock`-style
 * table to write per-batch rows into.
 *
 *   GET  dist_count.php                        -> checklist (every mapped rms_products row,
 *                                                  each with its batch lines counted so far in
 *                                                  this session) + progress
 *   POST dist_count.php?action=save             -> body {prod_id, batchno, expdate, counted_qty}
 *                                                  (any logged-in user) - adds or edits one batch line
 *   POST dist_count.php?action=remove_line      -> body {line_id} - removes one not-yet-applied
 *                                                  batch line (any logged-in user; mis-entries only)
 *   POST dist_count.php?action=finalize          -> writes every counted product's total qty and
 *                                                  soonest-expiring batch into products
 *                                                  (level 3 only)
 *
 * GET also returns `migrated`: true once this facility has ever finalized a full distribution
 * count (a dist_count_sessions row has gone to status='closed') - same one-time-migration nav
 * alert convention as the store count, but tracked independently (finalizing the store count does
 * not clear this one, and vice versa).
 */
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_rms_tables.php';
require __DIR__ . '/_rms_sync_lib.php';
require __DIR__ . '/_dist_count_tables.php';
ensure_rms_tables($pdo);
rms_cons_tables($pdo);
ensure_dist_count_tables($pdo);

$action = (string) param('action', '');

function open_dist_session(PDO $pdo)
{
    $st = $pdo->query("SELECT s.id, s.started_at, s.note, u.fullname AS started_by_name
                        FROM dist_count_sessions s LEFT JOIN users u ON u.id = s.started_by
                        WHERE s.status = 'open' ORDER BY s.id DESC LIMIT 1");
    return $st->fetch() ?: null;
}

/* One flat DB row per (product, batch line). Grouped in PHP (not SQL) into one checklist entry
   per product, each carrying a `batches` array - same convention as stock_count.php. */
function group_dist_rows(array $flatRows)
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
                'dist_qty'      => (int) $p['dist_qty'],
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
        $reference = $batches[0];
        foreach ($batches as $b) { if ($b['counted_at'] > $reference['counted_at']) $reference = $b; }

        $total = 0; $allApplied = true;
        foreach ($batches as $b) { $total += $b['counted_qty']; if (!$b['applied']) $allApplied = false; }

        $row['counted_qty'] = $total;
        $row['counted_by']  = $reference['counted_by'];
        $row['counted_at']  = $reference['counted_at'];
        $row['applied']     = $allApplied;
        $row['variance']    = null;   // filled in by the caller, which knows system_qty_at_count per batch
        return $row;
    }, $out));
}

/* --------------------------------------------------------------------- GET */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sess = open_dist_session($pdo);
    $sessionId = $sess ? (int) $sess['id'] : 0;

    $st = $pdo->prepare("SELECT r.npc_code, m.rssb_npc_code, r.material_description, r.program, m.prod_id, p.qtty AS dist_qty,
                                 l.id AS line_id, l.batchno, l.expdate, l.counted_qty, l.system_qty_at_count,
                                 l.counted_at, l.applied_at, u.fullname AS counted_by_name
                          FROM rms_products r
                          INNER JOIN rms_product_map m ON m.rms_npc_code = r.npc_code
                          INNER JOIN products p ON p.prod_id = m.prod_id
                          LEFT JOIN dist_count_lines l ON l.prod_id = m.prod_id AND l.session_id = ?
                          LEFT JOIN users u ON u.id = l.counted_by
                          ORDER BY r.material_description ASC, l.id ASC");
    $st->execute([$sessionId]);
    $flat = $st->fetchAll();

    $snapshotByProd = [];
    foreach ($flat as $p) {
        if ($p['line_id'] === null) continue;
        $prodId = (int) $p['prod_id'];
        $snap = (int) $p['system_qty_at_count'];
        if (!isset($snapshotByProd[$prodId]) || $p['counted_at'] > $snapshotByProd[$prodId]['at']) {
            $snapshotByProd[$prodId] = ['at' => $p['counted_at'], 'snap' => $snap];
        }
    }

    $rows = group_dist_rows($flat);
    foreach ($rows as &$r) {
        if ($r['counted_qty'] !== null && isset($snapshotByProd[$r['prod_id']])) {
            $r['variance'] = $r['counted_qty'] - $snapshotByProd[$r['prod_id']]['snap'];
        }
    }
    unset($r);

    $counted = 0;
    foreach ($rows as $r) { if ($r['counted_qty'] !== null) $counted++; }

    $migrated = (bool) $pdo->query("SELECT EXISTS(SELECT 1 FROM dist_count_sessions WHERE status = 'closed')")->fetchColumn();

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

    $chk = $pdo->prepare('SELECT qtty FROM products WHERE prod_id = ?');
    $chk->execute([$prod]);
    $prodRow = $chk->fetch();
    if (!$prodRow) fail('Product not found', 404);

    try {
        $pdo->beginTransaction();

        $sess = open_dist_session($pdo);
        if ($sess) {
            $sessionId = (int) $sess['id'];
        } else {
            $ins = $pdo->prepare("INSERT INTO dist_count_sessions (started_by, started_at, status) VALUES (?, NOW(), 'open')");
            $ins->execute([$ME['id']]);
            $sessionId = (int) $pdo->lastInsertId();
        }

        $exSt = $pdo->prepare('SELECT applied_at FROM dist_count_lines WHERE session_id = ? AND prod_id = ? AND batchno = ?');
        $exSt->execute([$sessionId, $prod, $batchno]);
        $ex = $exSt->fetch();
        if ($ex && $ex['applied_at'] !== null) {
            $pdo->rollBack();
            fail('This batch was already finalized in this count - start a new count to change it');
        }

        $liveQty = (int) $prodRow['qtty'];

        $up = $pdo->prepare('INSERT INTO dist_count_lines (session_id, prod_id, batchno, expdate, counted_qty, system_qty_at_count, counted_by, counted_at)
                              VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                              ON DUPLICATE KEY UPDATE expdate = VALUES(expdate), counted_qty = VALUES(counted_qty), system_qty_at_count = VALUES(system_qty_at_count),
                                                       counted_by = VALUES(counted_by), counted_at = NOW()');
        $up->execute([$sessionId, $prod, $batchno, $expdate, $counted, $liveQty, $ME['id']]);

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

    $sess = open_dist_session($pdo);
    if (!$sess) fail('No distribution count is in progress');

    $chk = $pdo->prepare('SELECT applied_at FROM dist_count_lines WHERE id = ? AND session_id = ?');
    $chk->execute([$lineId, (int) $sess['id']]);
    $row = $chk->fetch();
    if (!$row) fail('Batch line not found', 404);
    if ($row['applied_at'] !== null) fail('This batch was already finalized - it cannot be removed');

    $pdo->prepare('DELETE FROM dist_count_lines WHERE id = ?')->execute([$lineId]);
    ok(['line_id' => $lineId], ['message' => 'Removed']);
}

/* -------------------------------------------------------------- finalize */
if ($action === 'finalize') {
    require_stock_manager();

    try {
        $pdo->beginTransaction();

        $sess = $pdo->query("SELECT id FROM dist_count_sessions WHERE status = 'open' ORDER BY id DESC LIMIT 1")->fetch();
        if (!$sess) { $pdo->rollBack(); fail('No distribution count is in progress'); }
        $sessionId = (int) $sess['id'];

        $linesSt = $pdo->prepare('SELECT * FROM dist_count_lines WHERE session_id = ? AND applied_at IS NULL ORDER BY prod_id, id');
        $linesSt->execute([$sessionId]);
        $lines = $linesSt->fetchAll();

        $byProd = [];
        foreach ($lines as $l) { $byProd[(int) $l['prod_id']][] = $l; }

        $applied = 0;
        $conflicts = [];
        $today = date('Y-m-d');

        foreach ($byProd as $prodId => $prodLines) {
            $liveSt = $pdo->prepare('SELECT qtty FROM products WHERE prod_id = ?');
            $liveSt->execute([$prodId]);
            $liveRow = $liveSt->fetch();
            $liveQty = $liveRow ? (int) $liveRow['qtty'] : 0;

            /* the most recently saved batch line for this product stands in for "what the counter
               said right before we finished counting it" - if anything moved the live quantity
               since then (a requisition landed mid-count, say), skip the whole product rather than
               guess, exactly like the store count's own conflict check. */
            $reference = $prodLines[0];
            foreach ($prodLines as $l) { if ($l['counted_at'] > $reference['counted_at']) $reference = $l; }
            $expected = (int) $reference['system_qty_at_count'];

            if ($liveQty !== $expected) {
                $conflicts[] = ['prod_id' => $prodId, 'description' => null];
                continue;
            }

            $total = 0;
            $soonest = null;
            foreach ($prodLines as $l) {
                $total += (int) $l['counted_qty'];
                if ($soonest === null || $l['expdate'] < $soonest['expdate']) $soonest = $l;
            }

            $upProd = $pdo->prepare('UPDATE products SET qtty = ?, batchno = ?, expdate = ?, date = ? WHERE prod_id = ?');
            $upProd->execute([$total, $soonest['batchno'], $soonest['expdate'], $today, $prodId]);

            foreach ($prodLines as $l) {
                $upLine = $pdo->prepare('UPDATE dist_count_lines SET applied_at = NOW() WHERE id = ?');
                $upLine->execute([$l['id']]);
                $applied++;
            }
        }

        $leftSt = $pdo->prepare('SELECT COUNT(*) AS c FROM dist_count_lines WHERE session_id = ? AND applied_at IS NULL');
        $leftSt->execute([$sessionId]);
        $left = (int) $leftSt->fetch()['c'];

        if ($left === 0) {
            $close = $pdo->prepare("UPDATE dist_count_sessions SET status = 'closed', closed_by = ?, closed_at = NOW() WHERE id = ?");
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
        ['message' => $applied . ' batch line(s) updated' . ($left ? ', ' . $left . ' need a recount (changed while counting)' : '')]
    );
}

fail('Unknown action', 404);
