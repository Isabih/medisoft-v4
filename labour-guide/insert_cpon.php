<?php
require __DIR__ . '/../api_auth_guard.php';
require __DIR__ . '/../link2.php';
$db = new Database();
$conn = $db->connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $section = $_POST['section'] ?? '';
  $complaint = $_POST['complaint'] ?? '';
  $cpon1 = $_POST['cpon1'] ?? '';
  $cpon2 = $_POST['cpon2'] ?? '';
  $cpon3 = $_POST['cpon3'] ?? '';
  $cpon4 = $_POST['cpon4'] ?? '';
  $comments = $_POST['comments'] ?? '';

  try {
    $sql = "INSERT INTO maternity_cpon (section, complaint, cpon1, cpon2, cpon3, cpon4, comments)
                VALUES (:section, :complaint, :cpon1, :cpon2, :cpon3, :cpon4, :comments)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
      ':section' => $section,
      ':complaint' => $complaint,
      ':cpon1' => $cpon1,
      ':cpon2' => $cpon2,
      ':cpon3' => $cpon3,
      ':cpon4' => $cpon4,
      ':comments' => $comments
    ]);
    echo "success";
  } catch (PDOException $e) {
    echo "error: " . $e->getMessage();
  }
}
