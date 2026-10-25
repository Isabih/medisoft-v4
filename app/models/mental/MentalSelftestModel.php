<?php
require_once __DIR__ . '/../care/ModuleMigrationModel.php';
require_once __DIR__ . '/Phq9Rules.php';
require_once __DIR__ . '/MentalCatalogue.php';
require_once __DIR__ . '/MentalRecord.php';

/** Read-only checks for the Mental Health module. */
class MentalSelftestModel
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
        $mh = new ModuleMigrationModel($this->db, 'mental');
        $st = $mh->status();
        if (!$st['ledger']) {
            $line('FAIL', 'mh_schema_migrations missing: run app/api/mental_health/migrate.php?action=up');
            return $this->finish($out);
        }
        $pend = array_filter($st['migrations'], fn($r) => $r['state'] === 'pending');
        $line($pend ? 'FAIL' : 'PASS', 'mental: ' . count($st['migrations']) . ' migration(s), ' . count($pend) . ' pending');
        $need = ['mh_enrolment', 'mh_relative', 'mh_visit', 'mh_mse', 'mh_phq9'];
        $missing = array_diff($need, $mh->moduleTables());
        $line($missing ? 'FAIL' : 'PASS', $missing ? 'missing tables: ' . implode(', ', $missing) : 'tables present');
        if ($missing) return $this->finish($out);
        $fk = $mh->foreignKeysOutside();
        $line($fk ? 'FAIL' : 'PASS', $fk ? 'FK into a host table' : 'no foreign key from mh_ tables into host tables');
        $s = $this->db->prepare('SELECT service FROM services WHERE id = ?');
        $s->execute([MentalRecord::SERVICE_ID]);
        $name = strtoupper(trim((string) $s->fetchColumn()));
        $line($name === 'MENTAL HEALTH' ? 'PASS' : 'FAIL', 'services.id 11 = ' . $name);
        $cat = MentalCatalogue::all();
        $line(count($cat['mse']) === 23 ? 'PASS' : 'FAIL', count($cat['mse']) . ' mental state items');
        $line(count($cat['phq9']) === 9 ? 'PASS' : 'FAIL', count($cat['phq9']) . ' PHQ-9 items');
        $line(count($cat['classification']) === 11 ? 'PASS' : 'FAIL', count($cat['classification']) . ' classifications');
        $scores = [1 => 2, 2 => 2, 3 => 2, 4 => 2, 5 => 2, 6 => 0, 7 => 0, 8 => 0, 9 => 1];
        $sum = Phq9Rules::summarise($scores);
        $line($sum && $sum['algorithm'] === 'mdd_possible' && $sum['total'] === 11 && $sum['item9_positive'] === 1 ? 'PASS' : 'FAIL', 'PHQ-9 Kroenke 2001 sample');
        $line(Phq9Rules::ITEM9_FLAG_APPROVED ? 'FAIL' : 'WARN', 'item-9 flag wording is a placeholder (decision D4)');
        $line('WARN', 'defaulter day counts are not approved (decision D8); the Defaulters view stays unavailable');
        $line('WARN', 'the marriage-question age rule is not approved (decision D9)');
        $line('WARN', 'no Mental Health HMIS section until the programme defines one (decision D12)');
        $dup = (int) $this->db->query('SELECT COUNT(*) FROM (SELECT patient_id FROM mh_enrolment WHERE discharged = 0 GROUP BY patient_id HAVING COUNT(*) > 1) d')->fetchColumn();
        $line($dup === 0 ? 'PASS' : 'FAIL', $dup === 0 ? 'no patient has two open episodes' : "$dup patient(s) have two open episodes");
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
