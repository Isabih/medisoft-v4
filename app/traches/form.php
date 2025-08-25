<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register Patient</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="container mt-4">

  <h2 class="mb-4">Register Patient</h2>

  <form id="patientForm" class="row g-3">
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
      <input type="text" name="insurance_id" class="form-control">
    </div>
    <div class="col-md-4">
      <label class="form-label">Num Affil</label>
      <input type="text" name="insu_client_id" class="form-control">
    </div>
    <div class="col-md-4">
      <label class="form-label">Service</label>
      <input type="text" name="service_id" class="form-control">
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

  <script>
    document.getElementById("patientForm").addEventListener("submit", function(event) {
      event.preventDefault();
      let formData = new FormData(this);
      let jsonData = {};
      formData.forEach((value, key) => {
        jsonData[key] = value
      });

      fetch("../api/register_patient.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/json"
          },
          body: JSON.stringify(jsonData)
        })
        .then(response => response.json())
        .then(data => {
          alert(data.message);
        })
        .catch(error => console.error("Error:", error));
    });
  </script>

</body>

</html>