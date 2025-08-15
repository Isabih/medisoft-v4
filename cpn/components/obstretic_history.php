<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Obstetric Form</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    fieldset {
      border-radius: 5px;
    }

    .form-section {
      background: #f9f9f9;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 15px;
    }

    .feedback {
      margin-top: 10px;
    }
  </style>
</head>

<body>

  <div class="container mt-4">
    <form id="obstetricForm">
      <section class="form-section">
        <div class="row">
          <div class="col-md-3">
            

            <select class="form-control mb-2" id="martial_status" name="martial_status" required>
              <option value="" selected>-- Select marital status--</option>
              <option value="0">Single</option>
              <option value="1">Married</option>
              <option value="2">Divorced</option>
              <option value="3">Widower</option>
            </select>

            <input type="null" class="form-control mb-2" id="gestite" name="gestite" placeholder="Gestite" required>
            <input type="text" class="form-control mb-2" id="parite" name="parite" placeholder="Parite" required>
          </div>

          <div class="col-md-3">
            <input type="text" class="form-control mb-2" id="alive" name="alive" placeholder="Child alive" required>
            <input type="text" class="form-control mb-2" id="stillbirth" name="stillbirth" placeholder="Stillbirth" required>
            <input type="text" class="form-control mb-2" id="abortion" name="abortion" placeholder="Abortion" required>
          </div>

          <div class="col-md-3">
            <input type="text" class="form-control mb-2" id="caesarian" name="caesarian" placeholder="Caesarian" required>

            <fieldset class="border p-2 mb-2">
              <legend class="text-info" style="font-size: medium;">Last Born</legend>
              <input type="date" class="form-control mb-2" id="last_born_bd" name="last_born_bd" required>

              <div>
                Alive <input type="radio" name="last_born" value="0" required>
                Dead <input type="radio" name="last_born" value="1">
              </div>
            </fieldset>
          </div>

          <div class="col-md-3">
            <label for="ddr">DDR</label>
            <input type="date" class="form-control mb-2" id="ddr" name="ddr"  required>
            <label for="dpa">DPA</label>
           <input type="date" class="form-control mb-2" id="dpa" name="dpa" readonly>
           <label for="age_gestation">age gestation</label>
           <input type="number" class="form-control mb-2" id="age_gestation" name="age_gestation" readonly>
          </div>
        </div>
      </section>

      <div id="feedback" class="feedback"></div>
    </form>
  </div>

<script>
window.addEventListener("DOMContentLoaded", async () => {
  const form = document.getElementById("obstetricForm");
  const feedbackDiv = document.getElementById("feedback");
  const urlParams = new URLSearchParams(window.location.search);
  const clientId = urlParams.get("client_id");

  if (!clientId) {
    feedbackDiv.innerHTML = `<div class="alert alert-danger">❌ Missing client ID in URL.</div>`;
    form.querySelectorAll("input, select, textarea").forEach(el => el.disabled = true);
    return;
  }

  // 1️⃣ Fetch previously saved obstetric data
  try {
    const res = await fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}`);
    if (!res.ok) throw new Error(`HTTP error ${res.status}`);
    const result = await res.json();

    if (result.success && result.data) {
      const savedData = result.data;
      Object.entries(savedData).forEach(([key, value]) => {
        const input = form.querySelector(`[name="${key}"]`);
        if (!input) return;
        if (input.type === "radio" || input.type === "checkbox") {
          const match = form.querySelector(`[name="${key}"][value="${value}"]`);
          if (match) match.checked = true;
        } else {
          input.value = value;
        }
      });
    } else {
      feedbackDiv.innerHTML = `<div class="alert alert-info">ℹ No previous data found for this client.</div>`;
    }
  } catch (err) {
    console.error("Error loading obstetric data:", err);
    feedbackDiv.innerHTML = `<div class="alert alert-danger">❌ Could not load saved data.</div>`;
  }

  // 2️⃣ Auto-save observation only (debounced)
  const textarea = document.getElementById("observation");
  if (textarea) {
    let lastValue = textarea.value.trim();

    const debounce = (func, delay) => {
      let timer;
      return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => func.apply(this, args), delay);
      };
    };

    const autoSave = debounce(() => {
      const currentValue = textarea.value.trim();
      if (currentValue === "" || currentValue === lastValue) return;

      fetch("http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          client_id: clientId,
          observation: currentValue
        })
      })
        .then(response => {
          if (!response.ok) throw new Error("HTTP error " + response.status);
          return response.json();
        })
        .then(data => {
          if (data.success) {
            lastValue = currentValue;
            feedbackDiv.innerHTML = `<div class="alert alert-success">Observation saved ✔️</div>`;
          } else {
            feedbackDiv.innerHTML = `<div class="alert alert-danger">${data.message || "Saving failed."}</div>`;
          }
        })
        .catch(error => {
          console.error("Auto-save error:", error);
          feedbackDiv.innerHTML = `<div class="alert alert-danger">Connection error. Please try again later.</div>`;
        });
    }, 1500);

    textarea.addEventListener("input", autoSave);
  }
});
</script>

</body>

</html>