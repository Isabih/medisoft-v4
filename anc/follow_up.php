<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>


<div class="card mb-4 shadow-sm">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span class="fw-bold small">Vaccination Records</span>

  </div>

  <div class="card-body">
    <table class="table table-bordered table-striped" id="vaccinationTable">
      <thead class="table-light">
        <tr>
          <th>No</th>
          <th>Visit Type</th>
          <th>Followup Date</th>
          <th>Rendezvous </th>
          <th>Visit</th>
          <th>Practitioner Name</th>
        </tr>
      </thead>
      <tbody>
        <!-- Rows added dynamically here -->
      </tbody>
    </table>
  </div>
  <div><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#vaccinationModal">
      + Add Row
    </button></div>
</div>
 <!-- POP UP -->

    <div class="container-fluid py-4">
      <input type="hidden" id="entry_id" value="">

      <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
          <span>Follow up</span>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <div class="form-group">
                <label>Visit Type</label>
                <select class="form-control mb-2" id="visit_type" name="visit_type" required>
                  <option value="">Select</option>
                  <option value="1">Routine ANC Checkup (Standard)</option>
                  <option value="2">Visit due to Health Concern (Non-standard)</option>
                  <option value="3">Continuing Care Visit (Non-Standard)</option>
                </select>
              </div>

              <div class="form-group">
                <label>Health Concern Details</label>
                 <textarea class="form-control" rows="4" ></textarea>
              </div>

              

              <div class="form-group">
                <label>Follow-up Date</label>
                <input type="date" id="followup_date" class="form-control" readonly>
              </div>
            </div>

            <div class="form-group">
                <label> Visits </label>
                <select class="form-control mb-2" id="visit_number" name="visit_number" required>
                  <option value="">Select Visit</option>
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

            <div class="col-md-6">
              <label class="form-label">Rendezvous</label>
              <input type="date" id="rendezvous_date" class="form-control" readonly>
             
             </div>
             
              <div class="col-md-6">
             
              <label class="form-label">Practitioner</label>
              <input type="text" id="rendezvous_date" class="form-control" >
             </div>
             
              <div class="col-md-6">
             
              <label class="form-label">Practitioner Name</label>
              <input type="text" id="rendezvous_date" class="form-control" >
             </div>
             
            
              <div class="col-md-6">
              <label class="form-label">Is the pregnancy considered risky?</label>
              <select class="form-control mb-2" required>
                <option value="">Select</option>
                <option value="y">Yes</option>
                <option value="n">No</option>
                <option value="u">Unknown</option>
              </select>
              
              </div>
               <div class="col-md-6">
              <label class="form-label">Consultation Type</label>
              <select class="form-control mb-2" required>
                <option value="">Select</option>
                <option>Consultation by nurse A1</option>
                <option>Consultation by nurse A2</option>
                <option>Consultation by midwife</option>
                <option>Consultation by clinician</option>
                <option>Consultation by doctor</option>
              </select>
            </div>
          </div>
        </div>
      </div>
    </div>
     <!-- section 2 -->
     <div class="container-fluid py-4">
      <!-- Hidden current entry id (set after first insert) -->
      <input type="hidden" id="entry_id" value="">

      <div class="card mb-4 shadow-sm">
        <div class="card-header d-flex align-items-center justify-content-between">
          <span class="fw-bold small">Antenatal Consultation</span>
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
              <label for="ultrasoundSelect" class="form-label">Ultrasound</label>
              <select id="ultrasoundSelect" class="form-control mb-2" required>
                <option value="">Select...</option>
                <option value="y">Yes</option>
                <option value="n">No</option>
                <option value="un">Unknown</option>
              </select>
            </div>

            <!-- GROUP: Ultrasound Details (hidden by default) -->
            <div id="ultrasoundDetails" style="display: none;">
              <div class="col-md-6">
                <label class="form-label">Ultrasound Results</label>
                <input type="text" class="form-control">
              </div>


              

              <div class="col-md-6">
                <label class="form-label">Pregnancy Location</label>
                <select class="form-control mb-2" required>
                  <option value="">Select...</option>
                  <option value="intrauterine">Intrauterine</option>
                  <option value="ectopic">Ectopic</option>
                  <option value="not-visualised">Not visualised</option>
                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label">Ultrasound Comment</label>
                <input type="text" class="form-control">
              </div>
              
              
              <div class="col-md-6">
                <label class="form-label">Fetal heart activity</label>
                <input type="text" class="form-control">
              </div>


