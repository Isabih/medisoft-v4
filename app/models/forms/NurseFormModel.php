<?php
require_once __DIR__ . '/../../../link2.php';

class NurseFormModel
{
  private $db;

  public function __construct()
  {
    $database = new Database();
    $this->db = $database->connect();
  }

  // Get order info
  public function getOrderInfo($client_id, $date)
  {
    $sql = "SELECT date, voucher_rssb, service, client_id 
                FROM orders 
                WHERE client_id = :client_id 
                AND date = :date
                ORDER BY time ASC 
                LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Mark as printed
  public function markAsPrinted($client_id, $date)
  {
    $sql = "UPDATE orders 
                SET printed = 1 
                WHERE client_id = :client_id 
                AND date = :date";

    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);
  }

  // Get patient info
  public function getPatientInfo($client_id)
  {
    $sql = "SELECT 
                    p.patient_id,
                    p.insurance_code,
                    i.insurance,
                    ip.categorie,
                    p.famille,
                    p.chef,
                    p.beneficiary,
                    p.serie,
                    p.adherent,
                    p.sex,
                    p.department_aff,
                    p.age,
                    p.prisoner,
                    p.tel
                FROM patients p
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE p.patient_id = :client_id";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Get address info
  public function getAddress()
  {
    $sql = "SELECT district, hc, fosaid 
            FROM address 
            LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Settings > Insurance Billing rule (the same one the Facture / Irembo receipts use):
  // ['patient_share' => %, 'percentage_mode' => bool]
  public function getMusaBilling($client_id, $insu)
  {
    require_once __DIR__ . '/../../logics/musa_insurance_billing.php';

    // (SELECT * so a facility DB without address.musa_patient_percentage still works)
    $stmt = $this->db->prepare("SELECT * FROM address WHERE address_id = 1");
    $stmt->execute();
    $address = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['percentage' => 0];

    return musa_insurance_billing($this->db, $address, $client_id, $insu);
  }

  // Get receiver name
  public function getReceiverName($client_id, $date)
  {
    $sql = "SELECT u.fullname
            FROM orders o
            INNER JOIN users u ON o.user = u.id
            WHERE o.insured = 0
            AND o.client_id = :client_id
            AND o.date = :date
            LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return $stmt->fetchColumn(); // returns fullname only
  }

  // Check if order has hospitalisation
  public function hasHospitalisation($client_id, $date)
  {
    $sql = "SELECT COUNT(*) 
            FROM orders
            WHERE client_id = :client_id
            AND type = 'hospitalisation'
            AND date = :date
            AND deleted = 0";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return $stmt->fetchColumn() > 0;
  }

  // Check if order has new or old case
  public function hasNewOldCase($client_id, $date)
  {
    $sql = "SELECT COUNT(*) 
            FROM orders
            WHERE client_id = :client_id
            AND date = :date
            AND cases = 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return $stmt->fetchColumn() > 0;
  }

  // Get count of insured orders for the client on the given date
  public function getInsuredOrderCount($client_id, $date)
  {
    $sql = "SELECT COUNT(*) 
            FROM orders
            WHERE client_id = :client_id
            AND insured = 1
            AND date = :date";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return (int) $stmt->fetchColumn();
  }

  // Get primary diagnoses for the client on the given date
  public function getPrimaryDiagnoses($client_id, $date, $service)
  {
    $sql = "SELECT d.english
            FROM diag_client dc
            INNER JOIN diags d ON dc.diag_id = d.id
            WHERE dc.client_id = :client_id
            AND DATE(dc.date) = :date
            AND dc.deleted = 0
            -- AND dc.service = :service
            ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date,
      // ':service' => $service
    ]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
  }


  // Get secondary diagnoses for the client on the given date
  public function getSecondaryDiagnoses($client_id, $date)
  {
    $sql = "SELECT d.diagnostic
            FROM diag_client_s dc
            INNER JOIN diagnostic d ON dc.diag_id = d.id
            WHERE dc.client_id = :client_id
            AND DATE(dc.date) = :date";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
  }

  // Get billing details for the client on the given date
  /**
   * posologies.duration as printed on the form (24 Nov 2026). The column is text: usually a number of days ("5"),
   * sometimes typed with a unit ("5j", "7 days", "2 weeks"). '0', empty or NULL = no duration recorded -> null.
   */
  public static function formatDuration($raw): ?string
  {
    $d = trim((string) ($raw ?? ''));
    if ($d === '' || $d === '0' || $d === '0.0') return null;
    if (is_numeric($d)) {
      $n = (float) $d;
      if ($n <= 0) return null;
      $n = ($n == floor($n)) ? (int) $n : $n;
      return $n . ($n == 1 ? ' day' : ' days');
    }
    return $d;   // already has a unit: print as typed
  }

  public function getBillingDetails($client_id, $date, $service)
  {
    $data = [
      "consultation" => [],
      "laboratory" => [],
      "hospitalisation" => [],
      "consumables" => [],
      "medicines" => [],
      "ambulance" => [],
      "tm" => [],
      "other" => [],
      "totals" => []
    ];

    $sql = "SELECT 
            o.*, 
            a.act,
            p.description AS product_name,
            c.name_consommable,

            CASE 
                WHEN lr.pos_neg_result = 1 THEN 'Positive'
                WHEN lr.pos_neg_result = 3 THEN 'Negative'
                WHEN lr.pos_neg_result = 4 THEN 'Not Done'
                WHEN lr.pos_neg_result = 2 THEN lr.comment
                ELSE lr.pos_neg_result
            END AS lab_result, po.posologie, po.duration AS posologie_duration, h.entry_date, h.exit_date

        FROM orders o

        LEFT JOIN acts a 
            ON o.item = a.act_id 
            AND o.type NOT IN ('med', 'consommable')

        LEFT JOIN products p 
            ON o.item = p.prod_id 
            AND o.type = 'med'

        LEFT JOIN consommables c 
            ON o.item = c.id 
            AND o.type = 'consommable'

        LEFT JOIN lab_results lr 
            ON o.item = lr.exam_id 
            AND o.type = 'laboratoire'
            AND lr.client_id = o.client_id
            AND DATE(lr.date) = DATE(o.date)
        
        LEFT JOIN posologies po 
            ON o.order_id = po.order_id 
            AND po.deleted = 0          -- 24 Nov 2026: a replaced/removed posology must not show (or repeat the line)

        LEFT JOIN hospitals h 
            ON o.order_id = h.order_id

        WHERE o.client_id = :client_id 
        AND DATE(o.date) = :date 
        AND o.deleted = 0
        AND (o.insured = 1 OR o.type = 'TM')
        -- AND o.service = :service
        ";


    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date,
      // ':service' => $service
    ]);

