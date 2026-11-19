(function () {
  setTimeout(run, 2000);
  function run() {
  var out = [], pass = 0, fail = 0;
  function ok(c, m) { if (c) pass++; else fail++; out.push((c ? 'PASS ' : 'FAIL ') + m); }
  var steps = [].map.call(document.querySelectorAll('#nav-tab .nav-link:not([hidden]) .hz-step-l'), function (e) { return e.textContent; });
  var title = window.HZ_CARE.assessTitle;
  out.push('profile ' + window.HZ_CARE.profile + ' title ' + title + ' steps: ' + steps.join(' | '));
  ok(window.HZ_CARE.profile !== 'mental', 'profile is not mental');
  ok(title !== 'Mental Health Records', 'tab 4 is not renamed');
  ok(steps.length === 12 && steps[3] === title, '12 tabs and position 4 uses this service title');
  ok(!document.getElementById('mhSide') && !document.getElementById('hzMentalSrc'), 'no mental health records markup');
  var pre = document.createElement('pre'); pre.id = '__results'; pre.textContent = out.join('\n') + '\n' + pass + ' passed, ' + fail + ' failed';
  document.body.appendChild(pre);
  }
})();
