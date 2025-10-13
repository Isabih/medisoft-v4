<?php
// labour_table.php

error_reporting(1 | 0);
ini_set('display_errors', '1');

$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM labour_care_entries ORDER BY id DESC LIMIT 25")->fetchAll();

$labor = $db->prepare("SELECT * FROM labour_care_entries WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$labor->execute([':pid' => $patient_id]);
$labor = $labor->fetch(PDO::FETCH_ASSOC);

?>

<div class="container-fluid py-4">
	<!-- <h1 class="h4 mb-3">WHO Labour Care Guide – Rwanda (Auto-save on blur)</h1> -->

	<!-- Hidden current entry id (set after first insert) -->
	<input type="hidden" id="entry_id" value="">

	<div class="card mb-4">
		<div class="card-body">
			<div class="row g-3">


				<div class="col-12 form-section-title">Contractions</div>
				<div class="col-md-3"><label class="form-label">Contractions / 10 min</label><input
						class="form-control autosave" data-field="contractions_10min" type="text"
						placeholder="≤2, >5" value="<?= htmlspecialchars($labor['contractions_10min'] ?? '') ?>"></div>
				<div class="col-md-3"><label class="form-label">Duration (s)</label><input
						class="form-control autosave" data-field="contraction_duration" type="text"
						placeholder="<29, >60" value="<?= htmlspecialchars($labor['contractions_duration'] ?? '') ?>"></div>

				<div class="col-12 form-section-title">Medications</div>
				<div class="col-md-3"><label class="form-label">Oxytocin (U/h, drops/min)</label><input
						class="form-control autosave" data-field="oxytocin" type="text"
						value="<?= htmlspecialchars($labor['oxytocin'] ?? '') ?>"></div>
				<div class="col-md-3">
					<label class="form-label">Medicine</label>
					<input class="form-control autosave"
						data-field="medicine" type="text" value="<?= htmlspecialchars($labor['medicine'] ?? '') ?>">
				</div>
				<div class="col-md-3"><label class="form-label">IV fluids</label>
					<input class="form-control autosave" data-field="iv_fluids" type="text" value="<?= htmlspecialchars($labor['iv_fluids'] ?? '') ?>">
				</div>

				<div class="col-12 form-section-title">Assessment & Plan</div>
				<div class="col-md-6">
					<label class="form-label">Assessment</label>
					<textarea class="form-control autosave" data-field="assessment" rows="3">
						<?= htmlspecialchars($labor['assessment'] ?? '') ?>
					</textarea>
				</div>
				<div class="col-md-6">
					<label class="form-label">Plan</label>
					<textarea class="form-control autosave" data-field="plan" rows="3">
						<?= htmlspecialchars($labor['plan'] ?? '') ?>
					</textarea>
				</div>


				<div class="col-12">
					<label class="form-label">Notes</label>

					<textarea class="form-control autosave" data-field="notes" rows="3">
						<?= htmlspecialchars($labor['notes'] ?? '') ?>
					</textarea>
				</div> 

				<div class="toast-container" id="toastContainer"></div>
			</div>
		</div>
	</div> 

	<!-- Recent table -->


<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
