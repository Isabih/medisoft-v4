/* Scripted checks, run after the modal is built. Results go to #__results (read from --dump-dom). */
(function () {
  var out = [], pass = 0, fail = 0;
  function ok(c, m) { if (c) pass++; else fail++; out.push((c ? 'PASS ' : 'FAIL ') + m); }
  var wait = function (ms) { return new Promise(function (r) { setTimeout(r, ms); }); };
  var $ = function (s) { return document.querySelector(s); };
  var line = function (id) { return $('.hz-dn-line[data-order="' + id + '"]'); };
  var stepLabels = function () { return [].map.call(document.querySelectorAll('#nav-tab .nav-link:not([hidden]) .hz-step-l'), function (e) { return e.textContent; }); };
  async function run() {
    await wait(2500);
    var steps = stepLabels();
    out.push('steps: ' + steps.join(' | '));
    var expect = ['Overview', 'Vital signs', 'Complaints', 'Dental Records', 'Consultation', 'Lab tests', 'Diagnosis', 'Treatment', 'Hospitalisation', 'Referral', 'Clinical notes', 'Invoice'];
    ok(window.HZ_CARE.profile === 'dental', 'profile = dental');
    ok(steps.length === 12 && steps.join('|') === expect.join('|'), 'exactly 12 shared tabs, Dental Records in position 4: ' + steps.join(' | '));
    ok(steps.indexOf('History') === -1 && steps.indexOf('Oral exam') === -1 && steps.indexOf('Presumptive dx') === -1 && steps.indexOf('Follow-up') === -1, 'no extra dental tabs');
    ok(steps[0] === 'Overview' && steps[steps.length - 1] === 'Invoice', 'Overview first, Invoice last');
    var gated = [].map.call(document.querySelectorAll('#nav-tab .nav-link.hz-tab-gate .hz-step-l'), function (e) { return e.textContent; });
    ok(gated[0] === 'Complaints' && gated[gated.length - 1] === 'Referral' && gated.indexOf('Clinical notes') === -1 && gated.indexOf('Invoice') === -1, 'vitals gate marks Complaints through Referral, not Notes/Invoice');
    ok(document.querySelectorAll('#nav-tab .nav-link .hz-ico').length >= steps.length - 1, 'step icons drawn');
    ok(!$('#hzDentalSrc'), 'source container emptied and removed');
    var side = $('#dnSide');
    ok(side && side.closest('#nav-imci') && !side.closest('#nav-tab'), 'dental sidebar is inside Screening, not the care-modal tabs');
    ok(side && side.querySelectorAll('[data-dn-go]').length === 5, 'five internal sections');
    ok($('#dnScreenKeep input[name="fever_history"]') && /History of fever in the last 48 hours/.test($('#dnScreenKeep').textContent), 'fever question stays in the Dental Records tab');
    ok($('#dnScreenKeep input[name="outcome_selection"]'), 'outcome stays available in the Dental Records tab');
    ['v-GroupName1Div', 'v-GroupName3Div', 'v-GroupName4Div', 'v-GroupName5Div', 'v-GroupName6Div'].forEach(function (id) {
      var pane = document.getElementById(id), btn = document.getElementById(id + '-tab');
      ok(pane && pane.hidden && btn && btn.hidden, id + ' screening question is not shown');
    });
    ok($('#v-GroupName2Div-tab').hidden && $('#dnScreen #v-GroupName2Div') && $('#dnScreen #dnHiv'), 'HIV screening and the dental HIV detail live in Dental Screening Details');
    ok($('#nav-diag #dnAction') && $('#nav-treat #dnEducation') && $('#nav-act-med #dnTeeth'), 'action / education / teeth stay on Diagnosis, Treatment and Acts');
    ok(!$('#nav-tab #dnHistory') && $('#dnPanel #dnHistory') && $('#dnPanel #dnOral') && $('#dnPanel #dnPresumptive') && $('#dnPanel #dnFollow'), 'history, oral exam, presumptive and follow-up are sidebar sections');
    var hpi = $('#dn_history_history_present_illness');
    hpi.value = 'toothache since Monday';
    side.querySelector('[data-dn-go="oral"]').click();
    ok(!$('#dnOral').hidden && $('#dnHistory').hidden && hpi.value === 'toothache since Monday', 'Oral Examination opens without dropping unsaved history');
    side.querySelector('[data-dn-go="history"]').click();
    ok(!$('#dnHistory').hidden && hpi.value === 'toothache since Monday', 'switching back keeps the unsaved history text');
    side.querySelector('[data-dn-go="screen"]').click();
    ok(!$('#dnScreen').hidden && $('#dnHistory').hidden, 'Dental Screening Details opens');
    side.querySelector('[data-dn-go="follow"]').click();
    ok(!$('#dnFollow').hidden, 'Dental Follow-up opens');
    side.querySelector('[data-dn-go="px"]').click();
    ok(!$('#dnPresumptive').hidden, 'Presumptive Diagnosis opens');
    side.querySelector('[data-dn-go="history"]').click();
    ok($('#dnConclReq') && !$('#dnConclReq').hidden, '"required on a return visit" shown (return visit)');
    ok(/Follow-up/.test($('#dnVisitKind').textContent), 'visit kind badge says Follow-up');
    ok($('#dnBand').textContent.indexOf('Permanent dentition') === 0, 'age 17 → permanent dentition first');

    // tooth chart
    var l101 = line(101);
    ok(l101 && l101.querySelectorAll('.hz-dn-tooth').length === 32, 'per-tooth act: 32 permanent teeth shown');
    ok(l101 && l101.querySelector('[data-v="48"]') && l101.querySelector('[data-v="41"]'), 'quadrant 4 (41-48) present');
    l101.querySelector('[data-v="36"]').click(); await wait(300);
    line(101).querySelector('[data-v="46"]').click(); await wait(300);
    ok(line(101).querySelectorAll('.hz-dn-tooth.is-on').length === 2 && /2 of 2/.test(line(101).textContent), '36 + 46 chosen, counter 2 of 2');
    ok(/Saved/.test(line(101).querySelector('.hz-dn-lh .hz-dn-state').textContent), 'explicit "Saved" state');
    line(101).querySelector('[data-v="47"]').click(); await wait(300);
    ok(line(101).querySelectorAll('.hz-dn-tooth.is-on').length === 2 && /remove one first/.test(line(101).textContent), 'third tooth refused locally (quantity 2)');
    var before = window.__calls.length;
    ok(window.__calls.filter(function (c) { return /teeth\.php/.test(c) && /"tooth":47/.test(c); }).length === 0, 'refused tooth never sent to the server');
    line(101).querySelector('[data-unit="tooth"][data-v="36"]').click(); await wait(300);
    ok(line(101).querySelectorAll('.hz-dn-tooth.is-on').length === 1, 'click again removes 36');
    window.__failNext = true;
    line(101).querySelector('[data-v="37"]').click(); await wait(300);
    var st = line(101).querySelector('.hz-dn-lh .hz-dn-state');
    ok(/NOT saved/.test(st.textContent) && st.querySelector('button') && line(101).querySelectorAll('.hz-dn-tooth.is-on').length === 1, 'failed save → "NOT saved" + Retry, selection not faked');
    st.querySelector('button').click(); await wait(300);
    ok(line(101).querySelectorAll('.hz-dn-tooth.is-on').length === 2, 'Retry saves 37');

    // quadrant
    var l102 = line(102);
    ok(l102.querySelectorAll('.hz-dn-q[data-unit="quadrant"]').length === 4, 'per-quadrant act: Q1-Q4 (permanent band)');
    l102.querySelector('[data-v="4"]').click(); await wait(300);
    ok(line(102).querySelector('[data-v="4"]').classList.contains('is-on'), 'Q4 chosen');
    line(102).querySelector('[data-more]').click(); await wait(100);
    ok(line(102).querySelectorAll('.hz-dn-q[data-unit="quadrant"]').length === 8, '"show primary" reveals Q5-Q8');

    // surface on a filling
    line(103).querySelector('[data-v="26"]').click(); await wait(300);
    ok(line(103).querySelector('.hz-dn-surf'), 'filling: surface picker shown after choosing a tooth');
    line(103).querySelector('[data-surf="O"]').click(); await wait(300);
    line(103).querySelector('[data-surf="M"]').click(); await wait(300);
    var last = window.__calls.filter(function (c) { return /teeth\.php/.test(c) && /"order_id":103/.test(c); }).pop();
    ok(/"surface":"OM"|"surface":"MO"/.test(last), 'surfaces sent for tooth 26: ' + last.replace(/^.*items/, 'items'));
    ok(!line(101).querySelector('.hz-dn-surf'), 'no surface picker on an extraction');

    // removed line + over-quantity line
    ok(line(104).classList.contains('is-gone') && line(104).querySelector('s') && /removed from the bill/.test(line(104).textContent), 'removed act line struck through, teeth kept');
    ok(/The bill now says 1 but 2/.test(line(105).textContent), 'over-quantity line reports the inconsistency');
    line(105).querySelector('[data-v="38"]').click(); await wait(300);
    ok(line(105).querySelectorAll('.hz-dn-tooth.is-on').length === 2 && /Remove teeth first/.test(line(105).textContent), 'over-quantity: adding refused');
    line(105).querySelector('[data-v="28"]').click(); await wait(300);
    ok(line(105).querySelectorAll('.hz-dn-tooth.is-on').length === 1 && !/The bill now says/.test(line(105).textContent), 'over-quantity: removing allowed, warning clears');

    // per-act note
    var note = $('#dnNote101'); note.value = '  mobile grade 3 '; note.dispatchEvent(new Event('change', { bubbles: true })); await wait(300);
    ok(note.value === 'mobile grade 3' && /Saved/.test(note.parentNode.textContent), 'act note saved (trimmed by the server)');

    // visit fields
    var rdv = $('#dn_visit_next_rdv'); rdv.value = '2026-10-10'; rdv.dispatchEvent(new Event('change', { bubbles: true })); await wait(300);
    ok(/NOT saved: The next appointment must be after/.test(rdv.parentNode.textContent), 'RDV before the visit: NOT saved with the server message');
    rdv.value = '2026-11-03'; rdv.dispatchEvent(new Event('change', { bubbles: true })); await wait(300);
    ok(/Saved/.test(rdv.parentNode.textContent) && /RDV 2026-11-03/.test($('#dnRdvState').textContent), 'RDV saved and shown');
    var conc = $('#dn_visit_conclusion_of_exam'); conc.value = 'healing'; conc.dispatchEvent(new Event('change', { bubbles: true })); await wait(300);
    ok(/Saved/.test(conc.parentNode.textContent), 'conclusion saved');
    $('input[name="dn_visit_general_exam_status"][value="2"]').click(); await wait(300);
    ok(window.__calls.some(function (c) { return /"field":"general_exam_status","value":"2"/.test(c); }), 'oral exam Abnormal saved');

    // HIV detail visibility
    ok($('#dnHiv').hidden, 'HIV detail hidden while screening is not Positif');
    $('#pcm28').click(); await wait(200);
    ok(!$('#dnHiv').hidden, 'HIV detail shown when Positif is ticked');
    $('input[name="dn_visit_hiv_detail"][value="1"]').click(); await wait(300);
    ok(!$('[data-dn-show="visit.hiv_detail=1"]').hidden, 'TPT question appears for PLHIV');
    $('input[name="dn_visit_tpt"][value="1"]').click(); await wait(300);
    ok(!$('[data-dn-show="visit.tpt=1"]').hidden, 'TPT year appears when TPT = Yes');
    $('input[name="dn_visit_hiv_detail"][value="2"]').click(); await wait(300);
    ok($('[data-dn-show="visit.hiv_detail=1"]').hidden && !$('input[name="dn_visit_tpt"]:checked'), 'newly positive hides and clears TPT');

    // history allergy dependency
    $('input[name="dn_history_allergy"][value="1"]').click(); await wait(300);
    ok(!$('[data-dn-show="history.allergy=1"]').hidden, 'allergy Yes shows "specify"');
    $('input[name="dn_history_allergy"][value="3"]').click(); await wait(300);
    ok($('[data-dn-show="history.allergy=1"]').hidden, 'allergy Unknown hides "specify"');

    // presumptive diagnosis
    var s = $('#dnPxSearch'); s.value = 'car'; s.dispatchEvent(new Event('input')); await wait(500);
    $('#dnPxSug button[data-id]').click(); await wait(300);
    ok(/Dental caries/.test($('#dnPxChips').textContent), 'presumptive chip added');
    ok(!window.__calls.some(function (c) { return /order_diagnostic|diag_client/.test(c); }), 'nothing sent to the final-diagnosis endpoints');
    $('#dnPxChips .hz-dn-x').click(); await wait(300);
    ok(/None noted/.test($('#dnPxChips').textContent), 'presumptive chip removed');

    // overview + invoice
    document.getElementById('nav-overview-tab').click(); await wait(800);
    var ov = $('#nav-overview') ? $('#nav-overview').textContent : document.body.textContent;
    ok(/Dental acts/.test(ov) && /Extraction adult/.test(ov) && /46, 37|37, 46/.test(ov), 'overview lists dental acts with teeth');
    ok(/Next RDV/.test(ov) && /2026-11-03/.test(ov), 'overview shows next RDV');
    document.getElementById('nav-invoice-tab').click(); await wait(800);
    ok(/Teeth: (46, 37|37, 46)/.test(document.getElementById('nav-invoice').textContent), 'invoice line shows the teeth');

    out.unshift('RESULT ' + pass + ' passed, ' + fail + ' failed');
    var pre = document.createElement('pre'); pre.id = '__results'; pre.textContent = out.join('\n'); document.body.appendChild(pre);
  }
  window.addEventListener('load', function () { run().catch(function (e) { var pre = document.createElement('pre'); pre.id = '__results'; pre.textContent = 'CRASH ' + e.stack + '\nERRS ' + JSON.stringify(window.__errs) + '\nCALLS ' + JSON.stringify(window.__calls) + '\n' + out.join('\n'); document.body.appendChild(pre); }); });
})();
