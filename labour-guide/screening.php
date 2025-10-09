<?php
// screening_tests.php


$pdo = (new Database())->connect();
$patient_id = $_GET['patient_id'] ?? null;

$entry = [];
if ($patient_id) {
    $stmt = $pdo->prepare("SELECT * FROM labour_care_entries WHERE patient_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$patient_id]);
    $entry = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<div class="row m-3 p-3 border border-dark rounded shadow-sm">
<div class="col-12 form-section-title text-primary">Screening Tests</div>

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Screened for postpartum depression and anxiety?</label>
        <div>
            <label class="me-3">
                <input class="autosave" type="checkbox" name="ppd_screening" data-field="ppd_screening" value="negative"
                <?= isset($entry['ppd_screening']) && $entry['ppd_screening'] === 'negative' ? 'checked' : '' ?>>
                Screened negative for postpartum depression and anxiety
            </label>
            <label>
                <input class="autosave" type="checkbox" name="ppd_screening" data-field="ppd_screening" value="positive"
                <?= isset($entry['ppd_screening']) && $entry['ppd_screening'] === 'positive' ? 'checked' : '' ?>>
                Screened positive for postpartum depression and anxiety
            </label>
        </div>
        <div class="mt-2">
            <label class="me-3">
                <input class="autosave" type="radio" name="bonding_with_baby" data-field="bonding_with_baby" value="y"
                <?= isset($entry['bonding_with_baby']) && $entry['bonding_with_baby'] === 'y' ? 'checked' : '' ?>>
                 Yes
            </label>
            <label>
                <input class="autosave" type="radio" name="bonding_with_baby" data-field="bonding_with_baby" value="n"
                <?= isset($entry['bonding_with_baby']) && $entry['bonding_with_baby'] === 'n' ? 'checked' : '' ?>>
                No
            </label>
        </div>
    </div>

    <!-- Substance Use -->
    <div class="col-md-6">
        <label class="form-label">Substance use</label>
        <div class="mb-2">
            <label class="me-3">
                <input class="autosave" type="radio" name="substance_use" data-field="substance_use" value="negative"
                <?= isset($entry['substance_use']) && $entry['substance_use'] === 'negative' ? 'checked' : '' ?>>
                 Screened negative for substance use
            </label>
            <label>
                <input class="autosave" type="radio" name="substance_use" data-field="substance_use" value="positive"
                <?= isset($entry['substance_use']) && $entry['substance_use'] === 'positive' ? 'checked' : '' ?>>
            Screened positive for substance use
          

            </label>
              <div>Woman able and confident to care for herself? </div>
              <input class="autosave" type="radio" name="substance_use_confident" data-field="substance_use_confident" value="y"
                <?= isset($entry['substance_use_confident']) && $entry['substance_use_confident'] === 'y' ? 'checked' : '' ?>>
                Yes
            </label>
              <label>
                <input class="autosave" type="radio" name="substance_use_confident" data-field="substance_use_confident" value="n"
                <?= isset($entry['substance_use_confident']) && $entry['substance_use_confident'] === 'n' ? 'checked' : '' ?>>
                No
            </label>
        </div>

      <!-- ndabona ari ibyo ubwo nibirangira u pushinge hanyuma umbwire ndebe kuri insert
       hari ama button ari buvemo 
       niba hari ayasagutse adafite ikintu uya commenting
       ok -->
        <div>
            <input class="autosave" type="checkbox" name="social_network" data-field="social_network" value="yes"
            <?= isset($entry['social_network']) && $entry['social_network'] === 'yes' ? 'checked' : '' ?>>
            Woman has a social network able to assist her in the home?
            <label class="me-3">
                <input class="autosave" type="radio" name="social_network" data-field="social_network" value="y"
                <?= isset($entry['social_network']) && $entry['social_network'] === 'y' ? 'checked' : '' ?>>
                Yes
            </label>
            <label>
                <input class="autosave" type="radio" name="social_network" data-field="social_network" value="n"
                <?= isset($entry['social_network']) && $entry['social_network'] === 'n' ? 'checked' : '' ?>>
                No
            </label>
        </div>
    </div>

    <!-- HIV / RPR catch-up -->
    <div class="col-md-6">
        <label class="form-label">HIV / RPR Catch-up</label>
        <div>
            <label class="me-2">
                <input class="autosave" type="checkbox" name="hiv_catchup" data-field="hiv_catchup" value="on"
                <?= isset($entry['hiv_catchup']) && $entry['hiv_catchup'] === 'on' ? 'checked' : '' ?>>
                HIV catch-up
            </label>
            <label class="me-2">
                <input class="autosave" type="radio" name="hiv_catchup" data-field="hiv_catchup" value="negative"
                <?= isset($entry['hiv_catchup']) && $entry['hiv_catchup'] === 'negative' ? 'checked' : '' ?>>
                Negative
            </label>
            <label>
                <input class="autosave" type="radio" name="hiv_catchup" data-field="hiv_catchup" value="positive"
                <?= isset($entry['hiv_catchup']) && $entry['hiv_catchup'] === 'positive' ? 'checked' : '' ?>>
                Positive
            </label>
        </div>

        <div class="mt-2">
            RPR catch-up
            <label class="me-2">
                <input class="autosave" type="radio" name="rpr_catchup" data-field="rpr_catchup" value="negative"
                <?= isset($entry['rpr_catchup']) && $entry['rpr_catchup'] === 'negative' ? 'checked' : '' ?>>
                Negative
            </label>
            <label>
                <input class="autosave" type="radio" name="rpr_catchup" data-field="rpr_catchup" value="positive"
                <?= isset($entry['rpr_catchup']) && $entry['rpr_catchup'] === 'positive' ? 'checked' : '' ?>>
                Positive
            </label>
        </div>
    </div>

    <!-- Prevention / Treatment / Referral -->
    <div class="col-12 form-section-title text-primary mt-3">Prevention / Treatment / Referral</div>

    <div class="col-md-4">
        <label class="form-label">Family Planning Received?</label>
        <div>
            <label class="me-3">
                <input class="autosave" type="radio" name="fp_method_received" data-field="fp_method_received" value="y"
                <?= isset($entry['fp_method_received']) && $entry['fp_method_received'] === 'y' ? 'checked' : '' ?>>
                Yes
            </label>
            <label>
                <input class="autosave" type="radio" name="fp_method_received" data-field="fp_method_received" value="n"
                <?= isset($entry['fp_method_received']) && $entry['fp_method_received'] === 'n' ? 'checked' : '' ?>>
                No
            </label>
        </div>
        <input class="form-control autosave mt-1" name="fp_method" data-field="fp_method" type="text"
            placeholder="e.g., 30 tablets, 1x/day" value="<?= htmlspecialchars($entry['fp_method'] ?? '') ?>">

        <div class="mt-2">
            <input class="autosave" type="checkbox" name="iron_folate" data-field="iron_folate" value="y"
            <?= isset($entry['iron_folate']) && $entry['iron_folate'] === 'y' ? 'checked' : '' ?>>
            Iron / Folate
        </div>
    </div>

    <div class="col-md-4">
        <div class="mt-2">
            <input class="autosave" type="checkbox" name="advice_oral_analgesia" data-field="advice_oral_analgesia" value="y"
            <?= isset($entry['advice_oral_analgesia']) && $entry['advice_oral_analgesia'] === 'y' ? 'checked' : '' ?>>
            Oral analgesia for perineal pain relief
        </div>
        <div>
            <input class="autosave" type="checkbox" name="advice_pharmacological_relief" data-field="advice_pharmacological_relief" value="y"
            <?= isset($entry['advice_pharmacological_relief']) && $entry['advice_pharmacological_relief'] === 'y' ? 'checked' : '' ?>>
            Pharmacological relief of uterine cramping
        </div>
        <div>
            <input class="autosave" type="checkbox" name="advice_non_pharmacological_engorgement" data-field="advice_non_pharmacological_engorgement" value="y"
            <?= isset($entry['advice_non_pharmacological_engorgement']) && $entry['advice_non_pharmacological_engorgement'] === 'y' ? 'checked' : '' ?>>
            Non-pharmacological interventions for breast engorgement
        </div>
        <div>
            <input class="autosave" type="checkbox" name="advice_non_pharmacological_mastitis" data-field="advice_non_pharmacological_mastitis" value="y"
            <?= isset($entry['advice_non_pharmacological_mastitis']) && $entry['advice_non_pharmacological_mastitis'] === 'y' ? 'checked' : '' ?>>
            Non-pharmacological interventions to prevent mastitis
        </div>
    </div>

    <div class="col-md-4">
        <div>
            <input class="autosave" type="checkbox" name="advice_prevention_constipation" data-field="advice_prevention_constipation" value="y"
            <?= isset($entry['advice_prevention_constipation']) && $entry['advice_prevention_constipation'] === 'y' ? 'checked' : '' ?>>
            Prevention of postpartum constipation
        </div>
        <input class="form-control autosave mt-1" name="advice_other_1" data-field="advice_other_1" type="text"
            placeholder="" value="<?= htmlspecialchars($entry['advice_other_1'] ?? '') ?>">
        <input class="form-control autosave mt-1" name="advice_other_2" data-field="advice_other_2" type="text"
            placeholder="" value="<?= htmlspecialchars($entry['advice_other_2'] ?? '') ?>">
        <input class="form-control autosave mt-1" name="advice_other_3" data-field="advice_other_3" type="text"
            placeholder="" value="<?= htmlspecialchars($entry['advice_other_3'] ?? '') ?>">
    </div>
</div>
</div>