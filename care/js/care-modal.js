// Lives in care/js/ since 13 Sep 2026 (was pcmi/js/). Shared care modal for pcmi.php, pcmi-red.php, pcmi-yellow.php and, since 11 Sep
// 2026, opd/opd-adult.php. Config comes from window.HZ_CARE.
//
// Profiles, chosen by HZ.profile — 'imci' (default, the three PCIME pages), 'adult' (opd-adult.php),
// 'anc' (cpn.php), 'maternity' (maternity.php), 'dental', 'nutrition', 'mental', 'inpatient', and 'eye'
// (opd-adult.php for service 3). Eye assessment is kept in the step bar only when that button exists.
// Optional profile hooks, all absent on the first four (so they behave exactly as before):
// P.extend(ctx) adds steps after the shared ones exist · P.stepIcons · P.gateRange(total) ·
// P.invoiceNote(line) · P.overviewRows(dl, none) · P.bpOptionalUnder5 · P.referToNutrition (false hides the
// Overview's "Refer to nutrition" action; 'nutrition' profile, 16 Oct 2026). Since 7 Oct 2026 (code quality pass) the profiles live in
// js/care-profiles.js and the clinical limits in js/care-rules.js; both load before this file. Everything
// that differs between the profiles is looked up through the P object; nothing else in this file tests
// the profile.