<div class="col-md-6">
                <label class="form-label">Amniotic fluid Index</label>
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
                  <option value="">Select...</option>
                  <option value="cephalic">Cephalic</option>
                  <option value="breech">Breech</option>
                  <option value="transverse">Transverse</option>
                  <option value="oblique">Oblique</option>
                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label">Placental Location</label>
                <select class="form-control mb-2" required>
                  <option value="">Select...</option>
                  <option value="fundal">Fundal</option>
                  <option value="anterior">Anterior</option>
                  <option value="posterior">Posterior</option>
                  <option value="low-lying">Low-Lying</option>
                  <option value="previa">Placenta Previa</option>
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
    </div>

     <!-- section 3 -->

      <div class="card mb-4 shadow-sm">
          <div class="card-header d-flex align-items-center justify-content-between">
            <span class="fw-bold small">Vital signs</span>
          </div>

          <div class="card-body">
            <div class="row g-3">

              <div class="col-md-6">
                <label for="lmp" class="form-label">Temperature</label>
                <input type="number" id="to" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label for="lmp" class="form-label">MUAC (cm)</label>
                <input type="number" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label for="lmp" class="form-label">Fundal Height (cm)</label>
                <input type="number" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label for="lmp" class="form-label">Height (cm)</label>
                <input type="number" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label for="lmp" class="form-label">Respiratory Rate</label>
                <input type="number" class="form-control" required>
              </div>


              <div class="col-md-6">
                <label for="lmp" class="form-label">Fetal Presentation</label>
                <input type="text" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label for="lmp" class="form-label">Weight (kg)</label>
                <input type="number" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label for="lmp" class="form-label">Heart Rate</label>
                <input type="number" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label for="lmp" class="form-label">Fetal heart beat (b/min) </label>
                <input type="number" class="form-control" required>
              </div>


              <div class="col-md-6">
                <label for="lmp" class="form-label">BMI </label>
                <input type="number" class="form-control" required>
              </div>


              <div class="col-md-6">
                <label for="lmp" class="form-label">Blood Pressure (mm. Hg) </label>
                <input type="number" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label for="lmp" class="form-label">Fetal movement</label>
                <input type="text" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label for="lmp" class="form-label">BMI Status</label>
                <input type="text" class="form-control" required>
              </div>


              <div class="col-md-6">
                <label for="lmp" class="form-label">Blood pressure status</label>
                <input type="text" class="form-control" required>
              </div>

            </div>
          </div>
        </div>

        
     <!-- section 3 -->

     <div class="card mb-4 shadow-sm">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span class="fw-bold small">Laboratory Exam</span>
  </div>

  <div class="card-body">
    <div class="row g-3">

      <!-- LMP -->
      <div class="col-md-6">
        <label for="lmp" class="form-label">Glucosuria</label>
        <input type="text" id="to" class="form-control" required>
      </div>

      <div class="col-md-6">
        <label for="lmp" class="form-label">HEMOGLOBIN</label>
        <input type="text" id="to" class="form-control" required>
      </div>


      <div class="col-md-6">
        <label for="lmp" class="form-label">Albuminurie</label>
        <input type="text" id="to" class="form-control" required>
      </div>


      <div class="col-md-6">
        <label for="lmp" class="form-label">Malaria</label>
        <input type="text" id="to" class="form-control" required>
      </div>

      <div class="col-md-6">
        <label for="lmp" class="form-label">HIV (Mother)</label>
        <input type="text" id="to" class="form-control" required>
      </div>


      <div class="col-md-6">
        <label for="lmp" class="form-label">HIV (Father)</label>
        <input type="text" id="to" class="form-control" required>
      </div>


      <div class="col-md-6">
        <label for="lmp" class="form-label">RPR (Mother)</label>
        <input type="text" id="to" class="form-control" required>
      </div>

      <div class="col-md-6">
        <label for="lmp" class="form-label">RPR (Father)</label>
        <input type="text" id="to" class="form-control" required>
      </div>

      <div class="col-md-6">
        <label for="lmp" class="form-label">Hepatite B</label>
        <input type="text" id="to" class="form-control" required>
      </div>

      <div class="col-md-6">
        <label for="lmp" class="form-label">Hepatite C</label>
        <input type="text" id="to" class="form-control" required>
      </div>


      <div class="col-md-6">
        <label for="lmp" class="form-label">RBC</label>
        <input type="text" id="to" class="form-control" required>
      </div>

      <div class="col-md-6">
        <label for="lmp" class="form-label">WBC</label>
        <input type="text" id="to" class="form-control" required>
      </div>


    </div>
  </div>

  <div class="card-body">
    <div class="row g-3">

      <div class="col-md-6">
        <label for="lmp" class="form-label">Urinalysis (ECBU)</label>
        <input type="text" id="to" class="form-control" required>
      </div>

      <div class="col-md-6">
        <label for="lmp" class="form-label">Glycemie</label>
        <input type="text" id="to" class="form-control" required>
      </div>

      <div class="col-md-6">
        <label for="lmp" class="form-label">GS+Rhesus</label>
        <input type="text" id="to" class="form-control" required>
      </div>

      <div class="col-md-6">
        <label for="lmp" class="form-label">Platelet Count</label>
        <input type="text" id="to" class="form-control" required>
      </div>

      <br>
    </div><br>
    <div class="col-md-6">
      <label for="lmp" class="form-label">Additional Information</label>
      <textarea class="form-control" rows="10" cols="78"></textarea>
    </div>
  </div>
