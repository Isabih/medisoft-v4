<?php

ini_set('memory_limit', '500M');

ini_set('max_execution_time', 0);

class EncounterModel
{
  private PDO $db;

  /*
    |--------------------------------------------------------------------------
    | CONSTRUCTOR
    |--------------------------------------------------------------------------
    */
  public function __construct(PDO $db)
  {
    $this->db = $db;
  }

  /*
    |--------------------------------------------------------------------------
    | INSERT MAIN ENCOUNTER
    |--------------------------------------------------------------------------
    */
  public function insertMainEncounter($data)
  {
    // Some production dumps lose AUTO_INCREMENT on encounter_main.id.
    // Prefer normal insert; if id has no default, supply next id explicitly.
    $sql = "INSERT INTO encounter_main
            (
                encount_id,
                type,
                upid,
                client_id,
                date,
                time,
                rhie_status,
                rhie_uploaded_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)

            ON DUPLICATE KEY UPDATE
                rhie_status = VALUES(rhie_status),
                rhie_uploaded_at = VALUES(rhie_uploaded_at)
        ";

    try {
      $stmt = $this->db->prepare($sql);
      return $stmt->execute($data);
    } catch (PDOException $e) {
      $msg = $e->getMessage();
      if (stripos($msg, "Field 'id' doesn't have a default value") === false
        && stripos($msg, "Field 'id' doesn't have a default value") === false
        && !preg_match("/Field 'id'/i", $msg)
      ) {
        throw $e;
      }

      $nextId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) + 1 FROM encounter_main')->fetchColumn();
      $sqlWithId = "INSERT INTO encounter_main
            (
                id,
                encount_id,
                type,
                upid,
                client_id,
                date,
                time,
                rhie_status,
                rhie_uploaded_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
      $stmt = $this->db->prepare($sqlWithId);
      $payload = array_values($data);
      array_unshift($payload, $nextId);
      return $stmt->execute($payload);
    }
  }

  /*
  |--------------------------------------------------------------------------
  | INSERT ENCOUNTER
  |--------------------------------------------------------------------------
  */
  public function insertEncounter($data)
  {
    $sql = "INSERT INTO encounter_patients
            (
              encount_id,
              type,
              upid,
              client_id,
              source_id,
              source_table,
              date,
              time,
              rhie_status,
              rhie_uploaded_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute($data);
  }

  /**
   * Prevent duplicate staging rows when generation batch is re-run.
   */
  public function encounterPatientSourceExists(int $clientId, string $type, int $sourceId, string $date): bool
  {
    $sql = "SELECT 1 FROM encounter_patients
            WHERE client_id = ? AND type = ? AND source_id = ? AND date = ?
            LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$clientId, $type, $sourceId, $date]);

