// App root derived from this script's own URL (captured while it's still
// the currently-executing script) instead of a hardcoded install path, so
// requests below still resolve after the app is moved to a different
// vhost/directory.
const _followupAppRoot = (() => {
  const src = document.currentScript && document.currentScript.src;
  if (!src) return "";
  const path = new URL(src).pathname;
  const marker = "/anc/js/followup.js";
  const idx = path.indexOf(marker);
  return idx !== -1 ? path.substring(0, idx) : "";
})();

const visitType = document.getElementById("visit_type");
const visitDiv = document.getElementById("visit_div");
const healthConcernDiv = document.getElementById("health_concern_div");
const visitLabel = document.getElementById("visit_label");
const healthConcernDetails = document.getElementById("health_concern_details");

visitType.addEventListener("change", function () {
  const selected = this.value.trim();

  // Only show when "Visit Due to Health Concern (Non-standard)" is chosen
  if (selected === "Visit Due to Health Concern (Non-standard)") {
    visitDiv.style.display = "block";
    healthConcernDiv.style.display = "block";
    visitLabel.required = true;
    healthConcernDetails.required = true;
  } else if (
    selected === "Routine ANC Checkup (Standard)" ||
    selected === "Continuing Care Visit (Non-standard)"
  ) {
    visitDiv.style.display = "block";
    healthConcernDiv.style.display = "none";
    visitLabel.required = true;
    healthConcernDetails.required = false;
    healthConcernDetails.value = "";
  } else {
    visitDiv.style.display = "none";
    healthConcernDiv.style.display = "none";
    visitLabel.required = false;
    healthConcernDetails.required = false;
    visitLabel.value = "";
    healthConcernDetails.value = "";
  }
});

$(function () {
  ancGuardPatientDetails(() => {});
  $("input[name=consultation_id]").val(ancGetConsultationId() || "");
  bindFollowupPackage();
  loadFollowups();
});

function loadFollowups() {
  const filters = { patient_id: ancGetPatientId() };
  const cid = ancGetConsultationId();
  if (cid) filters.consultation_id = cid;
  ancList("anc_followup", filters, function (err, rows) {
    if (err) {
      alert(err);
      return;
    }
    const $tb = $("#tbl-followups").empty();
    if (!rows || !rows.length) {
      $tb.append('<tr><td colspan="7"><em>No records</em></td></tr>');
      return;
    }
    rows.forEach((r, index) => {
      const actions = `
          <div class="text-end d-flex gap-2 justify-content-end">
            <button class="btn btn-sm btn-outline-primary" data-edit="${
              r.consultation_id || ""
            }">Edit</button>
            <button class="btn btn-sm btn-outline-info" data-view="${
              r.anc_followup_id
            }" data-cid="${r.consultation_id || ""}">View</button>
            <button class="btn btn-sm btn-outline-danger" data-del="${
              r.anc_followup_id
            }">Delete</button>
          </div>`;
      $tb.append(`
          <tr>
            <td>${index + 1}</td>
            <td>${r.visit_type || ""}</td>
            <td>${r.visit_label || ""}</td>
            <td>${r.followup_date || ""}</td>
            <td>${r.rendezvous || ""}</td>
            <td>${r.is_risky || ""}</td>
            <td class="text-end">${actions}</td>
          </tr>`);
    });
    $tb.find("button[data-del]").on("click", function () {
      const id = parseInt(this.getAttribute("data-del"), 10);
      if (confirm("Delete this follow-up?")) {
        ancDelete("anc_followup", id, function (err) {
          if (err) {
            alert(err);
            return;
          }
          loadFollowups();
        });
      }
    });
    $tb.find("button[data-edit]").on("click", function () {
      const ecid = parseInt(this.getAttribute("data-edit") || "0", 10);
      editFollowupPackage(ecid);
    });
    $tb.find("button[data-view]").on("click", function () {
      const cid = parseInt(this.getAttribute("data-cid") || "0", 10);
      showFollowupView(cid);
    });
  });
}

