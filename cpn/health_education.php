<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Supportive Care Checklist</title>
  <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8f9fa;
    }
    .card {
      border-radius: 1rem;
    }
    .form-check-label {
      font-weight: 500;
    }
  </style>
</head>
<body>
  <div class="container my-5">
    <div class="card shadow">
      <div class="card-header bg-primary text-white">
        <h4 class="mb-0">Health & Supportive Care Checklist</h4>
      </div>
      <div class="card-body">
        <form id="careChecklist">
          <div class="row">
            <div class="col-md-6">
              <!-- Left column -->
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Family planning" id="familyPlanning">
                <label class="form-check-label" for="familyPlanning">Family planning</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Post partum family planning" id="ppFamilyPlanning">
                <label class="form-check-label" for="ppFamilyPlanning">Post partum family planning</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Malaria prevention" id="malariaPrevention">
                <label class="form-check-label" for="malariaPrevention">Malaria prevention</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="HIV Prevention" id="hivPrevention">
                <label class="form-check-label" for="hivPrevention">HIV Prevention</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Nutrition" id="nutrition">
                <label class="form-check-label" for="nutrition">Nutrition</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Hygiene" id="hygiene">
                <label class="form-check-label" for="hygiene">Hygiene</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Caffeine prevention" id="caffeinePrevention">
                <label class="form-check-label" for="caffeinePrevention">Caffeine prevention</label>
              </div>
            </div>

            <div class="col-md-6">
              <!-- Right column -->
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Avoid Alcohol and tobacco, medicine not prescribed by provider" id="avoidAlcohol">
                <label class="form-check-label" for="avoidAlcohol">Avoid Alcohol and tobacco, medicine not prescribed by provider</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Avoid domestic violence" id="avoidViolence">
                <label class="form-check-label" for="avoidViolence">Avoid domestic violence</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Mental health" id="mentalHealth">
                <label class="form-check-label" for="mentalHealth">Mental health</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Danger signs" id="dangerSigns">
                <label class="form-check-label" for="dangerSigns">Danger signs</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Pregnancy complications" id="pregComplications">
                <label class="form-check-label" for="pregComplications">Pregnancy complications</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="ANC Calendar" id="ancCalendar">
                <label class="form-check-label" for="ancCalendar">ANC Calendar</label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="care[]" value="Birth preparedness" id="birthPreparedness">
                <label class="form-check-label" for="birthPreparedness">Birth preparedness</label>
              </div>
            </div>
          </div>

          <div class="mt-4">
            <button type="submit" class="btn btn-success">Save Checklist</button>
            <button type="reset" class="btn btn-secondary">Clear</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <script>
document.addEventListener("DOMContentLoaded", function() {
  const form = document.getElementById("careChecklist");
  const clientId = document.getElementById("client_id").value;

  form.querySelectorAll("input[type=checkbox]").forEach(cb => {
    cb.addEventListener("change", saveChecklist);
  });

  async function saveChecklist() {
    const items = [];
    form.querySelectorAll("input[type=checkbox]").forEach(cb => {
      items.push({
        item: cb.value,
        value: cb.checked ? 1 : 0
      });
    });

    const payload = {
      client_id: clientId,
      items: items
    };

    try {
      const res = await fetch("save_checklist.php", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      console.log("Save result:", data);
    } catch (err) {
      console.error("Error saving:", err);
    }
  }
});
</script>

</body>
</html>
