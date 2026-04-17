<?php
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../../link2.php';

$db = new Database();
$pdo = $db->connect();
$patient_id = get_patient_id();
?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js"></script>

<div class="card anc-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Patient Details</span>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-light anc-refresh" onclick="refreshAncPd()" type="button">Refresh</button>
        </div>
    </div>
    <div class="card-body two-col">
        <?php if (!$patient_id) { ?>
        <div class="alert alert-warning">
            <strong>No patient selected.</strong> Please select a patient to start ANC.
        </div>
        <?php return;
		}
		?>
        <?php
		if ($patient_id) {
			// Fetch patient base info (read-only display)
			$stmt = $pdo->prepare("SELECT patient_id, client_id,age, sex, tel,beneficiary FROM patients WHERE patient_id = ?");
			$stmt->execute([$patient_id]);
			$p = $stmt->fetch();
			if (!$p) {
				echo '<div class="alert alert-danger">Patient not found in base table.</div>';
			} else {
				// Try fetch UPID from upid_patients
				$upid = '';
				try {
					$stmtU = $pdo->prepare("SELECT upid FROM upid_patients WHERE patient_id = ? LIMIT 1");
					$stmtU->execute([$patient_id]);
					$rowU = $stmtU->fetch();
					if ($rowU && !empty($rowU['upid'])) {
						$upid = $rowU['upid'];
					}
				} catch (Exception $e) {
					// silently ignore if table not available
				}

				$name = trim(($p['beneficiary'] ?? ''));
				$name = $name !== '' ? $name : 'Not set';
				$tel = ($p['tel'] ?? '') !== '' ? $p['tel'] : 'Not set';
				$upidVal = $upid !== '' ? $upid : 'Not set';

				echo '<div class="row">';
				echo '<div class="col-md-6"><div class="form-section-title">Core Identifiers</div>';
				echo '<div class="mb-2"><label class="form-label">Patient ID</label><input class="form-control" value="' . h($p['patient_id']) . '" readonly></div>';
				echo '<div class="mb-2"><label class="form-label">Client ID</label><input class="form-control" value="' . h($p['client_id']) . '" readonly></div>';
				echo '<div class="mb-2"><label class="form-label">UPID</label><input class="form-control" value="' . h($upidVal) . '" readonly></div>';
				echo '</div>';

				echo '<div class="col-md-6"><div class="form-section-title">Demographics</div>';
				echo '<div class="mb-2"><label class="form-label">Patient Name</label><input class="form-control" value="' . h($name) . '" readonly></div>';
				echo '<div class="mb-2"><label class="form-label">Age</label><input class="form-control" value="' . h($p['age'] ?? 'Not set') . '" readonly></div>';
				echo '<div class="mb-2"><label class="form-label">Phone (patients.tel)</label><input class="form-control" value="' . h($tel) . '" readonly></div>';
				echo '</div>';
				echo '</div>';
			}
		}
		?>

        <div id="anc-pd-form-wrap" class="mt-3" style="display:block;">
            <div class="form-section-title">Add / Edit Patient Details</div>
            <form id="form-anc-patient-details" class="two-col">
                <input type="hidden" name="anc_patient_details_id" value="">
                <input type="hidden" name="patient_id" value="<?= (int)$patient_id ?>">
                <div class="row">
                    <!-- <div class="col-md-6">
            <label class="form-label">UPID</label>
            <input type="text" name="upid" class="form-control">
          </div> -->
                    <div class="col-md-6">
                        <label class="form-label">Religion</label>
                        <select name="religion_select" id="religion_select" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value="">-- Select --</option>
                            <option value="Catholic">Catholic</option>
                            <option value="Adventist">Adventist</option>
                            <option value="Pentecost">Pentecost</option>
                            <option value="Protestant">Protestant</option>
                            <option value="Islam">Islam</option>
                            <option value="Other">Other</option>
                        </select>
                        <input type="text" name="religion_other" id="religion_other" class="form-control mt-2"
                            placeholder="Please specify" style="display:none;" disabled>
                        <input type="hidden" name="religion" id="religion_final" value="">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Marital Status</label>
                        <select name="marital_status" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value="">-- Select --</option>
                            <option>Single</option>
                            <option>Married</option>
                            <option>Separated</option>
                            <option>Divorced</option>
                            <option>Cohabitant</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Blood Group</label>
                        <select name="blood_group" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value="">-- Select --</option>
                            <option>A+</option>
                            <option>A-</option>
                            <option>B+</option>
                            <option>B-</option>
                            <option>AB+</option>
                            <option>AB-</option>
                            <option>O+</option>
                            <option>O-</option>
                        </select>
                    </div>

                    <!-- <div class="col-md-6">
            <label class="form-label">Phone Number (ANC)</label>
            <input type="text" name="phone_number" class="form-control">
          </div> -->

                    <!-- Accompanied by partner -->
                    <div class="col-md-6">
                        <label class="form-label">Accompanied by partner</label>
                        <select name="accompanied_by_partner" id="accompanied_by_partner" class="form-control" required>
                            <option value="">-- Select --</option>
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>

                    <!-- Partner Section -->
                    <div id="partnerSection" class="row mt-3" style="display:none;">

                        <!-- Partner -->
                        <div class="col-md-6">
                            <label id="partner_label" class="form-label">Partner's Name</label>
                            <input type="text" name="partner_id" id="partner_name" class="form-control">
                            <input type="hidden" name="partner_name" id="partner_id" value="<?= $partner_id ?>">
                        </div>

                        <!-- Partner HIV -->
                        <div class="col-md-6">
                            <label class="form-label">Partner HIV Status</label>
                            <select name="partner_hiv_status" id="partner_hiv_status" class="form-control">
                                <option value="">-- Select --</option>
                                <option value="Negative">Negative</option>
                                <option value="Positive">Positive</option>
                                <option value="Unknown">Unknown</option>
                            </select>
                        </div>

                        <!-- Partner Positive Section -->
                        <div id="partnerPositiveSection" class="row mt-3" style="display:none;">

                            <div class="col-md-6">
                                <label class="form-label">Partner HIV Status Type</label>
                                <select name="partner_hiv_type" class="form-control">
                                    <option value="">-- Select --</option>
                                    <option value="known">Known</option>
                                    <option value="new">New</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Partner on ART?</label>
                                <select name="partner_on_art" id="partner_on_art" class="form-control">
                                    <option value="">-- Select --</option>
                                    <option value="1">Yes</option>
                                    <option value="0">No</option>
                                </select>
                            </div>

                            <div id="partnerArtDateSection" class="col-md-6 mt-3" style="display:none;">
                                <label class="form-label">Partner ART Start Date</label>
                                <input type="date" name="partner_art_start_date" class="form-control">
                            </div>

                        </div>

                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Date</label>
                        <input type="date" value="<?= date('Y-m-d') ?>" name="visit_date" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                    </div>

                    <!-- <div class="col-md-6">
            <label class="form-label">Invoiced</label>
            <select name="invoiced" class="form-control">
              <option value="0">No</option>
              <option value="1">Yes</option>
            </select>
          </div> -->
                    <!-- <div class="row g-3"> -->
                    <div class="col-md-6">
                        <label class="form-label">Gravida (G)&nbsp;<font color=red>*</font></label>
                        <input type="number" name="gravida" id="gravida" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                    </div>
                    <!-- </div> -->

                    <!-- Hidden section: show only if gravida > 1 -->
                    <div id="previousPregnancySection" class="row px-3" style="display:none;">
                        <div class="col-md-6">
                            <label class="form-label">Age of Last Born (years)&nbsp;<font color=red>*</font></label>
                            <input type="number" name="age_of_last_born" id="age_last_born" class="form-control"
                                <?php if ($discharged === true) echo 'disabled'; ?> required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Months Since Last Born&nbsp;<font color=red>*</font></label>
                            <input type="number" name="months_since_last_born" id="months_last_born"
                                class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Term Deliveries&nbsp;<font color=red>*</font></label>
                            <input type="number" name="term_deliveries" id="term_deliveries" class="form-control"
                                <?php if ($discharged === true) echo 'disabled'; ?> required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Premature Deliveries&nbsp;<font color=red>*</font></label>
                            <input type="number" name="premature_deliveries" id="premature_deliveries"
                                class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Alive Children&nbsp;<font color=red>*</font></label>
                            <input type="number" name="alive_children" id="alive_children" class="form-control"
                                <?php if ($discharged === true) echo 'disabled'; ?> required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Number of Abortions&nbsp;<font color=red>*</font></label>
                            <input type="number" name="abortions" id="abortions" class="form-control"
                                <?php if ($discharged === true) echo 'disabled'; ?> required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Parity with Alive Births (calculated)</label>
                            <input type="number" id="parity_with_alive_births" name="parity_with_alive_births"
                                class="form-control" readonly>
                        </div>
                    </div>

                    <!-- LMP Date -->
                    <div class="col-md-6">
                        <label class="form-label">LMP Date</label>
                        <input type="date" name="lmp_date" id="lmp_date" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                    </div>

                    <!-- Pregnancy Weeks -->
                    <div class="col-md-6">
                        <label class="form-label">Pregnancy Week(s)</label>
                        <input type="number" name="pregnancy_weeks" id="pregnancy_weeks" class="form-control" readonly>
                    </div>

                    <!-- EDD Date -->
                    <div class="col-md-6">
                        <label class="form-label">EDD Date</label>
                        <input type="date" name="edd_date" id="edd_date" class="form-control" readonly>
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary mx-2" type="submit">Save</button>
                    <button class="btn btn-outline-secondary" type="button" onclick="hideAncPdForm()">Cancel</button>
                </div>
            </form>
        </div>
        <hr />
        <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="showAncPdForm('add')">ADD New Visit</button>
        </div>
        <hr>
        <div class="form-section-title">Existing entries</div>
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Visit Date</th>
                        <th>Gravida</th>
                        <th>Abortions</th>
                        <th>Blood Group</th>
                        <th>Marital</th>
                        <th>Religion</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-anc-patient-details-body"></tbody>
            </table>
        </div>

        <div class="modal fade" id="ancDetailsModal" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content shadow-lg border-0">

                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">ANC Patient Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <!-- Section: Overview -->
                        <h6 class="text-primary mb-3">Visit Summary</h6>
                        <div id="anc-details-body"></div>

                    </div>

                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>

                </div>
            </div>
        </div>



    </div>