function editFollowupPackage(cid) {
  if (!cid) {
    alert("No consultation id");
    return;
  }
  const pid = ancGetPatientId();
  const $f = $("#form-followup-package");
  if ($f[0] && $f[0].reset) $f[0].reset();
  $f.find("[name=consultation_id]").val(cid);
  $("#pkg-pid").text(pid || "");
  $("#pkg-cid").text(cid || "");
  ancList(
    "anc_followup",
    { patient_id: pid, consultation_id: cid },
    function (err, rows) {
      if (rows && rows.length) {
        const r = rows[0];
        $f.find("[name=anc_followup_id]").val(r.anc_followup_id || "");
        $f.find("[name=visit_type]").val(r.visit_type || "");
        $f.find("[name=visit_label]").val(r.visit_label || "");
        // If DB stores label text (e.g., "First Visit"), map it back to the select by matching option text
        try {
          const sel = $f.find("[name=visit_label]")[0];
          if (sel && r.visit_label) {
            let matched = false;
            for (const opt of sel.options) {
              if ((opt.text || "").trim() === String(r.visit_label).trim()) {
                sel.value = opt.value;
                matched = true;
                break;
              }
            }
            // if still not matched, leave as-is
          }
        } catch (_) {}
        $f.find("[name=followup_date]").val(r.followup_date || "");
        $f.find("[name=rendezvous]").val(r.rendezvous || "");
        $f.find("[name=practitioner]").val(r.practitioner || "");
        $f.find("[name=practitioner_name]").val(r.practitioner_name || "");
        $f.find("[name=consultation_type]").val(r.consultation_type || "");
        $f.find("[name=is_risky]").val(r.is_risky || "");
        $f.find("[name=health_concern_details]").val(
          r.health_concern_details || ""
        );
      }
    }
  );
  ancList(
    "anc_ultrasound",
    { patient_id: pid, consultation_id: cid },
    function (err, rows) {
      if (rows && rows.length) {
        const r = rows[0];
        $f.find("[name=anc_ultrasound_id]").val(r.anc_ultrasound_id || "");
        $f.find("[name=us_lmp]").val(r.lmp || "");
        $f.find("[name=us_edd]").val(r.edd || "");
        $f.find("[name=us_pregnancy_weeks_day]").val(r.pregnancy_weeks || "");
        $f.find("[name=us_ultrasound]").val(r.ultrasound || "");
        $f.find("[name=us_ultrasound_results]").val(r.ultrasound_results || "");
        $f.find("[name=us_preg_location]").val(r.preg_location || "");
        $f.find("[name=us_fhr_present]").val(r.fhr_present || "");
        $f.find("[name=us_fhr_value]").val(r.fhr_value || "");
        $f.find("[name=us_fetuses_count]").val(r.fetuses_count || "");
        $f.find("[name=us_fetal_presentation]").val(r.fetal_presentation || "");
        $f.find("[name=us_placental_location]").val(r.placental_location || "");
        $f.find("[name=us_estimated_fetal_weight]").val(
          r.estimated_fetal_weight || ""
        );
        $f.find("[name=us_crown_rump_length]").val(r.crown_rump_length || "");
        $f.find("[name=us_afi_cm]").val(r.afi_cm || "");
        $f.find("[name=us_est_gest_age]").val(r.est_gest_age || "");
        $f.find("[name=us_ultrasound_edd]").val(r.ultrasound_edd || "");
      }
    }
  );
  ancList(
    "anc_vitals",
    { patient_id: pid, consultation_id: cid },
    function (err, rows) {
      if (rows && rows.length) {
        const r = rows[0];
        $f.find("[name=anc_vitals_id]").val(r.anc_vitals_id || "");
        $f.find("[name=vt_temperature]").val(r.temperature || "");
        $f.find("[name=vt_height_cm]").val(r.height_cm || "");
        $f.find("[name=vt_weight_kg]").val(r.weight_kg || "");
        $f.find("[name=vt_anc_bmi]").val(r.bmi || "");
        $f.find("[name=vt_bmi_status]").val(r.bmi_status || "");
        $f.find("[name=vt_muac_cm]").val(r.muac_cm || "");
        $f.find("[name=vt_rr]").val(r.rr || "");
        $f.find("[name=vt_hr]").val(r.hr || "");
        $f.find("[name=vt_bp]").val(r.bp || "");
        $f.find("[name=vt_bp_status]").val(r.bp_status || "");
        $f.find("[name=vt_fundal_height_cm]").val(r.fundal_height_cm || "");
        $f.find("[name=vt_fetal_presentation]").val(r.fetal_presentation || "");
        $f.find("[name=vt_fetal_heartbeat_bpm]").val(
          r.fetal_heartbeat_bpm || ""
        );
        $f.find("[name=vt_fetal_movement]").val(r.fetal_movement || "");
        
        // Trigger calculations after loading values
        setTimeout(() => {
          if (typeof calculateBMI === 'function') calculateBMI();
          if (typeof calculateBPStatus === 'function') calculateBPStatus();
        }, 100);
      }
    }
  );
  ancList(
    "anc_lab_panel",
    { patient_id: pid, consultation_id: cid },
    function (err, rows) {
      if (rows && rows.length) {
        const r = rows[0];
        $f.find("[name=anc_lab_panel_id]").val(r.anc_lab_panel_id || "");
        const keys = [
          "glucosuria",
          "albuminuria",
          "hiv_mother",
          "rpr_mother",
          "hepatitis_b",
          "rbc",
          "ecbu",
          "gs_rhesus",
          "hemoglobin",
          "malaria",
          "hiv_father",
          "rpr_father",
          "hepatitis_c",
          "wbc",
          "glycemia",
          "platelets",
        ];
        keys.forEach((k) => {
          const fieldName = `lp_${k}`;
          const value = r[k] || "";
          const $field = $f.find(`[name=${fieldName}]`);
          
          // Handle both input and select fields
          if ($field.is('select')) {
            $field.val(value);
          } else {
            $field.val(value);
          }
        });
        $f.find("[name=lp_additional_info]").val(r.additional_info || "");
      }
    }
  );
  ancList(
    "anc_prevention_education",
    { patient_id: pid, consultation_id: cid },
    function (err, rows) {
      if (rows && rows.length) {
        const r = rows[0];
        $f.find("[name=anc_prevention_education_id]").val(
          r.anc_prevention_education_id || ""
        );
        [
          "iron_folic",
          "mebendazole",
          "uti_treatment",
          "mms",
          "calcium",
          "mosquito_net",
        ].forEach((k) => {
          $f.find(`[name=pe_${k}]`).val(r[k] || "");
        });
        $f.find("[name=pe_visit_completed]").val(r.visit_completed || "0");
        
        // Handle Health Education checkboxes
        [
          "edu_family_planning",
          "edu_ppfp",
          "edu_malaria_prevention",
          "edu_hiv_prevention",
          "edu_nutrition",
          "edu_birth_preparedness",
          "edu_anc_calendar",
          "edu_preg_complications",
          "edu_danger_signs",
          "edu_mental_health",
          "edu_avoid_violence",
          "edu_avoid_tobacco_alcohol_meds",
          "edu_caffeine",
          "edu_hygiene",
          "vital_signs_fetched",
        ].forEach((k) => {
          const checkbox = $f.find(`[name=${k}]`)[0];
          if (checkbox) {
            checkbox.checked = (r[k] == 1 || r[k] === true);
          }
        });
      }
    }
  );
  $f.show();
}

