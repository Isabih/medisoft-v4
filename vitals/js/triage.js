/* ===============================
       CONSULTATIONS
    ================================ */
function getConsultationRoute(serviceId) {
  const routes = {
    1: "../opd/opd-adult.php",
    2: "../cpn/cpn.php",
    3: "../opd/opd-adult.php",
    4: "../fp/index.html",              /* PF: the Family Planning module (deep link ?client_id=) */
    5: "../maternity/maternity.php",
    6: "../consultation/consultation.php",
    7: "../pcmi/pcmi.php",
    8: "../opd/surgery.php",            /* Surgery: same look as OPD Adults (PLANS/12-surgery) */
    9: "../opd/opd-adult.php",
    10: "../ncds/ncds.php",
    11: "../opd/opd-adult.php",
    13: "../opd/opd-adult.php",
    14: "../consultation/consultation.php",
    15: "../opd/opd-adult.php",
    18: "../opd/opd-adult.php"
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
    18: "INTERNAL Consultation",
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

/* =============================================================================
   ADDED: blank-form handling for dates with no vitals.

   THE PROBLEM THIS SOLVES
   -----------------------
   get_patient_vitals.php used to return the client's latest vitals from ANY
   date, so opening a client with nothing recorded for the selected date still
   pre-filled the form with numbers from an old visit. Those are live inputs -
   a nurse who saved without editing wrote a previous visit's blood pressure as
   today's reading. It also contradicted the sidebar, which correctly showed
   V. Sign = No.

   THE FIX
   -------
   The endpoint now takes a date and returns only that date's vitals. When it
   comes back empty the form is left blank, which is the clear signal to
   measure and enter fresh values.
============================================================================= */

/* -----------------------------------------------------------------------------
 * ADDED: empty every vital input.
 *
 * Called before each load, so values from the previously selected patient or
 * the previously selected date can never linger and be mistaken for this one.
 *
 * Targets [data-vital-id] because every vital input in triage-consult.php
 * carries that attribute - including BMI, which is derived but still needs
 * clearing so a stale figure is not left on screen.
 * -------------------------------------------------------------------------- */
function clearVitalInputs() {
  $("[data-vital-id]").val("");

  /* ---------------------------------------------------------------------
   * ADDED: also hide the BMI / Pain condition badges.
   *
   * These two <span> badges are not form inputs, so blanking [data-vital-id]
   * above does not touch them, and the native form .reset() called when a
   * new patient is picked does not fire "input" events to recompute them
   * either. Without this, a badge from the PREVIOUSLY selected patient could
   * stay on screen for a moment after switching to one with no BMI/Pain yet.
   * setConditionBadge is defined further down this file, after this
   * function - fine in JavaScript, since function declarations are hoisted.
   * ------------------------------------------------------------------ */
  setConditionBadge($("#vital-bmi-category"), null);
  setConditionBadge($("#vital-pain-category"), null);

  /* ---------------------------------------------------------------------
   * ADDED: same reasoning, for the badges added for the remaining vitals -
   * Temperature, Oxygen, Systolic, Diastolic, Heart Rate, Respiration Rate,
   * MUAC. Every one of them needs hiding here for the same reason as BMI/Pain
   * above: none of these are form inputs, so nothing else clears them.
   * ------------------------------------------------------------------ */
  setConditionBadge($("#vital-temp-category"), null);
  setConditionBadge($("#vital-oxygen-category"), null);
  setConditionBadge($("#vital-systolic-category"), null);
  setConditionBadge($("#vital-diastolic-category"), null);
  setConditionBadge($("#vital-heart-category"), null);
  setConditionBadge($("#vital-respiration-category"), null);
  setConditionBadge($("#vital-muac-category"), null);
}

/* -----------------------------------------------------------------------------
 * ADDED: turn a yyyy-mm-dd record date into something readable for a message.
 *
 * Falls back to the raw string if it cannot be parsed, and to "this date" if
 * there is nothing at all, so the sentence always reads properly.
 * -------------------------------------------------------------------------- */
function formatRecordDate(value) {
  if (!value) return "this date";

  const d = new Date(String(value).replace(" ", "T"));
  if (isNaN(d)) return String(value);

  return d.toLocaleDateString([], {
    day: "2-digit",
    month: "short",
    year: "numeric",
  });
}

/* ===============================
       LOAD EXISTING VITALS
    ================================ */
/* -----------------------------------------------------------------------------
 * MODIFIED: now takes the record date, and empties the form first.
 *
 * date - the date being worked on, taken from #vital-date. Passed to the API
 *        so only that date's vitals come back. If omitted the endpoint falls
 *        back to its old latest-visit-wins behaviour.
 * -------------------------------------------------------------------------- */
function loadExistingVitals(patientId, date) {
  console.log("Fetching existing vitals for patient:", patientId, "date:", date);

  // ADDED: blank the form up front. If the request returns nothing - or fails -
  // the nurse is left with empty fields rather than another date's numbers.
  clearVitalInputs();

  const requestData = { patient_id: patientId };

  // ADDED: only send the date when there is one, so the endpoint keeps its
  // original behaviour for any caller that does not supply it.
  if (date) {
    requestData.date = date;
  }

  $.ajax({
    url: base_url + "../app/api/opd/get_patient_vitals.php",
    type: "GET",
    data: requestData,
    dataType: "json",
    success: function (resp) {
      console.log("API response:", resp);

      if (resp.status !== "success" || !resp.data) {
        console.warn("No vitals returned");
        return;
      }

      /* -----------------------------------------------------------------
       * ADDED: nothing recorded for this date.
       *
       * resp.data is an object keyed by vital_id, so an empty object means
       * this client has no vitals for the selected date. The form was
       * already blanked by clearVitalInputs() above, so all that is needed
       * here is to tell the nurse why it is empty and stop.
       *
       * Returning early also skips the "Continue" button reveal at the
       * bottom - correct, because there is nothing to continue with until
       * vitals are entered and saved.
       * ----------------------------------------------------------------- */
      if (Object.keys(resp.data).length === 0) {
        const shownDate = formatRecordDate(resp.date || date);
        showAlert(
          `No vital signs recorded for ${shownDate}. Please measure and enter the current vital signs below.`,
          "warning",
        );
        return;
      }

      // resp.data is an OBJECT keyed by vital_id ("2", "3", ...) or
      // device vital name ("Heart Rate", "Blood Pressure", ...)
      Object.entries(resp.data).forEach(([vitalName, vitalValue]) => {
        console.log("Processing:", vitalName, vitalValue);

        // Blood Pressure: "112/73 mmHg"
        if (vitalName === "Blood Pressure") {
          const match = String(vitalValue).match(/(\d+)\s*\/\s*(\d+)/);
          if (match) {
            $("#vital-systolic").val(match[1]);
            $("#vital-diastolic").val(match[2]);
          }
          return;
        }

        // Resolve to a vital_id: numeric key → itself, name → map
        let vitalId = null;
        if (/^\d+$/.test(vitalName)) {
          vitalId = parseInt(vitalName, 10);
        } else if (onlineVitalMap[vitalName] !== undefined) {
          vitalId = onlineVitalMap[vitalName];
        }

        if (!vitalId) {
          console.warn("Unmapped vital:", vitalName);
          return;
        }

        // parseFloat strips units like "23 breaths/min", "91 bpm"
        const numericValue = parseFloat(vitalValue);
        const input = $(`[data-vital-id="${vitalId}"]`);
        if (input.length && !isNaN(numericValue)) {
          input.val(numericValue);
        }
      });

      // Recalculate BMI if needed
      $("#vital-height, #vital-weight").trigger("input");

      /* -------------------------------------------------------------
       * ADDED/MODIFIED: same reasoning as the BMI trigger above, now
       * covering every field that has a condition badge.
       *
       * The fill loop sets each of these with .val(), which does not fire
       * an "input" event, so none of the badge handlers would ever run for
       * a value loaded from a saved record - only for one the nurse types
       * fresh. Triggering them here covers both cases. #vital-systolic and
       * #vital-diastolic share one handler (see bpCategoryFor), so
       * triggering either is enough to recompute both badges - both are
       * still listed so the trigger fires regardless of which one, if
       * either, actually received a loaded value.
       * ------------------------------------------------------------- */
      $(
        "#vital-pain, #vital-temp, #vital-oxygen, #vital-heart, " +
          "#vital-respiration, #vital-muac, #vital-systolic, #vital-diastolic",
      ).trigger("input");

      // Show Continue to consultation button if vitals exist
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
/* =============================================================================
   ADDED: formats a patient's age for display the same way the "AGE:" banner
   already does on the other consultation pages (e.g. opd/sections/patient.php,
   pcmi/sections/patient.php, cpn/ncds/maternity's sections/patient.php): under
   1 month -> days, under 1 year -> months, otherwise -> whole years. Mirrors
   those pages' PHP `DateTime::diff()` calendar-aware year/month/day breakdown,
   just computed client-side from the same birth date.

   `birthDateStr` is the patient's raw date of birth (row.birth_date from the
   client-list API - see app/models/vitals/NcdsClientModel.php, which already
   selects "p.age AS birth_date"). `fallbackYears` is the whole-year count the
   API also computes server-side (TIMESTAMPDIFF(YEAR, ...)); it's used only if
   the birth date is missing or unparseable, so this never regresses to a blank
   display.
============================================================================= */
function formatAgeDisplay(birthDateStr, fallbackYears) {
  const dob = birthDateStr ? new Date(birthDateStr) : null;

  if (!dob || isNaN(dob.getTime())) {
    return isNaN(fallbackYears) ? "" : `${fallbackYears} yrs`;
  }

  const now = new Date();

  let years = now.getFullYear() - dob.getFullYear();
  let months = now.getMonth() - dob.getMonth();
  let days = now.getDate() - dob.getDate();

  if (days < 0) {
    months -= 1;
    // Number of days in the month before "now" (day 0 of this month).
    const prevMonth = new Date(now.getFullYear(), now.getMonth(), 0);
    days += prevMonth.getDate();
  }
  if (months < 0) {
    years -= 1;
    months += 12;
  }

  if (years < 1 && months < 1) return `${days} day${days === 1 ? "" : "s"}`;
  if (years < 1) return `${months} mons`;
  return `${years} yrs`;
}

/* =============================================================================
   ADDED: PCIME - hide Systolic/Diastolic for children under 5.
   In the PCIME (pediatric IMCI) consultation service, blood pressure is not
   routinely taken for children under 5 years old, so the nurse should not be
   asked to enter Systolic/Diastolic at all for these patients - the two
   vital-cards (wrapped in #systolic-vital-col / #diastolic-vital-col in
   triage-consult.php) are hidden entirely rather than just marked optional.
   `serviceId` is the global set by vitals/sections/sidenav.php from ?service=;
   PCIME is service 7 (see $consltation mapping in triage-consult.php).
   Any other service, or a patient 5 years or older, shows both fields as usual.
============================================================================= */
function updateBpFieldsVisibility(ageYears) {
  const isPcimeService = String(serviceId) === "7";
  const hideBp =
    isPcimeService && !isNaN(ageYears) && parseFloat(ageYears) < 5;

  const $bpCols = $("#systolic-vital-col, #diastolic-vital-col");

  if (hideBp) {
    $bpCols.hide();
    // Clear any stale value/badge so a hidden field never gets saved or shown stale.
    $("#vital-systolic, #vital-diastolic").val("");
    setConditionBadge($("#vital-systolic-category"), null);
    setConditionBadge($("#vital-diastolic-category"), null);
  } else {
    $bpCols.show();
  }
}

$(document).on("click", ".ok-btn", function () {
  const patientId = $(this).data("code");
  const beneficiary = $(this).data("beneficiary");
  const age = parseInt($(this).data("age")) || 0;
  // ADDED: raw birth date, used to format the header's displayed age in
  // days/months/years instead of the bare whole-year number - see
  // formatAgeDisplay() above.
  const birthDate = $(this).data("birth-date");
  const lastVisit = String($(this).data("time") || "");

  $("#global-patient-age").val(age); // ✅ STORE IT

  // ADDED: PCIME (pediatric) patients under 5 don't get Systolic/Diastolic taken
  // routinely, so hide those two vital-cards instead of asking the nurse to enter
  // values that won't be measured. See updateBpFieldsVisibility() below.
  updateBpFieldsVisibility(age);

  // Hide welcome message
  $("#welcomeMessage").hide();
  $("#mainContent").fadeIn();

  $("#vitalSignsForm")[0].reset();

  $("#global-patient-id").val(patientId);
  $("#global-user-id").val(userId);
  $("#global-service-id").val(serviceId);

  const today = new Date().toISOString().split("T")[0];

  // Client from a previous date → show the record-date picker,
  // defaulting to their last visit date (never in the future)
  const lastVisitDate = lastVisit.includes(" ")
    ? lastVisit.split(" ")[0]
    : lastVisit.split("T")[0];
  const isPastClient = lastVisitDate && lastVisitDate !== today;

  $("#vital-date").attr("max", today);

  if (isPastClient) {
    $("#vital-date").val(lastVisitDate);
    $("#record-date-card").removeClass("d-none");
  } else {
    $("#vital-date").val(today);
    $("#record-date-card").addClass("d-none");
  }

  const recordDate = $("#vital-date").val() || today;

  // MODIFIED: was `(Age: ${age})` - a bare whole-year number, so a 3-month-old
  // showed "0" with no unit. Now shows days/months/years via formatAgeDisplay().
  $("#patientNameHeader").html(
    `<i class="mx-2 fas fa-user-md me-2"></i>Patient: <font class="fw-bold">${patientId} </font>- ${beneficiary} (Age: <font color="salmon">${formatAgeDisplay(birthDate, age)}</font>)`,
  );

  // MODIFIED: pass the record date, so only that date's vitals are loaded
  // and the form stays blank when there are none.
  loadExistingVitals(patientId, recordDate);
  loadVitalsHistoryTable(patientId);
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

  checkTodayVitals(patientId, recordDate);

  // Load complaints dynamically
  loadPlaintes(patientId, serviceId, recordDate);

  $("#vitals-tab").tab("show");

  console.log(
    $("#global-patient-id").val(),
    $("#global-user-id").val(),
    $("#global-service-id").val(),
  );
});

/* ===============================
       RECORD DATE CHANGE
       Reload complaints + saved-vitals check for the picked date
    ================================ */
$(document).on("change", "#vital-date", function () {
  const patientId = $("#global-patient-id").val();
  const serviceId = $("#global-service-id").val();
  const date = $(this).val();

  if (!patientId || !date) return;

  checkTodayVitals(patientId, date);

  /* ---------------------------------------------------------------------
   * ADDED: reload the vitals for the newly picked date.
   *
   * Previously changing the record date left whatever was already in the
   * form on screen, so the values shown could belong to a different date
   * than the one about to be saved against.
   *
   * loadExistingVitals() blanks the form first, so switching to a date
   * with no vitals correctly leaves it empty for fresh entry.
   * ------------------------------------------------------------------ */
  loadExistingVitals(patientId, date);

  loadPlaintes(patientId, serviceId, date);
});

/* =============================================================================
   ADDED: live "which category does this value fall into" badges.

   THE PROBLEM THIS SOLVES
   -----------------------
   The BMI Categories / Pain Scale cards in the right-hand "Clinical Reference"
   panel show the full legend (all four BMI bands, all three pain bands), but
   they don't say which ONE applies to the number just entered. Reading 27.2 or
   2 off the input and matching it against a legend elsewhere is exactly the
   extra step a nurse should not have to take mid-consultation.

   THE FIX
   -------
   As soon as BMI or Pain has a value, a small badge appears directly on that
   card naming the matching category, colour-matched to the legend
   (info/success/warning/danger) so it reads at a glance. Empty or invalid
   values hide the badge rather than showing something misleading.

   Boundaries match the legend exactly:
     BMI:   <18.5 Underweight | 18.5-24.9 Normal | 25-29.9 Overweight | >=30 Obese
     Pain:  0-3 Mild | 4-6 Moderate | 7-10 Severe
============================================================================= */

// Shared by both badges: set text + Bootstrap color class, or hide if null.
function setConditionBadge($badge, text, colorClass) {
  if (text === null) {
    $badge.addClass("d-none").text("");
    return;
  }
  $badge
    .removeClass("d-none bg-info bg-success bg-warning bg-danger")
    .addClass(colorClass + " text-white")
    .text(text);
}

function bmiCategoryFor(bmi) {
  if (bmi < 18.5) return ["Underweight", "bg-info"];
  if (bmi < 25) return ["Normal", "bg-success"];
  if (bmi < 30) return ["Overweight", "bg-warning"];
  return ["Obese", "bg-danger"];
}

function painCategoryFor(pain) {
  if (pain <= 3) return ["Mild", "bg-success"];
  if (pain <= 6) return ["Moderate", "bg-warning"];
  return ["Severe", "bg-danger"];
}

/* ===============================
       BMI AUTO CALCULATION
    ================================ */
$("#vital-weight, #vital-height").on("input", function () {
  const height = parseFloat($("#vital-height").val());
  const weight = parseFloat($("#vital-weight").val());
  const $badge = $("#vital-bmi-category");

  if (height && weight) {
    const bmi = weight / Math.pow(height / 100, 2);
    $("#vital-bmi").val(bmi.toFixed(1));

    // ADDED: show which BMI category this computed value falls into.
    const [label, colorClass] = bmiCategoryFor(bmi);
    setConditionBadge($badge, label, colorClass);
  } else {
    $("#vital-bmi").val("");
    // ADDED: no height/weight yet -> nothing to judge, hide the badge.
    setConditionBadge($badge, null);
  }
});

/* -----------------------------------------------------------------------------
 * ADDED: Pain Scale badge, live as the nurse types.
 *
 * Pain has no derived-value trigger like BMI does (it is typed directly), so
 * this is its own "input" handler rather than being folded into the one above.
 * -------------------------------------------------------------------------- */
$("#vital-pain").on("input", function () {
  const pain = parseFloat($(this).val());
  const $badge = $("#vital-pain-category");

  if (!isNaN(pain) && pain >= 0 && pain <= 10) {
    const [label, colorClass] = painCategoryFor(pain);
    setConditionBadge($badge, label, colorClass);
  } else {
    setConditionBadge($badge, null);
  }
});

/* =============================================================================
   ADDED: condition badges for the remaining vitals - Temperature, Oxygen,
   Blood Pressure (Systolic+Diastolic), Heart Rate, Respiration Rate, MUAC.

   Same pattern as BMI/Pain above: a *CategoryFor() function returns
   [label, colorClass], an "input" handler calls setConditionBadge() with it
   or with null to hide the badge when the field is empty/invalid.

   THRESHOLDS - WHERE THEY COME FROM AND THEIR LIMITS
   ----------------------------------------------------
   Temperature, Oxygen, Heart Rate and Respiration Rate use the SAME normal
   bands already printed in this page's own "Normal Ranges" reference card
   (see triage-consult.php - Temperature 36.1-37.2C, Oxygen 95-100%, Heart
   Rate 60-100 bpm, Respiration 12-20/min), with standard clinical bands added
   above and below that normal range. These are general adult clinical
   reference ranges, not a substitute for this facility's own protocol.

   Blood Pressure uses standard AHA adult categories (Normal / Elevated /
   High Stage 1 / High Stage 2 / Hypertensive Crisis / Low), judged from
   systolic AND diastolic TOGETHER - see bpCategoryFor() below for why.

   MUAC is the one that needs the most caution: malnutrition cutoffs are
   different for children under 5 and for adults, and this facility's own
   national protocol may use different exact cutoff values than the WHO
   reference figures used here. See muacCategoryFor() below for the full
   explanation - treat this one badge as a starting point to verify, not a
   ready-to-trust clinical rule.
============================================================================= */

function tempCategoryFor(temp) {
  if (temp < 35.0) return ["Hypothermia", "bg-info"];
  if (temp < 36.1) return ["Low", "bg-info"];
  if (temp <= 37.2) return ["Normal", "bg-success"];
  if (temp <= 38.0) return ["Elevated", "bg-warning"];
  return ["Fever", "bg-danger"];
}

function oxygenCategoryFor(spo2) {
  if (spo2 < 90) return ["Severe Hypoxemia", "bg-danger"];
  if (spo2 < 95) return ["Low", "bg-warning"];
  return ["Normal", "bg-success"];
}

function heartRateCategoryFor(hr) {
  if (hr < 60) return ["Bradycardia", "bg-info"];
  if (hr <= 100) return ["Normal", "bg-success"];
  return ["Tachycardia", "bg-danger"];
}

function respirationCategoryFor(rr) {
  if (rr < 12) return ["Low", "bg-info"];
  if (rr <= 20) return ["Normal", "bg-success"];
  return ["High", "bg-danger"];
}

/* -----------------------------------------------------------------------------
 * ADDED: Blood Pressure category - standard AHA adult categories.
 *
 * Judged from systolic AND diastolic TOGETHER, not independently: a systolic
 * of 150 with a diastolic of 70 is still clinically High (Stage 2), even
 * though 70 alone reads as normal. Whichever value would push the reading
 * into a higher-severity category wins - checked crisis-first, down to low.
 *
 * Standard adult categories (mmHg):
 *   Hypertensive Crisis: systolic > 180 or diastolic > 120
 *   High (Stage 2):       systolic >= 140 or diastolic >= 90
 *   High (Stage 1):       systolic >= 130 or diastolic >= 80
 *   Elevated:              systolic 120-129 and diastolic < 80
 *   Normal:                 systolic < 120 and diastolic < 80
 *   Low:                    systolic < 90 or diastolic < 60
 *
 * Returns null if neither value is present - there is nothing to judge yet.
 * -------------------------------------------------------------------------- */
function bpCategoryFor(systolic, diastolic) {
  const hasSys = !isNaN(systolic);
  const hasDia = !isNaN(diastolic);
  if (!hasSys && !hasDia) return null;

  // Treat a missing half as "not contributing" rather than 0, so a lone
  // systolic or diastolic value can still be judged on its own.
  const sys = hasSys ? systolic : -Infinity;
  const dia = hasDia ? diastolic : -Infinity;
  const sysLow = hasSys ? systolic : Infinity;
  const diaLow = hasDia ? diastolic : Infinity;

  if (sys > 180 || dia > 120) return ["Hypertensive Crisis", "bg-danger"];
  if (sys >= 140 || dia >= 90) return ["High (Stage 2)", "bg-danger"];
  if (sys >= 130 || dia >= 80) return ["High (Stage 1)", "bg-warning"];
  if (sysLow < 90 || diaLow < 60) return ["Low", "bg-info"];
  if (sys >= 120) return ["Elevated", "bg-warning"];
  return ["Normal", "bg-success"];
}

/* -----------------------------------------------------------------------------
 * ADDED: MUAC (malnutrition screening) category.
 *
 * CAUTION - read before trusting this badge clinically:
 *
 * MUAC (Mid-Upper Arm Circumference) is used to screen for acute malnutrition,
 * but the cutoff values are different for children under 5 and for adults, and
 * different guidelines (WHO vs national protocols) can set slightly different
 * exact numbers. This function makes a best effort using the patient's age -
 * already captured in #global-patient-age when a client is selected in the
 * sidebar - to pick between the two cutoff sets below:
 *
 *   Children under 5 (WHO, cm):  <11.5 Severe Acute Malnutrition (SAM)
 *                                 11.5-<12.5 Moderate Acute Malnutrition (MAM)
 *                                 >=12.5 Normal
 *   Adults (WHO reference, cm):  <21 Severe Undernutrition
 *                                 21-<23 Moderate Undernutrition
 *                                 >=23 Normal
 *
 * If age is missing or looks invalid, this falls back to the adult cutoffs
 * rather than guessing - a wrong "child" reading on an adult (or vice versa)
 * is the more dangerous mistake.
 *
 * VERIFY THESE NUMBERS against your facility's actual protocol (e.g. Rwanda
 * MoH IMCI guidelines) before relying on this badge for a real malnutrition
 * decision - it is a starting point, not a substitute for that protocol.
 * -------------------------------------------------------------------------- */
function muacCategoryFor(muac, ageYears) {
  const isChild = typeof ageYears === "number" && !isNaN(ageYears) && ageYears < 5;

  if (isChild) {
    if (muac < 11.5) return ["Severe Malnutrition", "bg-danger"];
    if (muac < 12.5) return ["Moderate Malnutrition", "bg-warning"];
    return ["Normal", "bg-success"];
  }

  if (muac < 21) return ["Severe Undernutrition", "bg-danger"];
  if (muac < 23) return ["Moderate Undernutrition", "bg-warning"];
  return ["Normal", "bg-success"];
}

/* ===============================
       PREVIOUS VITAL SIGNS TABLE
   ===============================
 * The same history the Triage tab shows (app/views/triage.php), rendered here
 * under the action buttons.
 *
 * Every badge comes from the *CategoryFor() helpers above - the very same ones
 * the live entry form uses - rather than a second copy of the thresholds. That
 * is deliberate: a history row and the form must never disagree about what
 * counts as High, Low or Normal for the same number.
 */
function historyBadge(value, category) {
  if (value === null || value === undefined || value === "") return "-";
  if (!category) return value;
  const [label, colorClass] = category;
  return (
    '<span class="badge ' + colorClass + ' text-white" title="' + label + '">' +
    value +
    "</span>"
  );
}

function loadVitalsHistoryTable(patientId) {
  const $box = $("#previous-vitals-history");
  if (!$box.length || !patientId) return;

  $.ajax({
    url: base_url + "../app/api/get_vitals_history.php",
    type: "GET",
    data: { client_id: patientId },
    dataType: "json",
    success: function (history) {
      if (!Array.isArray(history) || !history.length) {
        $box.empty();
        return;
      }

      // MUAC cutoffs differ for under-5s, so the banding needs the age that
      // was captured when this client was selected.
      const ageYears = parseFloat($("#global-patient-age").val());
      const num = (v) =>
        v === null || v === undefined || v === "" ? NaN : parseFloat(v);

      const rows = history
        .map(function (v) {
          const bmi = num(v.bmi);
          const muac = num(v.muac);
          const temp = num(v.temperature);
          const sys = num(v.systolic);
          const dia = num(v.diastolic);
          const rr = num(v.respiration_rate);
          const spo2 = num(v.oxygen);
          const pain = num(v.pain_score);
          const hr = num(v.heart_rate);
          const tension =
            v.systolic && v.diastolic ? v.systolic + "/" + v.diastolic : "";

          return (
            "<tr>" +
            "<td>" + (v.date || "-") + "</td>" +
            "<td>" + (v.poids || "-") + "</td>" +
            "<td>" + (v.taille || "-") + "</td>" +
            "<td>" + historyBadge(v.bmi, isNaN(bmi) ? null : bmiCategoryFor(bmi)) + "</td>" +
            "<td>" + historyBadge(v.muac, isNaN(muac) ? null : muacCategoryFor(muac, ageYears)) + "</td>" +
            "<td>" + historyBadge(v.temperature, isNaN(temp) ? null : tempCategoryFor(temp)) + "</td>" +
            "<td>" + historyBadge(tension, bpCategoryFor(sys, dia)) + "</td>" +
            "<td>" + historyBadge(v.respiration_rate, isNaN(rr) ? null : respirationCategoryFor(rr)) + "</td>" +
            "<td>" + historyBadge(v.oxygen, isNaN(spo2) ? null : oxygenCategoryFor(spo2)) + "</td>" +
            "<td>" + historyBadge(v.pain_score, isNaN(pain) ? null : painCategoryFor(pain)) + "</td>" +
            "<td>" + historyBadge(v.heart_rate, isNaN(hr) ? null : heartRateCategoryFor(hr)) + "</td>" +
            "</tr>"
          );
        })
        .join("");

      $box.html(
        '<div class="card mt-4">' +
          '<div class="card-header bg-secondary text-white">Previous Vital Signs</div>' +
          '<div class="card-body p-0">' +
            '<div class="table-responsive">' +
              '<table class="table table-sm table-striped m-0 text-center align-middle">' +
                "<thead><tr>" +
                  "<th>Date</th><th>Poids</th><th>Taille</th><th>BMI</th>" +
                  "<th>MUAC</th><th>Temp</th><th>Tension</th><th>Resp. Rate</th>" +
                  "<th>Oxygen</th><th>Pain</th><th>Heart Rate</th>" +
                "</tr></thead>" +
                "<tbody>" + rows + "</tbody>" +
              "</table>" +
            "</div>" +
          "</div>" +
        "</div>"
      );
    },
    error: function (xhr) {
      console.error("Failed to load vital signs history:", xhr.responseText);
      // Clear rather than leave the previous patient's history on screen.
      $box.empty();
    },
  });
}

// Simple single-value fields: same shape as the Pain handler above.
$("#vital-temp").on("input", function () {
  const v = parseFloat($(this).val());
  const $badge = $("#vital-temp-category");
  if (!isNaN(v)) {
    const [label, colorClass] = tempCategoryFor(v);
    setConditionBadge($badge, label, colorClass);
  } else {
    setConditionBadge($badge, null);
  }
});

$("#vital-oxygen").on("input", function () {
  const v = parseFloat($(this).val());
  const $badge = $("#vital-oxygen-category");
  if (!isNaN(v) && v >= 0) {
    const [label, colorClass] = oxygenCategoryFor(v);
    setConditionBadge($badge, label, colorClass);
  } else {
    setConditionBadge($badge, null);
  }
});

$("#vital-heart").on("input", function () {
  const v = parseFloat($(this).val());
  const $badge = $("#vital-heart-category");
  if (!isNaN(v) && v > 0) {
    const [label, colorClass] = heartRateCategoryFor(v);
    setConditionBadge($badge, label, colorClass);
  } else {
    setConditionBadge($badge, null);
  }
});

$("#vital-respiration").on("input", function () {
  const v = parseFloat($(this).val());
  const $badge = $("#vital-respiration-category");
  if (!isNaN(v) && v > 0) {
    const [label, colorClass] = respirationCategoryFor(v);
    setConditionBadge($badge, label, colorClass);
  } else {
    setConditionBadge($badge, null);
  }
});

/* -----------------------------------------------------------------------------
 * ADDED: MUAC handler - reads the patient's age from #global-patient-age
 * (already stored there when a client is selected - see the ok-btn handler)
 * so muacCategoryFor() can choose between child and adult cutoffs.
 * -------------------------------------------------------------------------- */
$("#vital-muac").on("input", function () {
  const v = parseFloat($(this).val());
  const $badge = $("#vital-muac-category");
  if (!isNaN(v) && v > 0) {
    const ageYears = parseFloat($("#global-patient-age").val());
    const [label, colorClass] = muacCategoryFor(v, ageYears);
    setConditionBadge($badge, label, colorClass);
  } else {
    setConditionBadge($badge, null);
  }
});

/* -----------------------------------------------------------------------------
 * ADDED: Blood Pressure handler - shared by both Systolic and Diastolic, so
 * either field changing recomputes the SAME category and writes it to BOTH
 * badges, keeping the two cards in sync (see bpCategoryFor() above for why
 * they must not be judged independently).
 * -------------------------------------------------------------------------- */
$("#vital-systolic, #vital-diastolic").on("input", function () {
  const sys = parseFloat($("#vital-systolic").val());
  const dia = parseFloat($("#vital-diastolic").val());
  const result = bpCategoryFor(sys, dia);

  const $sysBadge = $("#vital-systolic-category");
  const $diaBadge = $("#vital-diastolic-category");

  if (result) {
    const [label, colorClass] = result;
    setConditionBadge($sysBadge, label, colorClass);
    setConditionBadge($diaBadge, label, colorClass);
  } else {
    setConditionBadge($sysBadge, null);
    setConditionBadge($diaBadge, null);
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
    // ADDED: skip fields that are currently hidden (e.g. Systolic/Diastolic hidden
    // for a PCIME patient under 5 - see updateBpFieldsVisibility()). A hidden field
    // is neither required nor sent to the server.
    if (!$(this).is(":visible")) {
      return; // continue loop
    }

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
      // ADDED: same age used by updateBpFieldsVisibility() to hide/skip
      // Systolic & Diastolic for a PCIME patient under 5 - passed through
      // so the server can drop the SAME two fields from its own mandatory
      // list instead of rejecting the save with "All vitals are mandatory"
      // (see save_input_vitals.php's $required_vitals check).
      age: $("#global-patient-age").val(),
    }),
    success: function (resp) {
      if (resp.status === "success") {
        showAlert("Vitals saved successfully!", "success");

        /* -------------------------------------------------------------
         * ADDED: refresh the patient list in the sidebar.
         *
         * The V. Sign column is drawn from data fetched when the list was
         * loaded, so without this the row for the patient just triaged
         * would keep showing "No" until the page was reloaded manually.
         *
         * refreshTriageSidebar() is defined in vitals/sections/sidenav.php
         * and published on window there. It also handles the case where a
         * search is on screen, so nothing needs to be checked here.
         *
         * The typeof guard means this file still works if it is ever loaded
         * on a page that does not include that sidebar - it simply skips
         * the refresh instead of throwing.
         * ------------------------------------------------------------- */
        if (typeof window.refreshTriageSidebar === "function") {
          window.refreshTriageSidebar();
        }

        // The set just saved belongs in the history table underneath.
        loadVitalsHistoryTable($("#global-patient-id").val());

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
          // MODIFIED: reload for the record date currently selected, so a
          // sync cannot pull in another date's readings.
          loadExistingVitals(patientId, $("#vital-date").val());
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
  /* ---------------------------------------------------------------------
   * MODIFIED: added a third type, "warning".
   *
   * Previously anything that was not "success" rendered red (alert-danger).
   * The "these vitals are from a previous visit" message was being passed
   * as "success", so a safety warning was showing up GREEN - which is the
   * colour the nurse reads as "all good".
   *
   * The ternaries below keep the two original types behaving exactly as
   * before, so no existing caller changes behaviour.
   * ------------------------------------------------------------------ */
  const alertClass =
    type === "success"
      ? "alert-success"
      : type === "warning"
        ? "alert-warning"
        : "alert-danger";

  const icon =
    type === "success"
      ? "fas fa-check-circle"
      : type === "warning"
        ? "fas fa-history"
        : "fas fa-exclamation-triangle";

  const container = $("#" + containerId);

  if (!container.length) return;

  container.html(`
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="${icon} me-2"></i>${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`);

  /* ---------------------------------------------------------------------
   * MODIFIED: warnings no longer auto-dismiss.
   *
   * The old code faded EVERY alert after 3 seconds. For a stale-vitals
   * warning that is far too short - the nurse can easily be looking at the
   * patient rather than the screen and miss it entirely, then save last
   * visit's blood pressure as today's reading.
   *
   * Warnings now stay until the nurse dismisses them with the X.
   * Success and error messages keep the original 3 second behaviour.
   * ------------------------------------------------------------------ */
  if (type === "warning") return;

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
document
  .getElementById("saveMedicalHistory")
  .addEventListener("click", function () {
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
  formData.append("date", $("#vital-date").val());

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
