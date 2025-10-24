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

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>1.	Information on Provider</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
              <label class="form-label">Enter the healthcare practitioner’s ID or title:</label>
              <input type="text" class="form-control" name="practitioner_id" placeholder="e.g., Dr. John Doe, Nurse Jane Smith">
            </div>

 <div class="col-md-6">
              <label class="form-label">Enter the full name of the healthcare practitioner:</label>
              <input type="text" class="form-control" name="practitioner_name" placeholder="e.g., Dr. John Doe, Nurse Jane Smith">
            </div>

            <div class="col-md-6">
              <label class="form-label">Select the Patient’s catchment area:</label>
              <input type="text" class="form-control" name="catchment_area" placeholder="Zone">
            </div>
</div>

          </div>		 
		

    
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>2.	General Information of Pregnant Woman</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
             <label class="form-label">Has the patient ever had any surgical history, cervical trauma, or cerclage?</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div>
			 <div class="col-md-6">
              <label class="form-label">Does the patient have a history of gynecological problems?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
            </div>

             <div class="col-md-6">
              <label class="form-label">Is the patient currently taking any medication??</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
            </div>

             <div class="col-md-6">
              <label class="form-label">Please specify medication the patient is currently taking</label>
          <input type="text" class="form-control">
            </div>
       
          
           <div class="col-md-6">
              <label class="form-label">Does the patient have a history of diabetes?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
            </div>

             <div class="col-md-6">
              <label class="form-label">Does the patient currently taking medication to control their blood glucose?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
            </div>
	
</div>
		</div>

</div>

<div class="card mb-4">
		
		<div class="card-body">
			<div class="row g-3">
				   <div class="col-md-6">
              <label class="form-label">Please specify medication the patient is currently taking for diabetes</label>
          <input type="text" class="form-control">
            </div>
			 <div class="col-md-6">
              <label class="form-label">Does the patient have a history of lung or respiratory diseases such as COPD, asthma or TB?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
            </div>
            <div class="col-md-6">
	   <label class="form-label">Does the patient currently have or have a history of hypertension?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
            </div>

                <div class="col-md-6">
	   <label class="form-label">Does the patient currently taking medication to control their blood pressure</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
            </div>
             <div class="col-md-6">
              <label class="form-label">Please specify medication </label>
          <input type="text" class="form-control">
            </div>


<div class="col-md-6">
	   <label class="form-label">Does the patient known to have any mental illnesse?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
            </div>

<div class="col-md-6">
	   <label class="form-label">Does the patient have a history of kidney problems?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
            </div>


<div class="col-md-6">
	   <label class="form-label">Does the patient have a history of heart disease?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
            </div>

            
<div class="col-md-6">
	   <label class="form-label">Please specify the type of heart diseases</label>
          <select class="form-control mb-2"  required>
                            <option value="y">	Rheumatic Heart Disease</option>
                            <option value="n">Ischemic Heart Disease</option>
                             <option value="un">Cardiomyopathy</option>
                             <option value="un">	Congenital Heart Disease</option>
                              <option value="un">Others</option>
                            
                        </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Please specify medication the patient is currently taking for heart disease </label>
          <input type="text" class="form-control">
            </div>

            
<div class="col-md-6">
	   <label class="form-label">Does the patient have any known medical allergies?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
            </div>
 <div class="col-md-6">
              <label class="form-label">Specify the allergies the patient currently have or had </label>
          <input type="text" class="form-control">
            </div>

             </div>
              </div>
              </div>
              </div>


              <div class="card mb-4">
	
			<div class="row g-3">
				<div class="col-md-6">
	   <label class="form-label">Does the patient consume alcohol?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
		</div>

    		<div class="col-md-6">
	   <label class="form-label">Does the patient use tobacco?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                             <option value="un">Unknown</option>
                            
                        </select>
		</div>
 		<div class="col-md-6">
	   <label class="form-label">HIV test result:</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Negative</option>
                            <option value="n">Positive</option>
                             <option value="un">Unknown</option>
                            
                        </select>
		</div>


      		<div class="col-md-6">
	   <label class="form-label">TORCH screening result:</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Negative</option>
                            <option value="n">Positive</option>
                             <option value="un">Unknown</option>
                            
                        </select>
		</div>

    <div class="col-md-6">
	   <label class="form-label">Has the patient been screened for sexually transmitted infections (STIs)?</label>
          <select class="form-control mb-2"  required>
                            <option value="y">Negative</option>
                            <option value="n">Positive</option>
                             <option value="un">Unknown</option>
                            
                        </select>
		</div></div>
    
