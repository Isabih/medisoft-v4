<?php
require_once __DIR__ . '/../config/Database.php';

class Orders
{
  private $db;

  public function __construct()
  {
    $database = new Database(true);
    $this->db = $database->connect();
  }


  /**
   * Makes the order values safe for a strict MySQL server (Ubuntu's default sql_mode, unlike XAMPP's, rejects
   * '' for a number: "Incorrect integer value: '' for column 'insured'" -> "Failed to submit drug order").
   *  - quantity: a whole number, at least 1.
   *  - medicines / consumables: when the browser did not send the price or the insured flag, they are read from
   *    the product itself (products / consommables), the same row the search filled them from.
   *  - insured still blank: 0, which is what a lenient server stored for ''.
   */
  private function normalizeOrderData(array $d): array
  {
    $d['quantity'] = (isset($d['quantity']) && is_numeric($d['quantity']) && (int) $d['quantity'] > 0) ? (int) $d['quantity'] : 1;

    $type = $d['type'] ?? null;
    $blankPrice   = !isset($d['unityp']) || !is_numeric($d['unityp']);
    $blankInsured = !isset($d['insured']) || !is_numeric($d['insured']);

    if (($type === 'med' || $type === 'consommable') && ($blankPrice || $blankInsured) && !empty($d['item'])) {
      $table   = ($type === 'med') ? 'products' : 'consommables';
      $idField = ($type === 'med') ? 'prod_id' : 'id';
      $st = $this->db->prepare("SELECT unit_price, insured FROM $table WHERE $idField = :id");
      $st->execute([':id' => $d['item']]);
      if ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        if ($blankPrice)   $d['unityp']  = (float) $row['unit_price'];
        if ($blankInsured) $d['insured'] = (int) $row['insured'];
      }
    }
    $d['insured'] = (isset($d['insured']) && is_numeric($d['insured'])) ? (int) $d['insured'] : 0;
    if (!isset($d['unityp']) || !is_numeric($d['unityp'])) {
      /* acts / exams / consultations whose price the browser could not read: a lenient server stored 0 and a strict
         one refused the whole order, so the result depended on the computer. Same 0 everywhere, and a trace in the log. */
      error_log('Orders: no usable price for item ' . ($d['item'] ?? '?') . ' (type ' . ($type ?? '?') . ', client ' . ($d['client_id'] ?? '?') . '), saved as 0');
      $d['unityp'] = 0;
    }
    return $d;
  }

  /** Undo a medicine order whose follow-up inserts failed: give the stock back and soft-delete the line. */
  public function cancelFailedMedOrder($order_id)
  {
    try {
      $this->db->beginTransaction();
      $st = $this->db->prepare("SELECT item, quantity FROM orders WHERE order_id = :id AND type = 'med' AND deleted = 0");
      $st->execute([':id' => $order_id]);
      if ($o = $st->fetch(PDO::FETCH_ASSOC)) {
        $this->db->prepare("UPDATE products SET qtty = qtty + :q WHERE prod_id = :item")
          ->execute([':q' => (int) $o['quantity'], ':item' => $o['item']]);
        $this->db->prepare("UPDATE orders SET deleted = 1, deleted_at = NOW() WHERE order_id = :id")
          ->execute([':id' => $order_id]);
      }
      $this->db->commit();
      return true;
    } catch (Exception $e) {
      if ($this->db->inTransaction()) $this->db->rollBack();
      error_log('Orders::cancelFailedMedOrder: ' . $e->getMessage());
      return false;
    }
  }

  public function insertOrder($data)
  {
    $this->db->beginTransaction();

    try {
      $data = $this->normalizeOrderData($data);

      // =======================================================
      // 1. Prevent duplicate "ambulance" per client/day
      // =======================================================
      if ($data['type'] === 'ambulance') {

        $checkSql = "SELECT COUNT(*) 
                         FROM orders 
                         WHERE client_id = :client_id 
                           AND type = 'ambulance' 
                           AND date = :date 
                           AND deleted = 0";

        $c = $this->db->prepare($checkSql);
        $c->execute([
          ":client_id" => $data["client_id"],
          ":date"      => $data["date"]
        ]);

        if ($c->fetchColumn() > 0) {
          return [
            'status' => 'exists',
            'message' => "Ambulance already exists for this date"
          ];
        }
      }

      // ==========================================================================
      // 2. Prevent duplicate non-med / non-cons items (NFS, labs, acts, etc.)
      // ==========================================================================
      if ($data['type'] !== "med" && $data['type'] !== "consommable" && $data['type']) {

        $find = $this->db->prepare("
                SELECT order_id, deleted 
                FROM orders
                WHERE client_id = :client_id
                  AND item      = :item
                  AND type      = :type
                  AND date      = :date
                LIMIT 1
            ");
        $find->execute([
          ":client_id" => $data["client_id"],
          ":item"      => $data["item"],
          ":type"      => $data["type"],
          ":date"      => $data["date"],
        ]);

        $existing = $find->fetch(PDO::FETCH_ASSOC);

        if ($existing) {

          // -------------------------------------------
          // CASE A → Exists but DELETED → RESTORE
          // -------------------------------------------
          if ($existing["deleted"] == 1) {

            $this->db->prepare("UPDATE orders SET deleted = 0 WHERE order_id = :id")
              ->execute([":id" => $existing["order_id"]]);

            $this->db->prepare("UPDATE receipts SET deleted = 0 WHERE order_id = :id")
              ->execute([":id" => $existing["order_id"]]);

            $this->db->prepare("UPDATE hospitals SET deleted = 0 WHERE order_id = :id")
              ->execute([":id" => $existing["order_id"]]);

            $this->db->commit();

            return [
              "status"   => "restored",
              "order_id" => $existing["order_id"],
              "message"  => "Item restored (was deleted)"
            ];
          }

          // -------------------------------------------
          // CASE B → Exists and NOT deleted
          // -------------------------------------------

          // 🚨 NEW: block laboratoire duplicates
          if ($data['type'] === "laboratoire") {
            $this->db->rollBack();
            return [
              "status" => "exists",
              "message" => "This exam is already added for this patient"
            ];
          }

          // OLD behavior for others (update)
          $update = $this->db->prepare("
    UPDATE orders
    SET quantity = :q,
        unityp   = :unityp,
        status   = :status,
        insured  = :insured,
        period   = :period,
        time     = :time,
        user     = :user
    WHERE order_id = :id
  ");

          $update->execute([
            ":q"       => $data["quantity"],
            ":unityp"  => $data["unityp"],
            ":status"  => $data["status"],
            ":insured" => $data["insured"],
            ":period"  => $data["period"],
            ":time"    => date("Y-m-d H:i:s"),
            ":user"    => $data["user"],
            ":id"      => $existing["order_id"],
          ]);

          $this->db->commit();

          return [
            "status"   => "updated",
            "order_id" => $existing["order_id"],
            "message"  => "Item updated (already existed)"
          ];
        }
      }

      // =======================================================
      // 3. INSERT NEW ORDER (for meds, consumables, new items)
      // =======================================================
      $insert = $this->db->prepare("
            INSERT INTO orders (client_id, item, type, quantity, unityp, service, period, time, date, status, insured, user)
            VALUES (:client_id, :item, :type, :quantity, :unityp, :service, :period, :time, :date, :status, :insured, :user)
        ");

      $now = date("Y-m-d H:i:s");

      $insert->execute([
        ":client_id" => $data["client_id"],
        ":item"      => $data["item"],
        ":type"      => $data["type"],
        ":quantity"  => $data["quantity"],
        ":unityp"    => $data["unityp"],
        ":service"   => $data["service"],
        ":period"    => $data["period"],
        ":time"      => $now,
        ":date"      => $data["date"],
        ":status"    => $data["status"],
        ":insured"   => $data["insured"],
        ":user"      => $data["user"],
      ]);

      $order_id = $this->db->lastInsertId();

      // =======================================================
      // 4. NCD INSERT (service 10 + med)
      // =======================================================
      if ($data["service"] == 10 && $data["type"] == "med") {

        $ncd = $this->db->prepare("
                INSERT INTO ncds (client_id, vitael_id, ttt, date)
                VALUES (:client_id, :vitael_id, :ttt, :date)
            ");

        $ncd->execute([
          ":client_id" => $data["client_id"],
          ":vitael_id" => 26,
          ":ttt"       => $data["item"],
          ":date"      => $data["date"],
        ]);
      }

      // =======================================================
      // 5. STOCK UPDATE (only for NEW med/cons)
      // =======================================================
      if ($data["type"] === "med" || $data["type"] === "consommable") {

        $table   = ($data["type"] === "med") ? "products" : "consommables";
        $idField = ($data["type"] === "med") ? "prod_id" : "id";

        $stock = $this->db->prepare("SELECT qtty FROM $table WHERE $idField = :id");
        $stock->execute([":id" => $data["item"]]);

        $p = $stock->fetch(PDO::FETCH_ASSOC);
        if (!$p) throw new Exception("Stock item not found");

        $newQty = max(0, $p["qtty"] - (int)$data["quantity"]);

        $up = $this->db->prepare("UPDATE $table SET qtty = :q WHERE $idField = :id");
        $up->execute([
          ":q"  => $newQty,
          ":id" => $data["item"]
        ]);
      }

      // =======================================================
      // 6. COMMIT
      // =======================================================
      $this->db->commit();

      return [
        "status"    => "success",
        "order_id"  => $order_id,
        "new_stock" => $newQty ?? null
      ];
    } catch (Exception $e) {
      $this->db->rollBack();
      error_log('Orders::insertOrder: ' . $e->getMessage());
      return ["status" => "error", "message" => $e->getMessage()];
    }
  }


  /** How encounters.encount_id is defined on THIS database: integer or not, auto-numbered, nullable. */
  private function encounterIdColumn(): array
  {
    $info = ['int' => false, 'auto' => false, 'nullable' => false];
    try {
      $st = $this->db->query("SELECT DATA_TYPE AS dt, EXTRA AS ex, IS_NULLABLE AS nl FROM information_schema.COLUMNS
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encounters' AND COLUMN_NAME = 'encount_id'");
      if ($st && ($r = $st->fetch(PDO::FETCH_ASSOC))) {
        $info['int']      = in_array(strtolower((string) $r['dt']), ['tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint'], true);
        $info['auto']     = stripos((string) $r['ex'], 'auto_increment') !== false;
        $info['nullable'] = strtoupper((string) $r['nl']) === 'YES';
      }
    } catch (Exception $e) {
      error_log('Orders::encounterIdColumn: ' . $e->getMessage());
    }
    return $info;
  }

  //create insertEncounter method encount_id,type,upid,order_id,date,rhie_status
  public function insertEncounter($data)
  {
    $this->db->beginTransaction(); // Start a transaction

    try {
      // Insert into encounter
      /* encounters.encount_id is text (a UUID filled later by encounters/create_encounters.php) on most databases but a
         NUMBER on some older ones, where the blank value this page sends is refused by a strict MySQL (Ubuntu):
         "Incorrect integer value: '' for column 'encount_id'". Follow the column's real type. */
      $col = $this->encounterIdColumn();
      $encId = $data['encount_id'] ?? null;
      $blank = $encId === null || $encId === '' || strpos((string) $encId, '<') !== false;   // PHP warning text once got stored here
      $withId = true;
      if ($col['int']) {
        if (!$blank && is_numeric($encId)) {
          $encId = (int) $encId;
        } elseif ($col['auto']) {
          $withId = false;               // an auto-numbered column numbers itself
        } elseif ($col['nullable']) {
          $encId = null;
        } else {
          $encId = 0;
        }
      } elseif ($blank) {
        $encId = '';                     // a text column: empty, as before
      }
      $type = (string) ($data['type'] ?? 'medication');
      $upid = (string) ($data['upid'] ?? '');
      $rhie = is_numeric($data['rhie_status'] ?? null) ? (int) $data['rhie_status'] : 0;

      $sql = $withId
        ? "INSERT INTO encounters (encount_id,type,upid,item_id,client_id,date,rhie_status) VALUES (:encount_id,:type,:upid,:order_id,:client_id,:date,:rhie_status)"
        : "INSERT INTO encounters (type,upid,item_id,client_id,date,rhie_status) VALUES (:type,:upid,:order_id,:client_id,:date,:rhie_status)";

      $stmt = $this->db->prepare($sql);
      // Bind parameters using PDO's named parameters
      if ($withId) {
        $stmt->bindValue(':encount_id', $encId, $encId === null ? PDO::PARAM_NULL : ($col['int'] ? PDO::PARAM_INT : PDO::PARAM_STR)); //1
      }
      $stmt->bindValue(':type', $type, PDO::PARAM_STR); //2
      $stmt->bindValue(':upid', $upid, PDO::PARAM_STR); //3
      $stmt->bindValue(':order_id', $data['order_id'], PDO::PARAM_INT); //4
      $stmt->bindValue(':client_id', $data['client_id'], PDO::PARAM_INT); //4
      $stmt->bindValue(':date', $data['date'], PDO::PARAM_STR); //5
      $stmt->bindValue(':rhie_status', $rhie, PDO::PARAM_INT); //6

      // Execute the query
      $stmt->execute();
      $encounter_id = $this->db->lastInsertId();  // Get the last inserted ID

      // Commit the transaction
      $this->db->commit();

      return ['status' => 'success', 'encounter_id' => $encounter_id];
    } catch (Exception $e) {
      // Rollback the transaction in case of error
      $this->db->rollBack();
      error_log('Orders::insertEncounter: ' . $e->getMessage());
      return ['status' => 'error', 'message' => $e->getMessage()];
    }
  }

  //create insertPosologie method order_id,client_id,prod_id,item,posologie,duration,date
  public function insertPosologie($data)
  {
    $this->db->beginTransaction(); // Start a transaction

    try {
      // Insert into posologie
      $sql = "INSERT INTO posologies (order_id,client_id,prod_id,item,posologie,duration,date) VALUES (:order_id,:client_id,:prod_id,:item,:posologie,:duration,:date)";

      $stmt = $this->db->prepare($sql);
      // Bind parameters using PDO's named parameters
      $stmt->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT); //1
      $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT); //2
      $stmt->bindParam(':prod_id', $data['prod_id'], PDO::PARAM_STR); //3
      $stmt->bindParam(':item', $data['item'], PDO::PARAM_STR); //4
      $stmt->bindParam(':posologie', $data['posologie'], PDO::PARAM_STR); //5
      $stmt->bindParam(':duration', $data['duration'], PDO::PARAM_STR); //6
      $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR); //7

      // Execute the query
      $stmt->execute();
      $posologie_id = $this->db->lastInsertId();  // Get the last inserted ID

      // Commit the transaction
      $this->db->commit();

      return ['status' => 'success', 'posologie_id' => $posologie_id];
    } catch (Exception $e) {
      // Rollback the transaction in case of error
      $this->db->rollBack();
      error_log('Orders::insertPosologie: ' . $e->getMessage());
      return ['status' => 'error', 'message' => $e->getMessage()];
    }
  }

  public function getDrugOrders($client_id, $date = null, $service = null)
  {
    $sql = "SELECT o.order_id, o.item, o.quantity, o.unityp, (o.quantity * o.unityp) AS tot, p.description, pos.posologie,pos.duration, pos.date AS pos_date
    FROM orders o 
    LEFT JOIN products p ON o.item = p.prod_id  
    LEFT JOIN posologies pos ON o.order_id = pos.order_id  
    WHERE o.type = 'med' AND o.client_id = :client_id AND o.deleted = 0";
    // $sql = "SELECT o.order_id, o.item, o.quantity, o.unityp, (o.quantity * o.unityp) AS tot, o.service, p.description, pos.posologie,pos.duration, pos.date AS pos_date
    // FROM orders o 
    // LEFT JOIN products p ON o.item = p.prod_id  
    // LEFT JOIN posologies pos ON o.order_id = pos.order_id  
    // WHERE o.type = 'med' AND o.client_id = :client_id AND o.deleted = 0";

    if ($date) {
      $sql .= " AND o.date = :date";
    }
    // if ($service) {
    //   $sql .= " AND o.service = :service";
    // }

    $sql .= " LIMIT 20";

    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

    if ($date) {
      $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    }
    // if ($service) {
    //   $stmt->bindParam(':service', $service, PDO::PARAM_STR);
    // }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // update drugs
  public function updateMed($data)
  {
    if (empty($data['order_id'])) {
      http_response_code(400);
      echo json_encode(["message" => "order_id is required"]);
      return;
    }

    $this->db->beginTransaction();

    try {
      $fetchSql = "SELECT item, quantity FROM orders WHERE order_id = :order_id AND type = 'med' AND deleted = 0 LIMIT 15";
      $fetchStmt = $this->db->prepare($fetchSql);
      $fetchStmt->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);
      $fetchStmt->execute();
      $order = $fetchStmt->fetch(PDO::FETCH_ASSOC);

      if (!$order) {
        http_response_code(404);
        echo json_encode(["message" => "Order not found or already updated"]);
        return;
      }

      $itemId = $order['item'];
      $quantity = (int) $order['quantity'];

      $updateStockSql = "UPDATE products SET qtty = qtty + :qty WHERE prod_id = :item";
      $updateStockStmt = $this->db->prepare($updateStockSql);
      $updateStockStmt->bindParam(':qty', $quantity, PDO::PARAM_INT);
      $updateStockStmt->bindParam(':item', $itemId, PDO::PARAM_INT);
      $updateStockStmt->execute();

      $deleteSql = "UPDATE orders SET deleted = 1, deleted_at = NOW() WHERE order_id = :order_id AND type = 'med'";
      $deleteStmt = $this->db->prepare($deleteSql);
      $deleteStmt->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);
      $deleteStmt->execute();

      $this->db->commit();
      http_response_code(200);
      echo json_encode([
        'status' => 'success',
        'message' => 'Medicine deleted and stock updated.'
      ]);
      return;

      // return ['status' => 'success', 'message' => 'Medicine deleted and stock updated.'];
    } catch (Exception $e) {
      $this->db->rollBack();
      http_response_code(500);
      echo json_encode(["message" => "Error: " . $e->getMessage()]);
      return;
    }
  }

  public function getConsultOrders($client_id, $date = null, $service = null)
  {
    $sql = "SELECT o.item, o.quantity, o.order_id, o.unityp, (o.quantity * o.unityp) AS tot, a.act
            FROM orders o JOIN acts a ON o.item = a.act_id WHERE o.type = 'consultation' AND o.client_id = :client_id 
              AND o.deleted = 0";

    if ($date) {
      $sql .= " AND o.date = :date";
    }
    // if ($service) {
    //   $sql .= " AND o.service = :service";
    // }

    $sql .= " LIMIT 15";

    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

    if ($date) {
      $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    }
    // if ($service) {
    //   $stmt->bindParam(':service', $service, PDO::PARAM_STR);
    // }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // update consultation
  public function updateConsult($data)
  {
    if (empty($data['order_id'])) {
      // Return an error if order_id is empty
      http_response_code(400);
      echo json_encode(["message" => "order_id is required"]);
      return;
    }

    $this->db->beginTransaction();

    try {
      $sql = "UPDATE orders SET deleted = 1, deleted_at = NOW() WHERE order_id = :order_id AND type = 'consultation'";

      $stmt = $this->db->prepare($sql);
      $stmt->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);

      $result = $stmt->execute();

      $this->db->commit();

      return ['status' => 'success', 'message' => 'Consultation updated successfully'];
    } catch (Exception $e) {
      $this->db->rollBack();
      return ['status' => 'error', 'message' => $e->getMessage()];
    }
  }

  // AND r.exam_id NOT IN(168)


  public function getExamOrders($client_id, $date = null, $service = null)
  {
    $sql = "SELECT 
    o.item,
    o.quantity,
    o.order_id,
    o.unityp,
    (o.quantity * o.unityp) AS tot,
    a.act,
    r.pos_neg_result,
    r.comment,
    CASE 
    WHEN r.pos_neg_result = 1 THEN 'positive'
    WHEN r.pos_neg_result = 3 THEN 'negative'
    WHEN r.pos_neg_result = 2 THEN r.comment
    WHEN r.pos_neg_result IN ('O+', 'O-','A+','A-','AB-','AB+','B-','B+') THEN r.pos_neg_result
    ELSE NULL
    END AS result_interpretation
    FROM orders o
    LEFT JOIN lab_results r 
    ON o.item = r.exam_id 
    AND o.client_id = r.client_id " . ($date ? "AND DATE(r.date) = DATE(:date)" : "") . "
    LEFT JOIN acts a ON o.item = a.act_id 
    WHERE o.type = 'laboratoire' 
    AND o.client_id = :client_id 
    AND o.deleted = 0";

    if ($date) {
      $sql .= " AND o.date = :date";
    }

    // if ($service) {
    //   $sql .= " AND o.service = :service";
    // }

    $sql .= " LIMIT 15";

    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

    if ($date) {
      $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    }

    // if ($service) {
    //   $stmt->bindParam(':service', $service, PDO::PARAM_STR);
    // }

    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Hide null interpretations
    foreach ($results as &$row) {
      if (is_null($row['result_interpretation'])) {
        $row['result_interpretation'] = '';
      }
    }

    return $results;
  }
  //TDR rapid test results
  public function upsertRapidResult($data)
  {
    session_start(); // Make sure session is started

    $client_id = $data['client_id'];
    $order_id = $data['order_id'];
    $date = $data['date'];
    $result = $data['result'];

    $user_id = $_SESSION['user_id'] ?? null;

    if (!$user_id) {
      return ['status' => 'error', 'message' => 'User not logged in'];
    }

    // Fetch full name from users table
    $stmtUser = $this->db->prepare("SELECT fullname FROM users WHERE id = :id LIMIT 1");
    $stmtUser->execute([':id' => $user_id]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    $full_name = $user['fullname'] ?? 'Unknown';


    $stmt = $this->db->prepare("SELECT item, service FROM orders WHERE order_id = :order_id AND client_id = :client_id");
    $stmt->execute([
      ':order_id' => $order_id,
      ':client_id' => $client_id
    ]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
      return ['status' => 'not_found', 'message' => 'Order not found'];
    }

    $exam_id = $order['item'];
    $service = $order['service'];

    $check = $this->db->prepare("SELECT test_id FROM lab_results 
      WHERE client_id = :client_id 
      AND exam_id = :exam_id 
      AND DATE(date) = DATE(:date)
    ");
    $check->execute([
      ':client_id' => $client_id,
      ':exam_id' => $exam_id,
      ':date' => $date
    ]);

    if ($check->rowCount() > 0) {
      $update = $this->db->prepare("UPDATE lab_results 
      SET pos_neg_result = :result, date = :date, time = :time, lab_tech = :lab_tech, exam = :exam 
      WHERE client_id = :client_id 
      AND exam_id = :exam_id 
      AND DATE(date) = DATE(:date)
    ");
      $success = $update->execute([
        ':result' => $result,
        ':date' => $date,
        ':time' => date('Y-m-d H:i:s'),

        ':lab_tech' => $user_id,
        ':exam' => $full_name,
        ':client_id' => $client_id,
        ':exam_id' => $exam_id
      ]);
    } else {
      // Step 4: Insert (with service, exam, null comment, time, lab_tech)
      $insert = $this->db->prepare("INSERT INTO lab_results 
          (client_id, exam_id, pos_neg_result, service, exam, comment, date, lab_tech) 
          VALUES (:client_id, :exam_id, :result, :service, :exam, NULL, :date, :lab_tech)");

      $success = $insert->execute([
        ':client_id' => $client_id,
        ':exam_id' => $exam_id,
        ':result' => $result,
        ':service' => $service,
        ':exam' => $full_name,
        ':date' => $date,
        ':lab_tech' => $user_id
      ]);
    }

    return $success ? ['status' => 'success'] : ['status' => 'error', 'message' => 'Failed to save result'];
  }

  // update exams/ orders 
  public function updateExam($data)
  {
    if (empty($data['order_id'])) {
      // Return an error if order_id is empty
      http_response_code(400);
      echo json_encode(["message" => "order_id is required"]);
      return;
    }

    $this->db->beginTransaction();

    try {
      $sql = "UPDATE orders SET deleted = 1, deleted_at = NOW() WHERE order_id = :order_id AND type = 'laboratoire'";

      $stmt = $this->db->prepare($sql);
      $stmt->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);

      $result = $stmt->execute();

      $this->db->commit();

      return ['status' => 'success', 'message' => 'Exam updated successfully'];
    } catch (Exception $e) {
      $this->db->rollBack();
      return ['status' => 'error', 'message' => $e->getMessage()];
    }
  }

  public function getConsumOrders($client_id, $date = null, $service = null)
  {
    $sql = "SELECT o.item, o.quantity, o.order_id, o.unityp, (o.quantity * o.unityp) AS tot, c.name_consommable, o.insured FROM orders o JOIN consommables c ON o.item = c.id WHERE o.type = 'consommable'  AND o.client_id = :client_id AND o.deleted = 0";

    if ($date) {
      $sql .= " AND o.date = :date";
    }

    // if ($service) {
    //   $sql .= " AND o.service = :service";
    // }

    $sql .= " LIMIT 15";

    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

    if ($date) {
      $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    }

    // if ($service) {
    //   $stmt->bindParam(':service', $service, PDO::PARAM_STR);
    // }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // update consum
  public function updateConsums($data)
  {
    if (empty($data['order_id'])) {
      http_response_code(400);
      echo json_encode(["message" => "order_id is required"]);
      return;
    }

    $this->db->beginTransaction();

    try {
      $fetchSql = "SELECT item, quantity FROM orders WHERE order_id = :order_id AND type = 'consommable' AND deleted = 0 LIMIT 15";
      $fetchStmt = $this->db->prepare($fetchSql);
      $fetchStmt->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);
      $fetchStmt->execute();
      $order = $fetchStmt->fetch(PDO::FETCH_ASSOC);

      if (!$order) {
        http_response_code(404);
        echo json_encode(["message" => "Order not found or already updated"]);
        return;
      }

      $itemId = $order['item'];
      $quantity = (int) $order['quantity'];

      $updateStockSql = "UPDATE consommables SET qtty = qtty + :qty WHERE id = :item";
      $updateStockStmt = $this->db->prepare($updateStockSql);
      $updateStockStmt->bindParam(':qty', $quantity, PDO::PARAM_INT);
      $updateStockStmt->bindParam(':item', $itemId, PDO::PARAM_INT);
      $updateStockStmt->execute();

      $deleteSql = "UPDATE orders SET deleted = 1, deleted_at = NOW() WHERE order_id = :order_id AND type = 'consommable'";
      $deleteStmt = $this->db->prepare($deleteSql);
      $deleteStmt->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);
      $deleteStmt->execute();

      $this->db->commit();

      return ['status' => 'success', 'message' => 'Consommable deleted and stock updated.'];
    } catch (Exception $e) {
      $this->db->rollBack();
      http_response_code(500);
      echo json_encode(["message" => "Error: " . $e->getMessage()]);
      return;
    }
  }

  public function getActsMedOrders($client_id, $date = null, $service = null)
  {
    $sql = "SELECT o.item, o.quantity, o.order_id, o.unityp, (o.quantity * o.unityp) AS tot, a.act
            FROM orders o JOIN acts a ON o.item = a.act_id WHERE o.type = 'soins' AND o.client_id = :client_id
              AND o.deleted = 0";

    if ($date) {
      $sql .= " AND o.date = :date";
    }

    // if ($service) {
    //   $sql .= " AND o.service = :service";
    // }

    $sql .= " LIMIT 15";

    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

    if ($date) {
      $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    }

    // if ($service) {
    //   $stmt->bindParam(':service', $service, PDO::PARAM_STR);
    // }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // update acts
  public function updateActs($data)
  {
    if (empty($data['order_id'])) {
      // Return an error if order_id is empty
      http_response_code(400);
      echo json_encode(["message" => "order_id is required"]);
      return;
    }

    $this->db->beginTransaction();

    try {
      $sqlCheck = "SELECT order_id FROM orders WHERE order_id = :order_id AND type = 'soins' AND deleted = 0  LIMIT 15";
      $stmtCheck = $this->db->prepare($sqlCheck);
      $stmtCheck->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);
      $stmtCheck->execute();

      if ($stmtCheck->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(["message" => "Order not found or already deleted"]);
        return;
      }

      $sql = "UPDATE orders SET deleted = 1, deleted_at = NOW() WHERE order_id = :order_id AND type = 'soins'";
      $stmt = $this->db->prepare($sql);
      $stmt->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);

      $result = $stmt->execute();

      if ($result) {
        $this->db->commit();
        return ['status' => 'success', 'message' => 'Acts updated successfully'];
      } else {
        $this->db->rollBack();
        http_response_code(500);
        return ['status' => 'error', 'message' => 'Failed to update the act'];
      }
    } catch (Exception $e) {
      $this->db->rollBack();
      http_response_code(500);
      echo json_encode(["message" => "Error: " . $e->getMessage()]);
      return;
    }
  }

  public function deleteOrder($order_id)
  {
    $sql = "DELETE FROM orders WHERE id = :order_id";
    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
    return $stmt->execute();
  }

  //update order all fields
  public function updateOrder($data)
  {
    $sql = "UPDATE orders SET client_id = :client_id, item = :item, type = :type, quantity = :quantity, unityp = :unityp, service = :service, period = :period, time = :time, date = :date, status = :status, insured = :insured, user = :user WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':id', $data['id'], PDO::PARAM_INT); //1
    $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT); //2
    $stmt->bindParam(':item', $data['item'], PDO::PARAM_STR); //3
    $stmt->bindParam(':type', $data['type'], PDO::PARAM_STR); //4
    $stmt->bindParam(':quantity', $data['quantity'], PDO::PARAM_INT); //5
    $stmt->bindParam(':service', $data['service'], PDO::PARAM_STR); //6
    //time is now
    $stmt->bindParam(':time', date('Y-m-d H:i:s'), PDO::PARAM_STR); //7
    $stmt->bindParam(':unityp', $data['unityp'], PDO::PARAM_STR); //8
    $stmt->bindParam(':period', $data['period'], PDO::PARAM_STR);  //9
    $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR); //10
    $stmt->bindParam(':status', $data['status'], PDO::PARAM_STR); //11
    $stmt->bindParam(':insured', $data['insured'], PDO::PARAM_STR); //12
    $stmt->bindParam(':user', $data['user'], PDO::PARAM_STR); //13

    return $stmt->execute();
  }

  public function getHospitalOrders($client_id, $date = null, $service = null)
  {
    $sql = "SELECT o.item, o.quantity, o.order_id, o.unityp, (o.quantity * o.unityp) AS tot, a.act
            FROM orders o JOIN acts a ON o.item = a.act_id LEFT JOIN hospitals h ON o.order_id = h.order_id
            WHERE o.type = 'hospitalisation' AND o.client_id = :client_id AND o.deleted = 0";

    if ($date) {
      $sql .= " AND o.date = :date";
    }

    // if ($service) {
    //   $sql .= " AND o.service = :service";
    // }

    $sql .= " LIMIT 15";

    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

    if ($date) {
      $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    }

    // if ($service) {
    //   $stmt->bindParam(':service', $service, PDO::PARAM_STR);
    // }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // update hosp
  public function updateHosp($data)
  {
    if (empty($data['order_id'])) {
      http_response_code(400);
      echo json_encode(["message" => "order_id is required"]);
      return;
    }

    try {
      $this->db->beginTransaction();

      $sqlCheck = "SELECT order_id FROM orders 
                     WHERE order_id = :order_id 
                     AND type = 'hospitalisation' 
                     AND deleted = 0 
                     LIMIT 1";

      $stmtCheck = $this->db->prepare($sqlCheck);
      $stmtCheck->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);
      $stmtCheck->execute();

      if ($stmtCheck->rowCount() == 0) {
        $this->db->rollBack();
        http_response_code(404);
        echo json_encode(["message" => "Order not found or already deleted"]);
        return;
      }

      $sql = "UPDATE orders 
                SET deleted = 1, deleted_at = NOW() 
                WHERE order_id = :order_id 
                AND type = 'hospitalisation'";

      $stmt = $this->db->prepare($sql);
      $stmt->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);
      $result = $stmt->execute();

      if (!$result) {
        $error = $stmt->errorInfo();
        $this->db->rollBack();
        http_response_code(500);
        echo json_encode([
          "message" => "Failed to update order",
          "sql_error" => $error
        ]);
        return;
      }


      $this->db->commit();
      echo json_encode(["status" => "success", "message" => "Hosp updated successfully"]);
      return;
    } catch (Exception $e) {
      if ($this->db->inTransaction()) {
        $this->db->rollBack();
      }
      http_response_code(500);
      echo json_encode(["message" => "Error: " . $e->getMessage()]);
      return;
    }
  }


  public function getAmbOrders($client_id, $date = null, $service = null)
  {
    $sql = "SELECT o.item, o.quantity, o.order_id, o.unityp, (o.quantity * o.unityp) AS tot, a.act FROM orders o JOIN acts a ON o.item = a.act_id  WHERE o.type = 'ambulance' AND o.client_id = :client_id AND o.deleted = 0";

    if ($date) {
      $sql .= " AND o.date = :date";
    }

    // if ($service) {
    //   $sql .= " AND o.service = :service";
    // }

    $sql .= " LIMIT 15";

    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

    if ($date) {
      $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    }

    // if ($service) {
    //   $stmt->bindParam(':service', $service, PDO::PARAM_STR);
    // }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }


  public function updateAmb($data)
  {
    if (empty($data['order_id'])) {
      // Return an error if order_id is empty
      http_response_code(400);
      echo json_encode(["message" => "order_id is required"]);
      return;
    }

    $this->db->beginTransaction();

    try {
      $sqlCheck = "SELECT order_id FROM orders WHERE order_id = :order_id AND type = 'ambulance' AND deleted = 0";
      $stmtCheck = $this->db->prepare($sqlCheck);
      $stmtCheck->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);
      $stmtCheck->execute();

      // If no such order exists, return an error
      if ($stmtCheck->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(["message" => "Order not found or already updated"]);
        return;
      }

      // Perform the soft delete
      $sql = "UPDATE orders SET deleted = 1, deleted_at = NOW() WHERE order_id = :order_id AND type = 'ambulance'";
      $stmt = $this->db->prepare($sql);
      $stmt->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT);

      $result = $stmt->execute();

      if ($result) {
        $this->db->commit();
        return ['status' => 'success', 'message' => 'ambulance updated successfully'];
      } else {
        $this->db->rollBack();
        http_response_code(500);
        return ['status' => 'error', 'message' => 'Failed to update the act'];
      }
    } catch (Exception $e) {
      $this->db->rollBack();
      http_response_code(500);
      echo json_encode(["message" => "Error: " . $e->getMessage()]);
      return;
    }
  }
}
