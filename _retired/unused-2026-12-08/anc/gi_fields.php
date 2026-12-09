                <?php $yesno = '<option value="">... Select ...</option><option>Yes</option><option>No</option>'; ?>

                <!-- ===== Group: History & chronic conditions ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">History &amp; chronic conditions</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">Surgical history / cervical trauma / cerclage&nbsp;<font color=red>*</font></label>
                            <select name="surgical_cervical_trauma" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">History of kidney problems&nbsp;<font color=red>*</font></label>
                            <select name="kidney_history" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">Lung disease history&nbsp;<font color=red>*</font></label>
                            <select name="lung_disease_history" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">Mental illness&nbsp;<font color=red>*</font></label>
                            <select name="mental_illness" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">History of heart disease <span style="color:red;">*</span></label>
                            <select name="heart_disease_history" id="heart_disease_history" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f" id="heart_disease_type_group" style="display:block;">
                            <label class="form-label">Heart disease — select all that apply <span style="color:red;">*</span></label>
                            <select name="heart_disease_type[]" id="heart_disease_type" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> multiple>
                                <option value="">-- Select --</option>
                                <option value="Heart Disease 1">Heart Disease 1</option>
                                <option value="Heart Disease 2">Heart Disease 2</option>
                                <option value="Heart Disease 3">Heart Disease 3</option>
                                <option value="Congenital Heart Defect">Congenital Heart Defect</option>
                                <option value="Rheumatic Heart Disease">Rheumatic Heart Disease</option>
                            </select>
                            <div id="selected_tags" class="d-flex flex-wrap mt-2"></div>
                            <input type="hidden" name="heart_disease_type[]" id="heart_disease_hidden">
                        </div>
                        <div class="anc-f dependent-group" id="heart_disease_med_group" style="display:none;">
                            <label class="form-label" id="heart_disease_med_label">Please specify heart disease medication</label>
                            <input type="text" name="heart_disease_med_specify" id="heart_disease_med_specify" class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">History of Diabetes <span style="color:red;">*</span></label>
                            <select name="diabetes_history" id="diabetes_history" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="diabetes_med_group" style="display:none;">
                            <label class="form-label">Currently on medication for diabetes?</label>
                            <select name="diabetes_medication" id="diabetes_medication" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="diabetes_specify_group" style="display:none;">
                            <label class="form-label" id="diabetes_specify_label">Please specify diabetes medication</label>
                            <input type="text" name="diabetes_medication_specify" id="diabetes_medication_specify" class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">History / current hypertension? <span style="color:red;">*</span></label>
                            <select name="hypertension_history" id="hypertension_history" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="hypertension_med_group" style="display:none;">
                            <label class="form-label">Currently on medication for hypertension? <span style="color:red;">*</span></label>
                            <select name="hypertension_medication" id="hypertension_medication" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="hypertension_specify_group" style="display:none;">
                            <label class="form-label" id="hypertension_specify_label">Specify medication of hypertension</label>
                            <input type="text" name="hypertension_medication_specify" id="hypertension_medication_specify" class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                        </div>
                    </div>
                </div>

                <!-- ===== Group: Medication & allergies ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">Medication &amp; allergies</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">Is she currently taking medicines? <span style="color:red;">*</span></label>
                            <select name="taking_medicines" id="taking_medicines" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="specify_medicines_group" style="display:none;">
                            <label class="form-label" id="specify_medicines_label">Specify Medicines</label>
                            <input type="text" name="specify_medicines" id="specify_medicines" class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">Any medical allergies <span style="color:red;">*</span></label>
                            <select name="medical_allergies" id="medical_allergies" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="allergies_specify_group" style="display:none;">
                            <label class="form-label" id="allergies_specify_label">Specify allergies</label>
                            <input type="text" name="allergy_spec" id="allergies_specify" class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                        </div>
                    </div>
                </div>

                <!-- ===== Group: Lifestyle ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">Lifestyle</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">Does she take alcohol?&nbsp;<font color=red>*</font></label>
                            <select name="alcohol_use" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">Does she take tobacco?&nbsp;<font color=red>*</font></label>
                            <select name="tobacco_use" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                    </div>
                </div>

                <!-- ===== Group: HIV, STI & screening ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">HIV, STI &amp; screening</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">HIV Test&nbsp;<font color=red>*</font></label>
                            <select name="hiv_test" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                                <option value="">-- Select --</option>
                                <option>Negative</option>
                                <option>Positive</option>
                                <option>Unknown</option>
                            </select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">STI Screening&nbsp;<font color=red>*</font></label>
                            <select name="sti_screening" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                                <option value="">-- Select --</option>
                                <option>Negative</option>
                                <option>Positive</option>
                                <option>Not Done</option>
                                <option>Not Applicable</option>
                            </select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">TORCH Screening</label>
                            <select name="torch_screening" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                                <option value="">-- Select --</option>
                                <option value="Yes">Yes</option>
                                <option value="No">No</option>
                            </select>
                        </div>
                        <!-- dependency of hiv positive -->
                        <div id="hivPositiveSection" class="anc-span-all anc-branch" style="display:none;">
                            <div class="anc-grp-h full">HIV positive — details</div>
                            <div class="row">
                                <div class="col-md-6">
                                    <label class="form-label">HIV Status Type</label>
                                    <select name="hiv_status_type" id="hivStatusType" class="form-control">
                                        <option value="">-- Select --</option>
                                        <option value="known">Known HIV Positive</option>
                                        <option value="new">Newly Diagnosed</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">On ART (Treatment)?</label>
                                    <select name="on_art" id="onArt" class="form-control">
                                        <option value="">-- Select --</option>
                                        <option value="1">Yes</option>
                                        <option value="0">No</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mt-3" id="artDateSection" style="display:none;">
                                <div class="col-md-6">
                                    <label class="form-label">ART Start Date</label>
                                    <input type="text" id="art_start_date" name="art_start_date" class="form-control" placeholder="Select date">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ===== Group: Risk assessment ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">Risk assessment</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">Is Risky</label>
                            <select class="form-control" name="is_risky" id="is_risky_field" <?php if ($discharged === true) echo 'disabled'; ?>>
                                <option value="">Unknown</option>
                                <option value="1">Yes</option>
                                <option value="0">No</option>
                            </select>
                        </div>
                        <div class="anc-f anc-span-all">
                            <div id="risk-warning" class="alert alert-warning" style="display:none;">
                                <strong><i class="fas fa-exclamation-triangle"></i> This pregnancy is marked as RISKY because:</strong>
                                <ul id="risk-reasons" class="mb-0 mt-2"></ul>
                            </div>
                        </div>
                    </div>
                </div>
