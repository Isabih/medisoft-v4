<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
</head>

<body>
  <div class="container-fluid py-4">
    <!-- Hidden current entry id (set after first insert) -->
    <input type="hidden" id="entry_id" value="">


  </div>


  <div>

    <div class="card mb-4">


    </div>

    <!-- ==================== NEW SECTION ==================== -->
    <div class="card mb-4 shadow-sm">
      <div class="card-header d-flex align-items-center justify-content-between">

      </div>
      <div class="card-body p-3">
        <div class="table-responsive">
          <table id="Tableh" class="table table-bordered table-sm table-hover align-middle text-center">
            <thead class="thead-light">
              <tr class="small">
                <th>Pregnancy<br>No</th>
                <th>Delivery or<br>Termination Year</th>
                <th>Number<br>of<br>Babies in utero</th>
                <th>Gestational<br>Age at Birth</th>
                <th>Mode of<br>Delivery</th>
                <th>Hypert<br>ension<br>Disorders</th>
                <th>Antepartum<br>or<br>Postpartum Bleeding</th>
                <th>Outcome of<br>Pregnancy</th>
                <th>Weight<br>at<br>Birth (kg)</th>
                <th>Child Alive Now</th>
                <th>Child Death<br>Time (Months)</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><input type="number" class="form-control form-control-sm"></td>
                <td><input type="text" class="form-control form-control-sm"></td>
                <td><input type="text" class="form-control form-control-sm"></td>
                <td><input type="text" class="form-control form-control-sm"></td>
                <td><input type="text" class="form-control form-control-sm"></td>
                <td><input type="text" class="form-control form-control-sm"></td>
                <td><input type="text" class="form-control form-control-sm"></td>
                <td><input type="text" class="form-control form-control-sm"></td>
                <td><input type="number" class="form-control form-control-sm"></td>
                <td><input type="text" class="form-control form-control-sm"></td>
                <td><input type="number" class="form-control form-control-sm"></td>
              </tr>
            </tbody>
          </table>
        </div>

        <button id="addRowBtn" class="btn btn-primary btn-sm mt-2">
          Add Row
        </button>
      </div>
    </div>

    <script>
      document.addEventListener("DOMContentLoaded", function() {
        const addRowBtn = document.getElementById('addRowBtn');

        addRowBtn.addEventListener('click', function() {
          const table = document.getElementById('Tableh').getElementsByTagName('tbody')[0];
          const firstRow = table.rows[0];

          if (!firstRow) return; // safety check

          const newRow = firstRow.cloneNode(true);
          newRow.querySelectorAll('input').forEach(input => input.value = '');
          table.appendChild(newRow);
        });
      });
    </script>

    <div class="container-fluid py-4">
      <input type="hidden" id="entry_id" value="">


    </div>

    <script>
      const visitWeeks = {
        1: 12,
        2: 20,
        3: 26,
        4: 30,
        5: 34,
        6: 36,
        7: 38,
        8: 40
      };

      const visitNumber = document.getElementById("visit_number");
      const followupInput = document.getElementById("followup_date");
      const rendezvousInput = document.getElementById("rendezvous_date");

      visitNumber.addEventListener("change", () => {
        const today = new Date();
        const visit = parseInt(visitNumber.value);
        if (!visit || visit === 8) {
          followupInput.value = "";
          rendezvousInput.value = "";
          return;
        }

        // Difference in weeks between current and next visit
        const currentWeeks = visitWeeks[visit];
        const nextWeeks = visitWeeks[visit + 1];
        const diffWeeks = nextWeeks - currentWeeks;

        const followupDate = new Date(today);
        followupDate.setDate(today.getDate() + diffWeeks * 7);

        // Format to YYYY-MM-DD
        const formattedDate = followupDate.toISOString().split("T")[0];
        followupInput.value = formattedDate;
        rendezvousInput.value = formattedDate;
      });
    </script>


    <div class="container-fluid py-4">
      <!-- Hidden current entry id (set after first insert) -->
      <input type="hidden" id="entry_id" value="">


    </div>

    <script>
      document.addEventListener("DOMContentLoaded", () => {
        // ===== Existing LMP → EDD & Weeks Calculation =====
        const lmpInput = document.getElementById('lmp');
        const eddInput = document.getElementById('edd');
        const weeksInput = document.getElementById('pregWeeks');

        const today = new Date();
        const minLMP = new Date(today);
        minLMP.setDate(minLMP.getDate() - (42 * 7)); // 42 weeks ago
        const maxLMP = today;

        lmpInput.min = minLMP.toISOString().split('T')[0];
        lmpInput.max = maxLMP.toISOString().split('T')[0];

        lmpInput.addEventListener('change', function() {
          const lmpDate = new Date(this.value);
          if (!this.value) return;

          if (lmpDate > today || lmpDate < minLMP) {
            alert("LMP must be ≤ today and not earlier than 42 weeks ago.");
            this.value = '';
            eddInput.value = '';
            weeksInput.value = '';
            return;
          }

          // Calculate EDD = LMP + 280 days (40 weeks)
          const eddDate = new Date(lmpDate);
          eddDate.setDate(eddDate.getDate() + 280);
          eddInput.value = eddDate.toISOString().split('T')[0];

          // Calculate pregnancy weeks so far
          const diffDays = Math.floor((today - lmpDate) / (1000 * 60 * 60 * 24));
          const weeks = Math.floor(diffDays / 7);
          const days = diffDays % 7;
          weeksInput.value = `${weeks} weeks ${days} days`;

          // Set EDD limits
          const minEDD = today;
          const maxEDD = new Date(today);
          maxEDD.setDate(maxEDD.getDate() + (42 * 7));
          eddInput.min = minEDD.toISOString().split('T')[0];
          eddInput.max = maxEDD.toISOString().split('T')[0];
        });

        // ===== NEW: Ultrasound Show/Hide Logic =====
        const ultrasoundSelect = document.getElementById('ultrasoundSelect');
        const ultrasoundDetails = document.getElementById('ultrasoundDetails');

        ultrasoundSelect.addEventListener('change', function() {
          if (this.value === 'y') {
            ultrasoundDetails.style.display = 'flex'; // show the fields
            ultrasoundDetails.classList.add('row', 'g-3');
          } else {
            ultrasoundDetails.style.display = 'none'; // hide the fields
          }
        });
      });
    </script>


    <div class="container-fluid py-4">
      <!-- Hidden current entry id (set after first insert) -->
      <input type="hidden" id="entry_id" value="">

      <div class="card mb-4">

      </div>





      <div class="container-fluid py-4">

      </div>

      <script>
        const vaccinationForm = document.getElementById('vaccinationForm');
        const vaccinationTableBody = document.querySelector('#vaccinationTable tbody');
        let vaccineRowCount = 0;

        vaccinationForm.addEventListener('submit', function(e) {
          e.preventDefault();
          vaccineRowCount++;

          const date = document.getElementById('vaccine_date').value;
          const vaccine = document.getElementById('vaccine_name').value;
          const dosage = document.getElementById('vaccine_dosage').value;
          const practitioner = document.getElementById('vaccine_practitioner').value;

          // Add new row
          const row = vaccinationTableBody.insertRow();
          row.innerHTML = `
      <td>${vaccineRowCount}</td>
      <td>${date}</td>
      <td>${vaccine}</td>
      <td>${dosage}</td>
      <td>${practitioner}</td>
    `;

          // Reset form & close modal
          vaccinationForm.reset();
          const modalInstance = bootstrap.Modal.getInstance(document.getElementById('vaccinationModal'));
          modalInstance.hide();
        });
      </script>






      <div class="container-fluid py-4">
        <!-- Hidden current entry id (set after first insert) -->
        <input type="hidden" id="entry_id" value="">











        <div class="container-fluid py-4">
          <!-- Hidden current entry id (set after first insert) -->
          <input type="hidden" id="entry_id" value="">




          <div class="container-fluid py-4">
            <!-- Hidden current entry id (set after first insert) -->
            <input type="hidden" id="entry_id" value="">

            <div class="card mb-4">


            </div>






            <div class="container-fluid py-4">
              <!-- Hidden current entry id (set after first insert) -->
              <input type="hidden" id="entry_id" value="">







              <div class="container-fluid py-4">
                <!-- Hidden current entry id (set after first insert) -->
                <input type="hidden" id="entry_id" value="">





                <div class="container-fluid py-4">
                  <!-- Hidden current entry id (set after first insert) -->
                  <input type="hidden" id="entry_id" value="">



</body>

</html>