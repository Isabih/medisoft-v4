<link rel="stylesheet" type="text/css" href="styles.css">

<div class="main-container">
    <div class="form-wrapper">
        <!-- Header -->
        <div class="header">
            <h1>Maternal Health Record</h1>
            <p>Pregnancy and Delivery Information Form</p>
        </div>

        <!-- Form -->
        <div class="form-container">
            <form action="##" method="post">
                
                <!-- Pregnancy Information -->
                <div class="section-header">
                    <h3>Pregnancy Information</h3>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="gestite">Gestité/Gestity</label>
                        <select id="gestite" name="gestite" required>
                            <option value="" disabled selected>-- Select Gestité --</option>
                            <?php for ($k = 0; $k <= 20; $k++) { echo "<option value=\"$k\">$k</option>"; } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="parity">Parité/Parity</label>
                        <select id="parity" name="parity" required>
                            <option value="" disabled selected>-- Select Parité --</option>
                            <?php for ($b = 0; $b <= 20; $b++) { echo "<option value=\"$b\">$b</option>"; } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="DDR">DDR/LMP</label>
                        <input type="date" id="DDR" name="DDR" required>
                    </div>

                    <div class="form-group">
                        <label for="DPA">DPA/EDD</label>
                        <input type="date" id="DPA" name="DPA" required>
                    </div>

                    <div class="form-group">
                        <label for="gest_age">Gestational age in weeks</label>
                        <input type="text" id="gest_age" name="gest_age" inputmode="numeric" pattern="^([7-9]|[1-8][0-9]|90)$" required placeholder="Enter weeks (7-90)">
                    </div>

                    <div class="form-group">
                        <label for="bpm">Fetal Heart Rate (bpm)</label>
                        <select id="bpm" name="bpm" required>
                            <option value="">-- Select Heart Rate --</option>
                            <?php for ($i = 60; $i <= 200; $i++) { echo "<option value=\"$i\">$i</option>"; } ?>
                        </select>
                    </div>
                </div>

                <!-- Medical History -->
                <div class="section-header medical">
                    <h3>Medical History</h3>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="cs_count">Number of C/section</label>
                        <select id="cs_count" name="cs_count" required>
                            <option value="" disabled selected>-- Select Number --</option>
                            <?php for ($j = 0; $j <= 10; $j++) { echo "<option value=\"$j\">$j</option>"; } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="last_birth_date">Date of birth for last born</label>
                        <input type="date" id="last_birth_date" name="last_birth_date" required>
                    </div>

                    <div class="form-group">
                        <label for="term">Term of Pregnancy</label>
                        <select id="term" name="term" required>
                            <option value="" disabled selected>-- Select Term --</option>
                            <option value="term">Term delivery (37-42 weeks)</option>
                            <option value="premature">Premature (<37 weeks)</option>
                            <option value="post">Post term (>42 weeks)</option>
                        </select>
                    </div>
                </div>

                <!-- Delivery Information -->
                <div class="section-header delivery">
                    <h3>Delivery Information</h3>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="delivery_date">Date and time of delivery</label>
                        <input type="datetime-local" id="delivery_date" name="delivery_date" required>
                    </div>

                    <div class="form-group">
                        <label class="radio-group-label">Companion during labor (Y/N)</label>
                        <div class="radio-container">
                            <label class="radio-option">
                                <input type="radio" name="accompany" value="Y" required> Yes
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="accompany" value="N" required> No
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="onset_labour">Onset of labour</label>
                        <input type="text" name="onset_labour" required>
                    </div>

                    <div class="form-group">
                        <label class="radio-group-label">Prolonged labour (Y/N)</label>
                        <div class="radio-container">
                            <label class="radio-option">
                                <input type="radio" name="prolonged_labour" value="Y" required> Yes
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="prolonged_labour" value="N" required> No
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="radio-group-label">Use of Oxytocin (Y/N)</label>
                        <div class="radio-container">
                            <label class="radio-option">
                                <input type="radio" name="oxytocin_use" value="Y" required> Yes
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="oxytocin_use" value="N" required> No
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="radio-group-label">Delivery location</label>
                        <div class="radio-container">
                            <label class="radio-option">
                                <input type="radio" name="delivery_place" value="H" required> Home
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="delivery_place" value="F" required> Facility
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="radio-group-label">Delivery with episiotomy (Y/N)</label>
                        <div class="radio-container">
                            <label class="radio-option">
                                <input type="radio" name="episiotomy" value="Y" required> Yes
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="episiotomy" value="N" required> No
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="radio-group-label">Provider qualification</label>
                        <div class="radio-container provider">
                            <label class="radio-option">
                                <input type="radio" name="provider" value="D" required> Doctor
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="provider" value="M" required> Midwife
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="provider" value="N" required> Nurse
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="radio-group-label">Oxytocin after birth (Y/N)</label>
                        <div class="radio-container">
                            <label class="radio-option">
                                <input type="radio" name="oxytocin_birth" value="Y" required> Yes
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="oxytocin_birth" value="N" required> No
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="submit-container">
                    <button type="submit" class="submit-btn">Proceed</button>
                </div>
            </form>
        </div>
    </div>
</div>