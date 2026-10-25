<?php
require_once __DIR__ . '/../care/ModuleMigrationModel.php';
require_once __DIR__ . '/EyeCatalogue.php';

/** Read-only checks for the eye module. */
class EyeSelftestModel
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
        $line = function (string $s, string $m) use (&$out) { $out[] = ['status' => $s, 'message' => $m]; };
        $eye = new ModuleMigrationModel($this->db, 'eye');
        $st = $eye->status();
        if (!$st['ledger']) {
            $line('FAIL', 'eye_schema_migrations is missing. Run app/api/eye/migrate.php?action=up');
            return $this->finish($out);
        }
        $bad = array_filter($st['migrations'], fn($r) => $r['state'] === 'pending' || $r['state'] === 'applied (file edited!)');
        $line($bad ? 'FAIL' : 'PASS', 'eye: ' . count($st['migrations']) . ' migration(s), ' . count(array_filter($st['migrations'], fn($r) => $r['state'] === 'pending')) . ' pending');
        foreach ($st['migrations'] as $r) {
            if ($r['state'] === 'applied (file edited!)') $line('FAIL', 'migration ' . $r['version'] . ' was edited after it was applied');
            if (!$r['in_db']) $line('FAIL', 'migration ' . $r['version'] . ' is not in the database');
        }
        $need = ['eye_visit', 'eye_complaint', 'eye_assessment'];
        $missing = array_diff($need, $eye->moduleTables());
        $line($missing ? 'FAIL' : 'PASS', $missing ? 'missing tables: ' . implode(', ', $missing) : 'eye_visit, eye_complaint and eye_assessment are present');
        if ($missing) return $this->finish($out);
        $fk = $eye->foreignKeysOutside();
        $line($fk ? 'FAIL' : 'PASS', $fk ? 'A foreign key points outside eye_ tables' : 'no foreign key from eye_ tables into host tables');
        foreach (['uq_eye_visit_visit' => 'eye_visit', 'uq_eye_complaint_symptom' => 'eye_complaint', 'uq_eye_assessment_item' => 'eye_assessment'] as $idx => $t) {
            $s = $this->db->prepare('SELECT NON_UNIQUE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
            $s->execute([$t, $idx]);
            $nu = $s->fetchColumn();
            $line($nu !== false && (int) $nu === 0 ? 'PASS' : 'FAIL', $nu !== false && (int) $nu === 0 ? "unique index $idx" : "unique index $idx is missing");
        }
        $s = $this->db->prepare('SELECT service FROM services WHERE id = ?');
        $s->execute([EyeCatalogue::serviceId()]);
        $name = strtoupper(trim((string) $s->fetchColumn()));
        $want = strtoupper((string) EyeCatalogue::all()['host_service_name']);
        $line($name === $want ? 'PASS' : 'FAIL', 'services.id ' . EyeCatalogue::serviceId() . ' = ' . ($name !== '' ? $name : '(empty)'));
        $syms = EyeCatalogue::symptoms();
        $line(count($syms) === 24 ? 'PASS' : 'FAIL', count($syms) . ' symptom codes in the catalogue');
        $items = EyeCatalogue::all()['assessment_items'];
        $line(count($items) === 11 ? 'PASS' : 'FAIL', count($items) . ' assessment items in the catalogue');
        $signed = !empty(EyeCatalogue::all()['clinical_signoff']['confirmed']);
        $line($signed ? 'PASS' : 'WARN', $signed ? 'clinical wording signed off' : 'clinical wording is not signed off yet');
        $page = (string) @file_get_contents(dirname(__DIR__, 3) . '/opd/opd-adult.php');
        $screenOk = strpos($page, "[42, 'YES'") !== false && strpos($page, "[43, 'NO'") !== false && strpos($page, "[44, 'Pas fait'") !== false;
        $line($screenOk ? 'PASS' : 'FAIL', $screenOk ? 'host Dépistage Œil ids 42, 43 and 44 are unchanged' : 'host Dépistage Œil ids 42, 43 or 44 were not found');
        return $this->finish($out);
    }

    private function finish(array $lines): array
    {
        $fail = count(array_filter($lines, fn($l) => $l['status'] === 'FAIL'));
        $warn = count(array_filter($lines, fn($l) => $l['status'] === 'WARN'));
        return ['ok' => $fail === 0, 'fail' => $fail, 'warn' => $warn, 'lines' => $lines];
    }
}
