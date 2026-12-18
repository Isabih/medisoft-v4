<?php
require_once __DIR__ . '/../care/ModuleMigrationModel.php';
require_once __DIR__ . '/../../api/physio/_settings.php';

/** Read-only checks for the Physiotherapy module (service 15, 18 Dec 2026). Writes nothing. */
class PhysioSelftestModel
{
    const TABLES = ['phy_exam', 'phy_settings'];
    const FILES = ['care/physio.php', 'care/js/physio-modal.js', 'care/js/physio-pages.js', 'care/css/physio.css', 'care/css/physio-pages.css',
                   'app/api/physio/exam.php', 'app/api/physio/reports.php', 'app/api/physio/settings.php', 'app/api/physio/_settings.php',
                   'db/migrations/physio/001_phy_core.php', 'db/migrations/2026_12_18_phy_exam.sql', 'db/migrations/2026_12_18_phy_settings.sql'];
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
        $root = realpath(__DIR__ . '/../../..');
        $miss = array_values(array_filter(self::FILES, fn($f) => !is_file($root . '/' . $f)));
        $line($miss ? 'FAIL' : 'PASS', $miss ? 'missing files: ' . implode(', ', $miss) : count(self::FILES) . ' module files present');

        $m = new ModuleMigrationModel($this->db, 'physio');
        $st = $m->status();
        $pend = array_filter($st['migrations'], fn($r) => $r['state'] === 'pending');
        $line(!$st['ledger'] ? 'WARN' : ($pend ? 'FAIL' : 'PASS'), !$st['ledger'] ? 'phy_schema_migrations not created yet (opening this page repairs it)' : 'physio: ' . count($st['migrations']) . ' migration(s), ' . count($pend) . ' pending');
        $missing = array_diff(self::TABLES, $m->moduleTables());
        $line($missing ? 'FAIL' : 'PASS', $missing ? 'missing tables: ' . implode(', ', $missing) : 'tables present: ' . implode(', ', self::TABLES));
        if ($missing) return $this->finish($out);
        $need = ['patient_id', 'visit_date', 'service', 'pain_score', 'physio_diagnosis', 'plan_modalities', 'sessions_planned', 'session_frequency', 'next_rdv'];
        $cols = array_diff($need, $m->columns('phy_exam'));
        $line($cols ? 'FAIL' : 'PASS', $cols ? 'phy_exam is missing: ' . implode(', ', $cols) : 'phy_exam columns complete');
        $fk = $m->foreignKeysOutside();
        $line($fk ? 'FAIL' : 'PASS', $fk ? 'a phy_ table has a foreign key into a host table' : 'no foreign key from phy_ tables into host tables');

        try {
            $sql = $this->db->query("SELECT filename, status FROM _medisoft_sql_migrations WHERE filename LIKE '2026_12_18_phy_%'")->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach (['2026_12_18_phy_exam.sql', '2026_12_18_phy_settings.sql'] as $f)
                $line(($sql[$f] ?? '') === 'applied' ? 'PASS' : 'WARN', 'auto migration ' . $f . ': ' . ($sql[$f] ?? 'not run yet'));
        } catch (Throwable $e) {
            $line('WARN', 'auto migration ledger (_medisoft_sql_migrations) could not be read');
        }

        $s = $this->db->prepare('SELECT service FROM services WHERE id = 15');
        $s->execute();
        $name = strtoupper(trim((string) $s->fetchColumn()));
        $line(strpos($name, 'PHYSIO') !== false ? 'PASS' : 'FAIL', 'services.id 15 = ' . ($name !== '' ? $name : '(missing)'));

        $keys = $this->db->query('SELECT skey FROM phy_settings')->fetchAll(PDO::FETCH_COLUMN);
        $noKey = array_diff(array_keys(PHY_SETTING_DEFAULTS), $keys);
        $line($noKey ? 'WARN' : 'PASS', $noKey ? 'settings using the default (not saved yet): ' . implode(', ', $noKey) : 'all ' . count(PHY_SETTING_DEFAULTS) . ' settings saved');
        $set = phy_settings($this->db);
        $active = array_filter($set['modalities'], fn($x) => !empty($x['active']));
        $line($active ? 'PASS' : 'FAIL', count($active) . ' treatment option(s) in use, ' . (count($set['modalities']) - count($active)) . ' switched off');
        $line($set['working_days'] ? 'PASS' : 'FAIL', 'working days: ' . implode(', ', array_map(fn($d) => ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][$d] ?? $d, $set['working_days'])));
        $line('PASS', 'missed-RDV rule: missed after ' . $set['missed_days'] . ' day(s); default ' . $set['default_sessions'] . ' sessions');

        $orph = (int) $this->db->query('SELECT COUNT(*) FROM phy_exam e LEFT JOIN patients p ON p.patient_id = e.patient_id WHERE p.patient_id IS NULL')->fetchColumn();
        $line($orph === 0 ? 'PASS' : 'FAIL', $orph === 0 ? 'every exam points at an existing patient' : "$orph exam(s) point at an unknown patient");
        $back = (int) $this->db->query('SELECT COUNT(*) FROM phy_exam WHERE next_rdv IS NOT NULL AND next_rdv <= visit_date')->fetchColumn();
        $line($back === 0 ? 'PASS' : 'WARN', $back === 0 ? 'every next RDV is after its visit' : "$back exam(s) have a next RDV on or before the visit date");
        $badPain = (int) $this->db->query('SELECT COUNT(*) FROM phy_exam WHERE pain_score > 10 OR strength_grade > 5')->fetchColumn();
        $line($badPain === 0 ? 'PASS' : 'FAIL', $badPain === 0 ? 'pain scores and strength grades in range' : "$badPain exam(s) with an out-of-range score");
        $n = (int) $this->db->query('SELECT COUNT(*) FROM phy_exam')->fetchColumn();
        $line('PASS', $n . ' physio exam(s) recorded');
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
