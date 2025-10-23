<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Information on Provider</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">

<div class="container">
  <div class="card shadow-sm">
    <div class="card-header bg-info text-white">
      <h5 class="mb-0">Information on Provider</h5>
    </div>
    <div class="card-body">
      <form class="row g-3">

        <!-- Healthcare Practitioner -->
        <div class="col-md-6">
          <label for="hcpID" class="form-label">Healthcare Practitioner (ID / Title)</label>
          <select id="hcpID" class="form-select" required>
            <option value="">Select Practitioner ID...</option>
            <!-- These options should be dynamically loaded based on logged-in user -->
          </select>
          <div class="form-text">Automatically populated based on logged-in user.</div>
        </div>

        <!-- Practitioner Name -->
        <div class="col-md-6">
          <label for="hcpName" class="form-label">Practitioner Name</label>
          <select id="hcpName" class="form-select" required>
            <option value="">Select Practitioner Name...</option>
            <!-- Dynamically populated -->
          </select>
          <div class="form-text">Automatically populated based on logged-in user.</div>
        </div>

        <!-- Catchment Area -->
        <div class="col-md-6">
          <label for="catchment" class="form-label">Catchment Area</label>
          <select id="catchment" class="form-select" required>
            <option value="">Select Catchment Area...</option>
            <option>Zone</option>
            <option>Hor Zone</option>
          </select>
        </div>

        <!-- Submit -->
        <div class="col-12 text-end mt-3">
          <button type="submit" class="btn btn-info text-white px-4">Save</button>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
  // Example: dynamically populate practitioner info based on logged-in user
  // Replace this with real backend data fetching (e.g., via API)
  document.addEventListener("DOMContentLoaded", () => {
    const practitionerSelect = document.getElementById("hcpID");
    const nameSelect = document.getElementById("hcpName");

    // Example placeholder logic
    const loggedInPractitioner = {
      id: "HCP-1023",
      title: "Midwife",
      name: "Alice Uwimana"
    };

    // Populate dropdowns
    practitionerSelect.innerHTML = `
      <option value="${loggedInPractitioner.id}">
        ${loggedInPractitioner.id} - ${loggedInPractitioner.title}
      </option>`;
      
    nameSelect.innerHTML = `
      <option value="${loggedInPractitioner.name}">
        ${loggedInPractitioner.name}
      </option>`;
  });
</script>

</body>
</html>
