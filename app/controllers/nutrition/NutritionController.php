<?php
/**
 * NutritionController — the nutrition endpoints' logic (app/api/nutrition/*.php are thin wrappers, as in the
 * dental module). Envelope: {ok:true, ...} | {ok:false, error, code}; the HTTP status travels in 'http'.
 *
 * Invariants enforced here (PLANS/09-nutrition):
 *  - every write needs a clinical role (NutritionAccess), checked on the server;
 *  - patient, episode, service, product and order ids are checked against the database;
 *  - indices and classifications are computed on the server, never taken from the client;
 *  - conditional fields follow the spec (arm, sex, age, malnourished -> transferred, ANC -> date, FP -> method,
 *    CP -> GMFCS, premature -> gestational age); fields of another arm are stored as NULL;
 *  - a distribution is a live host dispensing of a nutrition product of that patient, recorded once.
 */
require_once __DIR__ . '/../../models/nutrition/NutritionRules.php';
require_once __DIR__ . '/../../models/nutrition/NutritionAccess.php';
require_once __DIR__ . '/../../models/nutrition/NutritionService.php';
require_once __DIR__ . '/../../models/nutrition/NutritionModel.php';

class NutritionController
{
    private NutritionModel $m;
    private PDO $db;
    private int $userId;
    private string $role;

    public function __construct(PDO $db, int $userId, string $role)
    {
        $this->db = $db;
        $this->m = new NutritionModel($db);
        $this->userId = $userId;
        $this->role = strtolower($role);
    }

    /* ---------------- helpers ---------------- */

    public static function fail(string $msg, int $http = 400, string $code = 'invalid'): array
    {
        return ['ok' => false, 'error' => $msg, 'code' => $code, 'http' => $http];
    }

    private function run(callable $fn, bool $write = false): array
    {
        if ($write && !NutritionAccess::canWrite($this->role)) {
            return self::fail('Your role (' . ($this->role ?: 'none') . ') may not record nutrition data', 403, 'forbidden');
        }
        try { return $fn(); }
        catch (InvalidArgumentException $e) { return self::fail($e->getMessage()); }
        catch (DomainException $e) { return self::fail($e->getMessage(), 409, 'state'); }
        catch (Throwable $e) {
            error_log('[nutrition] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            return self::fail(stripos($e->getMessage(), "doesn't exist") !== false
                ? 'The nutrition tables are not installed on this database (run app/api/nutrition/migrate.php)'
                : 'Server error: nothing was saved', 500, 'server');
        }
    }

    private static function bad(string $msg): void { throw new InvalidArgumentException($msg); }

    private function patient($pid, ?string $on = null): array
    {
        if (!is_scalar($pid) || !ctype_digit((string) $pid) || (int) $pid <= 0) self::bad('patient_id is required');
        $p = $this->m->patient((int) $pid, $on);
        if (!$p) throw new DomainException('Patient not found');
        return $p;
    }

    private function enrolment($id): array
    {
        $e = is_scalar($id) && ctype_digit((string) $id) ? $this->m->enrolment((int) $id) : null;
        if (!$e) throw new DomainException('Episode not found');
        return $e;
    }

    private function openEnrolmentOf(array $e): void
    {
        if ((int) $e['status'] !== 1) throw new DomainException('This episode is discharged');
    }

    private static function reqDate($v, string $label, bool $notFuture = true): string
    {
        $d = NutritionRules::date($v);
        if (!$d) self::bad("$label is required (YYYY-MM-DD)");
        if ($notFuture && $d > date('Y-m-d')) self::bad("$label cannot be in the future");
        return $d;
    }

    private static function measure(array $in): array
    {
        return ['weight' => $in['weight'] ?? null, 'height' => $in['height'] ?? null, 'recumbent' => $in['recumbent'] ?? null,
                'muac' => $in['muac'] ?? null, 'head_circ' => $in['head_circ'] ?? null, 'oedema' => $in['oedema'] ?? null];
    }

    /** Weight / height present, from the request or from the host vitals of that day. */
    private function requireWH(array $p, string $date, array $in): void
    {
        $host = $this->m->hostVitals($p['patient_id'], $date);
        foreach (['weight' => 'Weight', 'height' => 'Height'] as $k => $l) {
            if (NutritionGrowth::pos($in[$k] ?? null) === null && !isset($host[$k])) self::bad("$l is required (or record it in the Vitals step)");
        }
    }

