// ---------------- VALIDATION ----------------
function validateVital(vital_id, value) {
  value = parseFloat(value);
  switch (parseInt(vital_id)) {
    case 2:
      return value >= 30 && value <= 300; // Height
    case 3:
      return value >= 1 && value <= 500; // Weight
    case 1:
      return value >= 5 && value <= 80; // BMI
    case 27:
      return value >= 5 && value <= 60; // MUAC
    case 28:
      return value >= 0 && value <= 10; // Pain
    case 29:
      return value >= 25 && value <= 45; // Temp
    case 20:
      return value >= 50 && value <= 100; // Oxygen
    case 11:
      return value >= 50 && value <= 250; // Systolic
    case 12:
      return value >= 30 && value <= 150; // Diastolic
    case 30:
      return value >= 30 && value <= 200; // Diastolic
    default:
      return true;
  }
}

// ---------------- SAVE FUNCTION ----------------
function saveVital(vital_id, value) {
  if (!validateVital(vital_id, value)) {
    // alert(`Invalid value for vital ${vital_id}: ${value}`);
    Swal.fire({
      // title: "The Internet?",
      text: "Out of range value..!",
      icon: "warning",
      confirmButtonText: "OK",
    });
    return;
  }

  let formData = new FormData();
  formData.append("patient_id", patient_id);
  formData.append("vital_id", vital_id);
  formData.append("value", value);
  formData.append("date", date_sql);
  formData.append("service", service);

  fetch("../app/api/opd/save_input_vitals.php", {
    method: "POST",
    body: formData,
  })
    .then((res) => res.json())
    .then((data) => {
      statusBox.innerText = data.message;
    })
    .catch((err) => {
      console.error("Save error:", err);
      statusBox.innerText = "Save failed.";
    });
}

// ---------------- BMI CALC ----------------
function calcBMI() {
  const h = parseFloat(document.getElementById("height").value);
  const w = parseFloat(document.getElementById("weight").value);
  if (h > 0 && w > 0) {
    const bmi = (w / Math.pow(h / 100, 2)).toFixed(2);
    const bmiInput = document.getElementById("bmi");
    bmiInput.value = bmi;
    saveVital(1, bmi); // save BMI
  }
}

// ---------------- AUTO-SAVE ----------------
document.querySelectorAll("[data-vital]").forEach((input) => {
  input.addEventListener("blur", function () {
    if (this.value !== "" && this.id !== "bmi") {
      saveVital(this.dataset.vital, this.value);
    }
  });
});

document.getElementById("height").addEventListener("blur", calcBMI);
document.getElementById("weight").addEventListener("blur", calcBMI);

// ---------------- LOAD SAVED ----------------
fetch(
  `../app/api/opd/get_input_vitals.php?patient_id=${encodeURIComponent(
    patient_id
  )}&date=${encodeURIComponent(date_sql)}&service=${encodeURIComponent(
    service
  )}`
)
  .then((res) => res.json())
  .then((data) => {
    if (data.status !== "success") return;

    const latest = {};

    data.data.forEach((v) => {
      if (!latest[v.vital_id] || v.created_at > latest[v.vital_id].created_at) {
        latest[v.vital_id] = v; // choose the latest one
      }
    });

    Object.keys(latest).forEach((vital_id) => {
      const input = document.querySelector(`[data-vital="${vital_id}"]`);
      if (input) input.value = latest[vital_id].value;
    });
  });
