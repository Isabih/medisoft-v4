<?php
require_once __DIR__ . '/IpdCatalogue.php';
require_once __DIR__ . '/IpdRules.php';
require_once __DIR__ . '/AdmissionModel.php';

/** Oxygen entries. Billing uses the host order insert and only after an explicit confirm. */
class OxygenModel
{
    private PDO $db;
    private AdmissionModel $admissions;
    private const PRICE = [1 => 'ta', 2 => 'tc', 3 => 'te', 4 => 'tb', 5 => 'te', 6 => 'td', 7 => 'td', 8 => 'td', 9 => 'td', 16 => 'td', 17 => 'td', 18 => 'td', 19 => 'td'];

    public function __construct(PDO $db, AdmissionModel $admissions)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->admissions = $admissions;
    }

    public function save(int $admissionId, int $patientId, array $in, int $userId): array
    {
        $stay = $this->need($admissionId, $patientId);
        $start = $this->stamp($in['start_at'] ?? '', 'start');
        $end = $this->stamp($in['end_at'] ?? '', 'end');
        if ($start < $stay['admitted_at']) throw new InvalidArgumentException('Oxygen start is before admission');
        $hours = IpdRules::oxygenHours($start, $end);
        $delivery = (int) ($in['delivery'] ?? 0);
        if (!IpdCatalogue::has('oxygen_delivery', $delivery)) throw new InvalidArgumentException('Choose how oxygen was given');
        $other = trim((string) ($in['delivery_other'] ?? ''));
        if ($delivery === 6 && $other === '') throw new InvalidArgumentException('Describe the other delivery method');
        if ($delivery !== 6) $other = '';
        if (mb_strlen($other) > 80) throw new InvalidArgumentException('The delivery description is too long');
        $flow = $this->num($in['flow_lpm'] ?? null, 'flow', 0, 30);
        $s1 = $this->num($in['spo2_start'] ?? null, 'starting SpO2', 0, 100);
        $s2 = $this->num($in['spo2_end'] ?? null, 'ending SpO2', 0, 100);
        $remarks = trim((string) ($in['remarks'] ?? ''));
        if (mb_strlen($remarks) > 4000) throw new InvalidArgumentException('The note is too long');
        $this->db->prepare('INSERT INTO ipd_oxygen (admission_id, start_at, end_at, flow_lpm, spo2_start, spo2_end, delivery, delivery_other, remarks, user_id) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$admissionId, $start, $end, $flow, $s1, $s2, $delivery, $other === '' ? null : $other, $remarks === '' ? null : $remarks, $userId ?: null]);
        return $this->decorate($this->row((int) $this->db->lastInsertId()));
    }

    public function list(int $admissionId, int $patientId): array
    {
        $this->need($admissionId, $patientId);
        $s = $this->db->prepare('SELECT * FROM ipd_oxygen WHERE admission_id = ? ORDER BY start_at, id');
        $s->execute([$admissionId]);
        return array_map(fn($r) => $this->decorate($r), $s->fetchAll(PDO::FETCH_ASSOC));
    }

    public function offer(int $admissionId, int $patientId): array
    {
        $rows = $this->list($admissionId, $patientId);
        $unbilled = array_values(array_filter($rows, fn($r) => empty($r['billed_order_id'])));
        $exact = round(array_sum(array_column($unbilled, 'hours')), 2);
        $acts = $this->admissions->actsLike(IpdCatalogue::all()['oxygen_act_like'] ?? []);
        $hour = null;
        foreach ($acts as $act) {
            if (stripos($act['act'], 'per hour') !== false || stripos($act['act'], 'par heure') !== false) { $hour = $act; break; }
        }
        $price = null;
        if ($hour && $exact > 0) {
            try { $price = $this->price((int) $hour['act_id'], $patientId); } catch (Throwable $e) { $price = null; }
        }
        return [
            'entries' => $rows,
            'unbilled' => $unbilled,
            'exact_hours' => $exact,
            'billable_hours' => $exact > 0 ? IpdRules::billableWholeHours($exact) : 0,
            'act' => $hour,
            'acts' => $acts,
            'price' => $price,
        ];
    }

    public function bill(int $admissionId, int $patientId, int $actId, int $userId, bool $confirm): array
    {
        if (!$confirm) throw new InvalidArgumentException('Billing oxygen needs an explicit confirmation');
        $stay = $this->need($admissionId, $patientId);
        $offer = $this->offer($admissionId, $patientId);
        if (!$offer['act'] || (int) $offer['act']['act_id'] !== $actId) throw new DomainException('That act is not the oxygen-per-hour act in the catalogue');
        if ($offer['billable_hours'] < 1) throw new InvalidArgumentException('There is no unbilled oxygen to add');
        $today = date('Y-m-d');
        $existing = $this->db->prepare("SELECT order_id, quantity, cache FROM orders WHERE client_id = ? AND item = ? AND type = 'soins' AND date = ? AND deleted = 0 LIMIT 1");
        $existing->execute([$patientId, $actId, $today]);
        $have = $existing->fetch(PDO::FETCH_ASSOC);
        if ($have) {
            throw new DomainException('An oxygen line is already on today\'s bill. It was not changed. A cashier can adjust it in the existing bill. Exact unbilled hours: ' . $offer['exact_hours']);
        }
        $price = $this->price($actId, $patientId);
        $result = $this->insertAct($patientId, $actId, $offer['billable_hours'], $price, (int) $stay['service_id'], $today, $userId);
        if (($result['status'] ?? '') !== 'success' || empty($result['order_id'])) {
            throw new DomainException($result['message'] ?? 'The oxygen act was not created');
        }
        $ids = array_column($offer['unbilled'], 'id');
        $in = implode(',', array_fill(0, count($ids), '?'));
        $this->db->prepare("UPDATE ipd_oxygen SET billed_order_id = ? WHERE billed_order_id IS NULL AND id IN ($in)")
            ->execute(array_merge([(int) $result['order_id']], $ids));
        return ['order_id' => (int) $result['order_id'], 'quantity' => $offer['billable_hours'], 'exact_hours' => $offer['exact_hours'], 'price' => $price];
    }

    private function decorate(array $row): array
    {
        $row['hours'] = IpdRules::oxygenHours($row['start_at'], $row['end_at']);
        return $row;
    }

    private function row(int $id): array
    {
        $s = $this->db->prepare('SELECT * FROM ipd_oxygen WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    private function need(int $admissionId, int $patientId): array
    {
        $stay = $this->admissions->find($admissionId);
        if (!$stay || (int) $stay['patient_id'] !== $patientId) throw new DomainException('Admission not found');
        if ((int) $stay['status'] !== 1) throw new DomainException('This admission is already closed');
        return $stay;
    }

    /**
     * The live database goes through Orders::insertOrder, which is what order_act_medicals.php calls.
     * That class always opens the configured database, so an isolated test database inserts on its own connection
     * with the same columns. An existing line for the day was already refused above, including a paid one.
     */
    private function insertAct(int $patientId, int $actId, int $quantity, float $price, int $service, string $date, int $userId): array
    {
        $name = (string) $this->db->query('SELECT DATABASE()')->fetchColumn();
        if (!str_ends_with($name, '_ipdtest')) {
            require_once __DIR__ . '/../Orders.php';
            $orders = new Orders();
            return $orders->insertOrder([
                'client_id' => $patientId, 'item' => $actId, 'type' => 'soins', 'quantity' => $quantity,
                'unityp' => $price, 'service' => $service, 'period' => date('F-Y'), 'date' => $date,
                'status' => 'finished', 'insured' => 1, 'user' => $userId,
            ]);
        }
        $this->db->prepare('INSERT INTO orders (client_id, item, type, quantity, unityp, service, period, time, date, status, insured, user)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$patientId, $actId, 'soins', $quantity, $price, $service, date('F-Y'), date('Y-m-d H:i:s'), $date, 'finished', 1, $userId]);
        return ['status' => 'success', 'order_id' => (int) $this->db->lastInsertId()];
    }

    private function price(int $actId, int $patientId): float
    {
        $s = $this->db->prepare('SELECT ip.insu_id FROM patients p LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id WHERE p.patient_id = ?');
        $s->execute([$patientId]);
        $col = self::PRICE[(int) $s->fetchColumn()] ?? 'td';
        $a = $this->db->prepare("SELECT `$col` AS price FROM acts WHERE act_id = ?");
        $a->execute([$actId]);
        $price = $a->fetchColumn();
        if ($price === false || $price === null) throw new DomainException('The oxygen act has no price');
        return (float) $price;
    }

    private function stamp($value, string $label): string
    {
        $v = trim(str_replace('T', ' ', (string) $value));
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $v)) $v .= ':00';
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $v)) throw new InvalidArgumentException("Oxygen $label time is not valid");
        return $v;
    }

    private function num($value, string $label, float $min, float $max): ?float
    {
        if ($value === null || $value === '') return null;
        if (!is_numeric($value)) throw new InvalidArgumentException("$label must be a number");
        $n = (float) $value;
        if ($n < $min || $n > $max) throw new InvalidArgumentException("$label is outside the values this form can store");
        return $n;
    }
}
