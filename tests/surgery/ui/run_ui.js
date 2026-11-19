/* Surgery UI test (Playwright, headless Chromium) against the REAL pages and endpoints of a copy of the tree served by
   serve.sh on the SCRATCH DB <dev>_sgtest. Nothing is stubbed. Run tests/surgery/ui/run_ui.sh (it starts the servers).
   env: PW (playwright-core path), CHROME (chromium binary), SG_URL (nurse server), SG_URL_MANAGER, SG_SHOTS (screenshots dir). */
const { chromium } = require(process.env.PW || 'playwright-core');
const { execSync } = require('child_process');
const URL = process.env.SG_URL || 'http://127.0.0.1:8199';
const URL_MGR = process.env.SG_URL_MANAGER || 'http://127.0.0.1:8198';
const SHOTS = process.env.SG_SHOTS || require('os').tmpdir() + '/sg-shots';
const FX = JSON.parse(execSync('php ' + __dirname + '/reset.php').toString());
const SQL = q => require('child_process').execFileSync('php', [__dirname + '/sql.php', q]).toString();
let pass = 0, fail = 0;
const ok = (c, m) => { if (c) { pass++; console.log('  PASS ' + m); } else { fail++; console.log('  FAIL ' + m); } };
require('fs').mkdirSync(SHOTS, { recursive: true });
const SG = '/opd/surgery.php?service=8&client_id=' + FX.patient + '&date=' + FX.date;
const OPD = '/opd/opd-adult.php?service=1&client_id=' + FX.other + '&date=' + FX.date;
const plus = (d, n) => { const t = new Date(d + 'T12:00:00'); t.setDate(t.getDate() + n); return t.getFullYear() + '-' + String(t.getMonth() + 1).padStart(2, '0') + '-' + String(t.getDate()).padStart(2, '0'); };

function watch(page) {
  const errs = [];
  page.on('pageerror', e => errs.push('pageerror ' + e.message));
  page.on('console', m => { if (m.type() === 'error') errs.push('console ' + m.text().split('\n')[0]); });
  page.on('response', r => { if (r.status() >= 400) errs.push('http ' + r.status() + ' ' + r.url().replace(/^https?:\/\/[^/]+/, '').replace(/\?.*$/, '')); });
  return errs;
}
const norm = list => [...new Set(list.map(e => e.replace(/client_id=\d+|service=\d+|patient_id=\d+/g, '').replace(/:\d+:\d+/g, '')))].sort();

