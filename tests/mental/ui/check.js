(function () {
  setTimeout(run, 2000);
  function run() {
  var out = [], pass = 0, fail = 0;
  function ok(c, m) { if (c) pass++; else fail++; out.push((c ? 'PASS ' : 'FAIL ') + m); }
  var steps = [].map.call(document.querySelectorAll('#nav-tab .nav-link:not([hidden]) .hz-step-l'), function (e) { return e.textContent; });
  out.push('profile ' + (window.HZ_CARE && window.HZ_CARE.profile) + ' steps: ' + steps.join(' | '));
  var expect = ['Overview', 'Vital signs', 'Complaints', 'Mental Health Records', 'Consultation', 'Lab tests', 'Diagnosis', 'Treatment', 'Hospitalisation', 'Referral', 'Clinical notes', 'Invoice'];
  ok(window.HZ_CARE.profile === 'mental', 'profile = mental');
  ok(steps.length === 12 && steps.join('|') === expect.join('|'), '12 tabs, Mental Health Records at position 4');
  ['Intake', 'Genogram', 'Mental state', 'PHQ-9', 'Follow-up'].forEach(function (name) {
    ok(steps.indexOf(name) === -1, name + ' is not a top-level tab');
  });
  var side = document.getElementById('mhSide');
  ok(side && side.closest('#nav-imci') && !side.closest('#nav-tab'), 'sidebar is inside tab 4');
  ok(side && side.querySelectorAll('[data-mh-go]').length === 8, 'eight internal sections');
  var keep = document.getElementById('mhScreenKeep');
  ok(keep && keep.querySelector('input[name="fever_history"]') && /History of fever in the last 48 hours/.test(keep.textContent), 'fever question stays on the records tab');
  ok(keep && keep.querySelector('input[name="outcome_selection"]'), 'visit outcome stays on the records tab');
  ok(document.getElementById('mhScreen') && document.getElementById('mhScreen').querySelector('#v-GroupName2Div'), 'existing HIV radios are inside HIV detail');
  ok(document.getElementById('mhHiv'), 'HIV detail fields are present');
  ['v-GroupName1Div', 'v-GroupName3Div', 'v-GroupName4Div', 'v-GroupName5Div', 'v-GroupName6Div'].forEach(function (id) {
    var pane = document.getElementById(id);
    ok(pane && pane.hidden, id + ' stays hidden');
  });
  ok(document.querySelectorAll('[data-mh-mse]').length === 23, '23 mental state items');
  ok(document.querySelectorAll('input[name="mh_phq_9"]').length === 4, 'PHQ-9 item 9 has four scores');
  var pre = document.createElement('pre'); pre.id = '__results'; pre.textContent = out.join('\n') + '\n' + pass + ' passed, ' + fail + ' failed';
  document.body.appendChild(pre);
  }
})();
