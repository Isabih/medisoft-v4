<?php
/* =============================================================================
   api/icd11/search.php - diagnosis list for the care modal (Diagnosis tab)
   -----------------------------------------------------------------------------
   Source: the facility's Medisoft table `diags` (same database as the module).
   2026-09-25: the old file required '../link.php' (= api/link.php, which does
   not exist), so every call died and icd11.js showed its built-in demo codes
   (BA00, BA01, BA02...). It now uses the module connection from bootstrap.

   GET ?q=     text or id to look for (name in English or French, or diags.id)
               empty -> the whole list
   Answer: {ok:true, total:N, results:[{code, title}]}   (code = diags.id, the
           value api/diagnoses.php stores; title = the diags name)
   ============================================================================= */
require __DIR__ . '/../../includes/bootstrap.php';

require_method(['GET']);

safe_endpoint(function (): void {
    $pdo = ncd_pdo();
    $q   = trim((string) query_param('q', ''));

    /* columns that exist in this site's copy of `diags` */
    $cols = $pdo->query("SELECT LOWER(column_name) FROM information_schema.columns
                          WHERE table_schema = DATABASE() AND table_name = 'diags'")
                ->fetchAll(PDO::FETCH_COLUMN);
    if (!$cols) { json_error('Table diags was not found in this database', 404); }
    $has = array_flip($cols);

    $nameCols = array_values(array_filter(['french', 'english', 'name', 'libelle'], fn($c) => isset($has[$c])));
    if (!$nameCols) { json_error('Table diags has no name column (french / english)', 500); }

    /* title: french holds "English/French" pairs; fall back to english */
    $title = count($nameCols) > 1
        ? 'COALESCE(NULLIF(TRIM(`' . $nameCols[0] . '`), \'\'), `' . $nameCols[1] . '`)'
        : '`' . $nameCols[0] . '`';

    $where  = [];
    $params = [];
    foreach (['deleted', 'is_deleted', 'voided'] as $flag) {
        if (isset($has[$flag])) { $where[] = "COALESCE(`$flag`, 0) = 0"; }
    }
    $where[] = "NULLIF(TRIM($title), '') IS NOT NULL";

    if ($q !== '') {
        $or = [];
        foreach ($nameCols as $i => $c) { $or[] = "`$c` LIKE :q$i"; $params[":q$i"] = '%' . $q . '%'; }
        foreach (['code', 'icd10', 'icd_code', 'icd11'] as $c) {
            if (isset($has[$c])) { $or[] = "`$c` LIKE :qc_$c"; $params[":qc_$c"] = $q . '%'; }
        }
        if (ctype_digit($q)) { $or[] = 'id = :qid'; $params[':qid'] = (int) $q; }
        $where[] = '(' . implode(' OR ', $or) . ')';
    }

    $sql = "SELECT id AS code, TRIM($title) AS title
              FROM diags
             WHERE " . implode(' AND ', $where) . "
             ORDER BY title, id";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) { $r['code'] = (string) $r['code']; }
    unset($r);

    json_response(['ok' => true, 'total' => count($rows), 'results' => $rows]);
}, 'diagnosis_search');
