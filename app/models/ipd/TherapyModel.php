<?php
require_once __DIR__ . '/IpdCatalogue.php';
require_once __DIR__ . '/AdmissionModel.php';

class TherapyModel
{
    private PDO $db;
    private AdmissionModel $admissions;

    public function __construct(PDO $db, AdmissionModel $admissions)
    {
        $this->db = $db;
        $this->admissions = $admissions;
    }

    public function save(int $admissionId, int $patientId, array $in, int $userId): array
    {
        $stay = $this->admissions->find($admissionId);
        if (!$stay || (int) $stay['patient_id'] !== $patientId) throw new DomainException('Admission not found');
        if ((int) $stay['status'] !== 1) throw new DomainException('This admission is already closed');
        $type = (int) ($in['therapy_type'] ?? 0);
        if (!IpdCatalogue::has('therapy_type', $type)) throw new InvalidArgumentException('Choose a therapy type');
        $planned = (int) ($in['sessions_planned'] ?? 0);
        $done = (int) ($in['sessions_done'] ?? 0);
        if ($planned < 0 || $planned > 500 || $done < 0 || $done > 500) throw new InvalidArgumentException('Session counts must be between 0 and 500');
        if ($done > $planned && $planned > 0) throw new InvalidArgumentException('Completed sessions cannot pass the number planned');
        $id = (int) ($in['id'] ?? 0);
        if ($id) {
            $own = $this->db->prepare('SELECT id FROM ipd_therapy WHERE id = ? AND admission_id = ?');
            $own->execute([$id, $admissionId]);
            if (!$own->fetchColumn()) throw new DomainException('Therapy row not found');
            $this->db->prepare('UPDATE ipd_therapy SET therapy_type = ?, sessions_planned = ?, sessions_done = ?, user_id = ? WHERE id = ?')
                ->execute([$type, $planned, $done, $userId ?: null, $id]);
        } else {
            $this->db->prepare('INSERT INTO ipd_therapy (admission_id, therapy_type, sessions_planned, sessions_done, user_id) VALUES (?,?,?,?,?)')
                ->execute([$admissionId, $type, $planned, $done, $userId ?: null]);
            $id = (int) $this->db->lastInsertId();
        }
        $s = $this->db->prepare('SELECT * FROM ipd_therapy WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    public function list(int $admissionId, int $patientId): array
    {
        $stay = $this->admissions->find($admissionId);
        if (!$stay || (int) $stay['patient_id'] !== $patientId) throw new DomainException('Admission not found');
        $s = $this->db->prepare('SELECT * FROM ipd_therapy WHERE admission_id = ? ORDER BY id');
        $s->execute([$admissionId]);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }
}
