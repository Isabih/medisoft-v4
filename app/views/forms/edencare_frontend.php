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

        panel.classList.remove("d-none");
        panel.classList.remove("col-12");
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

    syncInsuranceUI();
});
</script>
