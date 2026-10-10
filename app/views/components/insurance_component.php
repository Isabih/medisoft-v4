<?php
// app/views/components/insurance_component.php
// UI ONLY: Provides renderInsuranceTab($section)

if (!function_exists('renderInsuranceTab')) {
  function renderInsuranceTab(array $section = [])
  {
    $defaultFosa = htmlspecialchars($section['fosaid'] ?? '');
    ?>
    <div class="p-3">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <h5 class="text-primary mb-0">Insurance</h5>
        <span class="badge bg-primary">Task 1: Check Eligibility</span>
      </div>

      <div class="row g-3">
        <!-- LEFT MENU -->
        <div class="col-12 col-lg-3">
          <div class="list-group" id="insuranceMenu" role="tablist">
            <a class="list-group-item list-group-item-action active"
               id="ins-check-tab"
               data-bs-toggle="list"
               href="#ins-check"
               role="tab"
               aria-controls="ins-check"
               aria-selected="true">
              1) Check Eligibility
            </a>

            <a class="list-group-item list-group-item-action"
               id="ins-rssb-tab"
               data-bs-toggle="list"
               href="#ins-rssb"
               role="tab"
               aria-controls="ins-rssb"
               aria-selected="false">
              RSSB / RAMA / CBHI
            </a>

            <a class="list-group-item list-group-item-action"
               id="ins-mmi-tab"
               data-bs-toggle="list"
               href="#ins-mmi"
               role="tab"
               aria-controls="ins-mmi"
               aria-selected="false">
              MMI
            </a>

            <a class="list-group-item list-group-item-action"
               id="ins-settings-tab"
               data-bs-toggle="list"
               href="#ins-settings"
               role="tab"
               aria-controls="ins-settings"
               aria-selected="false">
              Settings
            </a>
          </div>
        </div>

        <!-- RIGHT CONTENT -->
        <div class="col-12 col-lg-9">
          <div class="tab-content">

            <!--  TASK 1: CHECK ELIGIBILITY -->
            <div class="tab-pane fade show active" id="ins-check" role="tabpanel" aria-labelledby="ins-check-tab">
              <div class="card border-primary">
                <div class="card-body">
                  <h6 class="text-primary mb-3">Check Eligibility</h6>

                  <form id="eligibilityForm" class="row g-3">
                    <div class="col-12 col-md-6">
                      <label class="form-label">Insurance Type</label>
                      <select class="form-select" id="elig_insurance_type" name="insuranceType" required>
                        <option value="" selected disabled>Choose insurance type</option>
                        <option value="cbhi">CBHI</option>
                        <option value="rama">RAMA</option>
                        <option value="mmi">MMI</option>
                      </select>
                    </div>

                    <div class="col-12 col-md-6">
                      <label class="form-label">Identifier</label>
                      <input class="form-control" id="elig_identifier" name="identifier"
                             placeholder="Member number / Card number" required />
                    </div>

                    <!-- ✅ FOSA NOT DISPLAYED: system catches it -->
                    <input type="hidden" id="elig_fosaid" name="fosaid" value="<?= $defaultFosa ?>" />

                    <div class="col-12 col-md-6 d-flex align-items-end">
                      <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="elig_send_otp" checked>
                        <label class="form-check-label" for="elig_send_otp">Send OTP</label>
                      </div>
                    </div>

                    <div class="col-12 d-flex gap-2 flex-wrap">
                      <button type="submit" class="btn btn-primary">Check Eligibility</button>
                      <button type="button" class="btn btn-outline-secondary" id="elig_reset_btn">Reset</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <!-- placeholders -->
            <div class="tab-pane fade" id="ins-rssb" role="tabpanel" aria-labelledby="ins-rssb-tab">
              <div class="alert alert-info mb-0">Put your RSSB / RAMA / CBHI UI here.</div>
            </div>

            <div class="tab-pane fade" id="ins-mmi" role="tabpanel" aria-labelledby="ins-mmi-tab">
              <div class="alert alert-info mb-0">MMI UI can be placed here too.</div>
            </div>

            <div class="tab-pane fade" id="ins-settings" role="tabpanel" aria-labelledby="ins-settings-tab">
              <div class="alert alert-secondary mb-0">Insurance settings/tools here later. ⚙️</div>
            </div>

          </div>
        </div>
      </div>
    </div>
    <?php
  }
}
