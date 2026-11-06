<?php
/**
 * APIs/opd/internal_transfer_lib.php - the one routine behind "Internal Orientation" (moving a patient from one
 * service to another inside the facility). Used by APIs/opd/internal_transfer.php (every consultation page) and by
 * hearts360/api/save-internal-transfer.php (NCD), so both do exactly the same thing (2 Nov 2026).
 *
 *   hz_xfer_run($pdo, $clientId, $fromServiceId|null, $toServiceId, $date 'Y-m-d', $reason, $userId|null)
 *     => ['ok' => bool, 'message' => string, 'duplicate' => bool, 'from' => name, 'to' => name]
 *
 * In ONE transaction it:
 *   1. checks the input (patient exists, both services exist, destination is allowed, from <> to, valid date, reason),
 *   2. does nothing (ok + duplicate) when the same transfer was already made and the patient is still waiting there,
 *   3. puts the patient in the destination's queue for that date: a new clientts row (same visit code as the
 *      patient's other rows that day), or re-opens an existing row that was closed or deleted,
 *   4. closes the sender's own queue row for that date (token_end) so the patient is not left "waiting" in two places,
 *   5. writes the row in internal_transfers (the reason and who did it).
 * Orders are not copied or moved: they stay on the patient + date, as before.
 * If internal_transfers does not exist yet (database installed before db/migrations/2026_11_02_internal_transfers.sql
 * ran) it is created and the work is retried once.
 */
if (!defined('HZ_XFER_EXCLUDED_SERVICES')) {
    define('HZ_XFER_EXCLUDED_SERVICES', [12, 16, 17]);   // same list as the dialog's dropdown
    /* roles that are never clinical: they may not move a patient (every other role that can open a consultation page may) */
    define('HZ_XFER_BLOCKED_ROLES', ['reception', 'caissiere', 'accountant', 'pharmacist', 'laboratin', 'Verification']);
}

function hz_xfer_role_allowed($role): bool
{
    return !in_array(trim((string) $role), HZ_XFER_BLOCKED_ROLES, true);
}

