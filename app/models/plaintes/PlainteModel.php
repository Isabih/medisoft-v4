<?php
// app/models/plaintes/PlainteModel.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

class PlainteModel
{

    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // autocomplete
    public function fetchPlaintes($search)
    {
        $sql = "SELECT DISTINCT plainte 
                FROM plaintes 
                WHERE LOWER(plainte) LIKE :s 
                ORDER BY plainte ASC 
                LIMIT 10";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':s' => "%$search%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // get initial plaintes
    public function getInitial($client_id, $date, $vital_id)
    {
        // if ($service == 10) {

        // $sql = "SELECT DISTINCT p.plainte
        //         FROM ncds nc
        //         LEFT JOIN plaintes p ON nc.value = p.id
        //         WHERE nc.client_id = :c
        //           AND nc.date = :d
        //           AND nc.vitael_id = :v
        //         ORDER BY p.plainte ASC";

        // $stmt = $this->conn->prepare($sql);
        // $stmt->execute([
        //     ':c' => $client_id,
        //     ':d' => $date,
        //     ':v' => $vital_id
        // ]);

        // $data = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // // fallback to vital_sign if nothing
        // if (!empty($data)) {
        //     return $data;
        // }
        // }
        $sql = "SELECT DISTINCT p.plainte
                FROM vital_sign vs
                LEFT JOIN plaintes p ON vs.value = p.id
                WHERE vs.patient_id = :c 
                  AND vs.date = :d 
                  AND vs.vital_id = :v
                ORDER BY p.plainte ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':c' => $client_id,
            ':d' => $date,
            ':v' => $vital_id
        ]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // create plainte if not exists — FIXED
    public function createPlaintesIfNotExists($comment)
    {

        // VALIDATION
        if ($comment === null || trim($comment) === "") {
            throw new Exception("Plainte (comment) cannot be NULL or empty");
        }

        // First check if exists
        $stmt = $this->conn->prepare("SELECT id FROM plaintes WHERE plainte = :p");
        $stmt->execute([':p' => trim($comment)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return $row['id'];
        }

        // Insert new plainte
        $stmt = $this->conn->prepare("INSERT INTO plaintes (plainte) VALUES (:p)");
        $stmt->execute([':p' => trim($comment)]);

        return $this->conn->lastInsertId();
    }

    // insert vital sign
    public function insertVitalSign($client_id, $date, $vital_id, $service, $value, $user)
    {
        $sql = "INSERT IGNORE INTO vital_sign 
                (patient_id, date, vital_id, service, value, user_id) 
                VALUES (:c, :d, :vital, :s, :val, :u)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':c' => $client_id,
            ':d' => $date,
            ':vital' => $vital_id,
            ':s' => $service,
            ':val' => $value,  // this must be plainte_id
            ':u' => $user
        ]);
    }