<div class="card-header d-flex align-items-center justify-content-between">
			<span>3.Detailed information on previous pregnanciesn</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
             <label class="form-label">Has the patient ever had a premature delivery (< 37 weeks)</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div>
             <div class="col-md-6">
             <label class="form-label">Has the patient ever delivered a baby weighing ≥ 4 kg?</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div>

             <div class="col-md-6">
             <label class="form-label">Has the patient ever had a pregnancy with congenital fetal malformation?</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div>


                <div class="col-md-6">
             <label class="form-label">Has the patient experienced any hypertension disorders during pregnancy (e.g., pre-eclampsia, eclampsia)?</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div>

                  
              </div>
              </div></div>
              <div>

              <div class="card mb-4">
	
			<div class="row g-3">
				   <div class="col-md-6">
             <label class="form-label">Has the patient had a previous cesarean section?</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div>
              <div class="col-md-6">
             <label class="form-label">Has the patient ever had a multiple pregnancy (twins or more)?</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div>
             <div class="col-md-6">
             <label class="form-label">Has the patient had a stillbirth or neonatal death?</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div>
               <div class="col-md-6">
             <label class="form-label">Has the patient ever experienced antepartum or postpartum hemorrhage?</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div>

                <div class="col-md-6">
             <label class="form-label">Has the patient had recurrent pregnancy loss (three or more miscarriages)?</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div>
            
                <div class="col-md-6">
             <label class="form-label">Did the patient use any family planning method before this pregnancy?</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div>
             <div class="col-md-6">
             <label class="form-label">Has the patient ever delivered a term newborn weighing < 2.5 kg?</label>
            <select class="form-control mb-2"  required>
                            <option value="y">Yes</option>
                            <option value="n">No</option>
                            <option value="un">Unknown</option>
                            
                            
                        </select>
            </div></div></div>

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
	<!-- Hidden current entry id (set after first insert) -->
	<input type="hidden" id="entry_id" value="">

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Information on ANC Contacts</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
			 <div class="col-md-6">
                    <div class="form-group">
                        <label>Visit Type</label>
                        <select class="form-control mb-2" id="visit_type" name="visit_type" required>
                            <option value="1">Routine ANC Checkup (Standard)</option>
                            <option value="2">Visit due to Health Concern (Non-standard)</option>
                            <option value="3">Continuing Care Visit (Non-Standard)</option>
                        </select>
                    </div>
 <div class="form-group">
                        <label>If Visit type is Continuing Care (3)</label>
                        <input type="text" class="form-control" placeholder="Specify Health Concern Details">
                    </div>

                    <div class="form-group">
                        <label>Number of Visits During Pregnancy</label>
                        <select class="form-control mb-2" id="visit_number" name="visit_number" required>
                            <option value="1">First</option>
                            <option value="2">Second</option>
                            <option value="3">Third</option>
                            <option value="4">Fourth</option>
                            <option value="5">Fifth</option>
                            <option value="6">Sixth</option>
                            <option value="7">Seventh</option>
                            <option value="8">Eighth</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Followup Date</label>
                        <input type="date" class="form-control">
                    </div>
                    
                </div>

  <div class="col-md-6">
              <label class="form-label">Rendezvous</label>
              <input type="date" class="form-control" >
<br>
                 <label class="form-label">Healthcare practitioner’s ID or title:s</label>
              <select select class="form-control mb-2" required>
        <option value="1">Dynamically Populated </option>
        <option value="2">based on Logged in User</option>
    </select>

<br>
    <label class="form-label">Is the pregnancy considered risky?</label>
              <select select class="form-control mb-2" required>
        <option value="y">yes </option>
        <option value="n">no</option>
        <option value="un">Unkwon</option>
    </select>
