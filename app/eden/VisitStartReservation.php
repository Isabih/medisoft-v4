<?php
declare(strict_types=1);

final class VisitStartReservation
{
    public function __construct(private PDO $pdo)
    {
        $this->pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }

    public function reserve(
        string $facilityCode,
        string $authCode,
        int $patientId,
        int $userId
    ): array {
        if (
            $facilityCode === '' ||
            $authCode === '' ||
            $patientId <= 0 ||
            $userId <= 0
        ) {
            throw new InvalidArgumentException(
                'Invalid visit reservation identity.'
            );
        }

        $ownsTransaction = !$this->pdo->inTransaction();

        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $insert = $this->pdo->prepare(
                "INSERT IGNORE INTO eden_care_visit_requests
                 (facility_code, auth_code, provider_visit_code,
                  patient_id, created_by, status)
                 VALUES (?, ?, ?, ?, ?, 'reserved')"
            );

            $insert->execute([
                $facilityCode,
                $authCode,
                'MED-' . bin2hex(random_bytes(12)),
                $patientId,
                $userId
            ]);

            $select = $this->pdo->prepare(
                "SELECT *
                 FROM eden_care_visit_requests
                 WHERE facility_code = ?
                   AND auth_code = ?
                 FOR UPDATE"
            );

            $select->execute([$facilityCode, $authCode]);
            $visit = $select->fetch(PDO::FETCH_ASSOC);

            if (!$visit) {
                throw new RuntimeException(
                    'Visit reservation conflict.'
                );
            }

            if ((int) $visit['patient_id'] !== $patientId) {
                throw new RuntimeException(
                    'Authorization is linked to another patient.'
                );
            }

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $visit;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }


    public function confirm(
        int $requestId,
        string $visitCode,
        array $details,
        int $httpStatus
    ): array {
        $visitCode = trim($visitCode);

        if (
            $requestId <= 0 ||
            $visitCode === '' ||
            strlen($visitCode) > 100 ||
            $httpStatus < 200 ||
            $httpStatus >= 300
        ) {
            throw new InvalidArgumentException(
                'Invalid confirmed visit information.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "SELECT *
                 FROM eden_care_visit_requests
                 WHERE id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$requestId]);
            $request = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$request) {
                throw new RuntimeException(
                    'Visit reservation not found.'
                );
            }

            if ($request['status'] === 'confirmed') {
                if (!hash_equals(
                    (string) $request['visit_code'],
                    $visitCode
                )) {
                    throw new RuntimeException(
                        'Conflicting confirmed visit.'
                    );
                }

                $this->pdo->commit();
                return $request;
            }

            if (!in_array(
                $request['status'],
                ['sending', 'uncertain'],
                true
            )) {
                throw new RuntimeException(
                    'Visit is not awaiting confirmation.'
                );
            }

            $patientId = (int) $request['patient_id'];

            if ($patientId <= 0) {
                throw new RuntimeException(
                    'Reservation has no registered patient.'
                );
            }

            $memberNumber = trim(
                (string) ($details['member_number'] ?? '')
            );

            if (
                $memberNumber === '' ||
                strlen($memberNumber) > 50
            ) {
                throw new InvalidArgumentException(
                    'Invalid verified member number.'
                );
            }