    // delete
    public function deleteVitalSign($client_id, $date, $vital_id, $service, $value)
    {
        $sql = "DELETE FROM vital_sign 
                WHERE patient_id = :c 
                  AND date = :d 
                  AND vital_id = :v 
                  AND service = :s 
                  AND value = :val";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':c' => $client_id,
            ':d' => $date,
            ':v' => $vital_id,
            ':s' => $service,
            ':val' => $value
        ]);
    }

    public function isValidVisitDate($date): bool
    {
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        $parts = explode('-', $date);
        return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
    }

    public function hasComplaintVitalSign($client_id, $date): bool
    {
        $client_id = (int) $client_id;
        if ($client_id <= 0 || !$this->isValidVisitDate((string) $date)) {
            return false;
        }

        $stmt = $this->conn->prepare(
            "SELECT vital_sign_id
             FROM vital_sign
             WHERE patient_id = :client_id
               AND vital_id = 9
               AND date = :date
             LIMIT 1"
        );
        $stmt->execute([
            ':client_id' => $client_id,
            ':date' => $date,
        ]);

        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getReferralComplaints($client_id, $date): array
    {
        $client_id = (int) $client_id;
        if ($client_id <= 0 || !$this->isValidVisitDate((string) $date)) {
            return [];
        }

        $stmt = $this->conn->prepare(
            "SELECT vs.vital_sign_id, vs.value AS plainte_id, p.plainte
             FROM vital_sign vs
             LEFT JOIN plaintes p ON p.id = vs.value
             WHERE vs.patient_id = :client_id
               AND vs.vital_id = 9
               AND vs.date = :date
             ORDER BY vs.vital_sign_id ASC"
        );
        $stmt->execute([
            ':client_id' => $client_id,
            ':date' => $date,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $result = [];
        foreach ($rows as $row) {
            $plainteId = (int) $row['plainte_id'];
            $text = trim((string) ($row['plainte'] ?? ''));
            $result[] = [
                'vital_sign_id' => (int) $row['vital_sign_id'],
                'plainte_id' => $plainteId,
                'plainte' => $text !== '' ? $text : 'Unknown complaint',
            ];
        }

        return $result;
    }

    /**
     * @return array{ok:bool,message?:string,has_plainte?:bool,complaints?:array}
     */
    public function deleteReferralComplaint($client_id, $date, $vital_sign_id, $plainte_id): array
    {
        $client_id = (int) $client_id;
        $vital_sign_id = (int) $vital_sign_id;
        $plainte_id = (int) $plainte_id;
        $date = trim((string) $date);

        if ($client_id <= 0 || $vital_sign_id <= 0 || $plainte_id <= 0 || !$this->isValidVisitDate($date)) {
            return ['ok' => false, 'message' => 'Invalid complaint delete request.'];
        }

        $stmt = $this->conn->prepare(
            "DELETE FROM vital_sign
             WHERE vital_sign_id = :vital_sign_id
               AND patient_id = :client_id
               AND vital_id = 9
               AND date = :date
               AND value = :plainte_id"
        );
        $stmt->execute([
            ':vital_sign_id' => $vital_sign_id,
            ':client_id' => $client_id,
            ':date' => $date,
            ':plainte_id' => $plainte_id,
        ]);

        if ($stmt->rowCount() < 1) {
            return ['ok' => false, 'message' => 'The complaint was not found for this patient and date.'];
        }

        $complaints = $this->getReferralComplaints($client_id, $date);

        return [
            'ok' => true,
            'has_plainte' => $this->hasComplaintVitalSign($client_id, $date),
            'complaints' => $complaints,
        ];
    }

    public function searchPlaintesWithId($search): array
    {
        $term = trim((string) $search);
        if ($term === '') {
            return [];
        }

        $sql = "SELECT id, plainte
                FROM plaintes
                WHERE LOWER(plainte) LIKE :s
                ORDER BY CASE WHEN LOWER(plainte) = LOWER(:exact) THEN 0 ELSE 1 END, plainte ASC
                LIMIT 15";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':s' => '%' . mb_strtolower($term) . '%',
            ':exact' => $term,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getPlainteById($id): ?array
    {
        $id = (int) $id;
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->conn->prepare(
            "SELECT id, plainte FROM plaintes WHERE id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Record a referral complaint into vital_sign (vital_id = 9, value = plaintes.id).
     * Creates a new plaintes row first when needed, inside a transaction.
     *
     * @return array{ok:bool,message?:string,already_exists?:bool,created_plainte?:bool,plainte_id?:int}
     */
    public function recordReferralComplaint(
        $client_id,
        $date,
        $user_id,
        $service,
        $plainte_id = null,
        $new_plainte_text = null
    ): array {
        $client_id = (int) $client_id;
        $user_id = (int) $user_id;
        $service = (int) $service;
        $date = trim((string) $date);

        if ($client_id <= 0) {
            return ['ok' => false, 'message' => 'Client ID is required.'];
        }

        if (!$this->isValidVisitDate($date)) {
            return ['ok' => false, 'message' => 'A valid consultation date is required.'];
        }

        if ($user_id <= 0) {
            return ['ok' => false, 'message' => 'You must be logged in to record a complaint.'];
        }

        if ($service <= 0) {
            $service = 5;
        }

        $this->conn->beginTransaction();

        try {
            $lock = $this->conn->prepare(
                "SELECT vital_sign_id
                 FROM vital_sign
                 WHERE patient_id = :client_id
                   AND vital_id = 9
                   AND date = :date
                 LIMIT 1
                 FOR UPDATE"
            );
            $lock->execute([
                ':client_id' => $client_id,
                ':date' => $date,
            ]);

            if ($lock->fetch(PDO::FETCH_ASSOC)) {
                $this->conn->commit();
                return ['ok' => true, 'already_exists' => true];
            }

            $resolvedId = 0;
            $createdNew = false;
            $plainte_id = $plainte_id !== null && $plainte_id !== '' ? (int) $plainte_id : 0;

            if ($plainte_id > 0) {
                $existing = $this->getPlainteById($plainte_id);
                if (!$existing) {
                    $this->conn->rollBack();
                    return ['ok' => false, 'message' => 'The selected complaint was not found.'];
                }
                $resolvedId = (int) $existing['id'];
            } else {
                $text = trim((string) $new_plainte_text);
                if ($text === '') {
                    $this->conn->rollBack();
                    return ['ok' => false, 'message' => 'Please select or enter a complaint.'];
                }
                if (mb_strlen($text) > 500) {
                    $this->conn->rollBack();
                    return ['ok' => false, 'message' => 'Complaint text is too long.'];
                }

                $find = $this->conn->prepare(
                    "SELECT id FROM plaintes WHERE LOWER(plainte) = LOWER(:p) LIMIT 1"
                );
                $find->execute([':p' => $text]);
                $found = $find->fetch(PDO::FETCH_ASSOC);

                if ($found) {
                    $resolvedId = (int) $found['id'];
                } else {
                    $insertPlainte = $this->conn->prepare(
                        "INSERT INTO plaintes (plainte) VALUES (:p)"
                    );
                    $insertPlainte->execute([':p' => $text]);
                    $resolvedId = (int) $this->conn->lastInsertId();
                    if ($resolvedId <= 0) {
                        $this->conn->rollBack();
                        return ['ok' => false, 'message' => 'Failed to create the complaint.'];
                    }
                    $createdNew = true;
                }
            }

            $insertVs = $this->conn->prepare(
                "INSERT INTO vital_sign
                    (patient_id, vital_id, value, date, service, user_id)
                 VALUES
                    (:patient_id, 9, :value, :date, :service, :user_id)"
            );
            $ok = $insertVs->execute([
                ':patient_id' => $client_id,
                ':value' => $resolvedId,
                ':date' => $date,
                ':service' => $service,
                ':user_id' => $user_id,
            ]);

            if (!$ok) {
                $this->conn->rollBack();
                return ['ok' => false, 'message' => 'Failed to save the complaint. Please try again.'];
            }

            $this->conn->commit();

            return [
                'ok' => true,
                'already_exists' => false,
                'created_plainte' => $createdNew,
                'plainte_id' => $resolvedId,
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('recordReferralComplaint: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Failed to save the complaint. Please try again.'];
        }
    }
}