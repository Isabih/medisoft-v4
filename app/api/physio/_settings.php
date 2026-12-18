<?php
/** Physiotherapy settings (table phy_settings), shared by exam.php, settings.php and reports.php. 18 Dec 2026. */
const PHY_SETTING_DEFAULTS = [
    'modalities'        => [
        ['code' => 1, 'label' => 'Exercise therapy', 'active' => 1], ['code' => 2, 'label' => 'Manual therapy', 'active' => 1],
        ['code' => 3, 'label' => 'Electrotherapy', 'active' => 1], ['code' => 4, 'label' => 'Heat / cold therapy', 'active' => 1],
        ['code' => 5, 'label' => 'Gait training', 'active' => 1], ['code' => 6, 'label' => 'Education / home programme', 'active' => 1],
    ],
    'default_sessions'  => 10,
    'default_frequency' => 3,     // 1 Daily, 2 3x/week, 3 2x/week, 4 Weekly (as the Physio exam)
    'missed_days'       => 3,
    'working_days'      => [1, 2, 3, 4, 5],   // ISO: 1 Monday ... 7 Sunday
];
const PHY_SETTINGS_ROLES = ['admin', 'titulaire', 'manager', 'physiotherapist', 'doctor'];

/** Every setting, decoded; a missing table or row gives the default. */
function phy_settings(PDO $db): array
{
    $out = PHY_SETTING_DEFAULTS;
    try {
        foreach ($db->query('SELECT skey, svalue FROM phy_settings')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (!array_key_exists($r['skey'], $out)) continue;
            $v = $r['svalue'];
            $out[$r['skey']] = is_array(PHY_SETTING_DEFAULTS[$r['skey']]) ? (json_decode((string) $v, true) ?: PHY_SETTING_DEFAULTS[$r['skey']]) : (int) $v;
        }
    } catch (Throwable $e) { /* table not there yet: defaults */ }
    return $out;
}

/** Validated value for one setting, or throws InvalidArgumentException. */
function phy_setting_clean(string $key, $value)
{
    switch ($key) {
        case 'modalities':
            if (!is_array($value) || !$value) throw new InvalidArgumentException('at least one treatment option is needed');
            $out = []; $seen = []; $max = 0;
            foreach ($value as $m) { $max = max($max, (int) ($m['code'] ?? 0)); }
            foreach ($value as $m) {
                $label = trim((string) ($m['label'] ?? ''));
                if ($label === '') continue;
                if (mb_strlen($label) > 60) throw new InvalidArgumentException('a treatment name is at most 60 characters');
                $code = (int) ($m['code'] ?? 0);
                if ($code <= 0 || isset($seen[$code])) $code = ++$max;   // a new option gets the next free code; codes never change meaning
                $seen[$code] = 1;
                $out[] = ['code' => $code, 'label' => $label, 'active' => empty($m['active']) ? 0 : 1];
            }
            if (!$out) throw new InvalidArgumentException('at least one treatment option is needed');
            if (count($out) > 30) throw new InvalidArgumentException('at most 30 treatment options');
            return $out;
        case 'default_sessions':
            $v = (int) $value; if ($v < 1 || $v > 200) throw new InvalidArgumentException('between 1 and 200 sessions'); return $v;
        case 'default_frequency':
            $v = (int) $value; if (!in_array($v, [1, 2, 3, 4], true)) throw new InvalidArgumentException('not one of the frequencies'); return $v;
        case 'missed_days':
            $v = (int) $value; if ($v < 0 || $v > 60) throw new InvalidArgumentException('between 0 and 60 days'); return $v;
        case 'working_days':
            if (!is_array($value)) throw new InvalidArgumentException('choose the working days');
            $d = array_values(array_unique(array_filter(array_map('intval', $value), fn($x) => $x >= 1 && $x <= 7)));
            sort($d);
            if (!$d) throw new InvalidArgumentException('choose at least one working day');
            return $d;
    }
    throw new InvalidArgumentException('unknown setting');
}
