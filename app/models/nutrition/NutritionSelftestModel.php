<?php
/**
 * NutritionSelftestModel — the module checks itself (PLANS/09-nutrition Phase 6). Read only.
 * Output as the dental selftest: ['database', 'lines' => [[PASS|WARN|FAIL, text]], 'summary'].
 * WARN = an open decision or a gap the centre must fill (not a defect).
 */
require_once __DIR__ . '/NutritionRules.php';
require_once __DIR__ . '/NutritionService.php';
require_once __DIR__ . '/../care/ModuleMigrationModel.php';

class NutritionSelftestModel
{
    private PDO $db;
    private array $lines = [];

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    private function add(bool $ok, string $text, bool $warnOnly = false): void
    {
        $this->lines[] = [$ok ? 'PASS' : ($warnOnly ? 'WARN' : 'FAIL'), $text];
    }

    private static function near(?float $a, float $b, float $tol): bool { return $a !== null && abs($a - $b) <= $tol; }

    public function run(): array
    {
        $this->engine();
        $this->schema();
        $this->service();
        $this->data();
        $sum = ['PASS' => 0, 'WARN' => 0, 'FAIL' => 0];
        foreach ($this->lines as $l) $sum[$l[0]]++;
        return ['database' => (string) $this->db->query('SELECT DATABASE()')->fetchColumn(), 'lines' => $this->lines, 'summary' => $sum];
    }

    private function engine(): void
    {
        foreach (glob(NutritionGrowth::dataDir() . '/*.json') ?: [] as $f) {
            $j = json_decode((string) file_get_contents($f), true);
            $this->add(is_array($j) && !empty($j['source']) && strpos($j['source'], '/blob/') !== false, 'WHO table ' . basename($f) . ' names its source and commit');
        }
        foreach (['wfa_0_5' => 365, 'lhfa_0_5' => 700, 'hcfa_0_5' => 100, 'bfa_0_5' => 1500, 'acfa_0_5' => 400] as $k => $d) {
            foreach ([1, 2] as $sex) {
                $lms = NutritionGrowth::lms($k, $sex, $d, 1);
                $ok = $lms && abs(NutritionGrowth::z($lms[1], $lms, true)) < 1e-9
                    && self::near(NutritionGrowth::z(NutritionGrowth::atZ($lms, 2), $lms, true), 2, 1e-6)
                    && self::near(NutritionGrowth::z(NutritionGrowth::atZ($lms, 3) * 2 - NutritionGrowth::atZ($lms, 2), $lms, true), 4, 1e-6);
                $this->add((bool) $ok, "engine $k sex $sex: median = 0, +2 SD = 2, restricted tail = 4");
            }
        }
        $d12 = (int) round(12 * NutritionGrowth::DAYS_PER_MONTH);
        $b1 = NutritionGrowth::indices(['sex' => 1, 'age_days' => $d12, 'weight' => 7, 'height' => 70, 'recumbent' => true]);
        $this->add(self::near($b1['whz'], -2.33, 0.03) && self::near($b1['haz'], -2.42, 0.03), "eBuzima probe 1 (M 12 mo 70 cm 7 kg): W/L {$b1['whz']} (eBuzima -2.33), H/A {$b1['haz']} (-2.42)");
        $this->add(self::near($b1['waz'], -2.60, 0.03), "eBuzima probe 1 W/A: WHO gives {$b1['waz']}, eBuzima -2.60 (7 kg is just above WHO -3 SD 6.9 kg): eBuzima's value does not match WHO, raise with the MoH", true);
        $b2 = NutritionGrowth::indices(['sex' => 2, 'age_days' => $d12, 'weight' => 9.5, 'height' => 75, 'recumbent' => true]);
        $this->add(self::near($b2['haz'], 0.38, 0.03), "eBuzima probe 2 (F 12 mo 75 cm 9.5 kg) H/A {$b2['haz']} (eBuzima +0.38)");
        $this->add(self::near($b2['whz'], 0.0, 0.05) && self::near($b2['waz'], 0.60, 0.05), "eBuzima probe 2 W/L {$b2['whz']} (eBuzima 0), W/A {$b2['waz']} (eBuzima +0.60): eBuzima's values do not match WHO", true);
        $c = NutritionRules::catalogue();
        $this->add(empty($c['thresholds']['pending_signoff']), 'classification thresholds signed off by the nutritionist (D3/D4)', true);
        $this->add(empty($c['programme_rules']['pending_signoff']), 'defaulter definition signed off (programme_rules)', true);
    }

