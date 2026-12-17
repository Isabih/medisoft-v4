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
        $badStop = (int) $this->db->query("SELECT COUNT(*) FROM ipd_mar_stop s
            LEFT JOIN orders o ON o.order_id = s.order_id AND o.type = 'med' AND o.deleted = 0
            LEFT JOIN ipd_admission a ON a.id = s.admission_id AND a.patient_id = CAST(o.client_id AS UNSIGNED)
            WHERE o.order_id IS NULL OR a.id IS NULL")->fetchColumn();
        $pendingAfterStop = (int) $this->db->query('SELECT COUNT(*) FROM ipd_mar_slot sl
            JOIN ipd_mar_stop st ON st.order_id = sl.order_id AND st.admission_id = sl.admission_id
            WHERE sl.status = 1 AND sl.scheduled_at >= st.stopped_at')->fetchColumn();
        $line($badStop === 0 && $pendingAfterStop === 0 ? 'PASS' : 'FAIL', $badStop === 0 && $pendingAfterStop === 0
            ? 'stop rows match a live medicine order and leave no pending dose after the stop'
            : 'a stop row does not match its medicine order, or a pending dose remains after the stop');
        $openExit = (int) $this->db->query("SELECT COUNT(*) FROM ipd_admission a
            JOIN hospitals h ON h.id_hosp = a.hospitals_id
            WHERE a.status = 2 AND (a.discharged_at IS NULL OR h.exit_date IS NULL OR h.exit_date < '1000-01-01' OR DATE(a.discharged_at) <> h.exit_date)")->fetchColumn();
        $line($openExit === 0 ? 'PASS' : 'FAIL', $openExit === 0 ? 'every discharged admission has hospitals.exit_date on the discharge day' : "$openExit discharged admission(s) do not have a matching hospitals.exit_date");
        $cat = IpdCatalogue::all();
        $built = IpdRules::marSlots('1-0-1', '1', '2026-10-25', $cat['mar']['patterns'], (int) $cat['mar']['max_days']);
        $line(!empty($built['ok']) && $built['slots'] === ['2026-10-25 08:00:00', '2026-10-25 20:00:00'] ? 'PASS' : 'FAIL', '1-0-1 uses 08:00 and 20:00');
        $other = IpdRules::marSlots('1-1-1', '1', '2026-10-25', $cat['mar']['patterns'], (int) $cat['mar']['max_days']);
        $line(!empty($other['ok']) && count($other['slots']) === 3 && $other['slots'][1] === '2026-10-25 14:00:00' ? 'PASS' : 'FAIL', '1-1-1 is not given the 1-0-1 clocks');
        $line(IpdRules::marSlots('tds', '5', '2026-10-25', $cat['mar']['patterns'], 90)['ok'] === false ? 'PASS' : 'FAIL', 'an unlisted posology is not given a time');
        $line(($cat['mar']['status'] ?? '') === 'proposed' ? 'WARN' : 'PASS', 'administration clocks are still the proposed schedule (D4), not a confirmed ward policy');
        $oxy = $this->db->query("SELECT act_id, act FROM acts WHERE LOWER(act) LIKE '%oxygen%' AND (LOWER(act) LIKE '%per hour%' OR LOWER(act) LIKE '%par heure%') LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $line($oxy ? 'PASS' : 'WARN', $oxy ? 'oxygen per hour act: ' . $oxy['act'] : 'no oxygen-per-hour act in the catalogue; billing stays unavailable');
        $root = dirname(__DIR__, 3);
        $hmisComponent = @file_get_contents($root . '/hmis/components/hospitalizations.php');
        $hmisModel = @file_get_contents($root . '/app/models/hmis/HmisFormModel.php');
        $hmisReady = is_string($hmisComponent) && is_string($hmisModel)
            && strpos($hmisComponent, "hmis_section('hospitalizations')") !== false
            && strpos($hmisModel, 'FROM ipd_admission') !== false;
        $line($hmisReady ? 'PASS' : 'WARN', $hmisReady
            ? 'IPD admissions are wired into HMIS Hospitalizations monthly counts'
            : 'IPD admission counts are not connected to HMIS Hospitalizations');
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
