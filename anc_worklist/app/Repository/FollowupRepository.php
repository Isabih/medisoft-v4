<?php

declare(strict_types=1);

namespace ANC\Repository;

use ANC\Database;
use ANC\Http\ApiException;

/**
 * Follow-up work: the action log, CHW assignments and the SMS outbox.
 *
 * These were in-memory Maps in the prototype and are now real tables. The
 * shapes returned here match what the patient modal renders, so the browser
 * can prepend a saved action without refetching the register.
 *
 * Timestamps are emitted as local wall-clock ISO strings without a zone
 * ("2026-08-13T14:20:05") because a health centre reads them as its own time.
 */
final class FollowupRepository
{
    private const TYPES = ['call', 'chw', 'sms', 'home', 'ref'];

    // -----------------------------------------------------------------------
    //  Reads
    // -----------------------------------------------------------------------

    /**
     * Whole action log, newest first, grouped by patient.
     *
     * @return array<string,array<int,array<string,mixed>>>
     */
    public static function logByPatient(): array
    {
        $rows = Database::all(
            "SELECT a.patient_id,
                    DATE_FORMAT(a.performed_at, '%Y-%m-%dT%H:%i:%s') AS ts,
                    a.action_type, a.outcome, a.note,
                    COALESCE(u.full_name, 'System') AS by_name
               FROM anc_followup_actions a
          LEFT JOIN anc_users u ON u.id = a.performed_by_user_id
           ORDER BY a.performed_at DESC, a.id DESC"
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['patient_id']][] = self::shapeAction($row);
        }