function hz_xfer_ensure_table(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS `internal_transfers` (
        `id` int NOT NULL AUTO_INCREMENT, `client_id` varchar(50) NOT NULL, `from_service_id` int DEFAULT NULL, `to_service_id` int NOT NULL,
        `transfer_date` date NOT NULL, `transfer_reason` text NOT NULL, `transferred_by` int DEFAULT NULL, `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`), KEY `idx_client_date` (`client_id`,`transfer_date`), KEY `idx_service` (`to_service_id`), KEY `from_service_id` (`from_service_id`), KEY `transferred_by` (`transferred_by`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function hz_xfer_fail(string $m): array { return ['ok' => false, 'message' => $m, 'duplicate' => false]; }

function hz_xfer_run(PDO $pdo, $clientId, $fromServiceId, $toServiceId, $date, $reason, $userId): array
{
    $clientId = trim((string) $clientId);
    $date     = trim((string) $date);
    $reason   = trim((string) $reason);
    $from     = ($fromServiceId === null || trim((string) $fromServiceId) === '') ? null : trim((string) $fromServiceId);
    $to       = trim((string) $toServiceId);

    if ($clientId === '' || !ctype_digit($clientId) || (int) $clientId <= 0) return hz_xfer_fail('The patient is missing or not valid.');
    if ($to === '' || !ctype_digit($to) || (int) $to <= 0) return hz_xfer_fail('Choose the service to send this patient to.');
    if ($from !== null && (!ctype_digit($from) || (int) $from <= 0)) return hz_xfer_fail('The sending service is not valid.');
    $m = [];
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) return hz_xfer_fail('The visit date is not valid.');
    if ($reason === '') return hz_xfer_fail('A reason is required for every transfer.');
    if (mb_strlen($reason) < 3) return hz_xfer_fail('The reason is too short.');
    if (mb_strlen($reason) > 1000) return hz_xfer_fail('The reason is too long (1000 characters at most).');
    $clientId = (string) (int) $clientId; $to = (int) $to; $from = $from === null ? null : (int) $from;
    if ($from !== null && $from === $to) return hz_xfer_fail('The patient is already in that service.');
    if (in_array($to, HZ_XFER_EXCLUDED_SERVICES, true)) return hz_xfer_fail('Patients cannot be sent to that service.');

    for ($attempt = 0; $attempt < 2; $attempt++) {
        try {
            $st = $pdo->prepare('SELECT 1 FROM patients WHERE patient_id = ? LIMIT 1');
            $st->execute([$clientId]);
            if (!$st->fetchColumn()) return hz_xfer_fail('This patient was not found.');

            $names = [];
            $st = $pdo->prepare('SELECT id, service FROM services WHERE id IN (?, ?)');
            $st->execute([$to, $from === null ? 0 : $from]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $names[(int) $r['id']] = (string) $r['service'];
            if (!isset($names[$to])) return hz_xfer_fail('The destination service does not exist.');
            if ($from !== null && !isset($names[$from])) return hz_xfer_fail('The sending service does not exist.');
            $out = ['ok' => true, 'duplicate' => false, 'from' => $from === null ? '' : $names[$from], 'to' => $names[$to], 'message' => 'Patient transferred successfully'];

            /* who did it: only a real user id (the column is a foreign key in older databases) */
            $by = null;
            if ($userId !== null && ctype_digit((string) $userId) && (int) $userId > 0) {
                try { $u = $pdo->prepare('SELECT 1 FROM users WHERE id = ? LIMIT 1'); $u->execute([(int) $userId]); if ($u->fetchColumn()) $by = (int) $userId; } catch (Throwable $e) { $by = (int) $userId; }
            }

            $pdo->beginTransaction();

            /* destination queue row for that date (any state), locked */
            $st = $pdo->prepare('SELECT mouvement_id, deleted, token_end FROM clientts WHERE client_id = ? AND service_id = ? AND `date` = ? ORDER BY mouvement_id DESC LIMIT 1 FOR UPDATE');
            $st->execute([$clientId, $to, $date]);
            $dest = $st->fetch(PDO::FETCH_ASSOC);
            $destOpen = $dest && (int) $dest['deleted'] === 0 && $dest['token_end'] === null;

            /* the same transfer again (double click, page refresh): nothing more to do */
            $st = $pdo->prepare('SELECT from_service_id, to_service_id FROM internal_transfers WHERE client_id = ? AND transfer_date = ? ORDER BY id DESC LIMIT 1');
            $st->execute([$clientId, $date]);
            $last = $st->fetch(PDO::FETCH_ASSOC);
            if ($last && $destOpen && (int) $last['to_service_id'] === $to && ($last['from_service_id'] === null ? null : (int) $last['from_service_id']) === $from) {
                $pdo->commit();
                $out['duplicate'] = true; $out['message'] = 'This patient was already sent to ' . $names[$to] . '.';
                return $out;
            }

            if (!$dest) {
                $st = $pdo->prepare('SELECT COALESCE(MAX(token), 0) + 1 FROM clientts WHERE client_id = ? AND `date` = ?');
                $st->execute([$clientId, $date]);
                $token = (int) $st->fetchColumn();
                /* same visit code as the patient's other rows that day; built from the facility code only when there is none */
                $st = $pdo->prepare("SELECT visits FROM clientts WHERE client_id = ? AND `date` = ? AND visits IS NOT NULL AND visits <> '' ORDER BY mouvement_id ASC LIMIT 1");
                $st->execute([$clientId, $date]);
                $visit = (string) $st->fetchColumn();
                if ($visit === '') {
                    $fosa = str_pad((string) (int) $pdo->query('SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1')->fetchColumn(), 4, '0', STR_PAD_LEFT);
                    $visit = 'v-' . date('ymd', strtotime($date)) . '-' . $fosa . '-' . str_pad($clientId, 6, '0', STR_PAD_LEFT);
                }
                $pdo->prepare('INSERT INTO clientts (client_id, service_id, `date`, token, visits, `time`, user_id) VALUES (?, ?, ?, ?, ?, NOW(), ?)')
                    ->execute([$clientId, $to, $date, $token, $visit, $by ?? 0]);
            } elseif (!$destOpen) {
                /* it was closed (Complete) or removed from the queue: the patient is coming back to it */
                $pdo->prepare('UPDATE clientts SET deleted = 0, token_end = NULL WHERE mouvement_id = ?')->execute([(int) $dest['mouvement_id']]);
            }

            /* the sender is finished with the patient for this visit */
            if ($from !== null) {
                $pdo->prepare('UPDATE clientts SET token_end = NOW() WHERE client_id = ? AND service_id = ? AND `date` = ? AND token_end IS NULL AND (deleted IS NULL OR deleted = 0)')
                    ->execute([$clientId, $from, $date]);
            }

            $pdo->prepare('INSERT INTO internal_transfers (client_id, from_service_id, to_service_id, transfer_date, transfer_reason, transferred_by) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$clientId, $from, $to, $date, $reason, $by]);
            $pdo->commit();
            return $out;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $missingTable = isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1146 && stripos($e->getMessage(), 'internal_transfers') !== false;
            if ($missingTable && $attempt === 0) { try { hz_xfer_ensure_table($pdo); } catch (Throwable $e2) { error_log('[internal transfer] ' . $e2->getMessage()); return hz_xfer_fail('The transfer log table could not be created.'); } continue; }
            error_log('[internal transfer] ' . $e->getMessage());
            return hz_xfer_fail('The transfer could not be saved. Nothing was changed.');
        }
    }
    return hz_xfer_fail('The transfer could not be saved. Nothing was changed.');
}
