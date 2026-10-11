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
        <span>1. Information on Provider</span>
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
        <span>2. General Information of Pregnant Woman</span>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Has the patient ever had any surgical history, cervical trauma, or cerclage?</label>
            <select class="form-control mb-2" required>
              <option value="un"></option>
              <option value="y">Yes</option>
              <option value="n">No</option>
              <option value="un">Unknown</option>


            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Does the patient have a history of gynecological problems?</label>
            <select class="form-control mb-2" required>
              <option value="un"></option>
              <option value="y">Yes</option>
              <option value="n">No</option>
              <option value="un">Unknown</option>

            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Is the patient currently taking any medication??</label>
            <select class="form-control mb-2" required>
              <option value="un"></option>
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
            <select class="form-control mb-2" required>
              <option value="un"></option>
              <option value="y">Yes</option>
              <option value="n">No</option>
              <option value="un">Unknown</option>

            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Does the patient currently taking medication to control their blood glucose?</label>
            <select class="form-control mb-2" required>
              <option value="un"></option>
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
            <select class="form-control mb-2" required>
              <option value="un"></option>
              <option value="y">Yes</option>
              <option value="n">No</option>
              <option value="un">Unknown</option>

            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Does the patient currently have or have a history of hypertension?</label>
            <select class="form-control mb-2" required>
              <option value="un"></option>
              <option value="y">Yes</option>
              <option value="n">No</option>
              <option value="un">Unknown</option>

            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Does the patient currently taking medication to control their blood pressure</label>
            <select class="form-control mb-2" required>
              <option value="un"></option>
              <option value="y">Yes</option>
              <option value="n">No</option>
              <option value="un">Unknown</option>

            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Please specify medication </label>
            <input type="text" class="form-control">
          </div>

          <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
              <span>1. Information on Provider</span>
            </div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Enter the healthcare practitioner’s ID or title:</label>
                  <input type="text" class="form-control" name="practitioner_id"
                    placeholder="e.g., Dr. John Doe, Nurse Jane Smith">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Does the patient known to have any mental illnesse?</label>
                  <select class="form-control mb-2" required>
                    <option value="un"></option>
                    <option value="y">Yes</option>
                    <option value="n">No</option>
                    <option value="un">Unknown</option>

                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Does the patient have a history of kidney problems?</label>
                  <select class="form-control mb-2" required>
                    <option value="un"></option>
                    <option value="y">Yes</option>
                    <option value="n">No</option>
                    <option value="un">Unknown</option>

                  </select>
                </div>


                <div class="col-md-6">
                  <label class="form-label">Does the patient have a history of heart disease?</label>
                  <select class="form-control mb-2" required>
                    <option value="un"></option>
                    <option value="y">Yes</option>
                    <option value="n">No</option>
                    <option value="un">Unknown</option>

                  </select>
                </div>


                <div class="col-md-6">
                  <label class="form-label">Please specify the type of heart diseases</label>
                  <select class="form-control mb-2" required>
                    <option value="un"></option>
                    <option value="y"> Rheumatic Heart Disease</option>
                    <option value="n">Ischemic Heart Disease</option>
                    <option value="un">Cardiomyopathy</option>
                    <option value="un"> Congenital Heart Disease</option>
                    <option value="un">Others</option>

                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Please specify medication the patient is currently taking for heart disease </label>
                  <input type="text" class="form-control">
                </div>


                <div class="col-md-6">
                  <label class="form-label">Does the patient have any known medical allergies?</label>
                  <select class="form-control mb-2" required>
                    <option value="un"></option>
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
              <select class="form-control mb-2" required>
                <option value="un"></option>
                <option value="y">Yes</option>
                <option value="n">No</option>
                <option value="un">Unknown</option>

              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">Does the patient use tobacco?</label>
              <select class="form-control mb-2" required>
                <option value="un"></option>
                <option value="y">Yes</option>
                <option value="n">No</option>
                <option value="un">Unknown</option>

              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">HIV test result:</label>
              <select class="form-control mb-2" required>
                <option value="un"></option>
                <option value="y">Negative</option>
                <option value="n">Positive</option>
                <option value="un">Unknown</option>

              </select>
            </div>


            <div class="col-md-6">
              <label class="form-label">TORCH screening result:</label>
              <select class="form-control mb-2" required>
                <option value="un"></option>
                <option value="y">Negative</option>
                <option value="n">Positive</option>
                <option value="un">Unknown</option>

              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">Has the patient been screened for sexually transmitted infections (STIs)?</label>
              <select class="form-control mb-2" required>
                <option value="un"></option>
                <option value="y">Negative</option>
                <option value="n">Positive</option>
                <option value="un">Unknown</option>

              </select>
            </div>
          </div>

          <div class="card-header d-flex align-items-center justify-content-between">
            <span>3.Detailed information on previous pregnanciesn</span>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Has the patient ever had a premature delivery (< 37 weeks)</label>
                    <select class="form-control mb-2" required>
                      <option value="un"></option>
                      <option value="y">Yes</option>
                      <option value="n">No</option>
                      <option value="un">Unknown</option>


                    </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Has the patient ever delivered a baby weighing ≥ 4 kg?</label>
                <select class="form-control mb-2" required>
                  <option value="un"></option>
                  <option value="y">Yes</option>
                  <option value="n">No</option>
                  <option value="un">Unknown</option>


                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label">Has the patient ever had a pregnancy with congenital fetal malformation?</label>
                <select class="form-control mb-2" required>
                  <option value="un"></option>
                  <option value="y">Yes</option>
                  <option value="n">No</option>
                  <option value="un">Unknown</option>


                </select>
              </div>


              <div class="col-md-6">
                <label class="form-label">Has the patient experienced any hypertension disorders during pregnancy (e.g., pre-eclampsia, eclampsia)?</label>
                <select class="form-control mb-2" required>
                  <option value="un"></option>
                  <option value="y">Yes</option>
                  <option value="n">No</option>
                  <option value="un">Unknown</option>


                </select>
              </div>


            </div>
          </div>
        </div>
        <div>

          <div class="card mb-4">

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Has the patient had a previous cesarean section?</label>
                <select class="form-control mb-2" required>
                  <option value="un"></option>
                  <option value="y">Yes</option>
                  <option value="n">No</option>
                  <option value="un">Unknown</option>


                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Has the patient ever had a multiple pregnancy (twins or more)?</label>
                <select class="form-control mb-2" required>
                  <option value="un"></option>
                  <option value="y">Yes</option>
                  <option value="n">No</option>
                  <option value="un">Unknown</option>


                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Has the patient had a stillbirth or neonatal death?</label>
                <select class="form-control mb-2" required>
                  <option value="un"></option>
                  <option value="y">Yes</option>
                  <option value="n">No</option>
                  <option value="un">Unknown</option>


                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Has the patient ever experienced antepartum or postpartum hemorrhage?</label>

                <select class="form-control mb-2" required>
                  <option value="un"></option>
                  <option value="y">Yes</option>
                  <option value="n">No</option>
                  <option value="un">Unknown</option>


                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label">Has the patient had recurrent pregnancy loss (three or more miscarriages)?</label>
                <select class="form-control mb-2" required>
                  <option value="un"></option>
                  <option value="y">Yes</option>
                  <option value="n">No</option>
                  <option value="un">Unknown</option>


                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label">Did the patient use any family planning method before this pregnancy?</label>
                <option value="un"></option>
                <select class="form-control mb-2" required>
                  <option value="un"></option>
                  <option value="y">Yes</option>
                  <option value="n">No</option>
                  <option value="un">Unknown</option>


                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Has the patient ever delivered a term newborn weighing < 2.5 kg?</label>
                    <option value="un"></option>
                    <select class="form-control mb-2" required>
                      <option value="un"></option>
                      <option value="y">Yes</option>
                      <option value="n">No</option>
                      <option value="un">Unknown</option>


                    </select>
              </div>
            </div>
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
                        <option value="">Select</option>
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

                    <div class="form-group">
                      <label>Follow-up Date</label>
                      <input type="date" id="followup_date" class="form-control" readonly>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <label class="form-label">Rendezvous</label>
                    <input type="date" id="rendezvous_date" class="form-control" readonly>
                    <br>
                    <label class="form-label">Healthcare practitioner’s ID or title:</label>
                    <select class="form-control mb-2" required>
                      <option value="">Select</option>
                      <option value="1">Dynamically Populated</option>
                      <option value="2">Based on Logged in User</option>
                    </select>
                    <br>
                    <label class="form-label">Is the pregnancy considered risky?</label>
                    <select class="form-control mb-2" required>
                      <option value="">Select</option>
                      <option value="y">Yes</option>
                      <option value="n">No</option>
                      <option value="u">Unknown</option>
                    </select>
                    <br>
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
                      <option value="">Select</option>
                      <option value="1">Routine ANC Checkup (Standard)</option>
                      <option value="2">Visit due to Health Concern (Non-standard)</option>
                      <option value="3">Continuing Care Visit (Non-Standard)</option>
                    </select>
                  </div>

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
                      <div class="card-body">
                        <div class="row g-3">
                          <div class="col-md-6">
                            <label class="form-label">Amniotic fluid Index</label>
                            <input type="number" class="form-control">
                          </div>

                          <div class="col-md-6">
                            <label class="form-label">Fetal heart activity</label>
                            <select class="form-control mb-2" required>
                              <option value="un"></option>
                              <option value="y">Yes</option>
                              <option value="n">No</option>
                              <option value="un">Unknown</option>
                            </select>
                          </div>

                          <div class="col-md-6">
                            <label class="form-label">Specify FHR</label>
                            <input type="number" class="form-control">
                          </div>

                          <div class="col-md-6">
                            <label class="form-label">Estimated Gestational age</label>
                            <input type="number" class="form-control">
                          </div>


                          <div class="col-md-6">
                            <label class="form-label">Ultrasound Due date (EDD)</label>
                            <input type="date" class="form-control">
                          </div>

                          <div class="card mb-4 shadow-sm">
                            <div class="card-header d-flex align-items-center justify-content-between">
                              <span class="fw-bold small">Antenatal Consultation</span>
                            </div>



                          </div>

                        </div>
                      </div>





                      <div class="container-fluid py-4">
                        <div class="card mb-4 shadow-sm">
                          <div class="card-header d-flex align-items-center justify-content-between">
                            <span class="fw-bold small">Vaccination Records</span>

                          </div>

                          <div class="card-body">
                            <table class="table table-bordered table-striped" id="vaccinationTable">
                              <thead class="table-light">
                                <tr>
                                  <th>No</th>
                                  <th>Date Taken</th>
                                  <th>Vaccine</th>
                                  <th>Dosage</th>
                                  <th>Healthcare Practitioner</th>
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


                        <!-- Modal -->
                        <div class="modal fade" id="vaccinationModal" tabindex="-1" aria-labelledby="vaccinationModalLabel" aria-hidden="true">
                          <div class="modal-dialog modal-lg modal-dialog-centered">
                            <div class="modal-content">
                              <div class="modal-header">
                                <h5 class="modal-title" id="vaccinationModalLabel">Add Vaccination Record</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                              </div>
                              <div class="modal-body">
                                <form id="vaccinationForm">

                                  <div class="row g-3">
                                    <div class="col-md-6">
                                      <label class="form-label">Date Taken</label>
                                      <input type="date" id="vaccine_date" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                      <label class="form-label">Healthcare Practitioner</label>
                                      <input type="text" id="vaccine_practitioner" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                      <label class="form-label">Vaccine</label>
                                      <input type="text" id="vaccine_name" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                      <label class="form-label">Practitioner Name</label>
                                      <input type="text" id="vaccine_practitioner_name" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                      <label class="form-label">Dosage</label>
                                      <select id="vaccine_dosage" class="form-control" required>
                                        <option value="">Select dosage</option>
                                        <option value="TD1">TD1</option>
                                        <option value="TD2">TD2</option>
                                        <option value="TD3">TD3</option>
                                        <option value="TD4">TD4</option>
                                        <option value="Completed">Completed</option>
                                      </select>
                                    </div>

                                    <div class="col-md-6 d-flex align-items-center mt-4">
                                      <div class="form-check me-3">
                                        <input type="checkbox" class="form-check-input" id="vaccine_dispensed">
                                        <label class="form-check-label" for="vaccine_dispensed">Dispensed</label>
                                      </div>
                                      <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="vaccine_invoiced">
                                        <label class="form-check-label" for="vaccine_invoiced">Invoiced</label>
                                      </div>
                                    </div>

                                    <div class="col-md-6">
                                      <label class="form-label">Patient</label>
                                      <input type="text" id="vaccine_patient" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                      <label class="form-label">Company</label>
                                      <input type="text" id="vaccine_company" class="form-control" required>
                                    </div>
                                  </div>

                                  <div class="text-end mt-4">
                                    <button type="submit" class="btn btn-success">Save Record</button>
                                  </div>

                                </form>
                              </div>
                            </div>
                          </div>
                        </div>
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

                        <div class="card mb-4 shadow-sm">
                          <div class="card-header d-flex align-items-center justify-content-between">
                            <span class="fw-bold small">Vital signs</span>
                          </div>

                          <div class="card-body">
                            <div class="row g-3">

                              <!-- LMP -->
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

                        <div class="card mb-4 shadow-sm">
                          <div class="card-header d-flex align-items-center justify-content-between">
                            <span class="fw-bold small">Vital signs</span>
                          </div>

                          <div class="card-body">
                            <div class="row g-3">

                              <!-- LMP -->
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







                        <div class="container-fluid py-4">
                          <!-- Hidden current entry id (set after first insert) -->
                          <input type="hidden" id="entry_id" value="">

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
                          </div>



                          <div class="container-fluid py-4">
                            <!-- Hidden current entry id (set after first insert) -->
                            <input type="hidden" id="entry_id" value="">

                            <div class="card mb-4">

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
                            </div>




                            <div class="card-body">
                              <div class="row g-3">

                                <div class="container-fluid py-4">
                                  <!-- Hidden current entry id (set after first insert) -->
                                  <input type="hidden" id="entry_id" value="">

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




                                    <div class="container-fluid py-4">
                                      <!-- Hidden current entry id (set after first insert) -->
                                      <input type="hidden" id="entry_id" value="">

                                      <div class="card mb-4 shadow-sm">
                                        <div class="card-header d-flex align-items-center justify-content-between">
                                          <span class="fw-bold small">Discharge</span>
                                        </div>

                                        <div class="card-body">
                                          <div class="row g-3">

                                            <!-- LMP -->
                                            <div class="col-md-6">
                                              <label for="lmp" class="form-label">Patient Status</label>
                                              <input type="text" class="form-control" required>
                                            </div>

                                            <div class="col-md-6">
                                              <label for="lmp" class="form-label">Clinical summary</label>
                                              <textarea class="form-control" rows="3"></textarea>
                                            </div>

                                            <div class="col-md-6">
                                              <label for="lmp" class="form-label">Discharge date</label>
                                              <input type="date" class="form-control" required>
                                            </div>


                                            <div class="col-md-6">
                                              <label for="lmp" class="form-label">Discharging Service</label>
                                              <input type="text" class="form-control" required>
                                            </div>

                                          </div>
                                        </div>
                                      </div>
                                    </div>
                                  </div>
                                </div>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>


</body>

</html>