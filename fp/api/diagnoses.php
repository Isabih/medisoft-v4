<?php
/* =============================================================================
   /api/diagnoses.php - the consultation's diagnoses, on Medisoft's own tables
   -----------------------------------------------------------------------------
   The catalogue is `diags` and a patient's recorded diagnoses are rows in
   `diag_client` holding diags.id. That is the host's model, and this endpoint
   uses it exactly as Medisoft does, so a diagnosis recorded in the FP module
   appears in the patient's Medisoft file and nowhere else new:

     search   app/models/Consult.php::getDiagnostics()
              SELECT id, english, french FROM diags
              WHERE english LIKE :q OR french LIKE :q LIMIT 15

     record   app/models/Diagnostic.php::insertdiagnostic()
              INSERT INTO diag_client
                (client_id, diag_id, diag_id_sec, date, time, ref, user,
                 rhie_status, service)

     read     app/models/Diagnostic.php::getDiagOrders()
              SELECT d.english, dc.id FROM diags d
              JOIN diag_client dc ON d.id = dc.diag_id
              WHERE dc.client_id = :c AND dc.deleted = 0

     remove   app/models/Diagnostic.php::updateDiagnostic()
              UPDATE diag_client SET deleted = 1, deleted_at = NOW()
              - a soft delete; rows are never removed.

   EVERY COLUMN BEYOND THE FOUR THE HOST ITSELF READS IS PROBED, NOT ASSUMED.

   The first build died with a PHP error that reached the browser as HTML in
   front of the JSON, so the front end could only report "Unexpected token '<'".
   `?probe=1` at this centre then showed that `diag_client` DOES carry `time` and
   `service` - the columns first suspected - and that `diags` has only
   id / english / french / online, i.e. NO `code`. So the schema here is fine and
   the failure was in the code path, not the columns. The probe now also RUNS the
   real search and reports `php.mbstring`, because mb_strlen() was the one
   non-core call that build made and an absent extension is fatal in exactly this
   shape. Probing stays regardless: Medisoft's own read (getDiagOrders) selects
   only `dc.id` and `d.english`, which is a fair signal about what is safe to
   assume across centres' dumps.

   Endpoints:
     GET  ?q=fam                       search the catalogue
     GET  ?patient_id=..[&date=..]     what is recorded for that client / day
     GET  ?probe=1                     which columns this centre actually has
     POST {patientId, diagId, date?}   record one
     DELETE ?id=..&patient_id=..       un-record one (soft)

   `service` is stamped FP_SERVICE_ID where the column exists, so a PF diagnosis
   is attributable to this module, as api/vitals.php stamps the vitals it writes.
   ============================================================================= */
require __DIR__ . '/config.php';

/* Nothing PHP prints - a notice from an include, a warning from a driver - may
   reach the client ahead of the JSON body. It is buffered here and dropped at
   the moment of writing the response. */
ob_start();

/**
 * Column metadata for $table, keyed by lower-cased name:
 *   ['type' => data_type, 'nullable' => bool, 'default' => string|null]
 * Empty when the table is absent.
 *
 * The TYPE matters, not only the name. Medisoft's own insert writes the string
 * 'finished' into diag_client.rhie_status, but this centre's rhie_status is an
 * INTEGER column, so under MySQL's strict mode that insert is error 1366
 * ("Incorrect integer value: 'finished'"). Medisoft gets away with it wherever
 * strict mode is off - the value is silently coerced to 0 - but copying the
 * literal blindly would make recording a diagnosis impossible here.
 */
function dx_column_meta(PDO $pdo, string $table): array {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    $st = $pdo->prepare(
        "SELECT LOWER(column_name) AS name, LOWER(data_type) AS type,
                is_nullable, column_default
         FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$table]);
    $out = [];
    foreach ($st as $r) {
        $out[$r['name']] = [
            'type'     => $r['type'],
            'nullable' => strtoupper((string)$r['is_nullable']) === 'YES',
            'default'  => $r['column_default'],
        ];
    }
    return $cache[$table] = $out;
}

/** Columns of $table, lower-cased, as a set. */
function dx_columns(PDO $pdo, string $table): array {
    return array_flip(array_keys(dx_column_meta($pdo, $table)));
}

/** True when $type stores numbers rather than text. */
function dx_is_numeric_type(string $type): bool {
    return in_array($type, [
        'tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint',
        'decimal', 'numeric', 'float', 'double', 'bit', 'year',
    ], true);
}

/** Can $value be stored in a column of $type without strict mode rejecting it? */
function dx_value_fits(string $type, $value): bool {
    if ($value === null) return true;
    return dx_is_numeric_type($type) ? is_numeric($value) : true;
}

