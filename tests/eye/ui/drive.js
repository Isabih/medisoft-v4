/* Scripted checks, run after the modal is built. Results go to #__results (read from --dump-dom). */
(function () {
  var out = [], pass = 0, fail = 0;
  function ok(c, m) { if (c) pass++; else fail++; out.push((c ? 'PASS ' : 'FAIL ') + m); }
  var wait = function (ms) { return new Promise(function (r) { setTimeout(r, ms); }); };
  var $ = function (s) { return document.querySelector(s); };
  var stepLabels = function () { return [].map.call(document.querySelectorAll('#nav-tab .nav-link:not([hidden]) .hz-step-l'), function (e) { return e.textContent; }); };
  var fire = function (el, t) { el.dispatchEvent(new Event(t || 'change', { bubbles: true })); };
  var comp = function () { return $('#eyCompBody'); };
  var ans = function (no, k, code) { return $('.hz-ey-ans[data-no="' + no + '"][data-k="' + k + '"][data-code="' + code + '"]'); };
  var posts = function (re) { return window.__calls.filter(function (c) { return /^POST/.test(c) && re.test(c); }); };
  async function run() {
    await wait(2500);
    var steps = stepLabels();
    out.push('steps: ' + steps.join(' | '));
    ok(window.HZ_CARE.profile === 'eye' && window.HZ_CARE.serviceName === 'Eye-care', "profile = eye, service name 'Eye-care'");
    ok(steps[0] === 'Overview' && steps[steps.length - 1] === 'Invoice', 'Overview first, Invoice last (adult order kept)');
    ok(steps.indexOf('Eye assessment') === steps.indexOf('Screening') + 1, 'Eye assessment right after Screening');
    ok(steps.indexOf('Consultation') === steps.indexOf('Eye assessment') + 1, 'Consultation (context) follows');
    var gated = [].map.call(document.querySelectorAll('#nav-tab .nav-link.hz-tab-gate .hz-step-l'), function (e) { return e.textContent; });
    ok(gated[0] === 'Complaints' && gated.indexOf('Clinical notes') === -1 && gated.indexOf('Eye assessment') !== -1, 'vitals gate marks Complaints…Referral incl. Eye assessment, not Notes/Invoice');
    ok(document.querySelectorAll('#nav-tab .nav-link .hz-ico').length >= steps.length - 2, 'step icons drawn');
    ok(!$('#hzEyeSrc'), 'source container emptied and removed');
    ok($('#eyComplaints') && $('#eyAssessment') && $('#eyContext') && $('#eyAction') && $('#eyTreatment'), 'all five eye blocks exist');
    ok($('#nav-triage #eyComplaints') || $('#nav-triage').contains($('#eyComplaints')), 'structured complaint grid sits in the Complaints step');
    ok($('#nav-consult').contains($('#eyContext')) && $('#nav-diag').contains($('#eyAction')) && $('#nav-treat').contains($('#eyTreatment')), 'context / action / education blocks sit in Consultation / Diagnosis / Treatment');
    ok(/Eye assessment/.test(document.body.textContent) && !/ophthalm/i.test($('#hzCare').textContent), 'no "ophthalmology" anywhere in the modal');

    // complaint grid
    ok(comp().querySelectorAll('[data-tick]').length === 24, 'complaint grid has the 24 symptoms');
    ok(comp().querySelectorAll('.hz-ey-group').length === 8, '8 symptom groups');
    comp().querySelector('[data-tick="1"]').click(); await wait(300);
    ok(comp().querySelector('[data-sym="1"][data-eye="1"]') && /Choose the affected eye/.test(comp().textContent), 'ticking shows the eye choice and "Choose the affected eye"');
    comp().querySelector('[data-sym="1"][data-eye="1"]').click(); await wait(300);
    ok(/Saved/.test($('#eyCompState').textContent) && posts(/complaints\.php.*"symptom_code":1,"affected_eye":1/).length === 1, 'symptom 1 / right eye saved');
    comp().querySelector('[data-tick="24"]').click(); await wait(300);
    comp().querySelector('[data-sym="24"][data-eye="3"]').click(); await wait(300);
    ok($('#eyOtherText') && !$('#eyOtherHold').hidden && posts(/"symptom_code":24/).length === 0, '"Other symptoms" is held back (not sent) until described');
    var ot = $('#eyOtherText'); ot.value = 'halos around lights'; fire(ot, 'input'); fire(ot); await wait(300);
    ok(posts(/"symptom_code":24,"affected_eye":3.*"other_symptoms":"halos around lights"/).length === 1, 'described → saved with its text');
    window.__failNext = true;
    comp().querySelector('[data-tick="9"]').click(); await wait(300);
    var cs = $('#eyCompState');
    ok(/NOT saved/.test(cs.textContent) && cs.querySelector('button'), 'failed save → "NOT saved" + Retry');
    cs.querySelector('button').click(); await wait(300);
    ok(/Saved/.test($('#eyCompState').textContent), 'Retry saves');
    comp().querySelector('[data-tick="9"]').click(); await wait(300);
    comp().querySelector('[data-sym="1"][data-eye="1"]').click(); await wait(300);
    ok(!comp().querySelector('[data-sym="1"][data-eye="1"][aria-pressed="true"]'), 'second click on the chosen eye clears it (not stated)');

    // assessment
    var rows = document.querySelectorAll('#eyAsmBody .hz-ey-arow');
    ok(rows.length === 11, 'assessment shows the 11 WHO questions');
    ok(document.querySelectorAll('#eyAsmBody .hz-ey-arow[data-no="3"] .hz-ey-ans').length === 2 && document.querySelectorAll('#eyAsmBody .hz-ey-arow[data-no="1"] .hz-ey-ans').length === 4, 'questions 3 and 4 answered once (both eyes); the others per eye');
    ok(document.querySelectorAll('#eyAsmBody .hz-ey-na').length >= 15, 'unanswered shows "not assessed" (nothing prefilled)');
    ans(1, 'right', 1).click(); await wait(300);
    ok(ans(1, 'right', 1).getAttribute('aria-pressed') === 'true' && !ans(1, 'left', 1).getAttribute('aria-pressed').match(/true/), 'right-eye answer only touches the right eye');
    ans(1, 'left', 2).click(); await wait(300);
    ans(3, 'both', 1).click(); await wait(300);
    ok(posts(/assessment\.php.*"item_no":3,"both":1/).length === 1, 'both-eyes question sent once as "both"');
    ans(8, 'right', 2).click(); await wait(300);
    ans(8, 'left', 3).click(); await wait(300);
    ans(1, 'right', 1).click(); await wait(300);
    ok(ans(1, 'right', 1).getAttribute('aria-pressed') === 'false', 'second click on the chosen answer clears it');
    window.__failNext = true;
    ans(11, 'right', 2).click(); await wait(300);
    ok(/NOT saved \(question 11\)/.test($('#eyAsmState').textContent) && ans(11, 'right', 2).getAttribute('aria-pressed') === 'false', 'failed save → "NOT saved", answer rolled back (nothing faked)');
    $('#eyAsmState button').click(); await wait(400);
    ok(ans(11, 'right', 2).getAttribute('aria-pressed') === 'true', 'Retry saves question 11');

    // visit fields
    var ctxCampaign = $('input[data-ey-field="context"][value="1"]'), ctxReg = $('input[data-ey-field="context"][value="2"]');
    ok(ctxReg.checked && !ctxCampaign.checked, 'context defaults to Regular consultation (default is not a stored answer)');
    ctxCampaign.click(); await wait(300);
    ok(ctxCampaign.checked && posts(/"field":"context","value":"1"/).length === 1, 'Campaign saved');
    var act = $('#ey_visit_treatment_action'); act.value = 'Refracted, glasses advised'; fire(act); await wait(300);
    ok(posts(/"field":"treatment_action"/).length === 1 && /Saved/.test(act.parentNode.textContent), 'treatment / action taken saved');
    $('input[data-ey-field="treatment_type"][value="3"]').click(); await wait(300);
    ok(!$('#eyTtClear').hidden && posts(/"field":"treatment_type","value":"3"/).length === 1, 'prescribed to "Both" saved, Clear offered');
    $('#eyTtClear').click(); await wait(300);
    ok(!$('input[data-ey-field="treatment_type"]:checked') && posts(/"field":"treatment_type","value":""/).length === 1, 'Clear empties the prescribed-to answer');
    var edu = $('#ey_visit_education'); edu.value = 'wear glasses daily'; fire(edu); await wait(300);
    ok(posts(/"field":"education"/).length === 1, 'education saved');

    // overview
    document.getElementById('nav-overview-tab').click(); await wait(800);
    var ov = $('#nav-overview').textContent;
    ok(/Campaign/.test(ov), 'overview shows the context');
    ok(/Other symptoms/.test(ov) && /halos around lights/.test(ov), 'overview lists the eye complaint with the other-symptoms text');
    ok(/Cannot see 6\/12/.test(ov) && /Can see 6\/12/.test(ov), 'overview shows the distance vision per eye');
    var mine = window.__errs.filter(function (e) { return /eye-modal|care-modal|care-profiles|care-rules/.test(e); });   // host inline scripts (patient banner etc.) are not under test
    ok(mine.length === 0, 'no script errors from the care modal / eye files: ' + JSON.stringify(mine));

    out.unshift('RESULT ' + pass + ' passed, ' + fail + ' failed');
    var pre = document.createElement('pre'); pre.id = '__results'; pre.textContent = out.join('\n'); document.body.appendChild(pre);
  }
  window.addEventListener('load', function () { run().catch(function (e) { var pre = document.createElement('pre'); pre.id = '__results'; pre.textContent = 'CRASH ' + e.stack + '\nERRS ' + JSON.stringify(window.__errs) + '\nCALLS ' + JSON.stringify(window.__calls) + '\n' + out.join('\n'); document.body.appendChild(pre); }); });
})();
