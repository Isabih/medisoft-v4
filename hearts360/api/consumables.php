<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

/** Quote a SQL identifier that has already been validated from schema metadata. */
function cons_qid(string $name): string
{
    return '`' . str_replace('`', '``', $name) . '`';
}

/** Return first available column from candidates, or null. */
function cons_pick_col(array $cols, array $candidates): ?string
{
    foreach ($candidates as $c) {
        if (in_array($c, $cols, true)) {
            return $c;
        }
    }
    return null;
}

/** Normalize text for accent-insensitive, punctuation-tolerant matching. */
function cons_norm(string $value): string
{
    $value = trim(mb_strtolower($value, 'UTF-8'));
    if ($value === '') {
        return '';
    }

    $map = [
        'à'=>'a','á'=>'a','â'=>'a','ä'=>'a','ã'=>'a','å'=>'a',
        'ç'=>'c',
        'è'=>'e','é'=>'e','ê'=>'e','ë'=>'e',
        'ì'=>'i','í'=>'i','î'=>'i','ï'=>'i',
        'ñ'=>'n',
        'ò'=>'o','ó'=>'o','ô'=>'o','ö'=>'o','õ'=>'o',
        'ù'=>'u','ú'=>'u','û'=>'u','ü'=>'u',
        'ý'=>'y','ÿ'=>'y',
        'œ'=>'oe','æ'=>'ae',
    ];
    $value = strtr($value, $map);
    $value = preg_replace('/[^a-z0-9]+/u', ' ', $value) ?? $value;
    return trim($value);
}

/** Build search tokens with a few practical EN<->FR aliases used by nurses. */
function cons_query_tokens(string $query): array
{
    $base = array_values(array_filter(explode(' ', cons_norm($query))));
    if (!$base) {
        return [];
    }

    $aliases = [
        'syringe' => ['seringue', 'canule'],
        'needle' => ['aiguille', 'canule'],
        'swab' => ['compresse', 'alcool', 'cotton'],
        'alcohol' => ['alcool'],
        'strip' => ['bandelette'],
        'glucose' => ['glycemie', 'glycemique'],
        'lancet' => ['lancette'],
        'catheter' => ['cathetere', 'sonde'],
        'gauze' => ['compresse'],
        'bandage' => ['bande'],
    ];

    $expanded = [];
    foreach ($base as $token) {
        if (!in_array($token, $expanded, true)) {
            $expanded[] = $token;
        }
        foreach (($aliases[$token] ?? []) as $alt) {
            if (!in_array($alt, $expanded, true)) {
                $expanded[] = $alt;
            }
        }
    }

    return $expanded;
}

/**
 * Query matcher:
 * - accepts full-token matches when possible,
 * - but also allows partial success for multi-word nurse queries
 *   (e.g. "insulin syringe" should still match syringe items).
 */
function cons_matches_query(string $haystack, string $query): bool
{
    $hay = cons_norm($haystack);
    if ($hay === '') {
        return false;
    }

    $base = array_values(array_filter(explode(' ', cons_norm($query))));
    if (!$base) {
        return true;
    }

    $aliases = [
        'syringe' => ['seringue', 'canule'],
        'needle' => ['aiguille', 'canule'],
        'swab' => ['compresse', 'alcool', 'cotton'],
        'alcohol' => ['alcool'],
        'strip' => ['bandelette'],
        'glucose' => ['glycemie', 'glycemique'],
        'lancet' => ['lancette'],
        'catheter' => ['cathetere', 'sonde'],
        'gauze' => ['compresse'],
        'bandage' => ['bande'],
    ];

    $matched = 0;
    foreach ($base as $token) {
        if (strpos($hay, $token) !== false) {
            $matched++;
            continue;
        }
        $ok = false;
        foreach (($aliases[$token] ?? []) as $alt) {
            if (strpos($hay, $alt) !== false) {
                $ok = true;
                break;
            }
        }
        if ($ok) {
            $matched++;
        }
    }

    if ($matched === count($base)) {
        return true;
    }

    // Partial-match fallback for broader nurse queries.
    if (count($base) >= 2 && $matched >= 1) {
        return true;
    }

    return false;
}

