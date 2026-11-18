<?php
/**
 * Dental selftest (spec §6 phase 6). Read only. Returns ['database', 'lines' => [[status, msg]], 'summary'].
 * $selfBase: base URL of app/api/dental/ for the anonymous-401 probes (null skips them, e.g. from the CLI).
 */
require_once __DIR__ . '/../care/ModuleMigrationModel.php';
require_once __DIR__ . '/DentalRules.php';
require_once __DIR__ . '/DentalVisitModel.php';

class DentalSelftestModel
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
        $dn = new ModuleMigrationModel($this->db, 'dental');
        $care = new ModuleMigrationModel($this->db, 'care');

        // 1. schema at version
        foreach ([$care, $dn] as $m) {
            $st = $m->status();
            if (!$st['ledger']) { $line('FAIL', "{$m->ledgerName()} missing: run migrate.php?module={$st['module']}&action=up"); continue; }
            $pend = array_filter($st['migrations'], fn($r) => $r['state'] === 'pending');
            $edit = array_filter($st['migrations'], fn($r) => $r['state'] === 'applied (file edited!)');
            $line($pend ? 'FAIL' : 'PASS', "{$st['module']}: " . count($st['migrations']) . ' migration(s), ' . count($pend) . ' pending');
            if ($edit) $line('WARN', "{$st['module']}: migration file(s) edited after being applied: " . implode(', ', array_column($edit, 'version')));
        }
        $have = array_merge($dn->moduleTables(), $care->moduleTables());
        $need = ['dn_visit', 'dn_tooth', 'dn_visit_presumptive', 'dn_act_note', 'care_visit_history'];
        $missing = array_diff($need, $have);
        $line($missing ? 'FAIL' : 'PASS', $missing ? 'missing tables: ' . implode(', ', $missing) : 'tables present: ' . implode(', ', $need));
        if ($missing) return $this->finish($out);

        // 2. no FK into host
        $fk = array_merge($dn->foreignKeysOutside(), $care->foreignKeysOutside());
        $line($fk ? 'FAIL' : 'PASS', $fk ? 'FK into host table(s): ' . json_encode($fk) : 'no foreign key from dn_/care_ tables into host tables');

        // 3. service 9 is DENTISTRY
        $s = $this->db->prepare('SELECT service FROM services WHERE id = ?'); $s->execute([DentalVisitModel::SERVICE_ID]);
        $name = (string) $s->fetchColumn();
        $line(strtoupper(trim($name)) === 'DENTISTRY' ? 'PASS' : 'FAIL', 'services.id ' . DentalVisitModel::SERVICE_ID . " = '" . $name . "'");

        // 4. every tooth row points at an act line of the same patient and date
        $bad = $this->db->query("SELECT t.id, t.order_id FROM dn_tooth t JOIN dn_visit v ON v.id = t.visit_id
            LEFT JOIN orders o ON o.order_id = t.order_id AND o.type = 'soins' AND o.client_id = v.patient_id AND o.`date` = v.visit_date
            WHERE o.order_id IS NULL")->fetchAll(PDO::FETCH_ASSOC);
        $line($bad ? 'FAIL' : 'PASS', $bad ? count($bad) . ' tooth row(s) whose order is not an act of that patient on that date: orders ' . implode(',', array_unique(array_column($bad, 'order_id')))
                                           : 'every dn_tooth.order_id is an act line of the same patient and date');
        $gone = (int) $this->db->query("SELECT COUNT(DISTINCT t.order_id) FROM dn_tooth t JOIN orders o ON o.order_id = t.order_id WHERE o.deleted = 1")->fetchColumn();
        if ($gone) $line('WARN', "$gone act line(s) with teeth were removed from the bill (kept, shown struck through — D5)");

        // 5. valid FDI / quadrant / arch
        $rows = $this->db->query('SELECT id, tooth, quadrant, arch, surface FROM dn_tooth')->fetchAll(PDO::FETCH_ASSOC);
        $inv = array_filter($rows, function ($r) {
            if ($r['tooth'] !== null && !DentalRules::isValidTooth((int) $r['tooth'])) return true;
            if ($r['quadrant'] !== null && !DentalRules::isValidQuadrant((int) $r['quadrant'])) return true;
            if ($r['arch'] !== null && !DentalRules::isValidArch((int) $r['arch'])) return true;
            try { if ($r['surface'] !== null && DentalRules::normaliseSurface($r['surface']) !== $r['surface']) return true; } catch (Throwable $e) { return true; }
            return false;
        });
        $line($inv ? 'FAIL' : 'PASS', $inv ? count($inv) . ' tooth row(s) with an invalid FDI / quadrant / arch / surface' : count($rows) . ' tooth row(s), all valid');

        // 6. teeth per live order <= quantity
        $over = $this->db->query("SELECT t.order_id, COUNT(*) n, o.quantity FROM dn_tooth t JOIN orders o ON o.order_id = t.order_id AND o.deleted = 0
            GROUP BY t.order_id, o.quantity HAVING n > o.quantity")->fetchAll(PDO::FETCH_ASSOC);
        $line($over ? 'WARN' : 'PASS', $over ? count($over) . ' act line(s) with more teeth than their quantity (quantity lowered after teeth were chosen): orders ' . implode(',', array_column($over, 'order_id'))
                                             : 'no act line has more teeth than its quantity');

        // 7. catalogue + pending clinical sign-off
        $cat = DentalRules::catalogue();
        $line(count($cat['tariff_gap']['procedures']) === 56 ? 'PASS' : 'FAIL', 'dn-catalogue.json: ' . count($cat['tariff_gap']['procedures']) . ' eBuzima Dentistry procedures, ' .
              count(DentalRules::teethOf('permanent')) . ' permanent + ' . count(DentalRules::teethOf('primary')) . ' primary teeth');
        if (empty($cat['age_bands']['confirmed'])) $line('WARN', 'age bands are eBuzima\'s, not yet confirmed by the dentist (catalogue age_bands.confirmed = false)');
        if (empty($cat['oral_exam']['confirmed'])) $line('WARN', 'oral exam is Normal/Abnormal + note only: awaiting the dentist\'s exam form (D2)');

        // 8. tariff gap
        $gap = DentalRules::tariffGap($this->db->query('SELECT act_id, act FROM acts')->fetchAll(PDO::FETCH_ASSOC));
        $line($gap['missing'] ? 'WARN' : 'PASS', count($gap['present']) . ' of 56 eBuzima dental procedures exist in acts; ' . count($gap['missing']) . ' missing (care/dn-tarif-gap.php, D1)');

        // 9. anonymous requests are refused
        if ($this->selfBase) {
            foreach (['visit.php', 'teeth.php', 'presumptive.php?action=add', 'migrate.php', '../care/history.php'] as $ep) {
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
        $t = "Dental selftest — {$r['database']} — " . date('Y-m-d H:i') . "\n\n";
        foreach ($r['lines'] as $l) $t .= sprintf("%-4s %s\n", $l[0], $l[1]);
        return $t . "\nPASS {$r['summary']['PASS']} · WARN {$r['summary']['WARN']} · FAIL {$r['summary']['FAIL']}\n";
    }
}