(async () => {
  const browser = await chromium.launch({ executablePath: process.env.CHROME, args: ['--no-sandbox'] });
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 768 } });
  const page = await ctx.newPage();
  const errs = watch(page);
  const $ = s => page.$(s);
  const vis = s => page.isVisible(s);
  const val = s => page.$eval(s, e => e.value);
  const stateOf = async sel => page.$eval(sel, e => { const f = e.closest('.hz-sg-f'); const s = f && f.querySelector(':scope > .hz-sg-state'); return s ? s.textContent : ''; });
  const settle = () => page.waitForFunction(() => !document.querySelector('.hz-sg-state.is-saving'), null, { timeout: 8000 }).catch(() => {});
  const text = async (id, v) => { await page.fill('#' + id, v); await page.press('#' + id, 'Tab'); await settle(); };
  const radio = async (name, v) => { await page.click('label.hz-seg-opt:has(input[name="' + name + '"][value="' + v + '"])'); await settle(); };
  const sec = async k => { await page.click('#sg-sec-' + k); await page.waitForTimeout(120); };

  console.log('reference: OPD Adults (service 1)');
  await page.goto(URL + OPD); await page.waitForTimeout(3500);
  const opdSteps = await page.$$eval('#nav-tab .nav-link:not([hidden]) .hz-step-l', e => e.map(x => x.textContent));
  ok(opdSteps.length === 12 && opdSteps[3] === 'Screening', 'OPD Adults: 12 steps, Screening at 4: ' + opdSteps.join(' | '));
  ok(!(await $('#sgSide')) && !(await $('link[href*="surgery.css"]')) && !(await $('script[src*="surgery-modal.js"]')), 'OPD Adults loads none of the surgery code');
  const opdScreens = await page.$$eval('#nav-imci #v-pills-tab .nav-link:not([hidden])', e => e.length);
  const opdErrs = norm(errs); errs.length = 0;

  console.log('worklist');
  await page.goto(URL + '/care/worklist.php?service=8&date=' + FX.date); await page.waitForTimeout(2500);
  ok(/Surgery worklist/i.test(await page.title() + await page.textContent('body')), 'Surgery worklist opens');
  const hrefs = await page.$$eval('a', as => as.map(a => a.getAttribute('href') || '').filter(h => /client_id=/.test(h)));
  ok(hrefs.length > 0 && hrefs.every(h => h.indexOf('../opd/surgery.php?service=8') === 0), 'Open care links go to opd/surgery.php: ' + (hrefs[0] || 'none'));
  ok(!hrefs.some(h => /opd-adult|consultation\.php/.test(h)), 'no Surgery row links to opd-adult.php or the old consultation page');
  errs.length = 0;

  console.log('surgery page');
  await page.goto(URL + SG); await page.waitForTimeout(3500);
  ok(await page.title() === 'Medisoft Surgery', 'page title');
  ok(await vis('#hzCare'), 'care modal opens on arrival, as on OPD Adults');
  const steps = await page.$$eval('#nav-tab .nav-link:not([hidden]) .hz-step-l', e => e.map(x => x.textContent));
  ok(steps.length === 12, '12 primary steps: ' + steps.join(' | '));
  ok(steps.every((s, i) => i === 3 ? s === 'Surgical Records' : s === opdSteps[i]), 'same steps, same order as OPD Adults; only step 4 is labelled Surgical Records');
  ok(await page.evaluate(() => window.HZ_CARE.profile === 'surgery' && window.HZ_CARE.service === 8), 'profile surgery, service 8');
  ok(await page.$eval('.hz-actions', e => /Open care/.test(e.textContent) && /Fiche MUSA/.test(e.textContent) && /Internal Orientation/.test(e.textContent) && /Complete/.test(e.textContent)), 'same action bar as OPD Adults');
  ok(await page.$eval('#nav-imci-tab', b => b.disabled), 'step 4 locked until vitals are recorded (same gate as OPD Adults)');

  console.log('vitals');
  await page.click('#nav-vital-sign-tab'); await page.waitForTimeout(300);
  await page.evaluate(() => {
    const v = { 2: 168, 3: 64, 27: 27, 28: 3, 29: 36.9, 20: 98, 30: 78, 11: 118, 12: 76, 5: 16 };
    const pane = document.getElementById('nav-vital-sign');
    Object.keys(v).forEach(id => { const i = pane.querySelector('[data-vital-id="' + id + '"]'); if (i) { i.value = v[id]; i.dispatchEvent(new Event('input', { bubbles: true })); } });
  });
  await page.click('#hzVitSave'); await page.waitForTimeout(1500);
  ok(!(await page.$eval('#nav-imci-tab', b => b.disabled)), 'vitals saved through the Vitals step; step 4 unlocked');

  console.log('step 4: Surgical Records');
  await page.click('#nav-imci-tab'); await page.waitForTimeout(400);
  const side = await page.$$eval('#sgSide [data-sg-go]', e => e.map(x => x.textContent));
  ok(side.join('|') === 'Screening|Procedures|Clinical history|Procedure & consent|Safety checklist|Anaesthesia|Operative note|Post-op & follow-up|Complete record|Surgical history', 'internal sidebar: ' + side.join(' | '));
  ok(await page.$eval('#sgSide', e => !!e.closest('#nav-imci') && !e.closest('#nav-tab')), 'the sidebar lives inside step 4, not in the primary tabs');
  ok(await vis('#sgScreen') && await vis('#sgScreen #v-pills-tab'), 'Screening opens first: OPD Adults screening, moved as it is');
  ok(await page.$$eval('#sgScreen #v-pills-tab .nav-link:not([hidden])', e => e.length) === opdScreens, 'same screening sections as OPD Adults (' + opdScreens + ')');
  ok(await $('#sgScreen input[name="fever_history"]') && await $('#sgScreen input[name="outcome_selection"]') && await $('#sgScreen input[name="hiv_selection"]'), 'fever history, outcome and HIV screening are there');
  ok(!(await $('#hzSurgerySrc')), 'hidden source container emptied and removed');

  console.log('procedures');
  await sec('procs');
  ok(await vis('#sgProcedures') && !(await vis('#sgScreen')), 'Procedures opens, Screening hides');
  ok(/No surgical record for this visit yet/.test(await page.textContent('#sgProcList')), 'empty state');
  const actBtn = await $('#sgActs [data-sg-order]');
  ok(actBtn && /Incision and drainage/.test(await actBtn.textContent()), 'the act billed today is offered: ' + (actBtn ? (await actBtn.textContent()).trim() : 'none'));
  await sec('preop');
  ok(await vis('#sgNoProc') && !(await vis('#sgPreop')), 'a procedure section without a selected procedure says so');
  await sec('procs');
  await page.click('#sgActs [data-sg-order]'); await page.waitForTimeout(1200);
  ok(await vis('#sgPreop') && /Incision and drainage/.test(await page.textContent('#sgCurrent')) && /Draft/.test(await page.textContent('#sgCurrent')), 'record started from the act; Procedure & consent opens; banner names it (Draft)');
  ok(!(await vis('[data-sg-typed]')), 'name of a billed procedure is not editable');

  console.log('procedure & consent');
  await text('sg_proc_indication', 'Abscess, left forearm, 4 cm, fluctuant');
  ok(/Saved/.test(await stateOf('#sg_proc_indication')), 'text field shows Saved');
  await radio('sg_proc_urgency', 1);
  await text('sg_proc_site', 'Left forearm, volar');
  await radio('sg_proc_laterality', 1);
  ok(!(await vis('#sgPreop [data-sg-show="consent=1"]')), 'Consent given by hidden until consent = Yes');
  await radio('sg_proc_consent', 1);
  ok(await vis('#sgPreop [data-sg-show="consent=1"]'), 'Consent given by appears after consent = Yes');
  await radio('sg_proc_consent_by', 1);
  let row = JSON.parse(SQL('SELECT * FROM sg_procedure WHERE patient_id = ' + FX.patient + " AND visit_date = '" + FX.date + "' AND deleted = 0"))[0];
  ok(row && row.indication === 'Abscess, left forearm, 4 cm, fluctuant' && +row.urgency === 1 && +row.consent === 1 && +row.consent_by === 1 && +row.service_id === 8 && row.order_id, 'saved in sg_procedure, keyed to patient ' + FX.patient + ', ' + FX.date + ', service 8, the billed order');

  console.log('safety checklist');
  await sec('check');
  ok(await page.$$eval('#sgChecklist [data-sg-check]', e => e.length) === 12, '12 checklist items');
  ok(!(await $('#sgChecklist input[name="sg_check_si_identity"][value="3"]')) && !!(await $('#sgChecklist input[name="sg_check_si_site_marked"][value="3"]')), 'N/A offered only where allowed');
  for (const code of await page.$$eval('#sgChecklist [data-sg-check]', e => e.map(x => x.dataset.sgCheck))) {
    if (code === 'so_handover') continue;
    await radio('sg_check_' + code, code === 'so_specimen' ? 3 : 1);
  }
  ok(+JSON.parse(SQL('SELECT COUNT(*) n FROM sg_checklist'))[0].n === 11, '11 answers saved in sg_checklist');

  console.log('anaesthesia + operative note');
  await sec('anaes'); await radio('sg_proc_anaesthesia_type', 2);
  ok(await vis('#sg_proc_anaesthesia_agent'), 'agent field appears for local infiltration');
  await text('sg_proc_anaesthesia_agent', 'Lidocaine 1 %, 5 ml');
  await sec('op');
  await text('sg_proc_performed_by', 'Nurse Uwase');
  await text('sg_proc_started_at', '09:10');
  await page.fill('#sg_proc_ended_at', '08:55'); await page.press('#sg_proc_ended_at', 'Tab'); await settle();
  ok(/NOT saved: The end time cannot be before the start time/.test(await stateOf('#sg_proc_ended_at')) && await $('#sgOperative .hz-sg-state.is-err button'), 'server validation shown: NOT saved + reason + Retry');
  await text('sg_proc_ended_at', '09:30');
  ok(/Saved/.test(await stateOf('#sg_proc_ended_at')), 'corrected end time saved');
  await text('sg_proc_procedure_note', 'Incision 2 cm, 15 ml pus drained, cavity irrigated and packed.');
  await radio('sg_proc_wound_class', 4); await radio('sg_proc_closure', 1);
  await radio('sg_proc_specimen', 2); await radio('sg_proc_complication', 2);

  console.log('complete (incomplete first)');
  await sec('finish'); await page.click('#sgCompleteGo'); await page.waitForTimeout(800);
  const miss = await page.textContent('#sgFinishBody');
  ok(/Still missing \(3\)/.test(miss) && /Condition at end of procedure/.test(miss) && /Follow-up needed/.test(miss) && /Concerns for recovery handed over/.test(miss), 'Complete refused with the missing list: ' + miss.replace(/\s+/g, ' ').slice(0, 160));
  await sec('postop');
  await radio('sg_proc_condition_end', 1); await radio('sg_proc_follow_up', 1);
  ok(await vis('#sg_proc_follow_up_date'), 'follow-up details appear after Follow-up = Yes');
  await radio('sg_proc_follow_up_reason', 1);
  await text('sg_proc_follow_up_date', plus(FX.date, 2));
  await sec('check'); await radio('sg_check_so_handover', 1);
  await sec('finish'); await page.click('#sgCompleteGo'); await page.waitForTimeout(1000);
  ok(/Completed/.test(await page.textContent('#sgCurrent')) && /Completed/.test(await page.textContent('#sgFinishBody')), 'record completed');
  ok(+JSON.parse(SQL('SELECT status FROM sg_procedure WHERE deleted = 0 AND visit_date = \'' + FX.date + '\''))[0].status === 2, 'status 2 in the database');
  await sec('op');
  ok(await page.$eval('#sg_proc_findings', e => e.disabled) && await page.$eval('input[name="sg_proc_wound_class"][value="1"]', e => e.disabled), 'completed record is read-only on screen');
  await screenshotStep('desktop-completed');

  console.log('reopen + edit');
  await sec('finish');
  ok(await vis('#sgReopen') && !(await vis('#sgCompleteGo')), 'Reopen offered, Complete hidden');
  await page.click('#sgReopenGo'); await page.waitForTimeout(300);
  ok(/Give the reason/.test(await page.textContent('#sgFinishState')), 'reopen needs a reason');
  await page.fill('#sgReopenReason', 'Findings not recorded'); await page.click('#sgReopenGo'); await page.waitForTimeout(1000);
  ok(/Draft/.test(await page.textContent('#sgCurrent')) && /Reopened on .*Findings not recorded/.test(await page.textContent('#sgFinishBody')), 'reopened, reason shown');
  await sec('op'); await text('sg_proc_findings', 'Thick pus, no foreign body');
  ok(/Saved/.test(await stateOf('#sg_proc_findings')), 'edit after reopen saved');
  await sec('finish'); await page.click('#sgCompleteGo'); await page.waitForTimeout(1000);
  ok(/Completed/.test(await page.textContent('#sgCurrent')), 'completed again');

  console.log('typed procedure + remove draft');
  await sec('procs');
  await page.click('#sgTypedGo'); await page.waitForTimeout(200);
  ok(/Type the name/.test(await page.textContent('#sgStartState')), 'typed start needs a name');
  await page.fill('#sgTypedName', 'Wound exploration'); await page.click('#sgTypedGo'); await page.waitForTimeout(1200);
  ok(/Wound exploration/.test(await page.textContent('#sgCurrent')) && await vis('[data-sg-typed]'), 'typed procedure started; its name is editable');
  await sec('procs');
  ok(await page.$$eval('#sgProcList .hz-sg-item', e => e.length) === 2 && /Every act billed today already has a surgical record/.test(await page.textContent('#sgActs')), 'two procedures; the billed act is no longer offered');
  await sec('finish'); await page.click('#sgRemoveGo'); await page.click('#sgRemoveYes'); await page.waitForTimeout(1200);
  ok(await page.$$eval('#sgProcList .hz-sg-item', e => e.length) === 1, 'draft removed from the list');
  ok(+JSON.parse(SQL("SELECT deleted FROM sg_procedure WHERE procedure_name = 'Wound exploration'"))[0].deleted === 1, 'removed draft kept in the database as deleted');

  console.log('clinical history (shared) + surgical history');
  await sec('history');
  await text('sg_history_history_present_illness', 'Painful swelling for 5 days');
  ok(/Saved/.test(await stateOf('#sg_history_history_present_illness')), 'history saved (care_visit_history)');
  await radio('sg_history_allergy', 1);
  ok(await vis('#sg_history_allergy_specify'), 'allergy detail appears for Allergy = Yes');
  await text('sg_history_allergy_specify', 'Penicillin');
  ok(JSON.parse(SQL('SELECT allergy_specify, service_id FROM care_visit_history WHERE patient_id = ' + FX.patient))[0].allergy_specify === 'Penicillin', 'allergy saved for service 8');
  await sec('past');
  ok(/Simple suture/.test(await page.textContent('#sgPastBody')) && (await page.textContent('#sgPastBody')).indexOf(FX.old) >= 0 && !/Incision/.test(await page.textContent('#sgPastBody')), "earlier visit listed in Surgical history; today's is not");

  console.log('overview');
  await page.click('#nav-overview-tab'); await page.waitForTimeout(600);
  const ov = await page.textContent('#nav-overview');
  ok(/Surgical records/.test(ov) && /Incision and drainage/.test(ov) && /1 of 1 completed/.test(ov) && ov.indexOf(plus(FX.date, 2)) >= 0, 'Overview summarises the surgical records and the follow-up date');

  console.log('retrieval after reload');
  const surgeryErrs = norm(errs);
  await page.reload(); await page.waitForTimeout(3500);
  await page.click('#nav-imci-tab'); await page.waitForTimeout(300); await sec('procs');
  ok(/Completed/.test(await page.textContent('#sgProcList')), 'saved record listed as Completed after reload');
  await page.click('[data-sg-open]'); await page.waitForTimeout(200);
  ok(await val('#sg_proc_indication') === 'Abscess, left forearm, 4 cm, fluctuant' && await page.$eval('input[name="sg_proc_urgency"][value="1"]', e => e.checked), 'fields filled back from the database');
  await sec('history');
  ok(await val('#sg_history_allergy_specify') === 'Penicillin', 'shared history filled back');

  console.log('errors');
  /* the only 4xx this script provokes on purpose: end time before start (400) and Complete on an incomplete record (409);
     the browser also logs each as "Failed to load resource" */
  const expected = ['http 400 /app/api/surgery/procedure.php', 'http 409 /app/api/surgery/procedure.php'];
  const provoked = e => expected.indexOf(e) >= 0 || /^console Failed to load resource: .* (400|409) /.test(e);
  const extra = surgeryErrs.filter(e => opdErrs.indexOf(e) === -1 && !provoked(e));
  ok(extra.length === 0, 'no console/HTTP error beyond the OPD Adults baseline' + (extra.length ? ': ' + extra.join(' ; ') : ''));
  ok(expected.every(e => surgeryErrs.indexOf(e) >= 0), 'the two provoked refusals (400 bad end time, 409 incomplete) came from the server');
  ok(!surgeryErrs.some(e => /surgery-modal|care\/history|^pageerror .*sg/.test(e) || (/app\/api\/surgery/.test(e) && !provoked(e))), 'no other error from the surgery code or its endpoints');
  console.log('    baseline errors (host, also on OPD Adults): ' + opdErrs.length);

  console.log('API guards');
  const r415 = await page.request.post(URL + '/app/api/surgery/procedure.php?action=save', { headers: { 'Content-Type': 'text/plain' }, data: '{}' });
  ok(r415.status() === 415, 'POST without JSON content type refused (415)');
  const rx = await page.request.post(URL + '/app/api/surgery/procedure.php?action=save', { data: { patient_id: FX.other, id: +row.id, field: 'indication', value: 'x' } });
  ok(rx.status() === 409 && /No such procedure for this patient/.test(await rx.text()), "another patient's id cannot write this record (409)");

  console.log('responsive');
  /* the shared top navbar (care/sections/navbar.php) is wider than a phone on OPD Adults too: compare with it, and
     require the surgical records themselves to fit the screen */
  const opdPage = await ctx.newPage();
  for (const [w, h, name] of [[768, 1024, 'tablet'], [390, 844, 'mobile']]) {
    await opdPage.setViewportSize({ width: w, height: h });
    await opdPage.goto(URL + OPD); await opdPage.waitForTimeout(2500);
    const opdSw = await opdPage.evaluate(() => document.documentElement.scrollWidth);
    await page.setViewportSize({ width: w, height: h });
    await page.waitForTimeout(400);
    await sec('op');
    const m = await page.evaluate(() => ({ sw: document.documentElement.scrollWidth, iw: window.innerWidth,
      dir: getComputedStyle(document.getElementById('sgRecords')).flexDirection, panel: document.getElementById('sgPanel').getBoundingClientRect().width,
      right: Math.max(...[...document.querySelectorAll('#sgRecords *')].filter(e => e.offsetParent !== null).map(e => e.getBoundingClientRect().right)) }));
    ok(m.sw <= opdSw, name + ' ' + w + 'px: page no wider than OPD Adults at the same width (' + m.sw + ' vs ' + opdSw + ')');
    ok(m.right <= m.iw + 1, name + ': the surgical records fit the screen (right edge ' + Math.round(m.right) + ' ≤ ' + m.iw + ')');
    ok(w > 900 || m.dir === 'column', name + ': sidebar stacks above the panel (' + m.dir + ')');
    ok(m.panel > w * 0.6, name + ': form panel uses the width (' + Math.round(m.panel) + 'px)');
    await screenshotStep(name);
  }
  await opdPage.close();
  await page.setViewportSize({ width: 1366, height: 768 });

  console.log('manager (read only)');
  const mctx = await browser.newContext({ viewport: { width: 1366, height: 768 } });
  const mp = await mctx.newPage();
  await mp.goto(URL_MGR + SG); await mp.waitForTimeout(3500);
  await mp.evaluate(() => { const t = document.getElementById('nav-imci-tab'); t.disabled = false; t.click(); });
  await mp.click('#sg-sec-procs'); await mp.waitForTimeout(200);
  ok(!(await mp.isVisible('#sgStart')), 'manager: no Start a record');
  await mp.click('[data-sg-open]'); await mp.waitForTimeout(200);
  ok(await mp.$eval('#sg_proc_indication', e => e.disabled) && /may read but not record/.test(await mp.textContent('#sgCurrent')), 'manager: fields locked, told why');
  await mp.click('#sg-sec-finish');
  ok(!(await mp.isVisible('#sgReopen')), 'manager: no Reopen');
  const r403 = await mp.request.post(URL_MGR + '/app/api/surgery/procedure.php?action=reopen', { data: { patient_id: FX.patient, id: +row.id, reason: 'x' } });
  ok(r403.status() === 403, 'manager POST refused by the server (403)');
  await mctx.close();

  console.log('anonymous (real Apache)');
  for (const ep of ['procedure.php?patient_id=1&date=' + FX.date, 'selftest.php', 'migrate.php']) {
    const r = await ctx.request.get('http://localhost/hie/medisoft/app/api/surgery/' + ep, { headers: { Cookie: '' } }).catch(() => null);
    ok(r && r.status() === 401, 'anonymous GET app/api/surgery/' + ep.replace(/\?.*/, '') + ' → ' + (r ? r.status() : 'no answer'));
  }

  await browser.close();
  console.log('\n' + pass + ' passed, ' + fail + ' failed  (screenshots: ' + SHOTS + ')');
  process.exit(fail ? 1 : 0);

  async function screenshotStep(n) { await page.screenshot({ path: SHOTS + '/' + n + '.png', fullPage: false }); }
})().catch(e => { console.error(e); process.exit(2); });
