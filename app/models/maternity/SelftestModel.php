<?php
require_once __DIR__ . '/MigrationModel.php';
require_once __DIR__ . '/MaternityRecordModel.php';
require_once __DIR__ . '/SurveillanceModel.php';
require_once __DIR__ . '/GynecologyModel.php';
require_once __DIR__ . '/NewbornModel.php';
require_once __DIR__ . '/NewbornDisabilityModel.php';
require_once __DIR__ . '/PostpartumModel.php';
require_once __DIR__ . '/PostnatalModel.php';
require_once __DIR__ . '/TransferModel.php';

/**
 * SelftestModel — read-only checks that the maternity module and this database agree
 * (28 Sep 2026). One PASS / WARN / FAIL per line. Grows with each phase.
 */
class SelftestModel
{
    private PDO $db;
    private MigrationModel $mig;
    private string $root;     // medisoft root on disk

    /** child tables whose allow-list now lives in a model (checked column-for-column) */
    const MODELS = ['surveillance' => SurveillanceModel::class, 'gynecology' => GynecologyModel::class,
        'newborn_details' => NewbornModel::class, 'newborn_disability' => NewbornDisabilityModel::class,
        'postpartum' => PostpartumModel::class, 'postnatal' => PostnatalModel::class, 'maternity_transfer' => TransferModel::class];

    /** child tables with the columns their (legacy) save endpoints write; a table listed in MODELS uses the model's FIELDS instead */
    const CHILD_TABLES = [
        'surveillance'    => ['done_on', 'bp_diastolic', 'bp_systolic', 'temperature', 'heart_rate', 'fhr', 'state_membrane', 'date_time_membrane', 'quanttity_amniotic', 'color_amniotic', 'odor_amniotic', 'molding', 'cervical_duratation', 'head_descent', 'duration_sec', 'duration_min', 'observation', 'user_id'],
        'gynecology'      => ['sfh', 'fhr', 'contraction_sec', 'contraction_min', 'state_mebrane', 'date_time_membrane', 'quantity_amniotic', 'colour_amniotic', 'odor_amniotic', 'inspection', 'sub_public_angle', 'cervical_position', 'head_descent', 'cervical_consistancy', 'cervical_dilatation', 'feotus_presentation', 'specify_feotus_presentation', 'molding', 'sacral_promontary', 'Coccygeal_mobility', 'user_id', 'created_at'],
        'newborn_details' => [],      // checked through NewbornModel::FIELDS (Phase 3)
        'newborn_disability' => [],   // checked through NewbornDisabilityModel::FIELDS (Phase 3)
        'postpartum'      => [],      // checked through PostpartumModel::FIELDS (Phase 4)
        'postnatal'       => [],      // checked through PostnatalModel::FIELDS (Phase 4)
        'delivery_provider' => ['provider_name', 'provider_title', 'patient_id'],
        'progress_note'   => ['practitioner', 'consultation', 'date_time', 'subjective', 'objective', 'assessment', 'plan'],
        'maternity_cpon'  => ['section', 'complaint', 'row_index', 'cpon1', 'cpon2', 'cpon3', 'cpon4', 'overall_comment_cpon1', 'overall_comment_cpon4', 'next_consultation'],
        'maternity_discharge' => ['client_id', 'date', 'discharged_at', 'discharged_by'],
        'maternity_transfer' => [],   // checked through TransferModel::FIELDS (Phase 5)
    ];

    /** staging views whose .autosave data-fields must all be in MaternityRecordModel::FIELDS */
    const AUTOSAVE_VIEWS = [
        'labour-guide/mothers-details-hearts.php', 'labour-guide/hospitalization-hearts.php',
        'labour-guide/newborn-hearts.php', 'labour-guide/postpartum-hearts.php', 'labour-guide/delivery-hearts.php',
        'labour-guide/discharge.php',
    ];

    public function __construct(PDO $db, string $root)
    {
        $this->db = $db; $this->mig = new MigrationModel($db); $this->root = rtrim($root, '/\\');
    }