</div>

  <!-- section 4 -->

   <div class="card mb-4">
                <div class="card-header d-flex align-items-center justify-content-between">
                  <span>Preventive Measures</span>
                </div>
                <div class="card-body">
                  <div class="row g-3">

                    <div class="col-md-6">
                      <label class="form-label">Provision of (iron + folic acid)</label>
                      <select class="form-control mb-2" required>
                        <option value="un"></option>
                        <option value="y">Yes</option>
                        <option value="n">No</option>
                        <option value="un">Unknown</option>
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Calcium</label>
                      <select class="form-control mb-2" required>
                        <option value="un"></option>
                        <option value="y">Yes</option>
                        <option value="n">No</option>
                        <option value="un">Unknown</option>
                      </select>
                    </div>

                    <div class="col-md-6">
                      <label class="form-label">Provision of Mebendazole</label>
                      <select class="form-control mb-2" required>
                        <option value="un"></option>
                        <option value="y">Yes</option>
                        <option value="n">No</option>
                        <option value="un">Unknown</option>
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Provision of mosquito net</label>
                      <select class="form-control mb-2" required>
                        <option value="un"></option>
                        <option value="y">Yes</option>
                        <option value="n">No</option>
                        <option value="un">Unknown</option>
                      </select>
                    </div>

                    <div class="col-md-6">
                      <label class="form-label">Provision of MMS</label>
                      <select class="form-control mb-2" required>
                        <option value="un"></option>
                        <option value="y">Yes</option>
                        <option value="n">No</option>
                        <option value="un">Unknown</option>
                      </select>
                    </div>

                    <div class="col-md-6">
                      <label class="form-label">Treatment of urinary infection</label>
                      <select class="form-control mb-2" required>
                        <option value="un"></option>
                        <option value="y">Yes</option>
                        <option value="n">No</option>
                        <option value="un">Unknown</option>
                      </select>
                    </div><br>
                    <input type="checkbox">
                    <label>Visit Completed</label><br>

                  </div>
                </div>
              </div>

               <!-- section 5 -->

                               <div class="card mb-4">
                  <div class="card-header d-flex align-items-center justify-content-between">
                    <span>Health Education</span>
                  </div>
                  <div class="card-body">
                    <div class="row g-3">
                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Family planning</label>

                      </div>

                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Post partum family planning</label>

                      </div>


                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Malaria Prevention</label>

                      </div>

                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">HIV Prevention</label>

                      </div>


                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Nutrition</label>

                      </div>

                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Birth Preparedness</label>

                      </div>
                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">ANC Calendar</label>

                      </div>
                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Pregnancy complications</label>

                      </div>

                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Danger signs</label>

                      </div>

                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Avoid domestic violence</label>

                      </div>

                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">To avoid tobacco, alcohol and medicine not prescribed by provider</label>

                      </div>

                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Caffeine Prevention</label>

                      </div>
                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Hygiene</label>

                      </div>
                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Vital Signs Fetched</label>
                      </div>

                      <h6>If danger signs are present, please select all that apply</h6>
                      <br>

                      <div class="col-md-6">

                      </div>

                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Severe vaginal bleeding</label>
                      </div>

                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Convulsions</label>
                      </div>

                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Severe headaches with blurred vision</label>
                      </div>
                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Severe abdominal pain</label>
                      </div>

                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Reduced fetal movement</label>
                      </div>


                      <div class="col-md-6">
                        <input type="checkbox">
                        <label class="form-label">Swelling of the hands and face</label>
                      </div>
                    </div>
                  </div>
                </div>
</body>
</html>