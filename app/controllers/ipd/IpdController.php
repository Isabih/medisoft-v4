<?php
require_once __DIR__ . '/../../models/ipd/IpdAccess.php';
require_once __DIR__ . '/../../models/ipd/IpdCatalogue.php';
require_once __DIR__ . '/../../models/ipd/AdmissionModel.php';
require_once __DIR__ . '/../../models/ipd/BedModel.php';
require_once __DIR__ . '/../../models/ipd/MarModel.php';
require_once __DIR__ . '/../../models/ipd/ObservationModel.php';
require_once __DIR__ . '/../../models/ipd/OxygenModel.php';
require_once __DIR__ . '/../../models/ipd/TherapyModel.php';
require_once __DIR__ . '/../../models/ipd/CensusModel.php';
require_once __DIR__ . '/../../models/ipd/RegisterModel.php';
require_once __DIR__ . '/../../models/ipd/IpdSelftestModel.php';

class IpdHttpException extends RuntimeException
{
    public int $status;
    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

/** Inpatient endpoint logic. Host prescriptions, vitals, notes, and bills stay on their own paths. */
class IpdController
{
    private PDO $db;
    private int $userId;
    private string $role;
    private AdmissionModel $admissions;
    private BedModel $beds;
    private MarModel $mar;
    private ObservationModel $observations;
    private OxygenModel $oxygen;
    private TherapyModel $therapy;
    private CensusModel $census;
    private RegisterModel $register;

    public function __construct(PDO $db, int $userId, string $role)
    {
        $this->db = $db;
        $this->userId = $userId;
        $this->role = strtolower($role);
        $this->admissions = new AdmissionModel($db);
        $this->beds = new BedModel($db);
        $this->mar = new MarModel($db, $this->admissions);
        $this->observations = new ObservationModel($db, $this->admissions);
        $this->oxygen = new OxygenModel($db, $this->admissions);
        $this->therapy = new TherapyModel($db, $this->admissions);
        $this->census = new CensusModel($db);
        $this->register = new RegisterModel($db);
    }

    public function catalogue(): array
    {
        return ['catalogue' => IpdCatalogue::all(), 'can_write' => IpdAccess::canWrite($this->role), 'can_manage' => IpdAccess::canManage($this->role)];
    }

    public function getAdmission(int $id, int $patientId): array
    {
        $row = $this->must($id, $patientId);
        return ['admission' => $this->admissions->view($id), 'can_write' => IpdAccess::canWrite($this->role) && (int) $row['status'] === 1];
    }

    public function byHospital(int $hospitalsId): array
    {
        $row = $this->admissions->findByHospitals($hospitalsId);
        if (!$row) throw new IpdHttpException('No admission is linked to that hospitalisation', 404);
        return ['admission' => $this->admissions->view((int) $row['id'])];
    }

    public function open(array $in): array
    {
        $this->needWrite();
        $id = (int) ($in['hospitals_id'] ?? $in['id_hosp'] ?? 0);
        $row = $this->admissions->openFromHospital($id, $this->userId);
        return ['admission' => $this->admissions->view((int) $row['id'])];
    }

    public function save(array $in): array
    {
        $this->needWrite();
        $row = $this->must((int) ($in['admission_id'] ?? 0), (int) ($in['patient_id'] ?? 0));
        if (!isset($in['field']) || !is_string($in['field']) || !array_key_exists('value', $in)) {
            throw new IpdHttpException('field and value are required');
        }
        $this->admissions->saveField((int) $row['id'], $in['field'], $in['value'], $this->userId);
        return ['admission' => $this->admissions->view((int) $row['id'])];
    }

    public function assign(array $in): array
    {
        $this->needWrite();
        $row = $this->must((int) ($in['admission_id'] ?? 0), (int) ($in['patient_id'] ?? 0));
        $this->admissions->assignBed((int) $row['id'], (int) ($in['room_id'] ?? 0), (int) ($in['bed_id'] ?? 0), $this->userId);
        return ['admission' => $this->admissions->view((int) $row['id'])];
    }

    public function transfer(array $in): array
    {
        $this->needWrite();
        $row = $this->must((int) ($in['admission_id'] ?? 0), (int) ($in['patient_id'] ?? 0));
        if (!empty($in['waiting_room'])) $this->admissions->releaseToWaiting((int) $row['id'], (string) ($in['reason'] ?? ''), $this->userId);
        else $this->admissions->transfer((int) $row['id'], (int) ($in['room_id'] ?? 0), (int) ($in['bed_id'] ?? 0), (string) ($in['reason'] ?? ''), $this->userId);
        return ['admission' => $this->admissions->view((int) $row['id'])];
    }

    public function discharge(array $in): array
    {
        $this->needWrite();
        if (($in['confirm'] ?? '') !== 'yes') throw new IpdHttpException('Discharge needs a second confirmation');
        $row = $this->must((int) ($in['admission_id'] ?? 0), (int) ($in['patient_id'] ?? 0));
        return ['admission' => $this->admissions->discharge((int) $row['id'], $in, $this->userId)];
    }

