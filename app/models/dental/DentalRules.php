<?php
/**
 * Dental module (service 9 DENTISTRY): the pure rules. No DB, no output, no session.
 * Spec: PLANS/08-dental/dental-care-requirements.md §2.1, §2.2, §5, §6 phase 2 ("ToothRules pure functions").
 *
 * Everything clinical comes from care/config/dn-catalogue.json, which care/js/care-rules.js
 * (HZ_RULES.dental) also reads, so PHP validation and the JS selector cannot drift apart.
 * Covered by tests/dental/rules_test.php.
 */

final class DentalRules
{
    private static $cat = null;

    /** The catalogue, decoded once. Throws if the file is missing or malformed. */
    public static function catalogue(): array
    {
        if (self::$cat === null) {
            $file = dirname(__DIR__, 3) . '/care/config/dn-catalogue.json';
            $raw = @file_get_contents($file);
            if ($raw === false) throw new RuntimeException('dn-catalogue.json not found');
            $cat = json_decode($raw, true);
            if (!is_array($cat) || empty($cat['fdi']) || empty($cat['act_rules']) || empty($cat['tariff_gap'])) {
                throw new RuntimeException('dn-catalogue.json is malformed');
            }
            self::$cat = $cat;
        }
        return self::$cat;
    }

    /* ---------- FDI ---------- */

    /** Every valid FDI tooth of a dentition ('permanent' | 'primary'). */
    public static function teethOf(string $dentition): array
    {
        $fdi = self::catalogue()['fdi'];
        if (!isset($fdi[$dentition])) return [];
        $out = [];
        foreach ($fdi[$dentition] as $q) foreach ($q as $t) $out[] = (int) $t;
        return $out;
    }

    public static function isValidTooth($tooth): bool
    {
        if (!is_int($tooth) && !(is_string($tooth) && ctype_digit($tooth))) return false;
        $t = (int) $tooth;
        return in_array($t, self::teethOf('permanent'), true) || in_array($t, self::teethOf('primary'), true);
    }

    /** Quadrants 1-4 (permanent) and 5-8 (primary). */
    public static function isValidQuadrant($q): bool
    {
        if (!is_int($q) && !(is_string($q) && ctype_digit($q))) return false;
        $q = (int) $q;
        return $q >= 1 && $q <= 8;
    }

    public static function isValidArch($a): bool
    {
        if (!is_int($a) && !(is_string($a) && ctype_digit($a))) return false;
        return in_array((int) $a, [1, 2], true);
    }

