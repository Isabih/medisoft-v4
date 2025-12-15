<?php
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../../link2.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();
$pdo = $db->connect();
?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js"></script>

<div class="anc-guard-container"></div>
<?php
// Logged-in user ID
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1;

// Fetch practitioner details (fullname + post)
$stmt = $pdo->prepare("SELECT fullname, post FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$loggedUser = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch Health Center (company) using PDO, not $db
$add = $pdo->prepare("SELECT hc FROM address WHERE address_id = 1");
$add->execute();
$address = $add->fetch(PDO::FETCH_ASSOC);
?>


<div class="card anc-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Tetanus Diphtheria Vaccine Taken</span>
        <button class="btn btn-sm btn-light anc-refresh" onclick="loadVax()">Refresh</button>
    </div>
    <div class="card-body two-col">
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Vaccine</th>
                        <th>Dosage</th>
                        <th>Practitioner</th>
                        <th>Health Center</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-vax"></tbody>
            </table>
        </div>
        <button class="btn btn-sm btn-primary mb-2" id="btn-show-vax-form" style="display:none" type="button">
            ➕ Add Vaccination
        </button>

        <form id="form-vax" class="mt-2">
            <input type="hidden" name="consultation_id">
            <input type="hidden" name="anc_vaccination_id">
            <div class="row">

                <div class="col-md-6">
                    <label class="form-label">Date Taken&nbsp;<font color=red>*</font></label>
                    <input type="date" value="<?= date('Y-m-d') ?>" name="taken_on" class="form-control"
                        <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Vaccine</label>
                    <select name="vaccine" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                        <option value="">-- Select Vaccine --</option>
                        <option value="TETANUS ANTITOXIN">TETANUS ANTITOXIN</option>
                        <option value="TETANUS DIPHTHERIA">TETANUS DIPHTHERIA</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Dosage&nbsp;<font color=red>*</font></label>
                    <select name="dosage" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>
                        required>
                        <option>TD1</option>
                        <option>TD2</option>
                        <option>TD3</option>
                        <option>TD4</option>
                        <option>TD5</option>
                        <option>Full completed</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Patient code</label>
                    <input name="patient_code" value="<?= $_GET['client_id'] ?>" class="form-control"
                        <?php if ($discharged === true) echo 'disabled'; ?>>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Healthcare Practitioner</label>
                    <input type="text" name="practitioner" value="<?= $loggedUser['post'] ?>" class="form-control"
                        <?php if ($discharged === true) echo 'disabled'; ?>>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Practitioner Name</label>
                    <input type="text" name="practitioner_name" value="<?= $loggedUser['fullname'] ?>"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                </div>

                <!-- <div class="col-md-6">
                    <label class="form-label">Dispensed</label>
                    <select name="dispensed" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div> -->

                <!-- <div class="col-md-6">
                    <label class="form-label">Invoiced</label>
                    <select name="invoiced" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div> -->

                <div class="col-md-6">
                    <label class="form-label">Health Center</label>
                    <input name="company" value="<?= $address['hc'] ?>" class="form-control"
                        <?php if ($discharged === true) echo 'disabled'; ?> readonly>
                </div>

            </div>

            <button class="btn btn-primary mt-2" type="submit" id="btn-submit">Add Vaccination</button>
            <button class="btn btn-secondary mt-2 ms-2" type="button" id="btn-cancel" onclick="resetForm()"
                style="display:none">Cancel</button>
        </form>

    </div>
</div>

<script>
$(function() {
    ancGuardPatientDetails(() => {});
    $('input[name=consultation_id]').val(ancGetConsultationId() || '');
    ancBindForm('form-vax', 'anc_vaccinations');
    loadVax();
});

function loadVax() {
    ancList('anc_vaccinations', {
        patient_id: ancGetPatientId()
    }, function(err, rows) {
        if (err) {
            alert(err);
            return;
        }
        renderVaxRows(rows);
    });
}

function renderVaxRows(rows) {
    const $tbody = $('#tbl-vax');
    const $form = $('#form-vax');
    const $showBtn = $('#btn-show-vax-form');

    $tbody.empty();

    // NO records → show form, hide button
    if (!rows || !rows.length) {
        $tbody.append('<tr><td colspan="9"><em>No records</em></td></tr>');
        $form.show();
        $showBtn.hide();
        return;
    }

    // HAS records → hide form, show "Add Vaccination" button
    $form.hide();
    $showBtn.show();

    rows.forEach((r, index) => {
        const editBtn =
            `<button class="btn btn-sm btn-outline-primary me-1" onclick="editVax(${r.anc_vaccination_id})">Edit</button>`;
        const delBtn =
            `<button class="btn btn-sm btn-outline-danger" onclick="deleteVax(${r.anc_vaccination_id})">Delete</button>`;

        $tbody.append(`
            <tr>
                <td>${index + 1}</td>
                <td>${r.taken_on || ''}</td>
                <td>${r.vaccine || ''}</td>
                <td>${r.dosage || ''}</td>
                <td>${r.practitioner_name || ''}</td>
                <td>${r.company || ''}</td>
                <td class="text-end">${editBtn}${delBtn}</td>
            </tr>
        `);
    });
}


function ancGet(resource, id, cb) {
    $.ajax({
        url: ANC_API_BASE,
        type: 'GET',
        data: {
            action: 'get',
            resource: resource,
            id: id
        },
        dataType: 'json',
        crossDomain: true,
        timeout: 30000
    }).done(function(resp) {
        if (resp.status === 'success') {
            cb(null, resp.data);
        } else {
            cb(resp.message || 'Error');
        }
    }).fail(function(xhr) {
        console.error('ancGet failed:', xhr);
        cb(xhr.responseText || 'Request failed');
    });
}

function editVax(id) {
    ancGet('anc_vaccinations', id, function(err, data) {
        if (err) {
            alert(err);
            return;
        }

        $('#form-vax').show();
        $('#btn-show-vax-form').hide();

        $('input[name=anc_vaccination_id]').val(data.anc_vaccination_id);
        $('input[name=taken_on]').val(data.taken_on);
        $('select[name=vaccine]').val(data.vaccine);
        $('select[name=dosage]').val(data.dosage);
        $('input[name=practitioner]').val(data.practitioner);
        $('input[name=practitioner_name]').val(data.practitioner_name);
        $('input[name=company]').val(data.company);

        $('#btn-submit').text('Update Vaccination');
        $('#btn-cancel').show();
    });
}


function deleteVax(id) {
    if (confirm('Delete this vaccination record?')) {
        ancDelete('anc_vaccinations', id, function(err) {
            if (err) {
                alert(err);
                return;
            }
            loadVax();
        });
    }
}
$('#btn-show-vax-form').on('click', function() {
    resetForm();
    $('#form-vax').slideDown();
    $(this).hide();
});

function resetForm() {
    $('#form-vax')[0].reset();
    $('input[name=anc_vaccination_id]').val('');
    $('input[name=taken_on]').val('<?= date('Y-m-d') ?>');
    $('input[name=practitioner]').val('<?= $loggedUser['post'] ?>');
    $('input[name=practitioner_name]').val('<?= $loggedUser['fullname'] ?>');
    $('input[name=company]').val('<?= $address['hc'] ?>');
    $('#btn-submit').text('Add Vaccination');
    $('#btn-cancel').hide();
}
</script>