</div>

<script>
const accompaniedSelect = document.getElementById('accompanied_by_partner');
const partnerInput = document.getElementById('partner_name');
const partnerLabel = document.getElementById('partner_label');

// Assuming partnerId is available in your JS, e.g., from PHP: var partnerId = <?= $partner_id ?>;
document.addEventListener("DOMContentLoaded", function() {

    const accompaniedSelect = document.getElementById('accompanied_by_partner');
    const partnerInput = document.getElementById('partner_name');
    const partnerLabel = document.getElementById('partner_label');
    const partnerIdInput = document.getElementById('partner_id');

    const partnerSection = document.getElementById('partnerSection'); // whole block
    const partnerHiv = document.getElementById('partner_hiv_status');

    accompaniedSelect.addEventListener('change', function() {

        if (this.value === '1') {

            // Show section
            partnerSection.style.display = 'flex';

            // Enable input
            partnerInput.disabled = false;
            partnerInput.required = true;

            partnerLabel.innerHTML = "Partner's Name <span style='color:red;'>*</span>";

            // Get partner ID
            const partnerId = partnerIdInput.value;

            // Fetch partner name
            if (partnerId) {
                $.ajax({
                    url: base_url + "../app/api/get_partner_name.php",
                    method: "GET",
                    data: {
                        partner_id: partnerId
                    },
                    dataType: "json",
                    success: function(response) {
                        if (response.success) {
                            partnerInput.value = response.name;
                        } else {
                            partnerInput.value = "";
                        }
                    },
                    error: function() {
                        partnerInput.value = "";
                        console.error("Failed to fetch partner name.");
                    }
                });
            }

        } else {

            // Hide section
            partnerSection.style.display = 'none';

            // Reset everything
            partnerInput.disabled = true;
            partnerInput.required = false;
            partnerInput.value = '';

            partnerLabel.innerHTML = "Partner's Name";

            // Reset HIV section
            if (partnerHiv) partnerHiv.value = '';
        }
    });

});
// Religion select toggle logic
const religionSelect = document.getElementById('religion_select');
const religionOther = document.getElementById('religion_other');
const religionFinal = document.getElementById('religion_final');

