(function () {
  "use strict";

  const root = (typeof base_url === "string"
    ? base_url : "/hie/medisoft/");

  const api = root + "app/api/edencare_backend.php";
  const statusApi = root + "care/api/eden_visit_status.php";

  let csrf = "";
  let selected = null;
  let busy = false;
  let verified = false;
  let authorization = "";
  let otpSession = "";
  let reservation = null;

  const dialog = document.createElement("dialog");
  dialog.id = "edenExistingVisitDialog";
  dialog.style.cssText =
    "width:min(94vw,550px);border:0;border-radius:12px;" +
    "padding:24px;box-shadow:0 15px 60px #0004;";

  dialog.innerHTML = `
    <h3>Eden Care — Existing Patient Visit</h3>
    <p id="eePatient"></p>
    <p id="eeMessage" role="status" aria-live="polite"></p>

    <label>Affiliation number</label>
    <input id="eeMember" class="form-control mb-3"
           autocomplete="off">

    <label>Visit type</label>
    <select id="eeType" class="form-control mb-3">
      <option value="Outpatient">Outpatient</option>
      <option value="Inpatient">Inpatient</option>
    </select>

    <button type="button" id="eeSend"
            class="btn btn-outline-primary mb-3">
      Send OTP
    </button>

    <div id="eeOtpArea" hidden>
      <label>OTP received by patient</label>
      <input id="eeOtp" class="form-control mb-2"
             inputmode="numeric" autocomplete="one-time-code">
      <button type="button" id="eeVerify"
              class="btn btn-primary mb-3">
        Verify OTP and Eligibility
      </button>
    </div>

    <div id="eeStartArea" hidden>
      <label>Cause of visit</label>
      <select id="eeCause" class="form-control mb-3">
        <option value="">Select cause</option>
        <option value="Illness">Illness</option>
        <option value="Injury">Injury</option>
        <option value="Accident">Accident</option>
      </select>
      <button type="button" id="eeStart"
              class="btn btn-success">
        Resume Start Visit
      </button>
    </div>

    <button type="button" id="eeClose"
            class="btn btn-secondary mt-3">
      Close
    </button>
  `;

  document.body.appendChild(dialog);

  const el = id => document.getElementById(id);
  const message = text => { el("eeMessage").textContent = text; };

  async function post(action, fields) {
    if (!csrf) {
      const response = await fetch(api + "?action=csrf", {
        credentials: "same-origin", cache: "no-store"
      });
      const data = await response.json();
      if (!response.ok || data.success !== true ||
          data.enabled !== true || !data.csrf_token) {
        throw new Error(data.message || "Eden Care unavailable.");
      }
      csrf = data.csrf_token;
    }

    const response = await fetch(api, {
      method: "POST",
      credentials: "same-origin",
      cache: "no-store",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": csrf
      },
      body: JSON.stringify({ action, ...fields })
    });

    const result = await response.json();
    if (!response.ok || result.success !== true) {
      throw new Error(result.message || "Eden Care request failed.");
    }
    return result;
  }

  function dataOf(result) {
    return result.data?.data || result.data || {};
  }

  async function run(button, job) {
    if (busy) return;
    busy = true;
    button.disabled = true;
    try {
      await job();
    } catch (error) {
      message(error.message || "Operation failed.");
    } finally {
      busy = false;
      button.disabled = false;
    }
  }

  function reset() {
    verified = false;
    authorization = "";
    otpSession = "";
    reservation = null;
    el("eeMember").value = "";
    el("eeOtp").value = "";
    el("eeCause").value = "";
    el("eeOtpArea").hidden = true;
    el("eeStartArea").hidden = true;
    message("Verify the patient's membership before starting care.");
  }

  document.addEventListener("click", event => {
    const button = event.target.closest(".eden-existing-btn");
    if (!button) return;

    event.preventDefault();
    selected = {
      patientId: Number(button.dataset.patient),
      name: button.dataset.name || "",
      gender: button.dataset.gender || ""
    };

    reset();
    el("eePatient").textContent =
      selected.name + " — Patient " + selected.patientId;
    dialog.showModal();
  });

  el("eeClose").addEventListener("click", () => {
    if (!busy) dialog.close();
  });

  for (const id of ["eeMember", "eeType"]) {
    el(id).addEventListener("change", resetVerification);
  }

  function resetVerification() {
    verified = false;
    authorization = "";
    otpSession = "";
    reservation = null;
    el("eeOtpArea").hidden = true;
    el("eeStartArea").hidden = true;
    message("Membership or visit type changed. Verify again.");
  }

  el("eeSend").addEventListener("click", () => {
    run(el("eeSend"), async () => {
      resetVerification();
      const member = el("eeMember").value.trim();
      if (!/^[A-Za-z0-9-]{3,50}$/.test(member)) {
        throw new Error("Enter a valid Eden Care affiliation number.");
      }

      message("Requesting OTP...");
      const result = await post("send_otp", {
        member_number: member
      });
      otpSession = String(dataOf(result).session_id ||
                          dataOf(result).sessionId || "");
      if (!otpSession) throw new Error("OTP session missing.");

      el("eeOtpArea").hidden = false;
      message("OTP sent. Ask the patient for the verification code.");
    });
  });

  el("eeVerify").addEventListener("click", () => {
    run(el("eeVerify"), async () => {
      const otp = el("eeOtp").value.trim();
      if (!otpSession || !/^\d{4,12}$/.test(otp)) {
        throw new Error("Enter the valid OTP.");
      }

      message("Verifying OTP...");
      const verification = await post("verify_otp", {
        session_id: otpSession,
        otp,
        visit_type: el("eeType").value
      });

      authorization = String(
        dataOf(verification).authorization_code ||
        dataOf(verification).auth_code || ""
      );
      if (!authorization) throw new Error("Authorization missing.");

      message("Checking eligibility...");
      const check = await post("check_eligibility", {
        auth_code: authorization
      });
      if (check.eligible !== true) {
        throw new Error("Patient eligibility not approved.");
      }

      verified = true;
      el("eeOtp").value = "";
      message("Eligibility verified. Checking saved visit...");

      const statusResponse = await fetch(statusApi, {
        method: "POST",
        credentials: "same-origin",
        cache: "no-store",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ patient_id: selected.patientId })
      });

      const status = await statusResponse.json();
      if (!statusResponse.ok || status.success !== true) {
        throw new Error("Unable to check the existing visit.");
      }

      if (status.visit_status === "confirmed") {
        message("Ginja Visit Started — this visit is already confirmed.");
        return;
      }

      if (status.visit_status !== "reserved" ||
          !Number.isSafeInteger(Number(status.reservation_id)) ||
          Number(status.reservation_id) <= 0) {
        throw new Error(
          "No safe pending reservation found. Do not create a duplicate visit."
        );
      }

      reservation = Number(status.reservation_id);
      el("eeStartArea").hidden = false;
      message("Existing reservation #" + reservation +
              " found. Ready to recover and start.");
    });
  });

  el("eeStart").addEventListener("click", () => {
    run(el("eeStart"), async () => {
      if (!verified || !reservation || !authorization) {
        throw new Error("Verify OTP and reservation first.");
      }

      const cause = el("eeCause").value;
      if (!["Illness", "Injury", "Accident"].includes(cause)) {
        throw new Error("Select the cause of visit.");
      }

      const gender = selected.gender;
      if (!["Male", "Female", "Other"].includes(gender)) {
        throw new Error("Patient gender needs verification in Medisoft.");
      }

      message("Recovering existing reservation...");
      await post("recover_visit", {
        patient_id: selected.patientId,
        reservation_id: reservation
      });

      message("Submitting Start Visit to Ginja...");
      el("eeStart").disabled = true;
      el("eeStartArea").hidden = true;

      // Never automatically retry after this point.
      const result = await post("start_visit", {
        authorization_code: authorization,
        cause_of_visit: cause,
        registered_gender: gender,
        visit_type: el("eeType").value === "Outpatient"
          ? "OUTPATIENT" : "INPATIENT"
      });

      const confirmed = dataOf(result);

      if (confirmed.status !== "confirmed" ||
          !(confirmed.ginja_visit_id || confirmed.visit_code)) {
        throw new Error(
          "Confirmation not available. Check visit status; do not retry."
        );
      }

      message("✓ Ginja Visit Started. Refresh the OPD Worklist.");
      reservation = null;
      verified = false;
    }).catch(() => {});
  });
})();