    private function schema(): void
    {
        $mig = new ModuleMigrationModel($this->db, 'nutrition');
        foreach ($mig->status()['migrations'] as $r) {
            $this->add(in_array($r['state'], ['applied', 'adopted'], true) && $r['in_db'], "migration nutrition {$r['version']} {$r['name']}: {$r['state']}");
        }
        $fk = $mig->foreignKeysOutside();
        $this->add(!$fk, 'no foreign key from a nut_ table into a host table (' . count($fk) . ' found)');
    }

    private function service(): void
    {
        $s = NutritionService::status($this->db);
        $this->add($s['registered'], 'Nutrition service in `services`: ' . $s['state'] . ($s['id'] ? " (id {$s['id']})" : ''));
        $words = NutritionRules::catalogue()['product_keywords']['words'];
        $st = $this->db->prepare('SELECT COUNT(*) FROM products WHERE ' . implode(' OR ', array_fill(0, count($words), 'UPPER(description) LIKE ?')));
        $st->execute(array_map(fn($w) => "%$w%", $words));
        $n = (int) $st->fetchColumn();
        $this->add($n > 0, $n ? "$n nutrition products in the host product list" : 'no nutrition product (RUTF, FBF/CSB+, Ongera, milk) in `products`: the distribution ledger cannot be used until they are added (D6)', true);
    }

    private function data(): void
    {
        if (!(new ModuleMigrationModel($this->db, 'nutrition'))->tableExists('nut_enrolment')) return;
        $q = fn(string $sql) => (int) $this->db->query($sql)->fetchColumn();
        $this->add($q('SELECT COUNT(*) FROM (SELECT patient_id FROM nut_enrolment WHERE status = 1 GROUP BY patient_id HAVING COUNT(*) > 1) t') === 0, 'one open episode per patient');
        $n = $q("SELECT COUNT(*) FROM nut_distribution d LEFT JOIN orders o ON o.order_id = d.order_id WHERE o.order_id IS NULL OR o.deleted <> 0 OR o.client_id <> d.patient_id OR o.item <> d.product_id");
        $this->add($n === 0, "every distribution points at a live host dispensing of the same patient and product ($n do not)");
        $n = $q('SELECT COUNT(*) FROM nut_anthro WHERE ABS(whz) > 6 OR ABS(waz) > 6 OR ABS(haz) > 6 OR ABS(bmiz) > 6 OR ABS(hcz) > 6');
        $this->add($n === 0, "stored z-scores within -6..+6 ($n outside)", true);
        $n = $q("SELECT COUNT(*) FROM nut_anthro a JOIN vital_sign v ON v.patient_id = a.patient_id AND v.`date` = a.measured_at AND v.vital_id = 3
                 WHERE a.weight IS NOT NULL AND ABS(v.`value` - a.weight) > 0.001
                   AND v.vital_sign_id = (SELECT MAX(x.vital_sign_id) FROM vital_sign x WHERE x.patient_id = a.patient_id AND x.`date` = a.measured_at AND x.vital_id = 3)");
        $this->add($n === 0, "no measurement disagrees with the host weight of the same day ($n do)", true);
    }

    public static function asText(array $r): string
    {
        $s = "Nutrition selftest — database {$r['database']}\n\n";
        foreach ($r['lines'] as $l) $s .= str_pad($l[0], 6) . $l[1] . "\n";
        return $s . "\nPASS {$r['summary']['PASS']} · WARN {$r['summary']['WARN']} · FAIL {$r['summary']['FAIL']}\n";
    }
}