function showFollowupPackage() {
  const $f = $("#form-followup-package");
  if ($f[0] && $f[0].reset) $f[0].reset();
  $f.find("[name=consultation_id]").val(ancGetConsultationId() || "");
  $("#pkg-pid").text(ancGetPatientId() || "");
  $("#pkg-cid").text(ancGetConsultationId() || "");
  $f.show();
  
  // Auto-calculate pregnancy weeks on form open
  setTimeout(() => {
    calculatePregnancyWeeks();
    if (typeof calculateBMI === 'function') calculateBMI();
    if (typeof calculateBPStatus === 'function') calculateBPStatus();
  }, 100);
}
function hideFollowupPackage() {
  $("#form-followup-package").hide();
}
//
function saveFollowupPackage(fu, us, vt, lp, pe) {
  console.log("Follow-up package prepared:", { fu, us, vt, lp, pe });
}

//
function bindFollowupPackage() {
  $("#form-followup-package").on("submit", function (e) {
    e.preventDefault();
    const pid = ancGetPatientId();
    if (!pid) {
      alert("No patient.");
      return;
    }
    const cid = ancGetConsultationId();
    if (!cid) {
      alert("No active consultation set. Please set active visit.");
      return;
    }
    const fd = Object.fromEntries(new FormData(this).entries());
    const fu = {
      consultation_id: cid,
      patient_id: pid,
      visit_type: fd.visit_type,
      health_concern_details: fd.health_concern_details,
      // Store the human-readable label text (e.g., "First Visit"), not the numeric value
      visit_label: (function () {
        try {
          const txt = $("#visit_label option:selected").text().trim();
          if (txt && txt !== "-- Select Visit --") return txt;
        } catch (_) {}
        return fd.visit_label; // fallback
      })(),
      followup_date: fd.followup_date,
      rendezvous: fd.rendezvous,
      practitioner: fd.practitioner,
      practitioner_name: fd.practitioner_name,
      consultation_type: fd.consultation_type,
      is_risky: fd.is_risky,
    };
    if (fd.anc_followup_id)
      fu["anc_followup_id"] = parseInt(fd.anc_followup_id, 10);
    const us = {
      consultation_id: cid,
      patient_id: pid,
      lmp: fd.us_lmp,
      edd: fd.us_edd,
      pregnancy_weeks: fd.us_pregnancy_weeks_day,
      ultrasound: fd.us_ultrasound,
      ultrasound_results: fd.us_ultrasound_results,
      preg_location: fd.us_preg_location,
      fhr_present: fd.us_fhr_present,
      fhr_value: fd.us_fhr_value,
      fetuses_count: fd.us_fetuses_count,
      fetal_presentation: fd.us_fetal_presentation,
      placental_location: fd.us_placental_location,
      estimated_fetal_weight: fd.us_estimated_fetal_weight,
      crown_rump_length: fd.us_crown_rump_length,
      afi_cm: fd.us_afi_cm,
      est_gest_age: fd.us_est_gest_age,
      ultrasound_edd: fd.us_ultrasound_edd,
    };
    // If weeks missing, compute from LMP as a safe fallback
    if (!us.pregnancy_weeks && us.lmp) {
      try {
        const lmpDate = new Date(us.lmp);
        const today = new Date();
        const diffMs = today - lmpDate;
        if (!isNaN(diffMs)) {
          const weeks = Math.floor(diffMs / (7 * 24 * 60 * 60 * 1000));
          us.pregnancy_weeks = weeks;
        }
      } catch (_) {}
    }
    if (fd.anc_ultrasound_id)
      us["anc_ultrasound_id"] = parseInt(fd.anc_ultrasound_id, 10);
    const vt = {
      consultation_id: cid,
      patient_id: pid,
      temperature: fd.vt_temperature,
      height_cm: fd.vt_height_cm,
      weight_kg: fd.vt_weight_kg,
      bmi: fd.vt_anc_bmi,
      bmi_status: fd.vt_bmi_status,
      muac_cm: fd.vt_muac_cm,
      rr: fd.vt_rr,
      hr: fd.vt_hr,
      bp: fd.vt_bp,
      bp_status: fd.vt_bp_status,
      fundal_height_cm: fd.vt_fundal_height_cm,
      fetal_presentation: fd.vt_fetal_presentation,
      fetal_heartbeat_bpm: fd.vt_fetal_heartbeat_bpm,
      fetal_movement: fd.vt_fetal_movement,
    };
    if (fd.anc_vitals_id) vt["anc_vitals_id"] = parseInt(fd.anc_vitals_id, 10);
    const lp = { consultation_id: cid, patient_id: pid };
    [
      "glucosuria",
      "albuminuria",
      "hiv_mother",
      "rpr_mother",
      "hepatitis_b",
      "rbc",
      "ecbu",
      "gs_rhesus",
      "hemoglobin",
      "malaria",
      "hiv_father",
      "rpr_father",
      "hepatitis_c",
      "wbc",
      "glycemia",
      "platelets",
    ].forEach((k) => {
      lp[k] = fd["lp_" + k] || "";
    });
    lp["additional_info"] = fd["lp_additional_info"] || "";
    if (fd.anc_lab_panel_id)
      lp["anc_lab_panel_id"] = parseInt(fd.anc_lab_panel_id, 10);
    const pe = { consultation_id: cid, patient_id: pid };

    // Preventive measures
    [
      "iron_folic",
      "mebendazole",
      "uti_treatment",
      "mms",
      "calcium",
      "mosquito_net",
    ].forEach((k) => {
      pe[k] = fd["pe_" + k] || "";
    });

    // Health education checkboxes (1 if checked, 0 if not)
    [
      "edu_family_planning",
      "edu_ppfp",
      "edu_malaria_prevention",
      "edu_hiv_prevention",
      "edu_nutrition",
      "edu_birth_preparedness",
      "edu_anc_calendar",
      "edu_preg_complications",
      "edu_danger_signs",
      "edu_mental_health",
      "edu_avoid_violence",
      "edu_avoid_tobacco_alcohol_meds",
      "edu_caffeine",
      "edu_hygiene",
      "vital_signs_fetched",
    ].forEach((k) => {
      pe[k] = fd[k] ? 1 : 0;
    });

    // Visit completed
    pe["visit_completed"] = fd["pe_visit_completed"] || 0;

    if (fd.anc_prevention_education_id)
      pe["anc_prevention_education_id"] = parseInt(
        fd.anc_prevention_education_id,
        10
      );
    saveFollowupPackage(fu, us, vt, lp, pe);

    ancSave("anc_followup", fu, function (err) {
      if (err) {
        alert("Failed to save Follow-up data: " + err);
        return;
      }
      ancSave("anc_ultrasound", us, function (err2) {
        if (err2) {
          alert("Failed to save Ultrasound data: " + err2);
          return;
        }
        ancSave("anc_vitals", vt, function (err3) {
          if (err3) {
            alert("Failed to save Vitals data: " + err3);
            return;
          }
          ancSave("anc_lab_panel", lp, function (err4) {
            if (err4) {
              alert("Failed to save Lab Panel data: " + err4);
              return;
            }
            ancSave("anc_prevention_education", pe, function (err5) {
              if (err5) {
                alert("Failed to save Prevention & Education data: " + err5);
                return;
              }
              alert("Follow-up package saved successfully!");
              hideFollowupPackage();
              loadFollowups();
            });
          });
        });
      });
    });
  });
}