        return $out;
    }

    /**
     * Open CHW assignments, one per patient (the most recent open one).
     *
     * @return array<string,array<string,mixed>>
     */
    public static function openAssignments(): array
    {
        $rows = Database::all(
            "SELECT patient_id, chw_name, note,
                    DATE_FORMAT(assigned_at, '%Y-%m-%dT%H:%i:%s') AS ts
               FROM anc_chw_assignments
              WHERE closed_at IS NULL
           ORDER BY assigned_at ASC, id ASC"
        );

        $out = [];
        foreach ($rows as $row) {
            // Later rows overwrite earlier ones, leaving the newest open assignment.
            $out[(string) $row['patient_id']] = [
                'chw'  => (string) $row['chw_name'],
                'note' => (string) ($row['note'] ?? ''),
                'ts'   => (string) $row['ts'],
            ];
        }

        return $out;
    }

    // -----------------------------------------------------------------------
    //  Writes
    // -----------------------------------------------------------------------

    /**
     * Log one follow-up action.
     *
     * @return array<string,mixed> The stored action, in the shape the UI renders.
     */
    public static function addAction(string $patientId, string $type, string $outcome, string $note = ''): array
    {
        self::assertPatientExists($patientId);
        if (!in_array($type, self::TYPES, true)) {
            throw ApiException::badRequest('Unknown follow-up type "' . $type . '".');
        }

        $id = Database::insert(
            'INSERT INTO anc_followup_actions
                (patient_id, action_type, outcome, note, performed_by_user_id, performed_at)
             VALUES (:pid, :type, :outcome, :note, :uid, NOW())',
            [
                'pid'     => $patientId,
                'type'    => $type,
                'outcome' => $outcome,
                'note'    => $note === '' ? null : mb_substr($note, 0, 255),
                'uid'     => UserRepository::currentId(),
            ]
        );

        return self::findAction($id);
    }

    /**
     * Assign the woman to a CHW. Any open assignment is closed first so a
     * patient never has two live assignments.
     *
     * @return array{assignment:array<string,mixed>,action:array<string,mixed>}
     */
    public static function assignChw(string $patientId, string $chwName, string $note = ''): array
    {
        self::assertPatientExists($patientId);

        return Database::transaction(static function () use ($patientId, $chwName, $note): array {
            Database::run(
                'UPDATE anc_chw_assignments SET closed_at = NOW()
                  WHERE patient_id = :pid AND closed_at IS NULL',
                ['pid' => $patientId]
            );

            Database::insert(
                'INSERT INTO anc_chw_assignments (patient_id, chw_name, note, assigned_by_user_id, assigned_at)
                 VALUES (:pid, :chw, :note, :uid, NOW())',
                [
                    'pid'  => $patientId,
                    'chw'  => $chwName,
                    'note' => $note === '' ? null : mb_substr($note, 0, 255),
                    'uid'  => UserRepository::currentId(),
                ]
            );

            $action = self::addAction(
                $patientId,
                'chw',
                'Assigned to CHW',
                $chwName . ($note !== '' ? ' — ' . $note : '')
            );

            return [
                'assignment' => [
                    'chw'  => $chwName,
                    'note' => $note,
                    'ts'   => date('Y-m-d\TH:i:s'),
                ],
                'action' => $action,
            ];
        });
    }

    /**
     * Close the open CHW assignment.
     *
     * @return array<string,mixed> The logged "Assignment closed" action.
     */
    public static function closeChw(string $patientId): array
    {
        self::assertPatientExists($patientId);

        return Database::transaction(static function () use ($patientId): array {
            $open = Database::one(
                'SELECT chw_name FROM anc_chw_assignments
                  WHERE patient_id = :pid AND closed_at IS NULL
               ORDER BY assigned_at DESC, id DESC LIMIT 1',
                ['pid' => $patientId]
            );

            Database::run(
                'UPDATE anc_chw_assignments SET closed_at = NOW()
                  WHERE patient_id = :pid AND closed_at IS NULL',
                ['pid' => $patientId]
            );

            return self::addAction(
                $patientId,
                'chw',
                'Assignment closed',
                (string) ($open['chw_name'] ?? '')
            );
        });
    }

    /**
     * Put a message in the outbox and log it against the woman.
     *
     * @return array{smsId:int,action:array<string,mixed>}
     */
    public static function queueSms(string $patientId, string $recipientLabel, string $phone, string $body): array
    {
        self::assertPatientExists($patientId);
        if (trim($body) === '') {
            throw ApiException::badRequest('The message body is empty.');
        }

        return Database::transaction(static function () use ($patientId, $recipientLabel, $phone, $body): array {
            $smsId = Database::insert(
                'INSERT INTO anc_sms_messages
                    (patient_id, recipient_label, recipient_phone, body, status, queued_by_user_id, queued_at)
                 VALUES (:pid, :label, :phone, :body, \'queued\', :uid, NOW())',
                [
                    'pid'   => $patientId,
                    'label' => $recipientLabel,
                    'phone' => $phone,
                    'body'  => $body,
                    'uid'   => UserRepository::currentId(),
                ]
            );

            $action = self::addAction(
                $patientId,
                'sms',
                'Message sent',
                'To ' . $recipientLabel . ' — “' . $body . '”'
            );

            return ['smsId' => $smsId, 'action' => $action];
        });
    }

    // -----------------------------------------------------------------------
    //  Internals
    // -----------------------------------------------------------------------

    /** @return array<string,mixed> */
    private static function findAction(int $id): array
    {
        $row = Database::one(
            "SELECT a.patient_id,
                    DATE_FORMAT(a.performed_at, '%Y-%m-%dT%H:%i:%s') AS ts,
                    a.action_type, a.outcome, a.note,
                    COALESCE(u.full_name, 'System') AS by_name
               FROM anc_followup_actions a
          LEFT JOIN anc_users u ON u.id = a.performed_by_user_id
              WHERE a.id = :id",
            ['id' => $id]
        );

        return self::shapeAction($row ?? []);
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private static function shapeAction(array $row): array
    {
        return [
            'ts'      => (string) ($row['ts'] ?? date('Y-m-d\TH:i:s')),
            'type'    => (string) ($row['action_type'] ?? 'call'),
            'outcome' => (string) ($row['outcome'] ?? ''),
            'note'    => (string) ($row['note'] ?? ''),
            'by'      => (string) ($row['by_name'] ?? 'System'),
        ];
    }

    private static function assertPatientExists(string $patientId): void
    {
        $found = Database::one('SELECT id FROM anc_patients WHERE id = :id', ['id' => $patientId]);
        if ($found === null) {
            throw ApiException::notFound('No patient with ANC ID "' . $patientId . '".');
        }
    }
}
