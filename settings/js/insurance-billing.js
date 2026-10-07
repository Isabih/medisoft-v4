/*
 * settings/js/insurance-billing.js - Insurance Billing form (settings/insurance-coverage.php).
 *
 * Convenience only: shows the details of the selected method, keeps the
 * "MUSA pays the remaining N%" hint in step, and flags an invalid
 * percentage before submit. The server validates everything again and is
 * the only authority.
 */
(function () {
  var form = document.getElementById('hzInsuranceBillingForm');
  if (!form) return;

  var input = document.getElementById('hzMusaPercent');
  var share = document.getElementById('hzMusaInsurerShare');
  var err = document.getElementById('hzMusaPercentErr');
  var inputLocked = input && input.disabled; // migration not run yet

  function method() {
    var on = form.querySelector('input[name="billing_method"]:checked');
    return on ? on.value : '';
  }

  function valid(v) {
    return /^\d{1,3}$/.test(v) && Number(v) <= 100;
  }

  function sync() {
    var m = method();
    form.querySelectorAll('.hz-st-option-detail').forEach(function (el) {
      el.hidden = el.getAttribute('data-method') !== m;
    });
    if (input && !inputLocked) input.disabled = m !== 'percentage';
    if (input && share) {
      var v = input.value.trim();
      share.textContent = valid(v) ? String(100 - Number(v)) : '–';
    }
  }

  form.addEventListener('change', sync);
  if (input) {
    input.addEventListener('input', function () {
      sync();
      if (err) err.hidden = true;
      input.classList.remove('is-invalid');
    });
  }

  form.addEventListener('submit', function (e) {
    if (method() !== 'percentage' || !input || inputLocked) return;
    if (!valid(input.value.trim())) {
      e.preventDefault();
      if (err) err.hidden = false;
      input.classList.add('is-invalid');
      input.focus();
    }
  });

  sync();
})();
