<?php
/* =============================================================================
   /api/billing.php - FP billing bridge to Medisoft's invoice lines
   -----------------------------------------------------------------------------
   Items come in three kinds:
     med        - Tarification > MEDICAMENTS (products.prod_id), flat
                  unit_price, orders.type = 'med', products.qtty decremented,
                  plus a posologies row (dose / duration) and an encounters
                  row, as the host's order_drugs.php does.
     act        - Tarification > ACTS MEDICAL (acts.act_id), priced per
                  insurance column (ta/tb/tc/td/te), orders.type = acts.type
     consumable - Tarification > CONSUMABLES (consommables.id), flat
                  unit_price, orders.type = 'consommable', and the host stock
                  (consommables.qtty) is decremented - the same thing the
                  Medisoft consultation screen does (Orders.php insertOrder).

   GET  ?view=suggest&patient_id=..|upid=..&method=<matrix key>&consult_type=..&date=YYYY-MM-DD
        -> insurance, the items fp_method_acts proposes (both kinds), and
           what is already on the bill for that date.
   GET  ?view=search&patient_id=..|upid=..&q=..&kind=act|consumable|all
        -> any item from the tarification, priced for this patient.
   POST {patient_id|upid, date, action:'delete', order_id, dry?}
        -> takes one line back off the invoice: orders.deleted = 1 (soft, as the
           host does it), stock returned for consumables and drugs, logged in
           fp_billed_acts with outcome 'deleted'. PF-service lines only.
   POST {patient_id|upid, date, items:[{kind, id, quantity, source}]}
        (legacy: acts:[{act_id, quantity, source}])
        -> one `orders` line per item. Dedupe per client + item + type + date:
           a soft-deleted line is restored, a live line is updated (for a
           consumable the stock is adjusted by the quantity delta), otherwise
           inserted. Every line is logged in fp_billed_acts.

   `orders` (and consommables.qtty for consumables) are the only host tables
   this module writes; only here, only on an explicit "Confirm & bill".
   ============================================================================= */
require __DIR__ . '/config.php';

/* FP_SERVICE_ID comes from api/site-constants.php (one definition, checked
   against the seeded base by db/selftest.php). */

/* Insurance id -> acts price column. Mirrors app/models/Consult.php
   getPriceColumn(). Keep the two in step. */
/* Price columns and the patient's insurance now live in api/config.php
   (fp_insurance_for_patient / FP_PRICE_COLUMN_MAP) so billing, labs, the
   overview drawer and the printed form can never drift apart. */

/* The matrix -> canonical map lives in config.php (required above), shared by
   this file, consultations.php and clients.php. It used to be declared here as
   well: once config.php gained the canonical copy, the second `const` raised
   "Constant FP_MATRIX_TO_METHOD already defined" - a WARNING, printed before
   the JSON, which turned every billing response into an unparseable body. That
   is the whole reason the map was consolidated; keeping a private copy here
   defeats it. Use fp_canonical_method() when a null-for-unknown answer is
   wanted. */

function fp_kind(mixed $k): string { return in_array($k, ['consumable', 'med'], true) ? $k : 'act'; }

/* patient_id, else upid (upid_patients / PID-<n> fallback) - the same
   resolution consultations.php applies on save */
function fp_resolve_patient(PDO $pdo, mixed $patientId, mixed $upid): int {
    $id = (int)$patientId;
    $upid = trim((string)$upid);
    if ($id <= 0 && $upid !== '') {
        $st = $pdo->prepare("SELECT patient_id FROM upid_patients WHERE upid = ? LIMIT 1");
        $st->execute([$upid]);
        $id = (int)$st->fetchColumn();
        if ($id <= 0 && preg_match('/^PID-(\d+)$/', $upid, $m)) $id = (int)$m[1];
    }
    if ($id <= 0) json_error('patient_id or upid required - open the consultation from the worklist or triage so it carries the Medisoft patient', 422);
    return $id;
}

