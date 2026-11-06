/* ===============================
       CONSULTATIONS
    ================================ */
function getConsultationRoute(serviceId) {
  const routes = {
    1: "../opd/opd-adult.php",
    2: "../cpn/cpn.php",
    3: "../opd/opd-adult.php",
    4: "../consultation/consultation.php",
    5: "../maternity/maternity.php",
    6: "../consultation/consultation.php",
    7: "../pcmi/pcmi.php",
    8: "../consultation/consultation.php",
    9: "../opd/opd-adult.php",
    10: "../ncds/ncds.php",
    11: "../opd/opd-adult.php",
    13: "../opd/opd-adult.php",
    14: "../consultation/consultation.php",
    15: "../opd/opd-adult.php",
  };

  return routes[serviceId] || "../cpn/cpn.php";
}

function getServiceName(serviceId) {
  const names = {
    1: "OPD Adult Consultation",
    2: "CPN Consultation",
    3: "OPHTALMOLOGY Consultation",
    4: "PF Consultation",
    5: "MATERNITY Consultation",
    6: "ARV Consultation",
    7: "PCIME KIDS Consultation",
    8: "SURGERY Consultation",
    9: "DENTISTRY Consultation",
    10: "NCD Consultation",
    11: "MENTAL HEALTH Consultation",
    13: "EMERGENCY Consultation",
    14: "ECHOGRAPHY Consultation",
    15: "PHYSIOTHERAPY Consultation",
    19: "ASRH Consultation",
  };

  return names[serviceId] || "Consultation";
}

/* ===============================
       VITAL RANGES
    ================================ */
const vitalRanges = {
  1: [5, 80], // BMI
  2: [30, 300], // Height
  3: [1, 500], // Weight
  5: [10, 60], // Respiration Rate
  11: [50, 250], // Systolic
  12: [30, 150], // Diastolic
  20: [50, 100], // Oxygen
  27: [5, 60], // MUAC
  28: [0, 10], // Pain
  29: [25, 45], // Temperature
  30: [30, 200], // Heart Rate
  31: [0, 100], // PRQ
  32: [1, 100], // Stress Level
  33: [300, 2000], // Mean R-R Interval
  34: [10, 300], // HRV
};

// vital units
const vitalUnits = {
  1: "", // BMI
  2: "cm", // Height
  3: "kg", // Weight
  5: "breaths/min", // Respiration Rate
  11: "mmHg", // Systolic
  12: "mmHg", // Diastolic
  20: "%", // Oxygen
  27: "cm", // MUAC
  28: "/10", // Pain
  29: "°C", // Temperature
  30: "bpm", // Heart Rate
  31: "", // PRQ
  32: "/10", // Stress Level
  33: "ms", // Mean R-R Interval
  34: "ms", // HRV
};

// digital vitals
const onlineVitalMap = {
  "Respiration Rate": 5,
  PRQ: 31,
  "Stress Level": 32,
  "Mean R-R Interval": 33,
  HRV: 34,
  "Heart Rate": 30,
  "Blood Pressure": "bp",
  Height: 2,
  Weight: 3,
  Temperature: 29,
  Oxygen: 20,
  Pain: 28,
};

/* ===============================
       HUMAN READABLE NAMES
    ================================ */
function getVitalName(vitalId) {
  const names = {
    1: "BMI",
    2: "Height (cm)",
    3: "Weight (kg)",
    27: "MUAC (cm)",
    28: "Pain",
    29: "Temperature (°C)",
    20: "Oxygen (%)",
    11: "Systolic",
    12: "Diastolic",
    30: "Heart Rate",
    5: "Respiration Rate",
    31: "PRQ",
    32: "Stress Level",
    33: "Mean R-R Interval",
    34: "HRV",
  };
  return names[vitalId] || "Unknown";
}

/* ===============================
       LOAD EXISTING VITALS
    ================================ */