    private static function degree($v): ?string
    {
        $v = NutritionRules::str($v, 20);
        if ($v !== null && !in_array($v, NutritionRules::DEGREES, true)) self::bad('Degree must be Severe, Moderate or Normal');
        return $v;
    }

    /* ---------------- reads ---------------- */

    public function catalogue(): array
    {
        return $this->run(fn() => ['ok' => true, 'catalogue' => NutritionRules::catalogue(), 'services' => $this->m->services(),
            'products' => $this->m->products(), 'service_id' => NutritionService::id($this->db), 'can_write' => NutritionAccess::canWrite($this->role)]);
    }

    /** Live z-scores for a form preview; writes nothing. Age and sex come from the patient record. */
    public function assess(array $in): array
    {
        return $this->run(function () use ($in) {
            $date = NutritionRules::date($in['date'] ?? null) ?? date('Y-m-d');
            $p = $this->patient($in['patient_id'] ?? null, $date);
            $host = $this->m->hostVitals($p['patient_id'], $date);
            $m = self::measure($in);
            foreach ($host as $k => $v) if (NutritionGrowth::pos($m[$k]) === null) $m[$k] = $v;
            $mm = ['sex' => $p['sex'], 'age_days' => NutritionRules::ageDays($p['dob'], $date),
                   'weight' => NutritionGrowth::pos($m['weight']), 'height' => NutritionGrowth::pos($m['height']), 'muac' => NutritionGrowth::pos($m['muac']),
                   'head_circ' => NutritionGrowth::pos($m['head_circ']), 'recumbent' => NutritionRules::bool($m['recumbent']),
                   'oedema' => ($m['oedema'] ?? '') === '' || $m['oedema'] === null ? null : (int) $m['oedema']];
            NutritionRules::checkRanges($mm);
            return ['ok' => true, 'assessment' => NutritionRules::assess($mm), 'host_vitals' => $host,
                    'patient' => ['sex' => $p['sex'], 'age_days' => $mm['age_days'], 'date' => $date]];
        });
    }

    public function patientRecord(array $q): array
    {
        return $this->run(function () use ($q) {
            $p = $this->patient($q['patient_id'] ?? null);
            return ['ok' => true, 'patient' => $p, 'open' => $this->m->openEnrolment($p['patient_id'])]
                + $this->m->record($p['patient_id'])
                + ['host_vitals' => $this->m->latestHostVitals($p['patient_id']), 'can_write' => NutritionAccess::canWrite($this->role)];
        });
    }

    /** Everything the care modal needs for one visit (patient + date). */
    public function visit(array $q): array
    {
        return $this->run(function () use ($q) {
            $date = self::reqDate($q['date'] ?? null, 'date', false);
            $p = $this->patient($q['patient_id'] ?? null, $date);
            $open = $this->m->openEnrolment($p['patient_id']);
            $fu = $open ? $this->m->followup((int) $open['id'], $date) : null;
            $month = $open ? $this->m->fbfMonth((int) $open['id'], substr($date, 0, 7)) : null;
            $svc = NutritionService::id($this->db);
            $rec = $this->m->record($p['patient_id']);
            return ['ok' => true, 'patient' => $p, 'open' => $open, 'followup' => $fu, 'fbf' => $month,
                    'anthro' => $fu ? $this->m->anthro((int) $fu['anthro_id']) : ($month ? $this->m->anthro((int) $month['anthro_id']) : null),
                    'host_vitals' => $this->m->hostVitals($p['patient_id'], $date),
                    'dispensings' => $this->m->dispensings($p['patient_id'], $date),
                    'referrals' => array_values(array_filter($rec['referrals'], fn($r) => !$r['enrolment_id'])),
                    'visits' => count($rec['followups']) + count($rec['fbf']),
                    'queued' => $svc ? $this->m->queued($p['patient_id'], $date, $svc) : false,
                    'can_write' => NutritionAccess::canWrite($this->role)];
        });
    }

    public function programme(): array
    {
        return $this->run(function () {
            $today = date('Y-m-d');
            $svc = NutritionService::id($this->db);
            $p = $this->m->programme($today);
            /* received today: who reception queued to Nutrition (never enrolled automatically, spec §2.2) */
            $p['arrivals'] = $svc ? $this->m->arrivals($svc, $today) : [];
            $p['counts']['arrivals'] = count($p['arrivals']);
            $p['counts']['arrivals_to_enrol'] = count(array_filter($p['arrivals'], fn($a) => $a['status'] !== 'enrolled'));
            return ['ok' => true] + $p + ['service_id' => $svc, 'can_write' => NutritionAccess::canWrite($this->role)];
        });
    }

