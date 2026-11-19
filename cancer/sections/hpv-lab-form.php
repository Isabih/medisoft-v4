<?php /** HPV / oncology screening lab results */ ?>
<div class="hz-cancer-pane" id="hpvPane" data-form="hpv">
    <h3>Oncology Screening Lab Results (HPV)</h3>
    <p class="hz-cancer-note">Specimen detail and genotype panel. Optional <code>lab_order_id</code> links to an existing host laboratory order from the Consultation → Exams tab.</p>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label>Specimen code</label>
            <input type="text" class="form-control form-control-sm" data-h="specimen_code" placeholder="Fosaid/year/annual_registration_number">
        </div>
        <div class="hz-cancer-field">
            <label>Sampling method</label>
            <select class="form-select form-select-sm" data-h="sampling_method">
                <option value="">—</option>
                <option value="provider">Provider collected</option>
                <option value="self">Self collected</option>
            </select>
        </div>
        <div class="hz-cancer-field">
            <label>HPV result</label>
            <select class="form-select form-select-sm" data-h="result">
                <option value="">—</option>
                <option value="positive">HPV Positive</option>
                <option value="negative">HPV Negative</option>
                <option value="failed">Failed results</option>
            </select>
        </div>
        <div class="hz-cancer-field">
            <label>Lab order id (optional)</label>
            <input type="number" min="1" class="form-control form-control-sm" data-h="lab_order_id" placeholder="orders.id">
        </div>
    </div>
    <div class="hz-cancer-hide" data-show-when="result=positive" id="hpvGenoBlock">
        <h4>Genotypes (if positive)</h4>
        <div class="hz-cancer-checks">
            <?php foreach (['16','18','31','33','35','39','45','51','52','53','56','58','59','66','68','73','82','other_hr'] as $g): ?>
            <label><input type="checkbox" data-h-geno="<?= htmlspecialchars($g) ?>"> HPV <?= $g === 'other_hr' ? 'Other HR' : $g ?></label>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="hz-cancer-actions">
        <button type="button" class="btn btn-primary btn-sm" id="btnSaveHpv">Save HPV lab result</button>
        <span class="hz-cancer-status" id="hpvStatus"></span>
    </div>
</div>
