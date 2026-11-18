/* =============================================================================
   anc/assets/js/sections/followup.js — the follow-up package page helpers (BMI, pregnancy weeks, ultrasound toggle, auto risk status); the package itself is anc/js/followup.js.
   Moved out of anc/sections/followup.php on 7 Oct 2026 (code quality pass, phase 4): the 4 inline
   script blocks of the section, unchanged and in their order, loaded where the last one stood.
   Per-visit values the PHP used to print into the script now arrive in window.ANC_CTX (set by the section just before this file).
   Relies on anc/assets/js/anc.js (ancSave / ancList / ancBindForm …) and jQuery, loaded earlier on cpn.php.
   ========================================================================== */
// Make functions global so they can be called from other scripts
window.calculateBMI = function() {
    const heightInput = document.getElementById("height_cm");
    const weightInput = document.getElementById("weight_kg");
    const bmiInput = document.getElementById("anc_bmi");
    const bmiStatusInput = document.getElementById("bmi_status");

    if (!heightInput || !weightInput || !bmiInput || !bmiStatusInput) return;

    const height = parseFloat(heightInput.value);
    const weight = parseFloat(weightInput.value);

    if (!isNaN(height) && height > 0 && !isNaN(weight) && weight > 0) {
        const bmi = weight / Math.pow(height / 100, 2);
        bmiInput.value = bmi.toFixed(1);

        bmiStatusInput.value =
            bmi < 18.5 ? "Underweight" :
            bmi < 25 ? "Normal" :
            bmi < 30 ? "Overweight" :
            "Obese";
    }
};

window.calculateBPStatus = function() {
    const bpInput = document.getElementById("bp");
    const bpStatusInput = document.getElementById("bp_status");

    if (!bpInput || !bpStatusInput) return;

    const [sys, dia] = bpInput.value.split("/").map(v => parseInt(v));

    if (!isNaN(sys) && !isNaN(dia)) {
        bpStatusInput.value =
            sys < 90 || dia < 60 ? "Low Blood Pressure" :
            sys < 120 && dia < 80 ? "Normal" :
            sys < 140 && dia < 90 ? "Pre-hypertension" :
            "High Blood Pressure";
    }
};

document.addEventListener("DOMContentLoaded", function() {
    const heightInput = document.getElementById("height_cm");
    const weightInput = document.getElementById("weight_kg");
    const bpInput = document.getElementById("bp");

    // Listeners
    if (heightInput) heightInput.addEventListener("input", calculateBMI);
    if (weightInput) weightInput.addEventListener("input", calculateBMI);
    if (bpInput) bpInput.addEventListener("input", calculateBPStatus);

    // FORCE calculation after prefilled values load
    setTimeout(() => {
        calculateBMI();
        calculateBPStatus();
    }, 50);

    // Also recalculate when form becomes visible
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.target.id === 'form-followup-package' &&
                mutation.target.style.display !== 'none') {
                setTimeout(() => {
                    calculateBMI();
                    calculateBPStatus();
                }, 100);
            }
        });
    });

    const formElement = document.getElementById('form-followup-package');
    if (formElement) {
        observer.observe(formElement, {
            attributes: true,
            attributeFilter: ['style']
        });
    }
});

window.calculatePregnancyWeeks = function() {
    const lmpInput = document.getElementById('lmp');
    const weeksInput = document.getElementById('pregnancy_weeks_day');

    if (!lmpInput || !weeksInput) return;
    if (!lmpInput.value) {
        weeksInput.value = "";
        return;
    }

    const lmpDate = new Date(lmpInput.value);
    const today = new Date();

    const diffTime = today - lmpDate; // difference in ms
    if (diffTime < 0) {
        weeksInput.value = "0.0";
        return;
    }

    const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));
    const weeks = Math.floor(diffDays / 7);
    const days = diffDays % 7;

    weeksInput.value = `${weeks}.${days}`; // e.g., 12.3
};

// Calculate on page load
window.addEventListener('DOMContentLoaded', function() {
    calculatePregnancyWeeks();
    const lmpInput = document.getElementById('lmp');
    if (lmpInput) {
        lmpInput.addEventListener('change', calculatePregnancyWeeks);
    }
});

function toggleUltrasoundSection() {
    const ultrasoundSelect = document.getElementById('ultrasound');
    const ultrasoundSection = document.getElementById('ultrasound-section');

    if (ultrasoundSelect.value === 'Yes') {
        ultrasoundSection.style.display = 'block';
    } else {
        ultrasoundSection.style.display = 'none';
    }
}

// Risk factors from consultation
window.consultationRiskFactors = window.ANC_CTX.riskFactors;
window.isRiskyFromConsultation = window.ANC_CTX.isRisky;

// Auto-select risk status when form loads
document.addEventListener('DOMContentLoaded', function() {
    const riskySelect = document.getElementById('is_risky_auto');
    if (riskySelect && window.isRiskyFromConsultation) {
        riskySelect.value = window.isRiskyFromConsultation;
        // Trigger change event to update any dependent fields
        riskySelect.dispatchEvent(new Event('change'));
    }
});
