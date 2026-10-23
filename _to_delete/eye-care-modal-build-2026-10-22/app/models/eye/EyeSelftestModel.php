<?php
/**
 * Eye-care selftest (requirements §6 phase 6). Read only. Returns ['database', 'lines' => [[status, msg]], 'summary'].
 * $selfBase: base URL of app/api/eye/ for the anonymous-401 probes (null skips them, e.g. from the CLI).
 */
require_once __DIR__ . '/../care/ModuleMigrationModel.php';
require_once __DIR__ . '/EyeRules.php';
require_once __DIR__ . '/EyeVisitModel.php';

class EyeSelftestModel
{
    private PDO $db;
    private ?string $selfBase;

    public function __construct(PDO $db, ?string $selfBase = null)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->selfBase = $selfBase;
    }

    public function run(): array
    {
        $out = [];
        $line = function (string $s, string $m) use (&$out) { $out[] = [$s, $m]; };
        $ey = new ModuleMigrationModel($this->db, 'eye');

        // 1. schema at version
        $st = $ey->status();
        if (!$st['ledger']) {
            $line('FAIL', "{$ey->ledgerName()} missing: run migrate.php?module=eye&action=up");
            return $this->finish($out);
        }
        $pend = array_filter($st['migrations'], fn($r) => $r['state'] === 'pending');
        $edit = array_filter($st['migrations'], fn($r) => $r['state'] === 'applied (file edited!)');
        $line($pend ? 'FAIL' : 'PASS', 'eye: ' . count($st['migrations']) . ' migration(s), ' . count($pend) . ' pending');
        if ($edit) $line('WARN', 'eye: migration file(s) edited after being applied: ' . implode(', ', array_column($edit, 'version')));
        $need = ['eye_visit', 'eye_complaint', 'eye_assessment'];
        $missing = array_diff($need, $ey->moduleTables());
        $line($missing ? 'FAIL' : 'PASS', $missing ? 'missing tables: ' . implode(', ', $missing) : 'tables present: ' . implode(', ', $need));
        if ($missing) return $this->finish($out);

        // 2. no FK into host
        $fk = $ey->foreignKeysOutside();
        $line($fk ? 'FAIL' : 'PASS', $fk ? 'FK into host table(s): ' . json_encode($fk) : 'no foreign key from eye_ tables into host tables');

        // 3. service 3 is the host's OPHTALMOLOGY (host spelling; shown to the user as Eye-care)
        $s = $this->db->prepare('SELECT service FROM services WHERE id = ?'); $s->execute([EyeVisitModel::SERVICE_ID]);
        $name = (string) $s->fetchColumn();
        $line(strtoupper(trim($name)) === 'OPHTALMOLOGY' ? 'PASS' : 'FAIL', 'services.id ' . EyeVisitModel::SERVICE_ID . " = '" . $name . "' (host spelling; the screens say Eye-care)");

        // 4. catalogue
        try {
            $cat = EyeRules::catalogue();
            $n = count(EyeRules::symptomCodes());
            $line($n === 24 && count($cat['assessment_items']) === 11 ? 'PASS' : 'FAIL', "eye-catalogue.json: $n symptom codes, " . count($cat['assessment_items']) . ' assessment items');
            if (empty($cat['clinical_signoff']['confirmed'])) $line('WARN', 'question banks are eBuzima\'s, not yet signed off by the eye nurse / Festus (catalogue clinical_signoff.confirmed = false)');
        } catch (Throwable $e) { $line('FAIL', 'catalogue: ' . $e->getMessage()); return $this->finish($out); }

        // 5. every visit belongs to an existing patient, service 3
        $bad = $this->db->query('SELECT v.id FROM eye_visit v LEFT JOIN patients p ON p.patient_id = v.patient_id WHERE p.patient_id IS NULL OR v.service_id <> ' . EyeVisitModel::SERVICE_ID)->fetchAll(PDO::FETCH_COLUMN);
        $line($bad ? 'FAIL' : 'PASS', $bad ? count($bad) . ' eye_visit row(s) with no such patient or a wrong service: ids ' . implode(',', $bad) : 'every eye_visit belongs to an existing patient and service ' . EyeVisitModel::SERVICE_ID);

        // 6. every visit has a live queue row that day (a queue row removed later is a WARN: the data stays)
        $nq = $this->db->query('SELECT COUNT(*) FROM eye_visit v WHERE NOT EXISTS (SELECT 1 FROM clientts c WHERE c.client_id = v.patient_id AND c.service_id = v.service_id AND c.`date` = v.visit_date AND (c.deleted IS NULL OR c.deleted = 0))')->fetchColumn();
        $line($nq ? 'WARN' : 'PASS', $nq ? "$nq eye_visit row(s) whose queue row is gone (queue entry removed after the record was saved)" : 'every eye_visit has its Eye-care queue row');

        // 7. codes in the catalogue
        $codes = [
            'eye_visit.context'          => 'SELECT COUNT(*) FROM eye_visit WHERE context IS NOT NULL AND context NOT IN (' . implode(',', EyeRules::codes('context')) . ')',
            'eye_visit.treatment_type'   => 'SELECT COUNT(*) FROM eye_visit WHERE treatment_type IS NOT NULL AND treatment_type NOT IN (' . implode(',', EyeRules::codes('treatment')) . ')',
            'eye_complaint.symptom_code' => 'SELECT COUNT(*) FROM eye_complaint WHERE symptom_code NOT IN (' . implode(',', EyeRules::symptomCodes()) . ')',
            'eye_complaint.affected_eye' => 'SELECT COUNT(*) FROM eye_complaint WHERE affected_eye IS NOT NULL AND affected_eye NOT IN (' . implode(',', EyeRules::codes('eye')) . ')',
        ];
        $badc = [];
        foreach ($codes as $k => $sql) if ((int) $this->db->query($sql)->fetchColumn()) $badc[] = $k;
        $rows = $this->db->query('SELECT id, item_no, right_code, left_code FROM eye_assessment')->fetchAll(PDO::FETCH_ASSOC);
        $badA = array_filter($rows, function ($r) {
            $no = (int) $r['item_no'];
            if (!EyeRules::item($no)) return true;
            foreach (['right_code', 'left_code'] as $k) if ($r[$k] !== null && !EyeRules::isItemCode($no, $r[$k])) return true;
            return false;
        });
        if ($badA) $badc[] = 'eye_assessment (' . count($badA) . ' row(s))';
        $line($badc ? 'FAIL' : 'PASS', $badc ? 'codes outside the catalogue: ' . implode(', ', $badc) : 'every stored code is in the catalogue (' . count($rows) . ' assessment row(s) checked)');

        // 8. "Other symptoms" rows have text
        $oc = EyeRules::otherSymptomCode();
        $noText = $this->db->query("SELECT COUNT(*) FROM eye_complaint c JOIN eye_visit v ON v.id = c.visit_id WHERE c.symptom_code = $oc AND (v.other_symptoms IS NULL OR TRIM(v.other_symptoms) = '')")->fetchColumn();
        $line($noText ? 'FAIL' : 'PASS', $noText ? "$noText visit(s) with 'Other symptoms' ticked and no text" : "every ticked 'Other symptoms' has its text");

        // 9. unfinished records (information, not an error)
        $noEye = (int) $this->db->query('SELECT COUNT(*) FROM eye_complaint WHERE affected_eye IS NULL')->fetchColumn();
        if ($noEye) $line('WARN', "$noEye ticked complaint(s) with no affected eye chosen yet (left empty, not defaulted)");
        $empty = (int) $this->db->query('SELECT COUNT(*) FROM eye_assessment WHERE right_code IS NULL AND left_code IS NULL')->fetchColumn();
        if ($empty) $line('FAIL', "$empty assessment row(s) with both eyes empty (an unanswered item must have no row)");

        // 10. anonymous requests are refused
        if ($this->selfBase) {
            foreach (['visit.php', 'complaints.php', 'assessment.php', 'migrate.php', '../../../care/api/eye_worklist_extra.php', '../../../care/api/eye_register.php'] as $ep) {
                $code = $this->anonStatus($this->selfBase . $ep);
                $line($code === 401 ? 'PASS' : 'FAIL', "anonymous POST $ep → HTTP " . ($code ?: 'no answer'));
            }
        } else {
            $line('WARN', 'anonymous-401 probes skipped (no base URL)');
        }
        return $this->finish($out);
    }

    private function anonStatus(string $url): ?int
    {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => '{}', 'ignore_errors' => true, 'timeout' => 5]]);
        @file_get_contents($url, false, $ctx);
        $h = $http_response_header ?? [];
        return ($h && preg_match('/\s(\d{3})\s/', $h[0], $m)) ? (int) $m[1] : null;
    }

    private function finish(array $out): array
    {
        $sum = ['PASS' => 0, 'WARN' => 0, 'FAIL' => 0];
        foreach ($out as $l) $sum[$l[0]]++;
        return ['database' => (string) $this->db->query('SELECT DATABASE()')->fetchColumn(), 'lines' => $out, 'summary' => $sum];
    }

    public static function asText(array $r): string
    {
        $t = "Eye-care selftest — {$r['database']} — " . date('Y-m-d H:i') . "\n\n";
        foreach ($r['lines'] as $l) $t .= sprintf("%-4s %s\n", $l[0], $l[1]);
        return $t . "\nPASS {$r['summary']['PASS']} · WARN {$r['summary']['WARN']} · FAIL {$r['summary']['FAIL']}\n";
    }
}