    public function rooms(): array
    {
        return ['rooms' => $this->beds->rooms(), 'beds' => $this->beds->beds(), 'can_manage' => IpdAccess::canManage($this->role)];
    }

    public function saveRoom(array $in): array
    {
        $this->needManage();
        $service = isset($in['service_id']) && $in['service_id'] !== '' ? (int) $in['service_id'] : null;
        return ['room' => $this->beds->saveRoom(isset($in['id']) ? (int) $in['id'] : null, (string) ($in['name'] ?? ''), $service, (int) ($in['active'] ?? 1))];
    }

    public function saveBed(array $in): array
    {
        $this->needManage();
        return ['bed' => $this->beds->saveBed(isset($in['id']) ? (int) $in['id'] : null, (int) ($in['room_id'] ?? 0), (string) ($in['label'] ?? ''), (int) ($in['active'] ?? 1))];
    }

    public function mar(int $admissionId, int $patientId, string $day): array
    {
        $this->must($admissionId, $patientId);
        return $this->mar->day($admissionId, $day) + ['can_write' => IpdAccess::canWrite($this->role)];
    }

    public function recordDose(array $in): array
    {
        $this->needWrite();
        $slot = $this->mar->record((int) ($in['admission_id'] ?? 0), (int) ($in['slot_id'] ?? 0), (int) ($in['patient_id'] ?? 0), $in, $this->userId);
        return ['slot' => $slot];
    }

    public function stopMar(array $in): array
    {
        $this->needWrite();
        return ['stop' => $this->mar->stop((int) ($in['admission_id'] ?? 0), (int) ($in['order_id'] ?? 0), (int) ($in['patient_id'] ?? 0), (string) ($in['reason'] ?? ''), $this->userId, $in['stopped_at'] ?? null)];
    }

    public function observations(int $admissionId, int $patientId): array
    {
        $this->must($admissionId, $patientId);
        return ['observations' => $this->observations->timeline($admissionId, $patientId)];
    }

    public function saveObservation(array $in): array
    {
        $this->needWrite();
        return ['observation' => $this->observations->save((int) ($in['admission_id'] ?? 0), (int) ($in['patient_id'] ?? 0), $in, $this->userId)];
    }

    public function oxygen(int $admissionId, int $patientId): array
    {
        $this->must($admissionId, $patientId);
        return $this->oxygen->offer($admissionId, $patientId);
    }

    public function saveOxygen(array $in): array
    {
        $this->needWrite();
        return ['oxygen' => $this->oxygen->save((int) ($in['admission_id'] ?? 0), (int) ($in['patient_id'] ?? 0), $in, $this->userId)];
    }

    public function billOxygen(array $in): array
    {
        $this->needWrite();
        return ['bill' => $this->oxygen->bill((int) ($in['admission_id'] ?? 0), (int) ($in['patient_id'] ?? 0), (int) ($in['act_id'] ?? 0), $this->userId, ($in['confirm'] ?? '') === 'yes')];
    }

    public function therapy(int $admissionId, int $patientId): array
    {
        $this->must($admissionId, $patientId);
        return ['therapies' => $this->therapy->list($admissionId, $patientId), 'note' => IpdCatalogue::all()['therapy_note'] ?? ''];
    }

    public function saveTherapy(array $in): array
    {
        $this->needWrite();
        return ['therapy' => $this->therapy->save((int) ($in['admission_id'] ?? 0), (int) ($in['patient_id'] ?? 0), $in, $this->userId)];
    }

    public function progress(int $admissionId, int $patientId): array
    {
        $row = $this->must($admissionId, $patientId);
        $to = $row['discharged_at'] ?: null;
        return ['notes' => $this->admissions->progressNotes($patientId, $row['admitted_at'], $to)];
    }

    public function census(array $q): array
    {
        $room = isset($q['room_id']) && $q['room_id'] !== '' ? (int) $q['room_id'] : null;
        return $this->census->census($room, trim((string) ($q['q'] ?? '')));
    }

    public function register(array $q): array
    {
        $from = (string) ($q['from'] ?? date('Y-m-01'));
        $to = (string) ($q['to'] ?? date('Y-m-d'));
        return $this->register->report($from, $to);
    }

    public function selftest(): array
    {
        return (new IpdSelftestModel($this->db))->run();
    }

    private function must(int $id, int $patientId): array
    {
        if ($id <= 0 || $patientId <= 0) throw new IpdHttpException('Admission and patient are required');
        $row = $this->admissions->find($id);
        if (!$row || (int) $row['patient_id'] !== $patientId) throw new IpdHttpException('Admission not found', 404);
        return $row;
    }

    private function needWrite(): void
    {
        if (!IpdAccess::canWrite($this->role)) throw new IpdHttpException('Your role may not change an inpatient record', 403);
    }

    private function needManage(): void
    {
        if (!IpdAccess::canManage($this->role)) throw new IpdHttpException('An administrator maintains rooms and beds', 403);
    }

}