    /** null = blank (allowed); otherwise each letter once, from M O D B L I, in canonical order. */
    public static function normaliseSurface($s): ?string
    {
        if ($s === null) return null;
        $s = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $s));
        if ($s === '') return null;
        $allowed = array_column(self::catalogue()['act_rules']['surfaces'], 'code');
        $seen = [];
        foreach (str_split($s) as $c) {
            if (!in_array($c, $allowed, true)) throw new InvalidArgumentException("Surface '$c' is not one of " . implode(' ', $allowed));
            if (isset($seen[$c])) throw new InvalidArgumentException("Surface '$c' given twice");
            $seen[$c] = true;
        }
        $out = '';
        foreach ($allowed as $c) if (isset($seen[$c])) $out .= $c;
        return $out;
    }

    /**
     * Which dentition is shown FIRST for an age (whole years, as of the visit date).
     * Bands are eBuzima's and NOT yet confirmed by the dentist (catalogue age_bands.confirmed);
     * null age → 'unknown' (the UI then shows both rows, never guesses).
     *   < 6 primary · 6 to < 12 mixed · >= 12 permanent
     */
    public static function bandForAge($years): string
    {
        if ($years === null || $years === '' || !is_numeric($years) || $years < 0) return 'unknown';
        foreach (self::catalogue()['age_bands']['bands'] as $b) {
            $hi = $b['max_years_exclusive'];
            if ($years >= $b['min_years'] && ($hi === null || $years < $hi)) return $b['code'];
        }
        return 'unknown';
    }

    /* ---------- acts ---------- */

    /**
     * Is this host act dental? A set host speciality decides (Dentistry → yes, anything else → no);
     * only an act with no speciality falls back to eBuzima's name rule (catalogue act_rules._source).
     */
    public static function isDentalAct(string $name, ?string $speciality = null): bool
    {
        $r = self::catalogue()['act_rules'];
        $sp = trim((string) $speciality);
        if ($sp !== '') {
            foreach ($r['dental_specialities'] as $d) if (strcasecmp($sp, $d) === 0) return true;
            return false;
        }
        return (bool) preg_match('/' . $r['dental_name_pattern'] . '/i', $name);
    }

    /** 'quadrant' | 'arch' | 'tooth' — what one unit of this act is recorded against. */
    public static function unitOf(string $name): string
    {
        $r = self::catalogue()['act_rules'];
        if (preg_match('/' . $r['per_quadrant_pattern'] . '/i', $name)) return 'quadrant';
        if (preg_match('/' . $r['per_arch_pattern'] . '/i', $name)) return 'arch';
        return 'tooth';
    }

    public static function takesSurface(string $name): bool
    {
        return self::unitOf($name) === 'tooth' && (bool) preg_match('/' . self::catalogue()['act_rules']['filling_pattern'] . '/i', $name);
    }

    /**
     * Validate a full set for one act line. $items: list of ['tooth'|'quadrant'|'arch' => int, 'surface' => ?string].
     * Returns the normalised rows (exactly one of tooth/quadrant/arch set). Throws InvalidArgumentException
     * with a message fit for the user. $quantity is the host line's live quantity: count must be <= quantity.
     * Exception (spec §6 phase 3: "if the host line's quantity drops below the chosen teeth, the control
     * says so and refuses more"): when the stored set is already over the quantity, a set that only
     * REMOVES stored units is accepted, so the line can be brought back in line; anything that adds is not.
     * $stored: the unit numbers currently saved for this order.
     */
    public static function validateSet(string $actName, int $quantity, array $items, array $stored = []): array
    {
        $unit = self::unitOf($actName);
        $surfaceOk = self::takesSurface($actName);
        if (count($items) > $quantity) {
            $keys = array_map(fn($it) => is_array($it) && isset($it[$unit]) && is_scalar($it[$unit]) ? (int) $it[$unit] : -1, $items);
            $stored = array_map('intval', $stored);
            $onlyRemoves = count($items) < count($stored) && !array_diff($keys, $stored);
            if (!$onlyRemoves) {
                throw new InvalidArgumentException('This line is for ' . $quantity . ' ' . self::unitWord($unit, $quantity) .
                    '; ' . count($items) . ' were chosen. Change the quantity on the act line first.');
            }
        }
        $out = []; $seen = [];
        foreach ($items as $i => $it) {
            if (!is_array($it)) throw new InvalidArgumentException('Item ' . ($i + 1) . ' is not an object');
            $row = ['tooth' => null, 'quadrant' => null, 'arch' => null, 'surface' => null];
            $v = $it[$unit] ?? null;
            foreach (['tooth', 'quadrant', 'arch'] as $other) {
                if ($other !== $unit && isset($it[$other]) && $it[$other] !== '' && $it[$other] !== null) {
                    throw new InvalidArgumentException('This act is recorded per ' . $unit . ', not per ' . $other);
                }
            }
            if ($unit === 'tooth' && !self::isValidTooth($v)) throw new InvalidArgumentException("'" . self::show($v) . "' is not an FDI tooth number");
            if ($unit === 'quadrant' && !self::isValidQuadrant($v)) throw new InvalidArgumentException("'" . self::show($v) . "' is not a quadrant (1-8)");
            if ($unit === 'arch' && !self::isValidArch($v)) throw new InvalidArgumentException("'" . self::show($v) . "' is not an arch (1 upper, 2 lower)");
            $v = (int) $v;
            if (isset($seen[$v])) throw new InvalidArgumentException(ucfirst($unit) . ' ' . $v . ' chosen twice');
            $seen[$v] = true;
            $row[$unit] = $v;
            $surf = $it['surface'] ?? null;
            if ($surf !== null && $surf !== '') {
                if (!$surfaceOk) throw new InvalidArgumentException('A surface applies to fillings only');
                $row['surface'] = self::normaliseSurface($surf);
            }
            $out[] = $row;
        }
        return $out;
    }

    public static function unitWord(string $unit, int $n): string
    {
        $w = ['tooth' => ['tooth', 'teeth'], 'quadrant' => ['quadrant', 'quadrants'], 'arch' => ['arch', 'arches']][$unit] ?? ['item', 'items'];
        return $n === 1 ? $w[0] : $w[1];
    }

    private static function show($v): string
    {
        return is_scalar($v) ? (string) $v : gettype($v);
    }

    /* ---------- tariff gap (spec §2.2, D1) ---------- */

    /**
     * Matching key(s) for a procedure / act name: lower-case, accents folded, documented spelling
     * variants replaced, punctuation → space. The second key also drops [...] and (...) asides, so
     * "Frenectomy [frein lingual/ frenectomie ]" meets "Frenectomy". Exact key equality only: no fuzzy
     * match, because "Gross scaling and polishing" and "... per quadrant" are different priced acts.
     */
    public static function nameKeys(string $name): array
    {
        $k1 = self::norm($name);
        $k2 = self::norm(preg_replace('/\[[^\]]*\]|\([^)]*\)/', ' ', $name));
        return array_values(array_unique(array_filter([$k1, $k2], 'strlen')));
    }

    public static function norm(string $s): string
    {
        $s = mb_strtolower(trim($s), 'UTF-8');
        if (class_exists('Normalizer')) {
            $s = Normalizer::normalize($s, Normalizer::FORM_D);
            $s = preg_replace('/\p{Mn}+/u', '', $s);
        } else {
            $s = strtr($s, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'û' => 'u', 'ù' => 'u', 'ç' => 'c']);
        }
        $s = preg_replace('/[^a-z0-9]+/u', ' ', $s);
        $words = preg_split('/\s+/', trim($s), -1, PREG_SPLIT_NO_EMPTY);
        $var = self::catalogue()['tariff_gap']['variants'];
        foreach ($words as &$w) if (isset($var[$w])) $w = $var[$w];
        return implode(' ', $words);
    }

    /**
     * Compare the 56 eBuzima Dentistry names with host acts.
     * $acts: list of ['act_id', 'act', 'speciality'?, 'ta'..'te'?]. Prices are passed through untouched for
     * matched acts and never produced for missing ones.
     */
    public static function tariffGap(array $acts): array
    {
        $index = [];
        foreach ($acts as $a) {
            foreach (self::nameKeys((string) ($a['act'] ?? '')) as $k) $index[$k][] = $a;
        }
        $present = []; $missing = [];
        foreach (self::catalogue()['tariff_gap']['procedures'] as $i => $name) {
            $hits = [];
            foreach (self::nameKeys($name) as $k) foreach ($index[$k] ?? [] as $a) $hits[(int) $a['act_id']] = $a;
            if ($hits) {
                $present[] = ['no' => $i + 1, 'procedure' => $name, 'acts' => array_values($hits)];
            } else {
                $missing[] = ['no' => $i + 1, 'procedure' => $name];
            }
        }
        return ['present' => $present, 'missing' => $missing];
    }
}