function updateReligionUI() {
    if (!religionSelect) return;
    if (religionSelect.value === 'Other') {
        religionOther.style.display = 'block';
        religionOther.disabled = false;
        religionOther.required = true;
    } else {
        religionOther.style.display = 'none';
        religionOther.disabled = true;
        religionOther.required = false;
        religionOther.value = '';
    }
}
if (religionSelect) {
    religionSelect.addEventListener('change', updateReligionUI);
}

$(function() {
    // Bind form with extra provider to compute final religion value
    ancBindForm('form-anc-patient-details', 'anc_patient_details', function() {
        let val = '';
        const sel = religionSelect ? religionSelect.value : '';
        if (sel === 'Other') {
            val = (religionOther && religionOther.value) ? religionOther.value.trim() : '';
        } else {
            val = sel || '';
        }
        // Set hidden input so it's part of FormData as well
        if (religionFinal) religionFinal.value = val;
        return {
            religion: val
        };
    }, function() {
        // Success callback - refresh tab protection
        if (typeof window.refreshTabProtection === 'function') {
            window.refreshTabProtection();
        }
    });
    loadAncPatientDetails();
});

document.getElementById('lmp_date').addEventListener('change', function() {
    const lmpDate = new Date(this.value);
    if (isNaN(lmpDate)) return;

    // Calculate EDD = LMP + 280 days (40 weeks)
    const eddDate = new Date(lmpDate);
    eddDate.setDate(eddDate.getDate() + 280);

    // Calculate pregnancy weeks
    const today = new Date();
    const diffInMs = today - lmpDate;
    const weeks = Math.floor(diffInMs / (7 * 24 * 60 * 60 * 1000));

    // Update fields
    document.getElementById('pregnancy_weeks').value = weeks >= 0 ? weeks : 0;
    document.getElementById('edd_date').value = eddDate.toISOString().split('T')[0];
});

