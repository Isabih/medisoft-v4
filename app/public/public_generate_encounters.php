<?php
require_once  __DIR__ . '/../controllers/EncounterController.php';

$controller = new EncounterController();
$response = $controller->generateEncounters('2025-01-01');

?>
<!DOCTYPE html>
<html>

<head>
  <title>Generate Encounters</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f4f4f4;
      padding: 40px;
      text-align: center;
    }

    .box {
      background: #fff;
      padding: 30px;
      border-radius: 10px;
      display: inline-block;
      box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    .success {
      color: green;
    }

    .failure {
      color: red;
    }

    .info {
      color: #555;
    }

    button {
      margin-top: 20px;
      padding: 10px 20px;
      font-size: 16px;
      background: #4CAF50;
      border: none;
      color: white;
      border-radius: 5px;
      cursor: pointer;
    }

    button:hover {
      background: #45a049;
    }
  </style>
</head>

<body>
  <div class="box">
    <h2>Encounter Generation Result</h2>
    <p class="<?= $response['status'] ?>">
      <?= htmlspecialchars($response['message']) ?>
    </p>
    <form method="post">
      <button type="submit">Run Again</button>
    </form>
  </div>
</body>

</html>