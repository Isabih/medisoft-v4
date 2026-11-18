<?php
require __DIR__ . '/../api_auth_guard.php';
require __DIR__ . '/../link2.php';
$db = new Database();
$conn = $db->connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $pid = $_POST['client_id'] ?? '';
  $id = $_POST['id'] ?? '';
  $section = $_POST['section'] ?? '';
  $complaint = $_POST['complaint'] ?? '';
  $cpon1 = $_POST['cpon1'] ?? '';
  $cpon2 = $_POST['cpon2'] ?? '';
  $cpon3 = $_POST['cpon3'] ?? '';
  $cpon4 = $_POST['cpon4'] ?? '';
  $comments = $_POST['comments'] ?? '';
  $uid = $_POST['user_id'] ?? '';

  try {
    if ($id === '' || $id === 'null') {
      // INSERT new record
      $sql = "INSERT INTO maternity_cpon (patient_id,section, complaint, cpon1, cpon2, cpon3, cpon4, comments,user_id)
      VALUES (:patient_id,:section, :complaint, :cpon1, :cpon2, :cpon3, :cpon4, :comments, :user_id)";
      $stmt = $conn->prepare($sql);
      $stmt->execute([
        ':patient_id' => $pid,
        ':section' => $section,
        ':complaint' => $complaint,
        ':cpon1' => $cpon1,
        ':cpon2' => $cpon2,
        ':cpon3' => $cpon3,
        ':cpon4' => $cpon4,
        ':comments' => $comments,
        ':user_id' => $uid
      ]);
      echo $conn->lastInsertId(); // return new ID
    } else {
      // UPDATE existing record
      $sql = "UPDATE maternity_cpon SET
      complaint = :complaint,
      cpon1 = :cpon1,
      cpon2 = :cpon2,
      cpon3 = :cpon3,
      cpon4 = :cpon4,
      comments = :comments
      WHERE id = :id";
      $stmt = $conn->prepare($sql);
      $stmt->execute([
        ':complaint' => $complaint,
        ':cpon1' => $cpon1,
        ':cpon2' => $cpon2,
        ':cpon3' => $cpon3,
        ':cpon4' => $cpon4,
        ':comments' => $comments,
        ':id' => $id
      ]);
      echo $id; // return same ID
    }
  } catch (PDOException $e) {
    echo "error: " . $e->getMessage();
  }
}
