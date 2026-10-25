/*
 * settings/js/insurance-billing.js — Settings > Insurance Billing form.
 *
 * Convenience only: shows the panel for the selected method, keeps the
 * "patient pays" hint in step with the percentage, and flags an invalid
 * percentage before submitting. settings/insurance-billing.php validates
 * everything again server-side.
 */
(function () {
  var form = document.getElementById("hzInsuranceBillingForm");
  if (!form) return;

  var input = document.getElementById("hzIbPercent");
  var err = document.getElementById("hzIbPercentErr");
  var share = document.getElementById("hzIbPatientShare");

  function method() {
    var on = form.querySelector('input[name="insurance_billing_method"]:checked');
    return on ? on.value : "";
  }

  function validPercent(v) {
    return /^\d{1,3}$/.test(v) && Number(v) <= 100;
  }

  function sync() {
    var m = method();
    form.querySelectorAll("[data-ib-panel]").forEach(function (p) {
      p.hidden = p.getAttribute("data-ib-panel") !== m;
    });
    input.disabled = m !== "percentage";
  }

  function showShare() {
    var v = input.value.trim();
    share.textContent = validPercent(v) ? String(100 - Number(v)) : "—";
    if (validPercent(v)) {
      err.hidden = true;
      input.classList.remove("is-invalid");
    }
  }

  form.addEventListener("change", function (e) {
    if (e.target.name === "insurance_billing_method") sync();
  });
  input.addEventListener("input", showShare);

  form.addEventListener("submit", function (e) {
    if (method() === "percentage" && !validPercent(input.value.trim())) {
      e.preventDefault();
      err.hidden = false;
      input.classList.add("is-invalid");
      input.focus();
    }
  });

  sync();
})();
