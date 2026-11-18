<?php
/** Read-only worklist chips for Cancer Screening. */
require_once __DIR__ . '/CancerService.php';

class CancerReportModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function worklist(string $date): array
    {
        $sid = CancerService::id($this->db);
        if ($sid === null) {
            return ['available' => false, 'rows' => []];
        }
        $has = (int) $this->db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cancer_visit'")->fetchColumn();
        if (!$has) {
            return ['available' => false, 'rows' => []];
        }

        $q = $this->db->prepare(
            "SELECT c.client_id,
                    v.programme, v.entry_mode, v.disposition AS visit_disposition, v.next_appointment AS visit_next,
                    cv.screening_method, cv.via_result, cv.disposition AS cerv_disposition, cv.next_appointment AS cerv_next, cv.hpv_pending,
                    cf.followup_reason,
                    hl.result AS hpv_result,
                    b.exam_reason, b.cbe_finding, b.us_requested, b.disposition AS breast_disposition, b.next_appointment AS breast_next,
                    ur.id AS us_req_id, ur.rad_order_id,
                    urep.birads
             FROM clientts c
             LEFT JOIN cancer_visit v ON v.patient_id = c.client_id AND v.visit_date = c.`date` AND v.service_id = c.service_id
             LEFT JOIN cancer_cervical cv ON cv.visit_id = v.id
             LEFT JOIN cancer_cervical_followup cf ON cf.visit_id = v.id
             LEFT JOIN cancer_hpv_lab hl ON hl.visit_id = v.id
             LEFT JOIN cancer_breast b ON b.visit_id = v.id
             LEFT JOIN cancer_breast_us_request ur ON ur.visit_id = v.id
             LEFT JOIN cancer_breast_us_report urep ON urep.visit_id = v.id
             WHERE c.service_id = ? AND c.`date` = ? AND (c.deleted IS NULL OR c.deleted = 0)"
        );
        $q->execute([$sid, $date]);
        $rows = [];
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            $chips = [];
            $prog = $r['programme'] ?: null;
            if ($prog === 'cervical' || $prog === 'both' || $r['screening_method'] || $r['followup_reason']) {
                $chips[] = ['text' => $r['followup_reason'] ? 'Cervical FU' : 'Cervical', 'cls' => 'info', 'title' => 'Cervical screening'];
            }
            if ($prog === 'breast' || $prog === 'both' || $r['cbe_finding'] || $r['exam_reason']) {
                $chips[] = ['text' => 'Breast', 'cls' => 'info', 'title' => 'Breast CBE'];
            }
            if ($r['via_result']) {
                $cls = strpos((string) $r['via_result'], 'minus') !== false ? 'success' : 'warning';
                $chips[] = ['text' => 'VIA ' . str_replace('_', ' ', (string) $r['via_result']), 'cls' => $cls, 'title' => 'VIA result'];
            }
            if ($r['hpv_result']) {
                $cls = $r['hpv_result'] === 'negative' ? 'success' : ($r['hpv_result'] === 'positive' ? 'danger' : 'muted');
                $chips[] = ['text' => 'HPV ' . $r['hpv_result'], 'cls' => $cls, 'title' => 'HPV lab result'];
            } elseif (!empty($r['hpv_pending'])) {
                $chips[] = ['text' => 'HPV pending', 'cls' => 'muted', 'title' => 'HPV specimen requested'];
            }
            $next = $r['cerv_next'] ?: ($r['breast_next'] ?: $r['visit_next']);
            if ($next) {
                $chips[] = ['text' => 'RDV ' . substr((string) $next, 0, 10), 'cls' => 'muted', 'title' => 'Next appointment'];
            }
            if (!empty($r['us_requested']) || $r['us_req_id']) {
                $pending = empty($r['birads']);
                $chips[] = [
                    'text' => $pending ? 'US pending' : ('BI-RADS ' . $r['birads']),
                    'cls' => $pending ? 'warning' : 'success',
                    'title' => $pending ? 'Breast ultrasound requested' : 'Ultrasound report on file',
                ];
            }
            if (!$chips) {
                continue;
            }
            $rows[(string) $r['client_id']] = ['chips' => $chips];
        }

        return ['available' => true, 'rows' => $rows];
    }
}