/** The empty-but-valid value for $type, for a NOT NULL column with no default. */
function dx_zero_for(string $type) {
    if (dx_is_numeric_type($type)) return 0;
    if (in_array($type, ['date'], true))                    return date('Y-m-d');
    if (in_array($type, ['datetime', 'timestamp'], true))   return date('Y-m-d H:i:s');
    if ($type === 'time')                                   return date('H:i:s');
    return '';
}

/** json_ok, with any stray output discarded first. */
function dx_ok(mixed $data): never {
    if (ob_get_length() !== false) ob_clean();
    json_ok($data);
}

/** json_error, with any stray output discarded first. */
function dx_error(string $message, int $code = 400): never {
    if (ob_get_length() !== false) ob_clean();
    json_error($message, $code);
}

/** A catalogue row as the front end wants it. */
function dx_catalog_row(array $r): array {
    $en = trim((string)($r['english'] ?? ''));
    $fr = trim((string)($r['french'] ?? ''));
    return [
        'diagId' => (int)($r['id'] ?? 0),
        'label'  => $en !== '' ? $en : ($fr !== '' ? $fr : 'Diagnosis #' . (int)($r['id'] ?? 0)),
        'french' => ($fr !== '' && $fr !== $en) ? $fr : null,
        'code'   => (isset($r['code']) && trim((string)$r['code']) !== '') ? trim((string)$r['code']) : null,
    ];
}

