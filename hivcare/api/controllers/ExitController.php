<?php
class ExitController
{
    /**
     * HIV+ Client Movement report.
     *
     * Returns both directions:
     *   - exits ("OUT" tab): Transfer out, Lost to follow-up, Died, Refused -
     *     sourced from hiv_patients.exit_date/exit_reason plus the matching
     *     'exit' event for facility/notes.
     *   - ins ("IN" tab): New enrolled, Transfer in, Back in care / retraced /
     *     restart - sourced from hiv_patients.enrollment_date (+entry_point)
     *     and return-type hiv_events.
     *
     * Everything is queried straight from SQL - HivDatabase::read() loads the
     * whole store and dies on large installs.
     */
    public function index()
    {
        require_once __DIR__ . '/../common.php';
        $pdo = hiv_pdo();
        $fromDate = trim((string) ($_GET['fromDate'] ?? ''));
        $toDate = trim((string) ($_GET['toDate'] ?? ''));

        HivDatabase::json([
            'exits' => $this->outMovements($pdo, $fromDate, $toDate),
            'ins' => $this->inMovements($pdo, $fromDate, $toDate),
            'generatedAt' => date('d-M-Y H:i')
        ]);
    }

    private function outMovements(PDO $pdo, string $fromDate, string $toDate): array
    {
        /* Exited rows carry hiv_patients.exit_date/exit_reason. Rows whose
           status already says exited/dead/lost but never got a date are still
           listed (same behaviour the store-based version had). */
        $where = "p.is_active = 1 AND (
            (p.exit_date IS NOT NULL"
                . ($fromDate !== '' ? " AND p.exit_date >= " . $pdo->quote($fromDate) : '')
                . ($toDate !== '' ? " AND p.exit_date <= " . $pdo->quote($toDate) : '') . ")
            OR (LOWER(p.status) IN ('exited','dead','lost','ltfu','died')
                AND p.exit_date IS NULL)
        )";

        $sql = "SELECT p.id, p.patient_code, p.full_name, p.sex, p.date_of_birth,
                       p.national_id, p.phone, p.district,
                       p.enrollment_date, p.art_start_date, p.regimen, p.dsdm_group,
                       p.status, p.exit_date, p.exit_reason, p.notes,
                       (SELECT e.details FROM hiv_events e
                         WHERE e.patient_id = p.id AND e.type = 'exit'
                         ORDER BY e.event_date DESC LIMIT 1) AS exit_details,
                       (SELECT e.event_date FROM hiv_events e
                         WHERE e.patient_id = p.id AND e.type = 'exit'
                         ORDER BY e.event_date DESC LIMIT 1) AS exit_event_date
                FROM hiv_patients p
                WHERE $where
                ORDER BY COALESCE(p.exit_date, p.enrollment_date) DESC
                LIMIT 5000";
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $row) {
            $details = json_decode((string) ($row['exit_details'] ?? ''), true);
            if (!is_array($details)) $details = [];

            $reason = trim((string) ((string) ($row['exit_reason'] ?? '') !== '' ? $row['exit_reason'] : ($details['reason'] ?? $row['status'])));
            $exitDate = $row['exit_date'] ?: ($row['exit_event_date'] ?? ($details['exitDate'] ?? ''));
            if ($fromDate !== '' && $exitDate !== '' && $exitDate < $fromDate) continue;
            if ($toDate !== '' && $exitDate !== '' && $exitDate > $toDate) continue;

            $result[] = [
                'clientId' => $row['patient_code'],
                'clientName' => $row['full_name'],
                'clientNationalId' => $row['national_id'] ?? '',
                'clientPhone' => $row['phone'] ?? '',
                'clientDistrict' => $row['district'] ?? '',
                'clientDob' => $row['date_of_birth'] ?? '',
                'clientAge' => $this->age($row['date_of_birth'] ?? ''),
                'clientSex' => $row['sex'] ?? '',
                'enrollmentDate' => $row['enrollment_date'] ?? '',
                'artStartDate' => $row['art_start_date'] ?? '',
                'artRegimen' => $row['regimen'] ?? '',
                'dsdmGroup' => $row['dsdm_group'] ?? '',
                'exitDate' => $exitDate,
                'reason' => $reason !== '' ? $reason : 'Exited',
                'movementType' => $this->classifyOut($reason),
                'receivingFacility' => (string) ($details['receivingFacility'] ?? $details['transferFacility'] ?? ''),
                'notes' => (string) (($details['notes'] ?? '') !== '' ? $details['notes'] : ($row['notes'] ?? ''))
            ];
        }
        return $result;
    }

    private function inMovements(PDO $pdo, string $fromDate, string $toDate): array
    {
        $seen = [];

        /* Source 1: clients whose enrollment falls inside the period. Entry
           point decides whether it is a brand-new enrolment or a transfer in. */
        $where = "p.is_active = 1 AND p.enrollment_date IS NOT NULL"
            . ($fromDate !== '' ? " AND p.enrollment_date >= " . $pdo->quote($fromDate) : '')
            . ($toDate !== '' ? " AND p.enrollment_date <= " . $pdo->quote($toDate) : '');
        $rows = $pdo->query("SELECT p.id, p.patient_code, p.full_name, p.sex, p.date_of_birth,
                                    p.national_id, p.phone, p.district, p.entry_point,
                                    p.enrollment_date, p.art_start_date, p.regimen, p.dsdm_group
                             FROM hiv_patients p WHERE $where
                             ORDER BY p.enrollment_date DESC LIMIT 5000")
            ->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $isTransfer = stripos((string) $row['entry_point'], 'transfer') !== false
                || stripos((string) $row['entry_point'], 'transfert') !== false;
            $seen[$row['id'] . '|' . ($row['enrollment_date'] ?? '')] = true;
            $result[] = $this->movementRow($row, $isTransfer ? 'Transfer in' : 'New enrolled',
                $row['enrollment_date'], '', '');
        }

        /* Source 2: return-type events (retraced / back in care / restart /
           transfer-in recorded as an event rather than as the entry point). */
        $returnTypes = "'restart','restart_art','retraced','back_in_care','back-in-care',
                        'return_to_care','return-to-care','return to care','reengagement',
                        're-engagement','iit_return','transfer_in','transfer-in','transfer in'";
        $where = "e.type IN ($returnTypes)"
            . ($fromDate !== '' ? " AND e.event_date >= " . $pdo->quote($fromDate) : '')
            . ($toDate !== '' ? " AND e.event_date <= " . $pdo->quote($toDate) : '');
        $rows = $pdo->query("SELECT p.id, p.patient_code, p.full_name, p.sex, p.date_of_birth,
                                    p.national_id, p.phone, p.district, p.entry_point,
                                    p.enrollment_date, p.art_start_date, p.regimen, p.dsdm_group,
                                    e.type AS event_type, e.event_date, e.details
                             FROM hiv_events e JOIN hiv_patients p ON p.id = e.patient_id
                             WHERE p.is_active = 1 AND $where
                             ORDER BY e.event_date DESC LIMIT 5000")
            ->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            /* Same patient already counted for the same movement date - skip dup. */
            $key = $row['id'] . '|' . ($row['event_date'] ?? '');
            if (isset($seen[$key])) continue;
            $seen[$key] = true;

            $t = strtolower((string) $row['event_type']);
            $type = strpos($t, 'transfer') !== false ? 'Transfer in' : 'Back in care / Restart';
            $details = json_decode((string) ($row['details'] ?? ''), true);
            if (!is_array($details)) $details = [];
            $result[] = $this->movementRow($row, $type, $row['event_date'] ?? '',
                (string) ($details['fromFacility'] ?? $details['previousFacility'] ?? $details['facility'] ?? ''),
                (string) ($details['notes'] ?? $details['summary'] ?? ''));
        }

        usort($result, fn($a, $b) => strcmp((string) $b['movementDate'], (string) $a['movementDate']));
        return $result;
    }

    private function movementRow(array $row, string $type, string $date, string $fromFacility, string $notes): array
    {
        return [
            'clientId' => $row['patient_code'],
            'clientName' => $row['full_name'],
            'clientNationalId' => $row['national_id'] ?? '',
            'clientPhone' => $row['phone'] ?? '',
            'clientDistrict' => $row['district'] ?? '',
            'clientDob' => $row['date_of_birth'] ?? '',
            'clientAge' => $this->age($row['date_of_birth'] ?? ''),
            'clientSex' => $row['sex'] ?? '',
            'enrollmentDate' => $row['enrollment_date'] ?? '',
            'artStartDate' => $row['art_start_date'] ?? '',
            'artRegimen' => $row['regimen'] ?? '',
            'dsdmGroup' => $row['dsdm_group'] ?? '',
            'movementType' => $type,
            'movementDate' => $date,
            'fromFacility' => $fromFacility !== '' ? $fromFacility : ($row['entry_point'] ?? ''),
            'notes' => $notes
        ];
    }

    private function classifyOut(string $reason): string
    {
        $r = strtolower($reason);
        if (strpos($r, 'transf') !== false) return 'Transfer out';
        if (strpos($r, 'lost') !== false || strpos($r, 'ltfu') !== false) return 'Lost to follow up';
        if (strpos($r, 'died') !== false || strpos($r, 'dead') !== false || strpos($r, 'death') !== false) return 'Died';
        if (strpos($r, 'refus') !== false) return 'Refused';
        return 'Other';
    }

    private function age(?string $dob): string
    {
        $dob = trim((string) $dob);
        if ($dob === '' || !preg_match('/^\d{4}-\d{2}-\d{2}/', $dob)) return '';
        try {
            return (string) (new DateTime(substr($dob, 0, 10)))->diff(new DateTime())->y;
        } catch (Throwable $e) {
            return '';
        }
    }

    public function store()
    {
        $data = HivDatabase::input();
        require_once __DIR__ . '/../common.php';
        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');

        /* Load just this client - the old code read+rewrote the whole store. */
        $client = hiv_load_client_record($clientId);
        if (!$client) HivDatabase::fail('Client was not found.', 404);

        $exitDate = hiv_date($data['date'] ?? $data['exitDate'] ?? null);
        $reason = hiv_text($data, 'exitReason', 'Transfer out');

        $client['status'] = 'exited';
        $client['exitDate'] = $exitDate;
        $client['exitReason'] = $reason;
        try {
            hiv_save_client($client);
        } catch (Throwable $e) {
            HivDatabase::fail('Failed to save the exit: ' . $e->getMessage(), 500);
        }

        $exit = [
            'clientId' => $client['patientId'] ?: $client['code'],
            'exitDate' => $exitDate,
            'reason' => $reason,
            'receivingFacility' => hiv_text($data, 'transferFacility'),
            'notes' => hiv_text($data, 'notes')
        ];
        hiv_save_event([
            'clientId' => $client['patientId'] ?: $client['code'],
            'type' => 'exit',
            'date' => $exitDate,
            'summary' => 'Exit from care: ' . $reason,
            'details' => $exit
        ]);

        /* Close any open ART programme enrolment so registers stop listing the
           client as active. */
        try {
            $pdo = hiv_pdo();
            $pdo->prepare("UPDATE hiv_program_enrollments SET care_status = 'exited', is_active = 0, updated_at = NOW()
                            WHERE patient_id = ? AND is_active = 1")
                ->execute([(int) ($client['_rowId'] ?? 0)]);
        } catch (Throwable $e) {
            error_log('ExitController enrollment close failed: ' . $e->getMessage());
        }

        HivDatabase::json(['ok' => true, 'message' => 'Exit from care saved.', 'exit' => $exit, 'client' => hiv_enrich_client($client)]);
    }
}
