<?php
/**
 * Eden Care frontend for Medisoft registration.
 * Uses the existing #insuranceNumber field.
 */
?>

<style>
    #edenCarePanel .eden-box {
        width: 100%;
    }

    #edenCarePanel .eden-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: flex-end;
    }

    #edenCarePanel .eden-field {
        flex: 1 1 220px;
        min-width: 220px;
    }

    #edenCarePanel .eden-button-wrap {
        flex: 1 1 220px;
        min-width: 220px;
    }

    #edenCarePanel .eden-button-wrap .btn {
        width: 100%;
        white-space: nowrap;
    }

    #edenCarePanel .eden-status-row {
        margin-top: 12px;
    }

    #edenCarePanel .alert {
        margin-bottom: 0;
    }

    #edenCarePanel .eden-result {
        border: 1px solid #d9dee3;
        border-radius: 8px;
        background: #fff;
        padding: 12px;
    }

    @media (max-width: 991.98px) {
        #edenCarePanel,
        #edenCarePanel .eden-field,
        #edenCarePanel .eden-button-wrap {
            min-width: 100%;
        }
    }


    #edenCarePanel.eden-otp-active {
        flex: 0 0 100%;
        max-width: 100%;
    }

    #edenCarePanel .eden-slide {
        animation: edenSlideIn .3s ease-out;
    }

    @keyframes edenSlideIn {
        from { opacity: 0; transform: translateX(18px); }
        to   { opacity: 1; transform: translateX(0); }
    }

    #edenOtpSection {
        margin-top: 0 !important;
    }

    #edenOtpSection .eden-field,
    #edenOtpSection .eden-button-wrap {
        flex: 1 1 220px;
        min-width: 0;
    }

</style>

