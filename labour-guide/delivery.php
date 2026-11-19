<?php
error_reporting(1 | 0);
ini_set('display_errors', '1');
$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM maternity ORDER BY id DESC LIMIT 55")->fetchAll();
$labor = $db->prepare("SELECT * FROM maternity WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$labor->execute([':pid' => $patient_id]);
$labor = $labor->fetch(PDO::FETCH_ASSOC);
?>
<div class="container-fluid py-4">
    <!-- Hidden current entry id (set after first insert) -->
    <input type="hidden" id="entry_id" value="">
    <!-- Labor and Delivery Information -->
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Labor and Delivery Information</span>
        </div>
        <div class="card-body">
            <div class="row g-3" id="laborDeliveryForm">

                <!-- Hidden -->
                <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">

                <!-- SECTION 1: General Labor Information -->
                <div class="col-md-6">
                    <label for="labor" class="form-label">Companion of choice during labor and delivery</label>
                    <select class="form-control autosave" id="labor" data-field="compainion_choice">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['compainion_choice'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['compainion_choice'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="onset_labour" class="form-label">Onset of labor</label>
                    <select class="form-control autosave" id="onset_labour" data-field="labor_onset">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['labor_onset'] ?? '') == '1' ? 'selected' : '' ?>>Spontaneous
                        </option>
                        <option value="2" <?= ($labor['labor_onset'] ?? '') == '2' ? 'selected' : '' ?>>Induced</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="prolonged_labour" class="form-label">Prolonged or obstructed labor</label>
                    <select class="form-control autosave" id="prolonged_labour" data-field="prolonged_labor">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['prolonged_labor'] ?? '') == '1' ? 'selected' : '' ?>>Yes</option>
                        <option value="2" <?= ($labor['prolonged_labor'] ?? '') == '2' ? 'selected' : '' ?>>No</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="oxytocin_labour" class="form-label">Use of Oxytocin for labor augmentation</label>
                    <select class="form-control autosave" id="oxytocin_labour" data-field="labor_augmentation">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['labor_augmentation'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['labor_augmentation'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <!-- SECTION 2: Delivery Details -->
                <div class="col-md-6">
                    <label for="antibiotics" class="form-label">Received Intravenous Antibiotics for obstetrical
                        infections</label>
                    <select class="form-control autosave" id="antibiotics" data-field="received_intrenvenous">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['received_intrenvenous'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['received_intrenvenous'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="induction" class="form-label">Use of medical or mechanical induction of labor</label>
                    <select class="form-control autosave" id="induction" data-field="indaction_labor">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['indaction_labor'] ?? '') == '1' ? 'selected' : '' ?>>Yes</option>
                        <option value="2" <?= ($labor['indaction_labor'] ?? '') == '2' ? 'selected' : '' ?>>No</option>
                    </select>

                    <!-- Specify appears below -->
                    <div id="induction_specify_container" class="mt-2"
                        style="display:<?= !empty($labor['induction_specify']) ? 'block' : 'none' ?>;">
                        <label class="form-label">Specify Induction Method</label>
                        <input type="text" class="form-control autosave" name="induction_specify"
                            data-field="induction_specify" placeholder="e.g. Oxytocin, Foley catheter, Misoprostol"
                            value="<?= htmlspecialchars($labor['induction_specify'] ?? '') ?>">
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="provider" class="form-label">Qualification of the provider</label>
                    <select class="form-control autosave" id="provider" data-field="qualification_provider">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['qualification_provider'] ?? '') == '1' ? 'selected' : '' ?>>
                            Doctor</option>
                        <option value="2" <?= ($labor['qualification_provider'] ?? '') == '2' ? 'selected' : '' ?>>Nurse
                        </option>
                        <option value="3" <?= ($labor['qualification_provider'] ?? '') == '3' ? 'selected' : '' ?>>Mid
                            Wife</option>
                        <option value="Other"
                            <?= ($labor['qualification_provider'] ?? '') == 'Other' ? 'selected' : '' ?>>Other
                        </option>
                    </select>

                    <div id="provider_other_container" class="mt-2"
                        style="display:<?= ($labor['qualification_provider'] ?? '') == 'Other' ? 'block' : 'none' ?>;">
                        <label class="form-label">Specify Provider</label>
                        <input type="text" class="form-control autosave" name="provider_other"
                            data-field="provider_other" placeholder="Please specify provider"
                            value="<?= htmlspecialchars($labor['provider_other'] ?? '') ?>">
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="mode_delivery" class="form-label">Mode of delivery</label>
                    <select class="form-control autosave" id="mode_delivery" data-field="mode_delivery">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['mode_delivery'] ?? '') == '1' ? 'selected' : '' ?>>SVD</option>
                        <option value="2" <?= ($labor['mode_delivery'] ?? '') == '2' ? 'selected' : '' ?>>AVD</option>
                        <option value="3" <?= ($labor['mode_delivery'] ?? '') == '3' ? 'selected' : '' ?>>C</option>
                        <option value="4" <?= ($labor['mode_delivery'] ?? '') == '4' ? 'selected' : '' ?>>Instrumental
                            Delivery
                        </option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="delivery_time" class="form-label">Date and Time of Delivery</label>
                    <input type="datetime-local" class="form-control autosave" id="delivery_time"
                        data-field="date_time_delivery"
                        value="<?= !empty($labor['date_time_delivery']) ? date('Y-m-d\TH:i', strtotime($labor['date_time_delivery'])) : '' ?>">
                </div>

                <div class="col-md-6">
                    <label for="location" class="form-label">Delivery location</label>
                    <select class="form-control autosave" id="location" data-field="delivery_location">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['delivery_location'] ?? '') == '1' ? 'selected' : '' ?>>Home
                        </option>
                        <option value="2" <?= ($labor['delivery_location'] ?? '') == '2' ? 'selected' : '' ?>>Health
                            Facility</option>
                        <!-- <option value="3" <?= ($labor['delivery_location'] ?? '') == '3' ? 'selected' : '' ?>>District Hospital -->
                        </option>
                        <!-- <option value="4" <?= ($labor['delivery_location'] ?? '') == '4' ? 'selected' : '' ?>>Referral Hospital -->
                        </option>
                    </select>
                </div>

                <!-- SECTION 4: Complications -->
                <div class="col-md-6">
                    <label for="postpartum_mother" class="form-label">Postpartum complications to the mother (within 24
                        hrs)</label>
                    <select class="form-control autosave" id="postpartum_mother" data-field="late_postpartum_mother">
                        <option value="">-- Select --</option>
                        <option value="None"
                            <?= ($labor['late_postpartum_mother'] ?? '') == 'None' ? 'selected' : '' ?>>None</option>
                        <option value="1" <?= ($labor['late_postpartum_mother'] ?? '') == '1' ? 'selected' : '' ?>>
                            Postpartum
                            Hemorrhage (PPH)</option>
                        <option value="2" <?= ($labor['late_postpartum_mother'] ?? '') == '2' ? 'selected' : '' ?>>
                            Retained Placenta /
                            membranes</option>
                        <option value="3" <?= ($labor['late_postpartum_mother'] ?? '') == '3' ? 'selected' : '' ?>>
                            Genital tract trauma
                        </option>
                        <option value="4" <?= ($labor['late_postpartum_mother'] ?? '') == '4' ? 'selected' : '' ?>>
                            Infection / Sepsis
                        </option>
                        <option value="5" <?= ($labor['late_postpartum_mother'] ?? '') == '5' ? 'selected' : '' ?>>
                            Hypertensive
                            Disorders</option>
                        <option value="6" <?= ($labor['late_postpartum_mother'] ?? '') == '6' ? 'selected' : '' ?>>Shock
                        </option>
                        <option value="7" <?= ($labor['late_postpartum_mother'] ?? '') == '7' ? 'selected' : '' ?>>Other
                        </option>
                    </select>

                    <div id="specify_mother_complications_container" class="mt-2"
                        style="display:<?= ($labor['late_postpartum_mother'] ?? '') == '7' ? 'block' : 'none' ?>;">
                        <label class="form-label">Specify Mother Complications</label>
                        <textarea class="form-control autosave" name="specify_mother_complications"
                            data-field="specify_mother_complications"
                            rows="3"><?= htmlspecialchars($labor['specify_mother_complications'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="newborn_complications" class="form-label">Complications to the newborn (within 24
                        hrs)</label>
                    <select class="form-control autosave" id="newborn_complications" data-field="complication_newborn">
                        <option value="">-- Select --</option>
                        <?php
                        $newbornOptions = [
                            1 => "None",
                            2 => "Birth Asphyxia",
                            3 => "Respiratory distress",
                            4 => "Neonatal sepsis / infection",
                            5 => "Low birth weight (<2500 g)",
                            6 => "Prematurity",
                            7 => "Hypothermia",
                            8 => "Congenital malformation",
                            9 => "Stillbirth",
                            10 => "Early neonatal death (<24 hrs)",
                            11 => "Other"
                        ];
                        foreach ($newbornOptions as $value => $label) {
                            $selected = ($labor['complication_newborn'] ?? '') == $value ? 'selected' : '';
                            echo "<option value='$value' $selected>$label</option>";
                        }
                        ?>
                    </select>

                    <div id="specify_newborn_complications_container" class="mt-2"
                        style="display:<?= ($labor['complication_newborn'] ?? '') == '11' ? 'block' : 'none' ?>;">
                        <label class="form-label">Specify Newborn Complications</label>
                        <textarea class="form-control autosave" name="specify_newborn_complications"
                            data-field="specify_complication"
                            rows="3"><?= htmlspecialchars($labor['specify_complication'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- SECTION 5: Term Delivery -->
                <div class="col-md-6">
                    <label for="term_delivery" class="form-label">Was it a term delivery?</label>
                    <select class="form-control autosave" id="term_delivery" data-field="term_delivery">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['term_delivery'] ?? '') == '1' ? 'selected' : '' ?>>Yes</option>
                        <option value="2" <?= ($labor['term_delivery'] ?? '') == '2' ? 'selected' : '' ?>>No</option>
                        <option value="Unknown" <?= ($labor['term_delivery'] ?? '') == 'Unknown' ? 'selected' : '' ?>>
                            Unknown</option>
                    </select>

                    <div class="mt-2" id="noTermReasonContainer"
                        style="display:<?= ($labor['term_delivery'] ?? '') == '2' ? 'block' : 'none' ?>;">
                        <label for="no_term" class="form-label">If not, age of pregnancy (weeks)</label>
                        <input type="number" class="form-control autosave" id="no_term" data-field="age_pregnancy"
                            placeholder="Enter age of pregnancy in weeks" min="0" max="45"
                            value="<?= htmlspecialchars($labor['age_pregnancy'] ?? '') ?>">
                    </div>
                </div>

                <!-- SECTION 6: Post-Delivery Care -->
                <div class="col-md-6">
                    <label for="episiotomy" class="form-label">Delivery with episiotomy</label>
                    <select class="form-control autosave" id="episiotomy" data-field="delivery_episiotomy">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['delivery_episiotomy'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['delivery_episiotomy'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="oxytocin_after" class="form-label">Oxytocin immediately after birth</label>
                    <select class="form-control autosave" id="oxytocin_after" data-field="immidiate_oxytocin">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['immidiate_oxytocin'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['immidiate_oxytocin'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="post_abortion" class="form-label">Post Abortion Care</label>
                    <select class="form-control autosave" id="post_abortion" data-field="post_abortion">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['post_abortion'] ?? '') == '1' ? 'selected' : '' ?>>Yes</option>
                        <option value="2" <?= ($labor['post_abortion'] ?? '') == '2' ? 'selected' : '' ?>>No</option>
                    </select>
                </div>

            </div>
        </div>




    </div>

    <!-- Delivery Outcome -->
    <div id="deliveryOutcomeForm" class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Delivery Outcome</span>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <!-- Maternal Outcome -->
                <div class="col-md-6">
                    <label for="maternal_outcome" class="form-label">Maternal Outcome</label>
                    <select class="form-control autosave" id="maternal_outcome" data-field="maternal_outcome">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['maternal_outcome'] ?? '') == '1' ? 'selected' : '' ?>>Good
                        </option>
                        <option value="2" <?= ($labor['maternal_outcome'] ?? '') == '2' ? 'selected' : '' ?>>Bad
                        </option>
                        <option value="3" <?= ($labor['maternal_outcome'] ?? '') == '3' ? 'selected' : '' ?>>Death
                        </option>
                    </select>

                    <!-- Appears only when "Death" is chosen -->
                    <div id="maternal_death_cause_container" class="mt-2"
                        style="display:<?= ($labor['maternal_outcome'] ?? '') == '3' ? 'block' : 'none' ?>;">
                        <label for="maternal_death_cause" class="form-label">Specify Cause of Death</label>
                        <input type="text" class="form-control autosave" id="maternal_death_cause"
                            name="maternal_death_cause" data-field="maternal_death_cause"
                            placeholder="e.g. Hemorrhage, Eclampsia, Sepsis"
                            value="<?= htmlspecialchars($labor['maternal_death_cause'] ?? '') ?>">
                    </div>
                </div>

            </div>
        </div>
    </div>


    <!-- Postpartum Hemorrhage (PPH) -->
    <div id="pphForm" class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Postpartum Hemorrhage (PPH)</span>
        </div>

        <div class="card-body">
            <div class="row g-3">

                <!-- Uterotonics Used -->
                <div class="col-md-6">
                    <label for="uterotonics_used" class="form-label">
                        Uterotonics used in active management of the third stage of labor
                    </label>
                    <select id="uterotonics_used" class="form-control autosave" data-field="uterotonic_3stage">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['uterotonic_3stage'] ?? '') == '1' ? 'selected' : '' ?>>Oxytocin
                        </option>
                        <option value="2" <?= ($labor['uterotonic_3stage'] ?? '') == '2' ? 'selected' : '' ?>>Carbetocin
                        </option>
                        <option value="3" <?= ($labor['uterotonic_3stage'] ?? '') == '3' ? 'selected' : '' ?>>Cytotec
                            (Misoprostol)
                        </option>
                        <option value="4" <?= ($labor['uterotonic_3stage'] ?? '') == '4' ? 'selected' : '' ?>>None
                        </option>
                        <option value="Others" <?= ($labor['uterotonic_3stage'] ?? '') == 'Others' ? 'selected' : '' ?>>
                            Others</option>
                    </select>

                    <!-- Specify Others -->
                    <div id="uterotonicsOthersContainer" class="col-12 mt-2"
                        style="display:<?= ($labor['uterotonic_3stage'] ?? '') == 'Others' ? 'block' : 'none' ?>;">
                        <label for="uterotonics_others" class="form-label">Please specify others</label>
                        <textarea id="uterotonics_others" class="form-control autosave" data-field="uterotonics_others"
                            rows="2"><?= htmlspecialchars($labor['uterotonics_others'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- Placenta Delivery -->
                <div class="col-md-6">
                    <label for="placenta_delivery" class="form-label">Placenta Delivery</label>
                    <select id="placenta_delivery" class="form-control autosave" data-field="placenta_delivery">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['placenta_delivery'] ?? '') == '1' ? 'selected' : '' ?>>
                            Spontaneous</option>
                        <option value="2" <?= ($labor['placenta_delivery'] ?? '') == '2' ? 'selected' : '' ?>>Assisted
                        </option>
                        <option value="3" <?= ($labor['placenta_delivery'] ?? '') == '3' ? 'selected' : '' ?>>Manually
                            removed</option>
                    </select>

                    <!-- Date and Time of Placenta Delivery -->
                    <div id="placenta_time_container" class="col-12 mt-2"
                        style="display:<?= !empty($labor['placenta_delivery']) ? 'block' : 'none' ?>;">
                        <label for="placenta_delivery_time" class="form-label">Date and Time of Placenta
                            Delivery</label>
                        <input type="datetime-local" class="form-control autosave" id="placenta_delivery_time"
                            name="placenta_delivery_time" data-field="placenta_delivery_time"
                            value="<?= !empty($labor['placenta_delivery_time']) ? date('Y-m-d\TH:i', strtotime($labor['placenta_delivery_time'])) : '' ?>">
                    </div>
                </div>

                <!-- Calibrated Drapes -->
                <div class="col-md-6">
                    <label for="calibrated_drapes" class="form-label">Calibrated Drapes Used to Assess Bleeding</label>
                    <select id="calibrated_drapes" class="form-control autosave" data-field="calibrated_drapes">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['calibrated_drapes'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['calibrated_drapes'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>

                    <!-- Quantity of Blood Loss appears below -->
                    <div id="blood_loss_container" class="col-12 mt-2"
                        style="display:<?= !empty($labor['blood_loss_quantity']) ? 'block' : 'none' ?>;">
                        <label for="blood_loss_quantity" class="form-label">Quantity of Blood Loss (ml)</label>
                        <input type="number" id="blood_loss_quantity" class="form-control autosave"
                            data-field="quanty_blood_loss" placeholder="Enter quantity in mL" min="0" step="1"
                            value="<?= htmlspecialchars($labor['blood_loss_quantity'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="calibrated_drapes" class="form-label">Calibrated Drapes Used to Assess Bleeding</label>
                    <select id="calibrated_drapes" class="form-control autosave" data-field="calibrated_drapes">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['calibrated_drapes'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['calibrated_drapes'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <!-- Blood Loss Quantity -->
                <div id="blood_loss_container" class="col-md-6 mt-2"
                    style="display:<?= !empty($labor['blood_loss_quantity']) ? 'block' : 'none' ?>;">
                    <label for="blood_loss_quantity" class="form-label">Quantity of Blood Loss (ml)</label>
                    <input type="number" id="blood_loss_quantity" class="form-control autosave"
                        data-field="blood_loss_quantity" placeholder="Enter quantity in mL" min="0" step="1"
                        value="<?= htmlspecialchars($labor['blood_loss_quantity'] ?? '') ?>">
                </div>

                <!-- Diagnosed with PPH -->
                <div class="col-md-6">
                    <label for="pph_diagnosed" class="form-label">Was the woman diagnosed as having Postpartum
                        Hemorrhage?</label>
                    <select id="pph_diagnosed" class="form-control autosave" data-field="postpartum_hemorrhage">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['postpartum_hemorrhage'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['postpartum_hemorrhage'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <!-- Cause of PPH -->
                <div class="col-md-6" id="pph_cause_group" style="display: none;">

                    <label for=" pph_cause" class="form-label">Cause of PPH (if known)</label>
                    <select id="pph_cause" class="form-control autosave" data-field="cause_pph">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['cause_pph'] ?? '') == '1' ? 'selected' : '' ?>>Uterine Atony
                        </option>
                        <option value="2" <?= ($labor['cause_pph'] ?? '') == '2' ? 'selected' : '' ?>>Retained Placenta
                            / tissue
                        </option>
                        <option value="3" <?= ($labor['cause_pph'] ?? '') == '3' ? 'selected' : '' ?>>Genital tract
                            Trauma
                            (lacerations, rupture)</option>
                        <option value="4" <?= ($labor['cause_pph'] ?? '') == '4' ? 'selected' : '' ?>>Coagulopathy
                        </option>
                        <option value="5" <?= ($labor['cause_pph'] ?? '') == '5' ? 'selected' : '' ?>>Other</option>
                    </select>

                    <!-- Specify Other Cause -->
                    <div id="pph_cause_other_container" class="col-12 mt-2"
                        style="display:<?= ($labor['cause_pph'] ?? '') == '5' ? 'block' : 'none' ?>;">
                        <label for="pph_cause_other" class="form-label">Specify Other Cause</label>
                        <textarea id="pph_cause_other" class="form-control autosave" data-field="other_cause" rows="3"
                            placeholder="Describe the other cause of PPH"><?= htmlspecialchars($labor['other_cause'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- Management Given -->
                <div class="col-md-6">
                    <label for="pph_management" class="form-label">
                        Management Given (select all that apply)
                    </label>
                    <select id="pph_management" class="form-control autosave" data-field="pph_management_given"
                        multiple>
                        <option value="">-- Select --</option> <!-- empty placeholder -->
                        <?php
                        $pphOptions = [
                            1 => 'Uterotonics – Oxytocin',
                            2 => 'Uterotonics – Carbetocin',
                            3 => 'Uterotonics – Cytotec',
                            4 => 'Tranexamic Acid',
                            5 => 'Uterine massage',
                            6 => 'Uterine Revision',
                            7 => 'Manual removal of placenta',
                            8 => 'Intrauterine Balloon Tamponade',
                            9 => 'Non-Pneumatic Anti-Shock Garment',
                            10 => 'Repair of lacerations',
                            11 => 'Blood transfusion',
                            12 => 'Referral to higher facility'
                        ];

                        // Convert saved value into array
                        $saved = explode(',', $labor['pph_management_given'] ?? '');

                        foreach ($pphOptions as $value => $label) {
                            $selected = in_array((string)$value, $saved) ? 'selected' : '';
                            echo "<option value='$value' $selected>$label</option>";
                        }
                        ?>
                    </select>
                </div>


            </div>

        </div>
    </div>



    <!-- Hypertensive Disorders in Pregnancy -->
    <div class="card mb-4" id="hypertensiveForm">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Hypertensive Disorders in Pregnancy</span>
        </div>

        <div class="card-body">
            <div class="row g-3">

                <!-- Type of Hypertensive Disorder -->
                <div class="col-md-6">
                    <label for="hypertensive_type" class="form-label">Type of Hypertensive Disorder</label>
                    <select id="hypertensive_type" class="form-control autosave" data-field="hypertensive_disorder">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['hypertensive_disorder'] ?? '') == '1' ? 'selected' : '' ?>>
                            Chronic Hypertension
                            (Pre-existing)</option>
                        <option value="2" <?= ($labor['hypertensive_disorder'] ?? '') == '2' ? 'selected' : '' ?>>
                            Gestational
                            Hypertension (after 20 weeks, no proteinuria)</option>
                        <option value="3" <?= ($labor['hypertensive_disorder'] ?? '') == '3' ? 'selected' : '' ?>>
                            Pre-eclampsia
                            (Hypertension + proteinuria/organ involvement)</option>
                        <option value="4" <?= ($labor['hypertensive_disorder'] ?? '') == '4' ? 'selected' : '' ?>>
                            Eclampsia
                            (hypertension + convulsions)</option>
                        <option value="5" <?= ($labor['hypertensive_disorder'] ?? '') == '5' ? 'selected' : '' ?>>HELLP
                            Syndrome
                        </option>
                        <option value="6" <?= ($labor['hypertensive_disorder'] ?? '') == '6' ? 'selected' : '' ?>>Other
                        </option>
                    </select>
                </div>

                <!-- Specify Other -->
                <div id="hypertensive_other_container" class="col-md-6 mt-2"
                    style="display:<?= ($labor['hypertensive_disorder'] ?? '') == '6' ? 'block' : 'none' ?>;">
                    <label for="hypertensive_other" class="form-label">Specify Other Hypertensive Disorder</label>
                    <input type="text" id="hypertensive_other" class="form-control autosave"
                        data-field="specify_disorder" placeholder="Please specify"
                        value="<?= htmlspecialchars($labor['specify_disorder'] ?? '') ?>">
                </div>

                <!-- Proteinuria -->
                <div class="col-md-6">
                    <label for="proteinuria" class="form-label">Proteinuria at Diagnosis (if tested)</label>
                    <select id="proteinuria" class="form-control autosave" data-field="proteinuria">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['proteinuria'] ?? '') == '1' ? 'selected' : '' ?>>None</option>
                        <option value="2" <?= ($labor['proteinuria'] ?? '') == '2' ? 'selected' : '' ?>>+</option>
                        <option value="3" <?= ($labor['proteinuria'] ?? '') == '3' ? 'selected' : '' ?>>++</option>
                        <option value="4" <?= ($labor['proteinuria'] ?? '') == '4' ? 'selected' : '' ?>>+++</option>
                        <option value="5" <?= ($labor['proteinuria'] ?? '') == '5' ? 'selected' : '' ?>>Not tested
                        </option>
                    </select>
                </div>

                <!-- Time of Diagnosis -->
                <div class="col-md-6">
                    <label for="diagnosis_time" class="form-label">Time of Diagnosis</label>
                    <input type="datetime-local" id="diagnosis_time" class="form-control autosave"
                        data-field="time_diagnosis"
                        value="<?= !empty($labor['time_diagnosis']) ? date('Y-m-d\TH:i', strtotime($labor['time_diagnosis'])) : '' ?>">
                </div>

                <!-- Symptoms Present -->
                <div class="col-md-6">
                    <label for="symptoms_present" class="form-label">Symptoms Present</label>
                    <select id="symptoms_present" class="form-control autosave" data-field="symptoms_present">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['symptoms_present'] ?? '') == '1' ? 'selected' : '' ?>>Headache
                        </option>
                        <option value="2" <?= ($labor['symptoms_present'] ?? '') == '2' ? 'selected' : '' ?>>Blurred
                            Vision / visual
                            disturbances</option>
                        <option value="3" <?= ($labor['symptoms_present'] ?? '') == '3' ? 'selected' : '' ?>>Epigastric
                            pain</option>
                        <option value="4" <?= ($labor['symptoms_present'] ?? '') == '4' ? 'selected' : '' ?>>Convulsions
                        </option>
                        <option value="5" <?= ($labor['symptoms_present'] ?? '') == '5' ? 'selected' : '' ?>>Swelling
                            (edema)</option>
                        <option value="6" <?= ($labor['symptoms_present'] ?? '') == '6' ? 'selected' : '' ?>>Other
                        </option>
                    </select>
                </div>

                <!-- Complications Noted -->
                <div class="col-md-6">
                    <label for="complications_noted" class="form-label">Complications Noted</label>
                    <select id="complications_noted" class="form-control autosave" data-field="noted_complications">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['noted_complications'] ?? '') == '1' ? 'selected' : '' ?>>
                            Eclampsia</option>
                        <option value="2" <?= ($labor['noted_complications'] ?? '') == '2' ? 'selected' : '' ?>>HELLP
                            syndrome</option>
                        <option value="3" <?= ($labor['noted_complications'] ?? '') == '3' ? 'selected' : '' ?>>
                            Pulmonary edema
                        </option>
                        <option value="4" <?= ($labor['noted_complications'] ?? '') == '4' ? 'selected' : '' ?>>Stroke
                        </option>
                        <option value="5" <?= ($labor['noted_complications'] ?? '') == '5' ? 'selected' : '' ?>>Renal
                            Failure</option>
                        <option value="6" <?= ($labor['noted_complications'] ?? '') == '6' ? 'selected' : '' ?>>Other
                        </option>
                    </select>
                </div>

                <!-- Management Given -->
                <div class="col-md-6">
                    <label for="managem_given_hyper" class="form-label">Management Given (select all that apply)</label>
                    <select id="managem_given_hyper" class="form-control autosave" data-field="hyper_management_given"
                        multiple>
                        <?php
                        $hyperOptions = [
                            1 => 'Antihypertensive therapy',
                            2 => 'Magnesium Sulfate',
                            3 => 'Corticosteroids',
                            4 => 'Fluid management',
                            5 => 'Seizure control',
                            6 => 'Referral to higher facility'
                        ];

                        // assuming stored as comma-separated list
                        $selectedHyper = explode(',', $labor['hyper_management_given'] ?? '');
                        foreach ($hyperOptions as $val => $label) {
                            $selected = in_array((string) $val, $selectedHyper) ? 'selected' : '';
                            echo "<option value='$val' $selected>$label</option>";
                        }
                        ?>
                    </select>
                </div>

                <!-- Blood Pressure -->
                <div class="col-md-3">
                    <label for="systolic" class="form-label">Systolic (mmHg)</label>
                    <input type="number" id="systolic" class="form-control autosave" data-field="bp_systolic"
                        placeholder="e.g. 140" value="<?= htmlspecialchars($labor['bp_systolic'] ?? '') ?>">
                </div>

                <div class="col-md-3">
                    <label for="diastolic" class="form-label">Diastolic (mmHg)</label>
                    <input type="number" id="diastolic" class="form-control autosave" data-field="bp_diastolic"
                        placeholder="e.g. 90" value="<?= htmlspecialchars($labor['bp_diastolic'] ?? '') ?>">
                </div>

                <!-- Outcome -->
                <div class="col-md-6">
                    <label for="outcome" class="form-label">Outcome</label>
                    <select id="outcome" class="form-control autosave" data-field="hyper_outcome">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['hyper_outcome'] ?? '') == '1' ? 'selected' : '' ?>>Mother
                            stabilized and
                            discharged</option>
                        <option value="2" <?= ($labor['hyper_outcome'] ?? '') == '2' ? 'selected' : '' ?>>Maternal death
                        </option>
                        <option value="3" <?= ($labor['hyper_outcome'] ?? '') == '3' ? 'selected' : '' ?>>Neonatal death
                        </option>
                        <option value="4" <?= ($labor['hyper_outcome'] ?? '') == '4' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>

            </div>

        </div>
    </div>



    <script>
    // (removed an orphaned autosave fragment here that threw an "Illegal return"/"await"
    //  SyntaxError and broke this whole block; the page's .autosave blur binding already
    //  saves these fields. The hyperType toggle below is kept and null-guarded.)
    document.addEventListener('DOMContentLoaded', () => {
        const hyperType = document.getElementById('hypertensive_type');
        const hyperOther = document.getElementById('hypertensive_other_container');
        if (!hyperType || !hyperOther) return;

        function toggleOther() {
            hyperOther.style.display = (hyperType.value === '6') ? 'block' : 'none';
        }

        hyperType.addEventListener('change', toggleOther);
        toggleOther(); // initialize on load
    });
    </script>
    <!-- death cause -->
    <script>
    document.getElementById('maternal_outcome').addEventListener('change', function() {
        const causeContainer = document.getElementById('maternal_death_cause_container');
        if (this.value === '3') {
            causeContainer.style.display = 'block';
        } else {
            causeContainer.style.display = 'none';
        }
    });

    // Optional: trigger once on load (handles pre-selected Death case)
    document.getElementById('maternal_outcome').dispatchEvent(new Event('change'));
    </script>
    <!-- show time of delivery -->
    <script>
    document.getElementById('placenta_delivery').addEventListener('change', function() {
        const timeContainer = document.getElementById('placenta_time_container');
        if (this.value !== '') {
            timeContainer.style.display = 'block';
        } else {
            timeContainer.style.display = 'none';
        }
    });

    // Run once on load (in case value already selected)
    document.getElementById('placenta_delivery').dispatchEvent(new Event('change'));
    </script>





</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const induction = document.getElementById('induction');
    const provider = document.getElementById('provider');
    const termDelivery = document.getElementById('term_delivery');
    const postpartumMother = document.getElementById('postpartum_mother');
    const newbornComplications = document.getElementById('newborn_complications');

    function toggleField(select, containerId, triggerValues) {
        document.getElementById(containerId).style.display =
            triggerValues.includes(select.value) ? 'block' : 'none';
    }


    // provider?.addEventListener('change', () => toggleField(provider, 'provider_other_container', ['Other']));
    termDelivery?.addEventListener('change', () => toggleField(termDelivery, 'noTermReasonContainer', ['2']));
    postpartumMother?.addEventListener('change', () => toggleField(postpartumMother,
        'specify_mother_complications_container', ['7']));
    newbornComplications?.addEventListener('change', () => toggleField(newbornComplications,
        'specify_newborn_complications_container', ['11']));
});
</script>

<!--  -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const uterotonics = document.getElementById('uterotonics_used');
    const causePPH = document.getElementById('pph_cause');
    const calibratedDrapes = document.getElementById('calibrated_drapes');

    function toggleField(select, containerId, triggerValues) {
        document.getElementById(containerId).style.display =
            triggerValues.includes(select.value) ? 'block' : 'none';
    }

    uterotonics?.addEventListener('change', () => toggleField(uterotonics, 'uterotonicsOthersContainer', [
        'Others'
    ]));
    causePPH?.addEventListener('change', () => toggleField(causePPH, 'pph_cause_other_container', ['5']));
    calibratedDrapes?.addEventListener('change', () => {
        const hasLoss = document.getElementById('blood_loss_container');
        hasLoss.style.display = (calibratedDrapes.value === '1') ? 'block' : 'none';
    });
});
</script>

<!-- JSON Autosave Script -->
<script>
function bindJsonAutosave(formSelector, hiddenInputId) {
    function updateJson() {
        const data = {};
        document.querySelectorAll(`${formSelector} [data-field]:not(.autosave)`).forEach(input => {
            const field = input.getAttribute('data-field');
            if (field) data[field] = input.value.trim();
        });

        const hiddenInput = document.getElementById(hiddenInputId);
        if (hiddenInput) {
            hiddenInput.value = JSON.stringify(data);
            hiddenInput.dispatchEvent(new Event('blur')); // Trigger autosave system
        }
    }

    // Attach event listeners for inputs and selects inside the form
    document.querySelectorAll(`${formSelector} [data-field]:not(.autosave)`).forEach(input => {
        input.addEventListener('input', updateJson);
        input.addEventListener('change', updateJson);
    });

    // Initialize once DOM content is loaded
    document.addEventListener('DOMContentLoaded', updateJson);
}

// Activate JSON autosave for each form
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const termSelect = document.querySelector('select[name="term_delivery"]');
    const noTermContainer = document.getElementById('noTermReasonContainer');
    if (!termSelect || !noTermContainer) return;   // guard: elements not on this render

    function toggleNoTermReason() {
        if (termSelect.value === 'No') {
            noTermContainer.style.display = 'block';
        } else {
            noTermContainer.style.display = 'none';
            // Optional: clear the input if hiding
            const input = noTermContainer.querySelector('input[name="no_term"]');
            if (input) input.value = '';
        }
    }

    termSelect.addEventListener('change', toggleNoTermReason);

    // Run on page load in case of pre-filled data
    toggleNoTermReason();
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.querySelector('select[name="hypertensive_type"]');
    const otherContainer = document.getElementById('hypertensive_other_container');
    const otherInput = otherContainer?.querySelector('input[name="hypertensive_other"]');

    function toggleHypertensiveOther() {
        if (typeSelect && typeSelect.value.toLowerCase().trim() === 'other') {
            otherContainer.style.display = 'block';
        } else {
            otherContainer.style.display = 'none';
            if (otherInput) otherInput.value = ''; // clear if hidden
        }
    }

    if (typeSelect && otherContainer) {
        typeSelect.addEventListener('change', toggleHypertensiveOther);
        toggleHypertensiveOther(); // run once on load for prefilled data
    }
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const causeSelect = document.querySelector('select[name="pph_cause"]');
    const otherContainer = document.getElementById('pph_cause_other_container');
    const otherTextarea = otherContainer?.querySelector('textarea[name="pph_cause_other"]');

    function toggleOtherCause() {
        if (causeSelect && causeSelect.value === 'Other') {
            otherContainer.style.display = 'block';
        } else {
            otherContainer.style.display = 'none';
            if (otherTextarea) otherTextarea.value = ''; // clear when hidden
        }
    }

    if (causeSelect && otherContainer) {
        causeSelect.addEventListener('change', toggleOtherCause);
        toggleOtherCause(); // run on page load (handles pre-filled data)
    }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modeSelect = document.querySelector('select[name="mode_delivery"]');
    const deliveryTimeContainer = document.getElementById('delivery_time_container');
    const deliveryTimeInput = deliveryTimeContainer?.querySelector('input[name="delivery_time"]');

    function toggleDeliveryTime() {
        if (modeSelect && modeSelect.value) {
            deliveryTimeContainer.style.display = 'block';
            // Auto-fill with current datetime if empty
            if (deliveryTimeInput && !deliveryTimeInput.value) {
                const now = new Date();
                const localDatetime = new Date(now.getTime() - now.getTimezoneOffset() * 60000)
                    .toISOString()
                    .slice(0, 16);
                deliveryTimeInput.value = localDatetime;
            }
        } else {
            deliveryTimeContainer.style.display = 'none';
            if (deliveryTimeInput) deliveryTimeInput.value = '';
        }
    }

    if (modeSelect && deliveryTimeContainer) {
        modeSelect.addEventListener('change', toggleDeliveryTime);
        toggleDeliveryTime(); // run on load for pre-filled data
    }
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const drapesSelect = document.querySelector('select[name="calibrated_drapes"]');
    const bloodLossContainer = document.getElementById('blood_loss_container');
    const bloodLossInput = bloodLossContainer?.querySelector('input[name="blood_loss_quantity"]');

    function toggleBloodLossInput() {
        if (drapesSelect && drapesSelect.value === 'Yes') {
            bloodLossContainer.style.display = 'block';
        } else {
            bloodLossContainer.style.display = 'none';
            if (bloodLossInput) bloodLossInput.value = ''; // clear if hidden
        }
    }

    if (drapesSelect && bloodLossContainer) {
        drapesSelect.addEventListener('change', toggleBloodLossInput);
        toggleBloodLossInput(); // run once on page load (handles pre-filled data)
    }
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const config = [{
            selectName: 'postpartum_mother',
            containerId: 'specify_mother_complications_container'
        },
        {
            selectName: 'newborn_complications',
            containerId: 'specify_newborn_complications_container'
        }
    ];

    config.forEach(({
        selectName,
        containerId
    }) => {
        const select = document.querySelector(`[name="${selectName}"]`);
        const container = document.getElementById(containerId);

        function toggleSpecify() {
            if (select && container) {
                container.style.display = select.value === 'Other' ? 'block' : 'none';
            }
        }

        // Initial check (for edit mode)
        toggleSpecify();

        // Listen for changes
        select?.addEventListener('change', toggleSpecify);
    });
});
</script>
<!-- provider -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const providerSelect = document.querySelector('select#provider');
    const providerOtherContainer = document.getElementById('provider_other_container');
    const providerOtherInput = providerOtherContainer?.querySelector('input[name="provider_other"]');

    function toggleProviderOther() {
        if (providerSelect && providerSelect.value === 'Other') {
            providerOtherContainer.style.display = 'block';
        } else {
            providerOtherContainer.style.display = 'none';
            if (providerOtherInput) providerOtherInput.value = ''; // clear input when hidden
        }
    }

    if (providerSelect && providerOtherContainer) {
        providerSelect.addEventListener('change', toggleProviderOther);
        toggleProviderOther(); // run once on load for prefilled data
    }
});
</script>

<script>
document.getElementById('induction').addEventListener('change', function() {
    const specifyContainer = document.getElementById('induction_specify_container');
    if (this.value === '1') {
        specifyContainer.style.display = 'block';
    } else {
        specifyContainer.style.display = 'none';
    }
});

// Optional: trigger once on page load to handle pre-selected values
document.getElementById('induction').dispatchEvent(new Event('change'));
</script>
<!--  -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const pphDiagnosed = document.getElementById('pph_diagnosed');
    const pphCauseGroup = document.getElementById('pph_cause_group');

    function togglePPHCause() {
        if (!pphDiagnosed || !pphCauseGroup) return;
        if (pphDiagnosed.value === '1') { // Yes
            pphCauseGroup.style.display = 'block';
        } else { // No or empty
            pphCauseGroup.style.display = 'none';
            const causeInput = pphCauseGroup.querySelector('select');
            if (causeInput) causeInput.value = '';
        }
    }

    // Initial toggle on page load
    togglePPHCause();

    // Update whenever the diagnosis changes
    pphDiagnosed.addEventListener('change', () => {
        togglePPHCause();
        // Trigger autosave for the diagnosis
        pphDiagnosed.dispatchEvent(new Event('blur'));
    });
});
</script>