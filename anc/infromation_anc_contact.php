<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ANC Contact Information</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light py-4">

<div class="container">
  <div class="card shadow-sm">
    <div class="card-header bg-info text-white">
      <h5 class="mb-0">Information on ANC Contacts</h5>
    </div>

    <div class="card-body">
      <form class="row g-3">

        <!-- Visit Type -->
        <div class="col-md-6">
          <label class="form-label">Visit Type</label>
          <select id="visitType" class="form-select" onchange="toggleHealthConcern()" required>
            <option value="">Choose...</option>
            <option>Routine ANC Checkup (Standard)</option>
            <option>Visit due to Health Concern (Non-standard)</option>
            <option>Continuing Care Visit (Non-Standard)</option>
          </select>
        </div>

        <!-- Health Concern Details -->
        <div class="col-md-6" id="healthConcernDetails" style="display:none;">
          <label class="form-label">Specify Health Concern Details</label>
          <input type="text" class="form-control" placeholder="Describe the health concern">
        </div>

        <!-- Visit -->
        <div class="col-md-6">
          <label class="form-label">Visit</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>First visit</option>
            <option>Second visit</option>
            <option>Third visit</option>
            <option>Fourth visit</option>
            <option>Fifth visit</option>
            <option>Sixth visit</option>
            <option>Seventh visit</option>
            <option>Eighth visit</option>
          </select>
        </div>

        <!-- Follow-up Date -->
        <div class="col-md-6">
          <label class="form-label">Follow-up Date</label>
          <input type="date" class="form-control" required>
        </div>

        <!-- Rendezvous -->
        <div class="col-md-6">
          <label class="form-label">Rendezvous</label>
          <input type="date" class="form-control">
        </div>

        <!-- Practitioner Info -->
        <div class="col-md-6">
          <label class="form-label">Healthcare Practitioner</label>
          <select class="form-select">
            <option>Dynamically populated based on logged-in user</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Practitioner Name</label>
          <select class="form-select">
            <option>Dynamically populated based on logged-in user</option>
          </select>
        </div>

        <!-- Risky Pregnancy -->
        <div class="col-md-6">
          <label class="form-label">Is the pregnancy considered risky?</label>
          <select class="form-select" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Consultation Type -->
        <div class="col-md-6">
          <label class="form-label">Consultation Type</label>
          <select class="form-select">
            <option value="">Choose...</option>
            <option>Consultation by nurse A1</option>
            <option>Consultation by nurse A2</option>
            <option>Consultation by midwife</option>
            <option>Consultation by clinician</option>
            <option>Consultation by doctor</option>
          </select>
        </div>

        <hr class="mt-4 mb-3">

        <h5 class="text-primary">Ultrasound & Pregnancy Details</h5>

        <!-- LMP -->
        <div class="col-md-6">
          <label class="form-label">LMP (Last Menstrual Period)</label>
          <input type="date" id="lmpDate" class="form-control" onchange="calculatePregnancyWeeks()" required>
        </div>

        <!-- EDD -->
        <div class="col-md-6">
          <label class="form-label">EDD (Estimated Date of Delivery)</label>
          <input type="date" id="eddDate" class="form-control" required>
        </div>

        <!-- Pregnancy Weeks -->
        <div class="col-md-6">
          <label class="form-label">Pregnancy Week(s)</label>
          <input type="number" id="pregWeeks" class="form-control" min="4" max="42" placeholder="Auto-calculated" readonly>
        </div>

        <!-- Ultrasound -->
        <div class="col-md-6">
          <label class="form-label">Ultrasound Performed?</label>
          <select id="ultrasound" class="form-select" onchange="toggleUltrasoundDetails()">
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
          </select>
        </div>

        <!-- Ultrasound Results -->
        <div class="col-12" id="ultrasoundDetails" style="display:none;">
          <label class="form-label">Ultrasound Results</label>
          <textarea class="form-control" rows="2" placeholder="Enter ultrasound findings"></textarea>
        </div>

        <!-- Pregnancy Location -->
        <div class="col-md-6">
          <label class="form-label">Pregnancy location</label>
          <select class="form-select">
            <option value="">Choose...</option>
            <option>Intrauterine</option>
            <option>Ectopic</option>
            <option>Not visualised</option>
          </select>
        </div>

        <!-- Estimated Fetal Weight -->
        <div class="col-md-6">
          <label class="form-label">Estimated Fetal Weight (g)</label>
          <input type="number" class="form-control" min="100" max="6000" placeholder="e.g., 2800">
        </div>

        <!-- Number of Fetuses -->
        <div class="col-md-6">
          <label class="form-label">Number of fetuses</label>
          <input type="number" class="form-control" min="1" max="5">
        </div>

        <!-- Fetal Presentation -->
        <div class="col-md-6">
          <label class="form-label">Fetal presentation</label>
          <select class="form-select">
            <option value="">Choose...</option>
            <option>Cephalic</option>
            <option>Breech</option>
            <option>Transverse</option>
            <option>Oblique</option>
          </select>
        </div>

        <!-- Placental Location -->
        <div class="col-md-6">
          <label class="form-label">Placental Location</label>
          <select class="form-select">
            <option value="">Choose...</option>
            <option>Fundal</option>
            <option>Anterior</option>
            <option>Posterior</option>
            <option>Low-Lying</option>
            <option>Placenta Previa</option>
          </select>
        </div>

        <!-- Crown Lump Length -->
        <div class="col-md-6">
          <label class="form-label">Crown lump length (cm)</label>
          <input type="number" class="form-control" min="1" max="20">
        </div>

        <!-- Amniotic Fluid Index -->
        <div class="col-md-6">
          <label class="form-label">Amniotic fluid Index (cm)</label>
          <input type="number" class="form-control" min="1" max="50">
        </div>

        <!-- Fetal Heart Activity -->
        <div class="col-md-6">
          <label class="form-label">Fetal heart activity</label>
          <select id="fhrStatus" class="form-select" onchange="toggleFHRDetails()">
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
          </select>
        </div>

        <!-- Specify FHR -->
        <div class="col-md-6" id="fhrDetails" style="display:none;">
          <label class="form-label">Specify FHR</label>
          <input type="text" class="form-control" placeholder="e.g., 140 bpm">
        </div>

        <!-- Estimated Gestational Age -->
        <div class="col-md-6">
          <label class="form-label">Estimated Gestational Age</label>
          <input type="text" class="form-control" placeholder="e.g., 32 weeks + 3 days">
        </div>

        <!-- Ultrasound EDD -->
        <div class="col-md-6">
          <label class="form-label">Ultrasound Due Date (EDD)</label>
          <input type="date" class="form-control">
        </div>

        <!-- Submit -->
        <div class="col-12 text-end mt-4">
          <button type="submit" class="btn btn-info text-white px-4">Save</button>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
  // Toggle health concern field
  function toggleHealthConcern() {
    const visitType = document.getElementById("visitType").value;
    document.getElementById("healthConcernDetails").style.display = 
      visitType === "Visit due to Health Concern (Non-standard)" ? "block" : "none";
  }

  // Toggle ultrasound details
  function toggleUltrasoundDetails() {
    const value = document.getElementById("ultrasound").value;
    document.getElementById("ultrasoundDetails").style.display = value === "Yes" ? "block" : "none";
  }

  // Toggle FHR details
  function toggleFHRDetails() {
    const value = document.getElementById("fhrStatus").value;
    document.getElementById("fhrDetails").style.display = value === "Yes" ? "block" : "none";
  }

  // Auto-calculate pregnancy weeks from LMP
  function calculatePregnancyWeeks() {
    const lmpInput = document.getElementById("lmpDate");
    const weeksInput = document.getElementById("pregWeeks");

    if (lmpInput.value) {
      const lmpDate = new Date(lmpInput.value);
      const today = new Date();
      const diff = today - lmpDate;
      const weeks = Math.floor(diff / (7 * 24 * 60 * 60 * 1000));
      weeksInput.value = weeks;
    }
  }
</script>

</body>
</html>
