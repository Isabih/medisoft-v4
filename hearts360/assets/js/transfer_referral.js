document.addEventListener("DOMContentLoaded", function () {
  /*
  |--------------------------------------------------------------------------
  | INJECT SCOPED BOOTSTRAP CSS FOR MODAL
  |--------------------------------------------------------------------------
  */
  const style = document.createElement('style');
  style.innerHTML = `
    #referralModal {
        position: fixed; top: 0; left: 0; z-index: 10550; /* higher than careModal */
        width: 100%; height: 100%;
        overflow-x: hidden; overflow-y: auto;
        outline: 0;
        background: rgba(0,0,0,0.6);
        display: none;
    }
    #referralModal.show { display: block !important; }
    #referralModal .modal-dialog {
        position: relative; width: auto; margin: 1.75rem auto; max-width: 800px;
    }
    #referralModal .modal-content {
        position: relative; display: flex; flex-direction: column;
        width: 100%; pointer-events: auto;
        background-color: #fff; background-clip: padding-box;
        border: 1px solid rgba(0,0,0,.2); border-radius: .5rem; outline: 0;
        box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);
    }
    #referralModal .row { display: flex; flex-wrap: wrap; margin-right: -15px; margin-left: -15px; }
    #referralModal .col-md-6, #referralModal .col-md-4, #referralModal .col-md-8 {
        position: relative; width: 100%; padding-right: 15px; padding-left: 15px;
    }
    @media (min-width: 768px) {
        #referralModal .col-md-4 { flex: 0 0 33.333333%; max-width: 33.333333%; }
        #referralModal .col-md-6 { flex: 0 0 50%; max-width: 50%; }
        #referralModal .col-md-8 { flex: 0 0 66.666667%; max-width: 66.666667%; }
    }
    #referralModal .mb-3 { margin-bottom: 1rem; }
    #referralModal .form-control, #referralModal .select-consultation {
        display: block; width: 100%; padding: .375rem .75rem; font-size: 1rem;
        font-weight: 400; line-height: 1.5; color: #212529; background-color: #fff;
        background-clip: padding-box; border: 1px solid #ced4da;
        appearance: auto; border-radius: .25rem; transition: border-color .15s ease-in-out,box-shadow .15s ease-in-out;
    }
    #referralModal .form-label { margin-bottom: .5rem; display: inline-block; font-weight: 600; font-size: 0.9rem; color: #495057; }
    #referralModal .modal-header { display: flex; flex-shrink: 0; align-items: center; justify-content: space-between; padding: 1rem 1rem; border-bottom: 1px solid #dee2e6; border-top-left-radius: calc(.3rem - 1px); border-top-right-radius: calc(.3rem - 1px); }
    #referralModal .modal-title { margin-bottom: 0; line-height: 1.5; font-size: 1.25rem; font-weight: 600; color: #212529; }
    #referralModal .btn-close { box-sizing: content-box; width: 1em; height: 1em; padding: .25em .25em; color: #000; border: 0; border-radius: .25rem; opacity: .5; background: transparent url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23000'%3e%3cpath d='M.293.293a1 1 0 011.414 0L8 6.586 14.293.293a1 1 0 111.414 1.414L9.414 8l6.293 6.293a1 1 0 01-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 01-1.414-1.414L6.586 8 .293 1.707a1 1 0 010-1.414z'/%3e%3c/svg%3e") center/1em auto no-repeat; cursor: pointer; }
    #referralModal .modal-body { position: relative; flex: 1 1 auto; padding: 1.5rem; }
    #referralModal .modal-footer { display: flex; flex-wrap: wrap; flex-shrink: 0; align-items: center; justify-content: flex-end; padding: .75rem; border-top: 1px solid #dee2e6; border-bottom-right-radius: calc(.3rem - 1px); border-bottom-left-radius: calc(.3rem - 1px); gap: .5rem;}
    #referralModal .btn { display: inline-block; font-weight: 400; line-height: 1.5; color: #212529; text-align: center; text-decoration: none; vertical-align: middle; cursor: pointer; user-select: none; background-color: transparent; border: 1px solid transparent; padding: .375rem .75rem; font-size: 1rem; border-radius: .25rem; transition: color .15s ease-in-out,background-color .15s ease-in-out,border-color .15s ease-in-out,box-shadow .15s ease-in-out; }
    #referralModal .btn-primary { color: #fff; background-color: #0d6efd; border-color: #0d6efd; }
    #referralModal .btn-secondary { color: #fff; background-color: #6c757d; border-color: #6c757d; }
  `;
  document.head.appendChild(style);

  /*
  |--------------------------------------------------------------------------
  | ELEMENTS & SETUP
  |--------------------------------------------------------------------------
  */
  // Base URL pointing to Medisoft's API directory
  const BASE_URL = "../transfert/api/";  // module lives inside medisoft/

  const saveBtn = document.getElementById("saveReferralBtn");
  const referralReasonSelect = document.getElementById("referral_reason_id");
  const receivingFacilitySelect = document.getElementById("receiving_facility_id");
  const referringHealthCareProviderSelect = document.getElementById("referring_health_care_provider");
  const caregiverSelect = document.getElementById("caregiver_id");
  const caregiverContact = document.getElementById("caregiver_contact");

  if (!saveBtn) {
    console.warn("Referral modal elements not found. Modal will still initialize for display.");
  }

  /*
  |--------------------------------------------------------------------------
  | LOAD REFERENCE DATA FROM MEDISOFT
  |--------------------------------------------------------------------------
  */
  if (referralReasonSelect) {
    fetch(BASE_URL + "get_reference_reason.php")
      .then((response) => response.json())
      .then((data) => {
        referralReasonSelect.innerHTML = '<option value="">Select referral reason</option>';
        data.forEach((reason) => {
          const option = document.createElement("option");
          option.value = reason.id;
          option.textContent = reason.name;
          referralReasonSelect.appendChild(option);
        });
      }).catch((err) => console.warn("Could not load referral reasons:", err));
  }

  if (receivingFacilitySelect) {
    fetch(BASE_URL + "get_facilities.php")
      .then((response) => response.json())
      .then((data) => {
        receivingFacilitySelect.innerHTML = '<option value="">Select receiving facility</option>';
        data.forEach((facility) => {
          const option = document.createElement("option");
          option.value = facility.id;
          option.textContent = facility.name;
          receivingFacilitySelect.appendChild(option);
        });
      }).catch((err) => console.warn("Could not load facilities:", err));
  }

  if (referringHealthCareProviderSelect) {
    fetch(BASE_URL + "get_clinitian_post.php")
      .then((response) => response.json())
      .then((data) => {
        referringHealthCareProviderSelect.innerHTML = '<option value="">Select referring health care provider</option>';
        data.forEach((provider) => {
          const option = document.createElement("option");
          option.value = provider.id;
          option.textContent = provider.fullname;
          option.dataset.contact = provider.contact || "";
          referringHealthCareProviderSelect.appendChild(option);
        });
      }).catch((err) => console.warn("Could not load health care providers:", err));

    referringHealthCareProviderSelect.addEventListener("change", function () {
      const selectedOption = referringHealthCareProviderSelect.options[referringHealthCareProviderSelect.selectedIndex];
      if (caregiverContact) {
        caregiverContact.value = selectedOption.dataset.contact || "";
      }
    });
  }

  if (caregiverSelect) {
    fetch(BASE_URL + "get_clinitian_post.php")
      .then((response) => response.json())
      .then((data) => {
        caregiverSelect.innerHTML = '<option value="">Select caregiver</option>';
        data.forEach((caregiver) => {
          const option = document.createElement("option");
          option.value = caregiver.id;
          option.textContent = caregiver.fullname;
          option.dataset.contact = caregiver.contact || "";
          caregiverSelect.appendChild(option);
        });
      }).catch((err) => console.warn("Could not load caregivers:", err));

    caregiverSelect.addEventListener("change", function () {
      const selectedOption = caregiverSelect.options[caregiverSelect.selectedIndex];
      if (caregiverContact) {
        caregiverContact.value = selectedOption.dataset.contact || "";
      }
    });
  }

  /*
  |--------------------------------------------------------------------------
  | CHECK INSURANCE ELIGIBILITY
  |--------------------------------------------------------------------------
  */
  async function checkInsuranceEligibility(patientId) {
    return null;
  }

  /*
  |--------------------------------------------------------------------------
  | HANDLE HEARTS360 TRANSFER DROPDOWN TO OPEN THIS MODAL
  |--------------------------------------------------------------------------
  */
  const transferTypeSelect = document.getElementById('transferType');
  if (transferTypeSelect) {
    transferTypeSelect.addEventListener('change', function() {
      if (this.value === 'Referral to hospital') {
        console.log("Transfer type changed to: Referral to hospital - opening modal");
        
        // Populate patient info into the modal
        if (window.currentCarePatient) {
          const form = document.getElementById("referralForm");
          if (form && form.elements['client_id']) {
            form.elements['client_id'].value = window.currentCarePatient.id;
            console.log("Patient ID populated:", window.currentCarePatient.id);
          }
          
          // SET THE TITLE ACCORDING TO USER'S SCREENSHOT
          const modalTitle = document.getElementById('referralModalTitle');
          if(modalTitle) {
              const medisoftId = window.currentCarePatient.medisoft_patient_id || window.currentCarePatient.id;
              const patientName = window.currentCarePatient.full_name || window.currentCarePatient.patient_name || "Unknown";
              modalTitle.innerText = `Code: ${medisoftId} - Patient: ${patientName} service: 10`;
          }
        }
        
        // Show the modal
        const referralModalEl = document.getElementById('referralModal');
        if (!referralModalEl) {
          console.error("Referral modal element not found!");
          return;
        }

        referralModalEl.removeAttribute('aria-hidden');
        referralModalEl.setAttribute('aria-modal', 'true');
        
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            try {
              const modalInstance = new bootstrap.Modal(referralModalEl, { backdrop: 'static', keyboard: false });
              modalInstance.show();
              console.log("Modal shown using Bootstrap Modal");
            } catch (err) {
              console.warn("Bootstrap Modal error, using fallback:", err);
              referralModalEl.classList.add('show');
              referralModalEl.style.display = 'block';
              referralModalEl.style.zIndex = '10550';
              document.body.style.overflow = 'hidden';
            }
        } else {
            referralModalEl.classList.add('show');
            referralModalEl.style.display = 'block';
            referralModalEl.style.visibility = 'visible';
            referralModalEl.style.zIndex = '10550';
            referralModalEl.setAttribute('aria-modal', 'true');
            document.body.style.overflow = 'hidden';
        }
      }
    });
  } else {
    console.warn("Transfer type dropdown not found");
  }

  // Handle manual close if fallback used
  document.querySelectorAll('#referralModal [data-bs-dismiss="modal"]').forEach(btn => {
      btn.addEventListener('click', () => {
          const modal = document.getElementById('referralModal');
          if(modal) {
              modal.classList.remove('show');
              modal.style.display = 'none';
              modal.setAttribute('aria-hidden', 'true');
              document.body.style.overflow = '';
          }
      });
  });

  window.closeReferralModal = function() {
      const modal = document.getElementById('referralModal');
      if (modal) {
          if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
              const instance = bootstrap.Modal.getInstance(modal);
              if (instance) {
                  instance.hide();
              } else {
                  modal.classList.remove('show');
                  modal.style.display = 'none';
              }
          } else {
              modal.classList.remove('show');
              modal.style.display = 'none';
          }
          modal.setAttribute('aria-hidden', 'true');
          document.body.style.overflow = '';
          console.log("Referral modal closed");
      }
  };

  /*
  |--------------------------------------------------------------------------
  | SAVE REFERRAL (TO HEARTS360 API)
  |--------------------------------------------------------------------------
  */
  if (saveBtn) {
    saveBtn.addEventListener("click", function () {
      let form = document.getElementById("referralForm");
      let formData = new FormData(form);

      // Make sure we have patient ID populated
      if (window.currentCarePatient && window.currentCarePatient.id) {
          formData.set('client_id', window.currentCarePatient.id);
      }
      
      // Set service to 10 for NCD/Hearts360
      formData.set('service', '10');

      document.querySelectorAll("#referralForm .is-invalid").forEach((el) => {
        el.classList.remove("is-invalid");
      });
      document.querySelectorAll("#referralForm .invalid-feedback").forEach((el) => {
        el.remove();
      });

      const hearts360ApiUrl = "api/transfer-referral.php";

      function parseApiJson(rawText) {
        try {
          return JSON.parse(rawText);
        } catch (e) {
          const s = String(rawText || '');
          const start = s.indexOf('{');
          const end = s.lastIndexOf('}');
          if (start !== -1 && end !== -1 && end > start) {
            return JSON.parse(s.slice(start, end + 1));
          }
          throw e;
        }
      }

      fetch(hearts360ApiUrl, {
        method: "POST",
        body: formData,
      })
        .then(async (response) => {
          const rawText = await response.text();
          try {
            return parseApiJson(rawText);
          } catch (e) {
            throw new Error("Invalid JSON returned from API.\\n\\nRAW RESPONSE:\\n" + rawText);
          }
        })
        .then((data) => {
          let alertBox = document.getElementById("referralAlert");
          alertBox.classList.remove("d-none");

          if (data.status === "success") {
            alertBox.className = "alert alert-success";
            let msg = data.message;
            if (data.diag_warning) {
              msg += "<br><small class='text-warning'>" + data.diag_warning + "</small>";
            }
            alertBox.innerHTML = msg;
            form.reset();
            
            setTimeout(() => {
                const modal = document.getElementById('referralModal');
                if(modal && modal.classList.contains('show')) {
                    modal.classList.remove('show');
                    modal.style.display = 'none';
                }
            }, 2000);

          } else {
            alertBox.className = "alert alert-danger";
            if (data.errors && Array.isArray(data.errors)) {
              alertBox.innerHTML = "Please correct highlighted fields";
              data.errors.forEach((error) => {
                const fieldMap = {
                    "Client ID": "client_id",
                    "Referral type": "referral_type",
                    "Referral date": "referral_date",
                    "Referral reason": "referral_reason_id",
                    "Receiving facility": "receiving_facility_id",
                    "Referral status": "referral_status",
                    "Insurance type": "insurance_type",
                    "Service type": "service_type",
                    "Referring Health Care Provider": "referring_health_care_provider"
                };
                
                for (const [key, name] of Object.entries(fieldMap)) {
                    if (error.includes(key)) {
                        showFieldError(document.querySelector(`[name="${name}"]`), error);
                    }
                }
              });
            } else {
              alertBox.innerHTML = data.message || "Unknown error occurred";
            }
          }
        })
        .catch((error) => {
          let alertBox = document.getElementById("referralAlert");
          alertBox.className = "alert alert-danger";
          alertBox.classList.remove("d-none");
          alertBox.innerHTML = `<strong>Server Error</strong><br><br><pre style="white-space: pre-wrap; font-size: 13px; margin:0;">${error.message}</pre>`;
        });
    });
  } else {
    console.warn("Save Referral button not found on this page");
  }
});

function showFieldError(field, message) {
  if (!field) return;
  field.classList.add("is-invalid");
  let errorDiv = document.createElement("div");
  errorDiv.className = "invalid-feedback";
  errorDiv.innerText = message;
  field.parentNode.appendChild(errorDiv);
}
