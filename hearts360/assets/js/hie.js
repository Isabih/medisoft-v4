/* =============================================================================
   hie.js — Patient History (HIE) modal interactions
   -----------------------------------------------------------------------------
   Demo only: renders smart shared patient records for the selected patient.
   Records are shown as encounter cards, but each card exposes the clinical items
   nurses care about: complaints, diagnoses, lab results, medications, and plans.
   ----------------------------------------------------------------------------- */

(function () {
  const CATEGORY_LABELS = {
    encounter: 'Encounter',
    complaint: 'Complaint',
    diagnosis: 'Diagnosis',
    lab: 'Lab result',
    medication: 'Medication',
    referral: 'Referral'
  };

  function text(id, fallback = '') {
    const el = document.getElementById(id);
    return el ? el.textContent.trim() : fallback;
  }

  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
  }

  function escapeHTML(value) {
    return String(value || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function normalizeCondition(value) {
    return String(value || '').toLowerCase();
  }

  function getSelectedPatient() {
    return {
      initials: text('c-ava', 'UN'),
      name: text('c-name', 'Uwase Nadine'),
      sub: text('c-sub', 'F · 54 · MS-204881 · CBHI Active'),
      condition: text('c-condition-header', 'Hypertension + Diabetes'),
      vitals: text('c-bp', '162 / 98'),
      next: text('c-next-header', 'Today')
    };
  }

  function makeCategories(record) {
    const categories = new Set(['encounter']);
    if (record.complaint) categories.add('complaint');
    if (record.diagnoses && record.diagnoses.length) categories.add('diagnosis');
    if (record.labs && record.labs.length) categories.add('lab');
    if (record.medications && record.medications.length) categories.add('medication');
    if (record.referral) categories.add('referral');
    return Array.from(categories);
  }

  function recordsForCondition(patient) {
    const c = normalizeCondition(patient.condition);
    const hasHTN = c.includes('hypertension');
    const hasDM = c.includes('diabetes');
    const hasCKD = c.includes('ckd') || c.includes('kidney');
    const hasHF = c.includes('heart failure');
    const hasStroke = c.includes('stroke');

    const records = [
      {
        day: '17', month: 'May', facility: 'Nyamata Health Center', facilityType: 'Health center', source: 'NCD clinic · Shared from facility EMR',
        title: 'NCD follow-up visit',
        complaint: hasHTN || hasDM ? 'Came for routine NCD follow-up. Reports occasional headache and missed doses during travel.' : 'Came for chronic disease follow-up. No emergency symptom documented.',
        diagnoses: [patient.condition, hasHTN ? 'Raised BP, needs continued monitoring' : '', hasDM ? 'Suboptimal glycemic control' : ''].filter(Boolean),
        vitals: hasDM ? ['BP 158/96 mmHg', 'FBS 148 mg/dL', 'Weight 72 kg'] : ['BP 158/96 mmHg', 'Weight 72 kg'],
        labs: hasDM ? ['FBS 148 mg/dL'] : [],
        medications: [hasHTN ? 'Amlodipine 5 mg OD' : '', hasDM ? 'Metformin 500 mg BD' : ''].filter(Boolean),
        plan: 'Adherence counselling done. Return to NCD clinic in 2–4 weeks.'
      },
      {
        day: '08', month: 'May', facility: 'General OPD · Rilima Health Center', facilityType: 'Health center', source: 'General OPD encounter',
        title: 'General consultation',
        complaint: 'Fever, cough, and body weakness for 3 days.',
        diagnoses: ['Upper respiratory tract infection', hasHTN ? 'Known hypertension' : '', hasDM ? 'Known diabetes' : ''].filter(Boolean),
        vitals: ['Temp 38.1°C', 'BP 146/88 mmHg', 'SpO₂ 97%'],
        labs: ['Malaria RDT negative'],
        medications: ['Paracetamol 1 g TDS for 3 days', 'Cetirizine 10 mg nocte for 5 days'],
        plan: 'Symptomatic treatment given. Patient advised to return if fever persists.'
      }
    ];

    if (hasDM) {
      records.push({
        day: '09', month: 'Apr', facility: 'Bugesera District Hospital Laboratory', facilityType: 'Hospital lab', source: 'Laboratory result',
        title: 'Diabetes monitoring laboratory results',
        complaint: '',
        diagnoses: ['Diabetes mellitus follow-up'],
        vitals: [],
        labs: ['HbA1c 8.1%', 'Fasting blood sugar 148 mg/dL', 'Creatinine 1.1 mg/dL'],
        medications: [],
        plan: 'Result suggests suboptimal control. Review treatment and adherence at next visit.'
      });
    }

    if (hasHTN) {
      records.push({
        day: '28', month: 'Apr', facility: 'Gashora Health Center', facilityType: 'Health center', source: 'Medication refill record',
        title: 'Hypertension medicine refill',
        complaint: 'No chest pain, no shortness of breath. Patient requested refill after missing previous appointment.',
        diagnoses: ['Hypertension', 'Medication adherence risk'],
        vitals: ['BP 154/92 mmHg'],
        labs: [],
        medications: ['Amlodipine 5 mg OD · 30 days', 'Hydrochlorothiazide 25 mg OD · 30 days'],
        plan: 'Refill given. Counselled on taking medicines daily and reducing salt intake.'
      });
    }

    records.push({
      day: '18', month: 'Mar', facility: 'Kigali referral outpatient note', facilityType: 'Hospital', source: 'External hospital summary',
      title: 'Non-NCD related outpatient encounter',
      complaint: 'Lower back pain after lifting heavy object. No trauma, no urinary symptoms.',
      diagnoses: ['Mechanical lower back pain', hasHTN ? 'Known hypertension' : '', hasDM ? 'Known diabetes' : ''].filter(Boolean),
      vitals: ['BP 150/90 mmHg'],
      labs: [],
      medications: ['Diclofenac gel topical', 'Paracetamol 1 g PRN'],
      plan: 'Avoid unnecessary NSAID tablets because of NCD risk. Review if pain persists.'
    });

    if (hasCKD) {
      records.push({
        day: '02', month: 'Apr', facility: 'Bugesera District Hospital', facilityType: 'Hospital', source: 'Renal clinic / lab review',
        title: 'Renal function review',
        complaint: 'Leg swelling and reduced urine frequency reported intermittently.',
        diagnoses: ['Chronic kidney disease', hasHTN ? 'Hypertension' : ''],
        vitals: ['BP 160/98 mmHg'],
        labs: ['Creatinine 1.6 mg/dL', 'eGFR 48 mL/min/1.73m²', 'Urine protein +'],
        medications: [],
        referral: 'Continue renal clinic follow-up at district hospital.',
        plan: 'Avoid NSAIDs. Monitor renal function during every NCD follow-up.'
      });
    }

    if (hasHF) {
      records.push({
        day: '25', month: 'Mar', facility: 'District Hospital OPD', facilityType: 'Hospital', source: 'Cardiac review note',
        title: 'Heart failure follow-up',
        complaint: 'Shortness of breath on exertion and mild ankle swelling.',
        diagnoses: ['Heart failure', hasHTN ? 'Hypertension' : ''],
        vitals: ['BP 148/92 mmHg', 'Weight 74 kg'],
        labs: [],
        medications: ['Furosemide 40 mg OD', 'Enalapril 5 mg BD'],
        referral: 'Cardiology review recommended if symptoms worsen.',
        plan: 'Monitor weight, edema, breathing, and blood pressure.'
      });
    }

    if (hasStroke) {
      records.push({
        day: '18', month: 'Jan', facility: 'Bugesera District Hospital', facilityType: 'Hospital', source: 'Rehabilitation / referral note',
        title: 'Post-stroke follow-up',
        complaint: 'Residual left-sided weakness improving with physiotherapy.',
        diagnoses: ['Post-stroke follow-up', hasHTN ? 'Hypertension' : ''],
        vitals: ['BP 152/94 mmHg'],
        labs: [],
        medications: ['Aspirin 75 mg OD', 'Atorvastatin 20 mg nocte'],
        referral: 'Physiotherapy follow-up continued.',
        plan: 'Continue BP control, adherence support, and rehabilitation follow-up.'
      });
    }

    records.push({
      day: '06', month: 'Jan', facility: 'Rilima Health Center', facilityType: 'Health center', source: 'General OPD · Shared encounter note',
      title: 'Past visit summary',
      complaint: 'Routine visit. Patient asked about medicine side effects and diet.',
      diagnoses: [patient.condition, 'Medication counselling need'],
      vitals: hasDM ? ['BP 150/90 mmHg', 'RBS 182 mg/dL'] : ['BP 150/90 mmHg'],
      labs: [],
      medications: [hasHTN ? 'Amlodipine continued' : '', hasDM ? 'Metformin continued' : ''].filter(Boolean),
      plan: 'Advised to bring medication card at each visit and keep scheduled follow-up appointments.'
    });

    return records.map((record) => ({ ...record, categories: makeCategories(record) })).slice(0, 8);
  }

  function itemList(items, className) {
    if (!items || !items.length) return '';
    return `<div class="hie-detail ${className}">${items.map((item) => `<span>${escapeHTML(item)}</span>`).join('')}</div>`;
  }

  function renderRecord(record) {
    const categoryBadges = record.categories
      .filter((cat) => cat !== 'encounter')
      .map((cat) => `<span class="hie-type type-${cat}">${CATEGORY_LABELS[cat]}</span>`)
      .join('');

    return `
      <li class="hie-encounter" data-hie-categories="${record.categories.join(' ')}">
        <div class="hie-date"><span class="hie-day">${escapeHTML(record.day)}</span><span class="hie-mo">${escapeHTML(record.month)}</span></div>
        <div class="hie-body">
          <div class="hie-row-top">
            <div>
              <div class="hie-facility">${escapeHTML(record.title)}</div>
              <div class="hie-clinician">${escapeHTML(record.facility)} · ${escapeHTML(record.source)}</div>
            </div>
            <div class="hie-badges"><span class="hie-type type-encounter">Encounter</span>${categoryBadges}</div>
          </div>
          ${record.complaint ? `<div class="hie-section"><strong>Complaint</strong><p>${escapeHTML(record.complaint)}</p></div>` : ''}
          ${itemList(record.diagnoses, 'hie-diagnoses') ? `<div class="hie-section"><strong>Diagnoses</strong>${itemList(record.diagnoses, 'hie-diagnoses')}</div>` : ''}
          ${itemList(record.vitals, 'hie-vitals') ? `<div class="hie-section"><strong>Vitals</strong>${itemList(record.vitals, 'hie-vitals')}</div>` : ''}
          ${itemList(record.labs, 'hie-labs') ? `<div class="hie-section"><strong>Lab tests / results</strong>${itemList(record.labs, 'hie-labs')}</div>` : ''}
          ${itemList(record.medications, 'hie-meds') ? `<div class="hie-section"><strong>Medications</strong>${itemList(record.medications, 'hie-meds')}</div>` : ''}
          ${record.referral ? `<div class="hie-section"><strong>Referral / transfer</strong><p>${escapeHTML(record.referral)}</p></div>` : ''}
          <div class="hie-section hie-plan"><strong>Plan / note</strong><p>${escapeHTML(record.plan)}</p></div>
        </div>
      </li>
    `;
  }

  function renderHIERecords() {
    const patient = getSelectedPatient();
    const records = recordsForCondition(patient);

    setText('hie-ava', patient.initials);
    setText('hie-name', patient.name);
    setText('hie-sub', patient.sub);
    setText('hie-condition', patient.condition);
    setText('hie-last-visit', '17 May 2026');
    setText('hie-latest-vitals', patient.condition.toLowerCase().includes('diabetes') ? 'BP 158/96 · FBS 148' : `BP ${patient.vitals}`);

    const filters = ['all', 'encounter', 'complaint', 'diagnosis', 'lab', 'medication', 'referral'];
    filters.forEach((filter) => {
      const count = filter === 'all' ? records.length : records.filter((r) => r.categories.includes(filter)).length;
      setText(`hie-count-${filter}`, count);
    });

    const list = document.getElementById('hie-encounters');
    if (!list) return;
    list.innerHTML = records.map(renderRecord).join('');

    document.querySelectorAll('.hie-chip[data-hie-filter]').forEach((chip) => {
      const filter = chip.dataset.hieFilter;
      chip.classList.toggle('active', filter === 'all');
    });
  }

  document.addEventListener('click', (event) => {
    const chip = event.target.closest('.hie-chip[data-hie-filter]');
    if (!chip) return;
    const filter = chip.dataset.hieFilter;
    document.querySelectorAll('.hie-chip[data-hie-filter]').forEach((c) =>
      c.classList.toggle('active', c === chip)
    );
    document.querySelectorAll('.hie-encounter[data-hie-categories]').forEach((row) => {
      const categories = row.dataset.hieCategories || '';
      row.style.display = filter === 'all' || categories.includes(filter) ? '' : 'none';
    });
  });

  document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-action="open-hie-modal"]');
    if (!trigger) return;
    renderHIERecords();
  });
})();
