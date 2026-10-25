<?php
require_once __DIR__ . '/../care/ModuleMigrationModel.php';
require_once __DIR__ . '/IpdCatalogue.php';
require_once __DIR__ . '/IpdRules.php';

/** Read-only checks for the inpatient module. */
class IpdSelftestModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function run(): array
    {
        $out = [];
        $line = function (string $s, string $m) use (&$out) { $out[] = [$s, $m]; };
        $ipd = new ModuleMigrationModel($this->db, 'ipd');
        $st = $ipd->status();
        if (!$st['ledger']) {
            $line('FAIL', 'ipd_schema_migrations missing: run Settings → Database Migrations, or app/api/ipd/migrate.php?action=up');
            return $this->finish($out);
        }
        $pend = array_filter($st['migrations'], fn($r) => $r['state'] === 'pending');
        $line($pend ? 'FAIL' : 'PASS', 'inpatient: ' . count($st['migrations']) . ' migration(s), ' . count($pend) . ' pending');
        $need = ['ipd_room', 'ipd_bed', 'ipd_admission', 'ipd_transfer', 'ipd_mar_slot', 'ipd_mar_stop', 'ipd_observation', 'ipd_oxygen', 'ipd_therapy'];
        $missing = array_diff($need, $ipd->moduleTables());
        $line($missing ? 'FAIL' : 'PASS', $missing ? 'missing tables: ' . implode(', ', $missing) : 'tables present');
        if ($missing) return $this->finish($out);
        $fk = $ipd->foreignKeysOutside();
        $line($fk ? 'FAIL' : 'PASS', $fk ? 'FK into a host table' : 'no foreign key from ipd_ tables into host tables');
        $care = new ModuleMigrationModel($this->db, 'care');
        $line($care->tableExists('care_visit_history') ? 'PASS' : 'WARN', $care->tableExists('care_visit_history') ? 'shared history table is present' : 'care_visit_history is not installed');
        $line($care->tableExists('care_physical_exam') ? 'PASS' : 'WARN', $care->tableExists('care_physical_exam') ? 'shared physical exam table is present' : 'care_physical_exam is not installed');
        $dupP = (int) $this->db->query('SELECT COUNT(*) FROM (SELECT patient_id FROM ipd_admission WHERE status = 1 GROUP BY patient_id HAVING COUNT(*) > 1) d')->fetchColumn();
        $dupB = (int) $this->db->query('SELECT COUNT(*) FROM (SELECT bed_id FROM ipd_admission WHERE status = 1 AND bed_id IS NOT NULL GROUP BY bed_id HAVING COUNT(*) > 1) d')->fetchColumn();
        $line($dupP === 0 ? 'PASS' : 'FAIL', $dupP === 0 ? 'no patient has two open admissions' : "$dupP patient(s) have two open admissions");
        $line($dupB === 0 ? 'PASS' : 'FAIL', $dupB === 0 ? 'no bed has two open admissions' : "$dupB bed(s) have two open admissions");
        $orphan = (int) $this->db->query('SELECT COUNT(*) FROM ipd_admission a LEFT JOIN hospitals h ON h.id_hosp = a.hospitals_id WHERE h.id_hosp IS NULL')->fetchColumn();
        $line($orphan === 0 ? 'PASS' : 'FAIL', $orphan === 0 ? 'every admission points at a hospitals row' : "$orphan admission(s) have no hospitals row");
        $badMed = (int) $this->db->query("SELECT COUNT(*) FROM ipd_mar_slot s LEFT JOIN orders o ON o.order_id = s.order_id AND o.type = 'med' AND o.deleted = 0 WHERE o.order_id IS NULL")->fetchColumn();
        $line($badMed === 0 ? 'PASS' : 'FAIL', $badMed === 0 ? 'every MAR slot points at a live medicine order' : "$badMed slot(s) are not live medicine orders");
        $cat = IpdCatalogue::all();
        $built = IpdRules::marSlots('1-0-1', '1', '2026-10-25', $cat['mar']['patterns'], (int) $cat['mar']['max_days']);
        $line(!empty($built['ok']) && $built['slots'] === ['2026-10-25 08:00:00', '2026-10-25 20:00:00'] ? 'PASS' : 'FAIL', '1-0-1 uses 08:00 and 20:00');
        $other = IpdRules::marSlots('1-1-1', '1', '2026-10-25', $cat['mar']['patterns'], (int) $cat['mar']['max_days']);
        $line(!empty($other['ok']) && count($other['slots']) === 3 && $other['slots'][1] === '2026-10-25 14:00:00' ? 'PASS' : 'FAIL', '1-1-1 is not given the 1-0-1 clocks');
        $line(IpdRules::marSlots('tds', '5', '2026-10-25', $cat['mar']['patterns'], 90)['ok'] === false ? 'PASS' : 'FAIL', 'an unlisted posology is not given a time');
        $line(($cat['mar']['status'] ?? '') === 'proposed' ? 'WARN' : 'PASS', 'administration clocks are still the proposed schedule (D4), not a confirmed ward policy');
        $oxy = $this->db->query("SELECT act_id, act FROM acts WHERE LOWER(act) LIKE '%oxygen%' AND (LOWER(act) LIKE '%per hour%' OR LOWER(act) LIKE '%par heure%') LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $line($oxy ? 'PASS' : 'WARN', $oxy ? 'oxygen per hour act: ' . $oxy['act'] : 'no oxygen-per-hour act in the catalogue; billing stays unavailable');
        $line('WARN', 'no HMIS inpatient section was identified, so no HMIS report is produced');
        return $this->finish($out);
    }

    private function finish(array $lines): array
    {
        $pass = count(array_filter($lines, fn($l) => $l[0] === 'PASS'));
        $fail = count(array_filter($lines, fn($l) => $l[0] === 'FAIL'));
        $warn = count(array_filter($lines, fn($l) => $l[0] === 'WARN'));
        return ['database' => (string) $this->db->query('SELECT DATABASE()')->fetchColumn(), 'lines' => $lines, 'summary' => compact('pass', 'fail', 'warn')];
    }
}
