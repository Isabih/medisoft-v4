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




          </div>

        </div>
      </div>