    public function growthRegister(): array
    {
        return $this->run(fn() => ['ok' => true, 'date' => date('Y-m-d'), 'growth' => $this->m->growthRegister(date('Y-m-d'))]);
    }

    public function worklistExtra(array $q): array
    {
        return $this->run(function () use ($q) {
            $ids = array_slice(array_filter(explode(',', (string) ($q['ids'] ?? '')), 'ctype_digit'), 0, 500);
            return ['ok' => true, 'patients' => (object) $this->m->worklistExtra($ids, date('Y-m-d'))];
        });
    }

    public function report(array $q): array
    {
        return $this->run(function () use ($q) {
            $from = NutritionRules::date($q['from'] ?? null) ?? date('Y-m-01');
            $to = NutritionRules::date($q['to'] ?? null) ?? date('Y-m-d');
            if ($from > $to) [$from, $to] = [$to, $from];
            $kind = (string) ($q['kind'] ?? 'distribution');
            return ['ok' => true, 'kind' => $kind, 'from' => $from, 'to' => $to] + $this->m->report($kind, $from, $to);
        });
    }

    public function dispensings(array $q): array
    {
        return $this->run(function () use ($q) {
            $p = $this->patient($q['patient_id'] ?? null);
            $date = NutritionRules::date($q['date'] ?? null);
            return ['ok' => true, 'orders' => $this->m->dispensings($p['patient_id'], $date), 'products' => count($this->m->products())];
        });
    }

    /** Growth chart data: WHO lines for the patient's sex over the span of the measurements + the points. */
    public function chart(array $q): array
    {
        return $this->run(function () use ($q) {
            $p = $this->patient($q['patient_id'] ?? null);
            if (!$p['sex']) throw new DomainException('The patient has no sex recorded: no growth chart');
            $index = (string) ($q['index'] ?? 'wfa');
            $labels = ['wfa' => 'Weight-for-age', 'lhfa' => 'Length/height-for-age', 'wfh' => 'Weight-for-length/height',
                       'hcfa' => 'Head circumference-for-age', 'bfa' => 'BMI-for-age'];
            if (!isset($labels[$index])) self::bad('Unknown index');
            $pts = []; $maxAge = 0;
            foreach ($this->m->chartPoints($p['patient_id']) as $a) {
                $ageM = $a['age_days'] === null ? null : (int) $a['age_days'] / NutritionGrowth::DAYS_PER_MONTH;
                if ($ageM !== null) $maxAge = max($maxAge, $ageM);
                $h = $a['height'] === null ? null : (float) $a['height'];
                if ($h !== null && $a['age_days'] !== null && $a['recumbent'] !== null) {
                    if ((int) $a['age_days'] <= NutritionGrowth::LYING_MAX_DAYS && !(int) $a['recumbent']) $h += 0.7;
                    if ((int) $a['age_days'] > NutritionGrowth::LYING_MAX_DAYS && (int) $a['recumbent']) $h -= 0.7;
                }
                $pt = ['wfa' => [$ageM, $a['weight'], $a['waz']], 'lhfa' => [$ageM, $h, $a['haz']], 'wfh' => [$h, $a['weight'], $a['whz']],
                       'hcfa' => [$ageM, $a['head_circ'], $a['hcz']], 'bfa' => [$ageM, $a['bmi'], $a['bmiz']]][$index];
                if ($pt[0] === null || $pt[1] === null) continue;
                $seen = $a['measured_at'] . '|' . $pt[1];   // the same day in two registers is one point
                if (isset($pts[$seen])) continue;
                $pts[$seen] = ['x' => round((float) $pt[0], 2), 'y' => (float) $pt[1], 'z' => $pt[2] === null ? null : (float) $pt[2], 'date' => $a['measured_at']];
            }
            $span = max($maxAge, $p['age_months'] ?? 0);
            if ($index === 'wfh') {
                $under2 = ($p['age_days'] ?? 0) <= NutritionGrowth::LYING_MAX_DAYS;
                $xs = array_column($pts, 'x');
                $lo = $xs ? max($under2 ? 45 : 65, floor(min($xs)) - 5) : ($under2 ? 45 : 65);
                $hi = $xs ? min($under2 ? 110 : 120, ceil(max($xs)) + 5) : ($under2 ? 110 : 120);
                $curves = NutritionGrowth::curve($under2 ? 'wfl_0_2' : 'wfh_2_5', $p['sex'], $lo, $hi, 0.5);
                $xLabel = $under2 ? 'Length (cm)' : 'Height (cm)';
            } else {
                $hiM = $span <= 24 ? 24 : ($span <= 60 ? 60 : min(228, ceil($span / 12) * 12 + 12));
                $u5 = ['wfa' => 'wfa_0_5', 'lhfa' => 'lhfa_0_5', 'hcfa' => 'hcfa_0_5', 'bfa' => 'bfa_0_5'][$index];
                $curves = [];
                foreach (NutritionGrowth::curve($u5, $p['sex'], 0, min($hiM, 60) * NutritionGrowth::DAYS_PER_MONTH, NutritionGrowth::DAYS_PER_MONTH) as $row) {
                    $row[0] = round($row[0] / NutritionGrowth::DAYS_PER_MONTH, 2);
                    $curves[] = $row;
                }
                $o = ['wfa' => ['wfa_5_10', 120], 'lhfa' => ['hfa_5_19', 228], 'bfa' => ['bfa_5_19', 228]][$index] ?? null;
                if ($hiM > 60 && $o) $curves = array_merge($curves, NutritionGrowth::curve($o[0], $p['sex'], 61, min($hiM, $o[1]), 1));
                $xLabel = 'Age (months)';
            }
            return ['ok' => true, 'index' => $index, 'label' => $labels[$index], 'sex' => $p['sex'], 'x_label' => $xLabel,
                    'y_label' => ['wfa' => 'Weight (kg)', 'lhfa' => 'Length/height (cm)', 'wfh' => 'Weight (kg)', 'hcfa' => 'Head circumference (cm)', 'bfa' => 'BMI (kg/m²)'][$index],
                    'curves' => $curves, 'points' => array_values($pts),
                    'source' => 'WHO Child Growth Standards 2006 (0-60 months); WHO Growth Reference 2007 (5-19 years)'];
        });
    }