function loadExistingVitals(patientId) {
  console.log("Fetching existing vitals for patient:", patientId);

  $.ajax({
    url: base_url + "../app/api/opd/get_triage_vitals_patient.php",
    type: "GET",
    data: {
      patient_id: patientId,
    },
    dataType: "json",
    success: function (resp) {
      console.log("API response:", resp);

      if (resp.status !== "success" || !resp.data) {
        console.warn("No vitals returned");
        return;
      }

      // resp.data is an OBJECT, not array
      Object.entries(resp.data).forEach(([vitalName, vitalValue]) => {
        console.log("Processing:", vitalName, vitalValue);

        // Blood Pressure: "112/73 mmHg"
        if (vitalName === "Blood Pressure") {
          const match = vitalValue.match(/(\d+)\s*\/\s*(\d+)/);
          if (match) {
            $("#vital-systolic").val(match[1]);
            $("#vital-diastolic").val(match[2]);
          }
          return;
        }
        // Height as vital_id 2
        if (vitalName === 2) {
          const numericHeight = parseFloat(vitalValue);
          if (!isNaN(numericHeight)) {
            $("#vital-height").val(numericHeight);
          }
          return;
        }

        // Today vitals may have been given as vital_id (3,4,5,9,20,27,28,29,30,31,32,33,34) → map directly
        if (
          vitalName === 3 ||
          vitalName === 4 ||
          vitalName === 5 ||
          vitalName === 9 ||
          vitalName === 20 ||
          vitalName === 27 ||
          vitalName === 28 ||
          vitalName === 29 ||
          vitalName === 30 ||
          vitalName === 31 ||
          vitalName === 32 ||
          vitalName === 33 ||
          vitalName === 34
        ) {
          const numericVal = parseFloat(vitalValue);
          alert(numericVal);
          if (!isNaN(numericVal)) {
            $(`[data-vital-id="${vitalName}"]`).val(numericVal);
          }
          return;
        }

        // Remove units like "23 breaths/min", "91 bpm"
        const numericValue = parseFloat(vitalValue);

        const onlineVitalMap = {
          "Respiration Rate": 5,
          PRQ: 31,
          "Stress Level": 32,
          "Mean R-R Interval": 33,
          HRV: 34,
          "Heart Rate": 30,
          2: 2, // Height
          3: 3, // Weight
          5: 5, // Respiration Rate
          27: 27, // MUAC
          28: 28, // Pain
          29: 29, // Temperature
          20: 20, // Oxygen
          11: 11, // Systolic
          12: 12, // Diastolic
          30: 30, // Heart Rate
          31: 31, // PRQ
          32: 32, // Stress Level
          33: 33, // Mean R-R Interval
          34: 34, // HRV
        };

        const vitalId = onlineVitalMap[vitalName];
        if (!vitalId) {
          console.warn("Unmapped vital:", vitalName);
          return;
        }

        const input = $(`[data-vital-id="${vitalId}"]`);
        if (input.length && !isNaN(numericValue)) {
          input.val(numericValue);
        }
      });

      // Recalculate BMI if needed
      $("#vital-height, #vital-weight").trigger("input");

      // Show Continue to CPN button if vitals exist
      $("#continue-consult-btn").show();
    },
    error: function (xhr) {
      console.error("Failed to fetch vitals:", xhr.responseText);
    },
  });
}
// check if patient already has vitals for today and show continue button
function checkTodayVitals(patientId, date) {
  fetch(base_url + "../app/api/opd/check_today_vitals.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      patient_id: patientId,
      date: date,
    }),
  })
    .then((res) => res.json())
    .then((resp) => {
      console.log("CHECK TODAY RESPONSE:", resp);

      const btn = $("#continue-consult-btn");

      if (resp.status === "success" && resp.exists === true) {
        btn
          .prop("disabled", false)
          .removeClass("btn-secondary")
          .addClass("btn-success");
      } else {
        btn
          .prop("disabled", true)
          .removeClass("btn-success")
          .addClass("btn-secondary");
      }
    })
    .catch((err) => {
      console.error("Check vitals error:", err);
    });
}