function showFollowupView(cid) {
  if (!cid) {
    alert("No consultation id");
    return;
  }
  const pid = ancGetPatientId();
  const modalId = "anc-followup-view";
  const existing = document.getElementById(modalId);
  if (existing) existing.remove();
  const html = `
    <div class="modal fade" id="${modalId}" tabindex="-1">
      <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">ANC Follow-up Details</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3" id="${modalId}-body">
              <div class="col-12 text-muted">Loading...</div>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>`;
  document.body.insertAdjacentHTML("beforeend", html);
  const $body = $("#" + modalId + "-body").empty();

  // Specs define label and order per section
  const SPECS = {
    followup: [
      ["visit_type", "Visit Type"],
      ["visit_label", "Visit"],
      ["followup_date", "Date"],
      ["rendezvous", "Rendezvous"],
      ["practitioner", "Practitioner"],
      ["practitioner_name", "Practitioner Name"],
      ["consultation_type", "Consultation Type"],
      ["is_risky", "Risky"],
      ["health_concern_details", "Health Concern"],
    ],
    ultrasound: [
      ["lmp", "LMP"],
      ["edd", "EDD"],
      ["pregnancy_weeks", "Pregnancy Week(s)"],
      ["ultrasound", "Ultrasound"],
      ["ultrasound_results", "Results"],
      ["preg_location", "Pregnancy location"],
      ["fhr_present", "FHR Present"],
      ["fhr_value", "FHR"],
      ["fetuses_count", "Fetuses"],
      ["fetal_presentation", "Fetal Presentation"],
      ["placental_location", "Placental Location"],
      ["estimated_fetal_weight", "Est. Fetal Weight"],
      ["crown_rump_length", "Crown Rump Length"],
      ["afi_cm", "AFI (cm)"],
      ["est_gest_age", "Est. Gestational Age"],
      ["ultrasound_edd", "US EDD"],
    ],
    vitals: [
      ["temperature", "Temperature"],
      ["height_cm", "Height (cm)"],
      ["weight_kg", "Weight (kg)"],
      ["bmi", "BMI"],
      ["bmi_status", "BMI Status"],
      ["muac_cm", "MUAC (cm)"],
      ["rr", "Respiratory Rate"],
      ["hr", "Heart Rate"],
      ["bp", "Blood Pressure"],
      ["bp_status", "BP Status"],
      ["fundal_height_cm", "Fundal Height (cm)"],
      ["fetal_presentation", "Fetal Presentation"],
      ["fetal_heartbeat_bpm", "Fetal heart beat (b/min)"],
      ["fetal_movement", "Fetal movement"],
    ],
    lab_panel: [
      ["glucosuria", "Glucosuria"],
      ["albuminuria", "Albuminuria"],
      ["hiv_mother", "HIV (Mother)"],
      ["rpr_mother", "RPR (Mother)"],
      ["hepatitis_b", "Hepatitis B"],
      ["rbc", "RBC"],
      ["ecbu", "ECBU"],
      ["gs_rhesus", "GS Rhesus"],
      ["hemoglobin", "Hemoglobin"],
      ["malaria", "Malaria"],
      ["hiv_father", "HIV (Father)"],
      ["rpr_father", "RPR (Father)"],
      ["hepatitis_c", "Hepatitis C"],
      ["wbc", "WBC"],
      ["glycemia", "Glycemia"],
      ["platelets", "Platelets"],
      ["additional_info", "Additional Information"],
    ],
    prevent: [
      ["iron_folic", "Iron/Folic"],
      ["mebendazole", "Mebendazole"],
      ["uti_treatment", "UTI Treatment"],
      ["mms", "MMS"],
      ["calcium", "Calcium"],
      ["mosquito_net", "Mosquito Net"],
      ["visit_completed", "Visit Completed"],
      ["edu_family_planning", "Edu: Family planning"],
      ["edu_ppfp", "Edu: Post partum FP"],
      ["edu_malaria_prevention", "Edu: Malaria Prevention"],
      ["edu_hiv_prevention", "Edu: HIV Prevention"],
      ["edu_nutrition", "Edu: Nutrition"],
      ["edu_birth_preparedness", "Edu: Birth Preparedness"],
      ["edu_anc_calendar", "Edu: ANC Calendar"],
      ["edu_preg_complications", "Edu: Pregnancy complications"],
      ["edu_danger_signs", "Edu: Danger signs"],
      ["edu_mental_health", "Edu: Mental health"],
      ["edu_avoid_violence", "Edu: Avoid domestic violence"],
      ["edu_avoid_tobacco_alcohol_meds", "Edu: Avoid tobacco/alcohol/meds"],
      ["edu_caffeine", "Edu: Caffeine prevention"],
      ["edu_hygiene", "Edu: Hygiene"],
      ["vital_signs_fetched", "Vital Signs Fetched"],
    ],
  };

  function sectionCard(title, obj, spec) {
    if (!obj)
      return `<div class="col-12"><div class="card"><div class="card-header">${title}</div><div class="card-body"><em>No records</em></div></div></div>`;
    const rows = spec
      .map(([k, label]) => {
        const v = (obj[k] ?? "") === null ? "" : obj[k] ?? "";
        return `<div class="col-md-6"><div class="d-flex flex-column mb-2">
                  <div class="text-muted small">${label}</div>
                  <div class="fw-semibold">${String(v)}</div>
                </div></div>`;
      })
      .join("");
    return `<div class="col-12"><div class="card"><div class="card-header">${title}</div><div class="card-body"><div class="row">${rows}</div></div></div></div>`;
  }

  // Load and render all sections
  ancList(
    "anc_followup",
    { patient_id: pid, consultation_id: cid },
    function (err, rows) {
      $body.append(sectionCard("Follow-up", rows && rows[0], SPECS.followup));
    }
  );
  ancList(
    "anc_ultrasound",
    { patient_id: pid, consultation_id: cid },
    function (err, rows) {
      $body.append(
        sectionCard("Ultrasound", rows && rows[0], SPECS.ultrasound)
      );
    }
  );
  ancList(
    "anc_vitals",
    { patient_id: pid, consultation_id: cid },
    function (err, rows) {
      $body.append(sectionCard("Vitals", rows && rows[0], SPECS.vitals));
    }
  );
  ancList(
    "anc_lab_panel",
    { patient_id: pid, consultation_id: cid },
    function (err, rows) {
      $body.append(sectionCard("Lab Panel", rows && rows[0], SPECS.lab_panel));
    }
  );
  ancList(
    "anc_prevention_education",
    { patient_id: pid, consultation_id: cid },
    function (err, rows) {
      $body.append(
        sectionCard("Prevention & Education", rows && rows[0], SPECS.prevent)
      );
    }
  );

  const m = new bootstrap.Modal(document.getElementById(modalId));
  m.show();
}

