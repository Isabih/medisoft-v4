<?php
// discharge.php — Discharge tab of the maternity record. Restyled 6 Oct 2026 (Phase 6):
//   - a section, not a page: no doctype/head/body inside the include any more;
//   - the same anc-card layout as the other tabs, one-click choices where it helps;
//   - "Discharging service" now shows the SAVED service, not the one in the URL;
//   - the unused 55-row "SELECT * FROM maternity" is gone;
//   - + `reason_for_modification` (migration 070), the one Discharge field eBuzima had
//     and Medisoft lacked;
//   - the "Transfer out" block (Phase 5) sits between status and comment.
// Same data-fields and the same discharge_update.php call as before. Needs $db,
// $patient_id, $client_id and $date from the including page.
$db = (new Database())->connect();

$maternity = $db->prepare("SELECT * FROM maternity WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$maternity->execute([':pid' => $patient_id]);
$maternity = $maternity->fetch(PDO::FETCH_ASSOC) ?: [];

$services = $db->query("SELECT id, service FROM services ORDER BY service ASC")->fetchAll(PDO::FETCH_ASSOC);

$dsel = function ($field, $val) use ($maternity) {
    return (isset($maternity[$field]) && (string) $maternity[$field] === (string) $val) ? 'selected' : '';
};
// discharge date: the saved one, else today in Kigali
$dischargeDate = !empty($maternity['discharge_date'])
    ? $maternity['discharge_date']
    : (new DateTime('now', new DateTimeZone('Africa/Kigali')))->format('Y-m-d');
?>
<div class="mat-form" id="dischargeTab">
    <input type="hidden" id="entry_id" value="<?= htmlspecialchars((string) ($maternity['id'] ?? '')) ?>">

    <div class="card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Discharge</span>
            <span class="mat-save-state"><small>saves automatically · the Discharge button closes the record</small></span>
        </div>
        <div class="card-body">
            <div class="anc-grp">
                <div class="anc-grp-h">Outcome of this admission</div>
                <div class="anc-grid anc-grid--q">
                    <div class="anc-f anc-span-all">
                        <label class="form-label" for="patient_status">Patient status</label>
                        <select id="patient_status" class="form-control autosave" data-field="patient_status" data-anc-force="1">
                            <option value="">-- Select --</option>
                            <option value="1" <?= $dsel('patient_status', '1') ?>>Discharged</option>
                            <option value="2" <?= $dsel('patient_status', '2') ?>>Following</option>
                            <option value="3" <?= $dsel('patient_status', '3') ?>>On antiretrovirals</option>
                            <option value="4" <?= $dsel('patient_status', '4') ?>>Cured</option>
                            <option value="5" <?= $dsel('patient_status', '5') ?>>Defaulted</option>
                            <option value="6" <?= $dsel('patient_status', '6') ?>>Died</option>
                            <option value="7" <?= $dsel('patient_status', '7') ?>>Transferred out</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="discharge_date">Discharge date</label>
                        <input type="date" id="discharge_date" class="form-control autosave" data-field="discharge_date" value="<?= htmlspecialchars($dischargeDate) ?>">
                        <div class="anc-field-note">Africa/Kigali</div>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="hospitalization_days">Hospitalization days</label>
                        <input type="number" min="0" id="hospitalization_days" class="form-control autosave" data-field="hospitalization_days" value="<?= htmlspecialchars((string) ($maternity['hospitalization_days'] ?? '')) ?>">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="discharging_services">Discharging service</label>
                        <select id="discharging_services" class="form-control autosave" data-field="discharging_services">
                            <option value="">-- Select --</option>
                            <?php foreach ($services as $svc): ?>
                            <option value="<?= (int) $svc['id'] ?>" <?= $dsel('discharging_services', $svc['id']) ?>><?= htmlspecialchars($svc['service']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="anc-grp">
                <div class="anc-grp-h">Summary</div>
                <div class="anc-grid">
                    <div class="anc-f anc-span-all">
                        <label class="form-label" for="clinical_summary">Clinical summary</label>
                        <textarea id="clinical_summary" class="form-control autosave" rows="4" data-field="clinical_summary"><?= htmlspecialchars(trim((string) ($maternity['clinical_summary'] ?? ''))) ?></textarea>
                    </div>
                    <div class="anc-f anc-span-all">
                        <label class="form-label" for="comment">Comment</label>
                        <textarea id="comment" class="form-control autosave" rows="2" data-field="comment"><?= htmlspecialchars(trim((string) ($maternity['comment'] ?? ''))) ?></textarea>
                    </div>
                    <div class="anc-f anc-span-all">
                        <label class="form-label" for="reason_for_modification">Reason for modification <span class="anc-grp-hint">only if this record was changed after discharge</span></label>
                        <textarea id="reason_for_modification" class="form-control autosave" rows="2" data-field="reason_for_modification"><?= htmlspecialchars(trim((string) ($maternity['reason_for_modification'] ?? ''))) ?></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require __DIR__ . '/transfer-hearts.php';   // Phase 5: transfer-out note (maternity_transfer) ?>

    <div class="card mb-3">
        <div class="card-body d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;">
            <div class="mat-hint" style="margin:0;">Discharging locks the maternity record for this visit. Everything above is already saved.</div>
            <button type="button" id="btnDischarge" class="btn btn-warning"><i class="fas fa-sign-out-alt"></i> Discharge patient</button>
        </div>
    </div>
</div>

<script>
document.getElementById("btnDischarge").addEventListener("click", function () {
    if (!confirm("Discharge this patient? The maternity record becomes read only.")) return;
    const client = "<?= $client_id ?>", date = "<?= $date ?>";
    if (!client || !date) { alert("Client or date missing!"); return; }
    fetch(base_url + "../app/api/maternity/discharge_update.php", {
        method: "POST", headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `client=${client}&date=${date}`
    })
    .then(r => r.json())
    .then(res => { if (res.status === "success") window.location.reload(); else alert("Failed to discharge: " + res.message); })
    .catch(() => alert("Error connecting to server"));
});
</script>
