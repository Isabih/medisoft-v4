<?php
require_once __DIR__ . '/AdmissionModel.php';
require_once dirname(__DIR__, 2) . '/../care/api/lib/host.php';

/** One observation is a set of host vital_sign rows plus a note linked to the admission. */
class ObservationModel
{
    private PDO $db;
    private AdmissionModel $admissions;

    private const BOUNDS = [
        'height' => [30, 250], 'weight' => [0.5, 400], 'temp' => [30, 45],
        'systolic' => [40, 300], 'diastolic' => [20, 200], 'spo2' => [0, 100],
        'muac' => [50, 500], 'hr' => [20, 250], 'resp' => [4, 80], 'pain' => [0, 10],
    ];

    public function __construct(PDO $db, AdmissionModel $admissions)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->admissions = $admissions;
    }

    public function save(int $admissionId, int $patientId, array $in, int $userId): array
    {
        $stay = $this->admissions->find($admissionId);
        if (!$stay || (int) $stay['patient_id'] !== $patientId) throw new DomainException('Admission not found');
        if ((int) $stay['status'] !== 1) throw new DomainException('This admission is already closed');
        $taken = trim(str_replace('T', ' ', (string) ($in['taken_at'] ?? '')));
        if ($taken === '') $taken = date('Y-m-d H:i:s');
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $taken)) $taken .= ':00';
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $taken)) throw new InvalidArgumentException('Observation time is not valid');
        if ($taken < $stay['admitted_at']) throw new InvalidArgumentException('The observation is before admission');
        $note = trim((string) ($in['note'] ?? ''));
        if (mb_strlen($note) > 4000) throw new InvalidArgumentException('The note is too long');
        $values = [];
        foreach (['height', 'weight', 'temp'] as $need) {
            if (!isset($in[$need]) || $in[$need] === '') throw new InvalidArgumentException(ucfirst($need) . ' is required');
        }
        foreach (self::BOUNDS as $key => $bound) {
            if (!array_key_exists($key, $in) || $in[$key] === '' || $in[$key] === null) continue;
            if (!is_numeric($in[$key])) throw new InvalidArgumentException("$key must be a number");
            $n = (float) $in[$key];
            if ($n < $bound[0] || $n > $bound[1]) throw new InvalidArgumentException("$key is outside the values this form can store");
            $values[$key] = $key === 'pain' ? (float) (int) $n : $n;
        }
        if (isset($in['height'], $in['weight']) && (float) $in['height'] > 0) {
            $m = ((float) $in['height']) / 100;
            $values['bmi'] = round((float) $in['weight'] / ($m * $m), 1);
        }
        $date = substr($taken, 0, 10);
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO ipd_observation (admission_id, taken_at, note, user_id) VALUES (?,?,?,?)
                ON DUPLICATE KEY UPDATE note = VALUES(note), user_id = VALUES(user_id)')
                ->execute([$admissionId, $taken, $note === '' ? null : $note, $userId ?: null]);
            $del = $this->db->prepare('DELETE FROM vital_sign WHERE patient_id = ? AND vital_id = ? AND created_at = ? AND service = ? AND user_id = ?');
            $ins = $this->db->prepare('INSERT INTO vital_sign (patient_id, vital_id, value, created_at, date, service, user_id) VALUES (?,?,?,?,?,?,?)');
            foreach ($values as $key => $n) {
                $vitalId = HZ_VITAL[$key];
                $del->execute([$patientId, $vitalId, $taken, (int) $stay['service_id'], $userId]);
                $ins->execute([$patientId, $vitalId, $n, $taken, $date, (int) $stay['service_id'], $userId]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        return $this->one($admissionId, $taken, $patientId);
    }

    public function timeline(int $admissionId, int $patientId): array
    {
        $stay = $this->admissions->find($admissionId);
        if (!$stay || (int) $stay['patient_id'] !== $patientId) throw new DomainException('Admission not found');
        $s = $this->db->prepare('SELECT * FROM ipd_observation WHERE admission_id = ? ORDER BY taken_at, id');
        $s->execute([$admissionId]);
        $rows = $s->fetchAll(PDO::FETCH_ASSOC);
        $v = $this->db->prepare('SELECT vital_id, value FROM vital_sign WHERE patient_id = ? AND created_at = ? AND service = ? ORDER BY vital_sign_id');
        $flip = array_flip(HZ_VITAL);
        foreach ($rows as &$row) {
            $v->execute([$patientId, $row['taken_at'], (int) $stay['service_id']]);
            $row['vitals'] = [];
            foreach ($v->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $name = $flip[(int) $item['vital_id']] ?? null;
                if ($name) $row['vitals'][$name] = $item['value'];
            }
        }
        return $rows;
    }

    private function one(int $admissionId, string $taken, int $patientId): array
    {
        foreach ($this->timeline($admissionId, $patientId) as $row) {
            if ($row['taken_at'] === $taken) return $row;
        }
        throw new DomainException('The observation was not saved');
    }
}