            $lookup = $this->pdo->prepare(
                "SELECT id, auth_code, provider_visit_code, patient_id
                 FROM eden_care_visits
                 WHERE visit_code = ?
                 FOR UPDATE"
            );
            $lookup->execute([$visitCode]);
            $existing = $lookup->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                if (
                    !hash_equals(
                        (string) $existing['auth_code'],
                        (string) $request['auth_code']
                    ) ||
                    !hash_equals(
                        (string) $existing['provider_visit_code'],
                        (string) $request['provider_visit_code']
                    ) ||
                    (int) $existing['patient_id'] !== $patientId
                ) {
                    throw new RuntimeException(
                        'Visit code belongs to another reservation.'
                    );
                }
            } else {
                $insert = $this->pdo->prepare(
                    "INSERT INTO eden_care_visits
                     (
                        patient_id, member_number, session_id,
                        auth_code, visit_code, provider_visit_code,
                        visit_type, cover_status, product_name,
                        benefit_balance, cause_of_visit,
                        registered_gender, visit_start_date,
                        created_by
                     )
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $insert->execute([
                    $patientId,
                    $memberNumber,
                    $details['session_id'] ?? null,
                    $request['auth_code'],
                    $visitCode,
                    $request['provider_visit_code'],
                    $details['visit_type'] ?? null,
                    $details['cover_status'] ?? null,
                    $details['product_name'] ?? null,
                    $details['benefit_balance'] ?? null,
                    $details['cause_of_visit'] ?? null,
                    $details['registered_gender'] ?? null,
                    $details['visit_start_date'] ?? null,
                    $request['created_by']
                ]);
            }

            $update = $this->pdo->prepare(
                "UPDATE eden_care_visit_requests
                 SET status = 'confirmed',
                     visit_code = ?,
                     last_http_status = ?
                 WHERE id = ?
                   AND status IN ('sending', 'uncertain')"
            );

            $update->execute([
                $visitCode,
                $httpStatus,
                $requestId
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'Visit confirmation update failed.'
                );
            }

            $this->pdo->commit();

            $request['status'] = 'confirmed';
            $request['visit_code'] = $visitCode;
            $request['last_http_status'] = $httpStatus;

            return $request;

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }



    /* GINJA ACCEPTED TASK SERVICE V1 */

    /* GINJA SANDBOX CONFIRMATION V1
     * Call only with a validated sandbox Start Visit response.
     * No new external Start Visit request occurs here.
     */
    public function confirmSandbox(
        int $requestId,
        array $verifiedVisit,
        array $details
    ): array {
        $visitId = $verifiedVisit['ginja_visit_id'] ?? null;
        $visitCode = $verifiedVisit['visit_code'] ?? null;
        $member = $verifiedVisit['member_number'] ?? null;
        $status = $verifiedVisit['status'] ?? null;
        $expectedMember = $details['member_number'] ?? null;

        if (
            $requestId <= 0 ||
            !is_string($visitId) ||
            trim($visitId) === '' ||
            strlen($visitId) > 128 ||
            !is_string($member) ||
            $member === '' ||
            strlen($member) > 50 ||
            !is_string($expectedMember) ||
            !hash_equals($expectedMember, $member) ||
            !in_array($status, ['open', 'closed'], true) ||
            (
                $visitCode !== null &&
                (
                    !is_string($visitCode) ||
                    trim($visitCode) === '' ||
                    strlen($visitCode) > 100
                )
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid sandbox confirmation identity.'
            );
        }

        $visitId = trim($visitId);
        $visitCode = $visitCode === null
            ? null
            : trim($visitCode);

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "SELECT *
                 FROM eden_care_visit_requests
                 WHERE id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$requestId]);
            $request = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$request || (int)$request['patient_id'] <= 0) {
                throw new RuntimeException(
                    'Sandbox reservation was not found.'
                );
            }

            if ($request['status'] === 'confirmed') {
                if (
                    !hash_equals(
                        (string)($request['ginja_visit_id'] ?? ''),
                        $visitId
                    ) ||
                    ($request['visit_code'] ?? null) !== $visitCode
                ) {
                    throw new RuntimeException(
                        'Conflicting sandbox confirmation.'
                    );
                }

                $lookup = $this->pdo->prepare(
                    "SELECT COUNT(*)
                     FROM eden_care_visits
                     WHERE ginja_visit_id = ?
                       AND patient_id = ?
                       AND member_number = ?
                       AND auth_code = ?
                       AND provider_visit_code = ?
                       AND visit_code <=> ?"
                );

                $lookup->execute([
                    $visitId,
                    $request['patient_id'],
                    $member,
                    $request['auth_code'],
                    $request['provider_visit_code'],
                    $visitCode
                ]);

                if ((int)$lookup->fetchColumn() !== 1) {
                    throw new RuntimeException(
                        'Confirmed sandbox records disagree.'
                    );
                }

                $this->pdo->commit();
                return $request;
            }

            if ($request['status'] !== 'sending') {
                throw new RuntimeException(
                    'Sandbox visit is not awaiting an immediate response.'
                );
            }

            $insert = $this->pdo->prepare(
                "INSERT INTO eden_care_visits
                 (
                    patient_id,
                    member_number,
                    session_id,
                    auth_code,
                    visit_code,
                    provider_visit_code,
                    visit_type,
                    cover_status,
                    product_name,
                    benefit_balance,
                    cause_of_visit,
                    registered_gender,
                    visit_start_date,
                    created_by,
                    ginja_visit_id
                 )
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $insert->execute([
                $request['patient_id'],
                $member,
                null,
                $request['auth_code'],
                $visitCode,
                $request['provider_visit_code'],
                $details['visit_type'] ?? null,
                $details['cover_status'] ?? null,
                $details['product_name'] ?? null,
                $details['benefit_balance'] ?? null,
                $details['cause_of_visit'] ?? null,
                $details['registered_gender'] ?? null,
                $details['visit_start_date'] ?? null,
                $request['created_by'],
                $visitId
            ]);

            $update = $this->pdo->prepare(
                "UPDATE eden_care_visit_requests
                 SET status = 'confirmed',
                     ginja_visit_id = ?,
                     visit_code = ?,
                     last_http_status = 200
                 WHERE id = ?
                   AND status = 'sending'
                   AND ginja_visit_id IS NULL"
            );

            $update->execute([
                $visitId,
                $visitCode,
                $requestId
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'Sandbox confirmation update failed.'
                );
            }

            $this->pdo->commit();

            $request['status'] = 'confirmed';
            $request['ginja_visit_id'] = $visitId;
            $request['visit_code'] = $visitCode;
            $request['last_http_status'] = 200;

            return $request;

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    public function markAccepted(int $requestId, string $taskId): bool
    {
        $taskId = trim($taskId);

        if (
            $requestId <= 0 ||
            $taskId === '' ||
            strlen($taskId) > 255
        ) {
            throw new InvalidArgumentException(
                'Invalid Ginja task identity.'
            );
        }

        $stmt = $this->pdo->prepare(
            "UPDATE eden_care_visit_requests
             SET status = 'accepted',
                 ginja_task_id = ?,
                 last_http_status = 202
             WHERE id = ?
               AND status = 'sending'
               AND ginja_task_id IS NULL"
        );

        $stmt->execute([$taskId, $requestId]);

        return $stmt->rowCount() === 1;
    }

    public function markSending(int $requestId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE eden_care_visit_requests
             SET status = 'sending'
             WHERE id = ?
               AND status = 'reserved'"
        );

        $stmt->execute([$requestId]);

        return $stmt->rowCount() === 1;
    }

    public function markUncertain(int $requestId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE eden_care_visit_requests
             SET status = 'uncertain'
             WHERE id = ?
               AND status = 'sending'"
        );

        $stmt->execute([$requestId]);
    }
}
