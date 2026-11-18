<?php
/**
 * Eye-care selftest. READ ONLY. Returns ['database', 'lines' => [[status, message]], 'summary' => [PASS, WARN, FAIL]].
 * $apiBase: URL of eye/api/ for the anonymous-request probes (null skips them, e.g. from the command line).
 * Used by eye/db/selftest.php (a page, like fp/db/selftest.php) and by tests/.
 */
require_once __DIR__ . '/EyeRules.php';
require_once __DIR__ . '/EyeVisitModel.php';

class EyeSelftest
{
    private PDO $db;
    private ?string $apiBase;
    private string $migrationsDir;
    private int $serviceId;
    private string $hostServiceName;

    public function __construct(PDO $db, ?string $apiBase, string $migrationsDir, int $serviceId, string $hostServiceName)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->apiBase = $apiBase;
        $this->migrationsDir = $migrationsDir;
        $this->serviceId = $serviceId;
        $this->hostServiceName = $hostServiceName;
    }

    private function tableExists(string $t): bool
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $s->execute([$t]);
        return (int) $s->fetchColumn() > 0;
    }

    public function run(): array
    {
        $out = [];
        $line = function (string $s, string $m) use (&$out) { $out[] = [$s, $m]; };

        // 1. schema at version: every migration file is in the ledger
        $files = [];
        foreach (glob($this->migrationsDir . '/*.php') ?: [] as $f) if (preg_match('/^(\d{3})_/', basename($f), $m)) $files[$m[1]] = sha1((string) file_get_contents($f));
        ksort($files);
        if (!$this->tableExists('eye_schema_migrations')) {
            $line('FAIL', 'eye_schema_migrations is missing: open db/migrate.php (and ?action=up)');
            return $this->finish($out);
        }
        $led = [];
        foreach ($this->db->query('SELECT version, checksum FROM eye_schema_migrations') as $r) $led[$r['version']] = $r['checksum'];
        $pending = array_diff_key($files, $led);
        $line($pending ? 'FAIL' : 'PASS', count($files) . ' migration(s) on disk, ' . count($pending) . ' pending' . ($pending ? ' (' . implode(', ', array_keys($pending)) . '): open db/migrate.php?action=up' : ''));
        $edited = array_keys(array_filter($files, fn($c, $v) => isset($led[$v]) && $led[$v] !== $c, ARRAY_FILTER_USE_BOTH));
        if ($edited) $line('WARN', 'migration file(s) differ from what was recorded when applied: ' . implode(', ', $edited));

        $need = ['eye_visit', 'eye_complaint', 'eye_assessment', 'eye_appointment'];
        $missing = array_filter($need, fn($t) => !$this->tableExists($t));
        $line($missing ? 'FAIL' : 'PASS', $missing ? 'missing tables: ' . implode(', ', $missing) : 'tables present: ' . implode(', ', $need));
        if ($missing) return $this->finish($out);
        $cols = $this->db->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'eye_visit'")->fetchAll(PDO::FETCH_COLUMN);
        $lack = array_diff(['status', 'completed_at', 'completed_by', 'visit_code'], $cols);
        $line($lack ? 'FAIL' : 'PASS', $lack ? 'eye_visit lacks: ' . implode(', ', $lack) . ' (migration 002)' : 'eye_visit has the completion columns');
        if ($lack) return $this->finish($out);

        // 2. the module is separate from the host: no foreign key from an eye_ table into a host table
        $fk = $this->db->query("SELECT table_name, referenced_table_name FROM information_schema.key_column_usage
                                WHERE table_schema = DATABASE() AND table_name LIKE 'eye\\_%' AND referenced_table_name IS NOT NULL
                                  AND referenced_table_name NOT LIKE 'eye\\_%'")->fetchAll(PDO::FETCH_ASSOC);
        $line($fk ? 'FAIL' : 'PASS', $fk ? 'foreign key into a host table: ' . json_encode($fk) : 'no foreign key from the eye_ tables into host tables');

        // 3. the host service row (host spelling; the screens say Eye-care)
        $s = $this->db->prepare('SELECT service FROM services WHERE id = ?');
        $s->execute([$this->serviceId]);
        $name = (string) $s->fetchColumn();
        $line(strtoupper(trim($name)) === strtoupper($this->hostServiceName) ? 'PASS' : 'FAIL',
              'services.id ' . $this->serviceId . " = '" . $name . "' (expected '" . $this->hostServiceName . "'; the screens say Eye-care)");

        // 4. catalogue
        try {
            $cat = EyeRules::catalogue();
            $n = count(EyeRules::symptomCodes());
            $line($n === 24 && count($cat['assessment_items']) === 11 ? 'PASS' : 'FAIL', "eye-catalogue.json: $n symptom codes (24 expected), " . count($cat['assessment_items']) . ' assessment items (11 expected)');
            if (empty($cat['clinical_signoff']['confirmed'])) $line('WARN', "the question banks are eBuzima's and not yet signed off by the eye nurse / Festus (clinical_signoff.confirmed = false)");
        } catch (Throwable $e) { $line('FAIL', 'catalogue: ' . $e->getMessage()); return $this->finish($out); }

        // 5. every visit belongs to an existing patient and this service
        $bad = $this->db->query('SELECT v.id FROM eye_visit v LEFT JOIN patients p ON p.patient_id = v.patient_id WHERE p.patient_id IS NULL OR v.service_id <> ' . $this->serviceId)->fetchAll(PDO::FETCH_COLUMN);
        $line($bad ? 'FAIL' : 'PASS', $bad ? count($bad) . ' eye_visit row(s) with no such patient or a wrong service: ids ' . implode(',', $bad) : 'every eye_visit belongs to an existing patient and service ' . $this->serviceId);

        // 5b. the appointment book: valid statuses, real patients, no booking before the visit it follows
        $badAp = (int) $this->db->query("SELECT COUNT(*) FROM eye_appointment a LEFT JOIN patients p ON p.patient_id = a.patient_id
                    WHERE p.patient_id IS NULL OR a.status NOT IN ('scheduled','attended','missed','cancelled')
                       OR (a.source_date IS NOT NULL AND a.appt_date <= a.source_date)
                       OR (a.status = 'attended' AND a.attended_date IS NULL)")->fetchColumn();
        $line($badAp ? 'FAIL' : 'PASS', $badAp ? "$badAp eye_appointment row(s) with no such patient, a wrong status, a date not after its visit, or attended with no date" : 'every eye_appointment is consistent (patient, status, date order)');
        $badType = 0;
        foreach ($this->db->query('SELECT DISTINCT appt_type FROM eye_appointment')->fetchAll(PDO::FETCH_COLUMN) as $t) if (!EyeRules::isAppointmentType($t)) $badType++;
        $line($badType ? 'WARN' : 'PASS', $badType ? "$badType appointment type(s) stored that are not in the catalogue" : 'every appointment type is in the catalogue');

        // 6. every visit has a live queue row that day (a queue row removed later is only a WARN: the record stays)
        $nq = $this->db->query('SELECT COUNT(*) FROM eye_visit v WHERE NOT EXISTS (SELECT 1 FROM clientts c WHERE c.client_id = v.patient_id AND c.service_id = v.service_id AND c.`date` = v.visit_date AND (c.deleted IS NULL OR c.deleted = 0))')->fetchColumn();
        $line($nq ? 'WARN' : 'PASS', $nq ? "$nq eye_visit row(s) whose queue row is gone (the queue entry was removed after the record was saved)" : 'every eye_visit has its Eye-care queue row');

        // 7. stored codes are in the catalogue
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

        // 8. items 3 and 4 hold the same answer for both eyes (eBuzima shape, HIE parity)
        $both = array_filter($rows, fn($r) => EyeRules::isBothEyesItem((int) $r['item_no']) && $r['right_code'] !== $r['left_code']);
        $line($both ? 'FAIL' : 'PASS', $both ? count($both) . ' row(s) of item 3 / 4 with different answers for the two eyes' : 'items 3 and 4 hold one answer for both eyes');

        // 9. "Other symptoms" rows have their text
        $oc = EyeRules::otherSymptomCode();
        $noText = $this->db->query("SELECT COUNT(*) FROM eye_complaint c JOIN eye_visit v ON v.id = c.visit_id WHERE c.symptom_code = $oc AND (v.other_symptoms IS NULL OR TRIM(v.other_symptoms) = '')")->fetchColumn();
        $line($noText ? 'FAIL' : 'PASS', $noText ? "$noText visit(s) with 'Other symptoms' ticked and no text" : "every ticked 'Other symptoms' has its text");

        // 10. unanswered assessment rows must not exist; completed records are complete
        $empty = (int) $this->db->query('SELECT COUNT(*) FROM eye_assessment WHERE right_code IS NULL AND left_code IS NULL')->fetchColumn();
        $line($empty ? 'FAIL' : 'PASS', $empty ? "$empty assessment row(s) with both eyes empty (an unanswered item must have no row)" : 'no assessment row without an answer');
        $badDone = (int) $this->db->query("SELECT COUNT(*) FROM eye_visit v WHERE v.status = 'completed' AND (v.completed_at IS NULL OR v.context IS NULL
                      OR EXISTS (SELECT 1 FROM eye_complaint c WHERE c.visit_id = v.id AND c.affected_eye IS NULL))")->fetchColumn();
        $line($badDone ? 'FAIL' : 'PASS', $badDone ? "$badDone completed record(s) that are not complete (no completion time, no context, or a ticked complaint without an eye)" : 'every completed record is complete');
        $open = (int) $this->db->query("SELECT COUNT(*) FROM eye_visit WHERE status <> 'completed' AND visit_date < CURDATE()")->fetchColumn();
        if ($open) $line('WARN', "$open eye record(s) from earlier days were never completed");
        $noEye = (int) $this->db->query('SELECT COUNT(*) FROM eye_complaint c JOIN eye_visit v ON v.id = c.visit_id WHERE c.affected_eye IS NULL AND v.status <> \'completed\'')->fetchColumn();
        if ($noEye) $line('WARN', "$noEye ticked complaint(s) on unfinished records with no affected eye chosen yet (left empty, not defaulted)");

        // 11. the API refuses anonymous requests
        if ($this->apiBase) {
            foreach (['session.php' => 'GET', 'visit.php' => 'POST', 'complaints.php' => 'POST', 'assessment.php' => 'POST', 'worklist.php' => 'GET', 'client.php' => 'GET', 'register.php' => 'GET',
                       'list.php' => 'GET', 'appointments.php' => 'GET', 'dashboard.php' => 'GET', 'patients.php' => 'GET', 'queue.php' => 'POST', 'registry.php' => 'POST', 'locations.php' => 'GET'] as $ep => $method) {
                if ($ep === 'session.php') continue;    // session.php answers anonymous requests on purpose (it reports the login state)
                [$code, $body] = $this->anon($this->apiBase . $ep, $method);
                $line($code === 401 && strpos((string) $body, '"auth"') !== false ? 'PASS' : 'FAIL', "anonymous $method $ep: HTTP " . ($code ?: 'no answer'));
            }
        } else {
            $line('WARN', 'anonymous-request probes skipped (no API base URL)');
        }
        return $this->finish($out);
    }

    private function anon(string $url, string $method): array
    {
        $http = ['method' => $method, 'ignore_errors' => true, 'timeout' => 5];
        if ($method === 'POST') { $http['header'] = "Content-Type: application/json\r\n"; $http['content'] = '{}'; }
        $body = @file_get_contents($url, false, stream_context_create(['http' => $http]));
        $h = $http_response_header ?? [];
        return [($h && preg_match('/\s(\d{3})\s/', $h[0], $m)) ? (int) $m[1] : null, $body];
    }

    private function finish(array $out): array
    {
        $sum = ['PASS' => 0, 'WARN' => 0, 'FAIL' => 0];
        foreach ($out as $l) $sum[$l[0]]++;
        return ['database' => (string) $this->db->query('SELECT DATABASE()')->fetchColumn(), 'lines' => $out, 'summary' => $sum];
    }

    public static function asText(array $r): string
    {
        $t = "Eye-care selftest - {$r['database']} - " . date('Y-m-d H:i') . "\n\n";
        foreach ($r['lines'] as $l) $t .= sprintf("%-4s %s\n", $l[0], $l[1]);
        $status = $r['summary']['FAIL'] ? 'PROBLEMS FOUND' : ($r['summary']['WARN'] ? 'OK (with warnings)' : 'HEALTHY');
        return $t . "\nPASS {$r['summary']['PASS']} - WARN {$r['summary']['WARN']} - FAIL {$r['summary']['FAIL']}\nSTATUS: $status\n";
    }
}
