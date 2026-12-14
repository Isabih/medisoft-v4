<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/anc_vaccination_schema.php';

try {
    anc_vaccination_ensure_schema($dbh);
    $action = $_GET['action'] ?? 'list';
    if ($action === 'reschedule' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = hz_body();
        $id = (int) ($body['id'] ?? 0);
        $date = trim((string) ($body['date'] ?? ''));
        if ($id < 1 || ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date))) hz_fail('Enter a valid appointment date.');
        $q = $dbh->prepare('UPDATE anc_vaccinations SET next_appointment = :date WHERE anc_vaccination_id = :id');
        $q->execute([':date' => $date !== '' ? $date : null, ':id' => $id]);
        hz_ok(['updated' => $q->rowCount() > 0]);
    }
    if ($action !== 'list') hz_fail('Unknown vaccination action.');
    $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? '')) ? $_GET['from'] : '';
    $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')) ? $_GET['to'] : '';
    $where = [];
    $params = [];
    if ($from !== '') { $where[] = 'COALESCE(v.next_appointment, v.taken_on) >= :from'; $params[':from'] = $from; }
    if ($to !== '') { $where[] = 'COALESCE(v.next_appointment, v.taken_on) <= :to'; $params[':to'] = $to; }
    $sql = "SELECT v.anc_vaccination_id, v.patient_id, v.taken_on, v.vaccine, v.dosage, v.next_appointment,
                   v.practitioner_name, v.company, p.beneficiary, p.given_name, p.family_name, p.tel, p.age
            FROM anc_vaccinations v LEFT JOIN patients p ON p.patient_id = v.patient_id";
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY COALESCE(v.next_appointment, v.taken_on) ASC, v.anc_vaccination_id DESC';
    hz_ok(['rows' => $dbh->query($sql)->fetchAll(PDO::FETCH_ASSOC), 'today' => date('Y-m-d')]);
} catch (Throwable $e) {
    error_log('ANC vaccination endpoint failed: ' . $e->getMessage());
    hz_fail('Vaccination records could not be loaded. Check the database migration and patient table.', 500);
}
