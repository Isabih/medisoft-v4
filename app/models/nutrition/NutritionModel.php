<?php
/**
 * NutritionModel — every read and write of the nut_ tables, and the host reads they need
 * (PLANS/09-nutrition §5). Validation of user input is in NutritionController; this class trusts its
 * arguments (already checked) and keeps the data rules that need the database:
 *   - one open episode per patient (nut_enrolment.open_key UNIQUE: a concurrent second enrolment fails);
 *   - a measurement taken during a host visit uses the host vitals of that day (vital_sign 3 weight,
 *     2 height, 27 MUAC) and refuses a different value, so the host never holds a conflicting copy;
 *   - a distribution needs a live host dispensing line (orders, type med, not deleted, this patient, a
 *     nutrition product) and records it once (UNIQUE order_id); stock is never touched here.
 * Host tables are read only.
 */
require_once __DIR__ . '/NutritionRules.php';
require_once __DIR__ . '/../VitalSignMirror.php';   // 16 Nov 2026: what is entered on the Nutrition screens also goes to vital_sign

class NutritionModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function db(): PDO { return $this->db; }

    private function all(string $sql, array $a = []): array
    {
        $s = $this->db->prepare($sql); $s->execute($a); return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    private function one(string $sql, array $a = []): ?array
    {
        $s = $this->db->prepare($sql); $s->execute($a); $r = $s->fetch(PDO::FETCH_ASSOC); return $r ?: null;
    }

    /** INSERT from an allow-listed column => value map (keys are code constants, never user input). */
    private function insert(string $table, array $f): int
    {
        $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($f)));
        $this->db->prepare("INSERT INTO `$table` ($cols) VALUES (" . implode(', ', array_fill(0, count($f), '?')) . ')')->execute(array_values($f));
        return (int) $this->db->lastInsertId();
    }
    private function update(string $table, array $f, int $id): void
    {
        $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($f)));
        $this->db->prepare("UPDATE `$table` SET $set WHERE id = ?")->execute([...array_values($f), $id]);
    }

    /* ---------------- host reads ---------------- */

    public function patient(int $pid, ?string $asOf = null): ?array
    {
        $p = $this->one('SELECT patient_id, given_name, family_name, sex, age, father_name, mother_name, tel, spouse_name FROM patients WHERE patient_id = ?', [$pid]);
        if (!$p) return null;
        $asOf = $asOf ?: date('Y-m-d');
        $dob = NutritionRules::dob($p['age']);
        $days = NutritionRules::ageDays($dob, $asOf);
        return [
            'patient_id' => (int) $p['patient_id'], 'name' => trim(($p['given_name'] ?? '') . ' ' . ($p['family_name'] ?? '')),
            'sex' => in_array((int) $p['sex'], [1, 2], true) ? (int) $p['sex'] : null, 'dob' => $dob,
            'age_days' => $days, 'age_months' => $days === null ? null : (int) floor($days / NutritionGrowth::DAYS_PER_MONTH),
            'age_years' => NutritionRules::ageYears($dob, $asOf),
            'father_name' => $p['father_name'], 'mother_name' => $p['mother_name'], 'tel' => $p['tel'], 'spouse_name' => $p['spouse_name'],
        ];
    }

    public function serviceExists(int $id): bool
    {
        return (bool) $this->one('SELECT id FROM services WHERE id = ?', [$id]);
    }

    public function services(): array
    {
        return array_map(fn($s) => ['id' => (int) $s['id'], 'name' => $s['service']], $this->all('SELECT id, service FROM services ORDER BY id'));
    }

    /** Weight, height, MUAC from the host vital_sign rows of that day (the latest of each), as floats. */
    public function hostVitals(int $pid, string $date): array
    {
        $rows = $this->all('SELECT vital_id, `value` FROM vital_sign WHERE patient_id = ? AND `date` = ? AND vital_id IN (2, 3, 27)
                            ORDER BY created_at DESC, vital_sign_id DESC', [$pid, $date]);
        $map = [3 => 'weight', 2 => 'height', 27 => 'muac'];
        $out = [];
        foreach ($rows as $r) {
            $k = $map[(int) $r['vital_id']];
            if (!isset($out[$k]) && is_numeric($r['value'])) $out[$k] = (float) $r['value'];
        }
        return $out;
    }

    /** The latest host value of each (any day), to offer a prefill outside a visit. */
    public function latestHostVitals(int $pid): array
    {
        $rows = $this->all("SELECT vital_id, `value`, `date` FROM vital_sign WHERE patient_id = ? AND vital_id IN (2, 3, 27) AND `date` > '1970-01-01'
                            ORDER BY `date` DESC, created_at DESC LIMIT 30", [$pid]);
        $map = [3 => 'weight', 2 => 'height', 27 => 'muac'];
        $out = [];
        foreach ($rows as $r) {
            $k = $map[(int) $r['vital_id']];
            if (!isset($out[$k]) && is_numeric($r['value'])) $out[$k] = ['value' => (float) $r['value'], 'date' => $r['date']];
        }
        return $out;
    }

    /** True when the patient has a live queue row in this service on that date. */
    public function queued(int $pid, string $date, int $service): bool
    {
        return (bool) $this->one('SELECT client_id FROM clientts WHERE client_id = ? AND `date` = ? AND service_id = ? AND (deleted IS NULL OR deleted = 0) LIMIT 1',
            [$pid, $date, $service]);
    }

    /* ---------------- products (gap list D6) ---------------- */

    private function productLike(string $col): array
    {
        $words = NutritionRules::catalogue()['product_keywords']['words'];
        return ['(' . implode(' OR ', array_fill(0, count($words), "UPPER($col) LIKE ?")) . ')', array_map(fn($w) => '%' . strtoupper($w) . '%', $words)];
    }

    public function products(): array
    {
        [$w, $a] = $this->productLike('description');
        return array_map(fn($p) => ['id' => (int) $p['prod_id'], 'name' => $p['description']],
            $this->all("SELECT prod_id, description FROM products WHERE $w ORDER BY description LIMIT 200", $a));
    }

    public function isProduct(int $prodId): bool
    {
        [$w, $a] = $this->productLike('description');
        return (bool) $this->one("SELECT prod_id FROM products WHERE prod_id = ? AND $w", [$prodId, ...$a]);
    }

    /** Host dispensing lines of nutrition products for a patient, with whether the ledger has each. */
    public function dispensings(int $pid, ?string $date = null, int $days = 90): array
    {
        [$w, $a] = $this->productLike('p.description');
        $dateSql = $date ? 'AND o.`date` = ?' : 'AND o.`date` >= DATE_SUB(CURDATE(), INTERVAL ' . (int) $days . ' DAY)';
        $args = $date ? [$pid, $date, ...$a] : [$pid, ...$a];
        return $this->all("SELECT o.order_id, o.`date` AS d, o.item AS product_id, p.description AS product, o.quantity,
                                  (o.done = 2) AS dispensed, (o.status = 'finished') AS invoiced, n.id AS ledger_id
                           FROM orders o JOIN products p ON p.prod_id = o.item
                           LEFT JOIN nut_distribution n ON n.order_id = o.order_id
                           WHERE o.client_id = ? AND o.type = 'med' AND COALESCE(o.deleted, 0) = 0 $dateSql AND $w
                           ORDER BY o.`date` DESC, o.order_id DESC LIMIT 100", $args);
    }

    /** The host order behind a hand-out, or null when it is not a live nutrition dispensing. */
    public function liveDispensing(int $orderId): ?array
    {
        [$w, $a] = $this->productLike('p.description');
        return $this->one("SELECT o.order_id, o.client_id, o.`date` AS d, o.item, o.quantity, o.deleted
                           FROM orders o JOIN products p ON p.prod_id = o.item
                           WHERE o.order_id = ? AND o.type = 'med' AND $w", [$orderId, ...$a]);
    }

    /* ---------------- measurements ---------------- */

    /**
     * One nut_anthro row; indices computed here, never taken from the client. $a: weight, height, recumbent,
     * muac, head_circ, oedema, enrolment_id, growth_id. When the host has vitals for that patient and day,
     * those are used (source 'host'); a different value sent by the client is refused.
     * Returns [id, assessment]. The caller holds the transaction.
     */
    public function saveAnthro(array $patient, string $date, array $a, int $userId): array
    {
        $host = $this->hostVitals($patient['patient_id'], $date);
        $m = [
            'weight' => NutritionGrowth::pos($a['weight'] ?? null), 'height' => NutritionGrowth::pos($a['height'] ?? null),
            'muac' => NutritionGrowth::pos($a['muac'] ?? null),
        ];
        $source = 'entered';
        $labels = ['weight' => 'Weight', 'height' => 'Height', 'muac' => 'MUAC'];
        $entered = [];   // the measures typed on this screen (not taken from Vitals): they are also written to vital_sign below
        foreach ($host as $k => $hv) {
            if ($m[$k] !== null && abs($m[$k] - $hv) > 0.001) {
                /* a value this screen itself entered earlier today (and copied to vital_sign) can be corrected here;
                   a different value from the Vitals step still cannot */
                if ($this->enteredHereToday($patient['patient_id'], $date, $k, $hv)) {
                    $entered[$k] = true;
                    continue;
                }
                throw new InvalidArgumentException("{$labels[$k]} {$m[$k]} differs from the {$labels[$k]} recorded in Vitals today ($hv): correct it in the Vitals step, not here");
            }
            $m[$k] = $hv;
            $source = 'host';
        }
        foreach (['weight', 'height', 'muac'] as $k) {
            if (!array_key_exists($k, $host) && $m[$k] !== null) $entered[$k] = true;
        }
        $m += [
            'sex' => $patient['sex'], 'age_days' => NutritionRules::ageDays($patient['dob'], $date),
            'recumbent' => NutritionRules::bool($a['recumbent'] ?? null), 'head_circ' => NutritionGrowth::pos($a['head_circ'] ?? null),
            'oedema' => ($a['oedema'] ?? '') === '' || $a['oedema'] === null ? null : max(0, min(3, (int) $a['oedema'])),
        ];
        NutritionRules::checkRanges($m);
        $r = NutritionRules::assess($m);
        $id = $this->insert('nut_anthro', [
            'patient_id' => $patient['patient_id'], 'enrolment_id' => $a['enrolment_id'] ?? null, 'growth_id' => $a['growth_id'] ?? null,
            'measured_at' => $date, 'source' => $source, 'age_days' => $m['age_days'], 'sex' => $patient['sex'],
            'weight' => $m['weight'], 'height' => $m['height'], 'recumbent' => $m['recumbent'] === null ? null : (int) $m['recumbent'],
            'muac' => $m['muac'], 'head_circ' => $m['head_circ'], 'oedema' => $m['oedema'],
            'whz' => $r['whz'], 'waz' => $r['waz'], 'haz' => $r['haz'], 'bmi' => $r['bmi'], 'bmiz' => $r['bmiz'], 'hcz' => $r['hcz'], 'muacz' => $r['muacz'],
            'dx_wh' => $r['dx_wh'], 'deg_wh' => $r['deg_wh'], 'dx_ha' => $r['dx_ha'], 'deg_ha' => $r['deg_ha'],
            'dx_wa' => $r['dx_wa'], 'deg_wa' => $r['deg_wa'], 'dx_bmi' => $r['dx_bmi'], 'deg_bmi' => $r['deg_bmi'],
            'dx_overall' => $r['dx_overall'], 'deg_overall' => $r['deg_overall'], 'rule_version' => $r['rule_version'], 'user_id' => $userId ?: null,
        ]);
        $r['source'] = $source;
        /* 16 Nov 2026: the measures entered here are also saved in vital_sign (service Nutrition, the day measured), so the
           visit shows in Previous Vital Signs and the other screens. BMI follows whenever weight or height was entered. */
        if ($entered) {
            $mir = [];
            if (!empty($entered['weight'])) $mir[3] = $m['weight'];
            if (!empty($entered['height'])) $mir[2] = $m['height'];
            if (!empty($entered['muac']))   $mir[27] = $m['muac'];
            if ((!empty($entered['weight']) || !empty($entered['height'])) && isset($r['bmi'])) $mir[1] = $r['bmi'];   // BMI follows a weight or height typed here
            $svc = NutritionService::id($this->db) ?: 18;
            VitalSignMirror::insert($this->db, (int) $patient['patient_id'], $date, (int) $svc, $userId ?: null, $mir);
        }
        return [$id, $r];
    }

    /** True when a nut_anthro row of this patient and day, typed on the Nutrition screens, holds this value for this measure. */
    private function enteredHereToday(int $pid, string $date, string $measure, float $value): bool
    {
        if (!in_array($measure, ['weight', 'height', 'muac'], true)) return false;
        return (bool) $this->one("SELECT id FROM nut_anthro WHERE patient_id = ? AND measured_at = ? AND source = 'entered'
                                  AND ABS(`$measure` - ?) < 0.001 LIMIT 1", [$pid, $date, $value]);
    }

    public function deleteAnthro(?int $id): void
    {
        if ($id) $this->db->prepare('DELETE FROM nut_anthro WHERE id = ?')->execute([$id]);
    }

    /* ---------------- enrolment ---------------- */

    public function enrolment(int $id): ?array { return $this->one('SELECT * FROM nut_enrolment WHERE id = ?', [$id]); }

    public function openEnrolment(int $pid): ?array
    {
        return $this->one('SELECT * FROM nut_enrolment WHERE patient_id = ? AND status = 1 ORDER BY id DESC LIMIT 1', [$pid]);
    }

    /** New episode; links the patient's pending referrals. Throws DomainException when one is already open. */
    public function createEnrolment(array $f): int
    {
        $this->db->beginTransaction();
        try {
            $f['open_key'] = $f['patient_id'];
            $f['status'] = 1;
            $id = $this->insert('nut_enrolment', $f);
            $this->db->prepare('UPDATE nut_referral SET enrolment_id = ? WHERE patient_id = ? AND enrolment_id IS NULL')->execute([$id, $f['patient_id']]);
            $this->db->commit();
            return $id;
        } catch (PDOException $e) {
            $this->db->rollBack();
            if ($e->getCode() === '23000') throw new DomainException('This patient already has an open nutrition episode: discharge it first');
            throw $e;
        }
    }

    public function updateEnrolment(int $id, array $f): void { $this->update('nut_enrolment', $f, $id); }

    public function discharge(int $id, array $f): void
    {
        $this->update('nut_enrolment', $f + ['status' => 2, 'open_key' => null], $id);
    }

    /* ---------------- visit rows (follow-up, FBF month, growth visit) ---------------- */

    /**
     * Saves a visit row keyed on ($keyCols) with its measurement, replacing the same key (same day / month)
     * in one transaction: the old measurement row is removed with it.
     */
    public function saveKeyedRow(string $table, array $key, array $fields, ?callable $measure): array
    {
        if (!in_array($table, ['nut_followup', 'nut_fbf_month', 'nut_growth_visit'], true)) throw new LogicException('table');
        $this->db->beginTransaction();
        try {
            $where = implode(' AND ', array_map(fn($k) => "`$k` = ?", array_keys($key)));
            $old = $this->one("SELECT id, anthro_id FROM `$table` WHERE $where FOR UPDATE", array_values($key));
            $aid = null; $assess = null;
            if ($measure) [$aid, $assess] = $measure();
            $fields['anthro_id'] = $aid;
            if ($old) {
                $this->update($table, $fields, (int) $old['id']);
                $this->deleteAnthro($old['anthro_id'] ? (int) $old['anthro_id'] : null);
                $id = (int) $old['id'];
            } else {
                $id = $this->insert($table, $key + $fields);
            }
            $this->db->commit();
            return ['id' => $id, 'anthro_id' => $aid, 'assessment' => $assess, 'replaced' => (bool) $old];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function followup(int $enrolmentId, string $date): ?array
    {
        return $this->one('SELECT * FROM nut_followup WHERE enrolment_id = ? AND visit_date = ?', [$enrolmentId, $date]);
    }

    public function fbfMonth(int $enrolmentId, string $month): ?array
    {
        return $this->one('SELECT * FROM nut_fbf_month WHERE enrolment_id = ? AND month_label = ?', [$enrolmentId, $month]);
    }

    public function anthro(?int $id): ?array { return $id ? $this->one('SELECT * FROM nut_anthro WHERE id = ?', [$id]) : null; }

    /* ---------------- distribution ---------------- */

    public function addDistribution(array $f): int
    {
        try {
            return $this->insert('nut_distribution', $f);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') throw new DomainException('That dispensing is already in the distribution ledger');
            throw $e;
        }
    }

    /* ---------------- referral ---------------- */

    public function addReferral(array $patient, string $date, array $measure, array $f, int $userId): array
    {
        $this->db->beginTransaction();
        try {
            [$aid, $r] = $this->saveAnthro($patient, $date, $measure, $userId);
            $f['diagnosis'] = $f['diagnosis'] ?? $r['dx_overall'];
            $f['degree'] = $f['degree'] ?? $r['deg_overall'];
            if (!$f['diagnosis'] || !$f['degree']) throw new InvalidArgumentException('Diagnosis and malnutrition degree are required');
            $open = $this->openEnrolment($patient['patient_id']);
            $id = $this->insert('nut_referral', $f + ['patient_id' => $patient['patient_id'], 'referral_date' => $date, 'anthro_id' => $aid,
                'enrolment_id' => $open['id'] ?? null, 'user_id' => $userId ?: null]);
            $this->db->commit();
            return ['id' => $id, 'assessment' => $r, 'already_enrolled' => (bool) $open];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /* ---------------- growth monitoring ---------------- */

    public function growthByPatient(int $pid): ?array { return $this->one('SELECT * FROM nut_growth WHERE patient_id = ?', [$pid]); }
    public function growth(int $id): ?array { return $this->one('SELECT * FROM nut_growth WHERE id = ?', [$id]); }

    public function saveGrowth(int $pid, array $f): int
    {
        $g = $this->growthByPatient($pid);
        if ($g) { $this->update('nut_growth', $f, (int) $g['id']); return (int) $g['id']; }
        return $this->insert('nut_growth', $f + ['patient_id' => $pid]);
    }

    /* ---------------- the patient record ---------------- */

    public function record(int $pid): array
    {
        $growth = $this->growthByPatient($pid);
        return [
            'enrolments' => $this->all('SELECT * FROM nut_enrolment WHERE patient_id = ? ORDER BY status ASC, entered_on DESC, id DESC', [$pid]),
            'anthro' => $this->all('SELECT * FROM nut_anthro WHERE patient_id = ? ORDER BY measured_at ASC, id ASC', [$pid]),
            'followups' => $this->all('SELECT f.* FROM nut_followup f JOIN nut_enrolment e ON e.id = f.enrolment_id WHERE e.patient_id = ? ORDER BY f.visit_date DESC', [$pid]),
            'fbf' => $this->all('SELECT m.* FROM nut_fbf_month m JOIN nut_enrolment e ON e.id = m.enrolment_id WHERE e.patient_id = ? ORDER BY m.month_label DESC', [$pid]),
            'distributions' => $this->all("SELECT d.*, p.description AS product, (o.done = 2) AS dispensed, (o.status = 'finished') AS invoiced, o.deleted AS order_deleted
                                           FROM nut_distribution d LEFT JOIN products p ON p.prod_id = d.product_id LEFT JOIN orders o ON o.order_id = d.order_id
                                           WHERE d.patient_id = ? ORDER BY d.dist_date DESC, d.id DESC", [$pid]),
            'referrals' => $this->all('SELECT r.*, s.service AS from_service FROM nut_referral r LEFT JOIN services s ON s.id = r.referred_from_service
                                       WHERE r.patient_id = ? ORDER BY r.referral_date DESC, r.id DESC', [$pid]),
            'growth' => $growth,
            'growth_visits' => $growth ? $this->all('SELECT * FROM nut_growth_visit WHERE growth_id = ? ORDER BY visit_date DESC', [$growth['id']]) : [],
        ];
    }

    /* ---------------- programme lists (worklist page) ---------------- */

    public function programme(string $today): array
    {
        $cat = NutritionRules::catalogue();
        $rules = $cat['programme_rules'];
        $name = "TRIM(CONCAT(COALESCE(p.given_name, ''), ' ', COALESCE(p.family_name, '')))";
        $active = $this->all("
            SELECT e.id, e.patient_id, e.arm, e.entered_on, $name AS name, p.sex, p.age AS dob, p.tel,
                   a.measured_at AS last_measured, a.weight, a.height, a.muac, a.oedema, a.whz, a.waz, a.haz, a.bmi, a.deg_overall, a.dx_overall,
                   GREATEST(COALESCE((SELECT MAX(f.visit_date) FROM nut_followup f WHERE f.enrolment_id = e.id), '1000-01-01'),
                            COALESCE((SELECT MAX(m.visit_date) FROM nut_fbf_month m WHERE m.enrolment_id = e.id), '1000-01-01')) AS last_visit,
                   (SELECT COUNT(*) FROM nut_followup f WHERE f.enrolment_id = e.id) + (SELECT COUNT(*) FROM nut_fbf_month m WHERE m.enrolment_id = e.id) AS visits
            FROM nut_enrolment e
            LEFT JOIN patients p ON p.patient_id = e.patient_id
            LEFT JOIN nut_anthro a ON a.id = (SELECT MAX(x.id) FROM nut_anthro x WHERE x.enrolment_id = e.id)
            WHERE e.status = 1 ORDER BY e.entered_on DESC, e.id DESC LIMIT 2000");
        // next appointment = the one set at the LATEST visit (not the max over all visits)
        $next = [];
        foreach ($this->all('SELECT f.enrolment_id, f.visit_date AS d, f.next_rdv FROM nut_followup f JOIN nut_enrolment e ON e.id = f.enrolment_id WHERE e.status = 1
                             UNION ALL SELECT m.enrolment_id, COALESCE(m.visit_date, CONCAT(m.month_label, \'-01\')), m.next_rdv FROM nut_fbf_month m JOIN nut_enrolment e ON e.id = m.enrolment_id WHERE e.status = 1') as $r) {
            $k = (int) $r['enrolment_id'];
            if (!isset($next[$k]) || $r['d'] > $next[$k]['d']) $next[$k] = $r;
        }
        $counts = ['arm' => array_fill_keys(array_keys(array_filter($cat['arms'], 'is_string')), 0), 'referred' => 0, 'due' => 0, 'overdue' => 0, 'defaulters' => 0, 'severe' => 0];
        foreach ($active as &$r) {
            if ($r['last_visit'] === '1000-01-01') $r['last_visit'] = null;
            $r['next_rdv'] = $next[(int) $r['id']]['next_rdv'] ?? null;
            $r['age_days'] = NutritionRules::ageDays(NutritionRules::dob($r['dob']), $today);
            $r['days_overdue'] = $r['next_rdv'] && $r['next_rdv'] < $today ? (int) date_diff(date_create($r['next_rdv']), date_create($today))->days : null;
            $r['due'] = $r['next_rdv'] === null ? null
                : ($r['next_rdv'] < $today ? ($r['days_overdue'] > $rules['defaulter_after_days'] ? 'defaulter' : 'overdue')
                : ((int) date_diff(date_create($today), date_create($r['next_rdv']))->days <= $rules['due_soon_days'] ? 'due' : 'later'));
            $r['severe'] = $r['deg_overall'] === 'Severe' || (int) $r['oedema'] > 0
                || ($r['muac'] !== null && (float) $r['muac'] < $cat['thresholds']['muac_6_59m']['severe_below'] && $r['age_days'] !== null && $r['age_days'] < 1826);
            $counts['arm'][(string) $r['arm']] = ($counts['arm'][(string) $r['arm']] ?? 0) + 1;
            if ($r['due'] === 'due') $counts['due']++;
            if ($r['due'] === 'overdue') $counts['overdue']++;
            if ($r['due'] === 'defaulter') $counts['defaulters']++;
            if ($r['severe']) $counts['severe']++;
            unset($r['dob']);
        }
        unset($r);
        $referred = $this->all("
            SELECT r.id, r.patient_id, r.referral_date, r.diagnosis, r.degree, s.service AS from_service, $name AS name, p.sex, p.age AS dob
            FROM nut_referral r LEFT JOIN patients p ON p.patient_id = r.patient_id LEFT JOIN services s ON s.id = r.referred_from_service
            WHERE r.enrolment_id IS NULL AND NOT EXISTS (SELECT 1 FROM nut_enrolment e WHERE e.patient_id = r.patient_id AND e.status = 1)
            ORDER BY r.referral_date DESC, r.id DESC LIMIT 500");
        foreach ($referred as &$r) { $r['age_days'] = NutritionRules::ageDays(NutritionRules::dob($r['dob']), $today); unset($r['dob']); }
        unset($r);
        $counts['referred'] = count($referred);
        return ['date' => $today, 'active' => $active, 'referred' => $referred, 'counts' => $counts, 'rules' => $rules];
    }

    /**
     * Patients reception queued to the Nutrition service on a date (host clientts, read only), with where each stands
     * in the programme: enrolled (arm), referred, or not enrolled. Receiving a patient never enrols them (spec §2.2:
     * an episode needs an arm and an entry date); the page offers Enrol. Encounter closed = token_end set (the host's rule).
     */
    public function arrivals(int $service, string $date): array
    {
        $name = "TRIM(CONCAT(COALESCE(p.given_name, ''), ' ', COALESCE(p.family_name, '')))";
        $rows = $this->all("
            SELECT c.client_id AS patient_id, MIN(c.`time`) AS queued_at, MAX(c.token_end) AS token_end,
                   MAX($name) AS name, MAX(p.beneficiary) AS beneficiary, MAX(p.sex) AS sex, MAX(p.age) AS dob, MAX(p.tel) AS tel,
                   MAX(e.id) AS enrolment_id, MAX(e.arm) AS arm, MAX(e.entered_on) AS entered_on,
                   (SELECT COUNT(*) FROM nut_referral r WHERE r.patient_id = c.client_id AND r.enrolment_id IS NULL) AS referrals,
                   (SELECT COUNT(*) FROM nut_growth g WHERE g.patient_id = c.client_id) AS in_growth
            FROM clientts c
            LEFT JOIN patients p ON p.patient_id = c.client_id
            LEFT JOIN nut_enrolment e ON e.patient_id = c.client_id AND e.status = 1
            WHERE c.service_id = ? AND c.`date` = ? AND (c.deleted IS NULL OR c.deleted = 0)
            GROUP BY c.client_id
            ORDER BY queued_at, c.client_id LIMIT 500", [$service, $date]);
        $lastIds = [];
        foreach ($rows as $r) $lastIds[] = (int) $r['patient_id'];
        $last = [];
        if ($lastIds) {
            $in = implode(',', array_fill(0, count($lastIds), '?'));
            foreach ($this->all("SELECT patient_id, measured_at, deg_overall, muac, oedema FROM nut_anthro
                                 WHERE id IN (SELECT MAX(id) FROM nut_anthro WHERE patient_id IN ($in) GROUP BY patient_id)", $lastIds) as $a) {
                $last[(int) $a['patient_id']] = $a;
            }
        }
        foreach ($rows as &$r) {
            $pid = (int) $r['patient_id'];
            $r['patient_id'] = $pid;
            $r['name'] = $r['name'] !== '' ? $r['name'] : (string) $r['beneficiary'];
            $r['age_days'] = NutritionRules::ageDays(NutritionRules::dob($r['dob']), $date);
            $r['closed'] = $r['token_end'] !== null && $r['token_end'] !== '' && strpos((string) $r['token_end'], '0000-00-00') !== 0;
            $r['status'] = $r['enrolment_id'] ? 'enrolled' : ((int) $r['referrals'] > 0 ? 'referred' : 'not_enrolled');
            $r['last'] = $last[$pid] ?? null;
            unset($r['dob'], $r['beneficiary'], $r['token_end']);
        }
        unset($r);
        return $rows;
    }

    public function growthRegister(string $today): array
    {
        $name = "TRIM(CONCAT(COALESCE(p.given_name, ''), ' ', COALESCE(p.family_name, '')))";
        $rows = $this->all("
            SELECT g.id, g.patient_id, g.special_condition, $name AS name, p.sex, p.age AS dob,
                   (SELECT MAX(v.visit_date) FROM nut_growth_visit v WHERE v.growth_id = g.id) AS last_visit,
                   (SELECT COUNT(*) FROM nut_growth_visit v WHERE v.growth_id = g.id) AS visits, a.deg_overall, a.dx_overall, a.oedema, a.muac
            FROM nut_growth g LEFT JOIN patients p ON p.patient_id = g.patient_id
            LEFT JOIN nut_anthro a ON a.id = (SELECT MAX(x.id) FROM nut_anthro x WHERE x.growth_id = g.id)
            ORDER BY last_visit DESC, g.id DESC LIMIT 2000");
        foreach ($rows as &$r) { $r['age_days'] = NutritionRules::ageDays(NutritionRules::dob($r['dob']), $today); unset($r['dob']); }
        unset($r);
        return $rows;
    }

    /** Worklist chips for the patients of one queue day: arm, last degree, next RDV, MUAC / oedema. */
    public function worklistExtra(array $pids, string $today): array
    {
        $pids = array_values(array_unique(array_filter(array_map('intval', $pids))));
        if (!$pids) return [];
        $in = implode(',', array_fill(0, count($pids), '?'));
        $out = [];
        foreach ($this->all("SELECT e.patient_id, e.id, e.arm, e.entered_on FROM nut_enrolment e WHERE e.status = 1 AND e.patient_id IN ($in)", $pids) as $e) {
            $out[(int) $e['patient_id']] = ['enrolled' => true, 'arm' => (int) $e['arm'], 'entered_on' => $e['entered_on']];
        }
        foreach ($this->all("SELECT r.patient_id FROM nut_referral r WHERE r.enrolment_id IS NULL AND r.patient_id IN ($in) GROUP BY r.patient_id", $pids) as $r) {
            $out[(int) $r['patient_id']] = ($out[(int) $r['patient_id']] ?? ['enrolled' => false]) + ['referred' => true];
        }
        foreach ($this->all("SELECT a.patient_id, a.measured_at, a.deg_overall, a.muac, a.oedema, a.age_days FROM nut_anthro a
                             WHERE a.id IN (SELECT MAX(id) FROM nut_anthro WHERE patient_id IN ($in) GROUP BY patient_id)", $pids) as $a) {
            $out[(int) $a['patient_id']] = ($out[(int) $a['patient_id']] ?? ['enrolled' => false]) + ['last' => $a];
        }
        $prog = $this->programme($today);
        foreach ($prog['active'] as $r) {
            if (isset($out[(int) $r['patient_id']])) $out[(int) $r['patient_id']] += ['next_rdv' => $r['next_rdv'], 'due' => $r['due']];
        }
        return $out;
    }

    /* ---------------- reports ---------------- */

    public function report(string $kind, string $from, string $to): array
    {
        $name = "TRIM(CONCAT(COALESCE(p.given_name, ''), ' ', COALESCE(p.family_name, '')))";
        if ($kind === 'distribution') {
            return [
                'summary' => $this->all('SELECT d.product_id, pr.description AS product, d.funder, d.criteria_code, SUM(d.quantity) AS quantity,
                                                COUNT(DISTINCT d.patient_id) AS beneficiaries, COUNT(*) AS handouts
                                         FROM nut_distribution d LEFT JOIN products pr ON pr.prod_id = d.product_id
                                         WHERE d.dist_date BETWEEN ? AND ? GROUP BY d.product_id, pr.description, d.funder, d.criteria_code
                                         ORDER BY pr.description, d.funder, d.criteria_code', [$from, $to]),
                'rows' => $this->all("SELECT d.*, pr.description AS product, $name AS name, (o.done = 2) AS dispensed, (o.status = 'finished') AS invoiced
                                      FROM nut_distribution d LEFT JOIN products pr ON pr.prod_id = d.product_id
                                      LEFT JOIN patients p ON p.patient_id = d.patient_id LEFT JOIN orders o ON o.order_id = d.order_id
                                      WHERE d.dist_date BETWEEN ? AND ? ORDER BY d.dist_date, d.id", [$from, $to]),
            ];
        }
        if ($kind === 'register') {
            $rows = $this->all("SELECT e.*, $name AS name, p.sex, p.age AS dob, s.service AS from_service,
                                       a.weight, a.height, a.muac, a.whz, a.waz, a.haz, a.bmi, a.deg_overall, a.dx_overall
                                FROM nut_enrolment e LEFT JOIN patients p ON p.patient_id = e.patient_id
                                LEFT JOIN services s ON s.id = e.referred_from_service
                                LEFT JOIN nut_anthro a ON a.id = (SELECT MIN(x.id) FROM nut_anthro x WHERE x.enrolment_id = e.id)
                                WHERE e.entered_on BETWEEN ? AND ? OR e.discharge_date BETWEEN ? AND ? ORDER BY e.entered_on, e.id", [$from, $to, $from, $to]);
            foreach ($rows as &$r) { $r['age_days'] = NutritionRules::ageDays(NutritionRules::dob($r['dob']), $r['entered_on']); unset($r['dob']); }
            return ['rows' => $rows];
        }
        if ($kind === 'fbf') {
            return ['rows' => $this->all("SELECT m.*, e.arm, e.patient_id, $name AS name, a.weight, a.height, a.muac, a.bmi, a.whz, a.waz, a.haz, a.deg_overall, a.dx_bmi
                                          FROM nut_fbf_month m JOIN nut_enrolment e ON e.id = m.enrolment_id
                                          LEFT JOIN patients p ON p.patient_id = e.patient_id LEFT JOIN nut_anthro a ON a.id = m.anthro_id
                                          WHERE m.month_label BETWEEN ? AND ? ORDER BY m.month_label, e.arm, name", [substr($from, 0, 7), substr($to, 0, 7)])];
        }
        if ($kind === 'growth') {
            return ['rows' => $this->all("SELECT v.*, g.patient_id, g.special_condition, $name AS name, p.sex, a.age_days, a.weight, a.height, a.muac, a.head_circ,
                                                 a.whz, a.waz, a.haz, a.hcz, a.bmiz, a.deg_overall, a.dx_overall
                                          FROM nut_growth_visit v JOIN nut_growth g ON g.id = v.growth_id
                                          LEFT JOIN patients p ON p.patient_id = g.patient_id LEFT JOIN nut_anthro a ON a.id = v.anthro_id
                                          WHERE v.visit_date BETWEEN ? AND ? ORDER BY v.visit_date, name", [$from, $to])];
        }
        throw new InvalidArgumentException('Unknown report');
    }

    /** Measurement points for a chart. */
    public function chartPoints(int $pid): array
    {
        return $this->all('SELECT measured_at, age_days, weight, height, head_circ, bmi, recumbent, whz, waz, haz, hcz, bmiz
                           FROM nut_anthro WHERE patient_id = ? ORDER BY measured_at, id', [$pid]);
    }
}