function loadAncPatientDetails() {
    ancList('anc_patient_details', {
        patient_id: ancGetPatientId()
    }, function(err, rows) {
        if (err) {
            alert(err);
            return;
        }
        const $tb = $('#tbl-anc-patient-details-body').empty();
        if (!rows || !rows.length) {
            $tb.append('<tr><td colspan="10"><em>No records</em></td></tr>');
            return;
        }
        rows.forEach((r, i) => {

            const actions = `
<div class="d-flex justify-content-end gap-2">
    <button class="btn btn-sm btn-info" data-view="${r.anc_patient_details_id}">View</button>
    <button class="btn btn-sm btn-outline-secondary" data-edit="${r.anc_patient_details_id}">Edit</button>
    <button class="btn btn-sm btn-outline-danger" data-del="${r.anc_patient_details_id}">Delete</button>
</div>`;

            $tb.append(`
        <tr>
          <td>${i + 1}</td>
          <td>${r.visit_date || ''}</td>
          <td>${r.gravida || ''}</td>
          <td>${r.abortions || ''}</td>
          <td>${r.blood_group || ''}</td>
          <td>${r.marital_status || ''}</td>
          <td>${r.religion || ''}</td>
          <td class="text-end">${actions}</td>
        </tr>`);
        });
        // Bind actions
        $tb.find('button[data-del]').on('click', function() {
            const id = parseInt(this.getAttribute('data-del'), 10);
            if (confirm('Delete this record?')) {
                ancDelete('anc_patient_details', id, function(err) {
                    if (err) {
                        alert(err);
                        return;
                    }
                    loadAncPatientDetails();
                });
            }
        });
        $tb.find('button[data-edit]').on('click', function() {
            const id = parseInt(this.getAttribute('data-edit'), 10);
            const row = rows.find(x => parseInt(x.anc_patient_details_id, 10) === id);
            if (row) {
                showAncPdForm('edit', row);
            }
        });
        $tb.find('button[data-view]').on('click', function() {
            const id = parseInt(this.getAttribute('data-view'), 10);
            const row = rows.find(x => parseInt(x.anc_patient_details_id, 10) === id);
            if (row) {
                showAncDetailsModal(row);
            }
        });

    });
}

