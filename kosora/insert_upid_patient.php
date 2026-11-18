<?php
include_once __DIR__ . '/../link2.php';
$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $upid = $_POST["upid"];
  $document_type = $_POST["document_type"] ?? "NIDA";
  $document_number = $_POST["document_number"];
  $patient_id = $_POST["patient_id"];
  $client_id = $_POST["client_id"];
  $status = $_POST["status"] ?? 0;

  if ($upid && $document_number && $patient_id && $client_id) {
    $db = new Database();
    $conn = $db->connect();

    $stmt = $conn->prepare("
            INSERT INTO upid_patients 
            (upid_id, upid, document_type, document_number, patient_id, client_id, status, created_at, updated_at)
            VALUES (NULL, :upid, :document_type, :document_number, :patient_id, :client_id, :status, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");

    try {
      $stmt->execute([
        ':upid' => $upid,
        ':document_type' => $document_type,
        ':document_number' => $document_number,
        ':patient_id' => $patient_id,
        ':client_id' => $client_id,
        ':status' => $status,
      ]);
      $message = "<div class='alert alert-success'>✅ UPID Patient inserted successfully.</div>";
    } catch (PDOException $e) {
      $message = "<div class='alert alert-danger'>❌ Database Error: " . $e->getMessage() . "</div>";
    }
  } else {
    $message = "<div class='alert alert-warning'>⚠️ Please fill in all required fields.</div>";
  }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_category"])) {
  $insurance_patient_id = $_POST["insurance_patient_id"] ?? null;
  $new_insurance_id = $_POST["new_insurance_id"] ?? null;

  if ($insurance_patient_id && $new_insurance_id) {
    $db = new Database();
    $conn = $db->connect();

    $stmt = $conn->prepare("UPDATE patients SET insurance_id = :insurance_id WHERE patient_id = :patient_id");

    try {
      $stmt->execute([
        ':insurance_id' => $new_insurance_id,
        ':patient_id' => $insurance_patient_id
      ]);
      $message .= "<div class='alert alert-info mt-4'>✅ Patient's insurance updated successfully.</div>";
    } catch (PDOException $e) {
      $message .= "<div class='alert alert-danger mt-4'>❌ Error updating category: " . $e->getMessage() . "</div>";
    }
  } else {
    $message .= "<div class='alert alert-warning mt-4'>⚠️ Please provide both Patient ID and Insurance ID.</div>";
  }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Insert UPID Patient</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- jQuery for live search -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <!-- Your custom script that uses $ goes here, after jQuery -->
  <script>
    $(document).ready(function() {
      $("#nida_search").on("input", function() {
        let query = $(this).val();
        if (query.length >= 5) {
          $.get("search_patients.php", {
            q: query
          }, function(data) {
            $("#nida_results").html(data).show();
          });
        } else {
          $("#nida_results").hide();
        }
      });

      $(document).on("click", ".nida-result", function() {
        let patientId = $(this).data("patient");
        let nida = $(this).data("nida");

        $("#document_number").val(nida);
        $("#patient_id").val(patientId);
        $("#client_id").val(patientId);

        $("#nida_search").val(nida);
        $("#nida_results").hide();
      });

      $(document).click(function(e) {
        if (!$(e.target).closest("#nida_search, #nida_results").length) {
          $("#nida_results").hide();
        }
      });
    });
  </script>
</head>


<body class="container py-5">
  <h2 class="mb-4">Insert New UPID Patient</h2>

  <?= $message ?>

  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Search NIDA</label>
      <input type="text" id="nida_search" class="form-control" placeholder="Start typing NIDA..." autocomplete="off">
      <div id="nida_results" class="list-group position-absolute w-50 z-3"></div>
    </div>

    <div class="mb-3">
      <label class="form-label">UPID</label>
      <input type="text" name="upid" class="form-control" required>
    </div>

    <input type="hidden" name="document_type" value="NIDA">
    <input type="hidden" name="status" value="0">

    <div class="mb-3">
      <label class="form-label">Document Number (NIDA)</label>
      <input type="text" name="document_number" id="document_number" class="form-control" readonly required>
    </div>

    <div class="mb-3">
      <label class="form-label">Patient ID</label>
      <input type="number" name="patient_id" id="patient_id" class="form-control" readonly required>
    </div>

    <div class="mb-3">
      <label class="form-label">Client ID</label>
      <input type="number" name="client_id" id="client_id" class="form-control" readonly required>
    </div>

    <button type="submit" class="btn btn-primary">Insert</button>
  </form>

  <hr class="my-5">
  <h3>🔄 Update Category (Insurance)</h3>
  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Patient ID</label>
      <input type="number" name="insurance_patient_id" class="form-control" placeholder="Enter patient ID" required>
    </div>

    <div class="mb-3">
      <label class="form-label">New Insurance ID</label>
      <input type="number" name="new_insurance_id" class="form-control" placeholder="Enter new insurance ID" required>
    </div>

    <button type="submit" name="update_category" class="btn btn-warning">Update Category</button>
  </form>

</body>

</html>