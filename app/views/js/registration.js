  // app/views/js/registration.js

  document.addEventListener('DOMContentLoaded', function () {

    const documentType = document.getElementById('documentType');
    const insurance = document.getElementById('insurance');
    const nida = document.getElementById('nida');
    const upid = document.getElementById('upid');
    const controlled = document.querySelectorAll('.controlled');
    const familyName = document.getElementById('familyName');
    const givenName = document.getElementById('givenName');
    const beneficiary = document.getElementById('beneficiary');
    const insuranceNumber = document.getElementById('insuranceNumber');
    const form = document.getElementById('patientForm');
    const saveBtn = document.getElementById('savePatient');
    const identifierWrapper = document.getElementById('identifierWrapper');
    const identifierInput = document.getElementById('identifier');
    const schemeInput = document.getElementById('scheme');
    const membersWrapper = document.getElementById('membersWrapper');
    const membersSelect = document.getElementById('members');
    const statusBox = document.getElementById('statusBox');

    /* ================= BENEFICIARY AUTO-FILL ================= */
    function updateBeneficiary() {
      beneficiary.value = (familyName.value + ' ' + givenName.value).trim();
    }
    familyName.addEventListener('input', updateBeneficiary);
    givenName.addEventListener('input', updateBeneficiary);

      /* ================= INSURANCE LOGIC ================= */
    insurance.addEventListener('change', function() {

      documentType.addEventListener('change', function() {

        insurance.disabled = this.value === '';

        nida.disabled = true;
        upid.disabled = true;

        if (this.value === 'NID') nida.disabled = false;
        if (this.value === 'UPI') upid.disabled = false;
        if (this.value === 'TEMPID') {
          nida.disabled = false;
          upid.disabled = false;
        }
      });

      const val = this.value;
      const enable = val !== '';

      controlled.forEach(el => el.disabled = !enable);
      saveBtn.disabled = !enable;

      document.querySelectorAll('.insurance-extra').forEach(e => e.classList.add('d-none'));
      document.querySelectorAll('.rssb-only').forEach(e => e.classList.add('d-none'));

      if (['sanlam', 'radiant', 'rssb', 'mmi'].includes(val)) {
        document.querySelectorAll('.insurance-extra').forEach(e => e.classList.remove('d-none'));
      }

      if (val === 'rssb') {
        document.querySelectorAll('.rssb-only').forEach(e => e.classList.remove('d-none'));
      }

      insuranceNumber.placeholder = ['edn', 'ubf', 'ur', 'prime'].includes(val) ?
        'Card Number' :
        "Num d'affiliation";
      
      /* ================= INSURANCE ELIGIBILITY CHECK ================= */
      
      resetUI();

      if (insurance.value === 'musa') {
        schemeInput.value = 'cbhi';
        identifierWrapper.classList.remove('d-none');

        document.getElementById('identifierLabel').textContent =
          'Head of Household Identifier';

        identifierInput.placeholder = 'Enter Head of Household Identifier';
      }

      if (insurance.value === 'rssb') {
        schemeInput.value = 'rama';
        identifierWrapper.classList.remove('d-none');

        document.getElementById('identifierLabel').textContent =
          'Card ID';

        identifierInput.placeholder = 'Enter RSSB Card ID';
      }


    });

    /* ================= MEMBER SELECTION ================= */
    membersSelect.addEventListener('change', () => {

      const selected = membersSelect.options[membersSelect.selectedIndex];
      if (!selected || !selected.value) return;

      const documentNumber = selected.dataset.document || '';
      const nationalId = selected.dataset.nationalId || '';
      alert('Selected document: ' + documentNumber + ', NID: ' + nationalId + ', Identifier: ' + identifierInput.value);

      /* =============================
        DOCUMENT TYPE DECISION
      ============================== */
      if (!documentNumber && nationalId === '0') {
        documentType.value = 'TEMPID';
        nida.value = '';
        nida.disabled = false;
        upid.disabled = false;

        fetchCitizen('TEMPID', '0' , identifierInput.value,'');

        statusBox.className = 'alert alert-warning';
        statusBox.textContent = 'No NID found — please register with TEMPID';
        statusBox.classList.remove('d-none');


        // return;
      } else {

        /* =============================
          NID → FETCH FROM HIE
        ============================== */
        documentType.value = 'NID';
        nida.disabled = false;
        upid.disabled = true;
        if (documentNumber) {
          fetchCitizen('NID', documentNumber, identifierInput.value, 'musa');
        }else if (nationalId && nationalId !== '0') {
          fetchCitizen('NID', nationalId, identifierInput.value, 'rssb');
        }
      }
    });

    /* ================= AJAX SUBMIT ================= */
    saveBtn.addEventListener('click', function() {

      form.classList.remove('was-validated');

      if (!form.checkValidity()) {
        form.classList.add('was-validated');
        return;
      }

      fetch('app/controllers/PatientController.php', {
          method: 'POST',
          body: new FormData(form)
        })
        .then(res => res.json())
        .then(data => {
          if (data.status === 'success') {
            alert('Patient saved successfully');
            form.reset();
            beneficiary.value = '';
            insurance.disabled = true;
            controlled.forEach(el => el.disabled = true);
            saveBtn.disabled = true;
          } else {
            alert(data.message || 'Failed to save patient');
          }
        })
        .catch(() => alert('Server error occurred'));
    });

    identifierInput.addEventListener('blur', () => {
      if (!identifierInput.value || !schemeInput.value) return;
      fetchEligibility();
    });

    function fetchEligibility() {
      statusBox.className = 'alert alert-info';
      statusBox.textContent = 'Checking eligibility...';
      statusBox.classList.remove('d-none');

      membersWrapper.classList.add('d-none');
      membersSelect.innerHTML = '';

      const url = `http://localhost/hie/medisoft/app/api/rssb_lookup.php?scheme=${schemeInput.value}&identifier=${identifierInput.value}`;

      fetch(url)
        .then(res => res.json())
        .then(json => {

          /* =========================
             HOUSEHOLD / AFFILIATE NOT FOUND
          ========================== */
          if (
            json.status === 'error' &&
            json.http === 404
          ) {
            statusBox.className = 'alert alert-warning';
            statusBox.innerHTML = `
          <strong>Not found.</strong><br>
          Please verify the identifier or confirm insurance enrollment.
        `;
            return;
          }

          /* =========================
             GENERAL ERROR
          ========================== */
          if (json.status !== 'success') {
            statusBox.className = 'alert alert-danger';
            statusBox.textContent = json.message || 'Eligibility check failed';
            return;
          }

          /* =========================
             NOT ELIGIBLE
          ========================== */
          if (!json.data.is_eligible) {
            statusBox.className = 'alert alert-danger';
            statusBox.textContent = 'Patient is not eligible';
            return;
          }

          /* =========================
             MUSA (CBHI) — MULTIPLE MEMBERS
          ========================== */
          if (schemeInput.value === 'cbhi') {
            populateCbhiMembers(json.data.details.members);
            statusBox.className = 'alert alert-success';
            statusBox.textContent = 'CBHI eligibility confirmed';
          }

          /* =========================
             RSSB (RAMA) — SINGLE PERSON
          ========================== */
          if (schemeInput.value === 'rama') {
            populateRssbMember(json.data.details);
            statusBox.className = 'alert alert-success';
            statusBox.textContent = 'RSSB eligibility confirmed';
          }
        })
        .catch(() => {
          statusBox.className = 'alert alert-danger';
          statusBox.textContent = 'Unable to reach insurance service';
        });
    }

    /* =========================
       CBHI MEMBERS
    ========================== */
    function populateCbhiMembers(members) {
      membersSelect.innerHTML = '<option value="">-- Select Member --</option>';

      members.forEach(m => {
        const opt = document.createElement('option');
        opt.value = m.memberId;
        opt.textContent = `${m.firstName} ${m.lastName} (${m.type})`;
        opt.dataset.document = m.documentNumber ?? '';
        membersSelect.appendChild(opt);
      });

      membersWrapper.classList.remove('d-none');
    }

    /* =========================
       RSSB SINGLE MEMBER
    ========================== */
    function populateRssbMember(d) {
      membersSelect.innerHTML = '<option value="">-- Select Member --</option>';

      const opt = document.createElement('option');
      opt.value = d.cardId;
      opt.textContent = `${d.firstName} ${d.lastName} (RSSB)`;
      opt.selected = true;

      opt.dataset.nationalId = d.nationalId;
      opt.dataset.gender = d.gender;
      opt.dataset.dob = d.dateOfBirth;

      membersSelect.appendChild(opt);
      membersWrapper.classList.remove('d-none');
    }

    /* =========================
       RESET UI
    ========================== */
    function resetUI() {
      identifierWrapper.classList.add('d-none');
      membersWrapper.classList.add('d-none');
      statusBox.classList.add('d-none');
      identifierInput.value = '';
      schemeInput.value = '';
      membersSelect.innerHTML = '';
    }

    /* =============================
      FETCH CITIZEN DATA FROM HIE
    ============================== */

    function fetchCitizen(documentTypeValue, documentNumberValue, identifierValue, insu) {
      const documentNumber = documentNumberValue;
      const documentType = documentTypeValue;

      // alert(documentType + ': ' + documentNumber + ' (Identifier: ' + identifierValue + ')' + ' (Insurance: ' + insu + ')');

      // if (!documentNumber) return;

      fetch(base_url + 'app/views/forms/fetch_citizen.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          documentType: documentType,
          documentNumber: documentNumber
        })
      })
      .then(res => res.json())
      .then(json => {
        if (json.status !== 'ok') {
          alert(json.message || 'Citizen not found');
          return;
        }

        const d = json.data;
        document.getElementById('nida').value = d.nid || d.documentNumber || '';
        document.getElementById('upid').value = d.upi || '';
        document.getElementById('familyName').value = d.surName || '';
        document.getElementById('givenName').value = d.postNames || '';
        document.getElementById('fatherName').value = d.fatherName || '';
        document.getElementById('motherName').value = d.motherName || '';
        document.getElementById('spouse').value = d.spouse || '';
        document.getElementById('sex').value = d.sex || '';
        if (d.dateOfBirth && d.dateOfBirth.includes('/')) {
          const parts = d.dateOfBirth.split('/');
          if (parts.length === 3) {
            document.getElementById('dob_day').value = parts[0];
            document.getElementById('dob_month').value = parts[1];
            document.getElementById('dob_year').value = parts[2];
          }
        }

        document.getElementById('marital').value = d.maritalStatus || '';
        document.getElementById('beneficiary').value = `${d.surName || ''} ${d.postNames || ''}`.trim();
        document.getElementById('insuranceNumber').value = identifierValue || '';
      })
      .catch(err => {
        console.error(err);
        alert('Failed to fetch citizen data');
      });
    }
  });