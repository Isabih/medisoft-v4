<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>General Information of Pregnant Woman</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">

<div class="container">
  <div class="card shadow-sm">
    <div class="card-header bg-secondary text-white">
      <h5 class="mb-0">General Information of Pregnant Woman</h5>
    </div>

    <div class="card-body">
      <form class="row g-3">

        <!-- Surgical history or cervical trauma or cerclage -->
        <div class="col-md-6">
          <label class="form-label">Surgical history / cervical trauma / cerclage</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- History of gynecological problem -->
        <div class="col-md-6">
          <label class="form-label">History of gynecological problem</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Currently taking medicines -->
        <div class="col-md-6">
          <label for="takingMeds" class="form-label">Is she currently taking medicines?</label>
          <select id="takingMeds" class="form-select" onchange="toggleSection('takingMeds','specifyMeds')" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Specify medicines -->
        <div class="col-md-6" id="specifyMeds" style="display:none;">
          <label class="form-label">Specify medicines</label>
          <select class="form-select">
            <option value="">Select medication...</option>
            <!-- Dynamically loaded medication list -->
          </select>
        </div>

        <!-- History of Diabetes -->
        <div class="col-md-6">
          <label class="form-label">History of Diabetes</label>
          <select id="hasDiabetes" class="form-select" onchange="toggleSection('hasDiabetes','diabetesMedication')" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Diabetes medication -->
        <div class="col-md-6" id="diabetesMedication" style="display:none;">
          <label class="form-label">Specify diabetes medication</label>
          <select class="form-select">
            <option value="">Select medication...</option>
            <!-- Dynamic medication list -->
          </select>
        </div>

        <!-- Lung disease history -->
        <div class="col-md-6">
          <label class="form-label">Lung disease history</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Hypertension -->
        <div class="col-md-6">
          <label for="hypertension" class="form-label">History of Hypertension</label>
          <select id="hypertension" class="form-select" onchange="toggleSection('hypertension','hypertensionMedication')" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Hypertension medication -->
        <div class="col-md-6" id="hypertensionMedication" style="display:none;">
          <label class="form-label">Specify hypertension medication</label>
          <select class="form-select">
            <option value="">Select medication...</option>
            <!-- Dynamic medication list -->
          </select>
        </div>

        <!-- Mental illness -->
        <div class="col-md-6">
          <label class="form-label">Mental illness</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Kidney problems -->
        <div class="col-md-6">
          <label class="form-label">History of kidney problems</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Heart disease -->
        <div class="col-md-6">
          <label for="heartDisease" class="form-label">History of heart disease</label>
          <select id="heartDisease" class="form-select" onchange="toggleSection('heartDisease','heartDiseaseType')" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Specify type of heart disease -->
        <div class="col-md-6" id="heartDiseaseType" style="display:none;">
          <label class="form-label">Specify the type of heart disease</label>
          <select class="form-select" onchange="toggleSection('heartDiseaseType','heartMeds')">
            <option value="">Select type...</option>
            <option>Rheumatic Heart Disease</option>
            <option>Ischemic Heart Disease</option>
            <option>Cardiomyopathy</option>
            <option>Congenital Heart Disease</option>
            <option>Others</option>
          </select>
        </div>

        <!-- Specify heart disease medication -->
        <div class="col-md-6" id="heartMeds" style="display:none;">
          <label class="form-label">Specify heart disease medication</label>
          <select class="form-select">
            <option value="">Select medication...</option>
            <!-- Dynamic medication list -->
          </select>
        </div>

        <!-- Allergies -->
        <div class="col-md-6">
          <label for="allergies" class="form-label">Any medical allergies</label>
          <select id="allergies" class="form-select" onchange="toggleSection('allergies','allergyDetails')" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Specify allergies -->
        <div class="col-md-6" id="allergyDetails" style="display:none;">
          <label class="form-label">Specify Allergies</label>
          <select class="form-select">
            <option value="">Select allergy...</option>
            <!-- Dynamic allergy list -->
          </select>
        </div>

        <!-- Alcohol -->
        <div class="col-md-6">
          <label class="form-label">Does she take alcohol?</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Tobacco -->
        <div class="col-md-6">
          <label class="form-label">Does she take tobacco?</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- HIV Test -->
        <div class="col-md-6">
          <label class="form-label">HIV Test Result</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>Negative</option>
            <option>Positive</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- TORCH Screening -->
        <div class="col-md-6">
          <label class="form-label">TORCH Screening Result</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>Negative</option>
            <option>Positive</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- STI Screening -->
        <div class="col-md-6">
          <label class="form-label">STI Screening Result</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>Negative</option>
            <option>Positive</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Submit -->
        <div class="col-12 text-end mt-3">
          <button type="submit" class="btn btn-secondary px-4">Save</button>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
  // Toggle visibility for conditional fields
  function toggleSection(triggerId, targetId) {
    const trigger = document.getElementById(triggerId);
    const target = document.getElementById(targetId);
    if (!trigger || !target) return;

    // For dropdowns: show if "Yes" selected
    target.style.display = trigger.value === "Yes" ? "block" : "none";
  }
</script>

</body>
</html>