// plaintes
function loadPlaintes(patientId, serviceId, date) {
  $("#plaintes-container").html(`
            <div class="text-center p-3">
                <i class="fas fa-spinner fa-spin me-2"></i> Loading complaints...
            </div>
        `);

  $.ajax({
    url: base_url + "../opd/plaintes.php",
    type: "POST",
    data: {
      client_id: patientId,
      service: serviceId,
      date: date,
    },
    success: function (response) {
      $("#plaintes-container").html(response);

      // Wait a bit to ensure DOM is ready
      setTimeout(function () {
        if (typeof TomSelect !== "undefined") {
          new TomSelect("#plaintes-select", {
            plugins: ["remove_button"],
            create: true,
            persist: true,
          });
        } else {
          console.error("TomSelect failed to load.");
        }
      }, 100);
    },
    error: function () {
      $("#plaintes-container").html(`
                <div class="alert alert-danger">
                    Failed to load complaints.
                </div>
            `);
    },
  });
}

/* ===============================
       TAB CHANGE: LOAD COMPLAINTS
    ================================ */
$('a[data-bs-toggle="tab"][href="#complaints"]').on(
  "shown.bs.tab",
  function () {
    const patientId = $("#global-patient-id").val();
    const serviceId = $("#global-service-id").val();
    const date = $("#vital-date").val();
    const age = $("#global-patient-age").val();

    if (!patientId) {
      $("#plaintes-container").html(`
            <div class="alert alert-warning">
                Please select a patient first.
            </div>
        `);
      return;
    }

    loadPlaintes(patientId, serviceId, date);
  },
);

/* ===============================
       OK BUTTON (SELECT PATIENT)
================================ */
$(document).on("click", ".ok-btn", function () {
  const patientId = $(this).data("code");
  const beneficiary = $(this).data("beneficiary");
  const age = parseInt($(this).data("age")) || 0;

  $("#global-patient-age").val(age); // ✅ STORE IT

  // Hide welcome message
  $("#welcomeMessage").hide();
  $("#mainContent").fadeIn();

  $("#vitalSignsForm")[0].reset();

  $("#global-patient-id").val(patientId);
  $("#global-user-id").val(userId);
  $("#global-service-id").val(serviceId);

  const today = new Date().toISOString().split("T")[0];
  $("#vital-date").val(today);

  $("#patientNameHeader").html(
    `<i class="mx-2 fas fa-user-md me-2"></i>Patient: <font class="fw-bold">${patientId} </font>- ${beneficiary} (Age: <font color="salmon">${age}</font>)`,
  );

  loadExistingVitals(patientId);
  // $('#continue-consult-btn').hide();

  const service = parseInt(serviceId);

  const serviceName = getServiceName(service);

  $("#continue-consult-btn")
    .html(
      `<i class="mx-2 fas fa-arrow-right me-2"></i>
           Continue to ${serviceName}`,
    )
    .show()
    .prop("disabled", true)
    .removeClass("btn-success")
    .addClass("btn-secondary");

  checkTodayVitals(patientId, today);

  // Load complaints dynamically
  loadPlaintes(patientId, serviceId, today);

  $("#vitals-tab").tab("show");

  console.log(
    $("#global-patient-id").val(),
    $("#global-user-id").val(),
    $("#global-service-id").val(),
  );
});

/* ===============================
       BMI AUTO CALCULATION
    ================================ */
$("#vital-weight, #vital-height").on("input", function () {
  const height = parseFloat($("#vital-height").val());
  const weight = parseFloat($("#vital-weight").val());

  if (height && weight) {
    const bmi = weight / Math.pow(height / 100, 2);
    $("#vital-bmi").val(bmi.toFixed(1));
  } else {
    $("#vital-bmi").val("");
  }
});

/* ===============================
       SAVE VITALS
    ================================ */