/**
 * Detect Medisoft consumables catalog table/columns at runtime.
 * Some deployments use consommables/name_consommable, others use
 * consumables/name_consumable (or similar naming variants).
 */
function cons_medisoft_catalog_meta(PDO $pdo): array
{
    static $meta = null;
    if (is_array($meta)) {
        return $meta;
    }

    $table = null;
    $columns = [];
    foreach (['consommables', 'consumables'] as $candidateTable) {
        $stmt = $pdo->prepare("SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = :t");
        $stmt->execute(['db' => MEDISOFT_DB, 't' => $candidateTable]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if ($rows) {
            $table = $candidateTable;
            $columns = array_map('strval', $rows);
            break;
        }
    }

    if (!$table) {
        json_error('Medisoft consumables catalog table not found', 500);
    }

    $idCol = cons_pick_col($columns, ['id', 'cons_id', 'consumable_id']);
    $nameCol = cons_pick_col($columns, ['name_consommable', 'name_consumable', 'description', 'name']);
    $codeCol = cons_pick_col($columns, ['code', 'item_code', 'cons_code']);
    $fullDescCol = cons_pick_col($columns, ['full_desc', 'full_description', 'description']);
    $typeCol = cons_pick_col($columns, ['type', 'category']);
    $stockCol = cons_pick_col($columns, ['qtty', 'qty', 'quantity', 'on_hand']);
    $insuredCol = cons_pick_col($columns, ['insured']);
    $priceCol = cons_pick_col($columns, ['unit_price', 'price', 'unityp']);
    $unitCol = cons_pick_col($columns, ['unit', 'unite']);

    if (!$idCol || !$nameCol) {
        json_error('Medisoft consumables schema missing required id/name columns', 500);
    }

    $meta = [
        'table' => $table,
        'id_col' => $idCol,
        'name_col' => $nameCol,
        'code_col' => $codeCol,
        'full_desc_col' => $fullDescCol,
        'type_col' => $typeCol,
        'stock_col' => $stockCol,
        'insured_col' => $insuredCol,
        'price_col' => $priceCol,
        'unit_col' => $unitCol,
    ];

    return $meta;
}

/** Resolve Medisoft order user; never return empty. */
function cons_resolve_order_user(PDO $pdo): string
{
    require_once __DIR__ . '/../includes/ncd_orders_bridge.php';

    $uid = resolve_medisoft_user_id($pdo);
    if ($uid > 0) {
        return (string) $uid;
    }

    // Last-resort fallback accepted by this Medisoft instance for integration writes.
    return 'HEARTS360';
}

/** Resolve/create the patient's current encounter (latest non-voided, prefer open/draft). */
function cons_ensure_encounter(PDO $pdo, int $patientId, $given): int
{
    if (!empty($given) && is_numeric($given)) {
        $ok = $pdo->prepare('SELECT id FROM ncd_encounters WHERE id = :id AND voided_at IS NULL LIMIT 1');
        $ok->execute(['id' => $given]);
        if ($ok->fetchColumn()) { return (int) $given; }
    }
    $open = $pdo->prepare("SELECT id FROM ncd_encounters WHERE patient_id = :p AND voided_at IS NULL ORDER BY (status IN ('draft','open')) DESC, encounter_date DESC, id DESC LIMIT 1");
    $open->execute(['p' => $patientId]);
    $eid = $open->fetchColumn();
    if ($eid) { return (int) $eid; }
    $pdo->prepare("INSERT INTO ncd_encounters (patient_id, facility_id, clinician_id, encounter_type, status, encounter_date, created_at, updated_at)
        VALUES (:p, :f, :c, 'ncd_followup', 'open', NOW(), NOW(), NOW())")
        ->execute(['p' => $patientId, 'f' => current_facility_id(), 'c' => current_user_id()]);
    return (int) $pdo->lastInsertId();
}

/** Current ledger balance for a consumable. */
function cons_on_hand(PDO $pdo, int $consumableId): float
{
    $s = $pdo->prepare('SELECT COALESCE(SUM(quantity_change),0) FROM ncd_consumable_stock WHERE consumable_id = :c');
    $s->execute(['c' => $consumableId]);
    return (float) $s->fetchColumn();
}

/** Ensure encounter_consumables has medisoft_order_id link column. */
function cons_ensure_medisoft_link_col(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $c = $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='ncd_encounter_consumables' AND column_name='medisoft_order_id'")->fetchColumn();
        if (!$c) {
            $pdo->exec("ALTER TABLE ncd_encounter_consumables ADD COLUMN medisoft_order_id INT NULL AFTER note");
        }
    } catch (Throwable $e) {}
}

/** Ensure local consumable catalog has Medisoft mapping columns. */
function cons_ensure_catalog_mapping_cols(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $hasMsId = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='ncd_consumable_catalog' AND column_name='consommable_id'")->fetchColumn();
        if (!$hasMsId) {
            $pdo->exec("ALTER TABLE ncd_consumable_catalog ADD COLUMN consommable_id INT NULL");
        }
        $hasMap = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='ncd_consumable_catalog' AND column_name='medisoft_mapping'")->fetchColumn();
        if (!$hasMap) {
            $pdo->exec("ALTER TABLE ncd_consumable_catalog ADD COLUMN medisoft_mapping VARCHAR(10) DEFAULT 'No'");
        }
    } catch (Throwable $e) {}
}

