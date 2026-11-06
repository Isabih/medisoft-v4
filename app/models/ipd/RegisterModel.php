<?php
require_once __DIR__ . '/IpdRules.php';

/** Admissions, discharges, deaths, nights, ward, and insurance. Not an HMIS form. */
class RegisterModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function report(string $from, string $to): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $to < $from) {
            throw new InvalidArgumentException('Choose a start and end date');
        }
        $s = $this->db->prepare("SELECT a.*, r.name AS room_name, p.family_name, p.given_name, p.sex, ins.insurance,
                o.quantity AS nights_billed, h.exit_date
            FROM ipd_admission a
            JOIN patients p ON p.patient_id = a.patient_id
            JOIN hospitals h ON h.id_hosp = a.hospitals_id
            JOIN orders o ON o.order_id = a.ward_order_id
            LEFT JOIN ipd_room r ON r.id = a.room_id
            LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
            LEFT JOIN insurances ins ON ins.id = ip.insu_id
            WHERE a.admitted_at >= ? AND a.admitted_at < ? + INTERVAL 1 DAY
            ORDER BY a.admitted_at, a.id");
        $s->execute([$from . ' 00:00:00', $to]);
        $rows = $s->fetchAll(PDO::FETCH_ASSOC);
        $deaths = 0; $discharges = 0; $sum = 0; $n = 0;
        foreach ($rows as &$row) {
            $row['patient_name'] = trim($row['family_name'] . ' ' . $row['given_name']);
            $end = $row['discharged_at'] ?: $row['exit_date'];
            try { $row['nights_spent'] = IpdRules::nights($row['admitted_at'], (string) $end); }
            catch (Throwable $e) { $row['nights_spent'] = null; }
            if ((int) $row['status'] === 2) {
                $discharges++;
                if ($row['nights_spent'] !== null) { $n++; $sum += (int) $row['nights_spent']; }
            }
            if ((int) $row['discharge_status'] === 4) $deaths++;
        }
        return [
            'from' => $from, 'to' => $to, 'rows' => $rows,
            'counts' => [
                'admissions' => count($rows),
                'discharges' => $discharges,
                'deaths' => $deaths,
                'still_in' => count($rows) - $discharges,
                'mean_nights' => $n ? round($sum / $n, 1) : null,
            ],
        ];
    }
}