$("#save-vitals-btn").on("click", function () {
  const patientId = $("#global-patient-id").val();
  const userIdVal = $("#global-user-id").val();
  const service = $("#global-service-id").val();
  const date = $("#vital-date").val();

  if (!patientId || !userIdVal || !service || !date) {
    showAlert("Missing patient or session info.", "danger");
    return;
  }

  const vitals = [];
  let hasError = false;

  $(".vital-input").each(function () {
    const vitalId = parseInt($(this).data("vital-id"));
    const val = $(this).val().trim();

    const optionalVitals = [31, 32, 33, 34];

    // OPTIONAL vitals → skip if empty
    if (optionalVitals.includes(vitalId) && val === "") {
      return; // continue loop
    }

    // REQUIRED vitals → must not be empty
    if (!optionalVitals.includes(vitalId) && val === "") {
      showAlert(`${getVitalName(vitalId)} cannot be empty`, "danger");
      hasError = true;
      return false; // break loop
    }

    const numVal = parseFloat(val);
    const range = vitalRanges[vitalId];

    // Validate range ONLY if value exists
    if (range && !isNaN(numVal)) {
      const [min, max] = range;
      if (numVal < min || numVal > max) {
        showAlert(
          `${getVitalName(vitalId)} must be between ${min} and ${max}`,
          "danger",
        );
        hasError = true;
        return false;
      }
    }

    // Push only valid, non-empty vitals
    vitals.push({
      vital_id: vitalId,
      value: numVal,
    });
  });

  // BMI (MANDATORY)
  const bmiVal = $("#vital-bmi").val();
  if (!bmiVal || isNaN(bmiVal)) {
    showAlert("BMI is missing. Please enter Height & Weight.", "danger");
    return;
  }

  vitals.push({
    vital_id: 1,
    value: bmiVal,
  });

  if (hasError) return;

  console.log("Saving vitals:", vitals);

  $.ajax({
    url: base_url + "../app/api/opd/save_input_vitals.php",
    type: "POST",
    contentType: "application/json",
    data: JSON.stringify({
      patient_id: patientId,
      user_id: userIdVal,
      service: service,
      date: date,
      vitals: vitals,
    }),
    success: function (resp) {
      if (resp.status === "success") {
        showAlert("Vitals saved successfully!", "success");

        // Enable continue button
        $("#continue-consult-btn")
          .prop("disabled", false)
          .removeClass("btn-secondary")
          .addClass("btn-success")
          .show();
      } else {
        showAlert(resp.message || "Failed to save vitals", "danger");
      }
    },
    error: function (xhr) {
      console.error(xhr.responseText);
      showAlert("Failed to save vitals", "danger");
    },
  });
});

/* ===============================
       SYNC VITALS BUTTON
    ================================ */
$("#sync-vitals-btn").on("click", function () {
  const btn = $(this);
  const originalText = btn.html();

  btn
    .prop("disabled", true)
    .html('<i class="mx-2 fas fa-spinner fa-spin me-2"></i>Syncing...');

  $.ajax({
    url: base_url + "../app/api/zakhealth/sync_vital_sign_online.php",
    type: "POST",
    dataType: "json",
    success: function (resp) {
      if (resp.status === "success") {
        showAlert("Vitals synced successfully!", "success");

        // Reload existing vitals after sync
        const patientId = $("#global-patient-id").val();
        if (patientId) {
          loadExistingVitals(patientId);
        }
      } else {
        showAlert(resp.message || "Sync failed", "danger");
      }
    },
    error: function (xhr) {
      console.error("Sync error:", xhr.responseText);
      showAlert("Failed to sync vitals", "danger");
    },
    complete: function () {
      btn.prop("disabled", false).html(originalText);
    },
  });
});

/* ===============================
       CONTINUE TO CPN BUTTON
    ================================ */
