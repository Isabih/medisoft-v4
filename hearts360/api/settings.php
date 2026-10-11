<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

/* =============================================================================
   settings.php — Settings page backend
   -----------------------------------------------------------------------------
   GET   → { settings:{key:val}, settings_rows:[...], conditions:[...],
            medications:[...], lab_tests:[...] }
   POST  → persists { group, settings:{}, conditions:[], medications:[],
            lab_tests:[] }. Catalog rows update by id, or insert when id is
            blank but a name is supplied (Add buttons).

   The deployed schema exists in two variants — the v1 baseline (sql/schema.sql:
   ncd_conditions, *_name columns) and the v2 schema the live APIs query
   (condition_catalog, name/specimen_id columns). Every query below resolves the
   table/column names at runtime so this endpoint works against either one.
   ----------------------------------------------------------------------------- */

/** First column from $candidates that exists on $table, else null. */
function settings_col(string $table, array $candidates): ?string
{
    static $cache = [];
    $table = ncd_t($table);
    foreach ($candidates as $c) {
        $key = $table . '.' . $c;
        if (!array_key_exists($key, $cache)) {
            $stmt = db()->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c LIMIT 1');
            $stmt->execute(['t' => $table, 'c' => $c]);
            $cache[$key] = (bool) $stmt->fetchColumn();
        }
        if ($cache[$key]) return $c;
    }
    return null;
}
function settings_has_col(string $table, string $col): bool
{
    return settings_col($table, [$col]) !== null;
}

