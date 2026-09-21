<?php
// delete_entry.php
require __DIR__ . '/../api_auth_guard.php';
require __DIR__ . '/../link2.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
  if ($id > 0) {
    $db = (new Database())->connect();
    $stmt = $db->prepare("DELETE FROM labour_care_entries WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $_SESSION['flash'] = ['type'=>'success','msg'=>'Entry deleted.'];
  }
} catch (Throwable $e) {
  $_SESSION['flash'] = ['type'=>'danger','msg'=>'Delete failed: '.$e->getMessage()];
}

header('Location: index.php');