function showAncDetailsModal(r) {
    const fields = [
        ["Visit Date", r.visit_date],
        ["Gravida", r.gravida],
        ["Abortions", r.abortions],
        ["Blood Group", r.blood_group],
        ["Marital Status", r.marital_status],
        ["Religion", r.religion],
        ["LMP Date", r.lmp_date],
        ["EDD Date", r.edd_date],
        ["Pregnancy Weeks", r.pregnancy_weeks],
        ["Term Deliveries", r.term_deliveries],
        ["Premature Deliveries", r.premature_deliveries],
        ["Alive Children", r.alive_children],
        ["Parity (Alive Births)", r.parity_with_alive_births],
        ["Months Since Last Born", r.months_since_last_born],
        ["Age of Last Born", r.age_of_last_born]
    ];

    let html = `
        <div class="row g-3">
    `;

    fields.forEach(([label, value]) => {
        html += `
            <div class="col-md-6">
                <div class="border rounded p-2 bg-light">
                    <small class="text-muted fw-semibold">${label}</small><br>
                    <span class="fs-6">${value || '<span class="text-muted">N/A</span>'}</span>
                </div>
            </div>
        `;
    });

    html += `</div>`;

    $("#anc-details-body").html(html);
    $("#ancDetailsModal").modal("show");
}



function refreshAncPd() {
    hideAncPdForm();
    loadAncPatientDetails();
}

function showAncPdForm(mode, row) {
    $('#anc-pd-form-wrap').show();
    if (mode === 'add') {
        clearAncPdForm();
    } else if (mode === 'edit' && row) {
        fillAncPdForm(row);
    }
}

function hideAncPdForm() {
    $('#anc-pd-form-wrap').hide();
    clearAncPdForm();
}

function clearAncPdForm() {
    const $f = $('#form-anc-patient-details');
    $f[0].reset();
    $f.find('[name=anc_patient_details_id]').val('');
    $f.find('[name=patient_id]').val(ancGetPatientId());
}

function fillAncPdForm(r) {
    const $f = $('#form-anc-patient-details');
    $f.find('[name=anc_patient_details_id]').val(r.anc_patient_details_id || '');
    $f.find('[name=patient_id]').val(ancGetPatientId());
    $f.find('[name=upid]').val(r.upid || '');
    // Populate religion select/other
    (function() {
        const known = new Set(['Catholic', 'Adventist', 'Pentecost', 'Protestant', 'Islam', 'Other', '']);
        const rel = r.religion || '';
        if (known.has(rel) && rel !== 'Other') {
            $('#religion_select').val(rel);
            $('#religion_other').val('').prop('disabled', true).hide();
        } else if (rel) {
            $('#religion_select').val('Other');
            $('#religion_other').val(rel).prop('disabled', false).show();
        } else {
            $('#religion_select').val('');
            $('#religion_other').val('').prop('disabled', true).hide();
        }
        if ($('#religion_select').length) {
            updateReligionUI();
        }
        $('#religion_final').val('');
    })();
    $f.find('[name=marital_status]').val(r.marital_status || '');
    $f.find('[name=blood_group]').val(r.blood_group || '');
    $f.find('[name=phone_number]').val(r.phone_number || '');
    $f.find('[name=accompanied_by_partner]').val(String(r.accompanied_by_partner ?? '0'));
    $f.find('[name=partner_id]').val(r.partner_id || '');
    $f.find('[name=visit_date]').val(r.visit_date || '');
    $f.find('[name=invoiced]').val(String(r.invoiced ?? '0'));
    $f.find('[name=term_deliveries]').val(r.term_deliveries || '');
    $f.find('[name=alive_children]').val(r.alive_children || '');
    $f.find('[name=premature_deliveries]').val(r.premature_deliveries || '');
    $f.find('[name=parity_with_alive_births]').val(r.parity_with_alive_births || '');
    $f.find('[name=months_since_last_born]').val(r.months_since_last_born || '');
    $f.find('[name=number_of_abortions]').val(r.number_of_abortions || '');
    $f.find('[name=age_of_last_born]').val(r.age_of_last_born || '');

    $f.find('[name=gravida]').val(r.gravida || '');
    $f.find('[name=abortions]').val(r.abortions || '0');
    $f.find('[name=lmp_date]').val(r.lmp_date || '');
    $f.find('[name=edd_date]').val(r.edd_date || '');
    $f.find('[name=pregnancy_weeks]').val(r.pregnancy_weeks || '');
    document.getElementById('gravida').dispatchEvent(new Event('input'));

}