safe_endpoint(function (): void {
    // Resolve schema variants once per request.
    $condTable = table_exists('ncd_condition_catalog') ? 'ncd_condition_catalog'
               : (table_exists('ncd_conditions') ? 'ncd_conditions' : null);
    $condName  = $condTable ? (settings_col($condTable, ['name', 'display_name']) ?? 'name') : null;
    $medName   = settings_col('medication_catalog', ['name', 'medication_name']) ?? 'name';
    $labName   = settings_col('lab_test_catalog', ['name', 'display_name']) ?? 'name';
    $labHasSpecimenId = settings_has_col('lab_test_catalog', 'specimen_id');

    $medOptCols = array_values(array_filter(
        ['stock_formula', 'hearts_factor', 'monthly_consumption', 'visible_in_stock', 'clinical_use', 'default_use', 'prod_id', 'medisoft_mapping'],
        fn($c) => settings_has_col('medication_catalog', $c)
    ));
    $labOptCols = array_values(array_filter(
        ['unit', 'ref_low', 'ref_high', 'ref_text', 'availability', 'used_for'],
        fn($c) => settings_has_col('lab_test_catalog', $c)
    ));

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $rows = run_select('SELECT setting_key, setting_value, setting_group FROM ncd_app_settings ORDER BY setting_group, setting_key');
        $settings = [];
        foreach ($rows as $r) { $settings[$r['setting_key']] = $r['setting_value']; }

        $conditions = $condTable
            ? run_select("SELECT id, code, icd11_code, {$condName} AS display_name, control_target, default_followup_days, is_active FROM {$condTable} ORDER BY {$condName}")
            : [];

        $medSelect = "id, code, {$medName} AS medication_name, default_dose, pack_size, is_active"
            . ($medOptCols ? ', ' . implode(', ', $medOptCols) : '');
        $medications = run_select("SELECT {$medSelect} FROM ncd_medication_catalog ORDER BY {$medName}");

        $labSelect = "ltc.id, ltc.code, ltc.{$labName} AS display_name, ltc.is_active"
            . ($labOptCols ? ', ' . implode(', ', array_map(fn($c) => "ltc.$c", $labOptCols)) : '');
        $labSelect .= ", ltc.act_id AS medisoft_act_id, ltc.rhic_code";
        if ($labHasSpecimenId) {
            $labTests = run_select("SELECT {$labSelect}, st.name AS sample_type FROM ncd_lab_test_catalog ltc LEFT JOIN ncd_specimen_type st ON st.id = ltc.specimen_id ORDER BY ltc.{$labName}");
        } else {
            $sampleExpr = settings_has_col('lab_test_catalog', 'sample_type') ? 'ltc.sample_type' : "NULL AS sample_type";
            $labTests = run_select("SELECT {$labSelect}, {$sampleExpr} FROM ncd_lab_test_catalog ltc ORDER BY ltc.{$labName}");
        }

        $offPeriods = table_exists('ncd_facility_off_periods')
            ? run_select('SELECT id, label, period_type, start_date, end_date, month_day_start, month_day_end, is_active FROM ncd_facility_off_periods ORDER BY is_active DESC, period_type, id')
            : [];

        $holidays = table_exists('ncd_facility_holidays')
            ? run_select('SELECT id, holiday_date, name, name_local, holiday_type, is_observed, is_tentative FROM ncd_facility_holidays ORDER BY holiday_date')
            : [];

        $chws = table_exists('ncd_chws')
            ? run_select('SELECT id, full_name, phone, area, is_active FROM ncd_chws ORDER BY is_active DESC, full_name')
            : [];

        json_response(['ok' => true, 'data' => [
            'settings'      => $settings,
            'settings_rows' => $rows,
            'conditions'    => $conditions,
            'medications'   => $medications,
            'lab_tests'     => $labTests,
            'off_periods'   => $offPeriods,
            'holidays'      => $holidays,
            'chws'          => $chws,
        ]]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = request_json();

        with_transaction(function () use ($body, $condTable, $condName, $medName, $labName, $medOptCols, $labOptCols): void {
            // 1. Key/value app settings ------------------------------------
            $group = $body['group'] ?? 'general';
            foreach (($body['settings'] ?? []) as $key => $value) {
                $val = is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                db()->prepare('INSERT INTO ncd_app_settings (setting_key, setting_value, setting_group, updated_at) VALUES (:k, :v, :g, NOW()) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()')
                    ->execute(['k' => (string) $key, 'v' => $val, 'g' => (string) $group]);
            }

            // 2. Conditions (diseases & targets) ---------------------------
            if ($condTable) {
                foreach (($body['conditions'] ?? []) as $c) {
                    $active = !empty($c['is_active']) ? 1 : 0;
                    $target = ($c['control_target'] ?? '') !== '' ? $c['control_target'] : null;
                    $days   = (int) ($c['default_followup_days'] ?? 90) ?: 90;
                    if (!empty($c['id'])) {
                        db()->prepare("UPDATE {$condTable} SET is_active = :a, control_target = :t, default_followup_days = :d, updated_at = NOW() WHERE id = :id")
                            ->execute(['a' => $active, 't' => $target, 'd' => $days, 'id' => (int) $c['id']]);
                    } elseif (!empty($c['display_name'])) {
                        $code = $c['code'] ?? strtolower(preg_replace('/[^a-z0-9]+/i', '_', $c['display_name']));
                        db()->prepare("INSERT INTO {$condTable} (code, icd11_code, {$condName}, control_target, default_followup_days, is_active, created_at, updated_at) VALUES (:code, :icd, :name, :t, :d, :a, NOW(), NOW())")
                            ->execute(['code' => substr($code, 0, 40), 'icd' => $c['icd11_code'] ?? null, 'name' => $c['display_name'], 't' => $target, 'd' => $days, 'a' => $active]);
                    }
                }
            }

            // 3. Medications formulary -------------------------------------
            $numeric = ['hearts_factor', 'monthly_consumption', 'pack_size', 'ref_low', 'ref_high', 'prod_id'];
            $boolish = ['visible_in_stock'];
            foreach (($body['medications'] ?? []) as $m) {
                $set = ['is_active = :a', 'pack_size = :pk'];
                $params = ['a' => !empty($m['is_active']) ? 1 : 0, 'pk' => (int) ($m['pack_size'] ?? 1) ?: 1];
                foreach ($medOptCols as $col) {
                    $set[] = "{$col} = :{$col}";
                    if (in_array($col, $boolish, true))      $params[$col] = !empty($m[$col]) ? 1 : 0;
                    elseif (in_array($col, $numeric, true))  $params[$col] = (($m[$col] ?? '') === '' || $m[$col] === null) ? null : $m[$col];
                    else                                     $params[$col] = ($m[$col] ?? '') !== '' ? $m[$col] : null;
                }
                if (!empty($m['id'])) {
                    $params['id'] = (int) $m['id'];
                    db()->prepare("UPDATE ncd_medication_catalog SET " . implode(', ', $set) . ", updated_at = NOW() WHERE id = :id")->execute($params);
                } elseif (!empty($m['medication_name'])) {
                    $cols = [$medName, 'is_active', 'pack_size'];
                    $ph   = [':name', ':a', ':pk'];
                    $params['name'] = $m['medication_name'];
                    foreach ($medOptCols as $col) { $cols[] = $col; $ph[] = ":{$col}"; }
                    if (!empty($m['code'])) { $cols[] = 'code'; $ph[] = ':code'; $params['code'] = $m['code']; }
                    db()->prepare("INSERT INTO ncd_medication_catalog (" . implode(', ', $cols) . ", created_at, updated_at) VALUES (" . implode(', ', $ph) . ", NOW(), NOW())")->execute($params);
                }
            }

            // 4. Lab tests catalog -----------------------------------------
            $mConn = null;
            try {




                $mConn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS);
                if ($mConn) {
                    mysqli_select_db($mConn, DB_NAME);
                }
            } catch (Exception $e) {}

            foreach (($body['lab_tests'] ?? []) as $l) {
                $set = ['is_active = :a'];
                $params = ['a' => !empty($l['is_active']) ? 1 : 0];
                foreach ($labOptCols as $col) {
                    $set[] = "{$col} = :{$col}";
                    if (in_array($col, $numeric, true)) $params[$col] = (($l[$col] ?? '') === '' || $l[$col] === null) ? null : $l[$col];
                    else                                $params[$col] = ($l[$col] ?? '') !== '' ? $l[$col] : null;
                }
                
                // Medisoft mapping columns
                if (isset($l['medisoft_act_id'])) {
                    if ($l['medisoft_act_id'] === '') {
                        $set[] = "act_id = NULL";
                        $set[] = "medisoft_mapping = 'No'";
                        $set[] = "rhic_code = NULL";
                    } else {
                        $actId = (int)$l['medisoft_act_id'];
                        $set[] = "act_id = :actid";
                        $set[] = "medisoft_mapping = 'Yes'";
                        $params['actid'] = $actId;
                        
                        $rhic = null;
                        if ($mConn) {
                            $q = mysqli_query($mConn, "SELECT code FROM acts WHERE act_id = " . $actId);
                            if ($q) {
                                $ar = mysqli_fetch_assoc($q);
                                if ($ar && !empty($ar['code'])) $rhic = $ar['code'];
                            }
                        }
                        $set[] = "rhic_code = :rhic";
                        $params['rhic'] = $rhic;
                    }
                }
                
                $testId = null;
                if (!empty($l['id'])) {
                    $params['id'] = (int) $l['id'];
                    $testId = $params['id'];
                    db()->prepare("UPDATE ncd_lab_test_catalog SET " . implode(', ', $set) . ", updated_at = NOW() WHERE id = :id")->execute($params);
                } elseif (!empty($l['display_name'])) {
                    $code = $l['code'] ?? strtoupper(substr(preg_replace('/[^a-z0-9]+/i', '', $l['display_name']), 0, 12));
                    $cols = [$labName, 'code', 'is_active'];
                    $ph   = [':name', ':code', ':a'];
                    $params['name'] = $l['display_name'];
                    $params['code'] = $code ?: ('LT' . substr(md5($l['display_name']), 0, 6));
                    foreach ($labOptCols as $col) { $cols[] = $col; $ph[] = ":{$col}"; }
                    
                    if (isset($l['medisoft_act_id']) && $l['medisoft_act_id'] !== '') {
                        $cols[] = 'act_id'; $ph[] = ':actid';
                        $cols[] = 'medisoft_mapping'; $ph[] = "'Yes'";
                        $cols[] = 'rhic_code'; $ph[] = ':rhic';
                    }
                    
                    db()->prepare("INSERT INTO ncd_lab_test_catalog (" . implode(', ', $cols) . ", created_at, updated_at) VALUES (" . implode(', ', $ph) . ", NOW(), NOW())")->execute($params);
                    $testId = db()->lastInsertId();
                }
            }
            if ($mConn) { mysqli_close($mConn); }

            // 5. Facility off days / closure periods (replace-sync) --------
            // Only touch the table when the client actually sends the key, so a
            // legacy payload can never wipe it. Upsert by id; delete the rows
            // the UI removed.
            if (array_key_exists('off_periods', $body) && table_exists('ncd_facility_off_periods')) {
                $keepIds = [];
                foreach (($body['off_periods'] ?? []) as $p) {
                    $type   = (($p['period_type'] ?? 'once') === 'monthly') ? 'monthly' : 'once';
                    $label  = ($p['label'] ?? '') !== '' ? $p['label'] : 'Closure';
                    $active = !empty($p['is_active']) ? 1 : 0;
                    if ($type === 'monthly') {
                        $sd = null; $ed = null;
                        $mds = ($p['month_day_start'] ?? '') !== '' ? max(1, min(31, (int) $p['month_day_start'])) : null;
                        $mde = ($p['month_day_end'] ?? '') !== '' ? max(1, min(31, (int) $p['month_day_end'])) : $mds;
                    } else {
                        $sd  = ($p['start_date'] ?? '') !== '' ? $p['start_date'] : null;
                        $ed  = ($p['end_date'] ?? '') !== '' ? $p['end_date'] : $sd;
                        $mds = null; $mde = null;
                    }
                    if (!empty($p['id'])) {
                        db()->prepare('UPDATE ncd_facility_off_periods SET label=:l, period_type=:t, start_date=:sd, end_date=:ed, month_day_start=:mds, month_day_end=:mde, is_active=:a, updated_at=NOW() WHERE id=:id')
                            ->execute(['l' => $label, 't' => $type, 'sd' => $sd, 'ed' => $ed, 'mds' => $mds, 'mde' => $mde, 'a' => $active, 'id' => (int) $p['id']]);
                        $keepIds[] = (int) $p['id'];
                    } elseif (($type === 'once' && $sd) || ($type === 'monthly' && $mds)) {
                        $keepIds[] = run_insert('INSERT INTO ncd_facility_off_periods (label, period_type, start_date, end_date, month_day_start, month_day_end, is_active, created_at, updated_at) VALUES (:l,:t,:sd,:ed,:mds,:mde,:a,NOW(),NOW())',
                            ['l' => $label, 't' => $type, 'sd' => $sd, 'ed' => $ed, 'mds' => $mds, 'mde' => $mde, 'a' => $active]);
                    }
                }
                if ($keepIds) {
                    db()->exec('DELETE FROM ncd_facility_off_periods WHERE id NOT IN (' . implode(',', array_map('intval', $keepIds)) . ')');
                } else {
                    db()->exec('DELETE FROM ncd_facility_off_periods');
                }
            }

            // 6. Public holidays (replace-sync) ----------------------------
            if (array_key_exists('holidays', $body) && table_exists('ncd_facility_holidays')) {
                $keepIds = [];
                foreach (($body['holidays'] ?? []) as $h) {
                    $date = ($h['holiday_date'] ?? '') !== '' ? $h['holiday_date'] : null;
                    $name = ($h['name'] ?? '') !== '' ? $h['name'] : null;
                    if (!$date || !$name) {
                        if (empty($h['id'])) { continue; }  // skip blank new rows
                    }
                    $local  = ($h['name_local'] ?? '') !== '' ? $h['name_local'] : null;
                    $type   = in_array($h['holiday_type'] ?? '', ['National', 'Religious', 'Manual'], true) ? $h['holiday_type'] : 'National';
                    $obs    = !empty($h['is_observed']) ? 1 : 0;
                    $tent   = !empty($h['is_tentative']) ? 1 : 0;
                    if (!empty($h['id'])) {
                        db()->prepare('UPDATE ncd_facility_holidays SET holiday_date=:d, name=:n, name_local=:l, holiday_type=:t, is_observed=:o, is_tentative=:e, updated_at=NOW() WHERE id=:id')
                            ->execute(['d' => $date, 'n' => $name, 'l' => $local, 't' => $type, 'o' => $obs, 'e' => $tent, 'id' => (int) $h['id']]);
                        $keepIds[] = (int) $h['id'];
                    } elseif ($date && $name) {
                        $keepIds[] = run_insert('INSERT INTO ncd_facility_holidays (holiday_date, name, name_local, holiday_type, is_observed, is_tentative, created_at, updated_at) VALUES (:d,:n,:l,:t,:o,:e,NOW(),NOW())',
                            ['d' => $date, 'n' => $name, 'l' => $local, 't' => $type, 'o' => $obs, 'e' => $tent]);
                    }
                }
                if ($keepIds) {
                    db()->exec('DELETE FROM ncd_facility_holidays WHERE id NOT IN (' . implode(',', array_map('intval', $keepIds)) . ')');
                } else {
                    db()->exec('DELETE FROM ncd_facility_holidays');
                }
            }

            // 7. CHW directory (upsert; removed rows are deactivated, never
            //    hard-deleted, so historical assignments keep resolving) -----
            if (array_key_exists('chws', $body) && table_exists('ncd_chws')) {
                foreach (($body['chws'] ?? []) as $c) {
                    $name   = trim((string) ($c['full_name'] ?? ''));
                    $active = !empty($c['is_active']) ? 1 : 0;
                    $phone  = ($c['phone'] ?? '') !== '' ? $c['phone'] : null;
                    $area   = ($c['area'] ?? '') !== '' ? $c['area'] : null;
                    if (!empty($c['id'])) {
                        db()->prepare('UPDATE ncd_chws SET full_name=:n, phone=:p, area=:a, is_active=:act, updated_at=NOW() WHERE id=:id')
                            ->execute(['n' => $name !== '' ? $name : 'CHW', 'p' => $phone, 'a' => $area, 'act' => $active, 'id' => (int) $c['id']]);
                    } elseif ($name !== '') {
                        run_insert('INSERT INTO ncd_chws (full_name, phone, area, is_active, created_at, updated_at) VALUES (:n,:p,:a,:act,NOW(),NOW())',
                            ['n' => $name, 'p' => $phone, 'a' => $area, 'act' => $active]);
                    }
                }
            }
        });

        audit('settings.save', 'app_settings', null, null, [
            'settings'    => count($body['settings'] ?? []),
            'conditions'  => count($body['conditions'] ?? []),
            'medications' => count($body['medications'] ?? []),
            'lab_tests'   => count($body['lab_tests'] ?? []),
            'off_periods' => count($body['off_periods'] ?? []),
            'holidays'    => count($body['holidays'] ?? []),
        ]);
        json_response(['ok' => true]);
    }

    require_method(['GET', 'POST']);
}, 'settings');
