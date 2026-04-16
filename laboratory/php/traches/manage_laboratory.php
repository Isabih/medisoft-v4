<?php


function examin($code, $date, $service)
{
  if (empty($date)) {
    $date = date("Y-m-d");
  }

  $db = new Database();
  $pdo = $db->connect();

  $lab = 0;
  $lab_not = 0;
  $i = 0;

  // ----------------------------------------
  // 1. Check if client has NFS (item 156)
  // ----------------------------------------
  $checkNFS = $pdo->prepare("SELECT 1 FROM orders 
        WHERE client_id = ? 
          AND date = ? 
          AND item = 156 
          AND deleted = 0
        LIMIT 1
    ");
  $checkNFS->execute([$code, $date]);
  $hasNFS = $checkNFS->fetchColumn() ? true : false;


  // ----------------------------------------
  // 2. Main ACTS + ORDERS query
  // ----------------------------------------
  $sql = "
(
    SELECT 
        acts.act,
        acts.act_id,
        acts.unit_label,
        acts.less_unit,
        acts.great_unit,
        orders.unityp,
        orders.user,
        orders.item,
        orders.time,
        orders.insured
    FROM acts
    JOIN orders ON acts.act_id = orders.item
    WHERE orders.client_id = :code
      AND orders.date = :date
      AND orders.type = 'laboratoire'
      AND orders.deleted = 0
      AND orders.item NOT IN (234)
)
";

  if ($hasNFS) {
    $sql .= "
    UNION ALL
    (
        SELECT 
            acts.act,
            acts.act_id,
            acts.unit_label,
            acts.less_unit,
            acts.great_unit,
            acts.ta AS unityp,
            0 AS user,
            acts.act_id AS item,
            CAST(NULL AS DATETIME) AS time,
            0 AS insured
        FROM acts
        WHERE acts.act_id BETWEEN 184 AND 199
    )
    ";
  }

  $sql .= " ORDER BY time ASC";

$stmt = $pdo->prepare($sql);
if(!$stmt->execute([":code"=>$code,":date"=>$date])){
    print_r($stmt->errorInfo());
    die;
}


  // ----------------------------------------
  // 3. Loop results
  // ----------------------------------------
  while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

    if ($row['insured'] == 1) {
      $lab += $row['unityp'];
    } else {
      $lab_not += $row['unityp'];
    }

    $acts = $row['act_id'];
    $items = $row['item'];

    // ---------------------------------------------------
    // 4. Get nurse name
    // ---------------------------------------------------
    $nurse = "";
    if (!empty($row['user'])) {
      $stmtUser = $pdo->prepare("SELECT fullname FROM users WHERE id = ?");
      $stmtUser->execute([$row['user']]);
      $u = $stmtUser->fetch(PDO::FETCH_ASSOC);
      if ($u) {
        $nurse = $u['fullname'];
      }
    }

    // ---------------------------------------------------
    // 5. Check if lab_results already exists
    // ---------------------------------------------------
    $stmtLab = $pdo->prepare("
            SELECT id FROM lab_results 
            WHERE client_id = ? 
              AND exam_id = ? 
              AND date = ?
        ");
    $stmtLab->execute([$code, $acts, $date]);
    $exists = $stmtLab->rowCount() > 0;

    // ---------------------------------------------------
    // 6. Render UI
    // ---------------------------------------------------
    $i++;
    $color = ($i % 2 == 0) ? "#D9FFD9" : "#FFF";

    normal_input($row, $color, $code, $date, $service, $nurse, $i, $items);
  }
}