document.getElementById('gravida').addEventListener('input', function() {
    const gravida = parseInt(this.value) || 0;
    const section = document.getElementById('previousPregnancySection');

    // Show or hide the extra section
    if (gravida > 1) {
        section.style.display = 'flex';
        section.querySelectorAll('input').forEach(input => input.required = true);
    } else {
        section.style.display = 'none';
        section.querySelectorAll('input').forEach(input => input.required = false);
    }
});

// Calculate Parity with Alive Births dynamically
const inputs = ['term_deliveries', 'premature_deliveries', 'abortions'];
inputs.forEach(id => {
    document.getElementById(id).addEventListener('input', calculateParity);
});

function calculateParity() {
    const term = parseInt(document.getElementById('term_deliveries').value) || 0;
    const premature = parseInt(document.getElementById('premature_deliveries').value) || 0;
    const abortions = parseInt(document.getElementById('abortions').value) || 0;

    const parity = term + premature - abortions;
    document.getElementById('parity_with_alive_births').value = parity >= 0 ? parity : 0;
}
</script>
<!-- calculating age in moths -->
<script>
const ageInput = document.getElementById('age_last_born');
const monthsInput = document.getElementById('months_last_born');

ageInput.addEventListener('input', function() {
    const ageYears = parseFloat(this.value);
    if (!isNaN(ageYears)) {
        // Convert years to months
        const months = Math.round(ageYears * 12);
        monthsInput.value = months;
    } else {
        monthsInput.value = '';
    }
});
</script>
<script>
document.addEventListener("DOMContentLoaded", function() {

    const accompanied = document.getElementById('accompanied_by_partner');
    const partnerSection = document.getElementById('partnerSection');
    const partnerHiv = document.getElementById('partner_hiv_status');
    const partnerPositiveSection = document.getElementById('partnerPositiveSection');
    const partnerOnArt = document.getElementById('partner_on_art');
    const partnerArtDate = document.getElementById('partnerArtDateSection');

    // Show partner section
    accompanied.addEventListener('change', function() {
        if (this.value === '1') {
            partnerSection.style.display = 'flex';
        } else {
            partnerSection.style.display = 'none';
            partnerPositiveSection.style.display = 'none';
            partnerArtDate.style.display = 'none';
        }
    });

    // Show HIV positive details
    partnerHiv.addEventListener('change', function() {
        if (this.value === 'Positive') {
            partnerPositiveSection.style.display = 'flex';
        } else {
            partnerPositiveSection.style.display = 'none';
            partnerArtDate.style.display = 'none';
        }
    });

    // Show ART date
    partnerOnArt.addEventListener('change', function() {
        if (this.value === '1') {
            partnerArtDate.style.display = 'block';
        } else {
            partnerArtDate.style.display = 'none';
        }
    });

});
</script>