    return (bool) $stmt->fetchColumn();
  }

  /**
   * One referral source_id maps to at most one staging row (visit link may change on regenerate).
   */
  public function encounterReferralSourceExists(int $sourceId): bool
  {
    $sql = "SELECT 1 FROM encounter_patients
            WHERE type = 'referral' AND source_id = ?
            LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$sourceId]);

    return (bool) $stmt->fetchColumn();
  }

  /*
    |--------------------------------------------------------------------------
    | MARK VISIT
    |--------------------------------------------------------------------------
    */
  /**
   * Mark clientts visit row(s) as visit-staged (rhie_status = 1).
   * Prefer passing $date so rebuilds do not flip unrelated visit days.
   */
  public function markMainEncounterVisitAsUploaded($client_id, $date = null)
  {
    if ($date !== null && $date !== '') {
      $sql = "UPDATE clientts
              SET rhie_status = 1
              WHERE client_id = ?
                AND date = ?";
      $stmt = $this->db->prepare($sql);

      return $stmt->execute([$client_id, $date]);
    }

    $sql = "UPDATE clientts
            SET rhie_status = 1
            WHERE client_id = ?";
    $stmt = $this->db->prepare($sql);

    return $stmt->execute([$client_id]);
  }


    /*
    |--------------------------------------------------------------------------
    | MARK ETRANSFER
    |--------------------------------------------------------------------------
    */
  public function markETransferAsUploaded($client_id)
  {
    $sql = "UPDATE clientts
            SET rhie_status = 2
            WHERE client_id = ?
        ";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([$client_id]);
  }

    /*
    |--------------------------------------------------------------------------
    | MARK VISIT
    |--------------------------------------------------------------------------
    */
  public function markVisitAsUploaded($client_id, $date = null)
  {
    return $this->markMainEncounterVisitAsUploaded($client_id, $date);
  }

  /*
    |--------------------------------------------------------------------------
    | MARK ORDER
    |--------------------------------------------------------------------------
    */
  public function markOrderAsUploaded($order_id)
  {
    $sql = "
            UPDATE orders
            SET rhie_status = 1
            WHERE order_id = ?
        ";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([$order_id]);
  }

  /*
    |--------------------------------------------------------------------------
    | MARK LAB
    |--------------------------------------------------------------------------
    */
  public function markLabAsUploaded($test_id)
  {
    $sql = "UPDATE lab_results
            SET rhie_status = 1
            WHERE test_id = ?
        ";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([$test_id]);
  }

  /*
    |--------------------------------------------------------------------------
    | MARK DIAG
    |--------------------------------------------------------------------------
    */
  public function markDiagAsUploaded($client_id, $date)
  {
    $sql = "UPDATE diag_client
            SET rhie_status = 1
            WHERE client_id = ?
            AND date = ?
        ";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([$client_id, $date]);
  }

  /*
    |--------------------------------------------------------------------------
    | MARK COMPLAINT
    |--------------------------------------------------------------------------
    */
  public function markComplaintAsUploaded($client_id, $date)
  {
    $sql = "
            UPDATE vital_sign
            SET rhie_status = 1
            WHERE patient_id = ?
            AND vital_id = 9
            AND date = ?
        ";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([$client_id, $date]);
  }

  /*
    |--------------------------------------------------------------------------
    | MARK VITAL
    |--------------------------------------------------------------------------
    */
  public function markVitalSignAsUploaded($client_id, $date)
  {
    $sql = "
            UPDATE vital_sign
            SET rhie_status = 1
            WHERE patient_id = ?
            AND date = ?
        ";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([$client_id, $date]);
  }

  /*
    |--------------------------------------------------------------------------
    | MARK NCD VITAL
    |--------------------------------------------------------------------------
    */
  public function markVitalNCDsAsUploaded($client_id, $date)
  {
    $sql = "
            UPDATE ncds
            SET rhie_status = 1
            WHERE client_id = ?
            AND date = ?
        ";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([$client_id, $date]);
  }

  /*
    |--------------------------------------------------------------------------
    | MARK NCD PLAINTES
    |--------------------------------------------------------------------------
    */
  public function markPlainteNCDsAsUploaded($client_id, $date)
  {
    $sql = "UPDATE ncds
            SET rhie_status = 1
            WHERE client_id = ?
            AND date = ?
        ";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([$client_id, $date]);
  }

  /*
    |--------------------------------------------------------------------------
    | MARK NCD DIAGNOSTIC
    |--------------------------------------------------------------------------
    */
  public function markDiagnosticNCDsAsUploaded($client_id, $date)
  {
    $sql = "
            UPDATE ncds
            SET rhie_status = 1
            WHERE client_id = ?
            AND date = ?
        ";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([$client_id, $date]);
  }

  /*
    |--------------------------------------------------------------------------
    | CHECK MAIN ENCOUNTER
    |--------------------------------------------------------------------------
    */
  public function checkMainEncounterExists(
    $upid,
    $client_id,
    $date,
    $type
  ) {
    $sql = "SELECT 1
            FROM encounter_main
            WHERE upid = ?
            AND client_id = ?
            AND date = ?
            AND type = ?
        ";

    $stmt = $this->db->prepare($sql);

    $stmt->execute([
      $upid,
      $client_id,
      $date,
      $type
    ]);

    return $stmt->fetchColumn();
  }
}
