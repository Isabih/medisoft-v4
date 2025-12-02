<script>
// ===== Helper utilities (no markup changes needed) =====
(function () {
  // Make all controls larger (keeps your original look)
  document.querySelectorAll('.card .form-control')
    .forEach(el => el.classList.add('form-control-lg'));

  // Find the .col-md-6 wrapper by label text (case-insensitive, partial ok)
  function colByLabelContains(substr) {
    const cols = document.querySelectorAll('.card .col-md-6');
    const s = substr.trim().toLowerCase();
    for (const col of cols) {
      const lab = col.querySelector('label.form-label');
      if (lab && lab.textContent.trim().toLowerCase().includes(s)) {
        return col;
      }
    }
    return null;
  }

  // Get select/input under a .col-md-6 matched by label text
  function getSelectUnder(substr) {
    const col = colByLabelContains(substr);
    return col ? col.querySelector('select.form-control') : null;
  }
  function getInputUnder(substr) {
    const col = colByLabelContains(substr);
    return col ? col.querySelector('input.form-control') : null;
  }

  // Show/Hide a full .col-md-6 block
  function showCol(col, show) {
    if (!col) return;
    col.classList.toggle('d-none', !show);
    // When hiding, clear values and remove required
    if (!show) {
      const sel = col.querySelector('select');
      const inp = col.querySelector('input, textarea');
      if (sel) { sel.selectedIndex = 0; sel.removeAttribute('required'); }
      if (inp) { inp.value = ''; inp.removeAttribute('required'); }
    }
  }

  // Toggle requirement for an input/select
  function setRequired(el, isRequired) {
    if (!el) return;
    if (isRequired) el.setAttribute('required', 'required');
    else el.removeAttribute('required');
  }

  // ===== Wire dependencies based on YOUR labels =====

  // 1) "Is the patient currently taking any medication?" -> show the next "Please specify medication the patient is currently taking"
  const anyMedSel = getSelectUnder('Is the patient currently taking any medication');
  const anyMedCol = colByLabelContains('Please specify medication the patient is currently taking');
  const anyMedInput = getInputUnder('Please specify medication the patient is currently taking');

  function applyAnyMed() {
    const on = anyMedSel && anyMedSel.value === 'y';
    showCol(anyMedCol, on);
    setRequired(anyMedInput, on); // require only when shown
  }

  // 2) Diabetes group
  const diabHistSel  = getSelectUnder('Does the patient have a history of diabetes');
  const diabOnMedsSel = getSelectUnder('Does the patient currently taking medication to control their blood glucose');
  const diabSpecCol  = colByLabelContains('Please specify medication the patient is currently taking for diabetes');
  const diabSpecInp  = getInputUnder('Please specify medication the patient is currently taking for diabetes');
  // The on-meds select sits in its own col:
  const diabOnMedsCol = colByLabelContains('Does the patient currently taking medication to control their blood glucose');

  function applyDiabetes() {
    const hasDiab = diabHistSel && diabHistSel.value === 'y';
    // Show/Hide both diabetes detail columns as a group
    showCol(diabOnMedsCol, hasDiab);
    showCol(diabSpecCol, hasDiab);
    if (!hasDiab) return;

    const onMeds = diabOnMedsSel && diabOnMedsSel.value === 'y';
    setRequired(diabSpecInp, onMeds);
    if (!onMeds) { if (diabSpecInp) diabSpecInp.value = ''; }
  }

  // 3) Hypertension group
  const htnHistSel   = getSelectUnder('currently have or have a history of hypertension');
  const htnOnMedsCol = colByLabelContains('Does the patient currently taking medication to control their blood pressure');
  const htnOnMedsSel = getSelectUnder('Does the patient currently taking medication to control their blood pressure');
  const htnSpecCol   = colByLabelContains('Please specify medication ');
  const htnSpecInp   = getInputUnder('Please specify medication ');

  function applyHTN() {
    const hasHTN = htnHistSel && htnHistSel.value === 'y';
    showCol(htnOnMedsCol, hasHTN);
    showCol(htnSpecCol,   hasHTN);
    if (!hasHTN) return;

    const onMeds = htnOnMedsSel && htnOnMedsSel.value === 'y';
    setRequired(htnSpecInp, onMeds);
    if (!onMeds) { if (htnSpecInp) htnSpecInp.value = ''; }
  }

  // 4) Heart disease group
  const heartHistSel = getSelectUnder('Does the patient have a history of heart disease');
  const heartTypeCol = colByLabelContains('Please specify the type of heart diseases');
  const heartMedsCol = colByLabelContains('Please specify medication the patient is currently taking for heart disease');
  const heartMedsInp = getInputUnder('Please specify medication the patient is currently taking for heart disease');

  function applyHeart() {
    const hasHeart = heartHistSel && heartHistSel.value === 'y';
    showCol(heartTypeCol, hasHeart);
    showCol(heartMedsCol, hasHeart);
    // Medication for heart disease is optional unless you want it tied to another "on meds" select
    setRequired(heartMedsInp, false);
  }

  // 5) Allergies
  const allergySel = getSelectUnder('Does the patient have any known medical allergies');
  const allergyCol = colByLabelContains('Specify the allergies the patient currently have or had');
  const allergyInp = getInputUnder('Specify the allergies the patient currently have or had');

  function applyAllergy() {
    const hasAllergy = allergySel && allergySel.value === 'y';
    showCol(allergyCol, hasAllergy);
    setRequired(allergyInp, hasAllergy);
  }

  // ===== Initial state: hide detail sections by default =====
  // (They’ll open when the main select becomes "Yes")
  [anyMedCol, diabOnMedsCol, diabSpecCol, htnOnMedsCol, htnSpecCol, heartTypeCol, heartMedsCol, allergyCol]
    .forEach(col => col && col.classList.add('d-none'));

  // ===== Wire change listeners =====
  if (anyMedSel) anyMedSel.addEventListener('change', applyAnyMed);
  if (diabHistSel) diabHistSel.addEventListener('change', applyDiabetes);
  if (diabOnMedsSel) diabOnMedsSel.addEventListener('change', applyDiabetes);
  if (htnHistSel) htnHistSel.addEventListener('change', applyHTN);
  if (htnOnMedsSel) htnOnMedsSel.addEventListener('change', applyHTN);
  if (heartHistSel) heartHistSel.addEventListener('change', applyHeart);
  if (allergySel) allergySel.addEventListener('change', applyAllergy);

  // Run once on load to set correct visibility if values exist
  applyAnyMed();
  applyDiabetes();
  applyHTN();
  applyHeart();
  applyAllergy();

  // ===== Optional: light validation aid (keeps your format) =====
  // Make empty first option read as invalid in required selects
  document.querySelectorAll('.card select[required]').forEach(sel => {
    sel.addEventListener('change', () => {
      sel.classList.toggle('is-invalid', !sel.value);
    });
  });
})();
</script>