document.getElementById("lmp").addEventListener("change", function () {
  const lmpDate = new Date(this.value);
  if (isNaN(lmpDate)) return;

  // Calculate EDD = LMP + 280 days (40 weeks)
  const eddDate = new Date(lmpDate);
  eddDate.setDate(eddDate.getDate() + 280);

  // Calculate pregnancy weeks
  const today = new Date();
  const diffInMs = today - lmpDate;
  const weeks = Math.floor(diffInMs / (7 * 24 * 60 * 60 * 1000));

  // Update fields
  document.getElementById("pregnancy_weeks_day").value = weeks >= 0 ? weeks : 0;
  document.getElementById("edd").value = eddDate.toISOString().split("T")[0];
});

document.addEventListener("DOMContentLoaded", function () {
  const ultrasoundSelect = document.getElementById("ultrasound");
  const ultrasoundSection = document.getElementById("ultrasound-section");
  const fhrSelect = document.getElementById("fhr_present");
  const fhrValueSection = document.getElementById("fhr-value-section");

  // Show/hide ultrasound section and handle order
  ultrasoundSelect.addEventListener("change", function () {
    const pid = ancGetPatientId();
    const followupDate = document.getElementById("followup_date").value || new Date().toISOString().split('T')[0];
    
    if (this.value === "Yes") {
      ultrasoundSection.style.display = "block";
      const date = new Date(followupDate);
      const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
      const period = monthNames[date.getMonth()] + '-' + date.getFullYear();
      
      $.post(_followupAppRoot + '/anc/api/insert_order.php', {
        client_id: pid,
        item: 37,
        type: 'soins',
        quantity: 1,
        unityp: 891,
        status: 'finished',
        service: 2,
        period: period,
        date: followupDate
      }).done(function(response) {
        console.log('Ultrasound order inserted:', response);
      }).fail(function(xhr) {
        console.error('Failed to insert ultrasound order:', xhr.responseText);
      });
    } else {
      ultrasoundSection.style.display = "none";
      if (this.value === "No") {
        $.post(_followupAppRoot + '/anc/api/delete_order.php', {
          client_id: pid,
          item: 37,
          date: followupDate
        }).done(function(response) {
          console.log('Ultrasound order deleted:', response);
        }).fail(function(xhr) {
          console.error('Failed to delete ultrasound order:', xhr.responseText);
        });
      }
    }
  });

  // Show/hide FHR value field
  fhrSelect.addEventListener("change", function () {
    if (this.value === "Yes") {
      fhrValueSection.style.display = "block";
    } else {
      fhrValueSection.style.display = "none";
    }
  });
});
// Rendezvous = the date of the NEXT scheduled ANC contact.
// The visit options carry the gestational week of each WHO contact (12, 20, 26,
// 30, 34, 36, 38, 40). The old code added that number of weeks to today's date,
// which put a "second visit" (20) five months out and past the EDD. Now: find the
// next contact week after the one chosen and date it from the LMP (or, without an
// LMP, from today's gestational age). If that date is already past, the field is
// left for the midwife to set by hand. (Fixed 13 Sep 2026.)
document.getElementById("visit_label").addEventListener("change", function () {
  const thisWeek = parseInt(this.value, 10);
  const followupInput = document.getElementById("followup_date");
  const rendezvousInput = document.getElementById("rendezvous");
  const note = document.getElementById("rendezvous-note");
  const say = function (t) { if (note) note.textContent = t || ""; };

  if (!thisWeek || !followupInput.value) { rendezvousInput.value = ""; say(""); return; }

  const weeks = Array.from(this.options).map(function (o) { return parseInt(o.value, 10); }).filter(function (w) { return w > 0; });
  const nextWeek = weeks.filter(function (w) { return w > thisWeek; })[0];
  if (!nextWeek) { rendezvousInput.value = ""; say("Last scheduled contact: set the next date by hand."); return; }

  const followupDate = new Date(followupInput.value + "T09:00:00");
  let target;
  const lmpEl = document.querySelector('#form-followup-package [name="us_lmp"]');
  const lmp = lmpEl && lmpEl.value ? new Date(lmpEl.value + "T09:00:00") : null;
  if (lmp && !isNaN(lmp)) {
    target = new Date(lmp); target.setDate(target.getDate() + nextWeek * 7);
  } else {
    target = new Date(followupDate); target.setDate(target.getDate() + (nextWeek - thisWeek) * 7);
  }
  if (target <= followupDate) {
    rendezvousInput.value = "";
    say("Contact at week " + nextWeek + " is already due: set the next date by hand.");
    return;
  }
  const yyyy = target.getFullYear();
  const mm = String(target.getMonth() + 1).padStart(2, "0");
  const dd = String(target.getDate()).padStart(2, "0");
  rendezvousInput.value = `${yyyy}-${mm}-${dd}T09:00`;
  say("Next contact: week " + nextWeek + (lmp ? " from the LMP" : " from today") + " — adjust if needed.");
});