$("#continue-consult-btn").on("click", function () {
  if ($(this).prop("disabled")) {
    showAlert("Please save today's vitals first.", "danger");
    return;
  }

  const patientId = $("#global-patient-id").val();
  const service = parseInt($("#global-service-id").val());
  const date = $("#vital-date").val();

  const targetPage = getConsultationRoute(service);

  window.location.href =
    base_url +
    `${targetPage}?service=${service}&client_id=${patientId}&date=${date}`;
});

/* ===============================
       ALERT HELPER
    ================================ */
function showAlert(message, type = "success", containerId = "vital-status") {
  const alertClass = type === "success" ? "alert-success" : "alert-danger";

  const icon =
    type === "success" ? "fas fa-check-circle" : "fas fa-exclamation-triangle";

  const container = $("#" + containerId);

  if (!container.length) return;

  container.html(`
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="${icon} me-2"></i>${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`);

  setTimeout(() => {
    container.find(".alert").fadeOut();
  }, 3000);
}

/* ===============================
       MEDICAL History
    ================================ */
// ===============================
// YES / NO DEPENDENCY HANDLER
// ===============================
document.querySelectorAll(".yes-no").forEach((select) => {
  select.addEventListener("change", function () {
    const targetId = this.dataset.target;
    const targetInput = document.getElementById(targetId);

    if (!targetInput) return;

    if (this.value === "Yes") {
      // Show input
      targetInput.classList.remove("d-none");
      targetInput.required = true;

      // Reset state
      targetInput.value = "";
      targetInput.classList.remove("is-valid");
      targetInput.classList.add("is-invalid");

      // Focus automatically
      setTimeout(() => targetInput.focus(), 100);
    } else {
      // Hide input
      targetInput.classList.add("d-none");
      targetInput.required = false;
      targetInput.value = "";

      // Remove validation styles
      targetInput.classList.remove("is-invalid", "is-valid");
    }
  });
});

// ===============================
// LIVE INPUT VALIDATION
// ===============================
document.querySelectorAll(".dependent-field").forEach((input) => {
  input.addEventListener("input", function () {
    const value = this.value.trim();

    if (value.length === 0) {
      this.classList.remove("is-valid");
      this.classList.add("is-invalid");
    } else {
      this.classList.remove("is-invalid");
      this.classList.add("is-valid");
    }
  });
});

// ===============================
// EXTRA: FORM SUBMIT SAFETY CHECK
// (Prevents saving if required dependent field empty)
// ===============================
document.getElementById("saveMedicalHistory").addEventListener("click", function () {
    let hasError = false;

    document.querySelectorAll(".dependent-field").forEach((input) => {
      if (!input.classList.contains("d-none") && input.required) {
        if (input.value.trim() === "") {
          input.classList.add("is-invalid");
          hasError = true;
        }
      }
    });

    if (hasError) {
      alert("Please complete all required medical history details.");
      return;
    }

    // If no validation errors → proceed with AJAX save
    saveMedicalHistoryAjax();
  });

// ===============================
// AJAX SAVE FUNCTION
// ===============================
function saveMedicalHistoryAjax() {
  const form = document.getElementById("medicalHistoryForm");
  const formData = new FormData(form);

  formData.append("patient_id", $("#global-patient-id").val());
  formData.append("user_id", $("#global-user-id").val());
  formData.append("service", $("#global-service-id").val());

  fetch(base_url + "../app/api/opd/save_medical_history.php", {
    method: "POST",
    body: formData,
  })
    .then((res) => res.json())
    .then((response) => {
      if (response.status === "success") {
        showAlert(
          "Medical history saved successfully.",
          "success",
          "medical-history-status",
        );

        form.reset();

        document.querySelectorAll(".dependent-field").forEach((input) => {
          input.classList.add("d-none");
          input.required = false;
          input.classList.remove("is-valid", "is-invalid");
        });
      } else {
        showAlert(
          response.message || "Failed to save medical history.",
          "danger",
          "medical-history-status",
        );
      }
      console.log(response);
    });
}
