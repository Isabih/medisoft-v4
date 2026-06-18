document.addEventListener("DOMContentLoaded", function () {
  /*
  |--------------------------------------------------------------------------
  | ELEMENTS
  |--------------------------------------------------------------------------
  */
  // get location from BASE_URL:<?= BASE_URL ?>
  const BASE_URL = base_url; // Assuming base_url is defined globally in your PHP template

  const saveBtn = document.getElementById("saveReferralBtn");

  const referralReasonSelect = document.getElementById("referral_reason_id");

  // receiving_facility_id select element is missing in the form, so we won't load facilities for now
  const receivingFacilitySelect = document.getElementById("receiving_facility_id");

  const caregiverSelect = document.getElementById("caregiver_id");

  const caregiverContact = document.getElementById("caregiver_contact");

  /*
  |--------------------------------------------------------------------------
  | LOAD REFERRAL REASONS
  |--------------------------------------------------------------------------
  */

  fetch(BASE_URL + "../transfert/api/get_reference_reason.php")
    .then((response) => response.json())

    .then((data) => {
      referralReasonSelect.innerHTML =
        '<option value="">Select referral reason</option>';

      data.forEach((reason) => {
        const option = document.createElement("option");

        option.value = reason.id;

        option.textContent = reason.name;

        referralReasonSelect.appendChild(option);
      });
    })

    .catch((error) => {
      console.error("Failed to load referral reasons:", error);
    });

  

  /*
  |--------------------------------------------------------------------------
  | LOAD FACILITIES
  |--------------------------------------------------------------------------
  */

  fetch(BASE_URL + "../transfert/api/get_facilities.php")
    .then((response) => response.json())
    .then((data) => {
      receivingFacilitySelect.innerHTML = '<option value="">Select receiving facility</option>';

      data.forEach((facility) => {
        const option = document.createElement("option");
        option.value = facility.id;
        option.textContent = facility.name;
        receivingFacilitySelect.appendChild(option);
      });
    })
    .catch((error) => {
      console.error("Failed to load facilities:", error);
    });

  /*
  |--------------------------------------------------------------------------
  | LOAD CAREGIVERS
  |--------------------------------------------------------------------------
  */

  fetch(BASE_URL + "../transfert/api/get_clinitian_post.php")
    .then((response) => response.json())

    .then((data) => {
      caregiverSelect.innerHTML = '<option value="">Select caregiver</option>';

      data.forEach((caregiver) => {
        const option = document.createElement("option");

        option.value = caregiver.id;

        option.textContent = caregiver.fullname;

        /*
        |--------------------------------------------------------------------------
        | SAVE CONTACT INSIDE OPTION
        |--------------------------------------------------------------------------
        */

        option.dataset.contact = caregiver.contact ?? "";

        caregiverSelect.appendChild(option);
      });
    })

    .catch((error) => {
      console.error("Failed to load caregivers:", error);
    });

  /*
  |--------------------------------------------------------------------------
  | AUTO FILL CAREGIVER CONTACT
  |--------------------------------------------------------------------------
  */

  caregiverSelect.addEventListener("change", function () {
    const selectedOption =
      caregiverSelect.options[caregiverSelect.selectedIndex];

    caregiverContact.value = selectedOption.dataset.contact || "";
  });

  /*
  |--------------------------------------------------------------------------
  | SAVE REFERRAL
  |--------------------------------------------------------------------------
  */

  saveBtn.addEventListener("click", function () {
    let form = document.getElementById("referralForm");

    let formData = new FormData(form);

    /*
    |--------------------------------------------------------------------------
    | REMOVE OLD ERRORS
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll(".is-invalid").forEach((el) => {
      el.classList.remove("is-invalid");
    });

    document.querySelectorAll(".invalid-feedback").forEach((el) => {
      el.remove();
    });

    /*
    |--------------------------------------------------------------------------
    | DEBUG FORM DATA
    |--------------------------------------------------------------------------
    */

    console.log("========= FORM DATA =========");

    for (let pair of formData.entries()) {
      console.log(pair[0] + ": " + pair[1]);
    }

    /*
    |--------------------------------------------------------------------------
    | FETCH API
    |--------------------------------------------------------------------------
    */

    fetch(BASE_URL + "../transfert/api/insert_referral.php", {
      method: "POST",

      body: formData,
    })
      .then(async (response) => {
        console.log("STATUS:", response.status);

        const rawText = await response.text();

        console.log("========= RAW RESPONSE =========");

        console.log(rawText);

        /*
        |--------------------------------------------------------------------------
        | TRY PARSE JSON
        |--------------------------------------------------------------------------
        */

        try {
          return JSON.parse(rawText);
        } catch (e) {
          throw new Error(
            "Invalid JSON returned from API.\n\n" + "RAW RESPONSE:\n" + rawText,
          );
        }
      })

      .then((data) => {
        console.log("========= JSON DATA =========");

        console.log(data);

        let alertBox = document.getElementById("referralAlert");

        alertBox.classList.remove("d-none");

        /*
        |--------------------------------------------------------------------------
        | SUCCESS
        |--------------------------------------------------------------------------
        */

        if (data.status === "success") {
          alertBox.className = "alert alert-success";

          let msg = data.message;
          if (data.diag_warning) {
            msg += "<br><small class='text-warning'>" + data.diag_warning + "</small>";
          }
          alertBox.innerHTML = msg;

          form.reset();
        } else {
          /*
          |--------------------------------------------------------------------------
          | VALIDATION ERRORS
          |--------------------------------------------------------------------------
          */

          alertBox.className = "alert alert-danger";

          if (data.errors) {
            alertBox.innerHTML = "Please correct highlighted fields";

            data.errors.forEach((error) => {
              /*
              |--------------------------------------------------------------------------
              | CLIENT ID
              |--------------------------------------------------------------------------
              */

              if (error.includes("Client ID")) {
                let field = document.querySelector('[name="client_id"]');

                showFieldError(field, error);
              }

              /*
              |--------------------------------------------------------------------------
              | REFERRAL TYPE
              |--------------------------------------------------------------------------
              */

              if (error.includes("Referral type")) {
                let field = document.querySelector('[name="referral_type"]');

                showFieldError(field, error);
              }

              /*
              |--------------------------------------------------------------------------
              | REFERRAL DATE
              |--------------------------------------------------------------------------
              */

              if (error.includes("Referral date")) {
                let field = document.querySelector('[name="referral_date"]');
                showFieldError(field, error);
              }

              /*
              |--------------------------------------------------------------------------
              | REFERRAL REASON
              |--------------------------------------------------------------------------
              */

              if (error.includes("Referral reason")) {
                let field = document.querySelector(
                  '[name="referral_reason_id"]',
                );

                showFieldError(field, error);
              }

             /*
              |--------------------------------------------------------------------------
              | RECEIVING FACILITY
              |--------------------------------------------------------------------------
              */

              if (error.includes("Receiving facility")) {
                let field = document.querySelector('[name="receiving_facility_id"]');

                showFieldError(field, error);
              }

              /*
              |--------------------------------------------------------------------------
              | REFERRAL STATUS
              |--------------------------------------------------------------------------
              */

              if (error.includes("Referral status")) {
                let field = document.querySelector('[name="referral_status"]');

                showFieldError(field, error);
              }

              /*
              |--------------------------------------------------------------------------
              | INSURANCE TYPE
              |--------------------------------------------------------------------------
              */

              if (error.includes("Insurance type")) {
                let field = document.querySelector('[name="insurance_type"]');

                showFieldError(field, error);
              }

              /*
              |--------------------------------------------------------------------------
              | SERVICE TYPE
              |--------------------------------------------------------------------------
              */

              if (error.includes("Service type")) {
                let field = document.querySelector('[name="service_type"]');

                showFieldError(field, error);
              }
            });
          } else {
            alertBox.innerHTML = data.message || "Unknown error occurred";
          }
        }
      })

      .catch((error) => {
        console.error("========= FETCH ERROR =========");

        console.error(error);

        let alertBox = document.getElementById("referralAlert");

        alertBox.className = "alert alert-danger";

        alertBox.classList.remove("d-none");

        alertBox.innerHTML = `
          <strong>Server Error</strong><br><br>
          <pre style=" white-space: pre-wrap; font-size: 13px; margin:0; ">${error.message}</pre>`;
      });
  });
});

/*
|--------------------------------------------------------------------------
| SHOW FIELD ERROR
|--------------------------------------------------------------------------
*/

function showFieldError(field, message) {
  if (!field) {
    console.warn("Field not found for error:", message);

    return;
  }

  field.classList.add("is-invalid");

  let errorDiv = document.createElement("div");

  errorDiv.className = "invalid-feedback";

  errorDiv.innerText = message;

  field.parentNode.appendChild(errorDiv);
}
