<?php
$patient_id = 123; // from session/app
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Vitals Entry</title>
</head>
<body>
  <h3>Enter Vitals</h3>
  <form id="vitalsForm">
    <input type="hidden" id="patient_id" value="<?php echo $patient_id; ?>">

    <label>Height (cm): <input type="number" data-vital="2" id="height"></label><br>
    <label>Weight (kg): <input type="number" data-vital="3" id="weight"></label><br>
    <label>BMI: <input type="text" data-vital="1" id="bmi" readonly></label><br>
    <label>MUAC: <input type="number" data-vital="27"></label><br>
    <label>Pain Score: <input type="number" data-vital="28"></label><br>
    <label>Temperature: <input type="number" step="0.1" data-vital="29"></label><br>
    <label>Oxygen: <input type="number" data-vital="20"></label><br>
    <label>Systolic: <input type="number" data-vital="11"></label><br>
    <label>Diastolic: <input type="number" data-vital="12"></label><br>
  </form>

  <p id="status"></p>

  <script>
  const patient_id = document.getElementById("patient_id").value;
  const statusBox = document.getElementById("status");

  // Auto-calc BMI on height/weight input
  document.getElementById("height").addEventListener("input", calcBMI);
  document.getElementById("weight").addEventListener("input", calcBMI);

  function calcBMI() {
    const h = parseFloat(document.getElementById("height").value);
    const w = parseFloat(document.getElementById("weight").value);
    if (h > 0 && w > 0) {
      const bmi = (w / Math.pow(h / 100, 2)).toFixed(2);
      const bmiInput = document.getElementById("bmi");
      bmiInput.value = bmi;
      saveVital(1, bmi); // auto-save BMI too
    }
  }

  // Load saved vitals on page load
  fetch(`../app/api/opd/get_input_vitals.php?patient_id=${patient_id}`)
    .then(res => res.json())
    .then(data => {
      if (data.status === "success") {
        for (const [vital_id, value] of Object.entries(data.data)) {
          const input = document.querySelector(`[data-vital="${vital_id}"]`);
          if (input) input.value = value;
        }
      }
    });

  // Attach auto-save to all inputs
  document.querySelectorAll("[data-vital]").forEach(input => {
    input.addEventListener("blur", function() {
      if (this.value !== "") {
        saveVital(this.dataset.vital, this.value);
      }
    });
  });

  function saveVital(vital_id, value) {
    let formData = new FormData();
    formData.append("patient_id", patient_id);
    formData.append("vital_id", vital_id);
    formData.append("value", value);

    fetch("../app/api/opd/save_input_vitals.php", {
      method: "POST",
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      statusBox.innerText = data.message;
    })
    .catch(err => {
      console.error("Save error:", err);
    });
  }
  </script>
</body>
</html>
