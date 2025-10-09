<?php
// woman_section.php
// Assumes $entry is defined
$radio_groups = [
    'hiv_status_admission' => ['label'=>'HIV Status','options'=>['P'=>'Positive','N'=>'Negative']],
    'syphilis_status' => ['label'=>'Syphilis Status','options'=>['N'=>'Negative','P'=>'Positive']],
    'danger_signs' => ['label'=>'Presence of Danger Signs?','options'=>['Y'=>'Yes','N'=>'No']],
    'under_treatment' => ['label'=>'Under treatment for a complication?','options'=>['Y'=>'Yes','N'=>'No']],
    'condition_stabilized' => ['label'=>'Condition stabilized?','options'=>['Y'=>'Yes','N'=>'No']],
    'pallor' => ['label'=>'Conjunctival / palmar pallor','options'=>['Y'=>'Yes','N'=>'No']],
    'breasts' => ['label'=>'Breasts','options'=>['Y'=>'Yes','N'=>'No']],
    'uterine_tenderness' => ['label'=>'Uterine tenderness','options'=>['Y'=>'Yes','N'=>'No']],
    'voiding_difficulty' => ['label'=>'Voiding without difficulty?','options'=>['y'=>'Yes','n'=>'No']],
    'urinary_incontinence' => ['label'=>'Urinary incontinence?','options'=>['y'=>'Yes','n'=>'No']],
    'bowel_function' => ['label'=>'Bowel function normal?','options'=>['y'=>'Yes','n'=>'No']],
    'fecal_incontinence' => ['label'=>'Fecal incontinence?','options'=>['y'=>'Yes','n'=>'No']]
];
?>
<div class="col-12 form-section-title text-primary fw-bold"> Woman</div>

<div  class="row m-3 p-3 border border-dark rounded shadow-sm">

    <!-- Radio Groups -->
    <?php foreach ($radio_groups as $field => $group): ?>
        <div class="col-md-3">
            <label class="form-label"><?= $group['label'] ?></label>
            <div>
                <?php foreach($group['options'] as $value => $label): ?>
                    <label class="<?= $value!=='P' && $value!=='Y' && $value!=='y' ? 'ms-2':'' ?>">
                        <input class="autosave" type="radio" name="<?= $field ?>" data-field="<?= $field ?>" value="<?= $value ?>" <?= (isset($entry[$field]) && $entry[$field]===$value) ? 'checked' : '' ?>>
                        <?= $label ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Dates / Text Fields -->
    <div class="col-md-3">
        <label class="form-label">Date of HIV Test</label>
        <input class="form-control autosave" data-field="hiv_status_date" type="date" value="<?= htmlspecialchars($entry['hiv_status_date'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Date of Syphilis Test</label>
        <input class="form-control autosave" data-field="syphilis_status_date" type="date" value="<?= htmlspecialchars($entry['syphilis_status_date'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Haemoglobin (g/dL)</label>
        <input class="form-control autosave" data-field="haemoglobin" type="text" placeholder="e.g., 11.5" value="<?= htmlspecialchars($entry['haemoglobin'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Date of Haemoglobin Test</label>
        <input class="form-control autosave" data-field="haemoglobin_date" type="date" value="<?= htmlspecialchars($entry['haemoglobin_date'] ?? '') ?>">
    </div>
    
    <!-- Danger Signs List -->
    <div class="col-md-9">
        <label class="form-label">If yes, list:</label>
        <input class="form-control autosave" data-field="danger_signs_list" type="text" value="<?= htmlspecialchars($entry['danger_signs_list'] ?? '') ?>">
    </div>

    <!-- Other Physical Exam / Vitals -->
    <div class="col-md-3">
        <label class="form-label">Temperature (°C)</label>
        <input class="form-control autosave" data-field="temperature" type="text" placeholder="e.g., 37.5" value="<?= htmlspecialchars($entry['temperature'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Pulse (bpm)</label>
        <input class="form-control autosave" data-field="pulse" type="text" placeholder="e.g., 80" value="<?= htmlspecialchars($entry['pulse'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Uterine height</label>
        <input class="form-control autosave" data-field="uterine_height" type="text" placeholder="e.g., 20 cm" value="<?= htmlspecialchars($entry['uterine_height'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Uterine tone</label>
        <input class="form-control autosave" data-field="uterine_tone" type="text" placeholder="e.g., Firm" value="<?= htmlspecialchars($entry['uterine_tone'] ?? '') ?>">
    </div>
<br>
    <!-- Incisions / Tears / Lochia -->
    <div class="col-md-3">
        <div class="form-text">Caesarean incision / genital tears</div>
        <input class="form-control autosave" data-field="caesarean_incision" type="text" placeholder="Caesarean incision" value="<?= htmlspecialchars($entry['caesarean_incision'] ?? '') ?>">
        
    </div>
    <div class="col-md-3">
        <label class="form-label">Lochia</label>
        <input class="form-control autosave mt-1" data-field="lochia_colour" type="text" placeholder="Colour" value="<?= htmlspecialchars($entry['lochia_colour'] ?? '') ?>">
        <input class="form-control autosave mt-1" data-field="lochia_odour" type="text" placeholder="Odour" value="<?= htmlspecialchars($entry['lochia_odour'] ?? '') ?>">
        <input class="form-control autosave mt-1" data-field="lochia_amount" type="text" placeholder="Amount" value="<?= htmlspecialchars($entry['lochia_amount'] ?? '') ?>">
    </div><br> 
    <br> 
    <div class="col-md-6">
        <div class="form-text">Condition of the perineum</div>
        <input class="form-control autosave" data-field="perineum_condition" type="text" placeholder="Perineum condition" value="<?= htmlspecialchars($entry['perineum_condition'] ?? '') ?>">
        <br> 
        <div class="form-text">Any genital tears</div>
        <input class="form-control autosave mt-1" data-field="genital_tears" type="text" placeholder="Genital tears" value="<?= htmlspecialchars($entry['genital_tears'] ?? '') ?>">
      
    </div>

</div>
