<?php
// Database connection
$conn = new mysqli("localhost", "root", "raymond1", "gihogwenew");

if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// Fetch options for dropdowns
$services = $conn->query("SELECT id, service FROM services");
$insurances = $conn->query("SELECT id, insurance FROM insurances");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  // Retrieve and sanitize user inputs
  $beneficiary = htmlspecialchars($_POST["beneficiary"]);
  $nida = htmlspecialchars($_POST["nida"]);
  $age = htmlspecialchars($_POST["age"]);
  $sex = (int) $_POST["sex"];
  $tel = htmlspecialchars($_POST["tel"]);
  $district = (int) $_POST["district"];
  $sector = (int) $_POST["sector"];
  $cellule = (int) $_POST["cellule"];
  $village = (int) $_POST["village"];
  $insurance_id = (int) $_POST["insurance_id"];
  $service_id = (int) $_POST["service_id"];
  $insu_client_id = htmlspecialchars($_POST["insu_client_id"]);
  $prisoner = (int) $_POST["prisoner"];
  $disability = (int) $_POST["disability"];
  $user_id = 1; // Replace with logged-in user ID
  $section = 23;
  $conn->begin_transaction();

  try {

    // Insert into insurance_patients
    $stmt = $conn->prepare("INSERT INTO insurance_patients (num_affiliation, insu_id,  created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
    $stmt->bind_param("si", $insu_client_id, $insurance_id);
    $stmt->execute();
    $insurance_patient_id = $stmt->insert_id;

    // Insert into patients
    $stmt = $conn->prepare("INSERT INTO patients (nida, insurance_code, famille, chef, beneficiary, age, sex, tel, section, created_at, updated_at, user_id, insurance_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?)");
    $stmt->bind_param("sssssisiiii", $nida, $nida,$nida, $beneficiary, $beneficiary, $age, $sex, $tel, $section, $user_id, $insurance_patient_id);
    $stmt->execute();
    $patient_id = $stmt->insert_id;

    // Insert into clientts
    $stmt = $conn->prepare("INSERT INTO clientts (patient_id, service_id, district, sector, cellule, village, time, prisoner, disability, user_id) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?)");
    $stmt->bind_param("iiiiiiiii", $patient_id, $service_id, $district, $sector, $cellule, $village, $prisoner, $disability, $user_id);
    $stmt->execute();

    $conn->commit();
    echo "<div class='alert alert-success'>Data successfully inserted!</div>";
  } catch (Exception $e) {
    $conn->rollback();
    echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
  }

  // $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Insert Patient Data</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="container mt-4">
<select id="visibilitySelect" onchange="toggleElements()">
    <option value="show135">Show 1, 3, 5 & Hide 2, 4</option>
    <option value="show24">Show 2, 4 & Hide 1, 3, 5</option>
    <option value="showAll">Show All</option>
</select>

<div id="element1">Element 1</div>
<div id="element2">Element 2</div>
<div id="element3">Element 3</div>
<div id="element4">Element 4</div>
<div id="element5">Element 5</div>

<script>
function toggleElements() {
    let selectValue = document.getElementById("visibilitySelect").value;

    // Define element groups
    let group135 = ["element1", "element3", "element5"];
    let group24 = ["element2", "element4"];

    if (selectValue === "show135") {
        group135.forEach(id => document.getElementById(id).style.display = "block");
        group24.forEach(id => document.getElementById(id).style.display = "none");
    } 
    else if (selectValue === "show24") {
        group24.forEach(id => document.getElementById(id).style.display = "block");
        group135.forEach(id => document.getElementById(id).style.display = "none");
    } 
    else if (selectValue === "showAll") {
        [...group135, ...group24].forEach(id => document.getElementById(id).style.display = "block");
    }
}
</script>


  <h2 class="mb-4">Register Patient</h2>

  <form method="POST" class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Beneficiary Name</label>
      <input type="text" name="beneficiary" class="form-control" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">NIDA</label>
      <input type="text" name="nida" class="form-control" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Age</label>
      <input type="text" name="age" class="form-control" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Sex</label>
      <select name="sex" class="form-control">
        <option value="1">Male</option>
        <option value="2">Female</option>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Phone</label>
      <input type="text" name="tel" class="form-control">
    </div>
    <div class="col-md-4">
      <label class="form-label">Insurance</label>
      <select name="insurance_id" class="form-control">
        <?php while ($row = $insurances->fetch_assoc()): ?>
          <option value="<?= $row['id']; ?>"><?= $row['insurance']; ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Num affil</label>
      <input type="text" name="insu_client_id" class="form-control">
    </div>
    <div class="col-md-4">
      <label class="form-label">Service</label>
      <select name="service_id" class="form-control">
        <?php while ($row = $services->fetch_assoc()): ?>
          <option value="<?= $row['id']; ?>"><?= $row['service']; ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">District</label>
      <input type="number" name="district" class="form-control">
    </div>
    <div class="col-md-6">
      <label class="form-label">Sector</label>
      <input type="number" name="sector" class="form-control">
    </div>
    <div class="col-md-6">
      <label class="form-label">Cellule</label>
      <input type="number" name="cellule" class="form-control">
    </div>
    <div class="col-md-6">
      <label class="form-label">Village</label>
      <input type="number" name="village" class="form-control">
    </div>
    <div class="col-md-6">
      <label class="form-label">Prisoner</label>
      <select name="prisoner" class="form-control">
        <option value="0">No</option>
        <option value="1">Yes</option>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Disability</label>
      <select name="disability" class="form-control">
        <option value="0">No</option>
        <option value="1">Yes</option>
      </select>
    </div>
    <div class="col-12">
      <button type="submit" class="btn btn-primary">Submit</button>
    </div>
  </form>

</body>

</html>