try {
    $pdo    = db();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    $diagCols = dx_columns($pdo, 'diags');
    $dcMeta   = dx_column_meta($pdo, 'diag_client');
    $dcCols   = array_flip(array_keys($dcMeta));

    if (!$diagCols)                        dx_error('The diagnosis catalogue (table `diags`) is not present in this database.', 500);
    if (!isset($diagCols['english']))      dx_error('Table `diags` has no `english` column - the diagnosis catalogue is not the expected shape.', 500);
    if (!$dcCols)                          dx_error('Table `diag_client` is not present in this database.', 500);

    /* diags */
    $hasFrench = isset($diagCols['french']);
    $hasCode   = isset($diagCols['code']);
    $catCols   = 'id, english' . ($hasFrench ? ', french' : '') . ($hasCode ? ', code' : '');

    /* diag_client - only `id`, `client_id`, `diag_id` and `date` are relied on. */
    foreach (['client_id', 'diag_id', 'date'] as $needed) {
        if (!isset($dcCols[$needed])) dx_error("Table `diag_client` has no `$needed` column.", 500);
    }
    $dcHas = fn (string $c) => isset($dcCols[$c]);

    /* ---- ?probe=1: what this centre actually has. Read-only, no side effects,
       and the fastest way to explain a lookup that will not work here. ---- */
    if (($_GET['probe'] ?? '') === '1') {
        /* Run the real search, so the probe answers "does the lookup work here"
           rather than only "what columns exist". The first build died inside
           this path and the browser could only report that the reply was not
           JSON; a probe that stops short of executing the query would have
           found nothing. */
        $searchTest = ['ok' => false];
        try {
            $where = 'english LIKE ?';
            $args  = ['%fam%'];
            if ($hasFrench) { $where .= ' OR french LIKE ?'; $args[] = '%fam%'; }
            if ($hasCode)   { $where .= ' OR code LIKE ?';   $args[] = '%fam%'; }
            $st = $pdo->prepare(
                "SELECT $catCols FROM diags
                 WHERE $where
                 ORDER BY CASE WHEN english LIKE ? THEN 0 ELSE 1 END, english
                 LIMIT 5");
            $st->execute(array_merge($args, ['fam%']));
            $hits = $st->fetchAll();
            $searchTest = [
                'ok'      => true,
                'term'    => 'fam',
                'matches' => count($hits),
                'sample'  => array_map(fn ($r) => dx_catalog_row($r)['label'], $hits),
            ];
        } catch (Throwable $e) {
            $searchTest = ['ok' => false, 'error' => $e->getMessage()];
        }

        dx_ok([
            'diags'       => array_keys($diagCols),
            'diag_client' => array_keys($dcCols),
            /* mb_* is the one non-core call the search made; if the extension is
               missing here that is what killed the first build. */
            'php'         => [
                'version'  => PHP_VERSION,
                'mbstring' => function_exists('mb_strlen'),
            ],
            'searchTest'  => $searchTest,
            'using'       => [
                'catalogSelect' => $catCols,
                'french'        => $hasFrench,
                'code'          => $hasCode,
                'writes'        => array_map(
                    function (string $col) use ($dcMeta) {
                        $intended = [
                            'diag_id_sec' => 0, 'time' => 'YYYY-MM-DD HH:MM:SS', 'ref' => '',
                            'user' => 0, 'rhie_status' => 'finished', 'service' => FP_SERVICE_ID,
                        ][$col];
                        $m = $dcMeta[$col];
                        $fits = dx_value_fits($m['type'], $col === 'time' ? '' : $intended);
                        return [
                            'column' => $col,
                            'type'   => $m['type'],
                            'action' => $fits ? 'write'
                                      : (($m['nullable'] || $m['default'] !== null)
                                          ? 'omit - column default applies'
                                          : 'write ' . var_export(dx_zero_for($m['type']), true)),
                        ];
                    },
                    array_values(array_filter(
                        ['diag_id_sec', 'time', 'ref', 'user', 'rhie_status', 'service'],
                        fn ($c) => isset($dcMeta[$c])))),
                'softDelete'    => $dcHas('deleted'),
            ],
        ]);
    }

    /* ================================================================ GET === */
    if ($method === 'GET') {

        /* ---- catalogue search ---- */
        if (isset($_GET['q'])) {
            $q = trim((string)$_GET['q']);
            /* One letter matches half the catalogue and tells the nurse nothing;
               the front end waits for two as well. */
            if (function_exists('mb_strlen') ? mb_strlen($q) < 2 : strlen($q) < 2) {
                dx_ok(['query' => $q, 'results' => []]);
            }

            $like  = '%' . $q . '%';
            $where = 'english LIKE ?';
            $args  = [$like];
            if ($hasFrench) { $where .= ' OR french LIKE ?'; $args[] = $like; }
            if ($hasCode)   { $where .= ' OR code LIKE ?';   $args[] = $like; }

            /* Prefix matches first: a nurse typing "fam" wants the diagnosis
               that STARTS with it above one that merely contains it. */
            $st = $pdo->prepare(
                "SELECT $catCols FROM diags
                 WHERE $where
                 ORDER BY CASE WHEN english LIKE ? THEN 0 ELSE 1 END, english
                 LIMIT 15");
            $st->execute(array_merge($args, [$q . '%']));

            dx_ok(['query' => $q, 'results' => array_map('dx_catalog_row', $st->fetchAll())]);
        }

        /* ---- what is recorded for this client ---- */
        $patientId = (int)($_GET['patient_id'] ?? 0);
        if ($patientId <= 0) dx_error('patient_id or q required');
        $date = date_param('date', null);

        $extra = '';
        if ($dcHas('time'))    $extra .= ', dc.time';
        if ($dcHas('service')) $extra .= ', dc.service';

        $sql = "SELECT dc.id, dc.diag_id, dc.date$extra,
                       d.english" . ($hasFrench ? ', d.french' : '') . ($hasCode ? ', d.code' : '') . "
                FROM diag_client dc
                JOIN diags d ON d.id = dc.diag_id
                WHERE dc.client_id = ?"
             . ($dcHas('deleted') ? ' AND dc.deleted = 0' : '');
        $args = [$patientId];
        if ($date !== null) { $sql .= ' AND dc.date = ?'; $args[] = $date; }
        $sql .= ' ORDER BY dc.date DESC, dc.id DESC LIMIT 50';

        $st = $pdo->prepare($sql);
        $st->execute($args);

        $rows = [];
        foreach ($st as $r) {
            /* array_merge, NOT `+`: the union operator keeps the LEFT side's
               key, so `$r + ['id' => diag_id]` left dx_catalog_row() reading
               diag_client.id as though it were the diags.id, and every row came
               back with the wrong diagId. */
            $rows[] = dx_catalog_row(array_merge($r, ['id' => $r['diag_id']])) + [
                'id'   => (int)$r['id'],          /* diag_client.id - what DELETE takes */
                'date' => $r['date'],
                'time' => $r['time'] ?? null,
                /* Recorded by this module, or by another service the same day?
                   With no `service` column nothing can be attributed, so every
                   row is treated as this module's rather than claiming a
                   distinction the schema cannot make. */
                'isFp' => $dcHas('service') ? ((int)($r['service'] ?? 0) === FP_SERVICE_ID) : true,
            ];
        }
        dx_ok(['patientId' => $patientId, 'date' => $date, 'rows' => $rows]);
    }

    /* =============================================================== POST === */
    if ($method === 'POST') {
        $b         = request_body();
        $patientId = (int)($b['patientId'] ?? 0);
        $diagId    = (int)($b['diagId'] ?? 0);
        if ($patientId <= 0) dx_error('patientId required');
        if ($diagId    <= 0) dx_error('diagId required');

        $date = trim((string)($b['date'] ?? ''));
        if ($date === '') $date = date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) dx_error('Bad date format, expected YYYY-MM-DD');

        /* The diagnosis must exist in the catalogue: diag_client.diag_id is only
           meaningful as a diags.id, and a stray number renders as a blank row
           for ever. */
        $st = $pdo->prepare("SELECT $catCols FROM diags WHERE id = ? LIMIT 1");
        $st->execute([$diagId]);
        $diag = $st->fetch();
        if (!$diag) dx_error('Unknown diagnosis', 404);

        $st = $pdo->prepare('SELECT patient_id FROM patients WHERE patient_id = ? LIMIT 1');
        $st->execute([$patientId]);
        if (!$st->fetchColumn()) dx_error('Unknown patient', 404);

        /* Recording the same diagnosis twice on the same day is a double-click,
           not a clinical statement - answer with the row that already exists. */
        $dup = 'SELECT id FROM diag_client WHERE client_id = ? AND diag_id = ? AND date = ?'
             . ($dcHas('deleted') ? ' AND deleted = 0' : '') . ' LIMIT 1';
        $st = $pdo->prepare($dup);
        $st->execute([$patientId, $diagId, $date]);
        $existingId = $st->fetchColumn();
        if ($existingId) {
            dx_ok(dx_catalog_row($diag) + ['id' => (int)$existingId, 'date' => $date, 'created' => false, 'isFp' => true]);
        }

        /* Build the insert from the columns this centre has, with the values
           app/models/Diagnostic.php::insertdiagnostic() uses - but never a value
           the column's TYPE cannot hold.

           When the intended value does not fit (the string 'finished' into an
           integer rhie_status here), the column is LEFT OUT so the schema's own
           default decides, rather than this module inventing a number whose
           meaning it does not know. Only when the column is NOT NULL with no
           default - where omitting it would fail just as hard - does it fall
           back to a type-appropriate empty value. What was adjusted comes back
           in the response, so this is visible rather than silent. */
        $cols = ['client_id', 'diag_id', 'date'];
        $vals = [$patientId, $diagId, $date];
        $skipped = [];
        $add = function (string $col, $value) use (&$cols, &$vals, &$skipped, $dcMeta) {
            if (!isset($dcMeta[$col])) return;
            $meta = $dcMeta[$col];
            if (dx_value_fits($meta['type'], $value)) {
                $cols[] = $col; $vals[] = $value; return;
            }
            if ($meta['nullable'] || $meta['default'] !== null) {
                $skipped[$col] = $meta['type'] . ' cannot hold ' . var_export($value, true)
                               . ' - left to the column default';
                return;
            }
            $fallback = dx_zero_for($meta['type']);
            $skipped[$col] = $meta['type'] . ' cannot hold ' . var_export($value, true)
                           . ' and the column is NOT NULL without a default - wrote '
                           . var_export($fallback, true);
            $cols[] = $col; $vals[] = $fallback;
        };
        $add('diag_id_sec', 0);
        $add('time', date('Y-m-d H:i:s'));
        $add('ref', '');
        $add('user', current_provider_id());
        $add('rhie_status', 'finished');
        $add('service', FP_SERVICE_ID);

        $pdo->prepare('INSERT INTO diag_client (' . implode(',', $cols) . ') VALUES ('
                      . implode(',', array_fill(0, count($cols), '?')) . ')')
            ->execute($vals);

        dx_ok(dx_catalog_row($diag) + [
            'id'       => (int)$pdo->lastInsertId(),
            'date'     => $date,
            'created'  => true,
            'isFp'     => true,
            'adjusted' => $skipped ?: null,
        ]);
    }

    /* ============================================================= DELETE === */
    if ($method === 'DELETE') {
        $id        = (int)($_GET['id'] ?? 0);
        $patientId = (int)($_GET['patient_id'] ?? 0);
        if ($id <= 0 || $patientId <= 0) dx_error('id and patient_id required');

        if (!$dcHas('deleted')) {
            dx_error('This centre\'s diag_client has no `deleted` column, so a diagnosis cannot be withdrawn from here.', 409);
        }

        /* Soft delete, scoped to the patient so a wrong id cannot void another
           client's diagnosis. Medisoft never hard-deletes these rows. */
        $sql = 'UPDATE diag_client SET deleted = 1'
             . ($dcHas('deleted_at') ? ', deleted_at = NOW()' : '')
             . ' WHERE id = ? AND client_id = ? AND deleted = 0';
        $up = $pdo->prepare($sql);
        $up->execute([$id, $patientId]);

        dx_ok(['id' => $id, 'patientId' => $patientId, 'removed' => $up->rowCount()]);
    }

    dx_error('Method not allowed', 405);

} catch (Throwable $e) {
    /* Any failure answers in the module's JSON envelope. Without this the raw
       PHP error reached the browser as HTML and the front end could only report
       that the response was not valid JSON - which says nothing about what
       actually went wrong. */
    error_log('[fp/diagnoses] ' . $e->getMessage());
    dx_error('Diagnosis lookup failed: ' . $e->getMessage(), 500);
}
