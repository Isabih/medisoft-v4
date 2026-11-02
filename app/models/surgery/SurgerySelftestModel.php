<?php
require_once __DIR__ . '/../care/ModuleMigrationModel.php';
require_once __DIR__ . '/SurgeryCatalogue.php';
require_once __DIR__ . '/SurgeryRules.php';
require_once __DIR__ . '/../care/VisitHistoryModel.php';

/** Read-only checks for the Surgery module (PLANS/12-surgery). */
class SurgerySelftestModel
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
        $sg = new ModuleMigrationModel($this->db, 'surgery');
        $st = $sg->status();
        if (!$st['ledger']) {
            $line('FAIL', 'sg_schema_migrations missing: run app/api/surgery/migrate.php?action=up');
            return $this->finish($out);
        }
        $pend = array_filter($st['migrations'], fn($r) => $r['state'] === 'pending');
        $line($pend ? 'FAIL' : 'PASS', 'surgery: ' . count($st['migrations']) . ' migration(s), ' . count($pend) . ' pending');
        $missing = array_diff(['sg_procedure', 'sg_checklist'], $sg->moduleTables());
        $line($missing ? 'FAIL' : 'PASS', $missing ? 'missing tables: ' . implode(', ', $missing) : 'tables present');
        if ($missing) return $this->finish($out);
        $fk = $sg->foreignKeysOutside();
        $line($fk ? 'FAIL' : 'PASS', $fk ? 'FK into a host table' : 'no foreign key from sg_ tables into host tables');
        $line((new ModuleMigrationModel($this->db, 'care'))->tableExists('care_visit_history') ? 'PASS' : 'FAIL', 'care_visit_history present (shared History)');
        $line(in_array(8, VisitHistoryModel::SERVICES, true) ? 'PASS' : 'FAIL', 'service 8 may write the shared History');
        $s = $this->db->prepare('SELECT service FROM services WHERE id = 8');
        $s->execute();
        $name = strtoupper(trim((string) $s->fetchColumn()));
        $line($name === 'SURGERY' ? 'PASS' : 'FAIL', 'services.id 8 = ' . $name);
        $items = SurgeryCatalogue::checklistItems();
        $line(count($items) === 12 ? 'PASS' : 'FAIL', count($items) . ' checklist items');
        $line(count(SurgeryRules::missing([], [])) > 0 ? 'PASS' : 'FAIL', 'an empty record cannot be completed');
        $cat = SurgeryCatalogue::all();
        $line(!empty($cat['clinical_signoff']['confirmed']) ? 'PASS' : 'WARN', 'field list and completion rules not yet signed off clinically (decisions S2, S3)');
        $line('WARN', 'no Surgery HMIS section yet (decision S7)');
        $orphans = (int) $this->db->query('SELECT COUNT(*) FROM sg_procedure p LEFT JOIN patients x ON x.patient_id = p.patient_id WHERE x.patient_id IS NULL')->fetchColumn();
        $line($orphans === 0 ? 'PASS' : 'FAIL', $orphans === 0 ? 'every procedure points at an existing patient' : "$orphans procedure(s) point at an unknown patient");
        $dup = (int) $this->db->query('SELECT COUNT(*) FROM (SELECT order_id FROM sg_procedure WHERE deleted = 0 AND order_id IS NOT NULL GROUP BY order_id HAVING COUNT(*) > 1) d')->fetchColumn();
        $line($dup === 0 ? 'PASS' : 'FAIL', $dup === 0 ? 'no billed act has two surgical records' : "$dup billed act(s) have two surgical records");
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