function fp_patient_insurance(PDO $pdo, int $patientId): array {
    $st = $pdo->prepare("SELECT patient_id FROM patients WHERE patient_id = ? LIMIT 1");
    $st->execute([$patientId]);
    if (!$st->fetchColumn()) json_error("Patient $patientId not found in the register", 404);
    $insu = fp_insurance_for_patient($pdo, $patientId);
    $insu['label'] = fp_insurance_label($insu);
    return $insu;
}

/* One item from the host tarification, priced for this patient, or null */
function fp_item(PDO $pdo, string $kind, int $id, string $col): ?array {
    if ($kind === 'consumable') {
        $st = $pdo->prepare("SELECT id, name_consommable, unit_price, qtty, insured, type FROM consommables WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $c = $st->fetch();
        if (!$c) return null;
        return ['kind' => 'consumable', 'id' => (int)$c['id'], 'label' => (string)$c['name_consommable'],
                'type' => 'consommable', 'insured' => (int)$c['insured'],
                'price' => (float)$c['unit_price'], 'stock' => (int)$c['qtty']];
    }
    if ($kind === 'med') {
        $st = $pdo->prepare("SELECT prod_id, description, full_desc, unit_price, qtty, insured FROM products WHERE prod_id = ? LIMIT 1");
        $st->execute([$id]);
        $p = $st->fetch();
        if (!$p) return null;
        return ['kind' => 'med', 'id' => (int)$p['prod_id'], 'label' => (string)$p['description'],
                'detail' => (string)($p['full_desc'] ?? ''), 'type' => 'med', 'insured' => (int)$p['insured'],
                'price' => (float)$p['unit_price'], 'stock' => (int)$p['qtty']];
    }
    $st = $pdo->prepare("SELECT act_id, act, type, insured, $col AS price FROM acts WHERE act_id = ? LIMIT 1");
    $st->execute([$id]);
    $a = $st->fetch();
    if (!$a) return null;
    return ['kind' => 'act', 'id' => (int)$a['act_id'], 'label' => (string)$a['act'], 'type' => (string)$a['type'],
            'insured' => (int)$a['insured'], 'price' => (float)$a['price'], 'stock' => null];
}

/* Lines already on the bill for this patient and date: acts (any act type)
   and consumables, keyed "kind:id". Drugs are not FP's business. */
function fp_existing_lines(PDO $pdo, int $patientId, string $date): array {
    $out = [];
    $st = $pdo->prepare(
        "SELECT o.order_id, o.item, o.quantity, o.unityp, o.type, o.service, a.act AS label
         FROM orders o JOIN acts a ON a.act_id = o.item AND a.type = o.type
         WHERE o.client_id = ? AND o.date = ? AND o.deleted = 0");
    $st->execute([$patientId, $date]);
    foreach ($st->fetchAll() as $r) $out['act:' . (int)$r['item']] = $r + ['kind' => 'act'];
    $st = $pdo->prepare(
        "SELECT o.order_id, o.item, o.quantity, o.unityp, o.type, o.service, c.name_consommable AS label
         FROM orders o JOIN consommables c ON c.id = o.item
         WHERE o.client_id = ? AND o.date = ? AND o.type = 'consommable' AND o.deleted = 0");
    $st->execute([$patientId, $date]);
    foreach ($st->fetchAll() as $r) $out['consumable:' . (int)$r['item']] = $r + ['kind' => 'consumable'];
    $st = $pdo->prepare(
        "SELECT o.order_id, o.item, o.quantity, o.unityp, o.type, o.service, p.description AS label, ps.posologie, ps.duration
         FROM orders o JOIN products p ON p.prod_id = o.item
         LEFT JOIN posologies ps ON ps.order_id = o.order_id
         WHERE o.client_id = ? AND o.date = ? AND o.type = 'med' AND o.deleted = 0");
    $st->execute([$patientId, $date]);
    foreach ($st->fetchAll() as $r) $out['med:' . (int)$r['item']] = $r + ['kind' => 'med'];
    return $out;
}

function fp_line_out(array $e): array {
    /* canDelete: FP may take back only what FP put there. A line billed by OPD
       or antenatal care on the same day shows on this panel too - removing it
       from here would be this module reaching into another department's
       invoice, so the button is not offered for it. */
    $service = isset($e['service']) ? (int)$e['service'] : 0;
    return ['orderId' => (int)$e['order_id'], 'kind' => $e['kind'], 'id' => (int)$e['item'], 'label' => (string)$e['label'],
            'type' => (string)$e['type'], 'quantity' => (int)$e['quantity'], 'unitPrice' => (float)$e['unityp'],
            'service' => $service, 'canDelete' => $service === FP_SERVICE_ID,
            'posology' => (string)($e['posologie'] ?? ''), 'duration' => (string)($e['duration'] ?? '')];
}

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/* ============================== GET ======================================= */
if ($method === 'GET') {
    $view = $_GET['view'] ?? 'suggest';
    $patientId = fp_resolve_patient($pdo, $_GET['patient_id'] ?? 0, $_GET['upid'] ?? '');
    $insu = fp_patient_insurance($pdo, $patientId);
    $col  = $insu['priceColumn'];

    if ($view === 'search') {
        $q = '%' . trim((string)($_GET['q'] ?? '')) . '%';
        $kind = (string)($_GET['kind'] ?? 'all');
        $items = [];
        if ($kind !== 'consumable') {
            $st = $pdo->prepare("SELECT act_id, act, type, insured, $col AS price FROM acts WHERE act LIKE ? ORDER BY act ASC LIMIT 15");
            $st->execute([$q]);
            foreach ($st->fetchAll() as $a) {
                $items[] = ['kind' => 'act', 'id' => (int)$a['act_id'], 'label' => (string)$a['act'], 'type' => (string)$a['type'],
                            'insured' => (int)$a['insured'], 'price' => (float)$a['price'], 'stock' => null];
            }
        }
        if ($kind !== 'act') {
            /* Also match `code`: the consultation form's column is literally
               "Item code", every row in consommables has one (UNSPSC-style,
               e.g. 42152508ICB001), and a nurse reading one off a box should be
               able to type it. `full_desc` is deliberately NOT searched or
               returned - on this database it holds the placeholder "no comment"
               for all 36 rows, so it would be noise in the list and a lie in a
               "UOM" box. */
            $st = $pdo->prepare("SELECT id, name_consommable, code, unit_price, qtty, insured, type FROM consommables WHERE name_consommable LIKE ? OR code LIKE ? ORDER BY name_consommable ASC LIMIT 15");
            $st->execute([$q, $q]);
            foreach ($st->fetchAll() as $c) {
                $items[] = ['kind' => 'consumable', 'id' => (int)$c['id'], 'label' => (string)$c['name_consommable'], 'type' => 'consommable',
                            'code' => (string)$c['code'], 'category' => (string)$c['type'],
                            'insured' => (int)$c['insured'], 'price' => (float)$c['unit_price'], 'stock' => (int)$c['qtty']];
            }
        }
        if ($kind === 'med' || $kind === 'all') {
            $st = $pdo->prepare("SELECT prod_id, description, full_desc, unit_price, qtty, insured FROM products WHERE description LIKE ? OR full_desc LIKE ? ORDER BY description ASC LIMIT 15");
            $st->execute([$q, $q]);
            foreach ($st->fetchAll() as $p) {
                $items[] = ['kind' => 'med', 'id' => (int)$p['prod_id'], 'label' => (string)$p['description'], 'detail' => (string)($p['full_desc'] ?? ''),
                            'type' => 'med', 'insured' => (int)$p['insured'], 'price' => (float)$p['unit_price'], 'stock' => (int)$p['qtty']];
            }
        }
        json_ok(['insurance' => $insu, 'items' => $items]);
    }

    if ($view !== 'suggest') json_error('Unknown view');

    $date = date_param('date', date('Y-m-d'));
    $matrix = trim((string)($_GET['method'] ?? ''));
    $chosenKey = FP_MATRIX_TO_METHOD[$matrix] ?? ($matrix !== '' ? $matrix : null);
    $consultType = trim((string)($_GET['consult_type'] ?? ''));
    /* A method picked before the consultation type is the common case: treat
       "no type yet" as a new initiation so the insertion act appears at once. */
    $typeAssumed = false;
    if ($consultType === '' && $matrix !== '') { $consultType = 'New initiation'; $typeAssumed = true; }

    $st = $pdo->prepare("SELECT current_method, current_method_label FROM fp_enrollments WHERE patient_id = ? LIMIT 1");
    $st->execute([$patientId]);
    $enr = $st->fetch() ?: ['current_method' => null, 'current_method_label' => null];
    $prevKey = $enr['current_method'] ?: null;

    $rules = $pdo->query(
        "SELECT m.id, m.role, m.item_kind, m.matrix_key, m.method_key, m.consult_type, m.act_id, m.default_qty,
                m.auto_select, m.sort_order, m.note,
                CASE m.item_kind WHEN 'consumable' THEN c.name_consommable WHEN 'med' THEN p.description ELSE a.act END AS label,
                CASE m.item_kind WHEN 'consumable' THEN 'consommable' WHEN 'med' THEN 'med' ELSE a.type END AS type,
                CASE m.item_kind WHEN 'consumable' THEN c.insured WHEN 'med' THEN p.insured ELSE a.insured END AS insured,
                CASE m.item_kind WHEN 'consumable' THEN c.unit_price WHEN 'med' THEN p.unit_price ELSE a.$col END AS price,
                COALESCE(c.qtty, p.qtty) AS stock
         FROM fp_method_acts m
         LEFT JOIN acts a ON a.act_id = m.act_id AND m.item_kind = 'act'
         LEFT JOIN consommables c ON c.id = m.act_id AND m.item_kind = 'consumable'
         LEFT JOIN products p ON p.prod_id = m.act_id AND m.item_kind = 'med'
         WHERE m.active = 1 ORDER BY m.sort_order, label")->fetchAll();

    $typeOk = fn ($r) => $r['consult_type'] === null || $r['consult_type'] === '' || $r['consult_type'] === $consultType;
    $suggested = [];
    foreach ($rules as $r) {
        if ($r['label'] === null) continue;            /* item deleted from the tarification */
        if (!$typeOk($r)) continue;
        $hit = false; $why = '';
        if ($r['role'] === 'chosen') {
            if ($matrix !== '' && $r['matrix_key'] !== null && $r['matrix_key'] === $matrix) { $hit = true; $why = 'chosen method'; }
            elseif ($chosenKey !== null && $r['matrix_key'] === null && $r['method_key'] === $chosenKey) { $hit = true; $why = 'chosen method'; }
            if ($hit && $typeAssumed && $r['item_kind'] === 'act') $why .= ' (assuming a new initiation - set the consultation type to refine)';
        } elseif ($r['role'] === 'type') {
            if ($typeAssumed) continue;
            if ($consultType !== '' && $r['consult_type'] === $consultType) { $hit = true; $why = 'consultation type'; }
        } elseif ($r['role'] === 'previous') {
            if ($prevKey !== null && $r['method_key'] === $prevKey) { $hit = true; $why = 'current method: ' . ($enr['current_method_label'] ?: $prevKey); }
        }
        if (!$hit) continue;
        $kind = fp_kind($r['item_kind']);
        $key = $kind . ':' . (int)$r['act_id'];
        if (isset($suggested[$key])) { $suggested[$key]['autoSelect'] = $suggested[$key]['autoSelect'] || (bool)$r['auto_select']; continue; }
        $suggested[$key] = [
            'kind' => $kind, 'id' => (int)$r['act_id'], 'label' => (string)$r['label'], 'type' => (string)$r['type'],
            'insured' => (int)$r['insured'], 'price' => (float)$r['price'], 'stock' => $r['stock'] !== null ? (int)$r['stock'] : null,
            'quantity' => (int)$r['default_qty'], 'autoSelect' => (bool)$r['auto_select'],
            'reason' => $why . ($r['note'] ? ' - ' . $r['note'] : ''),
        ];
    }

    $existing = fp_existing_lines($pdo, $patientId, $date);
    foreach ($suggested as $key => &$s) {
        $s['billed'] = isset($existing[$key]) ? ['orderId' => (int)$existing[$key]['order_id'], 'quantity' => (int)$existing[$key]['quantity'], 'unitPrice' => (float)$existing[$key]['unityp']] : null;
    }
    unset($s);

    json_ok([
        'patientId' => $patientId, 'date' => $date, 'insurance' => $insu,
        'currentMethod' => $prevKey ? ['key' => $prevKey, 'label' => $enr['current_method_label']] : null,
        'consultTypeAssumed' => $typeAssumed,
        'suggested' => array_values($suggested),
        'billedToday' => array_values(array_map('fp_line_out', $existing)),
    ]);
}

/* ============================== POST ====================================== */
if ($method !== 'POST') json_error('Method not allowed', 405);

$b = request_body();
$patientId = fp_resolve_patient($pdo, $b['patient_id'] ?? 0, $b['upid'] ?? '');
$date = (string)($b['date'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) json_error('Bad date format, expected YYYY-MM-DD');
$consultationId = !empty($b['consultation_id']) ? (int)$b['consultation_id'] : null;

/* ---------------------------- DELETE A LINE -------------------------------
   Takes a line back OFF today's invoice - the nurse billed something that was
   not done, or billed it twice.

   SOFT delete, exactly as the host does it (app/models/Orders.php): the row
   stays, `deleted = 1` and `deleted_at = NOW()`. Nothing is destroyed, the
   line simply stops counting, and billing the same item again RESTORES this
   very row (the 'restored' branch below) instead of making a second one.

   Stock is given back for consumables and drugs, because confirming took it
   away. Acts have no stock.

   Receipts and hospitals rows are deliberately NOT touched, mirroring the
   host's own delete. A receipt is a record of money that changed hands; if
   the patient paid, marking it deleted here would erase that. The restore
   path un-deletes them defensively because the HOST may have deleted them,
   which is not the same thing as FP deciding to.

   Refused unless the line belongs to the PF service. FP writes only its own
   lines and must not reach into another department's invoice.
   ------------------------------------------------------------------------- */
if (($b['action'] ?? '') === 'delete') {
    $orderId = (int)($b['order_id'] ?? 0);
    $dry = !empty($b['dry']);
    if ($orderId <= 0) json_error('order_id is required');

    $st = $pdo->prepare(
        "SELECT o.order_id, o.client_id, o.item, o.type, o.quantity, o.unityp, o.service, o.date, o.deleted,
                COALESCE(s.service, CONCAT('service #', o.service)) AS service_name
         FROM orders o LEFT JOIN services s ON s.id = o.service
         WHERE o.order_id = ? LIMIT 1");
    $st->execute([$orderId]);
    $line = $st->fetch();

    if (!$line)                                   json_error('That invoice line no longer exists', 404);
    if ((int)$line['client_id'] !== $patientId)   json_error('That line belongs to another client', 403);
    if ((int)$line['deleted'] === 1)              json_error('That line is already off the invoice', 409);
    if ((int)$line['service'] !== FP_SERVICE_ID)
        json_error('That line was billed by ' . $line['service_name'] . ', not by Family Planning - remove it there', 403);

    $kind = $line['type'] === 'consommable' ? 'consumable' : ($line['type'] === 'med' ? 'med' : 'act');
    $qty  = (int)$line['quantity'];
    $itemId = (int)$line['item'];
    $label = fp_item($pdo, $kind, $itemId, fp_patient_insurance($pdo, $patientId)['priceColumn'])['label'] ?? ('#' . $itemId);

    if ($dry) {
        json_ok(['dryRun' => true, 'orderId' => $orderId, 'kind' => $kind, 'label' => $label,
                 'quantity' => $qty, 'unitPrice' => (float)$line['unityp'], 'date' => (string)$line['date'],
                 'wouldRestoreStock' => $kind !== 'act' ? $qty : 0,
                 'note' => 'Nothing was written. Re-send without dry to remove the line.']);
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE orders SET deleted = 1, deleted_at = NOW() WHERE order_id = ? AND deleted = 0")
            ->execute([$orderId]);
        if ($kind === 'consumable') $pdo->prepare("UPDATE consommables SET qtty = qtty + ? WHERE id = ?")->execute([$qty, $itemId]);
        if ($kind === 'med')        $pdo->prepare("UPDATE products     SET qtty = qtty + ? WHERE prod_id = ?")->execute([$qty, $itemId]);

        $pdo->prepare(
            "INSERT INTO fp_billed_acts
               (patient_id, consultation_id, order_id, item_kind, act_id, act_label, quantity, unit_price,
                price_column, insurance_id, bill_date, source, outcome, billed_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'deleted',?)"
        )->execute([$patientId, $consultationId, $orderId, $kind, $itemId, $label, $qty, (float)$line['unityp'],
                    '--', fp_patient_insurance($pdo, $patientId)['id'], (string)$line['date'], 'manual',
                    current_provider_id()]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Could not remove the line - nothing was changed: ' . $e->getMessage(), 500);
    }

    json_ok(['removed' => true, 'orderId' => $orderId, 'kind' => $kind, 'label' => $label,
             'quantity' => $qty, 'stockReturned' => $kind !== 'act' ? $qty : 0]);
}

$items = $b['items'] ?? null;
if (!is_array($items)) {   /* legacy shape */
    $items = array_map(fn ($a) => ['kind' => 'act', 'id' => $a['act_id'] ?? 0, 'quantity' => $a['quantity'] ?? 1, 'source' => $a['source'] ?? 'suggested'], (array)($b['acts'] ?? []));
}
if (!$items) json_error('No items selected');
if (count($items) > 40) json_error('Too many items in one confirmation');

$insu = fp_patient_insurance($pdo, $patientId);
$col  = $insu['priceColumn'];
$userId = current_provider_id();
$period = date('F-Y', strtotime($date));
$now = date('Y-m-d H:i:s');

$findLine = $pdo->prepare("SELECT order_id, deleted, quantity FROM orders WHERE client_id = ? AND item = ? AND type = ? AND date = ? LIMIT 1");
$restore  = $pdo->prepare("UPDATE orders SET deleted = 0, quantity = ?, unityp = ?, insured = ?, status = 'finished', period = ?, time = ?, user = ? WHERE order_id = ?");
$restoreReceipts  = $pdo->prepare("UPDATE receipts  SET deleted = 0 WHERE order_id = ?");
$restoreHospitals = $pdo->prepare("UPDATE hospitals SET deleted = 0 WHERE order_id = ?");
$update   = $pdo->prepare("UPDATE orders SET quantity = ?, unityp = ?, status = 'finished', insured = ?, period = ?, time = ?, user = ? WHERE order_id = ?");
$insert   = $pdo->prepare(
    "INSERT INTO orders (client_id, item, type, quantity, unityp, service, period, time, date, status, insured, user)
     VALUES (?,?,?,?,?,?,?,?,?,'finished',?,?)");
$stockAdj = $pdo->prepare("UPDATE consommables SET qtty = GREATEST(0, qtty - ?) WHERE id = ?");
$medStockAdj = $pdo->prepare("UPDATE products SET qtty = GREATEST(0, qtty - ?) WHERE prod_id = ?");
/* the host writes a posologies row (+ an encounters row for RHIE) with every drug order */
$posoFind   = $pdo->prepare("SELECT id FROM posologies WHERE order_id = ? LIMIT 1");
$posoInsert = $pdo->prepare("INSERT INTO posologies (order_id, client_id, prod_id, item, posologie, duration, date) VALUES (?,?,?,?,?,?,?)");
$posoUpdate = $pdo->prepare("UPDATE posologies SET posologie = ?, duration = ? WHERE order_id = ?");
$encInsert  = $pdo->prepare("INSERT INTO encounters (encount_id, type, upid, item_id, client_id, date, rhie_status) VALUES (NULL, 'medication', ?, ?, ?, ?, 0)");
$upidSt = $pdo->prepare("SELECT upid FROM upid_patients WHERE patient_id = ? LIMIT 1");
$upidSt->execute([$patientId]);
$patientUpid = (string)($upidSt->fetchColumn() ?: '');
$log = $pdo->prepare(
    "INSERT INTO fp_billed_acts
       (patient_id, consultation_id, order_id, item_kind, act_id, act_label, quantity, unit_price, price_column,
        insurance_id, bill_date, source, outcome, billed_by)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

$results = []; $total = 0.0;
$pdo->beginTransaction();
try {
    $seen = [];
    foreach ($items as $it) {
        $kind = fp_kind($it['kind'] ?? 'act');
        $id = (int)($it['id'] ?? 0);
        $key = "$kind:$id";
        if ($id <= 0 || isset($seen[$key])) continue;
        $seen[$key] = true;
        $qty = max(1, min(999, (int)($it['quantity'] ?? 1)));
        $source = ($it['source'] ?? 'suggested') === 'manual' ? 'manual' : 'suggested';
        $posology = trim((string)($it['posology'] ?? ''));
        $duration = trim((string)($it['duration'] ?? ''));

        $item = fp_item($pdo, $kind, $id, $col);
        if (!$item) throw new RuntimeException(ucfirst($kind) . " #$id is not in the tarification");
        $price = $item['price'];
        $insured = (string)$item['insured'];
        $orderType = $item['type'];

        $findLine->execute([$patientId, $id, $orderType, $date]);
        $existing = $findLine->fetch();
        if ($existing && (int)$existing['deleted'] === 1) {
            $orderId = (int)$existing['order_id'];
            $restore->execute([$qty, $price, $insured, $period, $now, $userId, $orderId]);
            try { $restoreReceipts->execute([$orderId]); }  catch (PDOException $e) { /* table optional */ }
            try { $restoreHospitals->execute([$orderId]); } catch (PDOException $e) { /* table optional */ }
            if ($kind === 'consumable') $stockAdj->execute([$qty, $id]);
            if ($kind === 'med') $medStockAdj->execute([$qty, $id]);
            $outcome = 'restored';
        } elseif ($existing) {
            $orderId = (int)$existing['order_id'];
            $update->execute([$qty, $price, $insured, $period, $now, $userId, $orderId]);
            if ($kind === 'consumable') $stockAdj->execute([$qty - (int)$existing['quantity'], $id]);
            if ($kind === 'med') $medStockAdj->execute([$qty - (int)$existing['quantity'], $id]);
            $outcome = 'updated';
        } else {
            $insert->execute([$patientId, $id, $orderType, $qty, $price, FP_SERVICE_ID, $period, $now, $date, $insured, $userId]);
            $orderId = (int)$pdo->lastInsertId();
            if ($kind === 'consumable') $stockAdj->execute([$qty, $id]);
            if ($kind === 'med') {
                $medStockAdj->execute([$qty, $id]);
                try { $encInsert->execute([$patientUpid, $orderId, $patientId, $date]); } catch (PDOException $e) { /* encounters optional */ }
            }
            $outcome = 'created';
        }
        if ($kind === 'med') {
            try {
                $posoFind->execute([$orderId]);
                if ($posoFind->fetchColumn()) $posoUpdate->execute([$posology, $duration, $orderId]);
                else $posoInsert->execute([$orderId, $patientId, $id, $item['label'], $posology, $duration, $date]);
            } catch (PDOException $e) { /* posologies optional */ }
        }
        /* a lab request must land on the lab's pending list
           (laboratory/reporting: type='laboratoire' AND done=0 AND discharge=0) */
        if ($orderType === 'laboratoire' && $outcome !== 'updated') {
            try { $pdo->prepare("UPDATE orders SET done = 0, discharge = 0 WHERE order_id = ?")->execute([$orderId]); }
            catch (PDOException $e) { /* columns optional on older hosts */ }
        }
        $log->execute([$patientId, $consultationId, $orderId, $kind, $id, $item['label'], $qty, $price,
                       $kind === 'act' ? $col : '--', $insu['id'], $date, $source, $outcome, $userId]);
        $total += $qty * $price;
        $results[] = ['kind' => $kind, 'id' => $id, 'label' => $item['label'], 'type' => $orderType, 'quantity' => $qty, 'posology' => $posology, 'duration' => $duration,
                      'unitPrice' => $price, 'lineTotal' => $qty * $price, 'orderId' => $orderId, 'outcome' => $outcome];
    }
    if (!$results) throw new RuntimeException('No valid items to bill');
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    json_error('Billing failed - nothing was written: ' . $e->getMessage(), 500);
}

json_ok(['patientId' => $patientId, 'date' => $date, 'insurance' => $insu, 'lines' => $results, 'total' => $total, 'count' => count($results)]);