    $grossTotal = 0;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

      $total = $row['unityp'] * $row['quantity'];
      $grossTotal += $total;

      $item = [
        "description" => $row['act'] ?? $row['product_name'] ?? $row['name_consommable'] ?? "N/A",
        "quantity" => $row['quantity'],
        "unit_cost" => $row['unityp'],
        "total" => $total,
        "insured" => $row['insured'],
        "lab_result" => $row['lab_result'],
        "posologie" => $row['posologie'],
        /* 24 Nov 2026: treatment duration from posologies.duration (number of days; '0' or empty = not recorded) */
        "duration" => self::formatDuration($row['posologie_duration'] ?? null),
        "entry_date" => $row['entry_date'],
        "exit_date" => $row['exit_date']
      ];

      switch ($row['type']) {

        case 'consultation':
          $data['consultation'][] = $item;
          break;

        case 'laboratoire':
          $data['laboratory'][] = $item;
          break;

        case 'hospitalisation':
          $data['hospitalisation'][] = $item;
          break;

        case 'consommable':
        case 'soins':
          $data['consumables'][] = $item;
          break;

        case 'med':
          $data['medicines'][] = $item;
          break;

        case 'ambulance':
          $data['ambulance'][] = $item;
          break;

        case 'TM':
          $data['tm'][] = $item;
          break;
      }
    }

    /* ================= TOTAL CALCULATION ================= */

    $ticketModerateur = $grossTotal * 0.1; // adjust if needed
    $rssbAmount = $grossTotal - $ticketModerateur;

    $data['totals'] = [
      "gross_total" => $grossTotal,
      "ticket_moderateur" => $ticketModerateur,
      "rssb_amount" => $rssbAmount
    ];

    return $data;
  }

  // Get beneficiary signature
  public function getBeneficiarySignature($client_id, $date)
  {
    $sql = "SELECT signature 
            FROM signatures 
            WHERE client_id = :client_id 
            AND DATE(date) = :date
            LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
      return [
        "signed" => true,
        "signature_image" => $result['signature']
      ];
    }

    return [
      "signed" => false,
      "signature_image" => null
    ];
  }

  public function getPatientReference($client_id, $date)
  {
    $sql = "SELECT 
                h.name AS hospital_name,
                rr.name AS reason_name
            FROM diag_client dc
            LEFT JOIN reference_hospital h 
                ON dc.ref = h.id
            LEFT JOIN reference_reasons rr 
                ON dc.reference_reason = rr.id
            WHERE dc.client_id = :client_id
            AND DATE(dc.date) = :date
            AND dc.deleted = 0
            AND h.id IS NOT NULL";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
        ':client_id' => $client_id,
        ':date' => $date
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // Get treated nurses for the client on the given date
  public function getTreatedNurses($client_id, $date, $service)
  {
    // 1️⃣ Get all distinct nurses for this client/date
    $sql = "SELECT DISTINCT u.fullname, u.signature
            FROM diag_client dc
            INNER JOIN users u ON dc.user = u.id
            WHERE dc.client_id = :client_id
            AND DATE(dc.date) = :date
            -- AND dc.service = :service
            AND dc.deleted = 0";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date'      => $date,
      // ':service'   => $service
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
      return [
        "nurseNames"      => [],
        "signed"          => false,
        "signature_image" => null
      ];
    }

    // 2️⃣ Extract nurse names
    $nurseNames = array_unique(array_column($rows, 'fullname'));

    // 3️⃣ Take last nurse signature (like your old logic)
    $lastNurse = end($rows);
    $signature = $lastNurse['signature'] ?? null;

    // 4️⃣ Clean signature properly
    if (!empty($signature)) {

      // Remove "image=" if exists
      if (strpos($signature, 'image=') === 0) {
        $signature = substr($signature, 6);
      }

      // Remove "&user=..." if exists
      if (strpos($signature, '&user=') !== false) {
        $signature = strstr($signature, '&user=', true);
      }

      // Ensure it starts with data:image
      if (strpos($signature, 'data:image') === false) {
        $signature = null;
      }
    }

    return [
      "nurseNames"      => $nurseNames,
      "signed"          => !empty($signature),
      "signature_image" => $signature
    ];
  }
}
