<?php
/**
 * lab_registers.php - registers built from the real laboratory catalogue.
 *
 * A register is a set of examinations printed side by side, one line per
 * patient and day. Presets below name the examinations by acts.act_id; only
 * the ones that exist in this database (acts.type = 'laboratoire') are used,
 * and the user can change the set on the page before printing.
 *
 * The old examin/*.php registers hard-code exam ids 8-119, which in this
 * database are dental, surgical and consultation acts, not laboratory tests.
 * They are left in place but no longer linked.
 */
require_once __DIR__ . '/line_listing.php';   // lab_ll_one / lab_ll_all / lab_ll_age

if (!function_exists('lab_reg_presets')) {
    function lab_reg_presets(): array
    {
        return [
            'fbc'     => ['name' => 'Haematology',       'desc' => 'FBC, Hb, Hct, platelets, cell counts, ESR, blood group',
                          'acts' => [156, 151, 181, 150, 152, 153, 155, 154, 149, 147]],
            'malaria' => ['name' => 'Malaria',           'desc' => 'Blood thin smear, malaria rapid test',
                          'acts' => [148, 180]],
            'biochem' => ['name' => 'Biochemistry',      'desc' => 'Glucose, creatinine, urea, ASAT, ALAT, GGT',
                          'acts' => [143, 141, 146, 144, 145, 142]],
            'urine'   => ['name' => 'Urine',             'desc' => 'Urinalysis, dipstick protein and glucose',
                          'acts' => [138, 140, 139]],
            'stool'   => ['name' => 'Stool',             'desc' => 'Stool direct exam',
                          'acts' => [159]],
            'cpn'     => ['name' => 'CPN (antenatal)',   'desc' => 'HIV, syphilis, HBsAg, Hb, blood group, pregnancy test, urine protein',
                          'acts' => [168, 158, 178, 151, 147, 157, 140]],
            'sero'    => ['name' => 'HIV and syphilis',  'desc' => 'HIV rapid test, RPR/VDRL',
                          'acts' => [168, 158]],
            'hep'     => ['name' => 'Hepatitis',         'desc' => 'HBsAg, HCV',
                          'acts' => [178, 179]],
            'bact'    => ['name' => 'Bacteriology',      'desc' => 'Gram stain, swabs, sputum AFB, GeneXpert',
                          'acts' => [134, 135, 136, 525, 170]],
            'mole'    => ['name' => 'Molecular (PCR)',   'desc' => 'HIV viral load, DNA PCR, HBV/HCV viral load, other PCR',
                          'acts' => [175, 169, 171, 172, 173, 174, 176, 177]],
            'cd4'     => ['name' => 'CD4',               'desc' => 'CD4 and CD8 (PIMA)',
                          'acts' => [166, 167]],
        ];
    }

    /** Family label from the RHIC/RLTC code. */
    function lab_reg_family($rhic): string
    {
        $map = ['HEMA' => 'Haematology', 'CHEM' => 'Biochemistry', 'BACT' => 'Bacteriology', 'SERO' => 'Serology',
                'PARA' => 'Parasitology', 'MOLE' => 'Molecular', 'IMMU' => 'Immunology', 'MICR' => 'Microbiology'];
        if (preg_match('/-([A-Z]{4})-/', (string) $rhic, $m) && isset($map[$m[1]])) return $map[$m[1]];
        return 'Other';
    }

    /** All laboratory examinations: act_id => [act_id, act, rhic, family]. */
    function lab_reg_catalogue(mysqli $link): array
    {
        $out = [];
        foreach (lab_ll_all($link, "SELECT act_id, act, rhic FROM acts WHERE type = 'laboratoire' ORDER BY act", '', []) as $r) {
            $out[(int) $r['act_id']] = ['act_id' => (int) $r['act_id'], 'act' => trim((string) $r['act']), 'rhic' => (string) ($r['rhic'] ?? ''), 'family' => lab_reg_family($r['rhic'] ?? '')];
        }
        return $out;
    }

    /** Results per examination in a period: act_id => count. */
    function lab_reg_counts(mysqli $link, string $from, string $to): array
    {
        $out = [];
        foreach (lab_ll_all($link, "SELECT exam_id, COUNT(*) AS n FROM lab_results WHERE date BETWEEN ? AND ? GROUP BY exam_id", 'ss', [$from, $to]) as $r) {
            $out[(int) $r['exam_id']] = (int) $r['n'];
        }
        return $out;
    }

    /** Entries (patient-days) and patients for a set of examinations in a period. */
    function lab_reg_entries(mysqli $link, array $ids, string $from, string $to): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) return ['entries' => 0, 'patients' => 0];
        $in = implode(',', $ids);
        $r = lab_ll_one($link, "SELECT COUNT(DISTINCT client_id, date) AS entries, COUNT(DISTINCT client_id) AS patients FROM lab_results WHERE exam_id IN ($in) AND date BETWEEN ? AND ?", 'ss', [$from, $to]);
        return ['entries' => (int) ($r['entries'] ?? 0), 'patients' => (int) ($r['patients'] ?? 0)];
    }

    /** The structured panel (from lab_panels.php) that applies to an examination, or null. */
    function lab_reg_panel_for(array $act, array $panels)
    {
        foreach ($panels as $key => $p) {
            if (!empty($act['rhic']) && !empty($p['rhic']) && in_array($act['rhic'], $p['rhic'], true)) return $key;
        }
        foreach ($panels as $key => $p) {
            if (!empty($p['match']) && @preg_match($p['match'], $act['act'])) return $key;
        }
        return null;
    }

    /** "WBC 6.2; Hb 9.1 (L); Note text" -> ['fields' => [KEY => ['v' => '9.1', 'f' => 'L']], 'note' => 'text']. */
    function lab_reg_parse(string $comment): array
    {
        $out = ['fields' => [], 'note' => ''];
        /* 17 Nov 2026: a remark stored alone has no "Note " word and no value ("P++++", "Few parasites seen"); a single part
           that is not "KEY <number>" is the remark */
        if (strpos($comment, ';') === false && trim($comment) !== '' && !preg_match('/^Note\s/i', trim($comment)) && !preg_match('/^\S+\s+[-+]?\d/', trim($comment))) {
            $out['note'] = trim($comment);
            return $out;
        }
        foreach (explode(';', $comment) as $part) {
            $part = trim($part);
            if ($part === '') continue;
            if (preg_match('/^Note\s+(.*)$/i', $part, $m)) { $out['note'] = trim($m[1]); continue; }
            if (preg_match('/^(\S+)\s+(.+?)(?:\s+\((H|L)\))?$/', $part, $m)) {
                $out['fields'][strtolower($m[1])] = ['v' => $m[2], 'f' => $m[3] ?? ''];
            }
        }
        return $out;
    }

    /** Plain result text for one lab_results row. */
    function lab_reg_result_text(string $code, string $comment): string
    {
        if ($code === '1') return 'Positive' . ($comment !== '' ? ' (' . $comment . ')' : '');
        if ($code === '3') return 'Negative' . ($comment !== '' ? ' (' . $comment . ')' : '');
        if ($code === '4') return 'Not done';
        if (preg_match('/^(A|B|AB|O)[+-]$/', $code)) return $code;
        return $comment !== '' ? $comment : ($code !== '' && $code !== '2' ? $code : '');
    }

    /**
     * Rows for a register: one per (patient, day) with a result in any of $ids.
     * Returns ['rows' => [...], 'used' => [act_id => true], 'fields' => [act_id => [key => true]]]
     * where 'fields' lists the panel keys actually present in the data.
     */
    function lab_reg_rows(mysqli $link, array $ids, string $from, string $to, array $catalogue, array $panels): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) return ['rows' => [], 'used' => [], 'fields' => []];
        $in = implode(',', $ids);
        $res = lab_ll_all($link, "SELECT lr.client_id, lr.date, lr.time, lr.exam_id, lr.pos_neg_result, lr.comment, lr.lab_tech,
                    p.beneficiary, p.sex, p.age, p.tel, p.sector, p.cellule, i.insurance
                FROM lab_results lr
                JOIN patients p ON p.patient_id = lr.client_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE lr.exam_id IN ($in) AND lr.date BETWEEN ? AND ?
                ORDER BY lr.date ASC, lr.time ASC, p.beneficiary ASC", 'ss', [$from, $to]);

        $cache = ['sector' => [], 'cell' => [], 'user' => []];
        $sectorOf = function ($id) use ($link, &$cache) {
            $id = (int) $id; if (!$id) return ['sector' => '', 'district' => ''];
            if (!isset($cache['sector'][$id])) $cache['sector'][$id] = lab_ll_one($link, "SELECT sector, district FROM sectors_client, districts_client WHERE sectors_client.district_id = districts_client.district_id AND sectors_client.sector_id = ?", 'i', [$id]) ?: ['sector' => '', 'district' => ''];
            return $cache['sector'][$id];
        };
        $cellOf = function ($id) use ($link, &$cache) {
            $id = (int) $id; if (!$id) return '';
            if (!isset($cache['cell'][$id])) { $r = lab_ll_one($link, "SELECT cell FROM cells_client WHERE cell_id = ?", 'i', [$id]); $cache['cell'][$id] = $r ? (string) $r['cell'] : ''; }
            return $cache['cell'][$id];
        };
        $userOf = function ($id) use ($link, &$cache) {
            $id = (int) $id; if (!$id) return '';
            if (!isset($cache['user'][$id])) { $r = lab_ll_one($link, "SELECT fullname FROM users WHERE id = ?", 'i', [$id]); $cache['user'][$id] = $r ? (string) $r['fullname'] : ''; }
            return $cache['user'][$id];
        };

        $rows = []; $used = []; $fields = [];
        foreach ($res as $r) {
            $k = $r['date'] . '|' . $r['client_id'];
            if (!isset($rows[$k])) {
                $sec = $sectorOf($r['sector']);
                $rows[$k] = [
                    'date' => (string) $r['date'], 'code' => (int) $r['client_id'], 'name' => (string) $r['beneficiary'],
                    'sex' => ((string) $r['sex'] === '1' || strtoupper((string) $r['sex']) === 'M') ? 'M' : 'F',
                    'age' => lab_ll_age($r['age']), 'insurance' => (string) ($r['insurance'] ?? ''),
                    'sector' => (string) $sec['sector'], 'cell' => $cellOf($r['cellule']),
                    'tech' => [], 'results' => [],
                ];
            }
            $examId = (int) $r['exam_id'];
            $used[$examId] = true;
            $code = (string) $r['pos_neg_result']; $comment = trim((string) $r['comment']);
            $cell = ['text' => lab_reg_result_text($code, $comment), 'code' => $code, 'fields' => [], 'note' => ''];
            $panelKey = isset($catalogue[$examId]) ? lab_reg_panel_for($catalogue[$examId], $panels) : null;
            if ($panelKey !== null && $comment !== '') {
                $parsed = lab_reg_parse($comment);
                // Keep only keys the panel defines; "12.4 g/dL" typed as free text is not a field.
                $known = [];
                foreach ($panels[$panelKey]['fields'] as $f) $known[strtolower($f['key'])] = true;
                $parsed['fields'] = array_intersect_key($parsed['fields'], $known);
                if ($parsed['fields']) {
                    $cell['fields'] = $parsed['fields']; $cell['note'] = $parsed['note'];
                    foreach ($parsed['fields'] as $key => $v) $fields[$examId][$key] = true;
                }
            }
            $rows[$k]['results'][$examId] = $cell;
            $t = $userOf($r['lab_tech']); if ($t !== '' && !in_array($t, $rows[$k]['tech'], true)) $rows[$k]['tech'][] = $t;
        }
        return ['rows' => array_values($rows), 'used' => $used, 'fields' => $fields];
    }
}
