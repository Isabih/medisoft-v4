<?php
/**
 * cancer_visit + section upserts. One visit per (patient, date, cancer service).
 * Host tables are read only (patients, clientts).
 */
require_once __DIR__ . '/CancerRules.php';
require_once __DIR__ . '/CancerService.php';

class CancerVisitModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function serviceId(): int
    {
        $id = CancerService::id($this->db);
        if ($id === null) {
            throw new DomainException('CANCER SCREENING service is not registered');
        }

        return $id;
    }

    public function patientExists(int $patientId): bool
    {
        $s = $this->db->prepare('SELECT 1 FROM patients WHERE patient_id = ?');
        $s->execute([$patientId]);

        return (bool) $s->fetchColumn();
    }

    public function queued(int $patientId, string $date, ?int $service = null): bool
    {
        $service = $service ?? $this->serviceId();
        $s = $this->db->prepare('SELECT 1 FROM clientts WHERE client_id = ? AND service_id = ? AND `date` = ? AND (deleted IS NULL OR deleted = 0) LIMIT 1');
        $s->execute([$patientId, $service, $date]);

        return (bool) $s->fetchColumn();
    }

    public function find(int $patientId, string $date): ?array
    {
        $s = $this->db->prepare('SELECT * FROM cancer_visit WHERE patient_id = ? AND visit_date = ? AND service_id = ?');
        $s->execute([$patientId, $date, $this->serviceId()]);
        $r = $s->fetch(PDO::FETCH_ASSOC);

        return $r ?: null;
    }

    public function findById(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM cancer_visit WHERE id = ?');
        $s->execute([$id]);
        $r = $s->fetch(PDO::FETCH_ASSOC);

        return $r ?: null;
    }

    public function ensure(int $patientId, string $date, int $userId): int
    {
        if (!CancerRules::validDate($date)) {
            throw new InvalidArgumentException('Invalid visit date');
        }
        $row = $this->find($patientId, $date);
        if ($row) {
            return (int) $row['id'];
        }
        if (!$this->patientExists($patientId)) {
            throw new DomainException('No such patient');
        }
        if (!$this->queued($patientId, $date)) {
            throw new DomainException('This patient is not in the Cancer Screening queue on ' . $date);
        }
        $sid = $this->serviceId();
        $s = $this->db->prepare('INSERT IGNORE INTO cancer_visit (patient_id, visit_date, service_id, user_id) VALUES (?, ?, ?, ?)');
        $s->execute([$patientId, $date, $sid, $userId ?: null]);
        $row = $this->find($patientId, $date);
        if (!$row) {
            throw new DomainException('Could not create cancer visit');
        }

        return (int) $row['id'];
    }

    public function saveHeader(int $visitId, array $fields, int $userId): array
    {
        $allowed = ['programme', 'entry_mode', 'service_unit', 'disposition', 'next_appointment', 'payload_json'];
        $sets = [];
        $vals = [];
        foreach ($allowed as $f) {
            if (!array_key_exists($f, $fields)) {
                continue;
            }
            $v = $fields[$f];
            if ($f === 'payload_json') {
                $v = CancerRules::encodeJson($v);
            } elseif ($f === 'programme' && $v !== null && $v !== '' && !CancerRules::inList((string) $v, CancerRules::PROGRAMMES)) {
                throw new InvalidArgumentException('Invalid programme');
            } elseif ($f === 'next_appointment') {
                if ($v === null || $v === '') {
                    $v = null;
                } elseif (!CancerRules::validDate((string) $v)) {
                    throw new InvalidArgumentException('Invalid next_appointment');
                }
            } elseif ($v === '') {
                $v = null;
            }
            $sets[] = "`$f` = ?";
            $vals[] = $v;
        }
        if (!$sets) {
            return $this->findById($visitId) ?: [];
        }
        $sets[] = 'user_id = ?';
        $vals[] = $userId ?: null;
        $vals[] = $visitId;
        $this->db->prepare('UPDATE cancer_visit SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);

        return $this->findById($visitId) ?: [];
    }

    public function loadBundle(int $patientId, string $date): array
    {
        $visit = $this->find($patientId, $date);
        if (!$visit) {
            return [
                'visit' => null,
                'cervical' => null,
                'cervical_followup' => null,
                'hpv_lab' => null,
                'breast' => null,
                'us_request' => null,
                'us_report' => null,
            ];
        }
        $vid = (int) $visit['id'];

        return [
            'visit' => self::presentVisit($visit),
            'cervical' => self::presentSection($this->one('cancer_cervical', $vid)),
            'cervical_followup' => self::presentSection($this->one('cancer_cervical_followup', $vid)),
            'hpv_lab' => self::presentHpv($this->one('cancer_hpv_lab', $vid)),
            'breast' => self::presentSection($this->one('cancer_breast', $vid)),
            'us_request' => self::presentUs($this->one('cancer_breast_us_request', $vid)),
            'us_report' => self::presentUsReport($this->one('cancer_breast_us_report', $vid)),
        ];
    }

    private function one(string $table, int $visitId): ?array
    {
        $s = $this->db->prepare("SELECT * FROM `$table` WHERE visit_id = ?");
        $s->execute([$visitId]);
        $r = $s->fetch(PDO::FETCH_ASSOC);

        return $r ?: null;
    }

    public function upsertCervical(int $visitId, array $in, bool $followup = false): array
    {
        $table = $followup ? 'cancer_cervical_followup' : 'cancer_cervical';
        $payload = $in['payload'] ?? ($in['payload_json'] ?? []);
        $json = CancerRules::encodeJson($payload);
        $method = $in['screening_method'] ?? ($payload['screening_method'] ?? null);
        $via = $in['via_result'] ?? ($payload['via_result'] ?? null);
        $disp = $in['disposition'] ?? ($payload['disposition'] ?? null);
        $next = $in['next_appointment'] ?? ($payload['next_appointment'] ?? null);
        if ($next === '') {
            $next = null;
        }
        if ($next !== null && !CancerRules::validDate((string) $next)) {
            throw new InvalidArgumentException('Invalid next_appointment');
        }
        if ($method !== null && $method !== '' && !CancerRules::inList((string) $method, CancerRules::SCREENING_METHODS)) {
            throw new InvalidArgumentException('Invalid screening_method');
        }
        $hpvPending = !empty($in['hpv_pending']) || in_array((string) $method, ['hpv', 'hybrid'], true) ? 1 : 0;

        if ($followup) {
            $reason = $in['followup_reason'] ?? ($payload['followup_reason'] ?? null);
            if ($reason !== null && $reason !== '' && !CancerRules::inList((string) $reason, CancerRules::FOLLOWUP_REASONS)) {
                throw new InvalidArgumentException('Invalid followup_reason');
            }
            $this->db->prepare(
                "INSERT INTO cancer_cervical_followup (visit_id, followup_reason, screening_method, via_result, disposition, next_appointment, payload_json)
                 VALUES (?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE followup_reason=VALUES(followup_reason), screening_method=VALUES(screening_method),
                 via_result=VALUES(via_result), disposition=VALUES(disposition), next_appointment=VALUES(next_appointment), payload_json=VALUES(payload_json)"
            )->execute([$visitId, $reason ?: null, $method ?: null, $via ?: null, $disp ?: null, $next, $json]);
        } else {
            $this->db->prepare(
                "INSERT INTO cancer_cervical (visit_id, screening_method, via_result, hpv_pending, disposition, next_appointment, payload_json)
                 VALUES (?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE screening_method=VALUES(screening_method), via_result=VALUES(via_result),
                 hpv_pending=VALUES(hpv_pending), disposition=VALUES(disposition), next_appointment=VALUES(next_appointment), payload_json=VALUES(payload_json)"
            )->execute([$visitId, $method ?: null, $via ?: null, $hpvPending, $disp ?: null, $next, $json]);
        }

        return self::presentSection($this->one($table, $visitId));
    }

    public function upsertBreast(int $visitId, array $in): array
    {
        $payload = $in['payload'] ?? ($in['payload_json'] ?? []);
        $json = CancerRules::encodeJson($payload);
        $exam = $in['exam_reason'] ?? ($payload['exam_reason'] ?? null);
        $cbe = $in['cbe_finding'] ?? ($payload['cbe_finding'] ?? null);
        $dx = $in['clinical_diagnosis'] ?? ($payload['clinical_diagnosis'] ?? null);
        $us = !empty($in['us_requested']) || !empty($payload['us_requested']) ? 1 : 0;
        $disp = $in['disposition'] ?? ($payload['disposition'] ?? null);
        $next = $in['next_appointment'] ?? ($payload['next_appointment'] ?? null);
        if ($next === '') {
            $next = null;
        }
        if ($next !== null && !CancerRules::validDate((string) $next)) {
            throw new InvalidArgumentException('Invalid next_appointment');
        }
        if (in_array((string) $disp, ['discharged', 'internal_transfer'], true)) {
            $next = null;
        }
        $this->db->prepare(
            "INSERT INTO cancer_breast (visit_id, exam_reason, cbe_finding, clinical_diagnosis, us_requested, disposition, next_appointment, payload_json)
             VALUES (?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE exam_reason=VALUES(exam_reason), cbe_finding=VALUES(cbe_finding),
             clinical_diagnosis=VALUES(clinical_diagnosis), us_requested=VALUES(us_requested), disposition=VALUES(disposition),
             next_appointment=VALUES(next_appointment), payload_json=VALUES(payload_json)"
        )->execute([$visitId, $exam ?: null, $cbe ?: null, $dx ?: null, $us, $disp ?: null, $next, $json]);

        return self::presentSection($this->one('cancer_breast', $visitId));
    }

    public function upsertHpv(int $visitId, array $in): array
    {
        $payload = $in['payload'] ?? ($in['payload_json'] ?? []);
        $json = CancerRules::encodeJson($payload);
        $code = $in['specimen_code'] ?? ($payload['specimen_code'] ?? null);
        $samp = $in['sampling_method'] ?? ($payload['sampling_method'] ?? null);
        $result = $in['result'] ?? ($payload['result'] ?? null);
        if ($result !== null && $result !== '' && !CancerRules::inList((string) $result, CancerRules::HPV_RESULTS)) {
            throw new InvalidArgumentException('Invalid HPV result');
        }
        $genos = $in['genotypes'] ?? ($payload['genotypes'] ?? []);
        if (!is_array($genos)) {
            throw new InvalidArgumentException('genotypes must be a list');
        }
        foreach ($genos as $g) {
            if (!CancerRules::inList((string) $g, CancerRules::HPV_GENOTYPES)) {
                throw new InvalidArgumentException("Invalid genotype '$g'");
            }
        }
        if ((string) $result !== 'positive') {
            $genos = [];
        }
        $labOrder = $in['lab_order_id'] ?? ($payload['lab_order_id'] ?? null);
        if ($labOrder === '' || $labOrder === null) {
            $labOrder = null;
        } else {
            $labOrder = (int) $labOrder;
            if ($labOrder <= 0) {
                throw new InvalidArgumentException('Invalid lab_order_id');
            }
        }
        $genoJson = $genos ? json_encode(array_values($genos), JSON_UNESCAPED_UNICODE) : null;
        $this->db->prepare(
            "INSERT INTO cancer_hpv_lab (visit_id, specimen_code, sampling_method, result, genotypes_json, lab_order_id, payload_json)
             VALUES (?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE specimen_code=VALUES(specimen_code), sampling_method=VALUES(sampling_method),
             result=VALUES(result), genotypes_json=VALUES(genotypes_json), lab_order_id=VALUES(lab_order_id), payload_json=VALUES(payload_json)"
        )->execute([$visitId, $code ?: null, $samp ?: null, $result ?: null, $genoJson, $labOrder, $json]);

        return self::presentHpv($this->one('cancer_hpv_lab', $visitId));
    }

    public function upsertUsRequest(int $visitId, array $in): array
    {
        $payload = $in['payload'] ?? ($in['payload_json'] ?? []);
        $json = CancerRules::encodeJson($payload);
        $rad = $in['rad_order_id'] ?? ($payload['rad_order_id'] ?? null);
        if ($rad === '' || $rad === null) {
            $rad = null;
        } else {
            $rad = (int) $rad;
            if ($rad <= 0) {
                throw new InvalidArgumentException('Invalid rad_order_id');
            }
        }
        $this->db->prepare(
            "INSERT INTO cancer_breast_us_request (visit_id, rad_order_id, payload_json)
             VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE rad_order_id=VALUES(rad_order_id), payload_json=VALUES(payload_json)"
        )->execute([$visitId, $rad, $json]);

        return self::presentUs($this->one('cancer_breast_us_request', $visitId));
    }

    public function upsertUsReport(int $visitId, array $in): array
    {
        $payload = $in['payload'] ?? ($in['payload_json'] ?? []);
        $json = CancerRules::encodeJson($payload);
        $birads = $in['birads'] ?? ($payload['birads'] ?? null);
        if ($birads !== null && $birads !== '' && !CancerRules::inList((string) $birads, CancerRules::BIRADS)) {
            throw new InvalidArgumentException('Invalid BI-RADS category');
        }
        $this->db->prepare(
            "INSERT INTO cancer_breast_us_report (visit_id, birads, payload_json)
             VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE birads=VALUES(birads), payload_json=VALUES(payload_json)"
        )->execute([$visitId, $birads !== null && $birads !== '' ? (string) $birads : null, $json]);

        return self::presentUsReport($this->one('cancer_breast_us_report', $visitId));
    }

    public static function presentVisit(?array $r): ?array
    {
        if (!$r) {
            return null;
        }

        return [
            'id' => (int) $r['id'],
            'patient_id' => (int) $r['patient_id'],
            'visit_date' => substr((string) $r['visit_date'], 0, 10),
            'service_id' => (int) $r['service_id'],
            'programme' => $r['programme'],
            'entry_mode' => $r['entry_mode'],
            'service_unit' => $r['service_unit'],
            'disposition' => $r['disposition'],
            'next_appointment' => $r['next_appointment'] ? substr((string) $r['next_appointment'], 0, 10) : null,
            'payload' => CancerRules::decodeJson($r['payload_json'] ?? null),
            'user_id' => $r['user_id'] !== null ? (int) $r['user_id'] : null,
            'updated_at' => $r['updated_at'],
        ];
    }

    public static function presentSection(?array $r): ?array
    {
        if (!$r) {
            return null;
        }
        $out = $r;
        $out['id'] = (int) $r['id'];
        $out['visit_id'] = (int) $r['visit_id'];
        $out['payload'] = CancerRules::decodeJson($r['payload_json'] ?? null);
        unset($out['payload_json']);
        if (isset($out['next_appointment']) && $out['next_appointment']) {
            $out['next_appointment'] = substr((string) $out['next_appointment'], 0, 10);
        }
        if (isset($out['hpv_pending'])) {
            $out['hpv_pending'] = (int) $out['hpv_pending'];
        }
        if (isset($out['us_requested'])) {
            $out['us_requested'] = (int) $out['us_requested'];
        }

        return $out;
    }

    public static function presentHpv(?array $r): ?array
    {
        $s = self::presentSection($r);
        if (!$s) {
            return null;
        }
        $s['genotypes'] = CancerRules::decodeJson($r['genotypes_json'] ?? null);
        if ($s['genotypes'] && array_keys($s['genotypes']) !== range(0, count($s['genotypes']) - 1)) {
            $s['genotypes'] = array_values($s['genotypes']);
        }
        unset($s['genotypes_json']);
        $s['lab_order_id'] = $r['lab_order_id'] !== null ? (int) $r['lab_order_id'] : null;

        return $s;
    }

    public static function presentUs(?array $r): ?array
    {
        $s = self::presentSection($r);
        if (!$s) {
            return null;
        }
        $s['rad_order_id'] = $r['rad_order_id'] !== null ? (int) $r['rad_order_id'] : null;

        return $s;
    }

    public static function presentUsReport(?array $r): ?array
    {
        return self::presentSection($r);
    }
}