    /* ---------------- writes ---------------- */

    /** Open or edit an episode (§2.2). */
    public function enrolmentSave(array $in): array
    {
        return $this->run(function () use ($in) {
            $p = $this->patient($in['patient_id'] ?? null);
            $cat = NutritionRules::catalogue();
            $rules = $cat['arm_rules'];
            $entered = self::reqDate($in['entered_on'] ?? null, 'Date of entry');
            $from = NutritionRules::int($in['referred_from_service'] ?? null, 1, 100000);
            if (!$from || !$this->m->serviceExists($from)) self::bad('Referred from is required (a service of this centre)');
            $arm = NutritionRules::code($in['arm'] ?? null, 'arms');
            if (!$arm) self::bad('Choose the programme');
            $ageM = $p['age_days'] === null ? null : $p['age_days'] / NutritionGrowth::DAYS_PER_MONTH;
            $disab = NutritionRules::yn($in['has_disability'] ?? null);
            if ($arm === NutritionRules::ARM_FBF_WOMEN) {
                if ($p['sex'] !== 2) self::bad('FBF Women is for female patients');
                if ($p['age_years'] !== null && $p['age_years'] < $rules['fbf_women_min_years']) self::bad('FBF Women is from ' . $rules['fbf_women_min_years'] . ' years');
            }
            if ($arm === NutritionRules::ARM_FBF_CHILDREN && $ageM !== null) {
                $max = $disab ? $rules['fbf_children_max_months_disability'] : $rules['fbf_children_max_months'];
                if ($ageM >= $max + 1) self::bad("FBF Children is up to $max months" . ($disab ? '' : " ({$rules['fbf_children_max_months_disability']} with a disability)"));
            }
            $women = $arm === NutritionRules::ARM_FBF_WOMEN;
            $breast = $women ? NutritionRules::code($in['breastfed'] ?? null, 'breastfed') : null;
            $f = [
                'entered_on' => $entered, 'referred_from_service' => $from, 'arm' => $arm,
                'has_disability' => ($ageM === null || $ageM < $rules['disability_question_max_months'] + 1) ? $disab : null,
                'father_name' => NutritionRules::str($in['father_name'] ?? null, 150), 'mother_name' => NutritionRules::str($in['mother_name'] ?? null, 150),
                'guardian_name' => $women ? NutritionRules::str($in['guardian_name'] ?? null, 150) : null,
                'guardian_id' => $women ? NutritionRules::str($in['guardian_id'] ?? null, 40) : null,
                'guardian_phone' => $women ? NutritionRules::str($in['guardian_phone'] ?? null, 40) : null,
                'distance_hf_min' => $arm !== NutritionRules::ARM_MALNUTRITION ? NutritionRules::int($in['distance_hf_min'] ?? null, 0, 10000) : null,
                'breastfed' => $breast, 'twins_count' => $breast === 2 ? NutritionRules::int($in['twins_count'] ?? null, 2, 9) : null,
                'birth_order' => $women ? NutritionRules::int($in['birth_order'] ?? null, 1, 30) : null,
                'lmp' => $women ? NutritionRules::date($in['lmp'] ?? null) : null,
                'delivery_date' => $women ? NutritionRules::date($in['delivery_date'] ?? null) : null,
                'user_id' => $this->userId ?: null,
            ];
            if ($breast === 2 && !$f['twins_count']) self::bad('How many twins? is required');
            if (!empty($in['id'])) {
                $e = $this->enrolment($in['id']);
                if ((int) $e['patient_id'] !== $p['patient_id']) self::bad('Episode and patient do not match');
                $this->openEnrolmentOf($e);
                $this->m->updateEnrolment((int) $e['id'], $f);
                return ['ok' => true, 'id' => (int) $e['id'], 'enrolment' => $this->m->enrolment((int) $e['id'])];
            }
            $id = $this->m->createEnrolment($f + ['patient_id' => $p['patient_id']]);
            return ['ok' => true, 'id' => $id, 'enrolment' => $this->m->enrolment($id)];
        }, true);
    }

