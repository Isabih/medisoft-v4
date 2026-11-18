<?php
require_once __DIR__ . '/IpdCatalogue.php';
require_once __DIR__ . '/IpdRules.php';
require_once __DIR__ . '/../Hospitalized.php';

/** The stay. Host rows are read and, on discharge, exit_date is set through Hospitalized. */
class AdmissionModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM ipd_admission WHERE id = ?');
        $s->execute([$id]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function findByHospitals(int $hospitalsId): ?array
    {
        $s = $this->db->prepare('SELECT * FROM ipd_admission WHERE hospitals_id = ?');
        $s->execute([$hospitalsId]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function openForPatient(int $patientId): ?array
    {
        $s = $this->db->prepare('SELECT * FROM ipd_admission WHERE patient_id = ? AND status = 1 LIMIT 1');
        $s->execute([$patientId]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /** Create the stay for a host hospitalisation row, or return the one that already exists. */
    public function openFromHospital(int $hospitalsId, int $userId): array
    {
        if ($hospitalsId <= 0) throw new InvalidArgumentException('A hospitalisation id is required');
        $this->db->beginTransaction();
        try {
            $h = $this->lockHospital($hospitalsId);
            $existing = $this->findByHospitals($hospitalsId);
            if ($existing) { $this->db->commit(); return $existing; }
            $order = $this->wardOrder((int) $h['order_id'], (int) $h['client_id']);
            $patientId = (int) $h['client_id'];
            if ($this->openForPatient($patientId)) throw new DomainException('This patient already has an open admission');
            $serviceId = (int) $order['service'];
            if ($serviceId <= 0) throw new InvalidArgumentException('The hospitalisation order has no service');
            $admitted = substr((string) $h['entry_date'], 0, 10) . ' ' . $this->clock($order['time'] ?? null);
            $this->db->prepare('INSERT INTO ipd_admission
                (hospitals_id, ward_order_id, patient_id, service_id, admitted_at, waiting_room, admitting_user)
                VALUES (?,?,?,?,?,1,?)')
                ->execute([$hospitalsId, (int) $order['order_id'], $patientId, $serviceId, $admitted, $userId ?: null]);
            $id = (int) $this->db->lastInsertId();
            $this->db->commit();
            return $this->find($id);
        } catch (PDOException $e) {
            $this->rollback();
            if ($this->duplicate($e)) {
                $existing = $this->findByHospitals($hospitalsId);
                if ($existing) return $existing;
                throw new DomainException('This patient already has an open admission');
            }
            throw $e;
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function saveField(int $id, string $field, $value, int $userId): array
    {
        $row = $this->needOpen($id);
        $v = $this->normalise($field, $value, $row);
        $sets = ["`$field` = ?"];
        $args = [$v];
        if ($field === 'source') {
            if ((int) $v === 1) { $sets[] = 'admitted_from_service = NULL'; }
            if ((int) $v === 2) { $sets[] = 'referring_facility = NULL'; }
        }
        if ($field === 'tpt' && (int) $v !== 1) $sets[] = 'tpt_year = NULL';
        if ($field === 'hiv_detail' && $v === null) { $sets[] = 'tpt = NULL'; $sets[] = 'tpt_year = NULL'; }
        $args[] = $id;
        $this->db->prepare('UPDATE ipd_admission SET ' . implode(', ', $sets) . ' WHERE id = ? AND status = 1')->execute($args);
        return $this->find($id);
    }

    public function assignBed(int $id, int $roomId, int $bedId, int $userId): array
    {
        $this->db->beginTransaction();
        try {
            $row = $this->lockOpen($id);
            $this->lockBed($roomId, $bedId);
            $this->db->prepare('UPDATE ipd_admission SET room_id = ?, bed_id = ?, waiting_room = 0 WHERE id = ? AND status = 1')
                ->execute([$roomId, $bedId, $id]);
            $this->db->commit();
            return $this->find($id);
        } catch (PDOException $e) {
            $this->rollback();
            if ($this->duplicate($e)) throw new DomainException('That bed already has a patient');
            throw $e;
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function transfer(int $id, int $roomId, int $bedId, string $reason, int $userId): array
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) throw new InvalidArgumentException('A transfer needs a reason');
        $this->db->beginTransaction();
        try {
            $row = $this->lockOpen($id);
            if (empty($row['bed_id'])) throw new InvalidArgumentException('Assign a bed before recording a transfer');
            if ((int) $row['bed_id'] === $bedId) throw new InvalidArgumentException('The patient is already in that bed');
            $this->lockBed($roomId, $bedId);
            $now = date('Y-m-d H:i:s');
            $this->db->prepare('INSERT INTO ipd_transfer (admission_id, from_room_id, from_bed_id, to_room_id, to_bed_id, at, user_id, reason) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$id, $row['room_id'], $row['bed_id'], $roomId, $bedId, $now, $userId ?: null, $reason]);
            $this->db->prepare('UPDATE ipd_admission SET room_id = ?, bed_id = ?, waiting_room = 0 WHERE id = ?')
                ->execute([$roomId, $bedId, $id]);
            $this->db->commit();
            return $this->find($id);
        } catch (PDOException $e) {
            $this->rollback();
            if ($this->duplicate($e)) throw new DomainException('That bed already has a patient');
            throw $e;
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function releaseToWaiting(int $id, string $reason, int $userId): array
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) throw new InvalidArgumentException('A reason is required to return the patient to the waiting room');
        $this->db->beginTransaction();
        try {
            $row = $this->lockOpen($id);
            if (empty($row['bed_id'])) throw new InvalidArgumentException('This admission is already without a bed');
            $now = date('Y-m-d H:i:s');
            $this->db->prepare('INSERT INTO ipd_transfer (admission_id, from_room_id, from_bed_id, to_room_id, to_bed_id, at, user_id, reason) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$id, $row['room_id'], $row['bed_id'], null, null, $now, $userId ?: null, $reason]);
            $this->db->prepare('UPDATE ipd_admission SET room_id = NULL, bed_id = NULL, waiting_room = 1 WHERE id = ?')->execute([$id]);
            $this->db->commit();
            return $this->find($id);
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function discharge(int $id, array $in, int $userId): array
    {
        $row = $this->needOpen($id);
        if (empty($row['source']) || empty($row['catchment'])) {
            throw new InvalidArgumentException('Source of admission and catchment area are required before discharge');
        }
        $status = (int) ($in['discharge_status'] ?? 0);
        if (!IpdCatalogue::has('discharge_status', $status)) throw new InvalidArgumentException('Choose a discharge status');
        $when = trim((string) ($in['discharged_at'] ?? ''));
        if ($when === '') $when = date('Y-m-d H:i:s');
        $when = str_replace('T', ' ', $when);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $when)) $when .= ':00';
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $when)) throw new InvalidArgumentException('Discharge time is not a date and time');
        if ($when < $row['admitted_at']) throw new InvalidArgumentException('Discharge is before admission');
        if ($when > date('Y-m-d H:i:s', time() + 86400)) throw new InvalidArgumentException('Discharge time is too far ahead');
        $service = isset($in['discharging_service']) && $in['discharging_service'] !== '' ? (int) $in['discharging_service'] : null;
        if ($service !== null) $this->serviceExists($service);
        $autopsy = null;
        if ($status === 4) {
            $autopsy = (int) ($in['autopsy'] ?? 0);
            if (!in_array($autopsy, [1, 2], true)) throw new InvalidArgumentException('Autopsy yes or no is required when the patient died');
        }
        $summary = $this->text($in['clinical_summary'] ?? null, 'clinical_summary', 4000);
        $h = $this->lockHospital((int) $row['hospitals_id']);
        $oldExit = (string) $h['exit_date'];
        $exitDate = substr($when, 0, 10);
        $hosp = new Hospitalized($this->db);
        $set = $hosp->setExitDate((int) $row['hospitals_id'], (int) $row['patient_id'], $exitDate);
        if (($set['status'] ?? '') !== 'success') throw new DomainException($set['message'] ?? 'The hospitalisation could not be closed');
        try {
            $this->db->prepare('UPDATE ipd_admission SET status = 2, discharge_status = ?, discharged_at = ?, discharging_service = ?, autopsy = ?, clinical_summary = ? WHERE id = ? AND status = 1')
                ->execute([$status, $when, $service, $autopsy, $summary, $id]);
            if ((int) $this->db->query('SELECT ROW_COUNT()')->fetchColumn() === 0 && (int) $this->find($id)['status'] !== 2) {
                throw new DomainException('The admission was not updated');
            }
        } catch (Throwable $e) {
            $hosp->setExitDate((int) $row['hospitals_id'], (int) $row['patient_id'], $oldExit);
            throw $e;
        }
        $view = $this->view($id);
        $view['morgue_acts'] = $status === 4 ? $this->actsLike(IpdCatalogue::all()['morgue_act_like'] ?? []) : [];
        return $view;
    }

    public function view(int $id): array
    {
        $s = $this->db->prepare("SELECT a.*, r.name AS room_name, b.label AS bed_label,
                p.family_name, p.given_name, p.sex, p.age, ins.insurance,
                h.entry_date, h.exit_date, h.deleted AS hospital_deleted,
                o.quantity AS nights_billed, o.unityp AS ward_price, o.cache AS ward_cache, o.item AS ward_act_id, o.date AS order_date,
                act.act AS ward_act
            FROM ipd_admission a
            JOIN patients p ON p.patient_id = a.patient_id
            JOIN hospitals h ON h.id_hosp = a.hospitals_id
            JOIN orders o ON o.order_id = a.ward_order_id
            LEFT JOIN acts act ON act.act_id = o.item
            LEFT JOIN ipd_room r ON r.id = a.room_id
            LEFT JOIN ipd_bed b ON b.id = a.bed_id
            LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
            LEFT JOIN insurances ins ON ins.id = ip.insu_id
            WHERE a.id = ?");
        $s->execute([$id]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new DomainException('Admission not found');
        $exit = $row['status'] == 2 && $row['discharged_at'] ? $row['discharged_at'] : $row['exit_date'];
        $spent = null;
        try { $spent = IpdRules::nights($row['admitted_at'], (string) $exit); } catch (Throwable $e) { $spent = null; }
        $billed = (int) $row['nights_billed'];
        $paid = $this->orderPaid((int) $row['ward_order_id'], (int) $row['ward_cache']);
        $diag = $this->db->prepare("SELECT d.english FROM diag_client dc JOIN diags d ON d.id = dc.diag_id
            WHERE dc.client_id = ? AND dc.deleted = 0 AND dc.diag_id > 0 ORDER BY dc.date DESC, dc.id DESC LIMIT 1");
        $diag->execute([(int) $row['patient_id']]);
        $row['diagnosis'] = (string) ($diag->fetchColumn() ?: '');
        $row['nights_spent'] = $spent;
        $row['nights_differ'] = $spent !== null && $spent !== $billed;
        $row['ward_paid'] = $paid;
        $row['patient_name'] = trim($row['family_name'] . ' ' . $row['given_name']);
        $tr = $this->db->prepare('SELECT * FROM ipd_transfer WHERE admission_id = ? ORDER BY at, id');
        $tr->execute([$id]);
        $row['transfers'] = $tr->fetchAll(PDO::FETCH_ASSOC);
        return $row;
    }

    public function progressNotes(int $patientId, string $from, ?string $to): array
    {
        $sql = 'SELECT id, patient_id, practitioner, consultation, date_time, subjective, objective, assessment, plan, user_id, created_at
                FROM progress_note WHERE patient_id = ? AND COALESCE(date_time, created_at) >= ?';
        $args = [$patientId, $from];
        if ($to) { $sql .= ' AND COALESCE(date_time, created_at) <= ?'; $args[] = $to; }
        $sql .= ' ORDER BY COALESCE(date_time, created_at), id';
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function actsLike(array $likes): array
    {
        $out = [];
        $s = $this->db->prepare('SELECT act_id, act, type FROM acts WHERE LOWER(act) LIKE ? LIMIT 8');
        foreach ($likes as $like) {
            $s->execute([strtolower((string) $like)]);
            foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) $out[(int) $r['act_id']] = $r;
        }
        return array_values($out);
    }

    private function needOpen(int $id): array
    {
        $row = $this->find($id);
        if (!$row) throw new DomainException('Admission not found');
        if ((int) $row['status'] !== 1) throw new DomainException('This admission is already closed');
        return $row;
    }

    private function lockOpen(int $id): array
    {
        $s = $this->db->prepare('SELECT * FROM ipd_admission WHERE id = ? FOR UPDATE');
        $s->execute([$id]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new DomainException('Admission not found');
        if ((int) $row['status'] !== 1) throw new DomainException('This admission is already closed');
        return $row;
    }

    private function lockHospital(int $id): array
    {
        $s = $this->db->prepare('SELECT id_hosp, entry_date, exit_date, order_id, client_id, date, deleted FROM hospitals WHERE id_hosp = ? FOR UPDATE');
        $s->execute([$id]);
        $h = $s->fetch(PDO::FETCH_ASSOC);
        if (!$h || (int) $h['deleted'] !== 0) throw new DomainException('That hospitalisation is not open');
        return $h;
    }

    private function wardOrder(int $orderId, int $patientId): array
    {
        $s = $this->db->prepare("SELECT order_id, client_id, item, type, quantity, service, date, time, deleted FROM orders WHERE order_id = ?");
        $s->execute([$orderId]);
        $o = $s->fetch(PDO::FETCH_ASSOC);
        if (!$o || (int) $o['deleted'] !== 0 || $o['type'] !== 'hospitalisation' || (int) $o['client_id'] !== $patientId) {
            throw new DomainException('The hospitalisation order does not match this patient');
        }
        return $o;
    }

    private function lockBed(int $roomId, int $bedId): void
    {
        $s = $this->db->prepare('SELECT b.id, b.room_id, b.active AS bed_active, r.active AS room_active
            FROM ipd_bed b JOIN ipd_room r ON r.id = b.room_id WHERE b.id = ? FOR UPDATE');
        $s->execute([$bedId]);
        $b = $s->fetch(PDO::FETCH_ASSOC);
        if (!$b || (int) $b['room_id'] !== $roomId) throw new InvalidArgumentException('That bed is not in the selected room');
        if ((int) $b['bed_active'] !== 1 || (int) $b['room_active'] !== 1) throw new InvalidArgumentException('That room or bed is not in use');
        $occ = $this->db->prepare('SELECT id FROM ipd_admission WHERE bed_id = ? AND status = 1 FOR UPDATE');
        $occ->execute([$bedId]);
        if ($occ->fetchColumn()) throw new DomainException('That bed already has a patient');
    }

    private function normalise(string $field, $value, array $row)
    {
        $blank = $value === null || (is_string($value) && trim($value) === '');
        switch ($field) {
            case 'source':
                if (!IpdCatalogue::has('source', $value)) throw new InvalidArgumentException('Choose where the patient was admitted from');
                return (int) $value;
            case 'referring_facility':
                if ((int) $row['source'] !== 1 && !$blank) throw new InvalidArgumentException('A referring facility applies only when the patient comes from another facility');
                return $this->short($value, $field, 255);
            case 'admitted_from_service':
                if ((int) $row['source'] !== 2 && !$blank) throw new InvalidArgumentException('An originating service applies only for a transfer inside this facility');
                if ($blank) return null;
                $id = (int) $value;
                $this->serviceExists($id);
                return $id;
            case 'admitted_at':
                $v = str_replace('T', ' ', trim((string) $value));
                if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $v)) $v .= ':00';
                if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $v)) throw new InvalidArgumentException('Admission time is not a date and time');
                return $v;
            case 'disease_type':
                if ($blank) return null;
                if (!IpdCatalogue::has('disease_type', $value)) throw new InvalidArgumentException('Unknown disease type');
                return (int) $value;
            case 'catchment':
                if (!IpdCatalogue::has('catchment', $value)) throw new InvalidArgumentException('Choose the catchment area');
                return (int) $value;
            case 'contact_person':
                return $this->short($value, $field, 150);
            case 'contact_phone':
                if ($blank) return null;
                $v = trim((string) $value);
                if (!preg_match('/^[0-9+() \\-]{3,40}$/', $v)) throw new InvalidArgumentException('Enter a phone number');
                return $v;
            case 'presumptive_diagnosis':
            case 'treatment_action':
            case 'education':
            case 'clinical_summary':
                return $this->text($value, $field, 4000);
            case 'hiv_detail':
                if ($blank) return null;
                if (!IpdCatalogue::has('hiv_detail', $value)) throw new InvalidArgumentException('Unknown HIV detail');
                return (int) $value;
            case 'tpt':
                if ($blank) return null;
                if (!in_array((int) $value, [1, 2], true)) throw new InvalidArgumentException('TPT must be yes or no');
                if ((int) $row['hiv_detail'] !== 1) throw new InvalidArgumentException('TPT is recorded for a known PLHIV status');
                return (int) $value;
            case 'tpt_year':
                if ($blank) return null;
                if ((int) $row['tpt'] !== 1) throw new InvalidArgumentException('A TPT year needs TPT = yes');
                $y = (int) $value;
                if ($y < 1990 || $y > (int) date('Y')) throw new InvalidArgumentException('TPT year is not valid');
                return $y;
            default:
                throw new InvalidArgumentException("Unknown field '$field'");
        }
    }

    private function serviceExists(int $id): void
    {
        $s = $this->db->prepare('SELECT 1 FROM services WHERE id = ?');
        $s->execute([$id]);
        if (!$s->fetchColumn()) throw new InvalidArgumentException('Unknown service');
    }

    private function orderPaid(int $orderId, int $cache): bool
    {
        if ($cache !== 0) return true;
        $s = $this->db->prepare('SELECT 1 FROM receipts WHERE order_id = ? AND deleted = 0 AND active = 1 LIMIT 1');
        $s->execute([$orderId]);
        return (bool) $s->fetchColumn();
    }

    private function clock($time): string
    {
        $ts = strtotime((string) $time);
        return $ts ? date('H:i:s', $ts) : '00:00:00';
    }

    private function short($value, string $field, int $max): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) return null;
        $v = trim((string) $value);
        if (mb_strlen($v) > $max) throw new InvalidArgumentException("$field is too long");
        return $v;
    }

    private function text($value, string $field, int $max): ?string
    {
        return $this->short($value, $field, $max);
    }

    private function duplicate(PDOException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 1062;
    }

    private function rollback(): void
    {
        if ($this->db->inTransaction()) $this->db->rollBack();
    }
}
