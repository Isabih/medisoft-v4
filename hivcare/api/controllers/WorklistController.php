<?php

require_once __DIR__ . '/../config/database.php';

/**
 * WorklistController — the HIV Care intake queue.
 * Lists clients queued to HIV services in the Medisoft `clientts` table
 * (ARV / HIV related services) so a nurse can orient each client to the
 * right HIV Care module (testing, enrollment, follow-up...).
 */
class WorklistController
{
    private const HIV_SERVICE_PATTERN = '%ARV%|%HIV%|%PEP%|%PMTCT%|%TB%';

    public function index(): void
    {
        $pdo = HivDatabase::pdo();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['date'] ?? '')) ? $_GET['date'] : date('Y-m-d');
        $rows = [];
        try {
            $sql = "SELECT c.mouvement_id, c.client_id, c.token, c.service_id, s.service,
                           c.discharge, c.token_start, c.time,
                           COALESCE(hp.full_name, p.beneficiary, cl.beneficiary) AS clientName,
                           COALESCE(hp.sex, p.sex, cl.sex) AS sex,
                           COALESCE(hp.date_of_birth, cl.age, p.age) AS dob,
                           COALESCE(hp.phone, p.tel, cl.tel) AS phone,
                           COALESCE(hp.national_id, p.nida, cl.nida) AS nationalId,
                           hp.patient_code AS hivPatientCode, hp.id AS hivRowId
                      FROM clientts c
                      JOIN services s ON s.id = c.service_id
                      LEFT JOIN clients cl ON cl.client_id = c.client_id
                      LEFT JOIN patients p ON p.patient_id = c.client_id
                      LEFT JOIN hiv_patients hp ON hp.medisoft_patient_id = c.client_id AND hp.is_active = 1
                     WHERE c.date = :d AND (c.deleted = 0 OR c.deleted IS NULL)
                       AND (s.service LIKE '%ARV%' OR s.service LIKE '%HIV%'
                            OR s.service LIKE '%PEP%' OR s.service LIKE '%PMTCT%' OR s.service LIKE '%TB%')
                     ORDER BY c.token_start ASC, c.mouvement_id ASC LIMIT 500";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['d' => $date]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $mid = (int) $r['client_id'];
                $code = $r['hivPatientCode'] ?: ('HIV-' . str_pad((string) $mid, 4, '0', STR_PAD_LEFT));
                $rows[] = [
                    'ticket_id' => (int) $r['mouvement_id'],
                    'medisoft_id' => $mid,
                    'clientId' => $code,
                    'hivRowId' => $r['hivRowId'] !== null ? (int) $r['hivRowId'] : null,
                    'clientName' => $r['clientName'] ?? '',
                    'sex' => $r['sex'] ?? '',
                    'dob' => $r['dob'] ?? '',
                    'phone' => $r['phone'] ?? '',
                    'nida' => $r['nationalId'] ?? '',
                    'service' => $r['service'] ?? '',
                    'service_id' => (int) $r['service_id'],
                    'token' => $r['token'] ?? '',
                    'time' => $r['token_start'] ?: $r['time'],
                    'status' => ((int) $r['discharge'] === 1) ? 'Served' : 'Waiting',
                ];
            }
        } catch (Throwable $e) {
            error_log('[hivcare worklist] ' . $e->getMessage());
        }
        HivDatabase::json(['ok' => true, 'date' => $date, 'worklist' => $rows, 'stats' => [
            'total' => count($rows),
            'waiting' => count(array_filter($rows, fn($x) => $x['status'] === 'Waiting')),
            'served' => count(array_filter($rows, fn($x) => $x['status'] === 'Served')),
        ]]);
    }

    /** POST — orient a client: mark the clientts ticket served. */
    public function serve(): void
    {
        $pdo = HivDatabase::pdo();
        $body = json_decode(file_get_contents('php://input'), true) ?: [];
        $ticket = (int) ($body['ticketId'] ?? 0);
        $clientId = (int) ($body['clientId'] ?? 0);
        try {
            if ($ticket > 0) {
                $pdo->prepare('UPDATE clientts SET discharge = 1, token_end = NOW() WHERE mouvement_id = ?')->execute([$ticket]);
            } elseif ($clientId > 0) {
                $pdo->prepare('UPDATE clientts SET discharge = 1, token_end = NOW() WHERE client_id = ? AND discharge = 0 AND date = CURDATE()')->execute([$clientId]);
            }
            HivDatabase::json(['ok' => true]);
        } catch (Throwable $e) {
            HivDatabase::json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /** GET — Medisoft services a client can be oriented to (same list as OPD). */
    public function services(): void
    {
        $pdo = HivDatabase::pdo();
        try {
            $rows = $pdo->query('SELECT id, service FROM services WHERE id NOT IN (12,16,17) ORDER BY service ASC')->fetchAll(PDO::FETCH_ASSOC);
            HivDatabase::json(['ok' => true, 'services' => array_map(static fn ($r) => ['id' => (int) $r['id'], 'name' => (string) $r['service']], $rows)]);
        } catch (Throwable $e) {
            HivDatabase::json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * POST — internal orientation (same write path as OPD service 1,
     * APIs/opd/internal_transfer.php): puts the client on the chosen service's
     * worklist via a clientts ticket and logs internal_transfers - the client
     * stays in HIV Care too; the destination service is not opened.
     */
    public function orient(): void
    {
        $pdo = HivDatabase::pdo();
        $body = json_decode(file_get_contents('php://input'), true) ?: [];
        $mpid   = (int) ($body['clientId'] ?? $body['medisoftPatientId'] ?? 0);
        $uic    = trim((string) ($body['uic'] ?? $body['nida'] ?? ''));
        $name   = trim((string) ($body['name'] ?? ''));
        $toSvc  = (int) ($body['toServiceId'] ?? 0);
        $reason = trim((string) ($body['reason'] ?? 'Oriented from HIV Care'));
        try {
            if ($mpid <= 0 && $uic !== '') {
                $mpid = (int) $pdo->query('SELECT patient_id FROM patients WHERE nida = ' . $pdo->quote($uic) . ' LIMIT 1')->fetchColumn();
                if ($mpid <= 0) { try { $mpid = (int) $pdo->query('SELECT patient_id FROM upid_patients WHERE upid = ' . $pdo->quote($uic) . ' LIMIT 1')->fetchColumn(); } catch (Throwable $e) {} }
            }
            if ($mpid <= 0 && $name !== '') {
                $mpid = (int) $pdo->query('SELECT patient_id FROM patients WHERE beneficiary = ' . $pdo->quote($name) . ' OR CONCAT_WS(" ", family_name, given_name) = ' . $pdo->quote($name) . ' LIMIT 1')->fetchColumn();
            }
            if ($mpid <= 0 || $toSvc <= 0) { HivDatabase::json(['ok' => false, 'error' => 'A valid client and a destination service are required'], 422); return; }
            /* FK-safe validation first: clientts.client_id -> patients.patient_id and
               service_id -> services.id. A raw FK error would surface as an opaque 500. */
            if ((int) $pdo->query('SELECT COUNT(*) FROM patients WHERE patient_id = ' . $mpid)->fetchColumn() === 0) {
                HivDatabase::json(['ok' => false, 'error' => 'Client not found in the Medisoft patient register'], 422); return;
            }
            $svcRow = $pdo->query('SELECT id, service FROM services WHERE id = ' . $toSvc . ' LIMIT 1')->fetch(PDO::FETCH_ASSOC);
            if (!$svcRow) { HivDatabase::json(['ok' => false, 'error' => 'Destination service not found'], 422); return; }

            $date = date('Y-m-d');
            /* transferred_by -> users.id: the session user may not exist in the Medisoft
               users table (module accounts); NULL is allowed there, a bad id is not. */
            $uid = (int) ($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
            if ($uid <= 0 || (int) $pdo->query('SELECT COUNT(*) FROM users WHERE id = ' . $uid)->fetchColumn() === 0) {
                $uid = (int) $pdo->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
            }

            /* Active destination ticket = not served AND not deleted. A soft-deleted
               row must not count as "already queued" or the client is never queued. */
            $dup = $pdo->prepare('SELECT mouvement_id, token FROM clientts WHERE client_id = ? AND date = ? AND service_id = ? AND discharge = 0 AND token_end IS NULL AND (deleted IS NULL OR deleted = 0) LIMIT 1');
            $dup->execute([$mpid, $date, $toSvc]);
            $have = $dup->fetch(PDO::FETCH_ASSOC);
            $tok = null; $visit = null; $already = (bool) $have;
            if ($have) { $tok = (int) $have['token']; }
            else {
                $tok = (int) $pdo->query('SELECT COALESCE(MAX(token),0)+1 FROM clientts WHERE date = ' . $pdo->quote($date) . ' AND service_id = ' . $toSvc)->fetchColumn();
                $fosaid = str_pad((string) (int) ($pdo->query('SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1')->fetchColumn() ?: 0), 4, '0', STR_PAD_LEFT);
                $visit = 'v-' . date('ymd', strtotime($date)) . '-' . $fosaid . '-' . str_pad((string) $mpid, 6, '0', STR_PAD_LEFT);
                $pdo->prepare("INSERT INTO clientts (client_id, service_id, token, visits, date, token_start, time, user_id, discharge, rhie_status, deleted, deleted_at)
                    VALUES (?,?,?,?,?, NOW(), NOW(), ?, 0, 0, 0, NOW())")->execute([$mpid, $toSvc, $tok, $visit, $date, ($uid ?: 0)]);
            }
            /* Source service: prefer the posted ticket's real service_id over the
               ARV guess so internal_transfers records where the client came from. */
            $fromSvc = (int) ($body['fromServiceId'] ?? 0);
            $srcTicket = (int) ($body['ticketId'] ?? 0);
            if ($fromSvc <= 0 && $srcTicket > 0) {
                $fromSvc = (int) $pdo->query('SELECT service_id FROM clientts WHERE mouvement_id = ' . $srcTicket . ' LIMIT 1')->fetchColumn();
            }
            if ($fromSvc <= 0) { $fromSvc = (int) ($pdo->query("SELECT id FROM services WHERE service LIKE '%ARV%' LIMIT 1")->fetchColumn() ?: 0); }
            $pdo->prepare('INSERT INTO internal_transfers (client_id, from_service_id, to_service_id, transfer_date, transfer_reason, transferred_by) VALUES (?,?,?,?,?,?)')
                ->execute([(string) $mpid, ($fromSvc ?: null), $toSvc, $date, $reason, ($uid ?: null)]);
            $svcName = (string) $svcRow['service'];
            HivDatabase::json(['ok' => true, 'alreadyQueued' => $already, 'ticket' => $tok, 'service' => $svcName, 'visitCode' => $visit]);
        } catch (Throwable $e) {
            HivDatabase::json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }
}
