<?php
require_once __DIR__ . '/SurgeryRules.php';

/**
 * sg_procedure + sg_checklist (PLANS/12-surgery §4, §5). One row per procedure on a visit
 * (patient + date + service 8); a visit may hold several.
 *
 * Host tables are read, never written: patients (exists), clientts (queued in Surgery that day),
 * orders + acts (the act line billed in the Acts step that a procedure links to).
 * Every write is keyed by patient AND procedure id, so a request can never reach another patient's row.
 * A completed record is read-only until reopened (with a reason). Removal is soft and only for a draft.
 */
class ProcedureModel
{
    const SERVICE_ID = 8;
    const DRAFT = 1;
    const COMPLETED = 2;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /* ---------------- reads ---------------- */

    /** The visit's procedures (not removed), oldest first, each with its checklist. */
    public function forVisit(int $patientId, string $date): array
    {
        $this->key($patientId, $date);
        $s = $this->db->prepare('SELECT * FROM sg_procedure WHERE patient_id = ? AND visit_date = ? AND service_id = ? AND deleted = 0 ORDER BY id');
        $s->execute([$patientId, $date, self::SERVICE_ID]);
        return array_map([$this, 'withChecklist'], $s->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Earlier procedures of the patient (any other date), newest first. Read-only summary. */
    public function history(int $patientId, string $exceptDate, int $limit = 50): array
    {
        $this->key($patientId, $exceptDate);
        $s = $this->db->prepare('SELECT id, visit_date, procedure_name, status, anaesthesia_type, complication, complication_detail,
                                        follow_up, follow_up_reason, follow_up_date, performed_by, completed_at
                                 FROM sg_procedure WHERE patient_id = ? AND visit_date <> ? AND deleted = 0
                                 ORDER BY visit_date DESC, id DESC LIMIT ' . max(1, min(200, $limit)));
        $s->execute([$patientId, $exceptDate]);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Act lines billed for the patient that day (host orders, type soins, not deleted), with the procedure linked to each. */
    public function billedActs(int $patientId, string $date): array
    {
        $this->key($patientId, $date);
        $s = $this->db->prepare("SELECT o.order_id, o.item AS act_id, a.act, a.speciality
                                 FROM orders o JOIN acts a ON a.act_id = o.item
                                 WHERE o.client_id = ? AND o.`date` = ? AND o.type = 'soins' AND o.deleted = 0
                                 ORDER BY o.order_id");
        $s->execute([$patientId, $date]);
        $rows = $s->fetchAll(PDO::FETCH_ASSOC);
        $l = $this->db->prepare('SELECT order_id, id FROM sg_procedure WHERE patient_id = ? AND visit_date = ? AND deleted = 0 AND order_id IS NOT NULL');
        $l->execute([$patientId, $date]);
        $linked = $l->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($rows as &$r) $r['procedure_id'] = isset($linked[$r['order_id']]) ? (int) $linked[$r['order_id']] : null;
        return $rows;
    }

    /** One procedure of THIS patient, or DomainException. */
    public function get(int $patientId, int $id): array
    {
        $s = $this->db->prepare('SELECT * FROM sg_procedure WHERE id = ? AND patient_id = ? AND deleted = 0');
        $s->execute([$id, $patientId]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        if (!$r) throw new DomainException('No such procedure for this patient');
        return $this->withChecklist($r);
    }

    /* ---------------- writes ---------------- */

    /** New draft. Either $orderId (an act line billed that day) or a typed $name. */
    public function create(int $patientId, string $date, ?int $orderId, ?string $name, int $userId): array
    {
        $this->key($patientId, $date);
        $this->requirePatient($patientId);
        if (!$this->queued($patientId, $date)) throw new DomainException('This patient is not in the Surgery queue on ' . $date);
        $actId = null;
        if ($orderId) {
            $s = $this->db->prepare("SELECT o.order_id, o.item, a.act FROM orders o JOIN acts a ON a.act_id = o.item
                                     WHERE o.order_id = ? AND o.client_id = ? AND o.`date` = ? AND o.type = 'soins' AND o.deleted = 0");
            $s->execute([$orderId, $patientId, $date]);
            $o = $s->fetch(PDO::FETCH_ASSOC);
            if (!$o) throw new DomainException('That act is not billed for this patient on ' . $date);
            $d = $this->db->prepare('SELECT 1 FROM sg_procedure WHERE order_id = ? AND deleted = 0');
            $d->execute([$orderId]);
            if ($d->fetchColumn()) throw new DomainException('That act already has a surgical record');
            $actId = (int) $o['item'];
            $name = (string) $o['act'];
        }
        $name = SurgeryRules::normalise('procedure_name', $name, $date);
        $this->db->prepare('INSERT INTO sg_procedure (patient_id, visit_date, service_id, order_id, act_id, procedure_name, user_id) VALUES (?,?,?,?,?,?,?)')
            ->execute([$patientId, $date, self::SERVICE_ID, $orderId ?: null, $actId, $name, $userId ?: null]);
        return $this->get($patientId, (int) $this->db->lastInsertId());
    }

    public function saveField(int $patientId, int $id, string $field, $value, int $userId): array
    {
        $row = $this->editable($patientId, $id);
        if ($field === 'procedure_name' && $row['order_id']) throw new InvalidArgumentException('The procedure name comes from the billed act; change the act in the Acts step');
        $v = SurgeryRules::normalise($field, $value, $row['visit_date']);
        SurgeryRules::check($row, $field, $v);
        $set = ["`$field` = ?"];
        $args = [$v];
        foreach (SurgeryRules::clears($field, $v) as $c) $set[] = "`$c` = NULL";
        $set[] = '`user_id` = ?';
        $args[] = $userId ?: null;
        $args[] = $id;
        $args[] = $patientId;
        $this->db->prepare('UPDATE sg_procedure SET ' . implode(', ', $set) . ' WHERE id = ? AND patient_id = ? AND status = ' . self::DRAFT . ' AND deleted = 0')
            ->execute($args);
        return $this->get($patientId, $id);
    }

    public function saveChecklist(int $patientId, int $id, string $code, $response, int $userId): array
    {
        $this->editable($patientId, $id);
        $r = SurgeryRules::checklistResponse($code, $response);
        if ($r === null) {
            $this->db->prepare('DELETE FROM sg_checklist WHERE procedure_id = ? AND item_code = ?')->execute([$id, $code]);
        } else {
            $this->db->prepare('INSERT INTO sg_checklist (procedure_id, item_code, response, user_id) VALUES (?,?,?,?)
                                ON DUPLICATE KEY UPDATE response = VALUES(response), user_id = VALUES(user_id)')
                ->execute([$id, $code, $r, $userId ?: null]);
        }
        return $this->get($patientId, $id);
    }

    /** Draft → completed, or SurgeryIncomplete listing what is missing. */
    public function complete(int $patientId, int $id, int $userId): array
    {
        $row = $this->editable($patientId, $id);
        $missing = SurgeryRules::missing($row, $row['checklist']);
        if ($missing) throw new SurgeryIncomplete($missing);
        $this->db->prepare('UPDATE sg_procedure SET status = ?, completed_at = NOW(), completed_by = ? WHERE id = ? AND patient_id = ? AND status = ?')
            ->execute([self::COMPLETED, $userId ?: null, $id, $patientId, self::DRAFT]);
        return $this->get($patientId, $id);
    }

    public function reopen(int $patientId, int $id, $reason, int $userId): array
    {
        $row = $this->get($patientId, $id);
        if ((int) $row['status'] !== self::COMPLETED) throw new DomainException('Only a completed record can be reopened');
        $reason = is_scalar($reason) ? trim((string) $reason) : '';
        if ($reason === '') throw new InvalidArgumentException('Give the reason for reopening the record');
        if (mb_strlen($reason) > 255) throw new InvalidArgumentException('The reason is longer than 255 characters');
        $this->db->prepare('UPDATE sg_procedure SET status = ?, reopened_at = NOW(), reopened_by = ?, reopen_reason = ? WHERE id = ? AND patient_id = ?')
            ->execute([self::DRAFT, $userId ?: null, $reason, $id, $patientId]);
        return $this->get($patientId, $id);
    }

    public function remove(int $patientId, int $id, int $userId): void
    {
        $this->editable($patientId, $id);
        $this->db->prepare('UPDATE sg_procedure SET deleted = 1, deleted_at = NOW(), deleted_by = ? WHERE id = ? AND patient_id = ? AND status = ?')
            ->execute([$userId ?: null, $id, $patientId, self::DRAFT]);
    }

    /* ---------------- helpers ---------------- */

    private function editable(int $patientId, int $id): array
    {
        $row = $this->get($patientId, $id);
        if ((int) $row['status'] === self::COMPLETED) throw new DomainException('This record is completed. Reopen it to change it.');
        return $row;
    }

    private function withChecklist(array $r): array
    {
        $s = $this->db->prepare('SELECT item_code, response FROM sg_checklist WHERE procedure_id = ?');
        $s->execute([(int) $r['id']]);
        $r['checklist'] = array_map('intval', $s->fetchAll(PDO::FETCH_KEY_PAIR));
        foreach (['started_at', 'ended_at'] as $t) if (!empty($r[$t])) $r[$t] = substr($r[$t], 0, 5);
        return $r;
    }

    private function key(int $patientId, string $date): void
    {
        if ($patientId <= 0) throw new InvalidArgumentException('patient_id is required');
        if (!SurgeryRules::validDate($date)) throw new InvalidArgumentException('Invalid visit date');
    }

    private function requirePatient(int $patientId): void
    {
        $s = $this->db->prepare('SELECT 1 FROM patients WHERE patient_id = ?');
        $s->execute([$patientId]);
        if (!$s->fetchColumn()) throw new DomainException('No such patient');
    }

    private function queued(int $patientId, string $date): bool
    {
        $s = $this->db->prepare('SELECT 1 FROM clientts WHERE client_id = ? AND service_id = ? AND `date` = ? AND (deleted IS NULL OR deleted = 0) LIMIT 1');
        $s->execute([$patientId, self::SERVICE_ID, $date]);
        return (bool) $s->fetchColumn();
    }
}

/** Complete refused: carries the list of what is missing (answered 409 with that list). */
class SurgeryIncomplete extends DomainException
{
    public array $missing;

    public function __construct(array $missing)
    {
        parent::__construct('The record cannot be completed yet: ' . count($missing) . ' item(s) missing');
        $this->missing = $missing;
    }
}
