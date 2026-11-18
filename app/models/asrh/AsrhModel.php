<?php
/**
 * AsrhModel — the two MoH ASRH registers (PLANS/10-asrh, 29 Oct 2026).
 *
 *   asrh_iec_session   ASRH IEC group register          (iecList / iecSave / iecDelete)
 *   asrh_counselling   ASRH individual counselling      (counsList / counsSave / counsDelete)
 *   summary()          monthly totals for both registers (the report tab)
 *   arrivals()         today's ASRH queue (clientts, read only) so a queued patient can be counselled in one click
 *   patient()          one host patient, to pre-fill the counselling form (read only)
 *
 * Every method returns an array; the API turns it into JSON (`ok`, `error`, `http`). Host tables are only READ.
 */
class AsrhModel
{
    const IEC_COUNTS = ['f_10_14', 'f_15_19', 'f_20_24', 'm_10_14', 'm_15_19', 'm_20_24'];
    const SERVICE_NAME = 'ASRH';
    const SERVICE_FALLBACK_ID = 19;   // db/migrations/2026_10_21_service_asrh.sql; routing uses 19 literally

    private PDO $db;
    private int $uid;

    public function __construct(PDO $db, int $uid = 0)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->uid = $uid;
    }

    /* ---------------- set-up ---------------- */

    /** The ASRH service id, read by name from `services`; null when the centre has no ASRH row yet. */
    public static function serviceId(PDO $db): ?int
    {
        $s = $db->prepare("SELECT id FROM services WHERE UPPER(TRIM(service)) = ? ORDER BY id LIMIT 1");
        $s->execute([self::SERVICE_NAME]);
        $id = $s->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function installed(): bool
    {
        $s = $this->db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
                               AND TABLE_NAME IN ('asrh_iec_session', 'asrh_counselling')");
        return (int) $s->fetchColumn() === 2;
    }

    /* ---------------- helpers ---------------- */

    private static function err(string $msg, int $http = 422): array
    {
        return ['ok' => false, 'error' => $msg, 'http' => $http];
    }

    private static function date($v): ?string
    {
        $v = trim((string) $v);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) return null;
        return $v;
    }

    private static function text($v, int $max): string
    {
        $v = trim(preg_replace('/\s+/u', ' ', (string) $v));
        return mb_substr($v, 0, $max);
    }

    /** Range from ?from=&to= or ?month=YYYY-MM (default: this month). */
    public static function range(array $q): array
    {
        $from = self::date($q['from'] ?? '');
        $to   = self::date($q['to'] ?? '');
        if ($from && $to) return $from <= $to ? [$from, $to] : [$to, $from];
        $month = preg_match('/^\d{4}-\d{2}$/', (string) ($q['month'] ?? '')) ? $q['month'] : date('Y-m');
        $start = $month . '-01';
        return [$start, date('Y-m-t', strtotime($start))];
    }

    /* ---------------- IEC group sessions ---------------- */

    public function iecList(string $from, string $to): array
    {
        $s = $this->db->prepare("SELECT i.*, u.fullname AS recorded_by FROM asrh_iec_session i
                                 LEFT JOIN users u ON u.id = i.user_id
                                 WHERE i.deleted = 0 AND i.session_date BETWEEN ? AND ?
                                 ORDER BY i.session_date, i.id");
        $s->execute([$from, $to]);
        $rows = $s->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            foreach (self::IEC_COUNTS as $c) $r[$c] = (int) $r[$c];
            $r['id'] = (int) $r['id'];
            $r['female'] = $r['f_10_14'] + $r['f_15_19'] + $r['f_20_24'];
            $r['male']   = $r['m_10_14'] + $r['m_15_19'] + $r['m_20_24'];
            $r['total']  = $r['female'] + $r['male'];
        }
        return ['ok' => true, 'from' => $from, 'to' => $to, 'rows' => $rows];
    }

    public function iecSave(array $in): array
    {
        $id    = (int) ($in['id'] ?? 0);
        $date  = self::date($in['session_date'] ?? '');
        $topic = self::text($in['topic'] ?? '', 500);
        $prov  = self::text($in['provider_name'] ?? '', 150);
        if (!$date) return self::err('Date is required (YYYY-MM-DD)');
        if ($date > date('Y-m-d')) return self::err('The session date cannot be in the future');
        if ($topic === '') return self::err('Topic / subject is required');
        if ($prov === '') return self::err("Provider's name is required");
        $counts = [];
        foreach (self::IEC_COUNTS as $c) {
            $v = $in[$c] ?? 0;
            if ($v === '' || $v === null) $v = 0;
            if (!is_numeric($v) || (int) $v != $v || (int) $v < 0 || (int) $v > 5000) return self::err("Participants ($c) must be a whole number from 0 to 5000");
            $counts[$c] = (int) $v;
        }
        if (array_sum($counts) === 0) return self::err('Enter at least one participant');
        $comments = trim((string) ($in['comments'] ?? ''));
        $comments = $comments === '' ? null : mb_substr($comments, 0, 2000);

        if ($id > 0) {
            $s = $this->db->prepare("UPDATE asrh_iec_session SET session_date = ?, topic = ?, provider_name = ?,
                    f_10_14 = ?, f_15_19 = ?, f_20_24 = ?, m_10_14 = ?, m_15_19 = ?, m_20_24 = ?, comments = ?
                    WHERE id = ? AND deleted = 0");
            $s->execute(array_merge([$date, $topic, $prov], array_values($counts), [$comments, $id]));
            if ($s->rowCount() === 0 && !$this->exists('asrh_iec_session', $id)) return self::err('Session not found or deleted', 404);
            return ['ok' => true, 'id' => $id, 'message' => 'Session updated'];
        }
        $s = $this->db->prepare("INSERT INTO asrh_iec_session (session_date, topic, provider_name,
                f_10_14, f_15_19, f_20_24, m_10_14, m_15_19, m_20_24, comments, user_id)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $s->execute(array_merge([$date, $topic, $prov], array_values($counts), [$comments, $this->uid ?: null]));
        return ['ok' => true, 'id' => (int) $this->db->lastInsertId(), 'message' => 'Session saved', 'http' => 201];
    }

    /* ---------------- individual counselling ---------------- */

    public function counsList(string $from, string $to): array
    {
        $s = $this->db->prepare("SELECT c.*, u.fullname AS recorded_by FROM asrh_counselling c
                                 LEFT JOIN users u ON u.id = c.user_id
                                 WHERE c.deleted = 0 AND c.counsel_date BETWEEN ? AND ?
                                 ORDER BY c.counsel_date, c.id");
        $s->execute([$from, $to]);
        $rows = $s->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['age'] = (int) $r['age'];
            $r['school_status'] = (int) $r['school_status'];
            $r['patient_id'] = $r['patient_id'] === null ? null : (int) $r['patient_id'];
        }
        return ['ok' => true, 'from' => $from, 'to' => $to, 'rows' => $rows];
    }

    public function counsSave(array $in): array
    {
        $id     = (int) ($in['id'] ?? 0);
        $date   = self::date($in['counsel_date'] ?? '');
        $names  = self::text($in['names'] ?? '', 200);
        $age    = $in['age'] ?? '';
        $sex    = strtoupper(trim((string) ($in['sex'] ?? '')));
        $school = (int) ($in['school_status'] ?? 0);
        $reason = trim((string) ($in['reason'] ?? ''));
        if (!$date) return self::err('Date is required (YYYY-MM-DD)');
        if ($date > date('Y-m-d')) return self::err('The counselling date cannot be in the future');
        if ($names === '') return self::err('Names are required');
        if (!is_numeric($age) || (int) $age != $age || (int) $age < 5 || (int) $age > 60) return self::err('Age must be a whole number of years (5 to 60)');
        if (!in_array($sex, ['M', 'F'], true)) return self::err('Sex must be M or F');
        if (!in_array($school, [1, 2], true)) return self::err('Choose 1 = in school or 2 = out of school');
        if ($reason === '') return self::err('Main reason of visit is required');
        $pid = (int) ($in['patient_id'] ?? 0);
        $vals = [
            $date, $pid > 0 ? $pid : null, $names, (int) $age, $sex, $school,
            self::text($in['sector'] ?? '', 100) ?: null,
            self::text($in['cell'] ?? '', 100) ?: null,
            self::text($in['village'] ?? '', 100) ?: null,
            mb_substr($reason, 0, 2000),
            ($a = trim((string) ($in['action_taken'] ?? ''))) === '' ? null : mb_substr($a, 0, 2000),
        ];
        if ($id > 0) {
            $s = $this->db->prepare("UPDATE asrh_counselling SET counsel_date = ?, patient_id = ?, names = ?, age = ?, sex = ?,
                    school_status = ?, sector = ?, cell = ?, village = ?, reason = ?, action_taken = ?
                    WHERE id = ? AND deleted = 0");
            $s->execute(array_merge($vals, [$id]));
            if ($s->rowCount() === 0 && !$this->exists('asrh_counselling', $id)) return self::err('Record not found or deleted', 404);
            return ['ok' => true, 'id' => $id, 'message' => 'Counselling updated'];
        }
        $s = $this->db->prepare("INSERT INTO asrh_counselling (counsel_date, patient_id, names, age, sex, school_status,
                sector, cell, village, reason, action_taken, user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $s->execute(array_merge($vals, [$this->uid ?: null]));
        return ['ok' => true, 'id' => (int) $this->db->lastInsertId(), 'message' => 'Counselling saved', 'http' => 201];
    }

    /* ---------------- delete (soft) ---------------- */

    public function softDelete(string $which, int $id): array
    {
        $table = ['iec' => 'asrh_iec_session', 'counselling' => 'asrh_counselling'][$which] ?? null;
        if (!$table) return self::err('Unknown register', 400);
        if ($id <= 0) return self::err('id is required', 400);
        $s = $this->db->prepare("UPDATE `$table` SET deleted = 1, deleted_at = NOW(), deleted_by = ? WHERE id = ? AND deleted = 0");
        $s->execute([$this->uid ?: null, $id]);
        if ($s->rowCount() === 0) return self::err('Record not found or already deleted', 404);
        return ['ok' => true, 'id' => $id, 'message' => 'Deleted'];
    }

    private function exists(string $table, int $id): bool
    {
        $s = $this->db->prepare("SELECT COUNT(*) FROM `$table` WHERE id = ? AND deleted = 0");
        $s->execute([$id]);
        return (int) $s->fetchColumn() > 0;
    }

    /* ---------------- report ---------------- */

    public function summary(string $from, string $to): array
    {
        $iec = $this->db->prepare("SELECT COUNT(*) AS sessions,
                COALESCE(SUM(f_10_14),0) f_10_14, COALESCE(SUM(f_15_19),0) f_15_19, COALESCE(SUM(f_20_24),0) f_20_24,
                COALESCE(SUM(m_10_14),0) m_10_14, COALESCE(SUM(m_15_19),0) m_15_19, COALESCE(SUM(m_20_24),0) m_20_24
                FROM asrh_iec_session WHERE deleted = 0 AND session_date BETWEEN ? AND ?");
        $iec->execute([$from, $to]);
        $i = array_map('intval', $iec->fetch(PDO::FETCH_ASSOC));
        $i['female'] = $i['f_10_14'] + $i['f_15_19'] + $i['f_20_24'];
        $i['male']   = $i['m_10_14'] + $i['m_15_19'] + $i['m_20_24'];
        $i['total']  = $i['female'] + $i['male'];

        $c = $this->db->prepare("SELECT sex,
                CASE WHEN age BETWEEN 10 AND 14 THEN '10_14' WHEN age BETWEEN 15 AND 19 THEN '15_19'
                     WHEN age BETWEEN 20 AND 24 THEN '20_24' ELSE 'other' END AS band,
                school_status, COUNT(*) AS n
                FROM asrh_counselling WHERE deleted = 0 AND counsel_date BETWEEN ? AND ?
                GROUP BY sex, band, school_status");
        $c->execute([$from, $to]);
        $cs = ['total' => 0, 'in_school' => 0, 'out_school' => 0, 'F' => 0, 'M' => 0, 'grid' => []];
        foreach (['F', 'M'] as $sx) foreach (['10_14', '15_19', '20_24', 'other'] as $b) $cs['grid'][$sx][$b] = 0;
        foreach ($c->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $n = (int) $r['n'];
            $sx = $r['sex'] === 'M' ? 'M' : 'F';
            $cs['total'] += $n;
            $cs[$sx] += $n;
            $cs['grid'][$sx][$r['band']] += $n;
            if ((int) $r['school_status'] === 1) $cs['in_school'] += $n; else $cs['out_school'] += $n;
        }
        return ['ok' => true, 'from' => $from, 'to' => $to, 'iec' => $i, 'counselling' => $cs];
    }

    /* ---------------- host reads ---------------- */

    /** Patients queued to ASRH on $date (reception → triage), flagged when already counselled that day. */
    public function arrivals(string $date): array
    {
        $sid = self::serviceId($this->db);
        if ($sid === null) return ['ok' => true, 'service_id' => null, 'rows' => []];
        $s = $this->db->prepare("SELECT k.client_id AS patient_id, k.token, k.token_end,
                TRIM(CONCAT(COALESCE(p.given_name,''),' ',COALESCE(p.family_name,''))) AS name, p.beneficiary, p.sex, p.age AS dob,
                (SELECT COUNT(*) FROM asrh_counselling c WHERE c.deleted = 0 AND c.patient_id = k.client_id AND c.counsel_date = k.`date`) AS counselled
                FROM clientts k LEFT JOIN patients p ON p.patient_id = k.client_id
                WHERE k.service_id = ? AND k.`date` = ? AND (k.deleted IS NULL OR k.deleted = 0)
                ORDER BY k.token");
        $s->execute([$sid, $date]);
        $rows = [];
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $name = trim((string) $r['name']) ?: trim((string) $r['beneficiary']) ?: ('Patient #' . $r['patient_id']);
            $rows[] = [
                'patient_id' => (int) $r['patient_id'],
                'name'       => $name,
                'sex'        => (int) $r['sex'] === 1 ? 'M' : ((int) $r['sex'] === 2 ? 'F' : null),
                'age'        => function_exists('hz_age_years') ? hz_age_years($r['dob'], $date) : null,
                'token'      => (int) $r['token'],
                'done'       => $r['token_end'] !== null,
                'counselled' => (int) $r['counselled'] > 0,
            ];
        }
        return ['ok' => true, 'service_id' => $sid, 'rows' => $rows];
    }

    /** One host patient, mapped to the counselling form's fields (address as names, not codes). */
    public function patient(int $pid, string $asOf): array
    {
        $s = $this->db->prepare("SELECT p.patient_id, TRIM(CONCAT(COALESCE(p.given_name,''),' ',COALESCE(p.family_name,''))) AS name,
                p.beneficiary, p.sex, p.age AS dob,
                (SELECT s.sector  FROM sectors_client s WHERE s.sector_id = p.sector   LIMIT 1) AS sector,
                (SELECT c.cell    FROM cells_client   c WHERE c.cell_id   = p.cellule  LIMIT 1) AS cell,
                (SELECT v.village FROM villages       v WHERE v.village_id = p.village LIMIT 1) AS village
                FROM patients p WHERE p.patient_id = ? LIMIT 1");
        $s->execute([$pid]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        if (!$r) return self::err('Patient not found', 404);
        return ['ok' => true, 'patient' => [
            'patient_id' => (int) $r['patient_id'],
            'names'      => trim((string) $r['name']) ?: trim((string) $r['beneficiary']),
            'sex'        => (int) $r['sex'] === 1 ? 'M' : ((int) $r['sex'] === 2 ? 'F' : ''),
            'age'        => function_exists('hz_age_years') ? hz_age_years($r['dob'], $asOf) : null,
            'sector'     => $r['sector'] ?? '',
            'cell'       => $r['cell'] ?? '',
            'village'    => $r['village'] ?? '',
        ]];
    }
}
