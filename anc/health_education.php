<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Health Education</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light py-4">

<div class="container">
  <div class="card shadow-sm">
    <div class="card-header bg-info text-white">
      <h5 class="mb-0">Health Education</h5>
    </div>

    <div class="card-body">
      <form class="row g-3">

        <!-- Core Education Topics -->
        <div class="col-md-6">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="familyPlanning">
            <label class="form-check-label" for="familyPlanning">Family Planning</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="postPartumFP">
            <label class="form-check-label" for="postPartumFP">Post Partum Family Planning</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="malariaPrevention">
            <label class="form-check-label" for="malariaPrevention">Malaria Prevention</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="hivPrevention">
            <label class="form-check-label" for="hivPrevention">HIV Prevention</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="nutrition">
            <label class="form-check-label" for="nutrition">Nutrition</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="birthPreparedness">
            <label class="form-check-label" for="birthPreparedness">Birth Preparedness</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="ancCalendar">
            <label class="form-check-label" for="ancCalendar">ANC Calendar</label>
          </div>
        </div>

        <div class="col-md-6">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="pregComplications">
            <label class="form-check-label" for="pregComplications">Pregnancy Complications</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="dangerSigns" onchange="toggleDangerSigns()">
            <label class="form-check-label" for="dangerSigns">Danger Signs</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="mentalHealth">
            <label class="form-check-label" for="mentalHealth">Mental Health</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="avoidViolence">
            <label class="form-check-label" for="avoidViolence">Avoid Domestic Violence</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="avoidSubstances">
            <label class="form-check-label" for="avoidSubstances">
              Avoid Tobacco, Alcohol, and Non-prescribed Medicine
            </label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="caffeine">
            <label class="form-check-label" for="caffeine">Caffeine Prevention</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="hygiene">
            <label class="form-check-label" for="hygiene">Hygiene</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="vitalsFetched">
            <label class="form-check-label" for="vitalsFetched">Vital Signs Fetched</label>
          </div>
        </div>

        <!-- Danger Signs Section -->
        <div id="dangerSignsSection" class="col-12 mt-3" style="display:none;">
          <div class="border rounded p-3 bg-light">
            <h6 class="text-danger fw-bold mb-2">If danger signs are present, please select all that apply:</h6>
            <div class="row">
              <div class="col-md-6">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="bleeding">
                  <label class="form-check-label" for="bleeding">Severe vaginal bleeding</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="convulsions">
                  <label class="form-check-label" for="convulsions">Convulsions</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="headaches">
                  <label class="form-check-label" for="headaches">Severe headaches with blurred vision</label>
                </div>
              </div>

              <div class="col-md-6">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="abdominalPain">
                  <label class="form-check-label" for="abdominalPain">Severe abdominal pain</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="fetalMovement">
                  <label class="form-check-label" for="fetalMovement">Reduced fetal movement</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="swelling">
                  <label class="form-check-label" for="swelling">Swelling of the hands and face</label>
                </div>
              </div>
            </div>
          </div>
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
  // Toggle Danger Signs Section visibility
  function toggleDangerSigns() {
    const dangerCheckbox = document.getElementById("dangerSigns");
    const section = document.getElementById("dangerSignsSection");
    section.style.display = dangerCheckbox.checked ? "block" : "none";
  }
</script>

</body>
</html>
