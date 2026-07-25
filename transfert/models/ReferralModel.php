<?php

require_once '../../link2.php';

class ReferralModel
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  public function getConnection(): PDO
  {
    return $this->conn;
  }

  public function insertReferral($data)
  {
    try {
      $this->conn->beginTransaction();

      $sql = "INSERT INTO referral (
                    client_id,
                    referral_type,
                    referral_date,
                    referral_reason_id,
                    reference_hospital_id,
                    referral_status,
                    ambulance_call_time,
                    departure_time,
                    receiving_clinician_contact,
                    receiving_clinician_name,
                    receiving_clinician_title,
                    insurance_type,
                    caregiver_id,
                    caregiver_contact,
                    service_type
                ) VALUES (
                    :client_id,
                    :referral_type,
                    :referral_date,
                    :referral_reason_id,
                    :reference_hospital_id,
                    :referral_status,
                    :ambulance_call_time,
                    :departure_time,
                    :receiving_clinician_contact,
                    :receiving_clinician_name,
                    :receiving_clinician_title,
                    :insurance_type,
                    :caregiver_id,
                    :caregiver_contact,
                    :service_type
                )";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([
        ':client_id' => $data['client_id'],
        ':referral_type' => $data['referral_type'],
        ':referral_date' => $data['referral_date'],
        ':referral_reason_id' => $data['referral_reason_id'],
        ':reference_hospital_id' => $data['receiving_facility_id'],
        ':referral_status' => $data['referral_status'],
        ':ambulance_call_time' => $data['ambulance_call_time'],
        ':departure_time' => $data['departure_time'],
        ':receiving_clinician_contact' => $data['receiving_clinician_contact'],
        ':receiving_clinician_name' => $data['receiving_clinician_name'],
        ':receiving_clinician_title' => $data['receiving_clinician_title'],
        ':insurance_type' => $data['insurance_type'],
        ':caregiver_id' => $data['caregiver_id'],
        ':caregiver_contact' => $data['caregiver_contact'],
        ':service_type' => $data['service_type'],
      ]);

      $referralId = (int) $this->conn->lastInsertId();
      if ($referralId <= 0) {
        throw new RuntimeException('Referral insert did not return an ID. Is the referral table migrated?');
      }

      $this->conn->commit();

      $diagWarning = $this->insertDiagClientForReferral($data);

      if ($diagWarning !== null) {
        return [
          'referral_id' => $referralId,
          'diag_warning' => $diagWarning,
        ];
      }

      return $referralId;
    } catch (Throwable $e) {
      if ($this->conn->inTransaction()) {
        $this->conn->rollBack();
      }

      return [
        'success' => false,
        'message' => $e->getMessage(),
      ];
    }
  }

  private function insertDiagClientForReferral(array $data): ?string
  {
    $date = date('Y-m-d', strtotime($data['referral_date']));
    $userId = $_SESSION['user_id'] ?? 1;
    $baseParams = [
      ':client_id' => $data['client_id'],
      ':diag_id' => $data['diag_id'] ?? 0,
      ':diag_id_sec' => 0,
      ':date' => $date,
      ':ref' => $data['receiving_facility_id'],
      ':user' =>  $userId,
      ':rhie_status' => 0,
      ':time' => date('Y-m-d H:i:s'),
      ':deleted' => 0,
    ];

    if ($this->tableHasColumn('diag_client', 'reference_reason')) {
      try {
        $sql = "INSERT INTO diag_client (
                  client_id, diag_id, diag_id_sec, date, ref, reference_reason,
                  user, rhie_status, time, deleted
                ) VALUES (
                  :client_id, :diag_id, :diag_id_sec, :date, :ref, :reference_reason,
                  :user, :rhie_status, :time, :deleted
                )";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($baseParams + [
          ':reference_reason' => $data['referral_reason_id'],
        ]);

        return null;
      } catch (Throwable $e) {
        error_log('diag_client insert (with reference_reason) failed: ' . $e->getMessage());
      }
    }

    try {
      $sql = "INSERT INTO diag_client (
                client_id, diag_id, diag_id_sec, date, ref, user, rhie_status, time, deleted
              ) VALUES (
                :client_id, :diag_id, :diag_id_sec, :date, :ref, :user, :rhie_status, :time, :deleted
              )";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute($baseParams);

      return null;
    } catch (Throwable $e) {
      error_log('diag_client insert failed: ' . $e->getMessage());

      return 'Referral saved but diag_client mirror row failed: ' . $e->getMessage();
    }
  }

  private function tableHasColumn(string $table, string $column): bool
  {
    $stmt = $this->conn->prepare(
      'SELECT COUNT(*) FROM information_schema.columns
       WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->execute([$table, $column]);

    return (int) $stmt->fetchColumn() > 0;
  }

  public function getReferenceReasons()
  {
    $sql = "SELECT * FROM reference_reasons WHERE 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function getFacilities()
  {
    $sql = "SELECT id,name,ref_fosaid FROM reference_hospital WHERE 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function getUsers()
  {
    $sql = "SELECT id,fullname,post,contact,role FROM users WHERE post NOT IN  ('laboratin','caissiere', 'accountant', 'manager') ";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function hasReferralForClientOnDate(int $clientId, string $calendarDate): bool
  {
    $stmt = $this->conn->prepare(
      'SELECT COUNT(*) FROM referral
       WHERE client_id = :client_id
         AND DATE(referral_date) = :referral_date
         AND deleted = 0'
    );
    $stmt->execute([
      ':client_id' => $clientId,
      ':referral_date' => $calendarDate,
    ]);

    return (int) $stmt->fetchColumn() > 0;
  }

  public function getUserContact(int $userId): ?string
  {
    $stmt = $this->conn->prepare(
      'SELECT contact FROM users WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $userId]);
    $contact = $stmt->fetchColumn();

    if ($contact === false) {
      return null;
    }

    return self::normalizeContact((string) $contact);
  }

  public function updateUserContact(int $userId, string $contact): bool
  {
    $normalized = self::normalizeContact($contact);
    if ($normalized === null) {
      return false;
    }

    $stmt = $this->conn->prepare(
      'UPDATE users SET contact = :contact WHERE id = :id'
    );

    return $stmt->execute([
      ':contact' => $normalized,
      ':id' => $userId,
    ]);
  }

  public static function normalizeContact(?string $contact): ?string
  {
    if ($contact === null) {
      return null;
    }

    $value = trim($contact);
    if ($value === '') {
      return null;
    }

    if (!preg_match('/^07\d{8}$/', $value)) {
      return null;
    }

    return $value;
  }
}