    public function discharge(array $in): array
    {
        return $this->run(function () use ($in) {
            $e = $this->enrolment($in['id'] ?? null);
            $this->openEnrolmentOf($e);
            $status = NutritionRules::code($in['discharge_status'] ?? null, 'discharge_status');
            $date = self::reqDate($in['discharge_date'] ?? null, 'Discharge date');
            $dx = NutritionRules::str($in['discharge_diagnosis'] ?? null);
            $deg = self::degree($in['discharge_degree'] ?? null);
            if (!$status || !$dx || !$deg) self::bad('Discharge needs a status, a date, a diagnosis and a degree');
            if ($date < $e['entered_on']) self::bad('The discharge date is before the date of entry');
            $this->m->discharge((int) $e['id'], ['discharge_status' => $status, 'discharge_date' => $date, 'discharge_diagnosis' => $dx,
                'discharge_degree' => $deg, 'user_id' => $this->userId ?: null]);
            return ['ok' => true, 'id' => (int) $e['id']];
        }, true);
    }

    /** One malnutrition visit (§2.3); a second save on the same day replaces it. */
    public function followupSave(array $in): array
    {
        return $this->run(function () use ($in) {
            $e = $this->enrolment($in['enrolment_id'] ?? null);
            if ((int) $e['arm'] !== NutritionRules::ARM_MALNUTRITION) self::bad('This visit form is for the Malnutrition programme');
            $this->openEnrolmentOf($e);
            $date = self::reqDate($in['visit_date'] ?? null, 'Visit date');
            if ($date < $e['entered_on']) self::bad('The visit is before the date of entry');
            $p = $this->patient($e['patient_id'], $date);
            $this->requireWH($p, $date, $in);
            foreach (['test_hiv' => 'Test HIV', 'screening_tb' => 'Screening TB'] as $k => $l) if (NutritionRules::yn($in[$k] ?? null) === null) self::bad("$l is required");
            if (NutritionRules::int($in['oedema'] ?? null, 0, 3) === null) self::bad('Oedema is required (0 when none)');
            $next = NutritionRules::date($in['next_rdv'] ?? null);
            if ($next && $next <= $date) self::bad('The next appointment must be after the visit');
            $prod = NutritionRules::int($in['product_item'] ?? null, 1, PHP_INT_MAX);
            if ($prod && !$this->m->isProduct($prod)) self::bad('Product given must be a nutrition product of the host product list');
            $svc = NutritionService::id($this->db);
            $deg = self::degree($in['degree'] ?? null);
            $res = $this->m->saveKeyedRow('nut_followup', ['enrolment_id' => (int) $e['id'], 'visit_date' => $date], [
                'service_id' => $svc, 'next_rdv' => $next, 'test_hiv' => NutritionRules::yn($in['test_hiv']), 'screening_tb' => NutritionRules::yn($in['screening_tb']),
                'diagnosis' => NutritionRules::str($in['diagnosis'] ?? null), 'degree' => $deg, 'product_item' => $prod,
                'counselling' => NutritionRules::str($in['counselling'] ?? null, 5000), 'notes' => NutritionRules::str($in['notes'] ?? null, 5000),
                'user_id' => $this->userId ?: null,
            ], fn() => $this->m->saveAnthro($p, $date, self::measure($in) + ['enrolment_id' => (int) $e['id']], $this->userId));
            // diagnosis / degree default to the computed overall ones (required, spec §2.3)
            $fu = $this->m->followup((int) $e['id'], $date);
            if (!$fu['diagnosis'] || !$fu['degree']) {
                $this->db->prepare('UPDATE nut_followup SET diagnosis = COALESCE(diagnosis, ?), degree = COALESCE(degree, ?) WHERE id = ?')
                    ->execute([$res['assessment']['dx_overall'], $res['assessment']['deg_overall'], $fu['id']]);
            }
            return ['ok' => true] + $res + ['followup' => $this->m->followup((int) $e['id'], $date)];
        }, true);
    }