(function () {
    var HZ = window.HZ_CARE || {};
    if (HZ.profile === undefined) HZ.profile = 'imci';
    if (HZ.api === undefined) HZ.api = '../care/api/';       // the shared read-only APIs (care/api/), relative to the page; pcmi/*.php rely on this default
    if (HZ.worklist === undefined) HZ.worklist = '../care/worklist.php';
    if (HZ.assessTitle === undefined) HZ.assessTitle = HZ.profile === 'adult' ? 'Screening' : 'IMCI assessment';
    if (HZ.rulesLabel === undefined) HZ.rulesLabel = '';       // e.g. 'Adult limits, 12 and over' -- shown as a chip
    if (HZ.clientId === undefined) HZ.clientId = 0;
    if (HZ.service === undefined) HZ.service = 0;
    if (HZ.serviceName === undefined) HZ.serviceName = '';
    if (HZ.date === undefined) HZ.date = '';
    if (HZ.insurance === undefined) HZ.insurance = '';
    if (HZ.ageYears === undefined) HZ.ageYears = null;
    if (HZ.ageMonths === undefined) HZ.ageMonths = null;
    if (HZ.patientName === undefined) HZ.patientName = '';
    if (HZ.band === undefined) HZ.band = '';
    if (HZ.ageDays === undefined) HZ.ageDays = null;


    /* The clinical limits (care-rules.js) and this page's profile (care-profiles.js) are loaded
       before this file; refuse to run half-configured rather than fall back silently. */
    var HZ_RULES = window.HZ_RULES, HZ_CARE_PROFILES = window.HZ_CARE_PROFILES;
    if (!HZ_RULES || !HZ_CARE_PROFILES) throw new Error('care-modal.js: load js/care-rules.js and js/care-profiles.js first.');
    if (!HZ_CARE_PROFILES[HZ.profile]) throw new Error('care-modal.js: no care profile "' + HZ.profile + '".');
    var HZ_BANDS = HZ_RULES.bands, hzBandForDays = HZ_RULES.bandForDays, HZ_VITAL_LIMITS = HZ_RULES.limits;
    var P = HZ_CARE_PROFILES[HZ.profile]({ HZ: HZ, rules: HZ_RULES, esc: hzEsc, assessFromCounters: hzAssessFromCounters });

    /* MEDISOFT_SHARED_VITALS_ONLY */
    if (HZ.vitalsOnly) {

        // MEDISOFT_SHARED_VITALS_EARLY_INIT
        hzHistCache = null;
        ageMonthsGlobal = HZ.ageMonths;

        function sharedVitalsError(message) {
            var status = document.getElementById('vital-status');

            if (!status) {
                status = document.createElement('p');
                status.setAttribute('role', 'alert');
                var host = document.getElementById('tab-consult');
                if (host) host.prepend(status);
            }

            status.textContent = message;
            status.style.color = '#b91c1c';
            status.style.fontWeight = '600';
        }


        function bootSharedVitals() {

            if (!HZ.clientId) return;


            /* MEDISOFT_VITALS_SCOPED_FORM */

            var pane = document.querySelector(
                '#tab-consult #nav-vital-sign'
            );

            if (!pane) {
                sharedVitalsError('Consultation vital signs pane not found.');
                return;
            }

            var forms = pane.querySelectorAll('#vitalSignsForm');

            if (forms.length !== 1) {
                sharedVitalsError(
                    'Consultation vital signs forms found: ' +
                    forms.length
                );
                return;
            }

            var form = forms[0];

            var opener = form.querySelector('#view-vitals-btn');

            // Select the modal belonging to this consultation.
            var vm = pane.nextElementSibling;

            if (!vm || vm.id !== 'vitalsModal') {

                var candidates = document.querySelectorAll(
                    '#tab-consult #nav-tabContent > #vitalsModal'
                );

                if (candidates.length === 1) {
                    vm = candidates[0];
                } else {
                    var all = document.querySelectorAll('#vitalsModal');
                    vm = all.length === 1 ? all[0] : null;
                }
            }

            if (!vm || !opener ||
                !vm.querySelector('#all-vitals-body')) {

                sharedVitalsError(
                    'Shared history modal or its controls not found.'
                );
                return;
            }

            // Preserve the original component's global field lookups.
            var fields = [pane, form].concat(
                Array.prototype.slice.call(form.querySelectorAll('[id]'))
            );

            var conflict = fields.find(function (field) {
                return document.getElementById(field.id) !== field;
            });

            if (conflict) {
                sharedVitalsError(
                    'Conflicting consultation field: ' + conflict.id
                );
                return;
            }

            var patient = form.querySelector('[name="patient_id"]');
            var service = form.querySelector('[name="service"]');
            var date = form.querySelector('[name="date"]');

            if (!patient || !service || !date ||
                Number(patient.value) !== Number(HZ.clientId) ||
                Number(service.value) !== Number(HZ.service) ||
                date.value !== HZ.date) {

                var status = document.getElementById('vital-status');

                if (status) {
                    status.textContent =
                        'Vital signs unavailable: visit context mismatch.';
                }

                sharedVitalsError(
                    'Cannot initialize shared vitals: patient, service or date mismatch.'
                );
                return;
            }

            // Keep the original Bootstrap modal.
            document.body.prepend(vm);

            // Open the selected existing modal directly.
            opener.removeAttribute('data-bs-toggle');
            opener.removeAttribute('data-bs-target');

            opener.addEventListener('click', function (event) {
                event.preventDefault();

                if (window.bootstrap && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(vm).show();
                } else {
                    sharedVitalsError('Bootstrap modal is unavailable.');
                }
            });

            var body = vm.querySelector('#all-vitals-body');
            if (body) {
                hzPrepareVitalsHistory(vm, body.closest('table'));
            }

            // Reuse the existing medical history renderer.
            vm.addEventListener('show.bs.modal', function () {
                hzVitalsSummary();
            });

            // Ensure the original modal is above its backdrop.
            vm.addEventListener('shown.bs.modal', function () {
                var top = 0;

                document.querySelectorAll('.modal-backdrop.show')
                    .forEach(function (b) {
                        var z = parseInt(getComputedStyle(b).zIndex, 10);
                        if (Number.isFinite(z)) top = Math.max(top, z);
                    });

                var current = parseInt(getComputedStyle(vm).zIndex, 10);

                if (!Number.isFinite(current) || current <= top) {
                    vm.style.setProperty('z-index',
                        String(top + 10), 'important');
                }
            });

            // This is the exact component used by OPD.
            hzVitalsPanel();

            console.info('Existing shared vital signs initialized.');
        }

        function runSharedVitals() {
            try {
                bootSharedVitals();
            } catch (error) {
                sharedVitalsError(
                    'Shared vitals initialization failed: ' +
                    (error.name || 'JavaScript error')
                );
                console.error('Shared vitals initialization failed.');
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener(
                'DOMContentLoaded', runSharedVitals
            );
        } else {
            runSharedVitals();
        }

        // Do not initialize the entire OPD encounter modal.
        return;
    }



    /* the assessment step summarised from its sub-pill counters (anc / maternity forms) */
    function hzAssessFromCounters() {
        var out = [];
        document.querySelectorAll('#v-pills-tab .hz-imci-n.is-on, .hz-imci-nav .hz-imci-n.is-on').forEach(function (b) {
            var btn = b.closest('.nav-link'); if (!btn) return;
            var t = btn.querySelector('.hz-imci-t'); var label = t ? t.textContent.trim() : btn.textContent.replace(/^\s*\d+\s*/, '').trim();
            if (label) out.push(label + ' ' + b.textContent.trim());
        });
        return out;
    }

    function hzBandMark(head) {
        if (HZ.rulesLabel && head) {
            var rc = document.createElement('span');
            rc.className = 'hz-care-band hz-care-rules';
            rc.innerHTML = '<b>' + hzEsc(HZ.rulesLabel) + '</b>';
            var nr = head.querySelector('.hz-patient-name');
            if (nr) nr.appendChild(rc); else head.insertBefore(rc, head.querySelector('.hz-care-close'));
        }
        var band = HZ_BANDS[HZ.band];
        if (!band || !head) return;
        var dlg = head.parentElement;
        if (dlg) dlg.classList.add('hz-band', 'hz-band-' + HZ.band);

        var chip = document.createElement('span');
        chip.className = 'hz-care-band';
        chip.innerHTML = '<span class="hz-wl-dot is-' + HZ.band + '"></span>'
                       + '<b>' + hzEsc(band.label) + '</b><small>' + hzEsc(band.range) + '</small>';

        // Flag only a clear mismatch: a day either side of a boundary is left alone,
        // because the register and the HMIS form disagree by one there.
        var actual = hzBandForDays(HZ.ageDays);
        if (actual && actual !== HZ.band) {
            var near = Math.abs(HZ.ageDays - band.lo) <= 1 || Math.abs(HZ.ageDays - band.hi) <= 1;
            if (!near) {
                var says = actual === 'over5' ? 'over 5 years' : (HZ_BANDS[actual] ? HZ_BANDS[actual].label.toLowerCase() : actual);
                chip.className += ' is-off';
                chip.title = 'Age on file is ' + HZ.ageDays + ' days, which is the ' + says + '.';
                chip.innerHTML += '<span class="hz-care-band-w">age says ' + hzEsc(says) + '</span>';
            }
        }
        var nameRow = head.querySelector('.hz-patient-name');
        if (nameRow) nameRow.appendChild(chip);
        else head.insertBefore(chip, head.querySelector('.hz-care-close'));
    }
    if (HZ.autoOpen === undefined) HZ.autoOpen = false;
    if (HZ.imciFirst === undefined) HZ.imciFirst = 'v-pills-profile';

    /* The one escape helper for this file. Everything that reaches innerHTML
       goes through it -- patient names and free-text comments come from the
       host register and are not sanitised there. The apostrophe is included so
       the result is also safe inside a single-quoted attribute. */
    function hzEsc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    var stepLabels = {
        'nav-overview-tab':   'Overview',
        'nav-triage-tab':     'Complaints',
        'nav-vital-sign-tab': 'Vital signs',
        'nav-imci-tab':       HZ.assessTitle,
        'nav-consult-tab':    'Consultation',
        'nav-exam-tab':       'Lab tests',
        'nav-diag-tab':       'Diagnosis',
        'nav-treat-tab':      'Treatment',
        'nav-med-tab':        'Medication',
        'nav-consum-tab':     'Consumables',
        'nav-act-med-tab':    'Acts',
        'nav-hospital-tab':   'Hospitalisation',
        'nav-internal-tab':   'Internal transfer',   // 6 Nov 2026: opens the Internal Orientation dialog (like Referral)
        'nav-sec-diag-tab':   '2nd diagnosis',
        'nav-notes-tab':      'Clinical notes',
        'nav-outcome-tab':    'Outcome',
        'nav-invoice-tab':    'Invoice'
    };
    
    var stepPaths = {
        'Overview':        '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'Vital signs':     '<path d="M3 12h4l2.5-7 4 14 2.5-7h5"/>',
        'Complaints':      '<path d="M20.5 11.6a8 8 0 0 1-11.6 7.2L3.5 20.5l1.7-5.4a8 8 0 1 1 15.3-3.5z"/>',
        'IMCI assessment': '<path d="M10 6h10M10 12h10M10 18h10"/><path d="M3.5 6.2l1.2 1.2L7.2 4.9"/><path d="M3.5 12.2l1.2 1.2 2.5-2.5"/><path d="M3.5 18.2l1.2 1.2 2.5-2.5"/>',
        'Consultation':    '<path d="M6 3v6a4.5 4.5 0 0 0 9 0V3"/><path d="M4.5 3H6M15 3h1.5"/><path d="M10.5 13.4V15a4 4 0 0 0 8 0v-2.2"/><circle cx="18.5" cy="10.4" r="2.1"/>',
        'Lab tests':       '<path d="M9 3h6"/><path d="M10 3v6.6l-5 8a2 2 0 0 0 1.7 3h10.6a2 2 0 0 0 1.7-3l-5-8V3"/><path d="M7.2 15h9.6"/>',
        'Diagnosis':       '<path d="M16 4h2a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8.5" y="2.5" width="7" height="3.6" rx="1.2"/><path d="M8.5 11.5h7M8.5 15.5h4.5"/>',
        'Treatment':       '<path d="M10.6 20.4a5 5 0 0 1-7-7l6.8-6.8a5 5 0 0 1 7 7z"/><path d="M6.9 10.2l6.9 6.9"/>',
        'Hospitalisation': '<path d="M2.5 20.5V10"/><path d="M2.5 14.5h15a3.5 3.5 0 0 1 3.5 3.5v2.5"/><path d="M2.5 20.5h18.5"/><circle cx="7.6" cy="9.6" r="2.1"/>',
        'Referral':        '<path d="M20 12.5V19a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h6.5"/><path d="M15 3h6v6"/><path d="M11 13L20.4 3.6"/>',
        'Internal transfer': '<path d="M3.5 8h14l-3.4-3.4"/><path d="M20.5 16h-14l3.4 3.4"/>',
        'Clinical notes':  '<path d="M4 20.2h4L18.4 9.8a2.7 2.7 0 0 0-3.8-3.8L4 16.4z"/><path d="M13.6 6.6l3.8 3.8"/>',
        'Outcome':         '<path d="M5 21V4"/><path d="M5 5.2h12.6l-2.3 3.7 2.3 3.7H5"/>',
        'Invoice':         '<path d="M5.5 21V4.2a1 1 0 0 1 1.5-.9l2 1.2 2.5-1.3a1 1 0 0 1 1 0l2.5 1.3 2-1.2a1 1 0 0 1 1.5.9V21l-2.4-1.3a1 1 0 0 0-1 0L13 21l-2.6-1.3a1 1 0 0 0-1 0z"/><path d="M9.5 9.5h5M9.5 13.5h5"/>',
        'Medication':      '<path d="M10.6 20.4a5 5 0 0 1-7-7l6.8-6.8a5 5 0 0 1 7 7z"/><path d="M6.9 10.2l6.9 6.9"/>',
        'Acts':            '<path d="M14 6l4 4"/><path d="M20.5 7.5l-4-4"/><path d="M18.5 5.5L8 16v3.5H4.5"/><path d="M11.5 8.5l2 2M9 11l2 2"/>',
        'Consumables':     '<path d="M3 8.2L12 3.5l9 4.7v7.6L12 20.5 3 15.8z"/><path d="M3 8.2l9 4.7 9-4.7"/><path d="M12 12.9v7.6"/>'
    };
    var stepIcon = function (label) {
        var d = stepPaths[label] || (P.stepIcons && P.stepIcons[label]) || (label === HZ.assessTitle ? stepPaths['IMCI assessment'] : null); if (!d) return '';
        return '<svg class="hz-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" ' +
               'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + d + '</svg>';
    };
    /* "make vital sign mandatory and tab 3 to 10 can't be open before entering
       vital sign on a selected date" (added 2026-09-27). Same field ids and
       same any-one-counts threshold as hzOverviewStep's own "Vital signs not
       recorded" todo-item check further down - kept as its own small function
       rather than shared, so a future change to one doesn't silently change
       the other; if that list ever changes, mirror it here too. */
    function hzVitalsRecorded() {
        return ['height', 'weight', 'bmi', 'muac', 'pain', 'temp', 'oxygen', 'systolic', 'diastolic', 'heart', 'resp']
            .some(function (k) { var el = document.getElementById('vital-' + k); return el && String(el.value).trim() !== ''; });
    }
    /* Disables every nav-link marked .hz-tab-gate (steps 3-10, see the
       renumbering loop in build() below) until hzVitalsRecorded() is true,
       then enables them. Looks up #nav-tab itself rather than taking it as a
       parameter, so it can be called both from build()'s own scope and from
       hzVitalsPanel()'s save-success handler, which has no `nav` in scope. A
       disabled button never fires a click at all (native browser behaviour),
       so this alone stops both a data-bs-toggle="tab" step and the Referral
       button, which opens its own modal instead of a tab pane - no separate
       click-interception needed for either case. */
    var HZ_VITALS_GATE = true;   /* true = steps 3-11 stay locked until vitals exist for the selected date */
    function applyVitalsGate() {
        if (HZ.vitalsOnly) return;
        var nav = document.getElementById('nav-tab'); if (!nav) return;
        /* Vital signs are mandatory again (2026-10-27, requested): steps 3-11 are locked until
           vitals are on record for the visit date on screen. Between 2026-10-13 and 2026-10-27
           this was off; set HZ_VITALS_GATE = false to open every step regardless. */
        var unlocked = !HZ_VITALS_GATE || hzVitalsRecorded();
        var caseOk = hzCaseChosen();
        nav.querySelectorAll('.nav-link.hz-tab-gate').forEach(function (b) {
            var needCase = b.classList.contains('hz-tab-case') && !caseOk;   /* 7 Nov 2026: tab 4 onward also wait for NC / AC */
            b.disabled = !unlocked || needCase;
            b.title = !unlocked ? 'Record vital signs for this visit first' : (needCase ? 'Choose the case type (NC or AC) in Triage first' : '');
        });
        var need = document.getElementById('hzCaseNeed');
        if (need) need.hidden = caseOk;
        /* 7 Nov 2026 (OPD adults): Diagnosis (tab 7) stays shut until every Screening section has an entry
           and the patient has a complaint on the selected date. Only that one tab; it never opens a tab the other rules keep shut. */
        var dxb = document.getElementById('nav-diag-tab');
        if (dxb && HZ.profile === 'adult') {
            var why = hzDxWhy();
            if (why) { dxb.disabled = true; dxb.title = why; }
        }
    }
    function hzDxWhy() {
        var zr = document.querySelectorAll('input[name="zone"]');   /* 7 Nov 2026: the zone (Z / HZ / HD) is mandatory too */
        if (zr.length && ![].some.call(zr, function (r) { return r.checked; })) return 'Choose the zone (Z, HZ or HD) in the patient header first';
        var s = window.hzScreen;
        if (s && s.done < s.req) return 'Complete all ' + s.req + ' Screening sections first (' + s.done + ' of ' + s.req + ' done)';
        var lbl = document.getElementById('plaintes-label');
        if (lbl && !lbl.querySelector('.remove-item')) return 'No complaint for this date: add one in Complaints first';
        return '';
    }
    /* Case type (NC / AC) is mandatory before Screening (tab 4) and every step after it. Pages without the triage radios are not gated. */
    function hzCaseChosen() {
        var nc = document.getElementById('pcm2'), ac = document.getElementById('pcm3');
        if (!nc || !ac) return true;
        return !!(nc.checked || ac.checked);
    }
    var orderMap = {   /* order-list cell  ->  step pane */
        'ordersConsultTable':    'nav-consult',
        'ordersExamTable':       'nav-exam',
        'ordersDiagTable':       'nav-diag',
        'ordersDrugTable':       'nav-med',
        'ordersConsumTable':     'nav-consum',
        'ordersActMedicalTable': 'nav-act-med',
        'ordersHospTable':       'nav-hospital',
        'ordersSecDiagTable':    'nav-sec-diag'
    };
    /* The care-modal bar is the same 12 steps on every service (13 where the page has the Internal transfer tab, 6 Nov 2026). Tab 4 keeps the profile's own
       assessment label (Screening, Dental Records, IMCI assessment, ANC record, Maternity record).
       Medication, consumables and acts stay inside Treatment; a second diagnosis stays inside
       Diagnosis. Any other top-level link (a service-specific step) is not shown. */
    function enforceSharedTabs(nav) {
        var order = [
            'nav-overview-tab', 'nav-vital-sign-tab', 'nav-triage-tab'
        ];
        /* Eye assessment exists only when the eye profile added it. Other services have no such button. */
        if (document.getElementById('nav-eye-assess-tab')) order.push('nav-eye-assess-tab');
        order.push('nav-imci-tab', 'nav-consult-tab', 'nav-exam-tab', 'nav-diag-tab', 'nav-treat-tab', 'nav-hospital-tab');
        var keep = {};
        order.forEach(function (id) { keep[id] = 1; });
        keep['nav-notes-tab'] = 1;
        keep['nav-invoice-tab'] = 1;
        if (!document.getElementById('v-GroupNameOutcomeDiv') && !document.getElementById('v-pills-outcome') && document.getElementById('nav-outcome-tab')) {
            keep['nav-outcome-tab'] = 1;
        }
        function take(el) { if (el && el.parentNode === nav) nav.appendChild(el); }
        order.forEach(function (id) { take(document.getElementById(id)); });
        var ref = null, xfer = null;
        nav.querySelectorAll('.nav-link').forEach(function (b) {
            if (b.getAttribute('data-bs-target') === '#referralModal') ref = b;
            if (b.getAttribute('data-bs-target') === '#internalOrientationModal') xfer = b;   // 6 Nov 2026: Internal transfer, right after Referral
        });
        take(ref);
        take(xfer);
        take(document.getElementById('nav-notes-tab'));
        take(document.getElementById('nav-invoice-tab'));
        if (keep['nav-outcome-tab']) take(document.getElementById('nav-outcome-tab'));
        nav.querySelectorAll('.nav-link').forEach(function (b) {
            var isRef = b.getAttribute('data-bs-target') === '#referralModal' || b.getAttribute('data-bs-target') === '#internalOrientationModal';
            if (!isRef && !keep[b.id || '']) b.hidden = true;
        });
    }
    function build() {
        var nav = document.getElementById('nav-tab');
        var content = document.getElementById('nav-tabContent');
        if (!nav || !content) return;
        // patient header (navy card) merged into the modal header
        var ph = document.querySelector('.hz-content > .hz-patient');
        var head = document.getElementById('hzCareHead');
        if (ph && head) head.insertBefore(ph, head.firstChild);
        /* 7 Nov 2026 (OPD adults): the photo takes the top-right corner, so the close button joins Patient History on the left */
        if (ph && head && ph.classList.contains('hz-has-photo')) {
            var pSide = ph.querySelector('.hz-patient-side'), pClose = head.querySelector('.hz-care-close');
            if (pSide && pClose) pSide.appendChild(pClose);
        }
        hzBandMark(head);
        var navWrap = nav.parentElement;           // <nav>
        document.getElementById('hzCareStepper').appendChild(navWrap);
        document.getElementById('hzCareBody').appendChild(content);
        var zoneCell = document.querySelector('.hz-triage input[name="zone"]');
        var strip = document.querySelector('.hz-patient-strip');
        if (zoneCell && strip) {
            var zoneBox = zoneCell.closest('.col-md-1');
            var kv = document.createElement('div'); kv.className = 'hz-kv hz-kv-zone';
            kv.innerHTML = '<div class="hz-k">Zone</div>';
            var v = document.createElement('div'); v.className = 'hz-v';
            zoneBox.querySelectorAll('label').forEach(function (l) { v.appendChild(l); });
            kv.appendChild(v);
            var addr = strip.querySelector('.hz-kv[style]');
            strip.insertBefore(kv, addr || null);
            zoneBox.remove();
        }
        (function () {
            var strip = document.querySelector('.hz-triage'); if (!strip) return;
            var plaintes = strip.querySelector('#plaintes-select') && strip.querySelector('#plaintes-select').closest('.col-md-7');
            var nc = document.getElementById('pcm2'), ac = document.getElementById('pcm3'), chw = document.getElementById('chwCheckbox');
            if (!plaintes || !nc || !ac || !chw) return;
            var grid = document.createElement('div'); grid.className = 'hz-cmp-grid';
            var main = document.createElement('div'); main.className = 'hz-cmp-card hz-cmp-main';
            main.innerHTML = '<div class="hz-cmp-title">Plaintes / complaints</div>' +
                '<div class="hz-cmp-sub">Type a complaint and press Enter. Pick from the list or add a new one; each one saves immediately.</div>';
            plaintes.querySelector('.hz-field-label') && plaintes.querySelector('.hz-field-label').remove();
            main.appendChild(plaintes);
            var side = document.createElement('div'); side.className = 'hz-cmp-card hz-cmp-side';
            side.innerHTML = '<div class="hz-cmp-title">Visit details</div>' +
                '<div class="hz-cmp-field"><div class="hz-cmp-k">Case type <span style="color:#c62828">*</span></div><div class="hz-seg" id="hzSegCase"></div><div id="hzCaseNeed" style="margin-top:6px;font-size:12px;color:#c62828">Required: choose NC or AC to open Screening (tab 4).</div></div>' +
                '<div class="hz-cmp-field"><div class="hz-cmp-k">Transf\u00e9r\u00e9e par CHW</div><label class="hz-switch" id="hzSwChw"><span class="hz-switch-track"><span class="hz-switch-thumb"></span></span><span class="hz-switch-text">Oui - referred by a community health worker</span></label></div>';
            var seg = side.querySelector('#hzSegCase');
            [[nc, 'NC', 'Nouveau cas'], [ac, 'AC', 'Ancien cas']].forEach(function (x) {
                var l = document.createElement('label'); l.className = 'hz-seg-opt';
                l.appendChild(x[0]); l.insertAdjacentHTML('beforeend', '<b>' + x[1] + '</b><span>' + x[2] + '</span>');
                seg.appendChild(l);
            });
            side.querySelector('#hzSwChw').insertBefore(chw, side.querySelector('#hzSwChw').firstChild);
            grid.appendChild(main); grid.appendChild(side);
            var row = strip.querySelector('.row'); if (row) row.hidden = true;   // leftovers (labels + inline scripts)
            strip.appendChild(grid);
        })();
        // step 1: triage strip (plaintes / NC-AC / CHW) moved from the page
        var triage = document.querySelector('.hz-triage');
        if (triage) {
            var tBtn = document.createElement('button');
            tBtn.type = 'button'; tBtn.id = 'nav-triage-tab'; tBtn.className = 'nav-link border border-info mr-1';
            tBtn.setAttribute('data-bs-toggle', 'tab'); tBtn.setAttribute('data-bs-target', '#nav-triage');
            tBtn.setAttribute('role', 'tab');
            var vBtn0 = document.getElementById('nav-vital-sign-tab');
            if (vBtn0 && vBtn0.nextSibling) nav.insertBefore(tBtn, vBtn0.nextSibling); else nav.appendChild(tBtn);
            var tPane = document.createElement('div');
            tPane.id = 'nav-triage'; tPane.className = 'tab-pane fade'; tPane.setAttribute('role', 'tabpanel');
            tPane.appendChild(triage);
            content.appendChild(tPane);   /* vitals stays the opening step */
        }
        var launch = document.querySelector('.hz-launch');
        var pillsWrap = document.querySelector('.hz-stepper-wrap');
        var pillsContent = document.getElementById('v-pills-tabContent');
        if (launch && pillsWrap) pillsWrap.parentNode.insertBefore(launch, pillsWrap);
        if (pillsWrap && pillsContent) {
            var iBtn = document.createElement('button');
            iBtn.type = 'button'; iBtn.id = 'nav-imci-tab'; iBtn.className = 'nav-link border border-info mr-1';
            iBtn.setAttribute('data-bs-toggle', 'tab'); iBtn.setAttribute('data-bs-target', '#nav-imci');
            iBtn.setAttribute('role', 'tab');
            var afterBtn = document.getElementById('nav-triage-tab') || document.getElementById('nav-vital-sign-tab');
            if (afterBtn && afterBtn.nextSibling) nav.insertBefore(iBtn, afterBtn.nextSibling); else nav.appendChild(iBtn);
            var iPane = document.createElement('div');
            iPane.id = 'nav-imci'; iPane.className = 'tab-pane fade hz-imci'; iPane.setAttribute('role', 'tabpanel');
            iPane.appendChild(pillsWrap);
            iPane.appendChild(pillsContent);
            content.appendChild(iPane);
            var homeBtn = document.getElementById('v-pills-home-tab'), homePane = document.getElementById('v-pills-home');
            if (homeBtn) homeBtn.hidden = true;
            if (homePane) { homePane.classList.remove('active', 'show'); homePane.hidden = true; }
            
            var firstId = HZ.imciFirst || 'v-pills-profile';
            var first = document.getElementById(firstId + '-tab'), firstPane = document.getElementById(firstId);
            if (homeBtn) homeBtn.classList.remove('active');
            if (first) { first.classList.add('active'); first.setAttribute('aria-selected', 'true'); }
            if (firstPane) firstPane.classList.add('active', 'show');
            
            pillsWrap.querySelectorAll('.nav-link').forEach(function (n) {
                if (!n.id && !n.querySelector('.hz-step')) n.hidden = true;
            });
            
            pillsWrap.querySelectorAll('.nav-link:not([hidden])').forEach(function (n) {
                if (n.querySelector('.hz-step')) return;
                var st = document.createElement('span'); st.className = 'hz-step';
                n.insertBefore(st, n.firstChild);
            });
            var k = 0;
            pillsWrap.querySelectorAll('.nav-link:not([hidden]) .hz-step').forEach(function (st) { st.textContent = ++k; });
            /* Pages without the OPD "Outcome result" screening pane (PCIME, ANC, maternity) used to get a
               13th top-level Outcome tab, so Invoice was no longer step 12. The outcome block stays, as one
               more section of the assessment step, and the care-modal bar stays the shared 12. */
            if (!document.getElementById('v-GroupNameOutcomeDiv')) {
                var pillNav = document.getElementById('v-pills-tab');
                if (pillNav) {
                var oSub = document.createElement('button');
                oSub.type = 'button'; oSub.id = 'v-pills-outcome-tab'; oSub.className = 'nav-link mb-1';
                oSub.setAttribute('data-bs-toggle', 'pill'); oSub.setAttribute('data-bs-target', '#v-pills-outcome');
                oSub.setAttribute('role', 'tab');
                oSub.innerHTML = '<span class="hz-step"></span> Outcome';
                pillNav.appendChild(oSub);
                var oSubPane = document.createElement('div');
                oSubPane.id = 'v-pills-outcome'; oSubPane.className = 'tab-pane fade'; oSubPane.setAttribute('role', 'tabpanel');
                var outcomeNode = document.querySelector('.hz-outcome');
                if (outcomeNode) oSubPane.appendChild(outcomeNode);
                else if (P.outcomePane) P.outcomePane(oSubPane);
                var referEarly = document.getElementById('ordersreferTable');
                if (referEarly) {
                    var rcEarly = document.createElement('div');
                    rcEarly.className = 'hz-orders hz-orders-refer';
                    rcEarly.innerHTML = '<div class="hz-orders-title">Referrals this visit</div>';
                    rcEarly.appendChild(referEarly);
                    oSubPane.appendChild(rcEarly);
                }
                pillsContent.appendChild(oSubPane);
                if (HZ.imciSections) HZ.imciSections['v-pills-outcome-tab'] = ['Outcome', 'Result of this visit'];
                oSub.addEventListener('click', function () {
                    var step = document.getElementById('nav-imci-tab');
                    if (step && !step.classList.contains('active')) step.click();
                });
                var stO = oSub.querySelector('.hz-step'); if (stO) stO.textContent = String(++k);
                }
            }
            hzImciPolish(pillsWrap, pillsContent);
        }
        // move each order list under its step
        Object.keys(orderMap).forEach(function (cellId) {
            var cell = document.getElementById(cellId);
            var pane = document.getElementById(orderMap[cellId]);
            if (!cell || !pane) return;
            var card = document.createElement('div');
            card.className = 'hz-orders';
            card.innerHTML = '<div class="hz-orders-title">Recorded this visit</div>';
            card.appendChild(cell);
            pane.appendChild(card);
        });
        hzNotesStep(nav, content);
        // Outcome (A/H/R/C/D). On opd-adult.php it already lives in the Screening pane
        // (v-GroupNameOutcomeDiv). On PCIME, ANC and maternity it was folded into the assessment
        // sub-navigation above (v-pills-outcome) so it is not a 13th care-modal tab. A page with
        // neither still gets the original top-level Outcome step.
        var outcomeHome = document.getElementById('v-GroupNameOutcomeDiv');
        if (outcomeHome) {
            var referHome = document.getElementById('ordersreferTable');
            if (referHome) {
                var rcHome = document.createElement('div');
                rcHome.className = 'hz-orders hz-orders-refer';
                rcHome.innerHTML = '<div class="hz-orders-title">Referrals this visit</div>';
                rcHome.appendChild(referHome);
                outcomeHome.appendChild(rcHome);
            }
        } else if (!document.getElementById('v-pills-outcome')) {
        // last step: outcome (A/H/R/C/D) moved from the page + referral list
            var outcome = document.querySelector('.hz-outcome');
            var oBtn = document.createElement('button');
            oBtn.type = 'button'; oBtn.id = 'nav-outcome-tab'; oBtn.className = 'nav-link border border-info mr-1';
            oBtn.setAttribute('data-bs-toggle', 'tab'); oBtn.setAttribute('data-bs-target', '#nav-outcome');
            oBtn.setAttribute('role', 'tab');
            nav.appendChild(oBtn);
            var oPane = document.createElement('div');
            oPane.id = 'nav-outcome'; oPane.className = 'tab-pane fade'; oPane.setAttribute('role', 'tabpanel');
            if (outcome) oPane.appendChild(outcome);
            else if (P.outcomePane) P.outcomePane(oPane);     // pages without the host A/H/R/C/D block (maternity)
            var refer = document.getElementById('ordersreferTable');
            if (refer) {
                var rc = document.createElement('div');
                rc.className = 'hz-orders hz-orders-refer';
                rc.innerHTML = '<div class="hz-orders-title">Referrals this visit</div>';
                rc.appendChild(refer);
                oPane.appendChild(rc);
            }
            content.appendChild(oPane);
        }
        // Diagnosis + 2nd diagnosis merged into one step (two columns)
        var diagPane = document.getElementById('nav-diag'), secPane = document.getElementById('nav-sec-diag');
        var secBtn = document.getElementById('nav-sec-diag-tab');
        if (diagPane && secPane) {
            var colA = document.createElement('div'); colA.className = 'hz-diag-col';
            colA.innerHTML = '<div class="hz-diag-title">Diagnostic principal</div>';
            while (diagPane.firstChild) colA.appendChild(diagPane.firstChild);
            var colB = document.createElement('div'); colB.className = 'hz-diag-col';
            colB.innerHTML = '<div class="hz-diag-title">Diagnostic secondaire</div>';
            while (secPane.firstChild) colB.appendChild(secPane.firstChild);
            var grid = document.createElement('div'); grid.className = 'hz-diag-grid';
            grid.appendChild(colA); grid.appendChild(colB);
            diagPane.appendChild(grid);
            if (secBtn) secBtn.hidden = true;
            secPane.hidden = true;
        }
        // Consultation step: search card + selected-act preview + billed list
        hzConsultPolish();
        hzLabPolish();
        hzDiagPolish();
        hzSuggestStep();
        hzMedPolish();
        hzConsumPolish();
        hzActsPolish();
        hzHospPolish();
        hzReferralPolish();
        // Medication + Consumables + Acts become one step with a three-way switch
        hzTreatmentStep(nav, content);
        hzVitalsPanel();
        hzInvoiceStep(nav, content);
        hzOverviewStep(nav, content);
        if (P.extend) P.extend({ nav: nav, content: content, esc: hzEsc });   // profile content inside the shared steps (dental records)
        enforceSharedTabs(nav);
        /* 7 Nov 2026: Internal transfer leaves the stepper and takes the free space in the patient header, left of
           Patient History. It is the same button (same id, same dialog), so the steps after it renumber by themselves. */
        (function () {
            var side = document.querySelector('#hzCareHead .hz-patient-side'), xb = document.getElementById('nav-internal-tab');
            if (!side || !xb || xb.parentNode === side) return;
            xb.className = 'hz-btn hz-btn-ghost hz-xfer-btn';
            xb.innerHTML = stepIcon('Internal transfer') + '<span>Internal transfer</span>';
            xb.setAttribute('title', 'Send this patient to another service in the facility');
            side.insertBefore(xb, side.firstChild);
        })();
        /* 9 Nov 2026: the patient's name in the header is a link to the patient's profile (care/patient-profile.php),
           everything on file and editable, shown in an overlay over the care modal. */
        (function () {
            var nm = document.querySelector('#hzCareHead .hz-patient-name'), cid = parseInt(HZ.clientId, 10);
            if (!nm || !cid || nm.querySelector('.hz-name-link')) return;
            var tn = null;
            for (var i = 0; i < nm.childNodes.length; i++) { if (nm.childNodes[i].nodeType === 3 && nm.childNodes[i].nodeValue.trim()) { tn = nm.childNodes[i]; break; } }
            if (!tn) return;
            var a = document.createElement('a');
            a.href = '#'; a.className = 'hz-name-link'; a.title = 'Open the patient profile (editable)';
            a.textContent = tn.nodeValue.trim();
            nm.replaceChild(a, tn);
            nm.insertBefore(document.createTextNode(' '), a.nextSibling);
            var close = function () { var o = document.getElementById('hzProfileOv'); if (o) o.remove(); };
            a.addEventListener('click', function (e) {
                e.preventDefault(); close();
                var o = document.createElement('div'); o.id = 'hzProfileOv'; o.className = 'hz-profile-ov';
                o.innerHTML = '<div class="hz-profile-box"><iframe title="Patient profile" src="../care/patient-profile.php?client_id=' + cid + '"></iframe></div>';
                o.addEventListener('click', function (ev) { if (ev.target === o) close(); });
                document.body.appendChild(o);
            });
            window.addEventListener('message', function (ev) {
                if (ev.origin !== location.origin || !ev.data || !ev.data.hzProfile) return;
                if (ev.data.hzProfile === 'close') close();
                if (ev.data.hzProfile === 'saved') { setTimeout(function () { close(); location.reload(); }, 600); }
            });
        })();
        // relabel + number the steps (text only) - after every step exists
        var n = 0, g = 0;   /* g = position without the Internal transfer tab (6 Nov 2026): that tab shows a number but is never gated, and the vitals gate counts the steps exactly as before */
        var gateTotal = nav.querySelectorAll('.nav-link:not([hidden]):not(#nav-internal-tab)').length;
        var gate = P.gateRange ? P.gateRange(gateTotal) : ((HZ.profile === 'adult' || HZ.profile === 'imci') ? [3, 11] : null);
        nav.querySelectorAll('.nav-link:not([hidden])').forEach(function (b) {
            n++;
            var isXfer = b.id === 'nav-internal-tab';
            if (!isXfer) g++;
            var label = stepLabels[b.id] || (b.getAttribute('data-bs-target') === '#referralModal' ? 'Referral' : b.textContent.trim());
            b.innerHTML = '<span class="hz-step">' + n + '</span>' + stepIcon(label) + '<span class="hz-step-l">' + label + '</span>';
            /* "tab 3 to 10 can't be open before entering vital sign" (2026-09-27):
               gate by on-screen position, not by id - the exact set of steps and
               their order already varies per service/profile (P.growth,
               imciFirst, etc.), and "3 to 10" is what the user sees on screen,
               so this stays correct automatically if the step count ever
               changes. Steps 1-2 (Overview, Vital signs) and the last one
               (Invoice) are left open; Clinical notes (11) is gated since 2026-10-27. */
            if (gate && !isXfer && g >= gate[0] && g <= gate[1]) b.classList.add('hz-tab-gate');
            if (gate && !isXfer && g === 4 && g <= gate[1]) b.classList.add('hz-tab-gate', 'hz-tab-case');   /* NC / AC required for tab 4 (Screening) only */   // 2026-10-11: gated only on the OPD Adults + PCIME pages in this tree (the maternity/ANC steppers here differ - not verified)
        });
        applyVitalsGate();
        ['pcm2', 'pcm3'].forEach(function (id) { var r = document.getElementById(id); if (r) r.addEventListener('change', applyVitalsGate); });
        document.querySelectorAll('input[name="zone"]').forEach(function (r) { r.addEventListener('change', applyVitalsGate); });
        var zk = document.querySelector('.hz-kv-zone .hz-k');
        if (zk && HZ.profile === 'adult' && !zk.querySelector('b')) zk.insertAdjacentHTML('beforeend', ' <b style="color:#ff8a80" title="Required to open Diagnosis">*</b>');
        var plb = document.getElementById('plaintes-label');
        if (plb && window.MutationObserver) new MutationObserver(applyVitalsGate).observe(plb, { childList: true, subtree: true });   /* complaint added / removed */
        [800, 2500, 6000].forEach(function (ms) { setTimeout(applyVitalsGate, ms); });   /* the saved case type can be ticked a moment after the modal is built */
        nav.querySelectorAll('.nav-link').forEach(function (b) { if (b.__hzCount) b.__hzCount(); });
        document.querySelectorAll('#hzCare .modal').forEach(function (m) { document.body.appendChild(m); });
        var vf = document.getElementById('vitals-filter-date');
        if (vf) vf.value = '' + HZ.date + '';
        var vm = document.getElementById('vitalsModal');
        if (vm && typeof jQuery !== 'undefined') {
            jQuery(vm).on('shown.bs.modal', function () {
                var vf2 = document.getElementById('vitals-filter-date');
                if (vf2) vf2.value = '' + HZ.date + '';   /* shared script resets it to today */
                var lb = document.getElementById('filter-vitals-btn'); if (lb) lb.click();
                hzVitalsSummary();
            });
            // the raw table becomes a collapsible detail under the summary
            var tbl = vm.querySelector('table');
            hzPrepareVitalsHistory(vm, tbl);
        }
        // what is left of the invoice table is empty shells - hide them
        var inv = document.querySelector('.hz-invoice');
        if (inv) inv.hidden = true;
    }
    function hzPrepareVitalsHistory(vm, tbl) {
        if (tbl && !vm.querySelector('.hz-vsum')) {
            var sum = document.createElement('div'); sum.className = 'hz-vsum'; sum.id = 'hzVsum';
            tbl.parentNode.insertBefore(sum, tbl);
            var hid = document.createElement('div'); hid.hidden = true; hid.className = 'hz-vhidden';
            tbl.parentNode.insertBefore(hid, tbl); hid.appendChild(tbl);
            var filt = vm.querySelector('.modal-body.border-bottom'); if (filt) hid.appendChild(filt);
        }
    }

    function hzVitalsPanel() {
        var pane = document.getElementById('nav-vital-sign');
        var form = document.getElementById('vitalSignsForm');
        if (!pane || !form || pane.querySelector('.hz-vitals')) return;
        var wrap = document.createElement('div'); wrap.className = 'hz-vitals';
        var left = document.createElement('div'); left.className = 'hz-vitals-main';
        var right = document.createElement('div'); right.className = 'hz-vitals-side';
        left.innerHTML =
            '<div class="hz-vt-head">' +
              '<div><div class="hz-vt-title">Vitals</div>' +
              '<div class="hz-vt-sub">Recorded at triage for this visit. Edit vitals reopens triage.</div></div>' +
              '<div class="hz-vt-actions">' +
                '<span class="hz-vt-chip" id="hzVitLast">Loading\u2026</span>' +
                '<span class="hz-vt-state" id="hzVitState">Checking\u2026</span>' +
              '</div>' +
            '</div>' +
            '<section class="hz-vt-abn" id="hzVitAlert">' +
              '<div class="hz-vt-abn-i">!</div>' +
              '<div><b>Values outside the usual range</b>' +
                '<ul class="hz-vt-warn" id="hzVitWarn"></ul>' +
                '<small id="hzVitHint">Nothing outside the usual range. ' + P.checkedHint + '</small>' +
              '</div>' +
            '</section>' +
            '<section class="hz-vt-card">' +
              '<div class="hz-vt-ct"><b>Vitals</b><span>Grey figures are the normal range for this age</span></div>' +
            '</section>';
        var grid = form.querySelector('#vitals-container');
        var labels = { 1: 'BMI (kg/m\u00b2)', 2: 'Height (cm)', 3: 'Weight (kg)', 27: 'MUAC (cm)', 28: 'Pain (1-10)',
                       29: 'Temp. (\u00b0C)', 20: 'SpO2 (%)', 11: 'Syst. BP (mmHg)', 12: 'Diast. BP (mmHg)',
                       30: 'Pulse (bpm)', 5: 'Resp. (/min)' };
        
        var amo = HZ.ageMonths;
        var band = function (u1, v1, u2, v2, v3) { return amo === null ? v3 : amo < u1 ? v1 : amo < u2 ? v2 : v3; };
        var ranges = P.ranges ? P.ranges() : {
            1:  'Auto',
            27: '\u2265 12.5',
            28: '0\u201310',
            29: '36.5\u201337.4',
            20: '95\u2013100',
            5:  (amo !== null && amo < 12) ? '30\u201349' : '20\u201339',
            30: band(12, '110\u2013160', 24, '100\u2013150', '95\u2013140'),
            11: band(12, '70\u201390',   24, '80\u201395',  '80\u2013100'),
            12: band(12, '50\u201365',   24, '55\u201370',  '55\u201370')
        };
        
        if (!document.getElementById('global-patient-age')) {
            var ga = document.createElement('input');
            ga.type = 'hidden'; ga.id = 'global-patient-age'; ga.value = (HZ.ageYears === null ? '' : String(HZ.ageYears));
            form.appendChild(ga);
        }
        grid.querySelectorAll('.card').forEach(function (c) {
            var inp = c.querySelector('input');
            var lab = c.querySelector('.form-label');
            if (inp) {
                var id = inp.getAttribute('data-vital-id') || (inp.id === 'vital-bmi' ? '1' : '');
                if (lab && labels[id]) lab.textContent = labels[id];
                if (ranges[id]) { inp.setAttribute('placeholder', ranges[id]); inp.setAttribute('title', id == 1 ? 'Calculated from weight and height' : 'Normal range for this age: ' + ranges[id]); }
            }
            var badge = c.querySelector('.modern-badge');
            if (badge) {
                if (badge.id === 'vital-bmi-category') {
                    
                    badge.remove();
                } else {
                    c.appendChild(badge);
                }
            }
            var st = document.createElement('div'); st.className = 'hz-vstat'; st.textContent = 'Not entered';
            c.appendChild(st);
        });
        pane.insertBefore(wrap, form);
        left.querySelector('.hz-vt-card').appendChild(form);
        var acts = left.querySelector('.hz-vt-actions');
        ['view-vitals-btn', 'edit-vitals-btn'].forEach(function (id) {
            var b = document.getElementById(id); if (b) acts.appendChild(b);
        });
        var saveBtn = document.createElement('button');
        saveBtn.type = 'button'; saveBtn.id = 'hzVitSave'; saveBtn.className = 'hz-btn hz-btn-primary'; saveBtn.hidden = true;
        saveBtn.innerHTML = '<svg class="hz-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            '<path d="M5 4.5h11L19.5 8v11.5a1 1 0 0 1-1 1h-13a1 1 0 0 1-1-1v-14a1 1 0 0 1 1-1Z"/><path d="M8 4.5v5h7v-5"/><path d="M8 20.5v-6h8v6"/></svg> Save vitals';
        acts.appendChild(saveBtn);
        wrap.appendChild(left); wrap.appendChild(right);
        if (!P.growth) wrap.classList.add('hz-vitals-nogrowth');
        /* 2026-09-26: "Comment Clinical trends and move Previous Vital Signs in
           place of clinical trends" - the Clinical trends card above (the BP
           and blood sugar mini-charts) is disabled for the adult/general
           (!P.growth) side: its markup is left out of right.innerHTML below
           and hzClinicalTrends()/hzBPTrend() are no longer called for this
           path (neither was ported into this tree - only the replacement below). In its
           place, #hzVsumInline - the inline "Previous Vital Signs" history,
           static markup from manage_consult.php that normally sits in `left`
           under the Edit/View Vitals buttons (see the inline-history comment
           above hzVitalsSummary()) - is moved into `right` instead, so it now
           occupies the space Clinical trends used to. The pediatric Growth
           trends side (P.growth) is unchanged; only the !P.growth branch is
           affected. */
        right.innerHTML = !P.growth ?
            '<details class="hz-readings"><summary>Readings this visit</summary>' +
            '<table class="hz-vtable"><thead><tr><th>Vital</th><th>Value</th><th>Time</th></tr></thead>' +
            '<tbody id="hzVitRows"><tr><td colspan="3" class="hz-muted">Loading&hellip;</td></tr></tbody></table></details>' :
            '<div class="hz-vitals-side-head"><div class="hz-vitals-title">Growth trends</div>' +
            '<div class="hz-vitals-sub">Weight and height across visits, this visit highlighted</div></div>' +
            '<div class="hz-chart" id="hzChartWeight"><div class="hz-chart-head"><b>Weight</b><span class="hz-muted">kg</span><span class="hz-chart-last" id="hzWLast"></span></div><div class="hz-chart-body hz-muted">Loading&hellip;</div></div>' +
            '<div class="hz-chart" id="hzChartHeight"><div class="hz-chart-head"><b>Height</b><span class="hz-muted">cm</span><span class="hz-chart-last" id="hzHLast"></span></div><div class="hz-chart-body hz-muted">Loading&hellip;</div></div>' +
            '<details class="hz-readings"><summary>Readings this visit</summary>' +
            '<table class="hz-vtable"><thead><tr><th>Vital</th><th>Value</th><th>Time</th></tr></thead>' +
            '<tbody id="hzVitRows"><tr><td colspan="3" class="hz-muted">Loading&hellip;</td></tr></tbody></table></details>';
        if (P.growth) {
            hzGrowthCharts();
        } else {
            /* Clinical trends disabled (see comment above) - move the inline
               Previous Vital Signs box from `left` into `right`, ahead of the
               "Readings this visit" details, so it fills the space Clinical
               trends used to occupy. hzVitalsSummary() (called later in
               hzVitalsPanel()) still finds #hzVsumInline wherever it now sits
               and fills it exactly as before - only its position moved. */
            var vsumInline = left.querySelector('#hzVsumInline');
            if (vsumInline) right.insertBefore(vsumInline, right.firstChild);
        }
        var names = {1:'BMI',2:'Height (cm)',3:'Weight (kg)',27:'MUAC (cm)',28:'Pain',29:'Temp (\u00b0C)',20:'SpO2 (%)',11:'Systolic',12:'Diastolic',30:'Heart rate',5:'Resp. rate'};
        
        var limits = { 1:[5,80], 2:[30,300], 3:[1,500], 27:[5,60], 28:[0,10], 29:[25,45],
                       20:[50,100], 11:[50,250], 12:[30,150], 30:[30,200], 5:[0,100] };
        var vitalInputs = function () { return [].slice.call(grid.querySelectorAll('input')); };
        var vidOf = function (inp) { return inp.getAttribute('data-vital-id') || (inp.id === 'vital-bmi' ? '1' : null); };
        vitalInputs().forEach(function (inp) {
            var id = vidOf(inp); if (!id || !limits[id]) return;
            inp.setAttribute('min', limits[id][0]); inp.setAttribute('max', limits[id][1]);
        });
        function setState(text, cls) { var st = document.getElementById('hzVitState'); if (st) { st.textContent = text; st.className = 'hz-vt-state ' + (cls || ''); } }
        function paintPanel(bad, warns) {
            var al = document.getElementById('hzVitAlert'); if (!al) return;
            var head = al.querySelector('b'), list = document.getElementById('hzVitWarn'), hint = document.getElementById('hzVitHint');
            al.classList.toggle('is-invalid', bad.length > 0);
            al.classList.toggle('has-issues', bad.length === 0 && warns.length > 0);
            head.textContent = bad.length ? 'These values cannot be saved' : 'Values outside the usual range';
            list.innerHTML = bad.map(function (t) { return '<li class="is-bad">' + t + '</li>'; })
                       .concat(warns.map(function (t) { return '<li>' + t + '</li>'; })).join('');
            hint.hidden = (bad.length + warns.length) > 0;
        }
        
        function recheck() {
            var bad = [], warns = [];
            vitalInputs().forEach(function (inp) {
                var id = vidOf(inp); if (!id) return;
                var card = inp.closest('.card'); if (!card) return;
                var st = card.querySelector('.hz-vstat'); var locked = inp.readOnly;
                card.classList.remove('is-bad');
                var raw = String(inp.value).trim();
                if (raw === '') { if (st) { st.textContent = id == 1 ? 'Auto-calculated' : 'Not entered'; st.className = 'hz-vstat'; } return; }
                var v = parseFloat(raw), lim = limits[id];
                if (isNaN(v) || (lim && (v < lim[0] || v > lim[1]))) {
                    card.classList.add('is-bad');
                    if (st) { st.textContent = lim ? 'Must be ' + lim[0] + '\u2013' + lim[1] : 'Not a number'; st.className = 'hz-vstat is-bad'; }
                    bad.push((labels[id] || names[id] || 'Vital') + ': ' + raw + ' is outside the accepted range ' + (lim ? lim[0] + '\u2013' + lim[1] : ''));
                    return;
                }
                if (st) { st.textContent = locked ? 'Recorded' : (id == 1 ? 'Auto-calculated' : 'Entered'); st.className = 'hz-vstat ' + (locked ? 'is-on' : 'is-set'); }
                var f = flag(id, v); if (f) warns.push(f);
            });
            paintPanel(bad, warns);
            return bad.length === 0;
        }
        grid.addEventListener('input', function () { recheck(); });
        
        var saveBusy = false;
        saveBtn.addEventListener('click', function () {
            if (saveBusy) return;
            if (!recheck()) { setState('Fix the values in red', 'is-bad'); return; }
            var need = [2, 3, 27, 28, 29, 20, 30];
            var under5 = (ageYears !== null && ageYears < 5);
            if (!((HZ.service === 7 || P.bpOptionalUnder5) && under5)) need = need.concat([11, 12]);   // nutrition profile: as PCIME (16 Oct 2026)
            var vals = [], missing = [];
            need.forEach(function (id) {
                var inp = grid.querySelector('[data-vital-id="' + id + '"]');
                var raw = inp ? String(inp.value).trim() : '';
                if (raw === '') { missing.push(labels[id] || names[id]); if (inp && inp.closest('.card')) inp.closest('.card').classList.add('is-bad'); return; }
                vals.push({ vital_id: id, value: parseFloat(raw) });
            });
            var rr = grid.querySelector('[data-vital-id="5"]');
            if (rr && String(rr.value).trim() !== '') vals.push({ vital_id: 5, value: parseFloat(rr.value) });
            var hI = grid.querySelector('#vital-height'), wI = grid.querySelector('#vital-weight'), bI = grid.querySelector('#vital-bmi');
            var h = hI ? parseFloat(hI.value) : NaN, w = wI ? parseFloat(wI.value) : NaN;
            if (h > 0 && w > 0) { var bmi = (w / Math.pow(h / 100, 2)).toFixed(1); if (bI) bI.value = bmi; vals.push({ vital_id: 1, value: parseFloat(bmi) }); }
            else if (missing.indexOf('Height (cm)') === -1 && missing.indexOf('Weight (kg)') === -1) missing.push('BMI (needs height and weight)');
            if (missing.length) {
                setState('Incomplete', 'is-bad');
                paintPanel(['Medisoft saves vitals all at once. Still missing: ' + missing.join(', ')], []);
                return;
            }
            saveBusy = true; saveBtn.disabled = true; setState('Saving\u2026', '');
            fetch(base_url + '../app/api/opd/save_input_vitals.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ patient_id: '' + HZ.clientId + '', vitals: vals,
                                       date: '' + HZ.date + '', service: '' + HZ.service + '',
                                       age: ageYears })
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                saveBusy = false; saveBtn.disabled = false;
                if (res && res.status === 'success') {
                    saveBtn.hidden = true; setState('Saved', 'is-on');
                    vitalInputs().forEach(function (i) { if (String(i.value).trim() !== '') i.readOnly = true; });
                    var lc = document.getElementById('hzVitLast'); if (lc) lc.textContent = 'Last: just now';
                    recheck();
                    applyVitalsGate();   /* unlock steps 3-10 now that vitals are recorded (2026-09-27) */
                    /* the "Readings this visit" table was filled at load, when there was
                       nothing to show; list what was just saved rather than leaving a dash */
                    var tb = document.getElementById('hzVitRows');
                    if (tb) tb.innerHTML = vals.map(function (x) {
                        return '<tr><td>' + (names[x.vital_id] || ('Vital ' + x.vital_id)) + '</td><td><b>' + x.value + '</b></td><td class="hz-muted">just now</td></tr>';
                    }).join('');
                    /* 2026-09-26: "Display on the list immediately after saving" -
                       Previous Vital Signs (#hzVsumInline / #hzVsum) was filled once
                       at panel load and cached (hzHistCache), so a nurse who just
                       saved today's vitals would not see today's row there until the
                       tab was left and reopened. Clear the cache and re-run
                       hzVitalsSummary(): growth.php reads `vital_sign` live, so the
                       fresh fetch already reflects the save that just succeeded. */
                    hzHistCache = null;
                    hzVitalsSummary();
                } else {
                    setState('Not saved', 'is-bad');
                    paintPanel([(res && res.message) ? res.message : 'The server did not confirm the save.'], []);
                }
            })
            .catch(function () {
                saveBusy = false; saveBtn.disabled = false;
                setState('Not saved', 'is-bad');
                paintPanel(['The server could not be reached. Nothing was saved.'], []);
            });
        });
        var ageYears = HZ.ageYears, ageMonths = HZ.ageMonths;
        /* Thresholds come from HZ_VITAL_LIMITS and are shown with the value, so
           the nurse can see what the warning is measured against. */
        function flag(id, v) {
            var L = HZ_VITAL_LIMITS;
            v = parseFloat(v); if (isNaN(v)) return null;
            if (P.vitalWarn) return P.vitalWarn(id, v);
            if (id == 29 && v >= L.feverC) return 'Temp ' + v + ' \u00b0C, fever (\u2265 ' + L.feverC + ')';
            if (id == 20 && v < L.spo2LowPct) return 'SpO2 ' + v + '%, low (< ' + L.spo2LowPct + ')';
            if (id == 27 && v < L.muacSevereCm) return 'MUAC ' + v + ' cm, severe acute malnutrition (< ' + L.muacSevereCm + ')';
            if (id == 27 && v < L.muacModerateCm) return 'MUAC ' + v + ' cm, moderate acute malnutrition (< ' + L.muacModerateCm + ')';
            if (id == 5) {
                var cut = L.fastRR(ageMonths);
                if (cut !== null && v >= cut) return 'Resp. rate ' + v + '/min, fast breathing (\u2265 ' + cut + ' at this age)';
            }
            return null;
        }
        var url = base_url + '../app/api/opd/get_input_vitals.php?patient_id=' + encodeURIComponent(HZ.clientId) +
                  '&date=' + encodeURIComponent(HZ.date) + '&service=' + encodeURIComponent(HZ.service) + '&limit=200';
        fetch(url).then(function (r) { return r.json(); }).then(function (res) {
            var rows = (res && res.status === 'success' && Array.isArray(res.data)) ? res.data : [];
            var last = document.getElementById('hzVitLast');
            var tbody = document.getElementById('hzVitRows');
            if (!rows.length) {
                last.textContent = 'No previous vitals';
                setState('Ready for entry', 'is-none');
                saveBtn.hidden = false;          /* nothing on file for this visit: it can be entered here */
                tbody.innerHTML = '<tr><td colspan="3" class="hz-muted">\u2013</td></tr>';
                recheck();
                return;
            }
            var latest = {};
            rows.forEach(function (v) { if (!latest[v.vital_id]) latest[v.vital_id] = v; });
            Object.keys(latest).forEach(function (id) {
                var v = latest[id];
                var input = form.querySelector('[data-vital-id="' + id + '"]');
                if (input) {
                    if (input.value === '') input.value = v.value;
                    input.readOnly = true;
                }
            });
            /* 2026-09-27 (later): vitals recorded BEFORE this page load (at triage,
               or on an earlier visit to this same encounter) only reach the
               vital-<name> fields here, asynchronously, well after build() already
               ran applyVitalsGate() once against fields that were still empty --
               so a patient who plainly has vitals on file (this "Recorded at
               triage" state) still had steps 3-10 locked, with nothing to unlock
               them short of re-saving vitals. applyVitalsGate() re-reads the DOM
               live and is cheap, so call it here too, and again from restore()
               below in case the retry loop is what actually lands the values. */
            applyVitalsGate();
            var restore = function () {
                Object.keys(latest).forEach(function (id) {
                    var input = form.querySelector('[data-vital-id="' + id + '"]');
                    if (input && input.value === '') { input.value = latest[id].value; input.readOnly = true; }
                });
                if (typeof jQuery !== 'undefined') jQuery('#vital-height, #vital-weight').trigger('input');
                applyVitalsGate();
            };
            var ticks = 0, tm = setInterval(function () { restore(); if (++ticks > 16) clearInterval(tm); }, 500);
            var bmiI = form.querySelector('#vital-bmi');
            if (bmiI) { var s2 = bmiI.closest('.card').querySelector('.hz-vstat'); if (s2 && !latest[1]) s2.textContent = 'Auto-calculated'; }
            if (typeof jQuery !== 'undefined') jQuery('#vital-height, #vital-weight').trigger('input');
            var when = (latest[3] || latest[2] || rows[0]).created_at || rows[0].date;
            last.textContent = 'Last: ' + String(when).replace('T', ' ').slice(0, 16);
            setState('Recorded at triage', 'is-on');
            recheck();
            tbody.innerHTML = rows.map(function (v) {
                return '<tr><td>' + (names[v.vital_id] || ('Vital ' + v.vital_id)) + '</td><td><b>' + v.value + '</b></td><td class="hz-muted">' + (v.created_at || v.date || '') + '</td></tr>';
            }).join('');
        }).catch(function () {
            setState('Could not load', 'is-bad');
            document.getElementById('hzVitLast').textContent = 'Vitals not loaded';
            document.getElementById('hzVitRows').innerHTML = '<tr><td colspan="3" class="hz-muted">\u2013</td></tr>';
        });
        /* inline-history: #hzVsumInline is static markup from manage_consult.php,
           sitting right under the Edit/View Vitals buttons (moved into `left`
           along with the rest of the form, a few lines above). Fill it now
           instead of waiting for the "View All Vitals" popup to be opened.
           hzVitalsSummary() also writes to #hzVsum once that popup exists, and
           re-uses hzHistCache so this doesn't cost a second network round trip
           when it does. */
        hzVitalsSummary();
    }

    function hzTreatmentStep(nav, content) {
        var parts = [
            { key: 'med',    btn: 'nav-med-tab',     pane: 'nav-med',     data: 'medicines-data',   cell: 'ordersDrugTable',       label: 'Medication' },
            { key: 'act',    btn: 'nav-act-med-tab', pane: 'nav-act-med', data: 'act-medical-data', cell: 'ordersActMedicalTable', label: 'Acts' },
            { key: 'consum', btn: 'nav-consum-tab',  pane: 'nav-consum',  data: 'consumable-data',  cell: 'ordersConsumTable',     label: 'Consumables' }
        ];
        var medBtn = document.getElementById('nav-med-tab'), medPane = document.getElementById('nav-med');
        if (!medBtn || !medPane) return;

        var btn = document.createElement('button');
        btn.type = 'button'; btn.id = 'nav-treat-tab'; btn.className = 'nav-link border border-info mr-1';
        btn.setAttribute('data-bs-toggle', 'tab'); btn.setAttribute('data-bs-target', '#nav-treat'); btn.setAttribute('role', 'tab');
        nav.insertBefore(btn, medBtn);
        var pane = document.createElement('div');
        pane.id = 'nav-treat'; pane.className = 'tab-pane fade hz-tx'; pane.setAttribute('role', 'tabpanel');
        content.insertBefore(pane, medPane);

        var bar = document.createElement('div'); bar.className = 'hz-tx-bar';
        var seg = document.createElement('div'); seg.className = 'hz-tx-seg'; seg.setAttribute('role', 'tablist');
        var sum = document.createElement('div'); sum.className = 'hz-tx-sum'; sum.id = 'hzTxSum';
        bar.appendChild(seg); bar.appendChild(sum); pane.appendChild(bar);
        var wrap = document.createElement('div'); wrap.className = 'hz-tx-panes'; pane.appendChild(wrap);

        var num = function (t) { var m = String(t).replace(/\s/g, '').match(/([\d.]+),?(\d{2})?Frw/i); if (!m) return null; return parseFloat(m[1].replace(/\./g, '')) + (m[2] ? parseFloat('0.' + m[2]) : 0); };
        var current = null;
        parts.forEach(function (pt) {
            var b = document.getElementById(pt.btn), pn = document.getElementById(pt.pane);
            if (b) b.hidden = true;                        
            if (!pn) return;
            pn.classList.remove('tab-pane', 'fade', 'active', 'show', 'mx-2', 'm-3');
            pn.classList.add('hz-tx-sec'); pn.hidden = true;
            wrap.appendChild(pn);
            var sb = document.createElement('button');
            sb.type = 'button'; sb.className = 'hz-tx-tab'; sb.setAttribute('role', 'tab'); sb.dataset.tx = pt.key;
            sb.innerHTML = stepIcon(pt.label) + '<span>' + pt.label + '</span><em class="hz-tx-n" hidden></em>';
            seg.appendChild(sb);
            pt.el = { sub: sb, pane: pn };
        });
        function show(key, focus) {
            current = key;
            parts.forEach(function (pt) {
                if (!pt.el) return;
                var on = pt.key === key;
                pt.el.pane.hidden = !on;
                pt.el.sub.classList.toggle('is-on', on); pt.el.sub.setAttribute('aria-selected', on ? 'true' : 'false');
                if (on && focus) { var f = pt.el.pane.querySelector('input[type=text], input[type=search]'); if (f) setTimeout(function () { f.focus(); }, 60); }
            });
        }
        seg.addEventListener('click', function (e) { var b = e.target.closest('.hz-tx-tab'); if (b) show(b.dataset.tx, true); });
        seg.addEventListener('keydown', function (e) {   /* left / right between the three */
            if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
            var i = parts.findIndex(function (pt) { return pt.key === current; }); if (i < 0) return;
            i = (i + (e.key === 'ArrowRight' ? 1 : -1) + parts.length) % parts.length;
            show(parts[i].key, true); parts[i].el.sub.focus(); e.preventDefault();
        });

        function count() {
            var lines = 0, money = 0, known = true;
            parts.forEach(function (pt) {
                var data = document.getElementById(pt.data), cell = document.getElementById(pt.cell);
                var n = data ? data.querySelectorAll('.border-bottom').length : 0;
                var st = cell ? cell.querySelector('strong') : null; var v = st ? num(st.textContent) : null;
                if (v === null) { if (n) known = false; } else money += v;   /* an empty list with a placeholder total is simply 0 */
                lines += n;
                if (pt.el) { pt.el.sub.querySelector('.hz-tx-n').textContent = n; pt.el.sub.querySelector('.hz-tx-n').hidden = !n; }
            });
            var badge = btn.querySelector('.hz-imci-n');
            if (!badge) { badge = document.createElement('span'); badge.className = 'hz-imci-n'; btn.appendChild(badge); }
            badge.textContent = lines ? lines : ''; badge.classList.toggle('is-on', lines > 0);
            sum.innerHTML = lines
                ? '<b>' + lines + '</b> line' + (lines === 1 ? '' : 's') + ' this visit' + (known ? ' <i>\u00b7</i> <b>' + hzFr(money) + ' Frw</b>' : '')
                : '<span class="hz-tx-none">Nothing given or done yet</span>';
        }
        btn.__hzCount = count;
        parts.forEach(function (pt) { var d = document.getElementById(pt.data); if (d) new MutationObserver(count).observe(d, { childList: true, subtree: true }); });
        count();
        show('med', false);
        btn.addEventListener('shown.bs.tab', function () { show(current || 'med', true); });

        var nudge = document.createElement('div'); nudge.className = 'hz-tx-nudge'; nudge.id = 'hzEnvNudge'; nudge.hidden = true;
        pane.insertBefore(nudge, wrap);
        var liquid = /sirop|syrup|susp|solution|sol\.|gtt|goutte|drop|inj|amp|ampoule|vial|flacon|iv\b|im\b|perf|cr[e\u00e8]me|cream|pommade|ointment|gel\b|lotion|ovule|suppo|supp\b|spray|inhal|aerosol|n[e\u00e9]bul|collyre|vaccin/i;
        var dismissedAt = -1, envBusy = false;
        var consumSub = (parts.filter(function (pt) { return pt.key === 'consum'; })[0] || {}).el;
        var sug = document.createElement('em'); sug.className = 'hz-tx-sug'; sug.hidden = true;
        if (consumSub) consumSub.sub.appendChild(sug);
        function tabletMeds() {
            var d = document.getElementById('medicines-data'); if (!d) return [];
            return [].slice.call(d.querySelectorAll('.border-bottom')).map(function (r) { var b = r.querySelector('b'); return b ? b.textContent.trim() : ''; })
                     .filter(function (n) { return n && !liquid.test(n); });
        }
        function envelopesBilled() {
            var d = document.getElementById('consumable-data'); if (!d) return 0;
            return [].slice.call(d.querySelectorAll('.border-bottom')).reduce(function (a, r) {
                if (!/envelop|emballage/i.test(r.textContent)) return a;
                var m = r.textContent.match(/\(\s*(\d+)\s*x/); return a + (m ? parseInt(m[1], 10) : 1);
            }, 0);
        }
        function evalEnvelope() {
            var meds = tabletMeds(), have = envelopesBilled(), missing = meds.length - have;
            var on = missing > 0 && meds.length > dismissedAt && !envBusy;
            nudge.hidden = !on; sug.hidden = !on;
            if (!on) return;
            sug.textContent = '+' + missing;
            nudge.innerHTML =
              '<i class="fas fa-lightbulb"></i><div class="hz-tx-nudge-t"><b>Envelope' + (missing > 1 ? 's' : '') + '?</b> ' +
              meds.length + ' tablet' + (meds.length > 1 ? 's' : '') + '/capsule' + (meds.length > 1 ? 's' : '') + ' prescribed, ' +
              (have ? have + ' envelope' + (have > 1 ? 's' : '') + ' billed' : 'no envelope billed yet') + '.</div>' +
              '<button type="button" class="hz-btn hz-btn-primary hz-btn-sm" id="hzEnvAdd"><i class="fas fa-plus"></i> Add ' + missing + ' envelope' + (missing > 1 ? 's' : '') + '</button>' +
              '<button type="button" class="hz-btn hz-btn-sm" id="hzEnvNo">Not needed</button>';
            document.getElementById('hzEnvNo').addEventListener('click', function () { dismissedAt = meds.length; evalEnvelope(); });
            document.getElementById('hzEnvAdd').addEventListener('click', function () {
                var m = tabletMeds().length - envelopesBilled();   
                if (m > 0) addEnvelopes(m); else evalEnvelope();
            });
        }
        function fail(msg) { envBusy = false; nudge.hidden = false; nudge.innerHTML = '<i class="fas fa-exclamation-triangle"></i><div class="hz-tx-nudge-t">' + msg + '</div><button type="button" class="hz-btn hz-btn-sm" id="hzEnvBack">Back</button>'; document.getElementById('hzEnvBack').addEventListener('click', evalEnvelope); }
        function addEnvelopes(n) {
            if (envBusy || typeof window.insertValueConsum !== 'function' || typeof jQuery === 'undefined') return;
            envBusy = true; nudge.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i><div class="hz-tx-nudge-t">Looking up the envelope in the consumables catalogue\u2026</div>';
            var insu = encodeURIComponent(HZ.insurance);
            var find = function (q) { return fetch(base_url + '../app/api/get_consumable.php?insu=' + insu + '&query=' + encodeURIComponent(q)).then(function (r) { return r.json(); }); };
            find('envelop').then(function (list) { return (Array.isArray(list) && list.length) ? list : find('emballage'); })
            .then(function (list) {
                var item = (Array.isArray(list) ? list : []).filter(function (c) { return /envelop|emballage/i.test(c.name_consommable || ''); })[0];
                if (!item) { fail('No envelope item found in this centre\u2019s consumables catalogue. Add it by hand under Consumables.'); return; }
                if (parseInt(item.qtty || 0, 10) < n) { fail('Envelope stock is ' + (parseInt(item.qtty || 0, 10) || 0) + ', not enough for ' + n + '. Nothing was added.'); return; }
                window.insertValueConsum(item);                 
                var q = document.getElementById('quantityConsum'); q.value = n; q.dispatchEvent(new Event('input', { bubbles: true }));
                if (typeof checkQuantityConsum === 'function') checkQuantityConsum();
                var cf = document.getElementById('orderConsumForm');
                if (cf.requestSubmit) cf.requestSubmit(); else jQuery(cf).trigger('submit');   
                setTimeout(function () { envBusy = false; evalEnvelope(); }, 2500);
            })
            .catch(function () { fail('The consumables catalogue could not be reached. Nothing was added.'); });
        }
        var evalT; var scheduleEval = function () { clearTimeout(evalT); evalT = setTimeout(evalEnvelope, 300); };   
        ['medicines-data', 'consumable-data'].forEach(function (id) { var d = document.getElementById(id); if (d) new MutationObserver(scheduleEval).observe(d, { childList: true, subtree: true }); });
        evalEnvelope();
    }
    function hzInvoiceStep(nav, content) {
        var btn = document.createElement('button');
        btn.type = 'button'; btn.id = 'nav-invoice-tab'; btn.className = 'nav-link border border-info mr-1';
        btn.setAttribute('data-bs-toggle', 'tab'); btn.setAttribute('data-bs-target', '#nav-invoice'); btn.setAttribute('role', 'tab');
        nav.appendChild(btn);
        var pane = document.createElement('div');
        pane.id = 'nav-invoice'; pane.className = 'tab-pane fade hz-inv'; pane.setAttribute('role', 'tabpanel');
        pane.innerHTML = '<div class="hz-ov-sheet"><div class="hz-inv-load">Loading the invoice…</div></div>';
        content.appendChild(pane);

        var esc = hzEsc;
        var money = function (v) { return (v === null || v === undefined || isNaN(v)) ? '<span class="hz-ov-none">–</span>' : hzFr(Number(v)) + '<u>Frw</u>'; };

        var busy = false;
        function render() {
            fetch(base_url + '../app/api/pay_visit.php?action=quote&client_id=' + encodeURIComponent(HZ.clientId) +
                  '&date=' + encodeURIComponent(HZ.date) + '&all=1', { credentials: 'same-origin' })   // all=1: settled lines stay listed after payment (28 Sep)
              .then(function (r) { return r.json(); })
              .then(function (d) {
                if (!d || d.status !== 'success') throw new Error('bad');
                var ins = Array.isArray(d.orders_insured) ? d.orders_insured : [];
                var non = Array.isArray(d.orders_not_insured) ? d.orders_not_insured : [];
                var amb = Array.isArray(d.orders_ambulance) ? d.orders_ambulance : [];
                var n = ins.length + non.length + amb.length;
                /* the 0 Frw ticket already on the visit is shown once, as the ticket line below (paying raises it) */
                if (d.pay && d.pay.ticket_pending && d.pay.ticket_zero_order) non = non.filter(function (o) { return !(o.type === 'TM' && Number(o.unityp) === 0); });
                var paid = !!d.paid;
                var due = Number(d.total_global);

                var payBox = payPanel(d, n);

                /* the hidden 0 Frw ticket is still charged: it is counted in the patient's share so the rows add up to the amount due */
                var hid = (d.pay && d.pay.ticket_pending && d.pay.ticket_zero_order) ? Number(d.pay.ticket_amount || 0) : 0;
                var famTot = Number(d.total_not_insured || 0) + hid;
                var tot = Number(d.total_insured || 0) + famTot + Number(d.tm_ambulance || 0);
                var pc = function (v) { return tot > 0 ? (Number(v || 0) / tot * 100).toFixed(1) : 0; };
                var line = function (o, key, who) {
                    return '<tr class="is-' + who + '"><td class="hz-inv-n">' + esc(o.item_name) + (P.invoiceNote ? P.invoiceNote(o) : '') +
                           '<em>' + esc(o.type || '') + '</em></td>' +
                           '<td class="hz-inv-q">' + o.quantity + ' × ' + hzFr(o.unityp) + '</td>' +
                           '<td class="hz-inv-a">' + hzFr(o[key]) + '</td></tr>';
                };
                var section = function (title, arr, key, who) {
                    if (!arr.length) return '';
                    var sub = arr.reduce(function (a, o) { return a + Number(o[key] || 0); }, 0) + (who === 'fam' ? hid : 0);
                    return '<tr class="hz-inv-sec"><td colspan="2">' + title + '</td><td class="hz-inv-a">' + hzFr(sub) + '</td></tr>' +
                           arr.map(function (o) { return line(o, key, who); }).join('');
                };
                var foot = function (label, v, cls) {
                    return '<tr class="' + (cls || '') + '"><td>' + label + '</td><td class="hz-inv-a">' + money(v) + '</td></tr>';
                };

                pane.querySelector('.hz-ov-sheet').innerHTML =
                  '<div class="hz-inv-doc">' +
                    '<div class="hz-inv-main">' +
                      '<div class="hz-inv-top">' +
                        '<div><h4>Invoice</h4>' +
                          '<div class="hz-inv-meta">' + n + ' item' + (n === 1 ? '' : 's') +
                            ' <i>\u00b7</i> ' + esc(HZ.date) + ' <i>\u00b7</i> ' + (d.insu ? esc(d.insu) : 'no scheme') +
                            (d.categorie ? ' cat ' + esc(d.categorie) : '') +
                            (Number(d.percentage) ? ' <i>\u00b7</i> ' + esc(d.percentage) + '%' : '') + '</div></div>' +
                        '<div class="hz-inv-stack">' +
                          '<i class="hz-inv-st ' + (paid ? 'is-paid' : '') + '">' + (paid ? 'paid' : 'not paid') + '</i>' +
                          (d.has_receipt ? '<i class="hz-inv-st is-mute">receipt on file</i>' : '') + '</div>' +
                      '</div>' +
                      '<div class="hz-inv-lines">' +
                        (n ? '<table class="hz-inv-t"><tbody>' +
                              section('Covered by ' + (d.insu ? esc(d.insu) : 'insurance'), ins, 'line_total_insured', 'ins') +
                              section('Paid by the patient', non, 'line_total_not_insured', 'fam') +
                              ticketRow(d) +
                              section('Ambulance', amb, 'line_total_ambulance', 'amb') +
                             '</tbody></table>'
                           : '<div class="hz-inv-empty">Nothing has been billed on this visit yet.</div>') +
                      '</div>' +
                    '</div>' +
                    '<aside class="hz-inv-side">' +
                      (n ? '<div class="hz-inv-split" title="Share of this visit">' +
                            '<span class="is-ins" style="width:' + pc(d.total_insured) + '%"></span>' +
                            '<span class="is-fam" style="width:' + pc(famTot) + '%"></span>' +
                            (Number(d.tm_ambulance) ? '<span class="is-amb" style="width:' + pc(d.tm_ambulance) + '%"></span>' : '') +
                           '</div>' +
                           '<table class="hz-inv-led"><tbody>' +
                            foot('Insurance', d.total_insured) +
                            foot('Patient', famTot) +
                            (d.pay && d.pay.ticket_zero_order ? '' : foot('Ticket mod\u00e9rateur', d.total_tm)) +   /* a 0 Frw ticket is already on the visit: no ticket row (the amount due still includes it) */
                            (Number(d.tm_ambulance) ? foot('Ambulance', d.tm_ambulance) : '') +
                            foot('Due today', d.total_global, 'hz-inv-duerow') +
                           '</tbody></table>'
                         : '') +
                      payBox +
                    '</aside>' +
                  '</div>';

                wirePay(d);
              })
              .catch(function () {
                pane.querySelector('.hz-ov-sheet').innerHTML =
                  '<div class="hz-inv-head"><span>Invoice</span></div>' +
                  '<div class="hz-inv-err">The invoice could not be loaded, so no amount is shown. Check with the cashier before telling the family what to pay.</div>';
              });
        }

        /* ---- Payment panel: Cash or Irembo. Amounts and rules come from app/api/pay_visit.php (the server decides
           what is due: insurance, category, MUSA percentage / ticket modérateur, ambulance); nothing here sets a price. ---- */
        var pmMethod = 'CASH';
        try { var savedM = localStorage.getItem('hzPmMethod'); if (savedM === 'CASH' || savedM === 'IREMBO') pmMethod = savedM; } catch (e) {}

        function ticketRow(d) {
            var p = d.pay || {};
            if (!p.ticket_pending) return '';
            if (p.ticket_zero_order) return '';   /* a 0 Frw ticket is already on the visit: no extra ticket line is shown (the ledger still counts it) */
            return '<tr class="hz-inv-sec"><td colspan="2">Ticket modérateur</td><td class="hz-inv-a">' + hzFr(p.ticket_amount) + '</td></tr>' +
                   '<tr class="is-fam"><td class="hz-inv-n">TM-' + esc(p.insu) + '<em>added when you pay</em></td>' +
                   '<td class="hz-inv-q">1 × ' + hzFr(p.ticket_amount) + '</td><td class="hz-inv-a">' + hzFr(p.ticket_amount) + '</td></tr>';
        }

        function payPanel(d, n) {
            var p = d.pay || {};
            if (!n) return '<div class="hz-inv-paynone">Nothing billed yet, so there is nothing to pay.</div>';
            if (d.paid) {
                var r = d.last_receipt;
                return '<div class="hz-inv-paid"><b>Settled' + (r ? ' · receipt ' + esc(r.receipt_id) : '') + '</b><span>' +
                       (r ? 'Paid ' + (r.method === 'IREMBO' ? 'with Irembo' + (r.invoice ? ' (invoice ' + esc(r.invoice) + ')' : '') : 'in cash') + '. ' : '') +
                       'These lines are closed and can no longer be edited.</span></div>' +
                       (r ? '<a class="hz-btn hz-pm-print" target="_blank" rel="noopener" href="' + base_url + '../journal/receipt_copy.php?receipt=' +
                            encodeURIComponent(r.receipt_id) + '&client_id=' + encodeURIComponent(HZ.clientId) + '"><i class="fas fa-print"></i> Print receipt</a>' : '');
            }
            if (!p.can_pay) return '<div class="hz-inv-paynone">' + esc(p.reason || 'This visit cannot be paid from here.') + '</div>';
            var due = Number(p.due);
            return '<div class="hz-pm" id="hzInvPay">' +
                '<div class="hz-pm-seg" role="group" aria-label="Payment method">' +
                  '<button type="button" data-m="CASH" class="' + (pmMethod === 'CASH' ? 'is-on' : '') + '"><i class="fas fa-money-bill-wave"></i><b>Cash</b></button>' +
                  '<button type="button" data-m="IREMBO" class="' + (pmMethod === 'IREMBO' ? 'is-on' : '') + '"><i class="fas fa-mobile-alt"></i><b>Irembo</b></button></div>' +
                /* Cash box (amount received / change) hidden (2026-11-01): the receipt is issued for the amount due. */
                '<div class="hz-pm-box" data-for="IREMBO"' + (pmMethod === 'IREMBO' ? '' : ' hidden') + '>' +
                  /* Payer phone field hidden (2026-11-01): pay_visit.php uses the patient's phone from the record, else a default. */
                  '<span class="hz-pm-note">The Irembo window opens. The receipt is issued once Irembo confirms the payment.</span></div>' +
                '<p class="hz-pm-err" id="hzPmErr" role="alert"></p>' +
                '<button type="button" class="hz-btn hz-btn-primary hz-inv-paybtn" id="hzPmGo"></button>' +
                '<details class="hz-pm-rules"><summary>How this amount is calculated</summary><ul>' +
                  (p.rules || []).map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul></details>' +
              '</div>';
        }

        function wirePay(d) {
            var box = document.getElementById('hzInvPay'); if (!box) return;
            var p = d.pay, due = Number(p.due);
            var go = document.getElementById('hzPmGo'), err = document.getElementById('hzPmErr');
            if (due === null || due === undefined || isNaN(due)) { go.disabled = true; go.textContent = 'The amount due could not be read'; return; }   // no figure, no receipt
            function refresh() {
                [].forEach.call(box.querySelectorAll('.hz-pm-seg button'), function (b) { b.classList.toggle('is-on', b.getAttribute('data-m') === pmMethod); });
                [].forEach.call(box.querySelectorAll('.hz-pm-box'), function (x) { x.hidden = x.getAttribute('data-for') !== pmMethod; });
                err.textContent = '';
                go.innerHTML = pmMethod === 'CASH'
                    ? '<i class="fas fa-receipt"></i> Receive ' + hzFr(due) + ' Frw, issue receipt'
                    : '<i class="fas fa-credit-card"></i> Pay ' + hzFr(due) + ' Frw with Irembo';
            }
            [].forEach.call(box.querySelectorAll('.hz-pm-seg button'), function (b) {
                b.addEventListener('click', function () {
                    pmMethod = b.getAttribute('data-m');
                    try { localStorage.setItem('hzPmMethod', pmMethod); } catch (e) {}
                    refresh();
                });
            });
            go.addEventListener('click', function () {
                if (pmMethod === 'CASH') {
                    confirmPay({ method: 'CASH' }, due, p);
                } else {
                    if (Math.round(due) <= 0) { err.textContent = 'The amount due is 0 Frw, so there is nothing to pay by Irembo. Use Cash to close the visit.'; return; }
                    confirmPay({ method: 'IREMBO' }, due, p);
                }
            });
            refresh();
        }

        function confirmPay(pay, due, p) {
            var box = document.getElementById('hzInvPay'); if (!box || busy) return;
            var how = pay.method === 'CASH' ? 'in cash' : 'with Irembo';
            box.innerHTML =
              '<div class="hz-inv-confirm"><b>Issue the receipt for ' + hzFr(due) + ' Frw paid ' + how + '?</b>' +
              '<span>' + (p.ticket_pending ? 'The ' + hzFr(p.ticket_amount) + ' Frw ticket modérateur is added to the visit. ' : '') +
              (pay.method === 'IREMBO' ? 'The Irembo window opens next; the lines are settled only after Irembo confirms.' :
                                          'Every line billed today is marked as settled and can no longer be edited or removed.') + '</span>' +
              '<div class="hz-inv-cbtns"><button type="button" class="hz-btn" id="hzInvNo">Cancel</button>' +
              '<button type="button" class="hz-btn hz-btn-primary" id="hzInvYes">Confirm payment</button></div></div>';
            document.getElementById('hzInvNo').addEventListener('click', render);
            document.getElementById('hzInvYes').addEventListener('click', function () { doPay(this, pay); });
        }

        function payFailed(msg) {
            busy = false;
            var box = document.getElementById('hzInvPay');
            if (box) {
                box.innerHTML = '<div class="hz-inv-fail"><b>Not paid</b><span>' + esc(msg) + '</span>' +
                                '<button type="button" class="hz-btn" id="hzInvBack">Back</button></div>';
                document.getElementById('hzInvBack').addEventListener('click', render);
            }
        }
        function paidOk(title, text) {
            busy = false;
            var box = document.getElementById('hzInvPay');
            if (box) box.innerHTML = '<div class="hz-inv-paid"><b>' + esc(title) + '</b><span>' + esc(text) + '</span></div>';
            setTimeout(render, 900);
        }

        function doPay(el, pay) {
            if (busy) return; busy = true;
            el.disabled = true; el.innerHTML = pay.method === 'IREMBO' ? 'Creating the Irembo invoice…' : 'Issuing receipt…';
            fetch(base_url + '../app/api/pay_visit.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
                body: JSON.stringify({ action: 'pay', client_id: '' + HZ.clientId + '', date: '' + HZ.date + '', service: HZ.service,
                                       method: pay.method, received: pay.received, phone: pay.phone })
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || res.status !== 'success') { payFailed((res && res.message) || 'The server did not confirm the payment.'); return; }
                if (pay.method === 'CASH') {
                    paidOk('Receipt ' + res.receipt_id + ' issued',
                           res.total_items + ' line' + (res.total_items > 1 ? 's' : '') + ' settled in cash' +
                           (res.change > 0 ? ' · change ' + hzFr(res.change) + ' Frw' : '') + '.');
                } else {
                    openIrembo(res);
                }
            })
            .catch(function () { payFailed('The server could not be reached. Nothing was charged. Check with the cashier.'); });
        }

        /* Irembo: the invoice exists; show the Irembo window, and issue the receipt only when Irembo confirms. */
        function openIrembo(res) {
            var inv = res && res.irembo && res.irembo.invoiceNumber;
            if (!inv) { payFailed('Irembo did not return an invoice number.'); return; }
            var box = document.getElementById('hzInvPay');
            if (box) box.innerHTML = '<div class="hz-inv-confirm"><b>Waiting for Irembo…</b><span>Invoice ' + esc(inv) + '. Complete the payment in the Irembo window.</span></div>';
            fetch(base_url + '../app/api/irembo_public_settings.php', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (k) {
                if (!k || k.status !== 'success' || !k.publicKey) throw new Error((k && k.message) || 'No Irembo public key is saved.');
                return new Promise(function (resolve, reject) {
                    if (window.IremboPay) return resolve(k.publicKey);
                    var s = document.createElement('script');
                    s.src = 'https://dashboard.irembopay.com/assets/payment/inline.js';
                    s.onload = function () { resolve(k.publicKey); };
                    s.onerror = function () { reject(new Error('The Irembo window could not be loaded. Check the internet connection.')); };
                    document.head.appendChild(s);
                });
            })
            .then(function (publicKey) {
                IremboPay.initiate({
                    publicKey: publicKey, invoiceNumber: inv, locale: IremboPay.locale.EN,
                    callback: function (err) {
                        if (err) { payFailed('The Irembo payment was not completed. Nothing is settled: try again, or choose Cash.'); return; }
                        fetch(base_url + '../app/api/confirm_irembo_payment.php', {
                            method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
                            body: JSON.stringify({ invoiceNumber: inv, client_id: HZ.clientId, date: HZ.date })
                        })
                        .then(function (r) { return r.json(); })
                        .then(function (c) {
                            if (c && c.status === 'success') paidOk('Receipt ' + c.receipt_id + ' issued', c.total_items + ' line' + (c.total_items > 1 ? 's' : '') + ' settled with Irembo.');
                            else payFailed('Irembo took the payment but the receipt could not be issued: ' + ((c && c.message) || 'unknown error') + '. Tell the cashier before the patient leaves.');
                        })
                        .catch(function () { payFailed('Irembo took the payment but the receipt could not be issued (server not reached). Tell the cashier before the patient leaves.'); });
                    }
                });
            })
            .catch(function (e) { payFailed(e && e.message ? e.message : 'Irembo could not be started.'); });
        }

        btn.addEventListener('click', render);
        render();
    }
    
    function hzOverviewStep(nav, content) {
        var btn = document.createElement('button');
        btn.type = 'button'; btn.id = 'nav-overview-tab'; btn.className = 'nav-link border border-info mr-1';
        btn.setAttribute('data-bs-toggle', 'tab'); btn.setAttribute('data-bs-target', '#nav-overview'); btn.setAttribute('role', 'tab');
        nav.insertBefore(btn, nav.firstElementChild);
        var pane = document.createElement('div');
        pane.id = 'nav-overview'; pane.className = 'tab-pane fade hz-ov'; pane.setAttribute('role', 'tabpanel');
        content.insertBefore(pane, content.firstElementChild);
        // open on the overview
        nav.querySelectorAll('.nav-link').forEach(function (b) { b.classList.remove('active'); b.setAttribute('aria-selected', 'false'); });
        
        content.querySelectorAll(':scope > .tab-pane').forEach(function (p) { p.classList.remove('active', 'show'); });
        btn.classList.add('active'); btn.setAttribute('aria-selected', 'true');
        pane.classList.add('active', 'show');

        var num = function (t) { var m = String(t).replace(/\s/g, '').match(/([\d.]+),?(\d{2})?\s*Frw/i); if (!m) return null; return parseFloat(m[1].replace(/\./g, '')) + (m[2] ? parseFloat('0.' + m[2]) : 0); };
        var listOf = function (dataId, totalId) {
            var el = document.getElementById(dataId);
            if (!el) return { n: null, total: null, items: [] };
            var rows = [].slice.call(el.querySelectorAll('.border-bottom'));
            var strong = document.getElementById(totalId) ? document.getElementById(totalId).querySelector('strong') : null;
            return { n: rows.length, total: strong ? num(strong.textContent) : null,
                     items: rows.map(function (r) { return r.textContent.replace(/\s+/g, ' ').replace(/\s*X\s*$/, '').trim(); }) };
        };
        var esc = hzEsc;
        var fr = function (v) { return v === null ? '–' : hzFr(v) + ' Frw'; };

        function render() {
            var v = {}; ['height:2', 'weight:3', 'bmi:1', 'muac:27', 'temp:29', 'oxygen:20', 'systolic:11', 'diastolic:12', 'heart:30', 'resp:5', 'pain:28'].forEach(function (x) {
                var p = x.split(':'); var el = document.getElementById('vital-' + p[0]); v[p[0]] = (el && el.value !== '') ? el.value : null;
            });
            var anyVital = Object.keys(v).some(function (k) { return v[k] !== null; });
            // complaints
            var cw = document.getElementById('plaintes-label');
            var comps = cw ? [].slice.call(cw.querySelectorAll('.badge')).map(function (b) { return b.textContent.trim(); })
                               .filter(function (t) { return t && t !== '×' && t !== 'No plaintes'; }) : null;
            // IMCI findings: every ticked box in the assessment, by its own label
            var imci = [], imciPane = document.getElementById('nav-imci') || document.getElementById('v-pills-tabContent');
            if (imciPane) {
                imciPane.querySelectorAll('input[type=checkbox]:checked, input[type=radio]:checked').forEach(function (el) {
                    if (el.hasAttribute('data-dn-field')) return;   /* dental fields have their own overview rows */
                    var lab = el.id ? imciPane.querySelector('label[for="' + el.id + '"]') : null;
                    /* data-hz names the finding with its group ("TB: presumptive") where the
                       label alone ("Positif") would be meaningless in a summary line */
                    var t = el.getAttribute('data-hz') || (lab ? lab.textContent.replace(/\s+/g, ' ').trim() : '');
                    if (t && t !== 'Non' && t !== 'No') imci.push(t);
                });
            }
            var danger = [];
            var dp = document.getElementById('v-pills-profile');
            if (dp) dp.querySelectorAll('#signesCheckboxes input:checked').forEach(function (el) {
                var lab = dp.querySelector('label[for="' + el.id + '"]'); if (lab) danger.push(lab.textContent.replace(/\s+/g, ' ').trim());
            });
            // orders
            var o = {
                consult: listOf('consultation-data', 'ordersConsultTable'),
                exam: listOf('exam-data', 'ordersExamTable'),
                med: listOf('medicines-data', 'ordersDrugTable'),
                consum: listOf('consumable-data', 'ordersConsumTable'),
                act: listOf('act-medical-data', 'ordersActMedicalTable'),
                hosp: listOf('hosp-data', 'ordersHospTable')
            };
            var totals = Object.keys(o).map(function (k) { return o[k].total; });
            var known = totals.filter(function (t) { return t !== null; });
            var grand = known.length ? known.reduce(function (a, b) { return a + b; }, 0) : null;
            var dx = listOf('diag-data', 'ordersDiagTable'), dx2 = listOf('secdiag-data', 'ordersSecDiagTable');
            var notes = document.querySelectorAll('#nav-notes tbody tr').length;
            var outcome = P.outcomeOf ? P.outcomeOf() : [].slice.call(document.querySelectorAll('#nav-outcome input[type=checkbox]:checked, #nav-outcome input[type=radio]:checked, #v-GroupNameOutcomeDiv input[name="outcome_selection"]:checked, #v-pills-outcome input[type=checkbox]:checked, #v-pills-outcome input[type=radio]:checked'))
                .map(function (c) { var l = c.closest('label'); return l ? l.textContent.replace(/\s+/g, ' ').trim() : ''; });
            if (!imci.length && P.assessSummary) imci = P.assessSummary();

            var flags = [];
            var age = ageMonthsGlobal, L = HZ_VITAL_LIMITS;
            if (P.flags) flags = P.flags(v);
            else {
            if (v.temp !== null && parseFloat(v.temp) >= L.feverC) flags.push(['Fever', 'Temp ' + v.temp + ' °C (≥ ' + L.feverC + ')']);
            if (v.oxygen !== null && parseFloat(v.oxygen) < L.spo2LowPct) flags.push(['Low SpO2', v.oxygen + '% (< ' + L.spo2LowPct + ')']);
            if (v.muac !== null && parseFloat(v.muac) < L.muacSevereCm) flags.push(['Severe acute malnutrition', 'MUAC ' + v.muac + ' cm (< ' + L.muacSevereCm + ')']);
            else if (v.muac !== null && parseFloat(v.muac) < L.muacModerateCm) flags.push(['Moderate acute malnutrition', 'MUAC ' + v.muac + ' cm (< ' + L.muacModerateCm + ')']);
            if (v.resp !== null) {
                var rrCut = L.fastRR(age);
                if (rrCut !== null && parseFloat(v.resp) >= rrCut) flags.push(['Fast breathing', v.resp + '/min (≥ ' + rrCut + ' at this age)']);
            }
            danger.forEach(function (d) { flags.push(['IMCI danger sign', d]); });
            }

            // what is still missing for a complete consultation
            var todo = [];
            if (!anyVital) todo.push(['Vital signs not recorded', 'nav-vital-sign-tab']);
            if (comps !== null && !comps.length) todo.push(['No complaint recorded', 'nav-triage-tab']);
            if (dx.n === 0) todo.push(['No principal diagnosis, so medication cannot be prescribed', 'nav-diag-tab']);
            if (!outcome.length) todo.push(['No outcome chosen', document.getElementById('nav-outcome-tab') ? 'nav-outcome-tab' : (document.getElementById('v-pills-outcome-tab') ? 'v-pills-outcome-tab' : 'nav-imci-tab')]);
            P.todo(todo);

            var esc2 = esc;
            var dot = ' <i class="hz-ov-dot">·</i> ';
            var dl = function (label, val, cls) { return '<dt>' + label + '</dt><dd class="' + (cls || '') + '">' + val + '</dd>'; };
            var none = function (t) { return '<span class="hz-ov-none">' + t + '</span>'; };

            var vitalsLine = anyVital
                ? [['', v.weight, 'kg'], ['', v.height, 'cm'], ['BMI', v.bmi, ''], ['MUAC', v.muac, 'cm'], ['', v.temp, '°'],
                   ['SpO₂', v.oxygen, '%'], ['RR', v.resp, ''], ['HR', v.heart, ''], ['Pain', v.pain, '/10'],
                   ['BP', (v.systolic || v.diastolic) ? (v.systolic || '–') + '/' + (v.diastolic || '–') : null, '']]
                    .filter(function (x) { return x[1] !== null; })
                    .map(function (x) { return (x[0] ? '<i>' + x[0] + '</i>' : '') + '<b>' + esc2(x[1]) + '</b>' + (x[2] ? '<u>' + x[2] + '</u>' : ''); })
                    .join(dot)
                : none('not recorded at triage');

            var ordersLine = [['Consultation', o.consult], ['Lab', o.exam], ['Meds', o.med],
                              ['Consumables', o.consum], ['Acts', o.act], ['Hospital', o.hosp]]
                .filter(function (x) { return x[1].n; })
                .map(function (x) { return '<i>' + x[0] + (x[1].n > 1 ? '×' + x[1].n : '') + '</i><b>' + (x[1].total === null ? '–' : hzFr(x[1].total)) + '</b>'; })
                .join(dot);
            var anyOrder = ordersLine !== '';

            pane.innerHTML =
              '<div class="hz-ov-sheet">' +
                (flags.length
                  ? '<div class="hz-ov-alert"><b>Needs attention</b>' +
                      flags.map(function (f) { return '<span><em>' + esc2(f[0]) + '</em> ' + esc2(f[1]) + '</span>'; }).join('') + '</div>'
                  : '') +
                '<div class="hz-ov-now">' +
                  '<div class="hz-ov-nh"><span>This visit</span><i>' + esc(HZ.date) + '</i>' +
                    /* "Refer to nutrition" (PLANS/09-nutrition §2.7, D7, 16 Oct 2026): every profile but nutrition's own. Opens the
                       referral form in a new tab (this consultation stays open); it writes a referral, never an enrolment. */
                    (HZ.clientId && P.referToNutrition !== false
                      ? '<a class="hz-btn hz-btn-sm hz-ov-refer" style="margin-left:auto" target="_blank" rel="noopener" title="Write a referral to the nutrition programme (opens in a new tab)" href="' +
                        esc(String(HZ.api).replace(/api\/?$/, '') + 'nut-patient.php?patient_id=' + encodeURIComponent(HZ.clientId) + '&tab=referral&from=' + encodeURIComponent(HZ.service)) +
                        '">Refer to nutrition</a>'
                      : '') + '</div>' +
                  '<dl class="hz-ov-dl">' +
                    dl('Vitals', vitalsLine, 'hz-ov-vit') +
                    dl('Complaint', comps === null ? none('\u2013') : (comps.length ? comps.map(esc2).join(dot) : none('none recorded'))) +
                    dl('Diagnosis', dx.n === null ? none('\u2013')
                        : (dx.items.length ? '<b>' + dx.items.map(esc2).join('</b>' + dot + '<b>') + '</b>' : none('none yet, medication is blocked until one is added'))
                        + (dx2.items.length ? ' <span class="hz-ov-note" title="Medisoft lists secondary diagnoses for the whole record, not just this visit">+' + dx2.items.length + ' secondary (all visits): ' + dx2.items.map(esc2).join(', ') + '</span>' : '')) +
                    dl(P.assessRow, imci.length ? imci.slice(0, 8).map(esc2).join(dot) + (imci.length > 8 ? ' <span class="hz-ov-none">+' + (imci.length - 8) + ' more</span>' : '')
                                           : none(P.assessHint)) +
                    dl('Orders', anyOrder ? ordersLine + '<span class="hz-ov-sum">' + fr(grand) + '</span>' : none('nothing billed')) +
                    (P.overviewRows ? P.overviewRows(dl, none) : '') +
                    dl('Outcome', outcome.length ? '<b>' + esc2(outcome.join(', ')) + '</b>' : none('not chosen')) +
                    dl('Notes', notes ? notes + ' clinical note' + (notes > 1 ? 's' : '') : none('none')) +
                  '</dl>' +
                  (todo.length
                    ? '<div class="hz-ov-todos"><span>Still to do</span>' +
                        todo.map(function (t) { return '<button type="button" class="hz-ov-todo" data-go="' + t[1] + '">' + esc2(t[0]) + '</button>'; }).join('') + '</div>'
                    : '<div class="hz-ov-done">' + P.doneText + '</div>') +
                '</div>' +
                '<div class="hz-ov-hist">' +
                  '<div class="hz-ov-hh"><span>Earlier visits</span><b id="hzOvPastSub"></b><em id="hzOvPastMeta"></em></div>' +
                  '<div id="hzOvPast" class="hz-ov-none">loading\u2026</div>' +
                '</div>' +
              '</div>';
            todayDx = dx.items.concat(dx2.items).map(function (t) { return String(t).toLowerCase(); });
            renderPast();

        }
        var pastCache = null, vitalCache = null, todayDx = [];
        function renderPast() {
            var box = document.getElementById('hzOvPast'); if (!box) return;
            var mon = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            var dayMon = function (d) { var p = String(d).split('-'); return p.length === 3 ? (+p[2]) + ' ' + mon[(+p[1]) - 1] : d; };
            var yr = function (d) { var p = String(d).split('-'); return p.length === 3 ? p[0] : ''; };
            var longDate = function (d) { var p = String(d).split('-'); return p.length === 3 ? (+p[2]) + ' ' + mon[(+p[1]) - 1] + ' ' + p[0] : d; };
            /* the vitals recorded on that same day, from the same endpoint */
            var vitalsOf = function (d) {
                var r = (vitalCache || []).filter(function (x) { return x.date === d; })[0];
                if (!r) return '';
                var out = [];
                if (r.weight !== null) out.push('<i>wt</i>' + r.weight + '<u>kg</u>');
                if (r.height !== null) out.push('<i>ht</i>' + r.height + '<u>cm</u>');
                if (r.muac !== null) out.push('<span class="' + (r.muac < 11.5 ? 'is-bad' : r.muac < 12.5 ? 'is-warn' : '') + '"><i>muac</i>' + r.muac + '<u>cm</u></span>');
                if (r.temp !== null) out.push('<span class="' + (r.temp >= 37.5 ? 'is-warn' : '') + '">' + r.temp + '<u>\u00b0</u></span>');
                if (r.spo2 !== null) out.push('<span class="' + (r.spo2 < 90 ? 'is-bad' : '') + '"><i>spo\u2082</i>' + r.spo2 + '<u>%</u></span>');
                if (r.resp !== null) out.push('<i>rr</i>' + r.resp);
                return out.join(' ');
            };
            var draw = function (h) {
                var sub = document.getElementById('hzOvPastSub'), meta = document.getElementById('hzOvPastMeta');
                if (h === false) { box.className = 'hz-ov-none'; box.textContent = 'could not be loaded, so the record is not shown'; return; }
                if (!h.length) { box.className = 'hz-ov-none'; box.textContent = 'no earlier visit on record'; return; }
                if (sub) sub.textContent = h.length;
                if (meta) {
                    var first = h[h.length - 1], last = h[0];
                    meta.innerHTML = 'first seen ' + longDate(first.date) + (h.length > 1 ? ' <i>\u00b7</i> last ' + longDate(last.date) : '') +
                                     (h.length >= 40 ? ' <i>\u00b7</i> most recent 40 shown' : '');
                }
                box.className = 'hz-ov-hist-body';
                box.innerHTML = '<ol class="hz-ov-tl">' + h.map(function (r) {
                    var dxs = (r.diagnoses || []);
                    var again = dxs.some(function (d) { return todayDx.indexOf(String(d).toLowerCase()) !== -1; });
                    var meds = (r.medicines || []);
                    var vt = vitalsOf(r.date);
                    var labs = (r.labs || []);
                    var labLine = labs.map(function (l) {
                        var res = l.result === null || l.result === undefined || l.result === '' ? null : String(l.result);
                        var cls = res === null ? 'is-pending' : /^pos/i.test(res) ? 'is-pos' : /^neg/i.test(res) ? 'is-neg' : 'is-val';
                        return esc(l.name) + '<b class="' + cls + '">' + (res === null ? 'no result' : esc(res)) + '</b>';
                    }).join('<i>\u00b7</i>');
                    return '<li>' +
                        '<span class="hz-ov-d"><b>' + dayMon(r.date) + '</b><i>' + yr(r.date) + '</i></span>' +
                        '<span class="hz-ov-x">' +
                          '<span class="hz-ov-dx">' +
                            (dxs.length ? '<b>' + dxs.map(esc).join(', ') + '</b>' : '<b class="hz-ov-none">no diagnosis recorded</b>') +
                            (again ? '<span class="hz-ov-again" title="Also a diagnosis on this visit">same as today</span>' : '') +
                          '</span>' +
                          '<em>' + (r.service ? esc(r.service) : '') + (r.completed ? '' : (r.service ? ' <i>\u00b7</i> ' : '') + '<span class="hz-ov-open">not completed</span>') + '</em>' +
                          (labs.length ? '<span class="hz-ov-ln hz-ov-lab"><s>Lab</s>' + labLine + '</span>' : '') +
                          (meds.length ? '<span class="hz-ov-ln hz-ov-rx"><s>Rx</s>' + meds.map(esc).join('<i>\u00b7</i>') + '</span>' : '') +
                        '</span>' +
                        '<span class="hz-ov-vt">' + (vt || '<span class="hz-ov-none">no vitals</span>') + '</span>' +
                        '<span class="hz-ov-c">' + (r.billed !== null ? hzFr(r.billed) + '<u>Frw</u>' : '<span class="hz-ov-none">\u2013</span>') + '</span>' +
                        '</li>';
                }).join('') + '</ol>';
            };
            if (pastCache !== null) { draw(pastCache); return; }
            fetch(HZ.api + 'growth.php?history=1&patient_id=' + encodeURIComponent(HZ.clientId) + '&date=' + encodeURIComponent(HZ.date))
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    vitalCache = (res && Array.isArray(res.data)) ? res.data : [];
                    pastCache = (res && res.status === 'success' && Array.isArray(res.history)) ? res.history : false;
                    draw(pastCache);
                })
                .catch(function () { pastCache = false; draw(false); });
        }
        pane.addEventListener('click', function (e) {
            var b = e.target.closest('.hz-ov-todo'); if (!b) return;
            var t = document.getElementById(b.dataset.go); if (t) t.click();
        });
        render();
        ['consultation-data', 'exam-data', 'medicines-data', 'consumable-data', 'act-medical-data', 'hosp-data', 'diag-data', 'secdiag-data'].forEach(function (id) {
            var el = document.getElementById(id); if (el) new MutationObserver(render).observe(el, { childList: true, subtree: true });
        });
        content.addEventListener('change', render);
        btn.addEventListener('click', render);
        var n = 0, t = setInterval(function () { render(); if (++n > 14) clearInterval(t); }, 700);
    }
    
    function hzNotesStep(nav, content) {
        var src = document.querySelector('#drsNoteModal .modal-body'); if (!src) return;
        var nBtn = document.createElement('button');
        nBtn.type = 'button'; nBtn.id = 'nav-notes-tab'; nBtn.className = 'nav-link border border-info mr-1';
        nBtn.setAttribute('data-bs-toggle', 'tab'); nBtn.setAttribute('data-bs-target', '#nav-notes'); nBtn.setAttribute('role', 'tab');
        nav.appendChild(nBtn);
        var pane = document.createElement('div');
        pane.id = 'nav-notes'; pane.className = 'tab-pane fade hz-notes'; pane.setAttribute('role', 'tabpanel');
        pane.appendChild(src); content.appendChild(pane);
        // the standalone modal and its launcher button are redundant now
        var dm = document.getElementById('drsNoteModal'); if (dm) dm.remove();
        var db = document.querySelector('.hz-actions [data-bs-target="#drsNoteModal"]'); if (db) db.remove();
        pane.querySelectorAll('p.text-danger').forEach(function (el) { if (el.textContent.trim() === 'Choose Client First') el.remove(); });
        var cards = src.querySelectorAll(':scope > .card');
        var addCard = cards[0], listCard = cards[1];
        if (addCard) {
            addCard.classList.add('hz-note-add');
            var h = addCard.querySelector('.card-title');
            if (h) { h.outerHTML = '<div class="hz-cs-title">Add a clinical note</div><div class="hz-cs-sub">Free-text clinical note for this patient. Saved against today\u2019s consultation and signed with your name.</div>'; }
            /* opd/sections/doctor-notes.php (this module's own copy of a file
               several other modules also have their own copy of) prints "Client
               ID:" and "Doctor:" as two full-width stacked rows. Put them on one
               line instead - same two fields, same values, just laid out side by
               side rather than one under the other. Found by label text rather
               than position so this survives if the form ever gains a field
               between them. */
            var idRow = null, drRow = null;
            addCard.querySelectorAll('form > .mb-3').forEach(function (row) {
                var lab = row.querySelector('label'); if (!lab) return;
                var t = lab.textContent.trim();
                if (t === 'Client ID:') idRow = row; else if (t === 'Doctor:') drRow = row;
            });
            if (idRow && drRow) {
                var line = document.createElement('div'); line.className = 'hz-note-meta mb-3';
                idRow.parentNode.insertBefore(line, idRow);
                line.appendChild(idRow); line.appendChild(drRow);
            }
        }
        if (listCard) { listCard.classList.add('hz-note-list'); var h2 = listCard.querySelector('.card-title'); if (h2) { h2.outerHTML = '<div class="hz-cs-title">Previous clinical notes</div>'; } }
        var ta = pane.querySelector('textarea[name="note"]');
        if (ta) { ta.rows = 5; ta.placeholder = 'Write the note\u2026'; }
        var btn = pane.querySelector('button[name="noted"]'); if (btn) { btn.className = 'hz-btn hz-btn-primary'; btn.innerHTML = '<i class="fas fa-save"></i> Save note'; }
        var count = function () {
            var n = listCard ? listCard.querySelectorAll('tbody tr').length : 0;
            var badge = nBtn.querySelector('.hz-imci-n');
            if (!badge) { badge = document.createElement('span'); badge.className = 'hz-imci-n'; nBtn.appendChild(badge); }
            badge.textContent = n ? n : ''; badge.classList.toggle('is-on', n > 0);
        };
        nBtn.__hzCount = count; count();
        pane.addEventListener('submit', function (e) {
            var f = e.target; if (!f || f.tagName !== 'FORM') return;
            e.preventDefault();
            var isAdd = !!f.querySelector('textarea[name="note"]');
            if (isAdd && !f.querySelector('textarea[name="note"]').value.trim()) { hzNoteMsg(pane, 'Write something before saving.', true); return; }
            var fd = new FormData(f); if (isAdd) fd.append('noted', '1');
            hzNoteMsg(pane, 'Saving\u2026', false);
            fetch(location.href, { method: 'POST', body: fd })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var fresh = doc.querySelectorAll('#drsNoteModal .modal-body > .card')[1];
                    if (fresh && listCard) {
                        var body = fresh.querySelector('.card-body'), cur = listCard.querySelector('.card-body');
                        if (body && cur) { var t = body.querySelector('table, p'); var keep = cur.querySelector('.hz-cs-title'); cur.innerHTML = ''; if (keep) cur.appendChild(keep); else cur.insertAdjacentHTML('afterbegin', '<div class="hz-cs-title">Previous clinical notes</div>'); if (t) cur.appendChild(t); }
                    }
                    if (isAdd) f.querySelector('textarea[name="note"]').value = '';
                    hzNoteMsg(pane, isAdd ? 'Note saved.' : 'Note deleted.', false);
                    count();
                })
                .catch(function () { hzNoteMsg(pane, 'Could not reach the server. The note was not saved.', true); });
        });
    }
    function hzNoteMsg(pane, text, bad) {
        var el = pane.querySelector('.hz-note-msg');
        if (!el) { el = document.createElement('div'); el.className = 'hz-note-msg'; var a = pane.querySelector('.hz-note-add .card-body'); (a || pane).appendChild(el); }
        el.textContent = text; el.classList.toggle('is-bad', !!bad);
        clearTimeout(el.__t); el.__t = setTimeout(function () { el.textContent = ''; }, 4000);
    }
    /* Consultation step */
    function hzConsultPolish() {
        var pane = document.getElementById('nav-consult'); var form = document.getElementById('orderConsultForm');
        if (!pane || !form || pane.querySelector('.hz-cs')) return;
        var card = document.createElement('div'); card.className = 'hz-cs';
        card.innerHTML =
            '<div class="hz-cs-head"><div><div class="hz-cs-title">Consultation act</div>' +
            '<div class="hz-cs-sub">Search the consultation act and click it in the list \u2014 it is added and billed right away, no extra click needed. One line per act; adding the same act twice updates the existing line.</div></div>' +
            '<span class="hz-badge hz-badge-info" title="Tariff column used for this patient">Tariff: ' + hzEsc(HZ.insurance) + '</span></div>' +
            '<div class="hz-cs-pick" id="hzCsPick" hidden><span class="hz-cs-pick-l">Selected</span><b id="hzCsName"></b><span class="hz-cs-pick-p" id="hzCsPrice"></span></div>';
        pane.insertBefore(card, form);
        card.appendChild(form);
        var inp = form.querySelector('#searchConsult'); if (inp) { inp.placeholder = 'Search consultation act\u2026 (e.g. consultation by nurse)'; inp.setAttribute('autofocus', ''); }
        // 2026-09-23: click-to-order (see hzLabPolish's Laboratory exam change, same day,
        // for the full rationale). The "Add & bill" button is redundant once a click
        // fires the order itself, so it is hidden here rather than removed.
        var ok = form.querySelector('#okConsult'); if (ok) { ok.innerHTML = '<i class="fas fa-plus"></i> Add &amp; bill'; ok.hidden = true; }
        if (typeof window.insertValueConsult === 'function') {
            var orig = window.insertValueConsult;
            window.insertValueConsult = function (c) {
                orig(c);
                var pk = document.getElementById('hzCsPick'); if (!pk) return;
                document.getElementById('hzCsName').textContent = c.act;
                document.getElementById('hzCsPrice').textContent = hzFr(c.price) + ' Frw' + (String(c.insured) === '1' ? ' \u00b7 insured' : ' \u00b7 not insured');
                pk.hidden = false;
                // fires the SAME submit event the (now-hidden) "Add & bill" button always
                // fired - manage_orders.js's #orderConsultForm submit handler (the AJAX
                // call to order_consults.php) runs exactly as before.
                if (typeof jQuery !== 'undefined') jQuery(form).trigger('submit');
            };
        }
        form.addEventListener('submit', function () { var pk = document.getElementById('hzCsPick'); if (pk) setTimeout(function () { pk.hidden = true; }, 300); });
        var orders = pane.querySelector('.hz-orders'); if (orders) { orders.querySelector('.hz-orders-title').textContent = 'Billed this visit'; }
        hzPrettySuggestions(form.querySelector('#searchResultsConsult'));
    }
    
    function hzLabPolish() {
        var pane = document.getElementById('nav-exam'); if (!pane || pane.querySelector('.hz-lab')) return;
        var row = pane.querySelector('.row'); var fExam = document.getElementById('orderExamForm'); var fRapid = document.getElementById('orderRapidExamForm');
        if (!row || !fExam || !fRapid) return;
        row.classList.add('hz-lab');
        var cols = row.querySelectorAll(':scope > div'); cols.forEach(function (c) { c.className = 'hz-lab-card'; });
        var mk = function (form, title, sub, pickId) {
            var h = document.createElement('div'); h.className = 'hz-cs-head';
            h.innerHTML = '<div><div class="hz-cs-title">' + title + '</div><div class="hz-cs-sub">' + sub + '</div></div>';
            form.parentNode.insertBefore(h, form);
            var pk = document.createElement('div'); pk.className = 'hz-cs-pick'; pk.id = pickId; pk.hidden = true;
            pk.innerHTML = '<span class="hz-cs-pick-l">Selected</span><b></b><span class="hz-cs-pick-p"></span>';
            form.parentNode.insertBefore(pk, form);
            var lg = form.querySelector('legend'); if (lg) lg.hidden = true;
            var fs = form.querySelector('fieldset'); if (fs) { fs.style.border = 0; fs.style.padding = 0; fs.style.margin = 0; }
            var ok = form.querySelector('button[type=submit]'); if (ok) ok.innerHTML = '<i class="fas fa-plus"></i> Order';
            return ok;   // 2026-09-23: caller may hide it once its search auto-orders on click
        };
        // Laboratory exam - 2026-09-23: clicking a result in the search list now orders it
        // immediately (see wrapPick's autoSubmit below), the same one-click pattern the
        // Complaints/Plaintes search already uses elsewhere in this modal. This only changes
        // WHEN the existing #orderExamForm submit fires - manage_orders.js's submit handler
        // (the actual AJAX call to order_exams.php, its duplicate-exam check, its success/
        // error handling) is completely untouched. The manual "Order" button becomes
        // redundant for this form, so it's hidden here rather than removed - the markup and
        // the submit path it used to trigger both stay intact, just no longer needed.
        var okExam = mk(fExam, 'Laboratory exam', 'Search the exam and click it in the list \u2014 it orders right away, no extra click needed. It goes to the laboratory queue; the result comes back on this page. The same exam cannot be ordered twice on one visit.', 'hzLabPickExam');
        if (okExam) okExam.hidden = true;
        // Rapid test keeps its manual "Order" button: a result (Positive/Negative/...) still
        // has to be picked from the dropdown next to it AFTER choosing the test, so there is
        // no single click that could safely auto-order this one.
        mk(fRapid, 'Rapid test (point of care)', 'For tests done here and now: search the test, enter the result, then <b>Order</b>.', 'hzLabPickRapid');
        var si = fExam.querySelector('#searchExams'); if (si) si.placeholder = 'Search laboratory exam\u2026';
        var sr = fRapid.querySelector('#searchRapidExams'); if (sr) sr.placeholder = 'Search rapid test\u2026';
        var wrapPick = function (fnName, pickId, autoSubmit, form) {
            if (typeof window[fnName] !== 'function') return;
            var orig = window[fnName];
            window[fnName] = function (x) {
                orig(x);
                var pk = document.getElementById(pickId); if (!pk) return;
                pk.querySelector('b').textContent = x.act;
                pk.querySelector('.hz-cs-pick-p').textContent = hzFr(x.price) + ' Frw' + (String(x.insured) === '1' ? ' \u00b7 insured' : ' \u00b7 not insured');
                pk.hidden = false;
                // 2026-09-23: fires the SAME submit event the (now-hidden) "Order" button
                // always fired - manage_orders.js's existing #orderExamForm submit handler
                // runs exactly as before; only what triggers it changed.
                if (autoSubmit && form && typeof jQuery !== 'undefined') jQuery(form).trigger('submit');
            };
        };
        wrapPick('insertValueExam', 'hzLabPickExam', true, fExam);
        wrapPick('insertValueRapidExam', 'hzLabPickRapid', false, fRapid);
        [fExam, fRapid].forEach(function (f) { f.addEventListener('submit', function () { setTimeout(function () { f.parentNode.querySelectorAll('.hz-cs-pick').forEach(function (p) { p.hidden = true; }); }, 300); }); });
        hzPrettySuggestions(document.getElementById('searchResultsExams'));
        hzPrettySuggestions(document.getElementById('searchResultsRapidExams'));
        var orders = pane.querySelector('.hz-orders'); if (orders) { orders.querySelector('.hz-orders-title').textContent = 'Ordered this visit - results show here when the lab posts them'; }
        hzLabResults();
    }

    /* ------------------------------------------------------------------------
       Reading a posted result.

       The laboratory posts a panel as one string: "WBC 5; Hct 60 (H); MCHC 27
       (L); Plt 160". The (H) and (L) are the LABORATORY's own flags -- its
       entry form writes them from the reference range configured for each
       analyte (laboratory/assets/js/lab.js, flagFor()). This only picks them
       out and colours them, and counts them on the exam line; it never decides
       for itself what is normal, and it never changes a value. An exam with no
       flag from the lab is shown exactly as the lab wrote it.

       The host re-renders #exam-data after every order, result and delete, so
       this runs again on each change. */
    var LAB_POS = /^(positive|positif|reactive|réactif|reactif)$/i;
    var LAB_NEG = /^(negative|négatif|negatif|non reactive|non réactif)$/i;
    function hzLabChip(part) {
        var esc = hzEsc;
        part = part.trim().replace(/^Note\s+/i, ''); if (!part) return '';   // 17 Nov 2026: the lab stores a remark as "Note ..."; the word is not shown
        var m = part.match(/^(.*?)\s*\((H|L|HH|LL)\)\s*$/i);
        if (m) {
            var lvl = m[2].toUpperCase(), high = lvl.charAt(0) === 'H';
            return '<span class="hz-lab-v ' + (high ? 'is-high' : 'is-low') + '" title="'
                 + esc(m[1].trim()) + ' — flagged ' + (high ? 'high' : 'low') + ' by the laboratory">'
                 + esc(m[1].trim()) + '<i>' + (high ? '▲ H' : '▼ L') + '</i></span>';
        }
        if (LAB_POS.test(part)) return '<span class="hz-lab-v is-pos">' + esc(part) + '</span>';
        if (LAB_NEG.test(part)) return '<span class="hz-lab-v is-neg">' + esc(part) + '</span>';
        return '<span class="hz-lab-v">' + esc(part) + '</span>';
    }
    /* the host writes "(" and ")" as bare text either side of the result span;
       with the values drawn as chips those orphan brackets just add noise */
    function hzLabParens(sp) {
        var p = sp.previousSibling;
        if (p && p.nodeType === 3 && /\($/.test(p.nodeValue.trim())) p.nodeValue = p.nodeValue.replace(/\(\s*$/, ' ');
        var n = sp.nextSibling;
        if (n && n.nodeType === 3 && /^\s*\)/.test(n.nodeValue)) n.nodeValue = n.nodeValue.replace(/^\s*\)/, '');
    }
    var hzLabObs = null, hzLabBusy = false;
    function hzLabResults(root) {
        /* This paints INTO the list it is also watching, so the observer has to be
           off while it writes and each span has to know when it is already drawn.
           Without both, every repaint triggers the observer, which repaints --
           an endless loop that pegs the browser and freezes the whole modal.
           (That is exactly what it did on 12 Sep, for half an hour, live.) */
        if (hzLabBusy) return;
        hzLabBusy = true;
        if (hzLabObs) hzLabObs.disconnect();
        try { hzLabPaint(root); } catch (e) { /* never let the list break the modal */ }
        if (hzLabObs) { var box = document.getElementById('exam-data'); if (box) hzLabObs.observe(box, { childList: true, subtree: true }); }
        hzLabBusy = false;
    }
    function hzLabPaint(root) {
        var cells = (root || document).querySelectorAll('#exam-data .text-primary, #exam-data .text-success, #exam-data .text-danger');
        [].forEach.call(cells, function (sp) {
            if (sp.closest('select, option')) return;
            var raw = sp.dataset.hzRaw !== undefined ? sp.dataset.hzRaw : sp.textContent;
            if (raw === undefined || raw === null) return;
            sp.dataset.hzRaw = raw;                       // the lab's text, kept verbatim
            if (sp.dataset.hzDrawn === raw) return;       // already drawn from this exact text
            sp.dataset.hzDrawn = raw;
            var txt = String(raw).trim();
            if (txt === '') {          // ordered, nothing posted yet -- say so instead of showing "()"
                sp.innerHTML = '<span class="hz-lab-v is-wait">waiting for the laboratory</span>';
                sp.classList.add('hz-lab-res'); hzLabParens(sp); return;
            }
            var parts = txt.split(/\s*;\s*/).filter(function (p) { return p.trim() !== ''; });
            sp.innerHTML = parts.map(hzLabChip).join('');
            sp.classList.add('hz-lab-res');
            hzLabParens(sp);
            /* how many the lab flagged, on the exam line itself */
            var out = (sp.innerHTML.match(/is-high|is-low/g) || []).length;
            var row = sp.closest('.border-bottom') || sp.parentNode;
            /* 28 Sep: a test the laboratory has already resulted cannot be deleted from here */
            if (row) [].forEach.call(row.querySelectorAll('a, button, span, i'), function (el) {
                if (el !== sp && !sp.contains(el) && /^\s*[xX×]\s*$/.test(el.textContent) && !el.closest('.hz-lab-res')) {
                    el.style.display = 'none'; el.setAttribute('title', 'Resulted by the laboratory — cannot be removed');
                }
            });
            var old = row && row.querySelector('.hz-lab-count'); if (old) old.remove();
            if (out && row) {
                var name = row.querySelector('b');
                var b = document.createElement('span');
                b.className = 'hz-lab-count';
                b.title = 'The laboratory flagged ' + out + ' value' + (out > 1 ? 's' : '') + ' outside its reference range';
                b.textContent = out + ' out of range';
                if (name && name.parentNode) name.parentNode.insertBefore(b, name.nextSibling);
            }
        });
    }
    /* the host rebuilds the list after each order/result, so watch it */
    (function () {
        var start = function () {
            var box = document.getElementById('exam-data'); if (!box || box.__hzLab) return false;
            box.__hzLab = 1;
            hzLabResults();
            if (window.MutationObserver) {
                hzLabObs = new MutationObserver(function () { hzLabResults(); });
                hzLabObs.observe(box, { childList: true, subtree: true });
            }
            return true;
        };
        if (!start()) {
            var n = 0, t = setInterval(function () { if (start() || ++n > 40) clearInterval(t); }, 250);
        }
    })();
    
    /* ------------------------------------------------------------------------
       The diagnosis form is decided ONCE, server-side, while the page loads.
       app/views/manage_consult.php asks getClientPlaint() whether this patient
       has a vital_sign row of id 9, 7, 8 or 37 on this date and, if not, prints
       "You cannot add diagnostics to this patient" instead of the form.

       Complaints are entered later in the visit, on this same page, so the pane
       keeps that alert however many complaints are saved -- and because
       Medisoft refuses medicines without a principal diagnosis, the Treatment
       step looks broken too. Nothing is wrong with the data; the page just has
       to be loaded again. These two helpers say that plainly and do it in one
       click, coming back to the same patient, the same step.

       (The host file is read-only in this project. The real fix is for the host
       to render that pane on demand rather than at load; noted for its
       maintainer in opd-adult-page-analysis.md.) */
    function hzDxLocked() { return !!document.querySelector('#nav-diag .hz-dx-blocked, #nav-diag .alert-danger'); }
    function hzReloadTo(stepId) {
        try { sessionStorage.setItem('hz.resume', JSON.stringify({ c: HZ.clientId, d: HZ.date, s: stepId })); } catch (e) { /* private mode: it just reopens at the first step */ }
        location.reload();
    }
    function hzResume() {
        var r = null;
        try { r = JSON.parse(sessionStorage.getItem('hz.resume') || 'null'); sessionStorage.removeItem('hz.resume'); } catch (e) { return; }
        if (!r || String(r.c) !== String(HZ.clientId) || String(r.d) !== String(HZ.date)) return;
        hzOpenCare();
        var b = document.getElementById(r.s); if (b) b.click();
    }
    function hzDxBlocked(al, onReady) {
        al.classList.remove('alert-danger');
        /* The complaints list arrives by fetch, so the count is not final when this
           runs. Repaint on every change to it, and again when the step is opened --
           saying "no complaint has been saved" while one is on file would be worse
           than the host's own message. */
        var unlock = function () {
            al.innerHTML = '<b>Complaint saved \u2014 opening the diagnosis form\u2026</b><span>No reload needed, this takes a moment.</span>';
            fetch(location.href, { credentials: 'same-origin', cache: 'no-store' })
                .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var fresh = doc.getElementById('orderDiagForm'), form = document.getElementById('orderDiagForm');
                    if (!fresh || !form || fresh.querySelector('.alert-danger') || !fresh.querySelector('#searchDiag')) throw new Error('still locked');
                    form.innerHTML = fresh.innerHTML;   /* the <form> itself stays, so manage_orders.js's submit handler is still bound to it */
                    onReady();
                    document.dispatchEvent(new CustomEvent('hz:dx-unlocked'));
                })
                .catch(function () { al.dataset.hzN = ''; paint(); });
        };
        var paint = function () {
            var n = document.querySelectorAll('#plaintes-label .remove-item').length;
            if (al.dataset.hzN === String(n)) return;
            al.dataset.hzN = String(n);
            /* 2026-10-11: no reload needed. The first time a complaint is on file, fetch the
               page again in the background, lift the real diagnosis form out of it and put it
               in place of this alert. The reload button below stays only as the fallback if
               that fetch fails or the fresh page is still locked. Tried once per alert, so a
               page that really stays locked cannot loop. */
            if (n && onReady && !al.dataset.hzAuto) { al.dataset.hzAuto = '1'; unlock(); return; }
            al.innerHTML = n
                ? '<b>This form was built when the page opened, before the complaint' + (n > 1 ? 's were' : ' was') + ' saved.</b>'
                  + '<span>The complaint' + (n > 1 ? 's are' : ' is') + ' on file. Load the page again and the diagnosis form opens — and with it the treatment step, which Medisoft keeps shut until a principal diagnosis exists.</span>'
                  + '<button type="button" class="hz-btn hz-btn-sm hz-btn-primary" data-hz-dx="reload"><i class="fas fa-sync"></i> Reload and come back here</button>'
                : '<b>No complaint has been saved for this visit yet.</b>'
                  + '<span>Medisoft opens the diagnosis form only for a visit that has at least one complaint. Add one in the Complaints step, then reload this page.</span>'
                  + '<button type="button" class="hz-btn hz-btn-sm" data-hz-dx="complaints">Go to Complaints</button>';
        };
        al.addEventListener('click', function (e) {
            var b = e.target.closest('[data-hz-dx]'); if (!b) return;
            if (b.dataset.hzDx === 'reload') return hzReloadTo('nav-diag-tab');
            var c = document.getElementById('nav-triage-tab'); if (c) c.click();
        });
        paint();
        var lbl = document.getElementById('plaintes-label');
        if (lbl && window.MutationObserver) new MutationObserver(paint).observe(lbl, { childList: true, subtree: true });
        var dxBtn = document.getElementById('nav-diag-tab');
        if (dxBtn) dxBtn.addEventListener('click', function () { setTimeout(paint, 0); });
    }

    function hzDiagPolish() {
        var pane = document.getElementById('nav-diag'); if (!pane || pane.querySelector('.hz-dx-done')) return;
        pane.classList.add('hz-dx-done');
        var cols = pane.querySelectorAll('.hz-diag-col'); if (cols.length < 2) return;
        var setup = function (col, sub, formId, searchId, pickId, boxId, fnName, nameOf, btnLabel, again) {
            var t = col.querySelector('.hz-diag-title');
            if (t && !again) t.insertAdjacentHTML('afterend', '<div class="hz-cs-sub">' + sub + '</div>');
            var form = document.getElementById(formId);
            // manage_consult.php prints <form id="orderDiagForm"> (and the secondary
            // diagnosis form) UNCONDITIONALLY -- only what is INSIDE it depends on
            // getClientPlaint(): the real form, or this alert. So `form` above is
            // truthy either way, and the old `if (form) {...} else { blocked }`
            // below never reached the blocked branch on this host page (it only
            // worked on a page whose form tag itself is conditional). Check for the
            // alert directly, before anything else, so a blocked column is caught
            // regardless of whether its <form> tag exists.
            var blocked = col.querySelector('.alert-danger');
            if (blocked) {
                blocked.classList.add('hz-dx-blocked');
                hzDxBlocked(blocked, function () { setup(col, sub, formId, searchId, pickId, boxId, fnName, nameOf, btnLabel, true); });   /* once the real form has been swapped in */
                return;
            }
            var pk = document.createElement('div'); pk.className = 'hz-cs-pick'; pk.id = pickId; pk.hidden = true;
            pk.innerHTML = '<span class="hz-cs-pick-l">Selected</span><b></b><span class="hz-cs-pick-p"></span>';
            if (form) {
                form.parentNode.insertBefore(pk, form);
                var inp = form.querySelector('#' + searchId); if (inp) inp.placeholder = 'Search by name (English or French) or code\u2026';
                // 2026-09-23: click-to-add, matching Laboratory exam / Consultation the
                // same day - the button is redundant once a click adds the diagnosis
                // itself, so it is hidden here rather than removed.
                var ok = form.querySelector('button[type=submit], button[type=" submit"]'); if (ok) { ok.innerHTML = '<i class="fas fa-plus"></i> ' + btnLabel; ok.hidden = true; }
                form.addEventListener('submit', function () { setTimeout(function () { pk.hidden = true; }, 300); });
            }
            if (typeof window[fnName] === 'function') {
                var orig = window[fnName];
                window[fnName] = function (x) {
                    orig(x); var n = nameOf(x); pk.querySelector('b').textContent = n[0]; pk.querySelector('.hz-cs-pick-p').textContent = n[1]; pk.hidden = false;
                    // fires the SAME submit event the (now-hidden) button always fired -
                    // manage_orders.js's existing submit handler for this form is untouched.
                    if (form && typeof jQuery !== 'undefined') jQuery(form).trigger('submit');
                };
            }
            var box = document.getElementById(boxId);
            if (box) {
                var fix = function () {
                    box.querySelectorAll('.suggestion-item').forEach(function (it) {
                        if (it.dataset.hz) return;
                        var m = it.textContent.match(/^\s*-\s*(\S+)\s*--:\s*(.+?)\s*$/); if (!m) return;
                        it.dataset.hz = '1';
                        var parts = m[2].split(' / ');
                        it.innerHTML = '<span class="hz-sg-code">' + m[1] + '</span><span class="hz-sg-name">' + parts[0] + (parts[1] && parts[1].trim().toLowerCase() !== parts[0].trim().toLowerCase() ? '<small>' + parts[1] + '</small>' : '') + '</span>';
                    });
                };
                new MutationObserver(fix).observe(box, { childList: true }); fix();
            }
            var od = col.querySelector('.hz-orders-title'); if (od) od.textContent = 'Recorded this visit';
        };
        setup(cols[0], 'The main condition treated today. Search the diagnosis list (English or French) and click it in the list \u2014 it is added right away, no extra click needed. Medication can only be prescribed once a principal diagnosis exists.',
              'orderDiagForm', 'searchDiag', 'hzDxPick1', 'searchResultsDiag', 'insertValueDiag',
              function (d) { return [d.english || d.french || '', (d.french && d.english && d.french.trim().toLowerCase() !== d.english.trim().toLowerCase() ? d.french + ' \u00b7 ' : '') + 'code ' + d.id]; }, 'Add diagnosis');
        setup(cols[1], 'Optional. A second condition found during the assessment, from the secondary list \u2014 click it in the list to add it right away.',
              'orderSecondDiagForm', 'searchSecondDiag', 'hzDxPick2', 'searchResultsSecondDiag', 'insertValueSecondDiag',
              function (d) { return [d.diagnostic || '', 'code ' + d.id]; }, 'Add secondary');
    }

    /* ------------------------------------------------------------------------
       Suggestions beside the laboratory result, on the Diagnosis step.

       READ-ONLY, and that is the whole design rather than a caveat on it.
       Festus, 12 Sep 2026: "it's just a section which shows some suggestions
       then the nurse will go and enter whatever he thinks, so the system is
       not responsible ... it's like aide memoire".

       So, rules that must survive any later edit of this block:
         - nothing here creates an input, a select, a checkbox or a "use this"
           control, and nothing here writes into the host's diagnosis form.
           A system that fills the box has made the choice, however easy it is
           to change afterwards -- the default IS the choice for a nurse seeing
           forty patients;
         - the only clickable things are the reference links, the retry link
           and the dismiss;
         - it renders into its own container and never observes that container,
           so it cannot repaint itself in a loop (12 Sep, the freeze);
         - it is built from api/lab_suggest.php, which serves only rules a
           clinician has approved. With every rule still draft it shows nothing
           at all, unless the page is opened with ?suggest=preview -- a review
           tool, stamped as one on every card.
    */
    var hzSgState = 'idle';        // idle | loading | done | error
    /* Whether draft rules are shown is decided by the SERVER, from review_mode in
       care/data/lab-suggestions.json -- not here. Two browser-side switches were
       tried first and both lost the setting between one patient and the next: a
       query string dies when the reviewer clicks a patient on the worklist, and
       localStorage came back empty in a new tab on this installation. The answer
       carries in every response as res.preview. ?suggest=preview remains only as
       an override for turning review mode on when the file has it off. */
    function hzSgPreview() {
        try { return /(^|[?&])suggest=preview(&|$)/.test(location.search); } catch (e) { return false; }
    }
    /* Open or shut. Nothing is stored: a browser store lost the review switch
       twice already, and how a panel was left on the last patient is not worth
       a second bug. The rule below decides it instead, on every visit. */
    function hzSgToggle(open) {
        var box = document.getElementById('hzSuggest');
        if (!box) return;
        var panel = box.querySelector('.hz-sg-panel'), btn = box.querySelector('.hz-sg-btn');
        if (!panel || !btn) return;
        if (open === undefined) open = panel.hidden;
        panel.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        btn.classList.toggle('is-open', open);
        var chev = btn.querySelector('.hz-sg-chev');
        if (chev) chev.className = 'fas fa-chevron-' + (open ? 'up' : 'down') + ' hz-sg-chev';
    }

    function hzSuggestStep() {
        var pane = document.getElementById('nav-diag');
        if (!pane || document.getElementById('hzSuggest')) return;
        var box = document.createElement('section');
        box.id = 'hzSuggest';
        box.className = 'hz-sg';
        box.hidden = true;
        box.innerHTML = '<div class="hz-sg-bar"></div><div class="hz-sg-panel" id="hzSgPanel" hidden></div>';
        var grid = pane.querySelector('.hz-diag-grid');
        if (grid) pane.insertBefore(box, grid); else pane.appendChild(box);

        box.addEventListener('click', function (e) {
            var a = e.target.closest('[data-hz-ref]');
            if (a) {
                e.preventDefault();
                if (a.dataset.hzOpens === 'tab') { window.open(a.href, '_blank', 'noopener'); return; }
                hzRefOpen(a.href, a.dataset.hzTitle || 'Reference');
                return;
            }
            if (e.target.closest('[data-hz-sg="toggle"]')) { e.preventDefault(); hzSgToggle(); return; }
            if (e.target.closest('[data-hz-sg="again"]')) { e.preventDefault(); hzSgState = 'idle'; hzSuggestLoad(); return; }
        });

        var load = function () { if (hzSgState === 'idle') hzSuggestLoad(); };
        var btn = document.getElementById('nav-diag-tab');
        if (btn) btn.addEventListener('click', function () { setTimeout(load, 0); });
        if (pane.classList.contains('active') || pane.classList.contains('show')) setTimeout(load, 0);
    }

    function hzSuggestLoad() {
        var box = document.getElementById('hzSuggest');
        if (!box) return;
        hzSgState = 'loading';
        var url = HZ.api + 'lab_suggest.php?client_id=' + encodeURIComponent(HZ.clientId)
                + '&date=' + encodeURIComponent(HZ.date) + '&service=' + encodeURIComponent(HZ.service)
                + (hzSgPreview() ? '&preview=1' : '');
        fetch(url, { credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error('http ' + r.status); return r.json(); })
            .then(function (res) {
                if (!res || res.status !== 'success') throw new Error((res && res.message) || 'unreadable answer');
                hzSgState = 'done';
                hzSuggestRender(res);
            })
            .catch(function (err) {
                /* A suggestion panel that fails must say so, not vanish: a nurse
                   who saw a prompt yesterday and none today should know whether
                   there is nothing to show or nothing was asked. */
                hzSgState = 'error';
                box.hidden = false;
                box.querySelector('.hz-sg-bar').innerHTML = hzSgBar({ fail: true });
                box.querySelector('.hz-sg-panel').innerHTML =
                    '<p class="hz-sg-fail">The protocol suggestions could not be loaded (' + hzEsc(String(err.message || err))
                    + '). Nothing about the visit is affected — enter the diagnosis as usual. '
                    + '<a href="#" data-hz-sg="again">Try again</a></p>';
                hzSgToggle(true);
            });
    }

    function hzSgCardKind(k) {
        return ({ avoid: 'Check before dispensing', check: 'Complete during this visit',
                  consider: 'Worth considering', refer: 'Consider referral', note: 'For information' })[k] || 'Note';
    }

    /* The bar is what the nurse sees first: one button, "Protocol suggestion",
       with the number of notes waiting behind it. Closed, it costs one line of
       the step; the diagnosis form keeps the screen. Nothing in the bar enters
       anything either -- it opens a panel of text and links, which is the whole
       feature. */
    function hzSgBar(o) {
        var esc = hzEsc;
        var n = o.count || 0;
        var cls = 'hz-sg-btn' + (o.fail ? ' is-fail' : (o.urgent ? ' is-urgent' : (n ? ' is-on' : ' is-quiet')));
        var side = o.fail ? '<span class="hz-sg-side is-fail">could not be loaded</span>'
                 : n ? '<span class="hz-sg-side">Reading only — you record whatever you judge</span>'
                     : '<span class="hz-sg-side is-quiet">' + esc(o.quiet || 'nothing for this visit') + '</span>';
        return '<button type="button" class="' + cls + '" data-hz-sg="toggle" aria-expanded="false" aria-controls="hzSgPanel">'
             + '<i class="fas fa-book"></i><span>Protocol suggestion</span>'
             + (n ? '<em class="hz-sg-n' + (o.urgent ? ' is-urgent' : '') + '">' + esc(String(n)) + '</em>' : '')
             + '<i class="fas fa-chevron-down hz-sg-chev"></i></button>' + side;
    }

    function hzSuggestRender(res) {
        var box = document.getElementById('hzSuggest'), esc = hzEsc;
        if (!box) return;
        var bar = box.querySelector('.hz-sg-bar'), panel = box.querySelector('.hz-sg-panel');
        var rules = res.rules || [];
        if (!rules.length) {
            /* In normal use an empty result means nothing: the section simply is
               not there, and the nurse sees the diagnosis form as they always
               have. In REVIEW mode the button stays, closed, and says so when
               opened -- a reviewer looking at a blank space cannot tell "no rule
               matched" from "the panel is broken", which is what happened the
               first three times this was tried on a live patient. */
            if (!res.preview) { box.hidden = true; panel.innerHTML = ''; bar.innerHTML = ''; return; }
            var n = res.results || 0, ex = res.exams || 0;
            box.hidden = false;
            bar.innerHTML = hzSgBar({ count: 0, quiet: 'no rule matched this visit' });
            panel.innerHTML = '<p class="hz-sg-empty">'
                + (ex === 0
                    ? 'No laboratory examination was ordered on this visit, so there is nothing for a rule to read.'
                    : esc(String(n)) + ' result' + (n === 1 ? '' : 's') + ' read from ' + esc(String(ex)) + ' examination'
                      + (ex === 1 ? '' : 's') + ', and none of the ' + esc(String(res.considered || 0))
                      + ' rule' + (res.considered === 1 ? '' : 's') + ' in the file applies to them. '
                      + 'Add <code>&amp;debug=1</code> to the address to see, rule by rule, why each one declined.')
                + '</p>';
            hzSgToggle(false);
            return;
        }

        var anyDraft = rules.some(function (r) { return !r.approved; });
        /* One exception to "closed until asked for": a safety prompt. An avoid
           rule fires on two facts already on the visit -- a medicine that needs
           re-checking against this result -- and putting that behind a click the
           nurse has no reason to make is the one case where the panel would cost
           something. Everything else waits to be opened. */
        var urgent = rules.some(function (r) { return r.severity === 'urgent'; });
        var h = '';
        if (anyDraft) {
            h += '<p class="hz-sg-draft-note"><b>Review mode is on for this installation.</b> The rules below have not been '
               + 'approved by a clinician yet and are shown so they can be checked in place. Everyone on this server sees them '
               + 'while <code>review_mode</code> is true in the rule file — set it to false before real clinics use this page.</p>';
        }
        h += '<div class="hz-sg-list">';
        rules.forEach(function (r) {
            h += '<article class="hz-sg-card sev-' + esc(r.severity) + ' kind-' + esc(r.kind) + (r.approved ? '' : ' is-draft') + '">'
               + '<header><span class="hz-sg-kind">' + esc(hzSgCardKind(r.kind)) + '</span>'
               + (r.approved ? '' : '<span class="hz-sg-stamp">DRAFT — not approved</span>')
               + '<b>' + esc(r.title) + '</b></header>';
            h += '<p class="hz-sg-from"><span>' + esc(r.exam) + '</span>' + (r.result ? '<em>' + esc(r.result) + '</em>' : '') + '</p>';
            if (r.detail) h += '<p class="hz-sg-detail">' + esc(r.detail) + '</p>';
            if (r.suggests && r.suggests.length) {
                h += '<p class="hz-sg-line"><span class="hz-sg-lbl">Diagnoses to think about</span>'
                   + r.suggests.map(function (s) { return '<span class="hz-sg-dx">' + esc(s.label) + '</span>'; }).join('')
                   + '</p>';
            }
            if (r.treatment && r.treatment.length) {
                h += '<div class="hz-sg-tx"><span class="hz-sg-lbl">In stock here</span>'
                   + r.treatment.map(function (t) {
                        return '<div class="hz-sg-txi"><b>' + esc(t.label) + '</b><span>' + esc(t.dose_text) + '</span>'
                             + (t.not_if && t.not_if.length ? '<em>Caution: ' + esc(t.not_if.join(', ')) + '</em>' : '') + '</div>';
                     }).join('')
                   + '</div>';
            }
            if (r.references && r.references.length) {
                h += '<p class="hz-sg-refs"><span class="hz-sg-lbl">Read it yourself</span>'
                   + r.references.map(function (f) {
                        var href = f.doc ? (HZ.api + 'ref_open.php?doc=' + encodeURIComponent(f.doc)) : (f.url || '');
                        if (!href) return '';
                        var miss = f.installed === false;
                        return '<a href="' + esc(href) + '" data-hz-ref="1" data-hz-opens="' + esc(f.opens || 'modal')
                             + '" data-hz-title="' + esc(f.title + (f.page ? ' — ' + f.page : '')) + '"'
                             + (miss ? ' class="is-missing" title="This document is not installed on this server yet"' : '')
                             + '><i class="fas fa-file-alt"></i>' + esc(f.title)
                             + (f.page ? '<small>' + esc(f.page) + '</small>' : '')
                             + (miss ? '<em>not installed</em>' : '') + '</a>';
                     }).join('')
                   + '</p>';
            }
            h += '<footer class="hz-sg-src">' + (r.source ? 'Source: ' + esc(r.source) : 'Source not recorded') + '</footer>';
            h += '</article>';
        });
        h += '</div>';
        if (res.unknown && res.unknown.length) {
            h += '<p class="hz-sg-unknown">Not recorded on this visit: ' + esc(res.unknown.join(', '))
               + '. Rules that need those were not applied — unknown is not treated as a no.</p>';
        }
        bar.innerHTML = hzSgBar({ count: rules.length, urgent: urgent });
        panel.innerHTML = h;
        box.hidden = false;
        /* 19 Nov 2026: the panel is never opened by itself, not even for an urgent rule: the red button and its count stay
           as the reminder, and the diagnosis search below is what the user lands on (it was pushed off screen). */
        hzSgToggle(false);
    }

    /* 19 Nov 2026: opening the Diagnosis step puts the cursor in the principal-diagnosis search (#searchDiag) so the user can
       type at once; the protocol suggestion above stays closed until asked for. */
    document.addEventListener('shown.bs.tab', function (e) {
        if (!e.target || e.target.id !== 'nav-diag-tab') return;
        setTimeout(function () {
            var q = document.getElementById('searchDiag');
            if (q && !q.disabled && !q.readOnly && q.offsetParent) { try { q.focus({ preventScroll: false }); } catch (err) { q.focus(); } }
        }, 150);
    });

    /* The reference modal: opens the document over the consultation so the
       visit is never navigated away from. Its own Escape handler runs in the
       capture phase, otherwise Escape would close the whole care modal behind
       it and lose what is half-entered. */
    function hzRefOpen(href, title) {
        var m = document.getElementById('hzRefModal');
        if (!m) {
            m = document.createElement('div');
            m.id = 'hzRefModal';
            m.className = 'hz-ref-wrap';
            m.innerHTML = '<div class="hz-ref-box" role="dialog" aria-modal="true" aria-labelledby="hzRefTitle">'
                        + '<div class="hz-ref-bar"><b id="hzRefTitle"></b>'
                        + '<a class="hz-ref-tab" target="_blank" rel="noopener">Open in a new tab</a>'
                        + '<button type="button" class="hz-ref-x" aria-label="Close">&times;</button></div>'
                        + '<iframe title="Reference document" referrerpolicy="no-referrer"></iframe></div>';
            document.body.appendChild(m);
            m.addEventListener('click', function (e) {
                if (e.target === m || e.target.closest('.hz-ref-x')) hzRefClose();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') return;
                var el = document.getElementById('hzRefModal');
                if (!el || el.hidden) return;
                e.stopPropagation();          // the care modal behind must stay open
                hzRefClose();
            }, true);
        }
        m.querySelector('#hzRefTitle').textContent = title || 'Reference';
        m.querySelector('.hz-ref-tab').href = href;
        m.querySelector('iframe').src = href;
        m.hidden = false;
        document.body.classList.add('hz-ref-open');
        var x = m.querySelector('.hz-ref-x'); if (x) x.focus();
    }
    function hzRefClose() {
        var m = document.getElementById('hzRefModal');
        if (!m) return;
        m.querySelector('iframe').src = 'about:blank';   // stop a big PDF downloading in the background
        m.hidden = true;
        document.body.classList.remove('hz-ref-open');
    }

    function hzGuardOrderForm(form, cfg) {
        if (!form || form.__hzGuard) return; form.__hzGuard = true;
        var ok = form.querySelector('button[type=submit]');
        var msg = document.createElement('div'); msg.className = 'hz-rx-guard'; msg.hidden = true; form.appendChild(msg);
        var say = function (t) { msg.textContent = t || ''; msg.hidden = !t; };
        [cfg.search, cfg.qty].forEach(function (el) { el.addEventListener('input', function () { say(''); }); });   
        var clearPick = function () { form.__hzPicked = null; (cfg.hidden || []).forEach(function (id) { var el = document.getElementById(id); if (el) el.value = ''; }); };
        form.addEventListener('submit', function (e) {
            if (form.__hzBusy) { e.preventDefault(); e.stopImmediatePropagation(); return; }
            var idEl = document.getElementById(cfg.idField), id = idEl ? idEl.value : '';
            var noPick = !id || !form.__hzPicked || cfg.search.value.trim() !== form.__hzPicked;
            var q = parseFloat(cfg.qty.value);
            var problem = noPick ? 'Pick the ' + cfg.noun + ' from the list first.' : !(q > 0) ? 'Enter the quantity.' : (cfg.extra ? cfg.extra() : null);
            if (problem) { e.preventDefault(); e.stopImmediatePropagation(); say(problem); (noPick ? cfg.search : cfg.qty).focus(); return; }
            say(''); if (cfg.beforeSend) cfg.beforeSend();
            form.__hzBusy = true; if (ok) ok.disabled = true;
            var t0 = Date.now(), iv = setInterval(function () {
                var reset = cfg.search.value === '';                 
                var failed = cfg.failed ? cfg.failed() : false;
                var late = Date.now() - t0 > 10000;
                if (!reset && !failed && !late) return;
                clearInterval(iv); form.__hzBusy = false; if (ok) ok.disabled = false;
                if (reset) clearPick();
                else if (late) say('The server did not confirm this line. Check the list below before adding it again.');
            }, 150);
        }, true);
        form.__hzClearPick = clearPick;
    }
    function hzMedPolish() {
        var pane = document.getElementById('nav-med'); var form = document.getElementById('orderDrugForm');
        if (!pane || !form || pane.querySelector('.hz-rx')) return;
        var card = document.createElement('div'); card.className = 'hz-rx';
        card.innerHTML = '<div class="hz-cs-head"><div><div class="hz-cs-title">Prescription</div>' +
            '<div class="hz-cs-sub">Search the medicine, enter quantity, posology and duration, then <b>Prescribe &amp; bill</b>. Stock is decremented and the line is billed at once. A principal diagnosis must exist first.</div></div>' +
            '<span class="hz-badge hz-badge-info">Prices are flat (not insurance-dependent)</span></div>' +
            '<div class="hz-cs-pick" id="hzRxPick" hidden><span class="hz-cs-pick-l">Selected</span><b></b><span class="hz-cs-pick-p"></span><span class="hz-rx-stock" id="hzRxStock"></span></div>';
        pane.insertBefore(card, form); card.appendChild(form);
        var flex = form.querySelector('.d-flex'); if (!flex) return;
        var search = form.querySelector('#searchDrugs'), qty = form.querySelector('#quantity'),
            poso = form.querySelector('input[name="posologie"]'), dur = form.querySelector('input[name="duration"]'),
            ok = form.querySelector('button[type=submit]');
        var grid = document.createElement('div'); grid.className = 'hz-rx-grid';
        var field = function (label, el, cls) { var d = document.createElement('div'); d.className = 'hz-rx-f ' + (cls || ''); d.innerHTML = '<label>' + label + '</label>'; d.appendChild(el); return d; };
        grid.appendChild(field('Medicine', search, 'hz-rx-search'));
        grid.appendChild(field('Quantity', qty, ''));
        grid.appendChild(field('Posology <small>e.g. 1-0-1</small>', poso, ''));
        grid.appendChild(field('Duration <small>days</small>', dur, ''));
        var tot = document.createElement('div'); tot.className = 'hz-rx-total'; tot.innerHTML = '<label>Line total</label><b id="hzRxTotal">\u2013</b>';
        grid.appendChild(tot);
        var act = document.createElement('div'); act.className = 'hz-rx-f hz-rx-act'; act.innerHTML = '<label>&nbsp;</label>'; act.appendChild(ok); grid.appendChild(act);
        flex.parentNode.insertBefore(grid, flex); flex.remove();
        // suggestions box follows the search field
        var box = form.querySelector('#searchResultsDrugs'); if (box) { grid.querySelector('.hz-rx-search').appendChild(box); box.classList.add('suggestions-box'); box.className = box.className.replace(/\bcol-\d+\b|\bml-\d+\b/g, '').trim(); }   /* 2026-10-11: drop the stray Bootstrap grid classes so the list can use the field's full width */
        search.placeholder = 'Search medicine\u2026'; qty.placeholder = '0'; poso.placeholder = '1-0-1'; dur.placeholder = '5';
        ok.innerHTML = '<i class="fas fa-notes-medical"></i> Prescribe &amp; bill';
        var total = function () { var q = parseFloat(qty.value), p = parseFloat(form.querySelector('#pricedrug').value); var el = document.getElementById('hzRxTotal'); el.textContent = (q > 0 && p >= 0) ? hzFr(q * p) + ' Frw' : '\u2013'; };
        qty.addEventListener('input', total);
        if (typeof window.insertValueDrug === 'function') {
            var orig = window.insertValueDrug;
            window.insertValueDrug = function (d) {
                orig(d);
                form.__hzPicked = d.description;
                var pk = document.getElementById('hzRxPick'); pk.querySelector('b').textContent = d.description;
                pk.querySelector('.hz-cs-pick-p').textContent = hzFr(d.unit_price) + ' Frw / unit';
                var st = document.getElementById('hzRxStock'); var q = parseInt(d.qtty || 0, 10);
                st.textContent = q > 0 ? 'Stock: ' + q : 'Stock out'; st.className = 'hz-rx-stock ' + (q > 0 ? (q < 20 ? 'is-low' : 'is-ok') : 'is-out');
                pk.hidden = false; total(); qty.focus();
            };
        }
        form.addEventListener('submit', function () { setTimeout(function () { document.getElementById('hzRxPick').hidden = true; document.getElementById('hzRxTotal').textContent = '\u2013'; }, 300); });
        // suggestion rows: "name - 2.88 FRW" -> name + price pill
        if (box) {
            var fix = function () {
                box.querySelectorAll('.list-group-item').forEach(function (it) {
                    if (it.dataset.hz) return; var m = it.textContent.match(/^(.*?)\s*-\s*([\d.,]+)\s*FRW\s*$/); if (!m) return;
                    it.dataset.hz = '1'; it.innerHTML = '<span class="hz-sg-name">' + m[1] + '</span><span class="hz-sg-price">' + hzFr(m[2]) + ' Frw</span>';
                });
            };
            new MutationObserver(fix).observe(box, { childList: true }); fix();
        }
        var od = pane.querySelector('.hz-orders-title'); if (od) od.textContent = 'Prescribed this visit';
        hzGuardOrderForm(form, { search: search, qty: qty, idField: 'drug_id', noun: 'medicine',
            hidden: ['drug_id', 'pricedrug', 'qtty', 'insured_drug'],
            extra: function () { return !poso.value.trim() ? 'Choose the posology.' : !(parseFloat(dur.value) > 0) ? 'Enter the duration.' : null; },
            beforeSend: function () { var m = document.getElementById('drugOrderMessage'); if (m) m.textContent = ''; },
            failed: function () { var m = document.getElementById('drugOrderMessage'); return !!(m && m.textContent.trim() && m.classList.contains('text-danger')); } });

        /* ---- UX helpers ---- */
        [search, qty, poso, dur].forEach(function (el) { el.className = el.className.replace(/\bcol-\d+\b|\bmx-2\b/g, '').trim(); });
        var sel = document.createElement('select'); sel.className = 'form-control hz-rx-posel'; sel.id = 'hzRxPosoSel';
        var schemes = [['', 'Choose\u2026'], ['1-0-0', '1-0-0 \u00b7 once, morning'], ['0-0-1', '0-0-1 \u00b7 once, evening'], ['1-0-1', '1-0-1 \u00b7 twice a day'],
                       ['1-1-1', '1-1-1 \u00b7 three times a day'], ['1-1-1-1', '1-1-1-1 \u00b7 four times a day'], ['2-0-2', '2-0-2 \u00b7 two, twice a day'],
                       ['2-2-2', '2-2-2 \u00b7 two, three times a day'], ['0.5-0-0.5', '\u00bd-0-\u00bd \u00b7 half, twice a day'], ['0.5-0.5-0.5', '\u00bd-\u00bd-\u00bd \u00b7 half, three times'],
                       ['__custom', 'Custom\u2026']];
        schemes.forEach(function (o) { var op = document.createElement('option'); op.value = o[0]; op.textContent = o[1]; sel.appendChild(op); });
        /* 2026-10-11: what is SAVED (and so shown in "Prescribed this visit", on prescriptions and in reports) is the
           whole line the nurse picked -- "2-0-2 \u00b7 two, twice a day" -- not just "2-0-2". Wording is kept free of
           extra digits (perDay() below adds up every number in this field) and within the 30 characters
           posologies.posologie allows (db/migrations/2026_10_11_posologie_text.sql widens it to 100 as well). */
        var posoText = { '1-0-0': 'once, morning', '0-0-1': 'once, evening', '1-0-1': 'twice a day', '1-1-1': 'three times a day',
                         '1-1-1-1': 'four times a day', '2-0-2': 'two, twice a day', '2-2-2': 'two, three times a day',
                         '0.5-0-0.5': 'half, twice a day', '0.5-0.5-0.5': 'half, thrice' };
        var posoFull = function (v) { return posoText[v] ? v + ' \u00b7 ' + posoText[v] : v; };
        poso.parentNode.insertBefore(sel, poso); poso.hidden = true; poso.placeholder = 'e.g. 5ml-0-5ml';
        sel.addEventListener('change', function () {
            if (sel.value === '__custom') { poso.hidden = false; poso.value = ''; poso.focus(); }
            else { poso.hidden = true; poso.value = posoFull(sel.value); poso.dispatchEvent(new Event('input', { bubbles: true })); if (sel.value) (qty.value ? dur : qty).focus(); }
            recompute('poso');
        });
        var perDay = function () { return (poso.value.match(/\d+(?:\.\d+)?/g) || []).reduce(function (a, b) { return a + parseFloat(b); }, 0); };
        var typed = { qty: false, dur: false };
        var hint = document.createElement('div'); hint.className = 'hz-rx-auto'; hint.id = 'hzRxAuto';
        grid.parentNode.insertBefore(hint, grid.nextSibling);
        function recompute(src) {
            var per = perDay(), q = parseFloat(qty.value), d = parseFloat(dur.value);
            if (!(per > 0)) { hint.textContent = ''; return; }
            if (src === 'qty' || (src !== 'dur' && typed.qty && !typed.dur)) {
                if (q > 0) { dur.value = Math.ceil(q / per); hint.innerHTML = 'Duration <b>' + dur.value + ' day' + (dur.value > 1 ? 's' : '') + '</b> = ' + q + ' \u00f7 ' + per + ' per day'; }
            } else if (src === 'dur' || typed.dur) {
                if (d > 0) { qty.value = Math.ceil(per * d); silent = true; qty.dispatchEvent(new Event('input', { bubbles: true })); silent = false; hint.innerHTML = 'Quantity <b>' + qty.value + '</b> = ' + per + ' per day \u00d7 ' + d + ' days'; }
            } else if (q > 0) { dur.value = Math.ceil(q / per); hint.innerHTML = 'Duration <b>' + dur.value + '</b> = ' + q + ' \u00f7 ' + per + ' per day'; }
            else if (d > 0) { qty.value = Math.ceil(per * d); silent = true; qty.dispatchEvent(new Event('input', { bubbles: true })); silent = false; hint.innerHTML = 'Quantity <b>' + qty.value + '</b> = ' + per + ' \u00d7 ' + d; }
            else hint.textContent = per + ' unit' + (per > 1 ? 's' : '') + ' per day. Enter quantity or duration';
        }
        var silent = false;   /* set while this code writes into the fields itself */
        qty.addEventListener('input', function () { if (silent) return; typed.qty = true; typed.dur = false; recompute('qty'); });
        dur.addEventListener('input', function () { if (silent) return; typed.dur = true; typed.qty = false; recompute('dur'); });
        poso.addEventListener('input', function () { recompute('poso'); });
        search.addEventListener('keydown', function (e) { if (e.key === 'Enter') { var f = box && box.querySelector('.list-group-item'); if (f && box.style.display !== 'none') { e.preventDefault(); f.click(); } } });
        var gate = document.createElement('div'); gate.className = 'hz-rx-gate'; gate.hidden = true;
        /* When the diagnosis form itself is locked (see hzDxBlocked below) this step
           looks broken for a reason that has nothing to do with the medicine: say so
           here too, rather than sending the nurse to a step that is also blocked. */
        gate.innerHTML = hzDxLocked()
            ? '<i class="fas fa-exclamation-triangle"></i> <b>The diagnosis form is locked until this page is reloaded.</b> Medisoft refuses a prescription without a principal diagnosis, so this step stays shut until then. <button type="button" class="hz-btn hz-btn-sm hz-btn-primary" id="hzRxGoDx"><i class="fas fa-sync"></i> Reload the page</button>'
            : '<i class="fas fa-exclamation-triangle"></i> <b>No principal diagnosis recorded yet.</b> Medisoft will refuse the prescription until one is added. <button type="button" class="hz-btn hz-btn-sm" id="hzRxGoDx">Go to Diagnosis</button>';
        card.insertBefore(gate, form);
        document.getElementById('hzRxGoDx').addEventListener('click', function () {
            if (hzDxLocked()) return hzReloadTo('nav-diag-tab');
            var b = document.getElementById('nav-diag-tab'); if (b) b.click();
        });
        var dxList = document.getElementById('diag-data');
        var checkGate = function () { gate.hidden = !!(dxList && dxList.children.length); };
        if (dxList) { new MutationObserver(checkGate).observe(dxList, { childList: true }); }
        checkGate(); setTimeout(checkGate, 1500); setTimeout(checkGate, 4000);
        /* 2026-10-11: the diagnosis form was just opened in place (see hzDxBlocked), so this
           step is no longer "locked until reload" -- it only needs a principal diagnosis. */
        document.addEventListener('hz:dx-unlocked', function () {
            gate.innerHTML = '<i class="fas fa-exclamation-triangle"></i> <b>No principal diagnosis recorded yet.</b> Medisoft will refuse the prescription until one is added. <button type="button" class="hz-btn hz-btn-sm" id="hzRxGoDx2">Go to Diagnosis</button>';
            var go = document.getElementById('hzRxGoDx2');
            if (go) go.addEventListener('click', function () { var b = document.getElementById('nav-diag-tab'); if (b) b.click(); });
            checkGate();
        });
        form.addEventListener('submit', function () { setTimeout(function () { typed.qty = typed.dur = false; sel.value = ''; poso.hidden = true; document.getElementById('hzRxAuto').textContent = ''; search.focus(); }, 600); });
    }
    
    function hzConsumPolish() {
        var pane = document.getElementById('nav-consum'); var form = document.getElementById('orderConsumForm');
        if (!pane || !form || pane.querySelector('.hz-rx')) return;
        var card = document.createElement('div'); card.className = 'hz-rx hz-cn';
        card.innerHTML = '<div class="hz-cs-head"><div><div class="hz-cs-title">Consumables &amp; supplies</div>' +
            '<div class="hz-cs-sub">Fiche, gloves, syringes, dressings\u2026 Search the item, set the quantity, then <b>Add &amp; bill</b>. Stock is decremented and the line billed at once; adding the same item again on this visit creates a second line.</div></div>' +
            '<span class="hz-badge hz-badge-info">Flat prices (not insurance-dependent)</span></div>' +
            '<div class="hz-cs-pick" id="hzCnPick" hidden><span class="hz-cs-pick-l">Selected</span><b></b><span class="hz-cs-pick-p"></span><span class="hz-rx-stock" id="hzCnStock"></span></div>';
        pane.insertBefore(card, form); card.appendChild(form);
        var flex = form.querySelector('.d-flex'); if (!flex) return;
        var search = form.querySelector('#searchConsum'), qty = form.querySelector('#quantityConsum'), ok = form.querySelector('button[type=submit]');
        [search, qty].forEach(function (el) { el.className = el.className.replace(/\bcol-\d+\b|\bmx-2\b/g, '').trim(); });
        var grid = document.createElement('div'); grid.className = 'hz-rx-grid hz-cn-grid';
        var field = function (label, el, cls) { var d = document.createElement('div'); d.className = 'hz-rx-f ' + (cls || ''); d.innerHTML = '<label>' + label + '</label>'; d.appendChild(el); return d; };
        grid.appendChild(field('Item', search, 'hz-rx-search'));
        grid.appendChild(field('Quantity', qty, ''));
        var quick = document.createElement('div'); quick.className = 'hz-rx-f hz-cn-quick'; quick.innerHTML = '<label>Quick</label><div class="hz-cn-chips">' + [1, 2, 5, 10].map(function (n) { return '<button type="button" class="hz-chip" data-q="' + n + '">' + n + '</button>'; }).join('') + '</div>';
        grid.appendChild(quick);
        var tot = document.createElement('div'); tot.className = 'hz-rx-total'; tot.innerHTML = '<label>Line total</label><b id="hzCnTotal">\u2013</b>'; grid.appendChild(tot);
        var act = document.createElement('div'); act.className = 'hz-rx-f hz-rx-act'; act.innerHTML = '<label>&nbsp;</label>'; act.appendChild(ok); grid.appendChild(act);
        flex.parentNode.insertBefore(grid, flex); flex.remove();
        var box = form.querySelector('#searchResultsConsum'); if (box) { grid.querySelector('.hz-rx-search').appendChild(box); }
        search.placeholder = 'Search consumable\u2026'; qty.placeholder = '0'; qty.min = 1;
        ok.innerHTML = '<i class="fas fa-plus"></i> Add &amp; bill';
        var total = function () { var q = parseFloat(qty.value), p = parseFloat(form.querySelector('#priceConsum').value); document.getElementById('hzCnTotal').textContent = (q > 0 && p >= 0) ? hzFr(q * p) + ' Frw' : '\u2013'; };
        qty.addEventListener('input', total);
        quick.addEventListener('click', function (e) { var b = e.target.closest('.hz-chip'); if (!b) return; qty.value = b.dataset.q; qty.dispatchEvent(new Event('input', { bubbles: true })); if (typeof checkQuantityConsum === 'function') checkQuantityConsum(); ok.focus(); });
        if (typeof window.insertValueConsum === 'function') {
            var orig = window.insertValueConsum;
            window.insertValueConsum = function (c) {
                orig(c);
                form.__hzPicked = c.name_consommable;
                var pk = document.getElementById('hzCnPick'); pk.querySelector('b').textContent = c.name_consommable;
                pk.querySelector('.hz-cs-pick-p').textContent = hzFr(c.unit_price) + ' Frw / unit';
                var st = document.getElementById('hzCnStock'); var q = parseInt(c.qtty || 0, 10);
                st.textContent = q > 0 ? 'Stock: ' + q : 'Stock out'; st.className = 'hz-rx-stock ' + (q > 0 ? (q < 20 ? 'is-low' : 'is-ok') : 'is-out');
                pk.hidden = false; if (!qty.value) qty.value = 1; qty.dispatchEvent(new Event('input', { bubbles: true })); total(); qty.focus(); qty.select();
            };
        }
        search.addEventListener('keydown', function (e) { if (e.key === 'Enter') { var f = box && box.querySelector('.list-group-item'); if (f && box.style.display !== 'none') { e.preventDefault(); f.click(); } } });
        form.addEventListener('submit', function () { setTimeout(function () { document.getElementById('hzCnPick').hidden = true; document.getElementById('hzCnTotal').textContent = '\u2013'; search.focus(); }, 600); });
        if (box) {
            var fix = function () {
                box.querySelectorAll('.list-group-item').forEach(function (it) {
                    if (it.dataset.hz) return; var m = it.textContent.match(/^\s*-\s*([\d.,]+)\s*FRW\s*-->\s*(.+)$/); if (!m) return;
                    it.dataset.hz = '1'; it.innerHTML = '<span class="hz-sg-name">' + m[2] + '</span><span class="hz-sg-price">' + hzFr(m[1]) + ' Frw</span>';
                });
            };
            new MutationObserver(fix).observe(box, { childList: true }); fix();
        }
        var od = pane.querySelector('.hz-orders-title'); if (od) od.textContent = 'Supplies billed this visit';
        hzGuardOrderForm(form, { search: search, qty: qty, idField: 'consum_id', noun: 'consumable',
            hidden: ['consum_id', 'priceConsum', 'qttyConsum', 'insured-consum'],
            failed: function () { var f = document.getElementById('qtyconsum-feedback'); return !!(f && f.querySelector('.alert-danger, .alert-warning')); } });
    }
    
    function hzActsPolish() {
        var pane = document.getElementById('nav-act-med'); var form = document.getElementById('orderActForm');
        if (!pane || !form || pane.querySelector('.hz-rx')) return;
        var card = document.createElement('div'); card.className = 'hz-rx hz-ac';
        card.innerHTML = '<div class="hz-cs-head"><div><div class="hz-cs-title">Medical &amp; nursing acts</div>' +
            '<div class="hz-cs-sub">Injections, dressings, nebulisation, minor procedures\u2026 Search the act, set how many times it was done, then <b>Add &amp; bill</b>. Adding the same act again on this visit updates its quantity instead of creating a second line.</div></div>' +
            '<span class="hz-badge hz-badge-info">Tariff: ' + hzEsc(HZ.insurance) + '</span></div>' +
            '<div class="hz-cs-pick" id="hzAcPick" hidden><span class="hz-cs-pick-l">Selected</span><b></b><span class="hz-cs-pick-p"></span></div>';
        pane.insertBefore(card, form); card.appendChild(form);
        var flex = form.querySelector('.d-flex'); if (!flex) return;
        var search = form.querySelector('#searchActs'), qty = form.querySelector('input[name="quantity"]'), ok = form.querySelector('button[type=submit]');
        [search, qty].forEach(function (el) { el.className = el.className.replace(/\bcol-\d+\b|\bmx-2\b/g, '').trim(); });
        var grid = document.createElement('div'); grid.className = 'hz-rx-grid hz-cn-grid';
        var field = function (label, el, cls) { var d = document.createElement('div'); d.className = 'hz-rx-f ' + (cls || ''); d.innerHTML = '<label>' + label + '</label>'; d.appendChild(el); return d; };
        grid.appendChild(field('Act', search, 'hz-rx-search'));
        grid.appendChild(field('Times done', qty, ''));
        var quick = document.createElement('div'); quick.className = 'hz-rx-f hz-cn-quick'; quick.innerHTML = '<label>Quick</label><div class="hz-cn-chips">' + [1, 2, 3].map(function (n) { return '<button type="button" class="hz-chip" data-q="' + n + '">' + n + '</button>'; }).join('') + '</div>';
        grid.appendChild(quick);
        var tot = document.createElement('div'); tot.className = 'hz-rx-total'; tot.innerHTML = '<label>Line total</label><b id="hzAcTotal">\u2013</b>'; grid.appendChild(tot);
        var act = document.createElement('div'); act.className = 'hz-rx-f hz-rx-act'; act.innerHTML = '<label>&nbsp;</label>'; act.appendChild(ok); grid.appendChild(act);
        flex.parentNode.insertBefore(grid, flex); flex.remove();
        var box = form.querySelector('#searchResultsActs'); if (box) { grid.querySelector('.hz-rx-search').appendChild(box); }
        search.placeholder = 'Search act\u2026 (e.g. injection, pansement)'; qty.placeholder = '1'; qty.min = 1;
        ok.innerHTML = '<i class="fas fa-plus"></i> Add &amp; bill';
        var total = function () { var q = parseFloat(qty.value), p = parseFloat(form.querySelector('#priceActs').value); document.getElementById('hzAcTotal').textContent = (q > 0 && p >= 0) ? hzFr(q * p) + ' Frw' : '\u2013'; };
        qty.addEventListener('input', total);
        quick.addEventListener('click', function (e) { var b = e.target.closest('.hz-chip'); if (!b) return; qty.value = b.dataset.q; total(); ok.focus(); });
        if (typeof window.insertValueActs === 'function') {
            var orig = window.insertValueActs;
            window.insertValueActs = function (a) {
                orig(a);
                form.__hzPicked = a.act;
                var pk = document.getElementById('hzAcPick'); pk.querySelector('b').textContent = a.act;
                pk.querySelector('.hz-cs-pick-p').textContent = hzFr(a.price) + ' Frw / act' + (String(a.insured) === '1' ? ' \u00b7 insured' : ' \u00b7 not insured');
                pk.hidden = false; if (!qty.value) qty.value = 1; total(); qty.focus(); qty.select();
            };
        }
        search.addEventListener('keydown', function (e) { if (e.key === 'Enter') { var f = box && box.querySelector('.list-group-item'); if (f && box.style.display !== 'none') { e.preventDefault(); f.click(); } } });
        form.addEventListener('submit', function () { setTimeout(function () { document.getElementById('hzAcPick').hidden = true; document.getElementById('hzAcTotal').textContent = '\u2013'; search.focus(); }, 600); });
        if (box) {
            var fix = function () {
                box.querySelectorAll('.list-group-item').forEach(function (it) {
                    if (it.dataset.hz) return; var m = it.textContent.match(/^\s*-\s*([\d.,]+)\s*FRW\s*-->\s*(.+)$/); if (!m) return;
                    it.dataset.hz = '1'; it.innerHTML = '<span class="hz-sg-name">' + m[2] + '</span><span class="hz-sg-price">' + hzFr(m[1]) + ' Frw</span>';
                });
            };
            new MutationObserver(fix).observe(box, { childList: true }); fix();
        }
        var od = pane.querySelector('.hz-orders-title'); if (od) od.textContent = 'Acts billed this visit';
        hzGuardOrderForm(form, { search: search, qty: qty, idField: 'act_med_id', noun: 'act',
            hidden: ['act_med_id', 'priceActs', 'insured_acts'] });
    }
    
    function hzHospPolish() {
        var pane = document.getElementById('nav-hospital'); var form = document.getElementById('orderHospForm');
        if (!pane || !form || pane.querySelector('.hz-rx')) return;
        var card = document.createElement('div'); card.className = 'hz-rx hz-hp';
        card.innerHTML = '<div class="hz-cs-head"><div><div class="hz-cs-title">Hospitalisation</div>' +
            '<div class="hz-cs-sub">Admit the patient: choose the ward / bed type, set entry and exit dates, then <b>Admit &amp; bill</b>. Medisoft bills one unit per night between the two dates (minimum 1). Change the exit date later by adding the same type again - the line is updated, not duplicated.</div></div>' +
            '<span class="hz-badge hz-badge-info">Tariff: ' + hzEsc(HZ.insurance) + '</span></div>' +
            '<div class="hz-cs-pick" id="hzHpPick" hidden><span class="hz-cs-pick-l">Selected</span><b></b><span class="hz-cs-pick-p"></span></div>';
        pane.insertBefore(card, form); card.appendChild(form);
        var flex = form.querySelector('.d-flex'); if (!flex) return;
        var search = form.querySelector('#searchHosp'), entry = form.querySelector('input[name="entry_date"]'), exit = form.querySelector('input[name="exit_date"]'), ok = form.querySelector('button[type=submit]');
        var grid = document.createElement('div'); grid.className = 'hz-rx-grid hz-hp-grid';
        var field = function (label, el, cls) { var d = document.createElement('div'); d.className = 'hz-rx-f ' + (cls || ''); d.innerHTML = '<label>' + label + '</label>'; d.appendChild(el); return d; };
        grid.appendChild(field('Ward / bed type', search, 'hz-rx-search'));
        grid.appendChild(field('Entry', entry, ''));
        grid.appendChild(field('Exit', exit, ''));
        var nights = document.createElement('div'); nights.className = 'hz-rx-total'; nights.innerHTML = '<label>Nights</label><b id="hzHpNights">\u2013</b>'; grid.appendChild(nights);
        var tot = document.createElement('div'); tot.className = 'hz-rx-total'; tot.innerHTML = '<label>Line total</label><b id="hzHpTotal">\u2013</b>'; grid.appendChild(tot);
        var act = document.createElement('div'); act.className = 'hz-rx-f hz-rx-act'; act.innerHTML = '<label>&nbsp;</label>'; act.appendChild(ok); grid.appendChild(act);
        flex.parentNode.insertBefore(grid, flex); flex.remove();
        var box = form.querySelector('#searchResultsHosp'); if (box) { grid.querySelector('.hz-rx-search').appendChild(box); }
        search.placeholder = 'Search ward / bed type\u2026'; ok.innerHTML = '<i class="fas fa-procedures"></i> Admit &amp; bill';
        // quick stay chips: +1 / +2 / +3 / +7 nights from the entry date
        var quick = document.createElement('div'); quick.className = 'hz-rx-chips hz-hp-chips';
        quick.innerHTML = '<span>Stay:</span>' + [1, 2, 3, 5, 7].map(function (n) { return '<button type="button" class="hz-chip" data-n="' + n + '">' + n + ' night' + (n > 1 ? 's' : '') + '</button>'; }).join('') + '<span class="hz-rx-auto" id="hzHpHint"></span>';
        grid.parentNode.insertBefore(quick, grid.nextSibling);
        var calc = function () {
            var a = entry.value ? new Date(entry.value) : null, b = exit.value ? new Date(exit.value) : null;
            var n = (a && b) ? Math.max(1, Math.round((b - a) / 86400000)) : null;
            var p = parseFloat(form.querySelector('#priceHosp').value);
            document.getElementById('hzHpNights').textContent = n === null ? '\u2013' : n;
            document.getElementById('hzHpTotal').textContent = (n !== null && p >= 0) ? hzFr(n * p) + ' Frw' : '\u2013';
            var h = document.getElementById('hzHpHint');
            if (a && b && b < a) { h.innerHTML = '<span class="hz-vb hz-vb-bad" style="min-width:auto">Exit is before entry</span>'; ok.disabled = true; }
            else { ok.disabled = false; h.textContent = (a && b && b.getTime() === a.getTime()) ? 'Same-day stay is billed as 1 night' : ''; }
        };
        entry.addEventListener('input', calc); exit.addEventListener('input', calc); entry.addEventListener('change', calc); exit.addEventListener('change', calc);
        quick.addEventListener('click', function (e) { var b = e.target.closest('.hz-chip'); if (!b) return; var a = entry.value ? new Date(entry.value) : new Date(); a.setDate(a.getDate() + parseInt(b.dataset.n, 10)); exit.value = a.getFullYear() + '-' + String(a.getMonth() + 1).padStart(2, '0') + '-' + String(a.getDate()).padStart(2, '0'); calc(); });
        if (typeof window.insertValueHosp === 'function') {
            var orig = window.insertValueHosp;
            window.insertValueHosp = function (h) {
                orig(h);
                var pk = document.getElementById('hzHpPick'); pk.querySelector('b').textContent = h.act;
                pk.querySelector('.hz-cs-pick-p').textContent = hzFr(h.price) + ' Frw / night' + (String(h.insured) === '1' ? ' \u00b7 insured' : ' \u00b7 not insured');
                pk.hidden = false; calc(); entry.focus();
            };
        }
        search.addEventListener('keydown', function (e) { if (e.key === 'Enter') { var f = box && box.querySelector('.suggestion-item'); if (f && box.style.display !== 'none') { e.preventDefault(); f.click(); } } });
        form.addEventListener('submit', function () { setTimeout(function () { document.getElementById('hzHpPick').hidden = true; calc(); search.focus(); }, 600); });
        hzPrettySuggestions(box);
        calc();
        var od = pane.querySelector('.hz-orders-title'); if (od) od.textContent = 'Admissions billed this visit';
    }
    
    function hzReferralPolish() {
        var m = document.getElementById('referralModal'); if (!m || m.classList.contains('hz-ref')) return;
        m.classList.add('hz-ref');
        var head = m.querySelector('.modal-header');
        if (head) {
            var t = head.querySelector('.modal-title');
            var name = HZ.patientName || t && t.textContent.trim();   /* the child's name, for the referral heading */
            if (t) t.innerHTML = '<span class="hz-ref-kicker">Referral / transfer</span>' + hzEsc(name) +
                '<span class="hz-ref-meta">Code <b>' + hzEsc(HZ.clientId) + '</b> \u00b7 ' + hzEsc(HZ.serviceName) + ' \u00b7 ' + hzEsc(HZ.date) + '</span>';
        }
        var form = m.querySelector('#referralForm'); if (!form) return;
        var groups = [
            ['Where and why', ['referral_type', 'receiving_facility_id', 'rhie_transfer_type']],
            ['Transport', ['transport_type', 'provider_facility_id', 'private_provider_name', 'transport_required', 'transport_comments']],
            ['Status and insurance', ['referral_status']],
            ['Timing', ['ambulance_call_time']],
            ['Receiving clinician', ['receiving_clinician_name', 'receiving_clinician_title']],
            ['Referring clinician', ['caregiver_id', 'caregiverRhiePreview']]
        ];
        var rows = Array.prototype.slice.call(form.querySelectorAll(':scope > .row'));
        var byId = {}; rows.forEach(function (r) { r.querySelectorAll('[id]').forEach(function (el) { byId[el.id] = r; }); });
        var placed = new Set();
        groups.forEach(function (g) {
            var sec = null;
            g[1].forEach(function (id) {
                var r = byId[id]; if (!r || placed.has(r)) return;
                if (!sec) { sec = document.createElement('div'); sec.className = 'hz-ref-sec'; sec.innerHTML = '<div class="hz-ref-sec-t">' + g[0] + '</div>'; form.insertBefore(sec, r); }
                sec.appendChild(r); placed.add(r);
            });
        });
        var lg = form.querySelector('.referral-form-legend'); if (lg) form.appendChild(lg);
        // requirement gates (complaint / diagnosis) read as a checklist card
        ['referralPlainteGate', 'referralDiagnosticGate', 'referralSavedComplaintsWrap', 'referralSavedDiagnosticsWrap'].forEach(function (id) { var el = document.getElementById(id); if (el) el.classList.add('hz-ref-gate'); });
        var save = m.querySelector('#saveReferralBtn'); if (save) save.innerHTML = '<i class="fas fa-paper-plane"></i> Save referral';
        var cancel = m.querySelector('#referralModalCancelBtn'); if (cancel) cancel.textContent = 'Close';
    }
    function hzFr(v) { v = parseFloat(v); if (isNaN(v)) return ''; return (Math.round(v * 100) / 100).toLocaleString('fr-FR'); }
    
    function hzPrettySuggestions(box) {
        if (!box) return;
        var fix = function () {
            box.querySelectorAll('.suggestion-item').forEach(function (it) {
                if (it.dataset.hz) return;
                var m = it.textContent.match(/^\s*-\s*([\d.,]+)\s*FRW\s*-->\s*(.+)$/);
                if (!m) return;
                it.dataset.hz = '1';
                it.innerHTML = '<span class="hz-sg-name">' + m[2] + '</span><span class="hz-sg-price">' + hzFr(m[1]) + ' Frw</span>';
            });
        };
        new MutationObserver(fix).observe(box, { childList: true });
        fix();
    }
    /* IMCI assessment: short titles, answered-counters, empty-state, prev/next */
    function hzImciPolish(navWrap, content) {
        var titles = HZ.imciSections || {};
        var btns = Array.prototype.slice.call(navWrap.querySelectorAll('.nav-link:not([hidden])'));
        btns.forEach(function (b) {
            var t = titles[b.id];
            var step = b.querySelector('.hz-step') ? b.querySelector('.hz-step').textContent : '';
            var label = t ? t[0] : b.textContent.replace(/^\s*\d+\s*/, '').trim();
            var sub = t ? t[1] : '';
            b.innerHTML = '<span class="hz-step">' + step + '</span><span class="hz-imci-lbl"><span class="hz-imci-t">' + label + '</span>' +
                          (sub ? '<span class="hz-imci-s">' + sub + '</span>' : '') + '</span><span class="hz-imci-n" data-for="' + b.getAttribute('data-bs-target') + '"></span>';
        });
        var head = document.createElement('div'); head.className = 'hz-imci-head';
        head.innerHTML = '<div class="hz-imci-head-t">' + hzEsc(HZ.assessTitle) + '</div><div class="hz-imci-head-s" id="hzImciDone"></div>';
        navWrap.insertBefore(head, navWrap.firstChild);
        function countPane(pane) {
            if (P.countPane) return P.countPane(pane);               // profile-specific (ANC: saved rows only)
            var n = 0;
            pane.querySelectorAll('input, select, textarea').forEach(function (el) {
                if (el.closest('.modal')) return;                         // sub-modal forms are not the section's own fields
                if (el.type === 'checkbox' || el.type === 'radio') { if (el.checked) n++; }
                else if (el.type !== 'hidden' && el.value && el.value.trim() !== '') n++;
            });
            /* 28 Sep: list sections (labour observations, newborns, checks) hold their entries as
               table rows, not fields — count those rows too, so "Hospitalization" with two
               observations no longer reads as empty */
            /* 6 Oct: the counselling chips live on a helper row under each check (.mat-chips-row) — not an entry */
            pane.querySelectorAll('.mat-table tbody tr:not(.mat-chips-row), .hz-list tbody tr').forEach(function (tr) {
                if (tr.querySelector('td') && !/no .*yet|nothing/i.test(tr.textContent)) n++;
            });
            return n;
        }
        function refresh() {
            var done = 0, req = 0, reqDone = 0;
            btns.forEach(function (b) {
                var pane = document.querySelector(b.getAttribute('data-bs-target')); var badge = b.querySelector('.hz-imci-n');
                if (!pane || !badge) return;
                var n = countPane(pane);
                badge.textContent = n ? n : '';
                badge.classList.toggle('is-on', n > 0);
                if (n) done++;
                /* a section with no field of its own cannot be filled in, so it is not required */
                var hasField = n > 0 || [].some.call(pane.querySelectorAll('input:not([type=hidden]), select, textarea'), function (el) { return !el.closest('.modal'); });
                if (hasField) { req++; if (n) reqDone++; }
            });
            var d = document.getElementById('hzImciDone'); if (d) d.textContent = done + ' of ' + btns.length + ' sections have entries' + (HZ.profile === 'adult' ? ' · all required for Diagnosis' : '');
            if (HZ.profile === 'adult') { window.hzScreen = { done: reqDone, req: req }; applyVitalsGate(); }
        }
        content.addEventListener('change', refresh);
        content.addEventListener('input', refresh);
        var ticks = 0, tm = setInterval(function () { refresh(); if (++ticks > 12) clearInterval(tm); }, 700);
        if (HZ.profile === 'adult') setInterval(refresh, 3000);   /* saved entries can arrive late: keep the Diagnosis lock in step with them */
        content.querySelectorAll('.tab-pane').forEach(function (pane) {
            if (pane.id !== 'v-pills-home' && pane.textContent.trim() === '...') {
                pane.innerHTML = '<div class="hz-imci-empty"><b>Nothing to capture here yet.</b><br>This section has no fields in the current Medisoft form.</div>';
            }
        });
        // prev / next footer inside the content area
        var foot = document.createElement('div'); foot.className = 'hz-imci-foot';
        foot.innerHTML = '<button type="button" class="hz-btn" id="hzImciPrev">&larr; Previous section</button><span class="hz-imci-pos" id="hzImciPos"></span><button type="button" class="hz-btn hz-btn-primary" id="hzImciNext">Next section &rarr;</button>';
        content.appendChild(foot);
        function idx() { return btns.findIndex(function (b) { return b.classList.contains('active'); }); }
        function go(i) { if (i < 0 || i >= btns.length) return; btns[i].click(); pos(); content.scrollIntoView({ block: 'start', behavior: 'smooth' }); }
        function pos() { var i = idx(); var el = document.getElementById('hzImciPos'); if (el) el.textContent = 'Section ' + (i + 1) + ' of ' + btns.length;
            document.getElementById('hzImciPrev').disabled = i <= 0; document.getElementById('hzImciNext').disabled = i >= btns.length - 1; }
        document.getElementById('hzImciPrev').addEventListener('click', function () { go(idx() - 1); });
        document.getElementById('hzImciNext').addEventListener('click', function () { go(idx() + 1); });
        btns.forEach(function (b) { b.addEventListener('click', function () { setTimeout(pos, 50); }); });
        pos();
    }
    
    var hzHistCache = null;
    function hzBadge(val, cls) {
        if (val === null || val === undefined || val === '') return '<span class="hz-vb hz-vb-none">\u2013</span>';
        return '<span class="hz-vb ' + (cls || 'hz-vb-plain') + '">' + val + '</span>';
    }
    function hzVitalsSummary() {
        /* colorize/inline-history: this used to fill only the "View All Vitals"
           popup (#hzVsum). It now also fills #hzVsumInline, a copy of the same
           box sitting right under the Edit/View Vitals buttons in the vitals
           tab itself, so the history is visible without opening the popup.
           setHtml() writes to every box that currently exists on the page -
           #hzVsumInline is built at panel load, #hzVsum only once the popup
           has been opened once - so this quietly no-ops for whichever isn't
           there yet instead of erroring. */
        var boxes = Array.prototype.slice.call(document.querySelectorAll('#hzVsum, #hzVsumInline'));
        if (!boxes.length) return;
        var setHtml = function (html) { boxes.forEach(function (b) { b.innerHTML = html; }); };
        setHtml('<div class="hz-muted">Loading&hellip;</div>');
        var render = function (data) {
            if (!data.length) { setHtml('<div class="hz-vsum-empty">No visits with vital signs yet</div>'); return; }
            var today = '' + HZ.date + '';
            var am = ageMonthsGlobal;
            var rows = data.slice().reverse().map(function (r) {
                var g = function (v, ok, warn) { 
                    if (v === null) return hzBadge(null);
                    return hzBadge(v, ok(v) ? 'hz-vb-ok' : (warn && warn(v) ? 'hz-vb-warn' : 'hz-vb-bad'));
                };
                var L = HZ_VITAL_LIMITS;
                var temp = g(r.temp, function (v) { return v < L.feverC; }, function (v) { return v < 38.5; });
                var spo2 = g(r.spo2, function (v) { return v >= 95; }, function (v) { return v >= L.spo2LowPct; });
                /* under 5, judge against the IMCI fast-breathing cutoff for the
                   child's age; over 5 is out of IMCI scope, so use a plain adult scale */
                var resp = r.resp === null ? hzBadge(null)
                    : (am !== null && am < 60) ? g(r.resp, function (v) { return v < L.fastRR(am); })
                    : g(r.resp, function (v) { return v < 30; }, function (v) { return v < 40; });
                var pain = g(r.pain, function (v) { return v <= 3; }, function (v) { return v <= 6; });
                var muac = (am !== null && am < 60) ? g(r.muac, function (v) { return v >= L.muacModerateCm; }, function (v) { return v >= L.muacSevereCm; }) : hzBadge(r.muac);
                var grown = am !== null && am >= 144;   /* 12 and over: the IITT adult lines */
                var hr = grown ? g(r.hr, function (v) { return v >= 60 && v <= 100; }, function (v) { return v >= 50 && v <= 130; })
                               : g(r.hr, function (v) { return v >= 60 && v <= 160; }, function (v) { return v >= 50 && v <= 180; });
                var bpTxt = (r.systolic === null ? '\u2013' : r.systolic) + '/' + (r.diastolic === null ? '\u2013' : r.diastolic);
                var bp = (r.systolic === null && r.diastolic === null) ? hzBadge(null)
                    : !grown ? hzBadge(bpTxt)
                    : hzBadge(bpTxt, (r.systolic !== null && r.systolic < 90) || r.systolic >= 180 || r.diastolic >= 110 ? 'hz-vb-bad'
                                   : (r.systolic >= 140 || r.diastolic >= 90) ? 'hz-vb-warn' : 'hz-vb-ok');
                return '<tr' + (r.date === today ? ' class="is-now"' : '') + '><td class="hz-vh-date">' + r.date + (r.date === today ? ' <span class="hz-badge hz-badge-info">this visit</span>' : '') + '</td>' +
                    '<td>' + (r.weight === null ? '\u2013' : r.weight) + '</td><td>' + (r.height === null ? '\u2013' : r.height) + '</td>' +
                    '<td>' + hzBadge(r.bmi) + '</td><td>' + muac + '</td><td>' + temp + '</td><td>' + bp + '</td><td>' + resp + '</td><td>' + spo2 + '</td><td>' + pain + '</td><td>' + hr + '</td></tr>';
            }).join('');
            setHtml(
                '<div class="hz-vh"><div class="hz-vh-title">Previous Vital Signs <span>' + data.length + ' visit' + (data.length > 1 ? 's' : '') + '</span></div>' +
                '<div class="hz-vh-scroll"><table class="hz-vh-table"><thead><tr><th>Date</th><th>Poids</th><th>Taille</th><th>BMI</th><th>MUAC</th><th>Temp</th><th>Tension</th><th>Resp. Rate</th><th>Oxygen</th><th>Pain</th><th>Heart Rate</th></tr></thead>' +
                '<tbody>' + rows + '</tbody></table></div>' +
                '<div class="hz-vh-legend"><span class="hz-vb hz-vb-ok">normal</span><span class="hz-vb hz-vb-warn">watch</span><span class="hz-vb hz-vb-bad">abnormal</span>' +
                '<span class="hz-muted">' + (am !== null && am >= 144
                    ? 'Temp \u2265 37.5 / 38.5 \u00b7 SpO2 &lt; 95 / 90 \u00b7 RR \u2265 30 / 40 \u00b7 HR outside 60\u2013100 / 50\u2013130 \u00b7 BP \u2265 140/90 watch, \u2265 180/110 or systolic &lt; 90 abnormal \u00b7 pain &gt; 3 / 6 \u00b7 MUAC and BMI not graded here'
                    : 'Temp \u2265 37.5 / 38.5 \u00b7 SpO2 &lt; 95 / 90 \u00b7 RR by age (\u2265 50 &lt; 12 m, \u2265 40 1\u20135 y) \u00b7 MUAC &lt; 12.5 / 11.5 cm (&lt; 5 y) \u00b7 pain &gt; 3 / 6 \u00b7 BP and BMI not graded for children') + '</span></div></div>'
            );
        };
        if (hzHistCache) { render(hzHistCache); return; }
        fetch(HZ.api + 'growth.php?patient_id=' + encodeURIComponent(HZ.clientId)).then(function (r) { return r.json(); }).then(function (res) {
            hzHistCache = (res && res.status === 'success' && Array.isArray(res.data)) ? res.data : [];
            render(hzHistCache);
        }).catch(function () { setHtml('<div class="hz-vsum-empty">Could not load vital signs</div>'); });
    }
    var ageMonthsGlobal = HZ.ageMonths;
    /* growth charts: inline SVG, no library (works offline) */
    function hzLine(points, key, unit, boxId, lastId, color) {
        var box = document.getElementById(boxId).querySelector('.hz-chart-body');
        var pts = points.filter(function (p) { return p[key] !== null && !isNaN(p[key]); });
        if (!pts.length) { box.className = 'hz-chart-body hz-chart-empty'; box.textContent = 'No ' + key + ' recorded yet'; return; }
        var W = 420, H = 150, padL = 36, padR = 14, padT = 12, padB = 26;
        var vals = pts.map(function (p) { return p[key]; });
        var min = Math.min.apply(null, vals), max = Math.max.apply(null, vals);
        if (max === min) { max = min + 1; min = Math.max(0, min - 1); }
        var span = max - min; min -= span * .15; max += span * .15;
        var xs = function (i) { return pts.length === 1 ? W / 2 : padL + (W - padL - padR) * i / (pts.length - 1); };
        var ys = function (v) { return padT + (H - padT - padB) * (1 - (v - min) / (max - min)); };
        var today = '' + HZ.date + '';
        var d = pts.map(function (p, i) { return (i ? 'L' : 'M') + xs(i).toFixed(1) + ' ' + ys(p[key]).toFixed(1); }).join(' ');
        var grid = '';
        for (var g = 0; g <= 3; g++) {
            var v = min + (max - min) * g / 3, y = ys(v);
            grid += '<line x1="' + padL + '" x2="' + (W - padR) + '" y1="' + y.toFixed(1) + '" y2="' + y.toFixed(1) + '" stroke="#E4E7EC" stroke-dasharray="3 3"/>' +
                    '<text x="' + (padL - 6) + '" y="' + (y + 4).toFixed(1) + '" text-anchor="end" font-size="10" fill="#6B7280">' + v.toFixed(1) + '</text>';
        }
        var dots = pts.map(function (p, i) {
            var isNow = p.date === today;
            var lbl = (i === 0 || i === pts.length - 1 || isNow) ? '<text x="' + xs(i).toFixed(1) + '" y="' + (H - 8) + '" text-anchor="middle" font-size="10" fill="#6B7280">' + p.date.slice(5) + '</text>' : '';
            return '<circle cx="' + xs(i).toFixed(1) + '" cy="' + ys(p[key]).toFixed(1) + '" r="' + (isNow ? 5 : 3.5) + '" fill="' + (isNow ? '#F39200' : color) + '" stroke="#fff" stroke-width="1.5"><title>' + p.date + ': ' + p[key] + ' ' + unit + '</title></circle>' + lbl;
        }).join('');
        box.className = 'hz-chart-body';
        box.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" width="100%" height="' + H + '" role="img" aria-label="' + key + ' trend">' + grid +
            '<path d="' + d + '" fill="none" stroke="' + color + '" stroke-width="2"/>' + dots + '</svg>';
        var lastP = pts[pts.length - 1], prev = pts.length > 1 ? pts[pts.length - 2] : null;
        var delta = prev ? (lastP[key] - prev[key]) : null;
        document.getElementById(lastId).innerHTML = '<b>' + lastP[key] + '</b> ' + unit +
            (delta === null ? '' : ' <span class="hz-delta ' + (delta >= 0 ? 'up' : 'down') + '">' + (delta >= 0 ? '\u25B2' : '\u25BC') + ' ' + Math.abs(delta).toFixed(1) + '</span>') +
            ' <span class="hz-muted">' + pts.length + ' visit' + (pts.length > 1 ? 's' : '') + '</span>';
    }
    function hzGrowthCharts() {
        fetch(HZ.api + 'growth.php?patient_id=' + encodeURIComponent(HZ.clientId)).then(function (r) { return r.json(); }).then(function (res) {
            var data = (res && res.status === 'success' && Array.isArray(res.data)) ? res.data : [];
            hzHistCache = data;
            hzLine(data, 'weight', 'kg', 'hzChartWeight', 'hzWLast', '#2C7BE5');
            hzLine(data, 'height', 'cm', 'hzChartHeight', 'hzHLast', '#28A745');
        }).catch(function () {
            ['hzChartWeight', 'hzChartHeight'].forEach(function (id) { var b = document.getElementById(id).querySelector('.hz-chart-body'); b.className = 'hz-chart-body hz-chart-empty'; b.textContent = 'Could not load trend'; });
        });
    }

    window.hzOpenCare = function () {
        var m = document.getElementById('hzCare');
        m.hidden = false;
        document.body.classList.add('hz-care-open');
        hzDeepLink();
    };
    /* 6 Oct 2026: a deep link from the maternity dashboard (…/maternity.php?client_id=N#v-delivery)
       opens the assessment step on that section, so "Transfer out" lands on the Discharge tab etc.
       Same day, ANC dashboard: the CPN record's sub-pills are #tab-followup, #tab-patient … */
    var hzDeepLinked = false;
    function hzDeepLink() {
        var h = window.location.hash;
        if (hzDeepLinked || !/^#(v|tab)-[a-z0-9-]+$/.test(h)) return;
        var tries = 0, t = setInterval(function () {
            tries++;
            var step = document.getElementById('nav-imci-tab'), pill = document.getElementById(h.slice(1) + '-tab');
            if (step && pill) { hzDeepLinked = true; clearInterval(t); step.click(); setTimeout(function () { pill.click(); }, 200); }
            else if (tries > 40) clearInterval(t);
        }, 250);
    }
    
    window.hzCloseCare = function () {
        var m = document.getElementById('hzCare');
        m.hidden = true;                       // hide first: no flash of the modal while the page unloads
        document.body.classList.remove('hz-care-open');
        window.location.href = HZ.worklist + '?service=' + HZ.service + '&date=' + encodeURIComponent(HZ.date) + '';
    };
    /* Close the encounter.

       The old version called form.submit() on the host's Complete form. A
       programmatic submit does NOT send the submit button's name, and
       complete_token.php is wrapped in `if (isset($_POST['completed']))`, so
       the post arrived with nothing to act on and the visit was never closed.
       (That endpoint also echoes a debug alert before its header(), so even a
       correct submit lands on a blank page instead of redirecting.)

       So we post the fields ourselves, exactly as the worklist's own "Mark
       complete" does, and go back to the queue. Nothing host-side changes. */
    var hzCeArmed = false;
    window.hzCloseEncounter = function (btn) {
        btn = btn || document.querySelector('.hz-care-foot .hz-btn-primary');
        var note = document.querySelector('.hz-care-foot-note');
        if (!hzCeArmed) {                       // the stamp cannot be undone from here: ask once
            hzCeArmed = true;
            if (note) {
                note.dataset.hzWas = note.textContent;
                note.textContent = 'This closes the visit and stamps the time it ended. It cannot be undone from this page.';
                note.classList.add('is-warn');
            }
            if (btn) btn.innerHTML = '<i class="fas fa-check"></i> Yes, close it';
            return;
        }
        if (btn) { btn.disabled = true; btn.innerHTML = 'Closing…'; }
        fetch('../app/views/complete_token.php', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                completed: '1', client_id: HZ.clientId, date: HZ.date, service: HZ.service
            })
        }).then(function (r) {
            if (!r.ok) throw new Error('http ' + r.status);
            window.location.href = HZ.worklist + '?service=' + HZ.service + '&date=' + encodeURIComponent(HZ.date);
        }).catch(function () {
            hzCeArmed = false;
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-check"></i> Close encounter'; }
            if (note) {
                note.textContent = 'The visit was NOT closed — the server could not be reached. Try again.';
                note.classList.add('is-warn');
            }
        });
    };
    /* change of mind: any work back inside the form disarms the confirm */
    document.addEventListener('click', function (e) {
        if (!hzCeArmed) return;
        if (e.target.closest('.hz-care-foot')) return;
        if (!e.target.closest('.hz-care-body, .hz-care-stepper')) return;
        hzCeArmed = false;
        var b = document.querySelector('.hz-care-foot .hz-btn-primary');
        if (b) b.innerHTML = '<i class="fas fa-check"></i> Close encounter';
        var n = document.querySelector('.hz-care-foot-note');
        if (n && n.dataset.hzWas) { n.textContent = n.dataset.hzWas; n.classList.remove('is-warn'); }
    }, true);

    document.addEventListener('click', function (e) {
        var x = e.target.closest('.btn-close, .close, .hz-care-close'); if (!x) return;
        if (x.getAttribute('data-bs-dismiss') || x.getAttribute('onclick') || x.closest('[onclick]') || x.id === 'referralModalCloseBtn' || x.classList.contains('hz-care-close')) return;
        var m = x.closest('.modal'); if (!m) return;
        if (window.bootstrap && bootstrap.Modal && m.classList.contains('fade')) { var inst = bootstrap.Modal.getInstance(m); if (inst) { inst.hide(); return; } }
        m.style.display = 'none'; m.classList.remove('show');
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !document.getElementById('hzCare').hidden && !document.querySelector('.modal.show')) hzCloseCare();
    });
    
    var autoOpen = HZ.autoOpen;
    function boot() { build(); if (autoOpen) hzOpenCare(); hzResume(); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