<br>

     <label class="form-label">Consultation Type</label>
              <select select class="form-control mb-2" required>
        <option value="y">Consultation by nurse A1 </option>
        <option value="n">Consultation by nurse A2</option>
        <option value="un">Consultation by midwife</option>
        <option value="un">Consultation by clinician </option>
        <option value="un">Consultation by doctor</option>
    </select>
            </div>
<div>
  
          </div>		 
		</div>
	</div></div>
<div class="container-fluid py-4">
  <!-- Hidden current entry id (set after first insert) -->
  <input type="hidden" id="entry_id" value="">

  <div class="card mb-4 shadow-sm">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span class="fw-bold small">Ultrasound Report</span>
    </div>

    <div class="card-body">
      <div class="row g-3">

        <!-- LMP -->
        <div class="col-md-6">
          <label for="lmp" class="form-label">LMP (Last Menstrual Period)</label>
          <input type="date" id="lmp" class="form-control" required>
          <small class="form-text text-muted">
            Must be ≤ today and not earlier than 42 weeks before today.
          </small>
        </div>

        <!-- EDD -->
        <div class="col-md-6">
          <label for="edd" class="form-label">EDD (Expected Due Date)</label>
          <input type="date" id="edd" class="form-control" required readonly>
          <small class="form-text text-muted">
            Must be ≥ today and not more than 42 weeks in the future.
          </small>
        </div>

        <!-- Pregnancy Weeks -->
        <div class="col-md-6">
          <label for="pregWeeks" class="form-label">Pregnancy Week(s)</label>
          <input type="text" id="pregWeeks" class="form-control" readonly>
        </div>

        <!-- Ultrasound -->
        <div class="col-md-6">
          <label class="form-label">Ultrasound</label>
          <select class="form-control mb-2" required>
            <option value="y">Yes</option>
            <option value="n">No</option>
            <option value="un">Unknown</option>
          </select>
        </div>

        <!-- Ultrasound Results -->
        <div class="col-md-6">
          <label class="form-label">Ultrasound Results</label>
          <input type="date" class="form-control">
        </div>

        <div class="col-md-6">
          <label class="form-label">Pregnancy Location</label>
          <select class="form-control mb-2" required>
            <option value="y">Intrauterine</option>
            <option value="n">Ectopic</option>
            <option value="un">Not visualised</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Ultrasound Comment</label>
          <input type="text" class="form-control">
        </div>

        <div class="col-md-6">
          <label class="form-label">Estimated Fetal Weight Data</label>
          <input type="number" class="form-control">
        </div>

        <div class="col-md-6">
          <label class="form-label">Number of Fetuses</label>
          <input type="number" class="form-control">
        </div>

        <div class="col-md-6">
          <label class="form-label">Fetal Presentation</label>
          <select class="form-control mb-2" required>
            <option value="y">Cephalic</option>
            <option value="n">Breech</option>
            <option value="un">Transverse</option>
            <option value="un">Oblique</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Placental Location</label>
          <select class="form-control mb-2" required>
            <option value="y">Fundal</option>
            <option value="n">Anterior</option>
            <option value="un">Posterior</option>
            <option value="un">Low-Lying</option>
            <option value="un">Placenta Previa</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Crown Rump Length</label>
          <input type="text" class="form-control">
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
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

    // Set EDD limits (must be ≥ today and ≤ 42 weeks in future)
    const minEDD = today;
    const maxEDD = new Date(today);
    maxEDD.setDate(maxEDD.getDate() + (42 * 7));
    eddInput.min = minEDD.toISOString().split('T')[0];
    eddInput.max = maxEDD.toISOString().split('T')[0];
  });
});
</script>