    /** One FBF month (§2.5 women, §2.6 children), keyed on (episode, month). */
    public function fbfSave(array $in): array
    {
        return $this->run(function () use ($in) {
            $e = $this->enrolment($in['enrolment_id'] ?? null);
            $arm = (int) $e['arm'];
            if (!in_array($arm, [NutritionRules::ARM_FBF_CHILDREN, NutritionRules::ARM_FBF_WOMEN], true)) self::bad('Monthly monitoring is for the FBF programmes');
            $this->openEnrolmentOf($e);
            $month = is_scalar($in['month_label'] ?? null) ? (string) $in['month_label'] : '';
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) self::bad('Month is required (YYYY-MM)');
            if ($month > date('Y-m')) self::bad('The month cannot be in the future');
            $visit = NutritionRules::date($in['visit_date'] ?? null);
            if ($visit && $visit > date('Y-m-d')) self::bad('The visit date cannot be in the future');
            if ($visit && substr($visit, 0, 7) !== $month) self::bad('The visit date is not in that month');
            $women = $arm === NutritionRules::ARM_FBF_WOMEN;
            $p = $this->patient($e['patient_id'], $visit ?: $month . '-01');
            if (!$women) {   // eligibility (spec §2.2): <= 24 months, or <= 59 with a disability
                $r = NutritionRules::catalogue()['arm_rules'];
                $max = (int) $e['has_disability'] === 1 ? $r['fbf_children_max_months_disability'] : $r['fbf_children_max_months'];
                if ($p['age_days'] !== null && $p['age_days'] / NutritionGrowth::DAYS_PER_MONTH >= $max + 1) {
                    throw new DomainException("This child is over $max months: FBF Children monitoring no longer applies (discharge the episode)");
                }
            }
            $mal = NutritionRules::yn($in['malnourished'] ?? null);
            $trans = NutritionRules::yn($in['transferred'] ?? null);
            if ($mal === 1 && $trans === null) self::bad('Transferred? is required when malnourished');
            $f = ['visit_date' => $visit, 'next_rdv' => NutritionRules::date($in['next_rdv'] ?? null),
                  'days_last_fbf' => NutritionRules::int($in['days_last_fbf'] ?? null, 0, 400), 'complications' => NutritionRules::str($in['complications'] ?? null),
                  'malnourished' => $mal, 'transferred' => $mal === 1 ? $trans : null,
                  'rutf_qty' => $women ? NutritionRules::int($in['rutf_qty'] ?? null, 0, 10000) : null,
                  'fbf_packets' => NutritionRules::int($in['fbf_packets'] ?? null, 0, 10000),
                  'observation' => NutritionRules::str($in['observation'] ?? null, 5000), 'user_id' => $this->userId ?: null];
            if ($f['next_rdv'] && $visit && $f['next_rdv'] <= $visit) self::bad('The next appointment must be after the visit');
            for ($i = 1; $i <= 4; $i++) {
                $f["anc$i"] = $women ? NutritionRules::yn($in["anc$i"] ?? null) : null;
                $f["anc{$i}_date"] = $women && $f["anc$i"] === 1 ? NutritionRules::date($in["anc{$i}_date"] ?? null) : null;
                if ($women && $f["anc$i"] === 1 && !$f["anc{$i}_date"]) self::bad("ANC $i date is required");
            }
            $f['fp_using'] = $women ? NutritionRules::yn($in['fp_using'] ?? null) : null;
            $f['fp_method'] = $women && $f['fp_using'] === 1 ? NutritionRules::str($in['fp_method'] ?? null, 60) : null;
            if ($women && $f['fp_using'] === 1 && !in_array($f['fp_method'], NutritionRules::catalogue()['fp_methods'], true)) self::bad('Family planning method is required');
            foreach (['mebendazole', 'vitamin_a', 'vaccines_complete'] as $k) $f[$k] = $women ? null : NutritionRules::yn($in[$k] ?? null);
            foreach (['ongera', 'rutf', 'csb', 'milk'] as $k) $f["foods_$k"] = $women ? null : (NutritionRules::bool($in["foods_$k"] ?? null) ? 1 : 0);
            $mDate = $visit ?: $month . '-01';
            $m = self::measure($in);
            if ($women) $m['head_circ'] = null;
            $has = NutritionGrowth::pos($m['weight']) !== null || NutritionGrowth::pos($m['height']) !== null || NutritionGrowth::pos($m['muac']) !== null
                || $this->m->hostVitals($p['patient_id'], $mDate);
            $res = $this->m->saveKeyedRow('nut_fbf_month', ['enrolment_id' => (int) $e['id'], 'month_label' => $month], $f,
                $has ? fn() => $this->m->saveAnthro($p, $mDate, $m + ['enrolment_id' => (int) $e['id']], $this->userId) : null);
            return ['ok' => true] + $res;
        }, true);
    }

    /** A hand-out attached to a live host dispensing (§2.4, D6). */
    public function distributionSave(array $in): array
    {
        return $this->run(function () use ($in) {
            $e = $this->enrolment($in['enrolment_id'] ?? null);
            if ((int) $e['arm'] !== NutritionRules::ARM_MALNUTRITION) self::bad('The distribution ledger is for the Malnutrition programme');
            $this->openEnrolmentOf($e);
            $funder = NutritionRules::code($in['funder'] ?? null, 'funders');
            $crit = NutritionRules::code($in['criteria_code'] ?? null, 'criteria');
            if (!$funder) self::bad('Purchased under is required');
            if (!$crit) self::bad('Met criteria is required');
            $oid = NutritionRules::int($in['order_id'] ?? null, 1, PHP_INT_MAX);
            $o = $oid ? $this->m->liveDispensing($oid) : null;
            if (!$o) self::bad('Choose a dispensing of a nutrition product (Treatment) first');
            if ((int) $o['client_id'] !== (int) $e['patient_id']) self::bad('That dispensing is for another patient');
            if ((int) $o['deleted'] !== 0) self::bad('That dispensing was cancelled');
            if ($o['d'] < $e['entered_on']) self::bad('That dispensing is before the date of entry');
            $id = $this->m->addDistribution(['enrolment_id' => (int) $e['id'], 'patient_id' => (int) $e['patient_id'], 'dist_date' => $o['d'],
                'product_id' => (int) $o['item'], 'order_id' => (int) $o['order_id'], 'funder' => $funder,
                'tracnet' => NutritionRules::str($in['tracnet'] ?? null, 40), 'criteria_code' => $crit, 'quantity' => (float) $o['quantity'],
                'user_id' => $this->userId ?: null]);
            return ['ok' => true, 'id' => $id];
        }, true);
    }

    /** A referral note (§2.7); never opens an episode by itself. */
    public function referralSave(array $in): array
    {
        return $this->run(function () use ($in) {
            $date = self::reqDate($in['referral_date'] ?? null, 'Referral date');
            $from = NutritionRules::int($in['referred_from_service'] ?? null, 1, 100000);
            if (!$from || !$this->m->serviceExists($from)) self::bad('Referred from is required (a service of this centre)');
            $p = $this->patient($in['patient_id'] ?? null, $date);
            $this->requireWH($p, $date, $in);
            $notes = NutritionRules::str($in['notes'] ?? null, 5000);
            if (!$notes) self::bad('Clinical notes are required');
            return ['ok' => true] + $this->m->addReferral($p, $date, self::measure($in),
                ['referred_from_service' => $from, 'diagnosis' => NutritionRules::str($in['diagnosis'] ?? null), 'degree' => self::degree($in['degree'] ?? null), 'notes' => $notes],
                $this->userId);
        }, true);
    }

    /** The growth-monitoring record of a child (§2.8). */
    public function growthSave(array $in): array
    {
        return $this->run(function () use ($in) {
            $p = $this->patient($in['patient_id'] ?? null);
            if ($p['age_days'] !== null && $p['age_days'] > NutritionGrowth::U5_MAX_DAYS && !$this->m->growthByPatient($p['patient_id'])) {
                self::bad('Growth monitoring is for children under 5');
            }
            $sc = NutritionRules::code($in['special_condition'] ?? 5, 'special_conditions') ?? 5;
            $f = ['mother' => NutritionRules::str($in['mother'] ?? null, 150), 'father' => NutritionRules::str($in['father'] ?? null, 150),
                  'birth_weight' => NutritionGrowth::pos($in['birth_weight'] ?? null), 'birth_height' => NutritionGrowth::pos($in['birth_height'] ?? null),
                  'ubudehe' => NutritionRules::str($in['ubudehe'] ?? null, 20), 'special_condition' => $sc,
                  'gmfcs' => $sc === 1 ? NutritionRules::int($in['gmfcs'] ?? null, 1, 5) : null,
                  'ga_weeks' => $sc === 4 ? NutritionRules::int($in['ga_weeks'] ?? null, 20, 36) : null, 'user_id' => $this->userId ?: null];
            if (!$f['mother'] || !$f['father']) self::bad('Mother and father are required');
            if (!$f['birth_weight'] || $f['birth_weight'] > 7) self::bad('Birth weight (kg) is required, up to 7 kg');
            if (!$f['birth_height'] || $f['birth_height'] < 25 || $f['birth_height'] > 65) self::bad('Birth length (cm) is required, 25 to 65 cm');
            if ($sc === 1 && !$f['gmfcs']) self::bad('GMFCS level is required for cerebral palsy');
            if ($sc === 4 && !$f['ga_weeks']) self::bad('Gestational age at birth (20 to 36 weeks) is required for a premature child');
            $id = $this->m->saveGrowth($p['patient_id'], $f);
            return ['ok' => true, 'id' => $id, 'growth' => $this->m->growth($id)];
        }, true);
    }

    /** A growth-monitoring visit (§2.8); the same day again replaces it. */
    public function growthVisitSave(array $in): array
    {
        return $this->run(function () use ($in) {
            $g = is_scalar($in['growth_id'] ?? null) && ctype_digit((string) $in['growth_id']) ? $this->m->growth((int) $in['growth_id']) : null;
            if (!$g) throw new DomainException('Register the child for growth monitoring first');
            $date = self::reqDate($in['visit_date'] ?? null, 'Visit date');
            $p = $this->patient($g['patient_id'], $date);
            $this->requireWH($p, $date, $in);
            if (NutritionGrowth::pos($in['head_circ'] ?? null) === null) self::bad('Head circumference is required');
            if (NutritionRules::int($in['oedema'] ?? null, 0, 3) === null) self::bad('Oedema is required (0 when none)');
            $req = ['breastfeeding' => 'Currently breastfeeding', 'exclusive_bf' => 'Exclusively', 'vita_deworm_6m' => 'Vitamin A and deworming in the past 6 months',
                    'mnp_monthly' => 'MNP/Ongera every month', 'milk_substitute' => 'Milk substitute', 'vitamin_a' => 'Vitamin A given',
                    'mebendazole' => 'Mebendazole given', 'mnp' => 'MNP/Ongera given'];
            foreach ($req as $k => $l) if (NutritionRules::yn($in[$k] ?? null) === null) self::bad("$l is required");
            $age = $p['age_days'];
            $corr = ((int) $g['special_condition'] === 4 && $g['ga_weeks'] && $age !== null && $age <= 730)
                ? max(0, $age - (40 - (int) $g['ga_weeks']) * 7) : null;   // corrected age, used to 24 months
            $f = ['month_label' => substr($date, 0, 7), 'corrected_age_days' => $corr, 'complications' => NutritionRules::str($in['complications'] ?? null),
                  'meals' => NutritionRules::str($in['meals'] ?? null, 120), 'observation' => NutritionRules::str($in['observation'] ?? null, 5000),
                  'user_id' => $this->userId ?: null];
            foreach (array_keys($req) as $k) $f[$k] = NutritionRules::yn($in[$k]);
            foreach (['ongera', 'rutf', 'csb', 'milk'] as $k) $f["foods_$k"] = NutritionRules::bool($in["foods_$k"] ?? null) ? 1 : 0;
            $res = $this->m->saveKeyedRow('nut_growth_visit', ['growth_id' => (int) $g['id'], 'visit_date' => $date], $f,
                fn() => $this->m->saveAnthro($p, $date, self::measure($in) + ['growth_id' => (int) $g['id']], $this->userId));
            return ['ok' => true] + $res;
        }, true);
    }
}
