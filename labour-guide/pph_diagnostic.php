        <!-- PPH -->
        <div class="row m-3 p-3 border border-dark rounded shadow-sm">
          <div class="col-12 form-section-title">PPH Diagnosis</div>
          <div class="col-md-4">
            <label class="form-label">PPH present?</label>
            <select class="form-control autosave" data-field="pph_present">
              <option value="">— choose —</option>
              <option <?= ($entry['pph_present'] ?? '') === 'No' ? 'Selected' : '' ?>>No</option>
              <option <?= ($entry['pph_present'] ?? '') === 'Yes' ? 'Selected' : '' ?>>Yes</option>
            </select>
            <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">

          </div>
          <div class="col-md-8">
            <label class="form-label">PPH management</label>
            <input class="form-control autosave" data-field="pph_management" type="text" value="<?= htmlspecialchars($entry['pph_management'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">PPH blood loss (mL)</label>
            <input class="form-control autosave" data-field="pph_blood_loss_ml" type="number" min="0" value="<?= htmlspecialchars($entry['pph_blood_loss_ml'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">PPH Date</label>
            <input class="form-control autosave" data-field="pph_date" type="date" value="<?= htmlspecialchars($entry['pph_date'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">PPH Time</label>
            <input class="form-control autosave" data-field="pph_time" type="time" value="<?= htmlspecialchars($entry['pph_time'] ?? '') ?>">
          </div>

          <table class="table table-bordered border border-dark antenatal-table mt-3">
            <thead>
              <tr>
                <td class="text-center">Bleeding and its causes</td>
                <td class="text-center">Uterine atony</td>
                <td class="text-center">Retained Placenta</td>
                <td class="text-center">Tear</td>
                <td class="text-center">Blood clotting disorder</td>
              </tr>
            </thead>
            <tbody>
              <tr>
                <!-- Interventions for all cases -->
                <td>
                  <b>Interventions for all cases:</b><br>

                  <div class="form-check">
                    <input class="form-check-input autochek" data-field="uterine_massage" type="checkbox"
                      id="uterine_massage" <?= (isset($labor['uterine_massage']) && $labor['uterine_massage']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="uterine_massage">Uterine massage</label>
                  </div>

                  <div class="form-check">
                    <input class="form-check-input autochek" data-field="iv_access" type="checkbox"
                      id="iv_access" <?= (isset($labor['iv_access']) && $labor['iv_access']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="iv_access">IV access</label>
                  </div>

                  <div class="form-check">
                    <input class="form-check-input autochek" data-field="oxytocin_10iu_500ml" type="checkbox"
                      id="oxytocin_10iu_500ml" <?= (isset($labor['oxytocin_10iu_500ml']) && $labor['oxytocin_10iu_500ml']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="oxytocin_10iu_500ml">10 IU oxytocin/500 mL</label>
                  </div>

                  <div class="form-check">
                    <input class="form-check-input autochek" data-field="oxytocin_20iu_1l" type="checkbox"
                      id="oxytocin_20iu_1l" <?= (isset($labor['oxytocin_20iu_1l']) && $labor['oxytocin_20iu_1l']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="oxytocin_20iu_1l">20 IU oxytocin/1L</label>
                  </div>

                  <div class="form-check">
                    <input class="form-check-input autochek" data-field="txa_1g_iv" type="checkbox"
                      id="txa_1g_iv" <?= (isset($labor['txa_1g_iv']) && $labor['txa_1g_iv']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="txa_1g_iv">TXA 1g IV (1st dose IF &lt; 3h since childbirth)</label>
                  </div>
                </td>

                <!-- Uterine atony -->
                <td>
                  <?php
                  $uterineAtonyItems = [
                    'massage' => 'Massage',
                    'uterotonics_atony' => 'Uterotonics',
                    'iv_fluids_atony' => 'IV fluids',
                    'bimanual_compression' => 'Bimanual compression',
                    'aortic_compression' => 'Aortic compression',
                    'ubt' => 'UBT',
                    'others' => 'Others',
                    'surgery' => 'Surgery'
                  ];
                  foreach ($uterineAtonyItems as $key => $label) { ?>
                    <div class="form-check">
                      <input class="form-check-input autochek" data-field="<?= $key ?>" type="checkbox"
                        id="<?= $key ?>" <?= (isset($labor[$key]) && $labor[$key]) ? 'checked' : '' ?>>
                      <label class="form-check-label" for="<?= $key ?>"><?= $label ?></label>
                    </div>
                  <?php } ?>
                </td>

                <!-- Retained placenta -->
                <td>
                  <div class="form-check">
                    <input class="form-check-input autochek" data-field="manual_removal" type="checkbox"
                      id="manual_removal" <?= (isset($labor['manual_removal']) && $labor['manual_removal']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="manual_removal">Manual removal</label>
                  </div>

                  <div class="form-check">
                    <input class="form-check-input autochek" data-field="surgical_removal" type="checkbox"
                      id="surgical_removal" <?= (isset($labor['surgical_removal']) && $labor['surgical_removal']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="surgical_removal">Surgical removal</label>
                  </div>
                </td>

                <!-- Tear -->
                <td style="text-align:start;">
                  <div class="form-check">
                    <input class="form-check-input autochek" data-field="repair" type="checkbox"
                      id="repair" <?= (isset($labor['repair']) && $labor['repair']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="repair">Repair</label>
                  </div>
                </td>

                <!-- Blood clotting disorder -->
                <td>
                  <div class="form-check">
                    <input class="form-check-input autochek" data-field="blood_transfusion" type="checkbox"
                      id="blood_transfusion" <?= (isset($labor['blood_transfusion']) && $labor['blood_transfusion']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="blood_transfusion">Blood transfusion</label>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>