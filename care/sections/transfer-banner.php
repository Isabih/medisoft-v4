<?php
/**
 * care/sections/transfer-banner.php — the read-only "Transfer information" banner shown in the patient
 * header of a consultation page when the patient was moved here by an internal orientation (7 Oct 2026,
 * code quality pass phase 5; this exact block was copied in cpn/cpn.php, opd/opd-adult.php and maternity/maternity.php).
 *
 * Shows the most recent internal_transfers row for $code (from-service → to-service · reason) OF THIS VISIT: the
 * transfer date must be the page's visit date ($date) and this page's service ($service) must be the one the
 * patient was sent to or from (2 Nov 2026: before, the latest transfer ever was shown, on every later visit and on
 * every service). Read only; nothing writes. Needs $code (patient id) in scope, and uses $date / $service when the
 * page has them (without them it falls back to today and any service); opens its own PDO through link2.php's
 * Database, as the three inline copies did, so it does not depend on the page's $pdo/$dbh.
 */
if (!empty($code)) {
    if (!function_exists('hz_service_label')) {
        require_once __DIR__ . '/../api/hz_clinical.php';   // service 3 is shown as "Eye-care" (hz_service_label)
    }
    $hz_tb_db = new Database();
    $hz_tb_pdo = $hz_tb_db->connect();
    if ($hz_tb_pdo) {
        $hz_tb_date = (isset($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) ? (string) $date : date('Y-m-d');
        $hz_tb_svc = (isset($service) && ctype_digit((string) $service)) ? (int) $service : 0;
        try {
            $hz_tb_stmt = $hz_tb_pdo->prepare("SELECT it.transfer_reason, it.from_service_id, it.to_service_id, s.service AS from_service_name, t.service AS to_service_name
                FROM internal_transfers it
                LEFT JOIN services s ON it.from_service_id = s.id
                LEFT JOIN services t ON it.to_service_id = t.id
                WHERE it.client_id = ? AND it.transfer_date = ? AND (? = 0 OR it.to_service_id = ? OR it.from_service_id = ?)
                ORDER BY it.created_at DESC, it.id DESC LIMIT 1");
            $hz_tb_stmt->execute([$code, $hz_tb_date, $hz_tb_svc, $hz_tb_svc, $hz_tb_svc]);
            $hz_tb_row = $hz_tb_stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) { $hz_tb_row = false; }   // no internal_transfers table yet: no banner, no error on the page
        if ($hz_tb_row) {
            echo '<div class="hz-patient-alert">';
            echo '<strong>Transfer information:</strong> ';
            echo 'From: ' . htmlspecialchars(hz_service_label($hz_tb_row['from_service_id'], $hz_tb_row['from_service_name'] ?? 'Unknown'));
            echo ' &rarr; To: ' . htmlspecialchars(hz_service_label($hz_tb_row['to_service_id'], $hz_tb_row['to_service_name'] ?? 'Unknown'));
            echo ' &middot; Reason: ' . htmlspecialchars($hz_tb_row['transfer_reason']);
            echo '</div>';
        }
    }
}