<div class="container-fluid py-4">
	<!-- Hidden current entry id (set after first insert) -->
	<input type="hidden" id="entry_id" value="">

	<div class="card mb-4">
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
              <label class="form-label">Amniotic fluid Index</label>
              <input type="number" class="form-control" >
            </div>

             <div class="col-md-6">
          <label class="form-label">Fetal heart activity</label>
          <select class="form-control mb-2" required>
            <option value="y">Yes</option>
            <option value="n">No</option>
            <option value="un">Unknown</option>
          </select>
        </div>

         <div class="col-md-6">
              <label class="form-label">Specify FHR</label>
              <input type="number" class="form-control" >
            </div>

             <div class="col-md-6">
              <label class="form-label">Estimated Gestational age</label>
              <input type="number" class="form-control" >
            </div>

            
             <div class="col-md-6">
              <label class="form-label">Ultrasound Due date (EDD)</label>
              <input type="date" class="form-control" >
            </div>


             <div class="col-md-6">
          <label class="form-label">Provision of (iron + folic acid)</label>
          <select class="form-control mb-2" required>
            <option value="y">Yes</option>
            <option value="n">No</option>
            <option value="un">Unknown</option>
          </select>
        </div>



         <div class="col-md-6">
          <label class="form-label">Calcium</label>
          <select class="form-control mb-2" required>
            <option value="y">Yes</option>
            <option value="n">No</option>
            <option value="un">Unknown</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Provision of Mebendazole</label>
          <select class="form-control mb-2" required>
            <option value="y">Yes</option>
            <option value="n">No</option>
            <option value="un">Unknown</option>
          </select>
        </div>
         <div class="col-md-6">
          <label class="form-label">Provision of mosquito net</label>
          <select class="form-control mb-2" required>
            <option value="y">Yes</option>
            <option value="n">No</option>
            <option value="un">Unknown</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Provision of MMS</label>
          <select class="form-control mb-2" required>
            <option value="y">Yes</option>
            <option value="n">No</option>
            <option value="un">Unknown</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Treatment of urinary infection</label>
          <select class="form-control mb-2" required>
            <option value="y">Yes</option>
            <option value="n">No</option>
            <option value="un">Unknown</option>
          </select>
        </div>
          </div>	
            <label>Visit Completed</label>
              <input type="checkbox"  >	 
		</div>
	</div>


<div class="container-fluid py-4">
	<!-- Hidden current entry id (set after first insert) -->
	<input type="hidden" id="entry_id" value="">

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Health Education</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
          <input type="checkbox"  >	
              <label class="form-label">Family planning</label>
              	
            </div>

            <div class="col-md-6">
              <input type="checkbox"  >	
              <label class="form-label">Post partum family planning</label>
            
            </div>


            <div class="col-md-6">
              <input type="checkbox"  >	
              <label class="form-label">Malaria Prevention</label>
             	
            </div>

             <div class="col-md-6">
              <input type="checkbox"  >	
              <label class="form-label">HIV Prevention</label>
             
            </div>

            
             <div class="col-md-6">
              <input type="checkbox"  >	
              <label class="form-label">Nutrition</label>
             
            </div>

             <div class="col-md-6">
              <input type="checkbox"  >	
              <label class="form-label">Birth Preparedness</label>
             	
            </div>
             <div class="col-md-6">
              <input type="checkbox"  >	
              <label class="form-label">ANC Calendar</label>
             
            </div>
            <div class="col-md-6">
               <input type="checkbox"  >	
              <label class="form-label">Pregnancy complications</label>
             
            </div>

              <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">Danger signs</label>
            
            </div>

              <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">Avoid domestic violence</label>
            
            </div>

              <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">To avoid tobacco, alcohol and medicine not prescribed by provider</label>
            
            </div>

              <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">Caffeine Prevention</label>
            
            </div>
            <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">Hygiene</label>
            
            </div>
             <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">Vital Signs Fetched</label>
            </div>
            
            <h6>If danger signs are present, please select all that apply</h6>
            <br>

                <div class="col-md-6">
              
            </div>

              <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">Severe vaginal bleeding</label>
            </div>
            
                <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">Convulsions</label>
            </div>

             <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">Severe headaches with blurred vision</label>
            </div>
              <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">Severe abdominal pain</label>
            </div>

              <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">Reduced fetal movement</label>
            </div>

            
              <div class="col-md-6">
                 <input type="checkbox"  >	
              <label class="form-label">Swelling of the hands and face</label>
            </div>
          </div>		 
		</div>
	</div>



</body>
</html>