<div id="edenCarePanel" class="col-md-6 d-none">
    <div class="eden-box">
        <div class="eden-row">
            <div class="eden-field">
                <label for="edenVisitType" class="form-label">Visit Type</label>
                <select id="edenVisitType" class="form-select border-secondary">
                    <option value="Outpatient">Outpatient</option>
                    <option value="Inpatient">Inpatient</option>
                    <option value="Dental">Dental</option>
                    <option value="Optical">Optical</option>
                    <option value="Maternity">Maternity</option>
                    <option value="Wellness">Wellness</option>
                </select>
            </div>
            <!-- Eden Care Start Visit: Cause of Visit -->
            <div class="eden-field">
                <label for="edenCauseOfVisit" class="form-label">
                    Cause of Visit
                </label>
                <select
                    id="edenCauseOfVisit"
                    class="form-select border-secondary"
                >
                    <option value="">-- Select Cause --</option>
                    <option value="Illness">Illness</option>
                    <option value="Injury">Injury</option>
                    <option value="Accident">Accident</option>
                </select>
            </div>

            
        </div>

        <div id="edenOtpBackRow" class="d-none mb-2">
            <button type="button" id="edenOtpBack"
                    class="btn btn-link btn-sm p-0">
                ← Back to affiliation number
            </button>
        </div>

        <div id="edenOtpSection" class="eden-row d-none mt-3">
            <div class="eden-field">
                <label for="edenOtp" class="form-label">OTP Verification Code</label>
                <input
                    type="text"
                    id="edenOtp"
                    class="form-control border-secondary"
                    inputmode="numeric"
                    maxlength="12"
                    autocomplete="one-time-code"
                    placeholder="Enter OTP"
                >
            </div>

            <div class="eden-button-wrap">
                <button type="button" id="edenVerifyOtp" class="btn btn-outline-primary">
                    Verify & Confirm Eligibility
                </button>
            </div>
        </div>

        <!-- Recover an existing Eden Care registration -->
        <div class="eden-status-row">
            <button
                type="button"
                id="edenResumeVisit"
                class="btn btn-outline-secondary btn-sm"
            >
                Check Existing Visit
            </button>
        </div>

        <div id="edenStatusWrapper" class="eden-status-row d-none">
            <div id="edenCareStatus" class="alert alert-info py-2" role="status" aria-live="polite"></div>
        </div>

        <div id="edenEligibilityDetails" class="eden-status-row d-none">
            <div class="eden-result">
                <strong>Coverage Result</strong>
                <div id="edenEligibilityText" class="mt-1"></div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const insurance = document.getElementById("insurance");
    const insuranceNumber = document.getElementById("insuranceNumber");
    const saveBtn = document.getElementById("savePatient");

    const panel = document.getElementById("edenCarePanel");
    const visitType = document.getElementById("edenVisitType");
    const checkBtn = document.createElement("button");
    const otpSection = document.getElementById("edenOtpSection");
    const otpBackRow = document.getElementById("edenOtpBackRow");
    const otpBack = document.getElementById("edenOtpBack");
    const otpInput = document.getElementById("edenOtp");
    const verifyBtn = document.getElementById("edenVerifyOtp");
    const statusBox = document.getElementById("edenCareStatus");
    const statusWrapper = document.getElementById("edenStatusWrapper");
    const details = document.getElementById("edenEligibilityDetails");
    const detailsText = document.getElementById("edenEligibilityText");

    if (!insurance || !insuranceNumber || !saveBtn || !panel) {
        return;
    }

    const endpoint =
        (typeof base_url === "string" ? base_url : "/hie/medisoft/") +
        "app/api/edencare_backend.php";

    let csrfToken = "";
    let otpSessionId = "";
    let authorizationCode = "";
    let verifiedNumber = "";
    let eligible = false;
    let busy = false;
    let requestVersion = 0;
    let autoCheckTimer = null;
    let lastRequestedNumber = "";
    let requestPending = false;

    const insuranceField =
        insurance.closest(".col-md-4, .col-md-3, .col-12");
    const insuranceNumberField =
        insuranceNumber.closest(".col-md-4, .col-md-3, .col-12");

    const numberLabel = document.querySelector('label[for="insuranceNumber"]');
    const originalLabel = numberLabel
        ? numberLabel.textContent
        : "Insurance / Card Number";

    const originalParent = insuranceNumberField.parentNode;
    const numberMarker = document.createComment("eden-insurance-number-marker");
    const panelMarker = document.createComment("eden-panel-marker");

    originalParent.insertBefore(numberMarker, insuranceNumberField);
    panel.parentNode.insertBefore(panelMarker, panel);

    const isEden = () =>
        insurance.value.trim().toLowerCase() === "eden care";

    function showStatus(message, type = "info") {
        statusWrapper.classList.remove("d-none");
        statusBox.className = "alert alert-" + type + " py-2";
        statusBox.textContent = message;
    }

    function hideStatus() {
        statusWrapper.classList.add("d-none");
        statusBox.textContent = "";
    }

    function canSaveEden() {
        return (
            eligible &&
            !busy &&
            verifiedNumber !== "" &&
            verifiedNumber === insuranceNumber.value.trim()
        );
    }

    function protectSave() {
        if (isEden() && !canSaveEden()) {
            saveBtn.disabled = true;
        }
    }

    function showOtpStep() {
        if (insuranceField) insuranceField.classList.add("d-none");
        if (insuranceNumberField) insuranceNumberField.classList.add("d-none");

        panel.classList.remove("col-md-6");
        panel.classList.add("col-12", "eden-otp-active", "eden-slide");

        const firstRow = panel.querySelector(".eden-row");
        if (firstRow) firstRow.classList.add("d-none");

        otpBackRow.classList.remove("d-none");
        otpSection.classList.remove("d-none");
    }

    function showInsuranceStep() {
        if (insuranceField) insuranceField.classList.remove("d-none");
        if (insuranceNumberField) insuranceNumberField.classList.remove("d-none");

        panel.classList.remove("col-12", "eden-otp-active", "eden-slide");
        panel.classList.add("col-md-6");

        const firstRow = panel.querySelector(".eden-row");
        if (firstRow) firstRow.classList.remove("d-none");

        otpBackRow.classList.add("d-none");
        otpSection.classList.add("d-none");
    }

    function resetVerification() {
        clearEdenAutofill();
        clearTimeout(autoCheckTimer);
        requestVersion++;
        otpSessionId = "";
        authorizationCode = "";
        verifiedNumber = "";
        eligible = false;

        otpInput.value = "";
        showInsuranceStep();
        details.classList.add("d-none");
        detailsText.textContent = "";
        hideStatus();

        checkBtn.disabled = false;
        verifyBtn.disabled = false;

        protectSave();
    }

    function moveEdenLayoutIntoRow() {
        if (!insuranceField || !insuranceNumberField) return;

        insuranceField.classList.remove("col-md-4");
        insuranceField.classList.add("col-md-3");

        insuranceNumberField.classList.remove("col-md-4");
        insuranceNumberField.classList.add("col-md-3");

        panel.classList.remove("d-none", "col-12");
        panel.classList.add("col-md-6");

        insuranceField.parentNode.insertBefore(
            insuranceNumberField,
            insuranceField.nextSibling
        );

        insuranceField.parentNode.insertBefore(
            panel,
            insuranceNumberField.nextSibling
        );
    }

    function restoreOriginalLayout() {
        if (!insuranceField || !insuranceNumberField) return;

        insuranceField.classList.remove("col-md-3");
        insuranceField.classList.add("col-md-4");

        insuranceNumberField.classList.remove("col-md-3");
        insuranceNumberField.classList.add("col-md-4");

        originalParent.insertBefore(
            insuranceNumberField,
            numberMarker.nextSibling
        );

        panelMarker.parentNode.insertBefore(
            panel,
            panelMarker.nextSibling
        );

        panel.classList.add("d-none");
    }

    function syncInsuranceUI() {
        const selected = isEden();

        const registrationColumn =
            document.getElementById("patientRegistrationColumn");

        const resultsColumn =
            document.getElementById("patientSearchResultsColumn");

        if (registrationColumn && resultsColumn) {
            registrationColumn.classList.toggle("col-md-6", !selected);
            registrationColumn.classList.toggle("col-12", selected);
            resultsColumn.classList.toggle("d-none", selected);
        }

        if (selected) {
            moveEdenLayoutIntoRow();
        } else {
            restoreOriginalLayout();
        }

        if (numberLabel) {
            numberLabel.textContent = selected
                ? "Affiliation Number"
                : originalLabel;
        }

        insuranceNumber.placeholder = selected
            ? "Enter affiliation number"
            : "Card Number";

        resetVerification();

        if (selected) {
            scheduleAutoCheck();
        }

        setTimeout(protectSave, 0);
    }

    async function postAction(action, fields) {
        if (!csrfToken) {
            const csrfResponse = await fetch(
                endpoint + "?action=csrf",
                {
                    credentials: "same-origin",
                    cache: "no-store"
                }
            );

            const csrfData = await csrfResponse.json();

            if (!csrfResponse.ok || !csrfData.success) {
                throw new Error(
                    csrfData.message || "Unable to initialize Eden Care."
                );
            }

            if (csrfData.enabled !== true) {
                throw new Error(
                    "Eden Care is disabled on the server."
                );
            }

            csrfToken = csrfData.csrf_token;
        }

        const response = await fetch(endpoint, {
            method: "POST",
            credentials: "same-origin",
            cache: "no-store",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": csrfToken
            },
            body: JSON.stringify({
                action,
                ...fields
            })
        });

        const json = await response.json();

        if (!response.ok || !json.success) {
            throw new Error(
                json.message || "Eden Care request failed."
            );
        }

        return json;
    }

    function payloadOf(result) {
        const outer = result.data || {};
        return outer.data || outer;
    }


    // Fields filled by the currently verified Eden Care member.
    const edenAutofilled = new Map();

    function clearEdenAutofill() {
        for (const [id, previous] of edenAutofilled) {
            const field = document.getElementById(id);
            if (field && field.value === previous) {
                field.value = "";
                field.dispatchEvent(new Event("input", {
                    bubbles: true
                }));
            }
        }
        edenAutofilled.clear();
    }

    function edenString(value) {
        return typeof value === "string" ||
               typeof value === "number"
            ? String(value).trim()
            : "";
    }

    function edenPick(object, keys) {
        if (!object || typeof object !== "object") return "";

        for (const key of keys) {
            const value = edenString(object[key]);
            if (value) return value;
        }
        return "";
    }

    function edenFill(id, value) {
        value = edenString(value);
        if (!value) return;

        const field = document.getElementById(id);
        if (!field) return;

        // Do not overwrite an existing manually entered value.
        if (field.value.trim() && !edenAutofilled.has(id)) {
            return;
        }

        field.disabled = false;
        field.value = value;

        if (field.value === value) {
            edenAutofilled.set(id, value);
            field.dispatchEvent(new Event("input", {
                bubbles: true
            }));
        }
    }

    function edenFillSelect(id, candidates) {
        const field = document.getElementById(id);
        if (!field || field.tagName !== "SELECT") return;

        const wanted = candidates
            .map(value => edenString(value).toLowerCase())
            .filter(Boolean);

        const option = Array.from(field.options).find(option =>
            wanted.includes(option.value.toLowerCase()) ||
            wanted.includes(option.textContent.trim().toLowerCase())
        );

        if (!option) return;

        field.disabled = false;
        field.value = option.value;

        edenAutofilled.set(id, option.value);
        field.dispatchEvent(new Event("change", {
            bubbles: true
        }));
    }

    function populateEdenVerifiedMember(eligibility) {
        const data = eligibility?.data || {};
        const member = data.member;

        if (!member || typeof member !== "object" ||
            Array.isArray(member)) {
            showStatus(
                "Eligibility confirmed, but Eden Care did not return " +
                "patient details. Complete the form manually.",
                "warning"
            );
            return false;
        }

        clearEdenAutofill();

        const family = edenPick(member, [
            "family_name", "familyName", "last_name",
            "lastName", "surname"
        ]);

        const given = edenPick(member, [
            "given_name", "givenName", "first_name",
            "firstName", "forename"
        ]);

        const fullName = edenPick(member, [
            "full_name", "fullName", "member_name", "name"
        ]);

        edenFill("familyName", family);
        edenFill("givenName", given);
        edenFill(
            "beneficiary",
            fullName || [given, family].filter(Boolean).join(" ")
        );

        const nida = edenPick(member, [
            "national_id", "nationalId", "nida",
            "national_id_number", "nid"
        ]);

        if (/^\d{16}$/.test(nida)) {
            edenFillSelect("documentType", ["NID", "NIDA"]);
            edenFill("nida", nida);
        }

        const dob = edenPick(member, [
            "date_of_birth", "dateOfBirth", "dob",
            "birth_date", "birthDate"
        ]);

        const match = dob.match(/^(\d{4})-(\d{2})-(\d{2})/);

        if (match) {
            edenFill("dob_year", match[1]);
            edenFill("dob_month", match[2]);
            edenFill("dob_day", match[3]);
        }

        const gender = edenPick(member, [
            "gender", "sex", "registered_gender"
        ]).toLowerCase();

        if (gender === "male" || gender === "m") {
            edenFillSelect("gender", ["M", "Male"]);
            edenFillSelect("sex", ["M", "Male"]);
        } else if (gender === "female" || gender === "f") {
            edenFillSelect("gender", ["F", "Female"]);
            edenFillSelect("sex", ["F", "Female"]);
        }

        // Never guess UPID, identity numbers, address or DOB.
        const filledCount = edenAutofilled.size;

        if (filledCount === 0) {
            /*
             * Log field names only. Never log patient values,
             * authorization codes, member numbers or full responses.
             */
            console.info(
                "Eden Care member field names:",
                Object.keys(member)
            );

            showStatus(
                "Eligibility is approved, but no patient details could " +
                "be mapped automatically. Complete the patient form manually.",
                "warning"
            );
            return false;
        }

        console.info(
            "Eden Care patient fields populated:",
            filledCount
        );

        return true;
    }

    async function perform(button, callback) {
        if (busy || !isEden()) return;

        busy = true;
        button.disabled = true;
        protectSave();

        try {
            await callback();
        } catch (error) {
            showStatus(
                error.message || "Verification failed.",
                "danger"
            );
        } finally {
            busy = false;
            button.disabled = false;
            protectSave();
        }
    }

    insurance.addEventListener("change", syncInsuranceUI);

    function scheduleAutoCheck() {
        clearTimeout(autoCheckTimer);

        if (!isEden()) return;

        const number = insuranceNumber.value.trim();

        if (!/^[A-Za-z0-9-]{3,50}$/.test(number)) {
            return;
        }

        autoCheckTimer = setTimeout(() => {
            if (
                isEden() &&
                insuranceNumber.value.trim() === number &&
                !busy &&
                !otpSessionId &&
                !eligible
            ) {
                autoCheckEligibility();
            }
        }, 1200);
    }

    insuranceNumber.addEventListener("input", function () {
        if (isEden()) {
            resetVerification();
            scheduleAutoCheck();
        }
    });

    visitType.addEventListener("change", function () {
        if (isEden()) {
            resetVerification();
        }
    });

    async function autoCheckEligibility() {
        perform(checkBtn, async () => {
            const memberNumber = insuranceNumber.value.trim();

            if (!/^[A-Za-z0-9-]{3,50}$/.test(memberNumber)) {
                throw new Error(
                    "Enter a valid Eden Care affiliation number."
                );
            }

            const version = requestVersion;

            showStatus("Checking membership and requesting OTP...", "info");

            const result = await postAction("send_otp", {
                member_number: memberNumber
            });

            if (version !== requestVersion || !isEden()) {
                return;
            }

            const data = payloadOf(result);

            otpSessionId = String(
                data.session_id ||
                data.sessionId ||
                ""
            );

            if (!otpSessionId) {
                throw new Error(
                    "No OTP session ID was returned by Eden Care."
                );
            }

            showOtpStep();

            showStatus(
                "Verification code sent. Enter the OTP to complete the eligibility check.",
                "success"
            );

            otpInput.focus();
        });
    }

    otpBack.addEventListener("click", function () {
        resetVerification();
        insuranceNumber.focus();
    });

    verifyBtn.addEventListener("click", function () {
        perform(verifyBtn, async () => {
            if (!otpSessionId) {
                throw new Error(
                    "Check eligibility to request an OTP first."
                );
            }

            const otp = otpInput.value.trim();

            if (!/^\d{4,12}$/.test(otp)) {
                throw new Error("Enter a valid OTP code.");
            }

            const version = requestVersion;
            const memberNumber = insuranceNumber.value.trim();

            showStatus("Verifying OTP...", "info");

            const verification = await postAction("verify_otp", {
                session_id: otpSessionId,
                otp: otp,
                visit_type: visitType.value
            });

            if (version !== requestVersion || !isEden()) {
                return;
            }

            const data = payloadOf(verification);

            authorizationCode = String(
                data.authorization_code ||
                data.auth_code ||
                ""
            );

            if (!authorizationCode) {
                throw new Error("No authorization code returned.");
            }

            showStatus("OTP verified. Checking coverage...", "info");

            const result = await postAction("check_eligibility", {
                auth_code: authorizationCode
            });

            if (version !== requestVersion || !isEden()) {
                return;
            }

            eligible = result.eligible === true;

            details.classList.remove("d-none");

            if (!eligible) {
                verifiedNumber = "";
                detailsText.textContent =
                    "Member is not eligible for this visit.";

                showStatus(
                    "Membership is not approved or active.",
                    "danger"
                );

                protectSave();
                return;
            }

            verifiedNumber = memberNumber;

            /*
             * OTP and eligibility are complete.
             * Return to the normal registration layout
             * without resetting the verified authorization.
             */
            otpInput.value = "";
            showInsuranceStep();

            const populated = populateEdenVerifiedMember(result);

            detailsText.textContent =
                "Membership approved. Coverage is active.";

            if (populated) {
                showStatus(
                    "Eligibility confirmed. Patient details loaded. " +
                    "Please review them before saving.",
                    "success"
                );
            }

            saveBtn.disabled = false;
        });
    });

    saveBtn.addEventListener(
        "click",
        function (event) {
            if (isEden() && !canSaveEden()) {
                event.preventDefault();
                event.stopImmediatePropagation();

                protectSave();

                showStatus(
                    "Please confirm Eden Care eligibility first.",
                    "warning"
                );
            }
        },
        true
    );

    /*
     * Registration handoff: only the Eden Care frontend can
     * initiate Start Visit using its verified authorization.
     */
    /*
     * Read-only recovery: retrieve the existing
     * Medisoft registration and Ginja visit status.
     */
    window.medisoftEdenVisitStatus = async function () {
        return await postAction("visit_status", {});
    };

    /*
     * Read-only status check for an existing registration.
     */
    const resumeVisitBtn = document.getElementById("edenResumeVisit");

    if (resumeVisitBtn) {
        resumeVisitBtn.addEventListener("click", async function () {
            if (!isEden()) {
                return;
            }

            resumeVisitBtn.disabled = true;

            try {
                const current = await window.medisoftEdenVisitStatus();
                const status = String(current?.status || "");

                const messages = {
                    no_registration: "No saved Eden Care registration in this session.",
                    not_submitted: "Patient saved. Start Visit has not been submitted.",
                    reserved: "Visit reserved. Submission has not started.",
                    sending: "Visit submission is in progress. Do not retry.",
                    accepted: "Ginja accepted Start Visit. Processing is pending; do not resubmit.",
                    uncertain: "Visit outcome is uncertain. Reconciliation is required.",
                    confirmed: "Eden Care visit is confirmed.",
                    rejected: "Visit was rejected. Contact the administrator.",
                    integrity_error: "Visit records are inconsistent. Contact the administrator."
                };

                showStatus(
                    messages[status] || "Unknown visit status.",
                    status === "confirmed" ? "success" :
                    ["sending", "uncertain", "integrity_error"].includes(status)
                        ? "warning" : "info"
                );

                updateEdenResumeAction(current);

            } catch (error) {
                console.error("Eden Care status check failed.");
                showStatus(
                    "Unable to retrieve the existing visit status.",
                    "danger"
                );
            } finally {
                resumeVisitBtn.disabled = false;
            }
        });
    }


    /* EDEN CARE SAVED VISIT RECOVERY UI V1
     *
     * Recover an existing registration only after the normal
     * OTP + eligibility verification has succeeded.
     * This action NEVER creates a registration or Ginja visit.
     */
    const recoveryContainer = document.createElement("div");
    recoveryContainer.id = "edenSavedVisitRecovery";
    recoveryContainer.className = "eden-status-row mt-2";

    const recoveryTitle = document.createElement("div");
    recoveryTitle.className = "mb-2";
    recoveryTitle.textContent = "Existing Eden Care registration";

    const recoveryInputs = document.createElement("div");
    recoveryInputs.className = "d-flex flex-wrap gap-2 align-items-center";

    const recoveryPatientId = document.createElement("input");
    recoveryPatientId.type = "number";
    recoveryPatientId.min = "1";
    recoveryPatientId.step = "1";
    recoveryPatientId.id = "edenRecoveryPatientId";
    recoveryPatientId.className = "form-control form-control-sm";
    recoveryPatientId.placeholder = "Existing Patient ID";
    recoveryPatientId.setAttribute("aria-label", "Existing patient ID");
    recoveryPatientId.style.maxWidth = "180px";

    const recoveryReservationId = document.createElement("input");
    recoveryReservationId.type = "number";
    recoveryReservationId.min = "1";
    recoveryReservationId.step = "1";
    recoveryReservationId.id = "edenRecoveryReservationId";
    recoveryReservationId.className = "form-control form-control-sm";
    recoveryReservationId.placeholder = "Reservation ID";
    recoveryReservationId.setAttribute("aria-label", "Eden Care reservation ID");
    recoveryReservationId.style.maxWidth = "180px";

    const recoverButton = document.createElement("button");
    recoverButton.type = "button";
    recoverButton.id = "edenRecoverSavedVisit";
    recoverButton.className = "btn btn-outline-primary btn-sm";
    recoverButton.textContent = "Recover Saved Visit";

    recoveryInputs.append(
        recoveryPatientId,
        recoveryReservationId,
        recoverButton
    );

    const recoveryHelp = document.createElement("small");
    recoveryHelp.className = "text-muted d-block mt-2";
    recoveryHelp.textContent =
        "Verify the original Eden Care authorization first. " +
        "Recovery does not save a new patient or send a Ginja request.";

    recoveryContainer.append(
        recoveryTitle,
        recoveryInputs,
        recoveryHelp
    );

    if (resumeVisitBtn && resumeVisitBtn.parentNode) {
        resumeVisitBtn.parentNode.insertBefore(
            recoveryContainer,
            resumeVisitBtn.parentNode.nextSibling
        );
    }

    recoverButton.addEventListener("click", async function () {
        if (!isEden() || !canSaveEden() || !authorizationCode) {
            showStatus(
                "Complete Eden Care OTP and eligibility verification " +
                "before recovering the saved visit.",
                "warning"
            );
            return;
        }

        const patientId = Number(recoveryPatientId.value);
        const reservationId = Number(recoveryReservationId.value);

        if (
            !Number.isSafeInteger(patientId) ||
            patientId <= 0 ||
            !Number.isSafeInteger(reservationId) ||
            reservationId <= 0
        ) {
            showStatus(
                "Enter a valid existing Patient ID and Reservation ID.",
                "warning"
            );
            return;
        }

        recoverButton.disabled = true;

        try {
            showStatus(
                "Checking existing Eden Care reservation...",
                "info"
            );

            const result = await postAction("recover_visit", {
                patient_id: patientId,
                reservation_id: reservationId
            });

            if (
                result?.success !== true ||
                result?.status !== "reserved" ||
                Number(result?.patient_id) !== patientId ||
                Number(result?.reservation_id) !== reservationId
            ) {
                throw new Error(
                    "Recovery was not confirmed by Medisoft."
                );
            }

            showStatus(
                "Existing reservation #" + reservationId +
                " recovered successfully. " +
                "No new patient or Ginja visit was created. " +
                "Use Check Existing Visit to view the current status.",
                "success"
            );

            /*
             * The existing status action now reads the restored
             * session binding. It controls whether Start Visit
             * may be offered; recovery itself does not submit.
             */
            const current = await window.medisoftEdenVisitStatus();

            updateEdenResumeAction(current);

        } catch (error) {
            console.error("Eden Care saved visit recovery failed.");

            showStatus(
                error?.message ||
                "Recovery failed. Confirm the original authorization, " +
                "patient and reservation before trying again.",
                "warning"
            );
        } finally {
            recoverButton.disabled = false;
        }
    });

    window.medisoftEdenStartVisit = async function (options) {
        if (!isEden() || !canSaveEden()) {
            throw new Error(
                "Eden Care eligibility must be verified before Start Visit."
            );
        }

        if (!authorizationCode) {
            throw new Error("Missing verified authorization.");
        }

        const cause = String(options?.cause || "");
        const gender = String(options?.gender || "");

        if (!["Illness", "Injury", "Accident"].includes(cause)) {
            throw new Error("Select a valid cause of visit.");
        }

        if (!["Male", "Female", "Other"].includes(gender)) {
            throw new Error("Select a valid registered gender.");
        }

        const visitTypeMap = {
            Outpatient: "OUTPATIENT",
            Inpatient: "INPATIENT"
        };

        const selectedVisitType = visitTypeMap[visitType.value];

        if (!selectedVisitType) {
            throw new Error(
                "Start Visit is currently supported only for " +
                "Outpatient or Inpatient."
            );
        }

        const response = await postAction("start_visit", {
            authorization_code: authorizationCode,
            cause_of_visit: cause,
            registered_gender: gender,
            visit_type: selectedVisitType
        });

        const confirmed = response?.data || {};

        if (
            response?.success !== true ||
            confirmed.status !== "confirmed" ||
            !(confirmed.ginja_visit_id || confirmed.visit_code)
        ) {
            throw new Error(
                "Start Visit was not confirmed by Medisoft."
            );
        }

        return confirmed;
    };

    /*
     * Same-session recovery only.
     * The existing server-side registration and OTP/eligibility
     * bindings remain mandatory. Never save the patient twice.
     */
    const startExistingBtn = document.createElement("button");
    startExistingBtn.type = "button";
    startExistingBtn.className = "btn btn-primary btn-sm ms-2 d-none";
    startExistingBtn.textContent = "Resume Start Visit";

    if (resumeVisitBtn && resumeVisitBtn.parentNode) {
        resumeVisitBtn.insertAdjacentElement("afterend", startExistingBtn);
    }

    function updateEdenResumeAction(current) {
        const status = String(current?.status || "");
        const permitted =
            ["not_submitted", "reserved"].includes(status) &&
            current?.can_submit === true &&
            isEden() &&
            canSaveEden() &&
            Boolean(authorizationCode);

        startExistingBtn.classList.toggle("d-none", !permitted);
        startExistingBtn.disabled = !permitted;
    }

    startExistingBtn.addEventListener("click", async function () {
        startExistingBtn.disabled = true;

        try {
            const current = await window.medisoftEdenVisitStatus();

            if (
                !["not_submitted", "reserved"].includes(current?.status) ||
                current?.can_submit !== true ||
                !isEden() ||
                !canSaveEden() ||
                !authorizationCode
            ) {
                updateEdenResumeAction(current);
                showStatus(
                    "This visit cannot be resumed. Check its status.",
                    "warning"
                );
                return;
            }

            const patientId = Number(current.patient_id);
            const serviceId = Number(current.service_id);
            const serviceDate = String(current.service_date || "");

            if (
                !Number.isSafeInteger(patientId) || patientId <= 0 ||
                !Number.isSafeInteger(serviceId) || serviceId <= 0 ||
                !serviceDate
            ) {
                throw new Error("Saved registration details are incomplete.");
            }

            const cause =
                document.getElementById("edenCauseOfVisit")?.value || "";

            const gender =
                document.getElementById("sex")?.value || "";

            await window.medisoftEdenStartVisit({ cause, gender });

            showStatus("Start Visit confirmed.", "success");

            window.location.href =
                base_url + "detail/details.php?" +
                new URLSearchParams({
                    client_id: String(patientId),
                    date: serviceDate,
                    service: String(serviceId)
                }).toString();

        } catch (error) {
            /*
             * Do not offer another submission here.
             * An HTTP/network failure can mean an uncertain result.
             */
            startExistingBtn.classList.add("d-none");
            startExistingBtn.disabled = true;

            showStatus(
                "Start Visit was not confirmed. Check Existing Visit " +
                "before any further action. Do not register again.",
                "warning"
            );

            console.error("Eden Care resume:", error);
        }
    });

    syncInsuranceUI();
});
</script>
