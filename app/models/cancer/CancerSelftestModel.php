<?php
require_once __DIR__ . '/../care/ModuleMigrationModel.php';
require_once __DIR__ . '/CancerService.php';
require_once __DIR__ . '/CancerAccess.php';
require_once __DIR__ . '/CancerRules.php';
require_once __DIR__ . '/CancerHostRepair.php';

/** Read-only checks for the Cancer Screening module. */
class CancerSelftestModel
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
        $line = function (string $s, string $m) use (&$out) {
            $out[] = ['status' => $s, 'message' => $m];
        };

        $mig = new ModuleMigrationModel($this->db, 'cancer');
        $st = $mig->status();
        if (!$st['ledger']) {
            $line('FAIL', 'cancer_schema_migrations missing: run Settings → Cancer Screening, or app/api/cancer/migrate.php?action=up');

            return $this->finish($out);
        }
        $pending = array_filter($st['migrations'], fn ($r) => $r['state'] === 'pending');
        $line($pending ? 'FAIL' : 'PASS', 'cancer: ' . count($st['migrations']) . ' migration(s), ' . count($pending) . ' pending');

        $need = [
            'cancer_visit', 'cancer_cervical', 'cancer_cervical_followup', 'cancer_hpv_lab',
            'cancer_breast', 'cancer_breast_us_request', 'cancer_breast_us_report',
        ];
        $missing = array_diff($need, $mig->moduleTables());
        $line($missing ? 'FAIL' : 'PASS', $missing ? 'missing tables: ' . implode(', ', $missing) : 'all cancer_ clinical tables present');
        if ($missing) {
            return $this->finish($out);
        }

        $fk = $mig->foreignKeysOutside();
        $line($fk ? 'FAIL' : 'PASS', $fk ? 'A foreign key points outside cancer_ tables' : 'no foreign key from cancer_ into host tables');

        $svc = CancerService::status($this->db);
        $line($svc['registered'] ? 'PASS' : 'FAIL', $svc['registered']
            ? 'services CANCER SCREENING id=' . $svc['id']
            : 'CANCER SCREENING service is not registered (' . $svc['state'] . ')');

        $root = realpath(__DIR__ . '/../../..');
        $files = [
            'cancer/cancer-care.php',
            'care/api/cancer_worklist_extra.php',
            'app/api/cancer/visit.php',
            'app/controllers/cancer/CancerController.php',
            'applications1x.php',
        ];
        foreach ($files as $f) {
            $ok = $root && is_file($root . '/' . $f);
            $line($ok ? 'PASS' : 'FAIL', $ok ? "file $f" : "missing file $f");
        }
        $apps = (string) @file_get_contents($root . '/applications1x.php');
        $tile = strpos($apps, 'CANCER SCREENING') !== false && strpos($apps, 'CancerService') !== false;
        $line($tile ? 'PASS' : 'WARN', $tile ? 'Clinical Services tile wires CancerService' : 'applications1x.php has no CANCER SCREENING tile');

        $wl = (string) @file_get_contents($root . '/care/config/worklist-profiles.php');
        $line(strpos($wl, 'cancer-care.php') !== false ? 'PASS' : 'FAIL', 'worklist profile points at cancer-care.php');

        $acts = $this->db->query("SELECT COUNT(*) FROM acts WHERE code IN ('CAN-CONS','CAN-FU','CAN-HPV','CAN-BUS')")->fetchColumn();
        $line((int) $acts >= 2 ? 'PASS' : 'WARN', (int) $acts . ' cancer act(s) seeded (CAN-CONS/CAN-FU/CAN-HPV/CAN-BUS)');

        $ct = CancerHostRepair::clienttsMouvementStatus($this->db);
        $line($ct['ok'] ? 'PASS' : 'FAIL', 'clientts.mouvement_id: ' . $ct['detail']
            . ($ct['ok'] ? '' : ' (reception add_service fails with HY000/1364 until repaired)'));

        $line(CancerRules::validDate(date('Y-m-d')) ? 'PASS' : 'FAIL', 'CancerRules date helper');
        $line(CancerAccess::canWrite('nurse') ? 'PASS' : 'FAIL', 'nurse may write cancer records');
        $line(!CancerAccess::canWrite('reception') ? 'PASS' : 'FAIL', 'reception may not write cancer records');

        return $this->finish($out);
    }

    private function finish(array $lines): array
    {
        $fail = count(array_filter($lines, fn ($l) => $l['status'] === 'FAIL'));
        $warn = count(array_filter($lines, fn ($l) => $l['status'] === 'WARN'));

        return [
            'ok' => $fail === 0,
            'fail' => $fail,
            'warn' => $warn,
            'summary' => ($fail === 0 ? 'PASS' : 'FAIL') . " ($fail fail, $warn warn)",
            'lines' => $lines,
        ];
    }
}
