<?php
// baby.php

// ====== DATABASE CONNECTION ======
$host = 'localhost';
$dbname = 'remeranew'; // <-- replace with your DB name
$username = 'root';             // XAMPP default
$password = 'raymond1';                 // XAMPP default

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// ====== GET PATIENT ENTRY ======
$patient_id = $_GET['patient_id'] ?? null;
$entry = [];

if ($patient_id) {
    $stmt = $pdo->prepare("SELECT * FROM labour_care_entries WHERE patient_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$patient_id]);
    $entry = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<div >Baby:</div>
<div class="row m-3 p-3 border border-dark rounded shadow-sm">

    <!-- Danger Signs -->
    <div class="col-md-3">
        <label class="form-label">Presence of danger signs?</label>
        <div>
            <label class="me-2">
                <input class="autosave" type="radio" name="baby_danger_signs" data-field="baby_danger_signs" value="y"
                <?= (isset($entry['baby_danger_signs']) && $entry['baby_danger_signs'] === 'y') ? 'checked' : '' ?>>
                Yes
            </label>
            <label>
                <input class="autosave" type="radio" name="baby_danger_signs" data-field="baby_danger_signs" value="n"
                <?= (isset($entry['baby_danger_signs']) && $entry['baby_danger_signs'] === 'n') ? 'checked' : '' ?>>
                No
            </label>
        </div>
        <div class="mt-2">
            <input class="form-control autosave" name="baby_danger_signs_list" data-field="baby_danger_signs_list"
                type="text" placeholder="If yes, list:" value="<?= htmlspecialchars($entry['baby_danger_signs_list'] ?? '') ?>">
        </div>

        <!-- Treatment & Condition -->
        <div class="mt-2">
            <label class="me-2">
                <input class="autosave" type="radio" name="baby_under_treatment" data-field="baby_under_treatment" value="y"
                <?= (isset($entry['baby_under_treatment']) && $entry['baby_under_treatment'] === 'y') ? 'checked' : '' ?>>
                Under treatment for a complication?
            </label>
            <label>
                <input class="autosave" type="radio" name="baby_under_treatment" data-field="baby_under_treatment" value="n"
                <?= (isset($entry['baby_under_treatment']) && $entry['baby_under_treatment'] === 'n') ? 'checked' : '' ?>>
                No
            </label>

            <div class="mt-2">
                <label class="me-2">
                    <input class="autosave" type="radio" name="baby_condition_stabilized" data-field="baby_condition_stabilized" value="y"
                    <?= (isset($entry['baby_condition_stabilized']) && $entry['baby_condition_stabilized'] === 'y') ? 'checked' : '' ?>>
                    If yes, has the condition stabilized?
                </label>
                <label>
                    <input class="autosave" type="radio" name="baby_condition_stabilized" data-field="baby_condition_stabilized" value="n"
                    <?= (isset($entry['baby_condition_stabilized']) && $entry['baby_condition_stabilized'] === 'n') ? 'checked' : '' ?>>
                    No
                </label>
            </div>

            <div class="mt-2">
                <label class="me-2">
                    <input class="autosave" type="radio" name="baby_medications" data-field="baby_medications" value="y"
                    <?= (isset($entry['baby_medications']) && $entry['baby_medications'] === 'y') ? 'checked' : '' ?>>
                    Medications?
                </label>
                <label>
                    <input class="autosave" type="radio" name="baby_medications" data-field="baby_medications" value="n"
                    <?= (isset($entry['baby_medications']) && $entry['baby_medications'] === 'n') ? 'checked' : '' ?>>
                    No
                </label>

                <div class="mt-2">
                    <label class="me-2">
                        <input class="autosave" type="radio" name="baby_medications_home" data-field="baby_medications_home" value="y"
                        <?= (isset($entry['baby_medications_home']) && $entry['baby_medications_home'] === 'y') ? 'checked' : '' ?>>
                        If yes, can medications be continued at home?
                    </label>
                    <label>
                        <input class="autosave" type="radio" name="baby_medications_home" data-field="baby_medications_home" value="n"
                        <?= (isset($entry['baby_medications_home']) && $entry['baby_medications_home'] === 'n') ? 'checked' : '' ?>>
                        No
                    </label>
                </div>
            </div>
        </div>
    </div>

    <!-- Vitals & Physical Exam -->
    <div class="col-md-3">
        <input class="form-control autosave mb-1" name="baby_temperature" data-field="baby_temperature" type="text" placeholder="T° (°C)" value="<?= htmlspecialchars($entry['baby_temperature'] ?? '') ?>">
        <input class="form-control autosave mb-1" name="baby_heart_rate" data-field="baby_heart_rate" type="text" placeholder="HR (bpm)" value="<?= htmlspecialchars($entry['baby_heart_rate'] ?? '') ?>">
        <input class="form-control autosave mb-1" name="baby_respirations" data-field="baby_respirations" type="text" placeholder="Respirations (bpm)" value="<?= htmlspecialchars($entry['baby_respirations'] ?? '') ?>">
        <input class="form-control autosave mb-1" name="baby_weight" data-field="baby_weight" type="text" placeholder="Weight (kg)" value="<?= htmlspecialchars($entry['baby_weight'] ?? '') ?>">

        <input class="form-control autosave mb-1" name="baby_skin_colour" data-field="baby_skin_colour" type="text" placeholder="Skin colour" value="<?= htmlspecialchars($entry['baby_skin_colour'] ?? '') ?>">
        <input class="form-control autosave mb-1" name="baby_movement_tone" data-field="baby_movement_tone" type="text" placeholder="Movement and tone" value="<?= htmlspecialchars($entry['baby_movement_tone'] ?? '') ?>">
        <input class="form-control autosave mb-1" name="baby_cord_appearance" data-field="baby_cord_appearance" type="text" placeholder="Cord appearance" value="<?= htmlspecialchars($entry['baby_cord_appearance'] ?? '') ?>">

        <div class="mt-2">
            <label class="me-2">
                <input class="autosave" type="radio" name="baby_abnormalities" data-field="baby_abnormalities" value="y"
                <?= (isset($entry['baby_abnormalities']) && $entry['baby_abnormalities'] === 'y') ? 'checked' : '' ?>>
                Any abnormalities?
            </label>
            <label>
                <input class="autosave" type="radio" name="baby_abnormalities" data-field="baby_abnormalities" value="n"
                <?= (isset($entry['baby_abnormalities']) && $entry['baby_abnormalities'] === 'n') ? 'checked' : '' ?>>
                No
            </label>
        </div>
    </div>

    <!-- Abnormalities Description & Urine/Stool -->
    <div class="col-md-3">
        <input class="form-control autosave mb-1" name="baby_abnormalities_desc" data-field="baby_abnormalities_desc" type="text" placeholder="If yes, describe:" value="<?= htmlspecialchars($entry['baby_abnormalities_desc'] ?? '') ?>">

        <div class="mt-2">
            <label class="me-2">
                <input class="autosave" type="radio" name="baby_passing_urine" data-field="baby_passing_urine" value="y"
                <?= (isset($entry['baby_passing_urine']) && $entry['baby_passing_urine'] === 'y') ? 'checked' : '' ?>>
                Passing urine?
            </label>
            <label>
                <input class="autosave" type="radio" name="baby_passing_urine" data-field="baby_passing_urine" value="n"
                <?= (isset($entry['baby_passing_urine']) && $entry['baby_passing_urine'] === 'n') ? 'checked' : '' ?>>
                No
            </label>

            <label class="ms-4 me-2">
                <input class="autosave" type="radio" name="baby_passing_stool" data-field="baby_passing_stool" value="y"
                <?= (isset($entry['baby_passing_stool']) && $entry['baby_passing_stool'] === 'y') ? 'checked' : '' ?>>
                Passing stool?
            </label>
            <label>
                <input class="autosave" type="radio" name="baby_passing_stool" data-field="baby_passing_stool" value="n"
                <?= (isset($entry['baby_passing_stool']) && $entry['baby_passing_stool'] === 'n') ? 'checked' : '' ?>>
                No
            </label>
        </div>
    </div>

    <!-- Screening Tests -->
    <div class="col-md-12 form-section-title">Baby Screening:</div>
    <div class="col-md-6">
        <div class="ms-2 mb-2">
            <input class="autosave" type="checkbox" name="baby_eye_abnormalities" data-field="baby_eye_abnormalities" value="y"
            <?= (isset($entry['baby_eye_abnormalities']) && $entry['baby_eye_abnormalities'] === 'y') ? 'checked' : '' ?>>
            Screened for abnormalities of the eye
            <label class="ms-2">
                <input class="autosave" type="radio" name="baby_eye_abnormalities" data-field="baby_eye_abnormalities" value="negative"
                <?= (isset($entry['baby_eye_abnormalities']) && $entry['baby_eye_abnormalities'] === 'negative') ? 'checked' : '' ?>>
                Negative
            </label>
            <label class="ms-2">
                <input class="autosave" type="radio" name="baby_eye_abnormalities" data-field="baby_eye_abnormalities" value="positive"
                <?= (isset($entry['baby_eye_abnormalities']) && $entry['baby_eye_abnormalities'] === 'positive') ? 'checked' : '' ?>>
                Positive
            </label>
        </div>
        <!-- Add more baby screening fields similarly... -->
    </div>

    <!-- Prevention/Treatment -->
    <div class="col-md-3">
        <input class="form-control autosave mb-1" name="baby_prevention_1" data-field="baby_prevention_1" type="text" value="<?= htmlspecialchars($entry['baby_prevention_1'] ?? '') ?>">
        <input class="form-control autosave mb-1" name="baby_prevention_2" data-field="baby_prevention_2" type="text" value="<?= htmlspecialchars($entry['baby_prevention_2'] ?? '') ?>">
        <input class="form-control autosave mb-1" name="baby_prevention_3" data-field="baby_prevention_3" type="text" value="<?= htmlspecialchars($entry['baby_prevention_3'] ?? '') ?>">
        <input class="form-control autosave mb-1" name="baby_prevention_4" data-field="baby_prevention_4" type="text" value="<?= htmlspecialchars($entry['baby_prevention_4'] ?? '') ?>">
    </div>

    <div class="col-md-3">
        <label class="form-label">Next postnatal care visit appointment date:</label>
        <input class="form-control autosave" name="baby_next_appointment_date" data-field="baby_next_appointment_date" type="date" value="<?= htmlspecialchars($entry['baby_next_appointment_date'] ?? '') ?>">
        <label class="form-label mt-2">Name of healthcare provider signing the discharge form:</label>
        <input class="form-control autosave" name="baby_healthcare_provider" data-field="baby_healthcare_provider" type="text" value="<?= htmlspecialchars($entry['baby_healthcare_provider'] ?? '') ?>">
        <input class="form-control autosave mt-1" name="baby_discharge_form_sign" data-field="baby_discharge_form_sign" type="text" value="<?= htmlspecialchars($entry['baby_discharge_form_sign'] ?? '') ?>">
    </div>

</div>
