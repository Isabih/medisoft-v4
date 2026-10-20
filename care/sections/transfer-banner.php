<?php
/**
 * care/sections/transfer-banner.php — the read-only "Transfer information" banner shown in the patient
 * header of a consultation page when the patient was moved here by an internal orientation (7 Oct 2026,
 * code quality pass phase 5; this exact block was copied in cpn/cpn.php, opd/opd-adult.php and maternity/maternity.php).
 *
 * Shows the most recent internal_transfers row for $code (from-service → to-service · reason). Read only;
 * nothing writes. Needs $code (patient id) in scope; opens its own PDO through link2.php's Database, as the
 * three inline copies did, so it does not depend on the page's $pdo/$dbh.
 */
if (!empty($code)) {
    if (!function_exists('hz_service_label')) {
        require_once __DIR__ . '/../api/hz_clinical.php';   // service 3 is shown as "Eye-care" (hz_service_label)
    }
    $hz_tb_db = new Database();
    $hz_tb_pdo = $hz_tb_db->connect();
    if ($hz_tb_pdo) {
        $hz_tb_stmt = $hz_tb_pdo->prepare("SELECT it.transfer_reason, it.from_service_id, it.to_service_id, s.service AS from_service_name, t.service AS to_service_name
            FROM internal_transfers it
            LEFT JOIN services s ON it.from_service_id = s.id
            LEFT JOIN services t ON it.to_service_id = t.id
            WHERE it.client_id = ?
            ORDER BY it.created_at DESC LIMIT 1");
        $hz_tb_stmt->execute([$code]);
        $hz_tb_row = $hz_tb_stmt->fetch(PDO::FETCH_ASSOC);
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
