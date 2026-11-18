<?php
require_once __DIR__ . '/IpdCatalogue.php';
require_once __DIR__ . '/IpdRules.php';
require_once __DIR__ . '/AdmissionModel.php';

/** Slots derived from host prescriptions. This model never writes orders or posologies. */
class MarModel
{
    private PDO $db;
    private AdmissionModel $admissions;

    public function __construct(PDO $db, AdmissionModel $admissions)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->admissions = $admissions;
    }

    public function regenerate(int $admissionId): array
    {
        $stay = $this->admissions->find($admissionId);
        if (!$stay) throw new DomainException('Admission not found');
        $cat = IpdCatalogue::all()['mar'];
        $rx = $this->prescriptions($stay);
        $now = date('Y-m-d H:i:s');
        $unscheduled = [];
        foreach ($rx as $order) {
            $stop = $this->stopRow((int) $order['order_id']);
            $built = IpdRules::marSlots(
                (string) $order['posologie'],
                (string) $order['duration'],
                (string) ($order['pos_date'] ?: $order['date']),
                $cat['patterns'],
                (int) $cat['max_days'],
                $this->notBefore($stay, $order),
                (string) $cat['status']
            );
            if (!$built['ok']) {
                $unscheduled[] = ['order_id' => (int) $order['order_id'], 'drug' => $order['drug'], 'posologie' => $order['posologie'], 'reason' => $built['reason']];
                continue;
            }
            $desired = $built['slots'];
            if ($stop) $desired = array_values(array_filter($desired, fn($at) => $at < $stop['stopped_at']));
            $have = $this->db->prepare('SELECT id, scheduled_at, status FROM ipd_mar_slot WHERE order_id = ? AND admission_id = ?');
            $have->execute([(int) $order['order_id'], $admissionId]);
            $existing = $have->fetchAll(PDO::FETCH_ASSOC);
            $drop = IpdRules::pendingIdsToDrop($existing, $desired, $now);
            if ($drop) {
                $in = implode(',', array_fill(0, count($drop), '?'));
                $this->db->prepare("DELETE FROM ipd_mar_slot WHERE status = 1 AND id IN ($in)")->execute($drop);
            }
            $known = [];
            foreach ($existing as $e) $known[$e['scheduled_at']] = true;
            $ins = $this->db->prepare('INSERT IGNORE INTO ipd_mar_slot (admission_id, order_id, scheduled_at, status, dosage) VALUES (?,?,?,?,?)');
            foreach ($desired as $at) {
                if (isset($known[$at])) continue;
                $ins->execute([$admissionId, (int) $order['order_id'], $at, 1, $built['dose']]);
            }
            if ($stop) {
                $this->db->prepare('UPDATE ipd_mar_slot SET status = 9 WHERE admission_id = ? AND order_id = ? AND status = 1 AND scheduled_at >= ?')
                    ->execute([$admissionId, (int) $order['order_id'], $stop['stopped_at']]);
            }
        }
        return ['unscheduled' => $unscheduled, 'schedule_status' => $cat['status'], 'schedule_note' => $cat['note']];
    }

    public function day(int $admissionId, string $day): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) throw new InvalidArgumentException('Choose a day');
        $meta = $this->regenerate($admissionId);
        $s = $this->db->prepare("SELECT sl.*, o.item, COALESCE(p.description, CONCAT('Medicine ', o.item)) AS drug, pos.posologie
            FROM ipd_mar_slot sl
            JOIN orders o ON o.order_id = sl.order_id
            LEFT JOIN products p ON p.prod_id = o.item
            LEFT JOIN posologies pos ON pos.order_id = o.order_id AND pos.deleted = 0
            WHERE sl.admission_id = ? AND sl.scheduled_at >= ? AND sl.scheduled_at < ? + INTERVAL 1 DAY
            ORDER BY sl.scheduled_at, drug, sl.id");
        $s->execute([$admissionId, $day . ' 00:00:00', $day]);
        $pending = $this->db->prepare('SELECT COUNT(*) FROM ipd_mar_slot WHERE admission_id = ? AND status = 1 AND scheduled_at >= ? AND scheduled_at < ? + INTERVAL 1 DAY');
        $pending->execute([$admissionId, $day . ' 00:00:00', $day]);
        return $meta + ['day' => $day, 'slots' => $s->fetchAll(PDO::FETCH_ASSOC), 'pending' => (int) $pending->fetchColumn()];
    }

    public function record(int $admissionId, int $slotId, int $patientId, array $in, int $userId): array
    {
        $slot = $this->owned($admissionId, $slotId, $patientId);
        $status = (int) ($in['status'] ?? 0);
        if (!IpdCatalogue::has('mar_status', $status) || $status === 1 || $status === 9) {
            throw new InvalidArgumentException('Choose what happened to this dose');
        }
        $reason = trim((string) ($in['not_given_reason'] ?? ''));
        $needs = in_array($status, array_map('intval', IpdCatalogue::all()['mar_reason_required']), true);
        if ($needs && $reason === '') throw new InvalidArgumentException('A reason is required when the dose was not given');
        if (!$needs) $reason = $reason === '' ? null : $reason;
        if ($reason !== null && mb_strlen($reason) > 500) throw new InvalidArgumentException('The reason is too long');
        $given = in_array($status, [2, 3], true);
        $at = null; $dose = null; $route = null;
        if ($given) {
            $at = trim(str_replace('T', ' ', (string) ($in['administered_at'] ?? '')));
            if ($at === '') $at = date('Y-m-d H:i:s');
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $at)) $at .= ':00';
            if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $at)) throw new InvalidArgumentException('Administration time is not valid');
            $dose = trim((string) ($in['dosage'] ?? ''));
            if ($dose === '') $dose = trim((string) ($slot['dosage'] ?? ''));
            if ($dose === '' || mb_strlen($dose) > 40) throw new InvalidArgumentException('Enter the dose given');
            $routeIn = $in['route'] ?? '';
            if ($routeIn === '' || $routeIn === null) $route = null;
            else {
                $route = (int) $routeIn;
                if (!IpdCatalogue::has('route', $route)) throw new InvalidArgumentException('Choose the route');
            }
        }
        $this->db->prepare('UPDATE ipd_mar_slot SET status = ?, administered_at = ?, dosage = ?, route = ?, not_given_reason = ?, user_id = ? WHERE id = ?')
            ->execute([$status, $at, $given ? $dose : $slot['dosage'], $route, $reason, $userId ?: null, $slotId]);
        $s = $this->db->prepare('SELECT * FROM ipd_mar_slot WHERE id = ?');
        $s->execute([$slotId]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    public function stop(int $admissionId, int $orderId, int $patientId, string $reason, int $userId, ?string $when = null): array
    {
        $stay = $this->ownedOrder($admissionId, $orderId, $patientId);
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) throw new InvalidArgumentException('Stopping a medicine needs a reason');
        $when = trim(str_replace('T', ' ', (string) $when));
        if ($when === '') $when = date('Y-m-d H:i:s');
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $when)) $when .= ':00';
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $when)) throw new InvalidArgumentException('Stop time is not valid');
        if ($when < $stay['admitted_at']) throw new InvalidArgumentException('Stop time is before admission');
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO ipd_mar_stop (admission_id, order_id, stopped_at, reason, user_id) VALUES (?,?,?,?,?)
                ON DUPLICATE KEY UPDATE stopped_at = VALUES(stopped_at), reason = VALUES(reason), user_id = VALUES(user_id)')
                ->execute([$admissionId, $orderId, $when, $reason, $userId ?: null]);
            $this->db->prepare('UPDATE ipd_mar_slot SET status = 9, user_id = ? WHERE admission_id = ? AND order_id = ? AND status = 1 AND scheduled_at >= ?')
                ->execute([$userId ?: null, $admissionId, $orderId, $when]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        return $this->stopRow($orderId);
    }

    private function prescriptions(array $stay): array
    {
        $from = substr($stay['admitted_at'], 0, 10);
        $to = $stay['discharged_at'] ? substr($stay['discharged_at'], 0, 10) : null;
        $sql = "SELECT o.order_id, o.item, o.date, o.time, COALESCE(p.description, CONCAT('Medicine ', o.item)) AS drug,
                       pos.posologie, pos.duration, pos.date AS pos_date
                FROM orders o
                JOIN posologies pos ON pos.order_id = o.order_id AND pos.deleted = 0
                LEFT JOIN products p ON p.prod_id = o.item
                WHERE o.client_id = ? AND o.type = 'med' AND o.deleted = 0 AND o.date >= ?";
        $args = [(int) $stay['patient_id'], $from];
        if ($to) { $sql .= ' AND o.date <= ?'; $args[] = $to; }
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    private function notBefore(array $stay, array $order): string
    {
        $clock = '00:00:00';
        $ts = strtotime((string) ($order['time'] ?? ''));
        if ($ts) $clock = date('H:i:s', $ts);
        $rx = substr((string) ($order['pos_date'] ?: $order['date']), 0, 10) . ' ' . $clock;
        return max($stay['admitted_at'], $rx);
    }

    private function stopRow(int $orderId): ?array
    {
        $s = $this->db->prepare('SELECT * FROM ipd_mar_stop WHERE order_id = ?');
        $s->execute([$orderId]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    private function owned(int $admissionId, int $slotId, int $patientId): array
    {
        $s = $this->db->prepare('SELECT sl.*, a.patient_id, a.status AS admission_status FROM ipd_mar_slot sl JOIN ipd_admission a ON a.id = sl.admission_id WHERE sl.id = ? AND sl.admission_id = ?');
        $s->execute([$slotId, $admissionId]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        if (!$r || (int) $r['patient_id'] !== $patientId) throw new DomainException('Dose not found');
        if ((int) $r['admission_status'] !== 1) throw new DomainException('This admission is already closed');
        return $r;
    }

    private function ownedOrder(int $admissionId, int $orderId, int $patientId): array
    {
        $stay = $this->admissions->find($admissionId);
        if (!$stay || (int) $stay['patient_id'] !== $patientId) throw new DomainException('Admission not found');
        if ((int) $stay['status'] !== 1) throw new DomainException('This admission is already closed');
        $s = $this->db->prepare("SELECT 1 FROM orders WHERE order_id = ? AND client_id = ? AND type = 'med' AND deleted = 0");
        $s->execute([$orderId, $patientId]);
        if (!$s->fetchColumn()) throw new DomainException('That prescription is not for this patient');
        return $stay;
    }
}
