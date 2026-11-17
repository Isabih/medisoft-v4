<?php /** Combined disposition / next appointment overview */ ?>
<div class="hz-cancer-pane" id="dispPane">
    <h3>Disposition &amp; appointments</h3>
    <p class="hz-cancer-note">Summary of cervical and breast dispositions saved on this visit. Edit details on the Cervical or Breast CBE tabs.</p>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label>Programme</label>
            <select class="form-select form-select-sm" id="dispProgramme">
                <option value="">—</option>
                <option value="cervical">Cervical</option>
                <option value="breast">Breast</option>
                <option value="both">Both</option>
            </select>
        </div>
        <div class="hz-cancer-field">
            <label>Visit-level disposition</label>
            <input type="text" class="form-control form-control-sm" id="dispVisitDisposition" readonly>
        </div>
        <div class="hz-cancer-field">
            <label>Cervical next appointment</label>
            <input type="text" class="form-control form-control-sm" id="dispCervNext" readonly>
        </div>
        <div class="hz-cancer-field">
            <label>Breast next appointment</label>
            <input type="text" class="form-control form-control-sm" id="dispBreastNext" readonly>
        </div>
        <div class="hz-cancer-field">
            <label>HPV result</label>
            <input type="text" class="form-control form-control-sm" id="dispHpv" readonly>
        </div>
        <div class="hz-cancer-field">
            <label>US / BI-RADS</label>
            <input type="text" class="form-control form-control-sm" id="dispUs" readonly>
        </div>
    </div>
    <div class="hz-cancer-actions">
        <button type="button" class="btn btn-outline-primary btn-sm" id="btnSaveProgramme">Save programme</button>
        <span class="hz-cancer-status" id="dispStatus"></span>
    </div>
</div>
