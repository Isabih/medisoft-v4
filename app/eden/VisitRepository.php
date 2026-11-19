<?php
declare(strict_types=1);

final class VisitRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function insertStarted(array $v): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO eden_care_visits
             (member_number, session_id, auth_code, visit_code, provider_visit_code, visit_type,
              cover_status, product_name, benefit_balance, cause_of_visit, registered_gender,
              visit_start_date, created_by)
             VALUES (:member_number, :session_id, :auth_code, :visit_code, :provider_visit_code, :visit_type,
                     :cover_status, :product_name, :benefit_balance, :cause_of_visit, :registered_gender,
                     :visit_start_date, :created_by)'
        );
        $st->execute($v);
        return (int) $this->pdo->lastInsertId();
    }

    /** Call from the patient-save step once patient_id exists. */
    public function attachPatient(string $visitCode, int $patientId, int $userId): bool
    {
        $st = $this->pdo->prepare(
            'UPDATE eden_care_visits SET patient_id = :p
             WHERE visit_code = :v AND created_by = :u AND patient_id IS NULL'
        );
        $st->execute([':p' => $patientId, ':v' => $visitCode, ':u' => $userId]);
        return $st->rowCount() === 1;
    }

    public function markTriageSubmitted(string $authCode): void
    {
        $st = $this->pdo->prepare('UPDATE eden_care_visits SET triage_submitted_at = NOW() WHERE auth_code = :a');
        $st->execute([':a' => $authCode]);
    }
}