function cons_clean_category(?string $value): string
{
    $v = cons_norm((string) $value);
    if ($v === '') return 'general';
    if (strpos($v, 'inject') !== false) return 'injection';
    if (strpos($v, 'reagent') !== false) return 'reagent';
    if (strpos($v, 'sampl') !== false) return 'sampling';
    return preg_match('/^[a-z_]+$/', str_replace(' ', '_', $v)) ? str_replace(' ', '_', $v) : 'general';
}

function cons_unique_code(PDO $pdo, string $candidate, int $medisoftId): ?string
{
    $candidate = strtoupper(trim($candidate));
    if ($candidate === '') return null;
    $check = $pdo->prepare('SELECT id FROM ncd_consumable_catalog WHERE code = :c LIMIT 1');
    $check->execute(['c' => $candidate]);
    if (!$check->fetchColumn()) {
        return $candidate;
    }
    $fallback = substr($candidate, 0, 48) . '-' . $medisoftId;
    $check->execute(['c' => $fallback]);
    return $check->fetchColumn() ? null : $fallback;
}

/** Map one Medisoft consumable to a local consumable_catalog row. */
function cons_resolve_local_catalog(PDO $pdo, int $medisoftId, array $medisoftRow): int
{
    cons_ensure_catalog_mapping_cols($pdo);

    $mapped = $pdo->prepare('SELECT id FROM ncd_consumable_catalog WHERE consommable_id = :mid LIMIT 1');
    $mapped->execute(['mid' => $medisoftId]);
    $existingId = (int) ($mapped->fetchColumn() ?: 0);
    if ($existingId > 0) {
        return $existingId;
    }

    $name = trim((string) ($medisoftRow['consumable_name'] ?? ''));
    $code = trim((string) ($medisoftRow['code'] ?? ''));
    $unit = trim((string) ($medisoftRow['unit'] ?? ''));
    $category = cons_clean_category((string) ($medisoftRow['category'] ?? 'general'));

    if ($name !== '') {
        $byName = $pdo->prepare('SELECT id, unit, category FROM ncd_consumable_catalog WHERE LOWER(name) = LOWER(:n) LIMIT 1');
        $byName->execute(['n' => $name]);
        $row = $byName->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($row) {
            $pdo->prepare('UPDATE ncd_consumable_catalog
                              SET consommable_id = :mid,
                                  medisoft_mapping = "Yes",
                                  unit = CASE WHEN COALESCE(unit, "") = "" AND :unit <> "" THEN :unit ELSE unit END,
                                  category = CASE WHEN COALESCE(category, "") IN ("", "general") AND :cat <> "" THEN :cat ELSE category END,
                                  updated_at = NOW()
                            WHERE id = :id')
                ->execute(['mid' => $medisoftId, 'unit' => $unit, 'cat' => $category, 'id' => (int) $row['id']]);
            return (int) $row['id'];
        }
    }

    if ($code !== '') {
        $byCode = $pdo->prepare('SELECT id FROM ncd_consumable_catalog WHERE code = :c LIMIT 1');
        $byCode->execute(['c' => strtoupper($code)]);
        $rowId = (int) ($byCode->fetchColumn() ?: 0);
        if ($rowId > 0) {
            $pdo->prepare('UPDATE ncd_consumable_catalog SET consommable_id = :mid, medisoft_mapping = "Yes", updated_at = NOW() WHERE id = :id')
                ->execute(['mid' => $medisoftId, 'id' => $rowId]);
            return $rowId;
        }
    }

    $localCode = cons_unique_code($pdo, $code, $medisoftId);
    $ins = $pdo->prepare('INSERT INTO ncd_consumable_catalog (code, name, unit, default_qty, reorder_level, is_active, category, consommable_id, medisoft_mapping, created_at, updated_at)
                          VALUES (:code, :name, :unit, 1, NULL, 1, :category, :mid, "Yes", NOW(), NOW())');
    $ins->execute([
        'code' => $localCode,
        'name' => $name !== '' ? $name : ('Consumable ' . $medisoftId),
        'unit' => $unit !== '' ? $unit : null,
        'category' => $category,
        'mid' => $medisoftId,
    ]);
    return (int) $pdo->lastInsertId();
}

/**
 * Medication-related consumables.
 *   GET  consumables.php                         -> catalog + live stock + status
 *   GET  consumables.php?patient_id|encounter_id -> consumables recorded this visit
 *   POST consumables.php { patient_id|patient_code, encounter_id?, consumable_id, quantity, note? }
 *   DELETE consumables.php?id=ID                 -> void a usage record (restores stock)
 */
safe_endpoint(function (): void {
    $method = $_SERVER['REQUEST_METHOD'];
    $meta = cons_medisoft_catalog_meta(db());
    $msTable = cons_qid($meta['table']);
    $msIdCol = cons_qid($meta['id_col']);
    $msNameCol = cons_qid($meta['name_col']);
    $msCodeCol = $meta['code_col'] ? cons_qid($meta['code_col']) : null;
    $msFullDescCol = $meta['full_desc_col'] ? cons_qid($meta['full_desc_col']) : null;
    $msTypeCol = $meta['type_col'] ? cons_qid($meta['type_col']) : null;
    $msStockCol = $meta['stock_col'] ? cons_qid($meta['stock_col']) : null;
    $msInsuredCol = $meta['insured_col'] ? cons_qid($meta['insured_col']) : null;
    $msPriceCol = $meta['price_col'] ? cons_qid($meta['price_col']) : null;
    $msUnitCol = $meta['unit_col'] ? cons_qid($meta['unit_col']) : null;

    if ($method === 'GET') {
        $pid = query_param('patient_id');
        if (!$pid && query_param('patient_code')) {
            $pid = resolve_patient_id(['patient_code' => query_param('patient_code')]);
        }
        $given = query_param('encounter_id');

        if ($pid || $given) {
            // Consumables recorded for this patient's current encounter.
            $eid = null;
            if ($given && is_numeric($given)) {
                $eid = (int) $given;
            } elseif ($pid) {
                $row = run_select("SELECT id FROM ncd_encounters WHERE patient_id = :p AND voided_at IS NULL ORDER BY (status IN ('draft','open')) DESC, encounter_date DESC, id DESC LIMIT 1", ['p' => $pid]);
                $eid = isset($row[0]['id']) ? (int) $row[0]['id'] : null;
            }
            $rows = $eid ? run_select(
                'SELECT ec.*, cc.name AS consumable_name, cc.unit AS unit, cc.consommable_id AS medisoft_consumable_id
                   FROM ncd_encounter_consumables ec
                   JOIN ncd_consumable_catalog cc ON cc.id = ec.consumable_id
                  WHERE ec.encounter_id = :e AND ec.voided_at IS NULL
                  ORDER BY ec.created_at DESC', ['e' => $eid]
            ) : [];
            json_response(['ok' => true, 'encounter_id' => $eid, 'data' => $rows]);
        }

        $q = query_param('q', '');
        $sql = 'SELECT p.' . $msIdCol . ' AS consumable_id, ' . ($msCodeCol ? ('p.' . $msCodeCol) : 'NULL') . ' AS code, p.' . $msNameCol . ' AS consumable_name, ' . ($msUnitCol ? ('p.' . $msUnitCol) : '"unit"') . ' AS unit, 1 AS default_qty, 0 AS reorder_level, ' . ($msTypeCol ? ('p.' . $msTypeCol) : '"general"') . ' AS category,
                    ' . ($msFullDescCol ? ('p.' . $msFullDescCol) : 'NULL') . ' AS full_desc,
                    ' . ($msStockCol ? ('p.' . $msStockCol) : '0') . ' AS medisoft_stock, ' . ($msInsuredCol ? ('p.' . $msInsuredCol) : '1') . ' AS medisoft_insured,
                    "Yes" AS medisoft_mapping
               FROM ' . MEDISOFT_DB . '.' . $msTable . ' p';
        $params = [];
        $sql .= ' ORDER BY p.' . $msNameCol . ' LIMIT 500';
        
        $rows = run_select($sql, $params);
        if ($q !== '') {
            $rows = array_values(array_filter($rows, function (array $r) use ($q): bool {
                $hay = trim((string) (($r['consumable_name'] ?? '') . ' ' . ($r['code'] ?? '') . ' ' . ($r['full_desc'] ?? '') . ' ' . ($r['category'] ?? '')));
                return cons_matches_query($hay, $q);
            }));

            // If strict+partial matching still yields nothing, return a useful
            // fallback list from the Medisoft catalog instead of a dead-end.
            if (!$rows) {
                $rows = run_select(
                    'SELECT p.' . $msIdCol . ' AS consumable_id, ' . ($msCodeCol ? ('p.' . $msCodeCol) : 'NULL') . ' AS code, p.' . $msNameCol . ' AS consumable_name, ' . ($msUnitCol ? ('p.' . $msUnitCol) : '"unit"') . ' AS unit, 1 AS default_qty, 0 AS reorder_level, ' . ($msTypeCol ? ('p.' . $msTypeCol) : '"general"') . ' AS category,
                            ' . ($msStockCol ? ('p.' . $msStockCol) : '0') . ' AS medisoft_stock, ' . ($msInsuredCol ? ('p.' . $msInsuredCol) : '1') . ' AS medisoft_insured,
                            "Yes" AS medisoft_mapping
                       FROM ' . MEDISOFT_DB . '.' . $msTable . ' p
                      ORDER BY ' . ($msStockCol ? ('p.' . $msStockCol) : '0') . ' DESC, p.' . $msNameCol . ' ASC
                      LIMIT 30'
                );
            }
        }
        $rows = array_slice($rows, 0, 100);
        foreach ($rows as &$r) {
            $oh = (float) $r['medisoft_stock']; $r['on_hand'] = $oh;
            $r['status'] = ($oh <= 0 ? 'critical' : ($oh <= 5 ? 'low' : 'healthy'));
            unset($r['full_desc']);
        }
        unset($r);
        json_response(['ok' => true, 'data' => $rows]);
    }

    if ($method === 'POST') {
        $body = request_json();
        $body['patient_id'] = resolve_patient_id($body);
        require_payload_fields($body, ['patient_id', 'consumable_id', 'quantity']);
        validate_range($body, 'quantity', 0.01, 100000);

        $qty = (float) $body['quantity'];
        $consId = (int) $body['consumable_id'];

        $localCatalogRow = run_select('SELECT id, consommable_id FROM ncd_consumable_catalog WHERE id = :id LIMIT 1', ['id' => $consId])[0] ?? null;
        $medisoftConsId = $localCatalogRow && !empty($localCatalogRow['consommable_id'])
            ? (int) $localCatalogRow['consommable_id']
            : $consId;

        $mStockRow = run_select(
            "SELECT " . $msIdCol . " AS medisoft_consumable_id,
                    " . ($msCodeCol ? ("COALESCE($msCodeCol,'')") : "''") . " AS code,
                    " . $msNameCol . " AS consumable_name,
                    " . ($msUnitCol ? ("COALESCE($msUnitCol,'')") : "''") . " AS unit,
                    " . ($msTypeCol ? ("COALESCE($msTypeCol,'general')") : "'general'") . " AS category,
                    " . ($msStockCol ? ("COALESCE($msStockCol,0)") : '0') . " AS qtty,
                    " . ($msInsuredCol ? ("COALESCE($msInsuredCol,1)") : '1') . " AS insured,
                    " . ($msPriceCol ? ("COALESCE($msPriceCol,0)") : '0') . " AS unit_price
                 FROM " . MEDISOFT_DB . "." . $msTable . "
                WHERE $msIdCol = :id",
            ['id' => $medisoftConsId]
        )[0] ?? null;
        if (!$mStockRow) json_error('Consumable not found in Medisoft catalog', 404);
        $localConsId = cons_resolve_local_catalog(db(), (int) $mStockRow['medisoft_consumable_id'], $mStockRow);
        
        $onHand = (float) $mStockRow['qtty'];

        // Stock guard: don't record use of more than is in stock.
        if ($qty > $onHand) {
            json_error('Insufficient consumable stock (' . (0 + $onHand) . ' in stock).', 409, ['available' => $onHand]);
        }

        $mp = run_select('SELECT medisoft_patient_id FROM ncd_patients WHERE id = :p LIMIT 1', ['p' => (int) $body['patient_id']]);
        $medisoftPatientId = isset($mp[0]['medisoft_patient_id']) ? (int) $mp[0]['medisoft_patient_id'] : 0;
        if ($medisoftPatientId <= 0) {
            json_error('Patient is not linked to Medisoft (missing medisoft_patient_id)', 422);
        }

        $msOrderUser = cons_resolve_order_user(db());

        $result = with_transaction(function (PDO $pdo) use ($body, $qty, $localConsId, $medisoftConsId, $mStockRow, $medisoftPatientId, $msOrderUser, $msTable, $msStockCol, $msIdCol) {
            cons_ensure_medisoft_link_col($pdo);
            $eid = cons_ensure_encounter($pdo, (int) $body['patient_id'], $body['encounter_id'] ?? null);

            $stmt = $pdo->prepare('INSERT INTO ncd_encounter_consumables (patient_id, encounter_id, consumable_id, quantity, note, recorded_by, created_at)
                VALUES (:p, :e, :c, :q, :note, :by, NOW())');
            $stmt->execute(['p' => $body['patient_id'], 'e' => $eid, 'c' => $localConsId, 'q' => $qty,
                'note' => $body['note'] ?? null, 'by' => current_user_id()]);
            $id = (int) $pdo->lastInsertId();

            $medisoftOrderId = null;
            $unit = (float) ($mStockRow['unit_price'] ?? 0);
            $ins = (int) ($mStockRow['insured'] ?? 1);
            $period = date('F-Y');
            $now = date('Y-m-d H:i:s');
            $today = date('Y-m-d');

            $visitChk = $pdo->prepare("SELECT mouvement_id FROM " . MEDISOFT_DB . ".clientts WHERE client_id = :cid AND date = :dt AND service_id = 10 AND (deleted IS NULL OR deleted = 0) ORDER BY time DESC LIMIT 1");
            $visitChk->execute([':cid' => $medisoftPatientId, ':dt' => $today]);
            if (!$visitChk->fetchColumn()) {
                $visitIns = $pdo->prepare("INSERT INTO " . MEDISOFT_DB . ".clientts (client_id, service_id, token, date, user_id) VALUES (:cid, 10, 1, :dt, :uid)");
                $visitIns->execute([':cid' => $medisoftPatientId, ':dt' => $today, ':uid' => $msOrderUser]);
            }

            $oi = $pdo->prepare("INSERT INTO " . MEDISOFT_DB . ".orders
                (client_id,item,type,quantity,unityp,service,period,time,date,status,insured,user,done,discharge)
                VALUES (:cid, :item, 'consommable', :qty, :unit, 10, :per, :tm, :dt, '1', :ins, :usr, 0, 0)");
            $oi->execute([
                'cid' => $medisoftPatientId, 'item' => $medisoftConsId, 'qty' => $qty, 'unit' => $unit,
                'per' => $period, 'tm' => $now, 'dt' => $today, 'ins' => $ins, 'usr' => $msOrderUser
            ]);
            $medisoftOrderId = (int) $pdo->lastInsertId();
            if ($medisoftOrderId <= 0) {
                throw new RuntimeException('Medisoft order insert did not return an order_id');
            }
            $pdo->prepare('UPDATE ncd_encounter_consumables SET medisoft_order_id = :o WHERE id = :id')
                ->execute(['o' => $medisoftOrderId, 'id' => $id]);

            // Keep Medisoft consumables stock aligned with the order.
            if ($msStockCol) {
                $stockUpd = $pdo->prepare("UPDATE " . MEDISOFT_DB . "." . $msTable . " SET " . $msStockCol . " = " . $msStockCol . " - :qty WHERE " . $msIdCol . " = :id");
                $stockUpd->execute(['qty' => $qty, 'id' => $medisoftConsId]);
                if ($stockUpd->rowCount() <= 0) {
                    throw new RuntimeException('Failed to decrement Medisoft consumable stock');
                }
            }

            return ['id' => $id, 'encounter_id' => $eid, 'medisoft_order_id' => $medisoftOrderId];
        });

        audit('record_consumable', 'encounter_consumable', $result['id'], (int) $body['patient_id']);
        json_response(['ok' => true, 'id' => $result['id'], 'encounter_id' => $result['encounter_id'], 'medisoft_order_id' => $result['medisoft_order_id']], 201);
    }

    if ($method === 'DELETE') {
        $id = require_query_param('id');
        $result = with_transaction(function (PDO $pdo) use ($id) {
            cons_ensure_medisoft_link_col($pdo);
            $row = $pdo->prepare('SELECT consumable_id, quantity, voided_at, medisoft_order_id FROM ncd_encounter_consumables WHERE id = :id LIMIT 1');
            $row->execute(['id' => $id]);
            $rec = $row->fetch();
            if (!$rec) { json_error('Consumable record not found', 404); }
            if ($rec['voided_at']) { return true; } // already voided
            $pdo->prepare('UPDATE ncd_encounter_consumables SET voided_at = NOW() WHERE id = :id')->execute(['id' => $id]);
            // Restore stock with a positive adjustment.
            $consId = (int) $rec['consumable_id']; $qty = (float) $rec['quantity'];
            $prev = cons_on_hand($pdo, $consId);
            $pdo->prepare('INSERT INTO ncd_consumable_stock (consumable_id, facility_id, movement_type, quantity_change, balance_after, reference_type, reference_id, created_by, created_at)
                VALUES (:c, :f, "adjustment", :qc, :bal, "consumable_void", :ref, :by, NOW())')
               ->execute(['c' => $consId, 'f' => current_facility_id(), 'qc' => $qty, 'bal' => $prev + $qty, 'ref' => $id, 'by' => current_user_id()]);
            $mOrder = (int) ($rec['medisoft_order_id'] ?? 0);
            if ($mOrder > 0) {
                require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
                ncd_mark_medisoft_order_deleted($mOrder);
            }
            return true;
        });
        audit('void_consumable', 'encounter_consumable', (int) $id);
        json_response(['ok' => true]);
    }

    require_method(['GET', 'POST', 'DELETE']);
}, 'consumables');
