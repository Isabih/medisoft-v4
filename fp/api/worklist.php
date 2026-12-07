<?php
/* =============================================================================
   GET /api/worklist.php?view=kpis|today|postpartum|upcoming|missed|stock
                        [&month=YYYY-MM] [&date=YYYY-MM-DD (today view, testing)]
   Integrated mode:
     today      -> Medisoft clientts (service PF) + patients + upid_patients,
                   with triage (vital_sign) and FP-consultation status per row
     postpartum -> fp_v_deliveries (maternity integration point)
     upcoming / missed -> fp_appointments (FP-owned book)
     stock      -> fp_stock_items
   Shapes mirror the front-end static datasets one-for-one.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

/* FP_SERVICE_ID comes from api/site-constants.php (one definition, checked
   against the seeded base by db/selftest.php). */

$view = $_GET['view'] ?? 'kpis';

switch ($view) {

    case 'kpis': {
        $month = month_param();
        $pp = db()->prepare(
            "SELECT COALESCE(SUM(fp_status <> 'none'),0) AS num, COUNT(*) AS den
             FROM fp_v_deliveries WHERE DATE_FORMAT(delivery_date, '%Y-%m') = ?");
        $pp->execute([$month]);
        $p = $pp->fetch();

        $mi = db()->prepare(
            "SELECT COUNT(*) AS missed FROM fp_appointments
             WHERE status = 'missed' AND DATE_FORMAT(appt_date, '%Y-%m') = ?");
        $mi->execute([$month]);
        $missed = (int)$mi->fetch()['missed'];

        $enrolled = (int)db()->query(
            /* enrolled_date IS NOT NULL excludes details-only rows - see api/clients.php. */
            "SELECT COUNT(*) FROM fp_enrollments
              WHERE status <> 'Discharged' AND enrolled_date IS NOT NULL")->fetchColumn();

        $den = (int)$p['den']; $num = (int)$p['num'];
        json_ok([
            'month'      => $month,
            'postpartum' => [
                'numerator' => $num, 'denominator' => $den,
                'percent'   => $den ? (int)round(100 * $num / $den) : 0,
                'hasData'   => $den > 0,
            ],
            'missed' => [
                'numerator' => $missed, 'denominator' => $enrolled,
                'percent'   => $enrolled ? (int)round(100 * $missed / $enrolled) : 0,
            ],
        ]);
    }

    case 'today': {
        /* The PF queue: reception oriented the patient to service PF (clientts),
           triage may have taken vitals (vital_sign), FP may have consulted.
           ?date= lets tests exercise the join on a day that has data. */
        $date = date_param('date', date('Y-m-d'));
        $st = db()->prepare(
            "SELECT c.client_id AS patientId,
                    c.token, c.visits AS visitCode,
                    DATE_FORMAT(c.time, '%H:%i') AS time,
                    p.given_name, p.family_name, p.beneficiary, p.patient_id,
                    p.age AS raw_age, p.sex AS raw_sex, p.tel AS contact,
                    up.upid AS upid,
                    e.current_method AS methodKey, e.current_method_label AS methodLabel,
                    EXISTS (SELECT 1 FROM vital_sign v
                            WHERE v.patient_id = c.client_id AND v.date = c.date) AS triaged,
                    EXISTS (SELECT 1 FROM fp_consultations fc
                            WHERE fc.patient_id = c.client_id AND fc.consult_date = c.date
                              AND fc.status = 'completed') AS consulted
             FROM clientts c
             JOIN patients p        ON p.patient_id = c.client_id
             LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
             LEFT JOIN fp_enrollments e ON e.patient_id = p.patient_id
             WHERE c.service_id = ? AND c.date = ? AND c.deleted = 0
             ORDER BY c.token");
        $st->execute([FP_SERVICE_ID, $date]);

        $rows = [];
        foreach ($st as $r) {
            $consulted = (int)$r['consulted'] === 1;
            $triaged   = (int)$r['triaged'] === 1;
            $rows[] = [
                'patientId'     => (int)$r['patientId'],
                'upid'          => $r['upid'] ?: ('PID-' . $r['patientId']),
                'visitCode'     => $r['visitCode'],
                'name'          => patient_name($r),
                'age'           => age_int($r['raw_age']),
                'sex'           => map_sex($r['raw_sex']),
                'type'          => 'scheduled',
                'serviceStatus' => $consulted ? 'Serviced' : ($triaged ? 'Waiting' : 'Waiting'),
                'methodKey'     => $r['methodKey'],
                'methodLabel'   => $r['methodLabel'] ?: null,
                'reason'        => ($triaged ? 'Triage done' : 'Awaiting triage') . ' · queue #' . $r['token'],
                'time'          => $r['time'],
                'contact'       => $r['contact'],
            ];
        }
        json_ok($rows);
    }

    case 'postpartum': {
        $month = month_param();
        $st = db()->prepare(
            "SELECT upid, name, age_years AS age, contact,
                    delivery_date AS deliveryDate, fp_status AS fpStatus
             FROM fp_v_deliveries
             WHERE DATE_FORMAT(delivery_date, '%Y-%m') = ? AND fp_status = 'none'
             ORDER BY delivery_date");
        $st->execute([$month]);
        json_ok($st->fetchAll());
    }

    case 'upcoming': {
        $days = min(90, max(1, (int)($_GET['days'] ?? 31)));
        $st = db()->prepare(
            "SELECT a.upid, a.patient_id AS patientId,
                    p.given_name, p.family_name, p.beneficiary, p.patient_id,
                    p.age AS raw_age, p.tel AS contact,
                    a.appt_date AS nextVisit, a.method_key AS methodKey,
                    e.current_method_label AS methodLabel
             FROM fp_appointments a
             LEFT JOIN patients p ON p.patient_id = a.patient_id
             LEFT JOIN fp_enrollments e ON e.patient_id = a.patient_id
             WHERE a.status = 'scheduled'
               AND a.appt_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
             ORDER BY a.appt_date");
        $st->execute([$days]);
        $rows = [];
        foreach ($st as $r) {
            $rows[] = [
                /* patientId travels with every list row now: the interface shows
                   it beside the UPID so a screen can be checked against the
                   database without translating an identifier by hand. */
                'patientId' => (int)$r['patientId'],
                'upid' => $r['upid'] ?: ('PID-' . $r['patientId']),
                'name' => patient_name($r), 'age' => age_int($r['raw_age']),
                'nextVisit' => $r['nextVisit'], 'methodKey' => $r['methodKey'],
                'methodLabel' => $r['methodLabel'], 'contact' => $r['contact'],
            ];
        }
        json_ok($rows);
    }

    case 'missed': {
        /* First, roll scheduled appointments whose date has passed into missed */
        db()->exec(
            "UPDATE fp_appointments SET status = 'missed', missed_marked_at = NOW()
             WHERE status = 'scheduled' AND appt_date < CURDATE()");

        $month = month_param();
        $st = db()->prepare(
            "SELECT a.upid, a.patient_id AS patientId,
                    p.given_name, p.family_name, p.beneficiary, p.patient_id,
                    p.age AS raw_age, p.tel AS contact,
                    a.appt_date AS missedDate, a.method_key AS methodKey,
                    e.current_method_label AS methodLabel
             FROM fp_appointments a
             LEFT JOIN patients p ON p.patient_id = a.patient_id
             LEFT JOIN fp_enrollments e ON e.patient_id = a.patient_id
             WHERE a.status = 'missed' AND DATE_FORMAT(a.appt_date, '%Y-%m') = ?
             ORDER BY a.appt_date");
        $st->execute([$month]);
        $rows = [];
        foreach ($st as $r) {
            $rows[] = [
                'patientId' => (int)$r['patientId'],
                'upid' => $r['upid'] ?: ('PID-' . $r['patientId']),
                'name' => patient_name($r), 'age' => age_int($r['raw_age']),
                'missedDate' => $r['missedDate'], 'methodKey' => $r['methodKey'],
                'methodLabel' => $r['methodLabel'], 'contact' => $r['contact'],
            ];
        }
        json_ok($rows);
    }

    case 'stock': {
        $rows = db()->query(
            "SELECT code, name, current_qty AS current, threshold,
                    last_restock AS lastRestock,
                    CASE WHEN current_qty <= 0 THEN 'stockout'
                         WHEN current_qty < threshold THEN 'low'
                         ELSE 'available' END AS status
             FROM fp_stock_items ORDER BY code")->fetchAll();
        json_ok($rows);
    }

    default:
        json_error('Unknown view: ' . $view);
}
