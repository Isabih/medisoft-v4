<?php
require_once '../link2.php';

$db = new Database();
$conn = $db->connect();

$clientId = '';
$nextMois = 0;
$canInsert = false;
$message = '';
$comment = '';
$inserted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $clientId = (int)$_POST['client_id'];
  $comment = $_POST['comment'] ?? '';

  // Get last mois
  $stmt = $conn->prepare("SELECT mois, date FROM ncds WHERE client_id = :client_id AND mois != 99 ORDER BY mois DESC LIMIT 1");
  $stmt->execute([':client_id' => $clientId]);
  $last = $stmt->fetch(PDO::FETCH_ASSOC);

  $now = new DateTime();

  if ($last) {
    $lastMois = (int)$last['mois'];
    $lastDate = new DateTime($last['date']);
    $interval = $lastDate->diff($now)->days;
    $nextMois = $lastMois + 1;

    if ($interval < 30) {
      $message .= "⏳ Only $interval days passed since last insert. Need " . (30 - $interval) . " more.<br>";
    } else {
      $canInsert = true;
    }
  } else {
    $nextMois = 0;
    $canInsert = true;
  }

  // Check for skipped mois
  $stmt = $conn->prepare("SELECT COUNT(*) as count FROM ncds WHERE client_id = :client_id AND mois != 9999");
  $stmt->execute([':client_id' => $clientId]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);

  if ((int)$row['count'] != $nextMois) {
    $message .= "⚠️ Mois skipped! Expected $nextMois, found {$row['count']}.<br>";
    $canInsert = false;
  }

  // Final insert
  if ($canInsert) {
    $stmt = $conn->prepare("INSERT INTO ncds (client_id, mois, comment) VALUES (:client_id, :mois, :comment)");
    $stmt->execute([
      ':client_id' => $clientId,
      ':mois' => $nextMois,
      ':comment' => $comment
    ]);
    $inserted = true;
  }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Mois Entry Form</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light py-5">
  <div class="container">
    <div class="card shadow rounded-4">
      <div class="card-body">
        <h3 class="card-title mb-4">Insert New Mois Entry</h3>

        <?php if ($inserted): ?>
          <div class="alert alert-success">✅ Mois <?= $nextMois ?> inserted for client <?= htmlspecialchars($clientId) ?>.</div>
        <?php elseif (!empty($message)): ?>
          <div class="alert alert-warning"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST">
          <div class="mb-3">
            <label for="client_id" class="form-label">Client ID</label>
            <input type="number" class="form-control" name="client_id" id="client_id" required value="<?= htmlspecialchars($clientId) ?>">
          </div>

          <div class="mb-3">
            <label for="comment" class="form-label">Comment (optional)</label>
            <textarea class="form-control" name="comment" id="comment"><?= htmlspecialchars($comment) ?></textarea>
          </div>

          <?php if ($clientId !== ''): ?>
            <div class="mb-3">
              <label class="form-label">Next Mois</label>
              <input type="text" readonly class="form-control-plaintext fw-bold" value="<?= $nextMois ?>">
            </div>
          <?php endif; ?>

          <button type="submit" class="btn btn-primary" <?= $canInsert ? '' : 'disabled' ?>>
            <?= $canInsert ? "Insert Mois $nextMois" : 'Cannot Insert' ?>
          </button>
        </form>
      </div>
    </div>
  </div>
</body>

</html>