    public function run(): array
    {
        $out = [];
        $line = function (string $status, string $msg) use (&$out) { $out[] = [$status, $msg]; };

        // 1. migrations
        try {
            $st = $this->mig->status();
            $pending = array_filter($st['migrations'], fn($r) => $r['state'] === 'pending');
            $edited  = array_filter($st['migrations'], fn($r) => str_contains($r['state'], 'edited'));
            $line($st['ledger'] ? 'PASS' : 'FAIL', 'migration ledger ' . ($st['ledger'] ? 'present' : 'MISSING (run migrate.php?action=adopt)'));
            $line($pending ? 'FAIL' : 'PASS', $pending ? 'pending migrations: ' . implode(', ', array_column($pending, 'version')) : 'schema at version ' . end($st['migrations'])['version']);
            if ($edited) $line('WARN', 'migration files edited after apply: ' . implode(', ', array_column($edited, 'version')));
        } catch (Throwable $e) { $line('FAIL', 'migration status: ' . $e->getMessage()); }

        // 2. tables
        foreach (array_merge(['maternity'], array_keys(self::CHILD_TABLES)) as $t) {
            $line($this->mig->tableExists($t) ? 'PASS' : 'FAIL', "table $t");
        }

        // 3. maternity model allow-list vs live columns
        $live = $this->mig->columns('maternity');
        $missing = array_values(array_diff(MaternityRecordModel::FIELDS, $live));
        $line($missing ? 'FAIL' : 'PASS', $missing ? 'maternity model fields WITHOUT a column: ' . implode(', ', $missing) : 'every maternity model field has a column (' . count(MaternityRecordModel::FIELDS) . ')');

        // 4. child tables: endpoint columns vs live
        foreach (self::CHILD_TABLES as $t => $cols) {
            if (!$this->mig->tableExists($t)) continue;
            $src = isset(self::MODELS[$t]) ? 'model' : 'endpoint';
            if (isset(self::MODELS[$t])) $cols = (self::MODELS[$t])::FIELDS;
            $m = array_values(array_diff($cols, $this->mig->columns($t)));
            $line($m ? 'FAIL' : 'PASS', $m ? "$t $src fields WITHOUT a column: " . implode(', ', $m) : "$t $src fields all have a column (" . count($cols) . ')');
        }

        // 5. staging views: every .autosave data-field is in the model
        foreach (self::AUTOSAVE_VIEWS as $rel) {
            $f = $this->root . '/' . $rel;
            if (!is_file($f)) { $line('WARN', "view not found: $rel"); continue; }
            $src = file_get_contents($f);
            preg_match_all('/<(?:input|select|textarea)\b[^>]*\bclass="[^"]*\bautosave\b[^"]*"[^>]*\bdata-field="([^"]+)"/i', $src, $a);
            preg_match_all('/<(?:input|select|textarea)\b[^>]*\bdata-field="([^"]+)"[^>]*\bclass="[^"]*\bautosave\b[^"]*"/i', $src, $b);
            $fields = array_values(array_filter(array_unique(array_merge($a[1], $b[1])), fn($x) => !str_contains($x, '$') && !str_contains($x, '<?')));   // skip PHP-built names
            $bad = array_values(array_filter($fields, fn($x) => !MaternityRecordModel::isAllowed($x)));
            $line($bad ? 'FAIL' : 'PASS', $bad ? "$rel autosave fields not in model: " . implode(', ', $bad) : "$rel: " . count($fields) . ' autosave fields all in model');
        }

        // 6b. the disability screen hangs off a baby, not off the mother
        if ($this->mig->tableExists('newborn_disability') && $this->mig->tableExists('newborn_details')) {
            $n = (int) $this->db->query("SELECT COUNT(*) FROM newborn_disability d LEFT JOIN newborn_details n ON n.id = d.newborn_id WHERE n.id IS NULL")->fetchColumn();
            $line($n ? 'WARN' : 'PASS', $n ? "newborn_disability: $n screen(s) point at a deleted newborn" : 'newborn_disability: every screen points at a newborn');
        }

        // 6. referential invariants (module rows must point at a patient)
        foreach (['maternity' => 'patient_id', 'newborn_details' => 'patient_id', 'surveillance' => 'patient_id', 'gynecology' => 'patient_id', 'postpartum' => 'patient_id', 'postnatal' => 'patient_id', 'maternity_transfer' => 'patient_id'] as $t => $c) {
            if (!$this->mig->tableExists($t) || !$this->mig->tableExists('patients')) continue;
            $n = (int) $this->db->query("SELECT COUNT(*) FROM `$t` m LEFT JOIN patients p ON p.patient_id = m.$c WHERE p.patient_id IS NULL")->fetchColumn();
            $line($n ? 'WARN' : 'PASS', $n ? "$t: $n row(s) point at an unknown patient" : "$t: no orphan rows");
        }

        // 7. one maternity row per woman (the §2.1 model)
        $dup = (int) $this->db->query("SELECT COUNT(*) FROM (SELECT patient_id FROM maternity GROUP BY patient_id HAVING COUNT(*) > 1) d")->fetchColumn();
        $line($dup ? 'WARN' : 'PASS', $dup ? "maternity: $dup women with more than one row" : 'maternity: one row per woman');

        // 8. dead tables — retired by migration 030 (renamed to _legacy_*), except maternal_records
        //    which the FP module still reads through the view fp_v_deliveries.
        foreach (['labour_care_entries', 'labour_newborn_records'] as $t) {
            if ($this->mig->tableExists('_legacy_' . $t)) { $line('PASS', "legacy $t: retired as _legacy_$t"); continue; }
            if (!$this->mig->tableExists($t)) { $line('PASS', "legacy $t: gone"); continue; }
            $n = (int) $this->db->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
            $line('WARN', "legacy $t still present with $n row(s) — migration 030 has not run here");
        }
        if ($this->mig->tableExists('maternal_records')) {
            $n = (int) $this->db->query("SELECT COUNT(*) FROM maternal_records")->fetchColumn();
            $line('PASS', "maternal_records kept for the FP module's fp_v_deliveries view ($n row(s))");
        }

        // 9. anonymous access to a write endpoint must be refused
        foreach (['save_field.php', 'surveillance.php', 'gynecology.php', 'newborn.php', 'newborn_disability.php', 'postpartum.php', 'postnatal.php', 'transfer.php'] as $ep) {
            $url = $this->selfUrl('/app/api/maternity/' . $ep);
            if (!$url) continue;
            $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => '{}', 'ignore_errors' => true, 'timeout' => 5]]);
            @file_get_contents($url, false, $ctx);
            $code = 0; foreach ($http_response_header ?? [] as $h) if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $mm)) $code = (int) $mm[1];
            $line($code === 401 ? 'PASS' : ($code ? 'FAIL' : 'WARN'), "anonymous POST $ep -> HTTP " . ($code ?: 'no answer'));
        }

        $summary = ['PASS' => 0, 'WARN' => 0, 'FAIL' => 0];
        foreach ($out as [$s]) $summary[$s]++;
        return ['database' => $this->mig->databaseName(), 'lines' => $out, 'summary' => $summary];
    }

    private function selfUrl(string $path): ?string
    {
        if (empty($_SERVER['HTTP_HOST'])) return null;
        $base = preg_replace('#/app/api/maternity/.*$#', '', $_SERVER['REQUEST_URI'] ?? '');
        return 'http://' . $_SERVER['HTTP_HOST'] . $base . $path;
    }
}
