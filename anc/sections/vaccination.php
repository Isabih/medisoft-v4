<?php
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../../link2.php';

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

$db = new Database();
$pdo = $db->connect();
?>

<div class="anc-guard-container"></div>
<?php
// Logged-in user ID
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1;

// the practitioner (fullname + post) and the facility name, printed into the form's defaults
require_once __DIR__ . '/../../app/models/anc/AncFollowupViewModel.php';
$ancView = new AncFollowupViewModel($pdo);
$loggedUser = $ancView->practitioner($user_id);
$address = $ancView->facility();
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
						<th>Next Appointment</th>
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
			<div class="anc-grid">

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
					<label class="form-label">Next Appointment</label>
					<input type="date" name="next_appointment" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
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

<script>window.ANC_CTX = Object.assign(window.ANC_CTX || {}, { today: <?= json_encode(date('Y-m-d')) ?>, userPost: <?= json_encode((string) ($loggedUser['post'] ?? ''), JSON_UNESCAPED_UNICODE) ?>, userName: <?= json_encode((string) ($loggedUser['fullname'] ?? ''), JSON_UNESCAPED_UNICODE) ?>, facility: <?= json_encode((string) ($address['hc'] ?? ''), JSON_UNESCAPED_UNICODE) ?> });</script>
<script src="../anc/assets/js/sections/vaccination.js?v=1"></script>
