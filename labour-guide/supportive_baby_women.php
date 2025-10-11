<?php
// labour_table.php (trimmed to Supportive Care, Baby, Woman)

error_reporting(1 | 0);
ini_set('display_errors', '1');

$db = (new Database())->connect();
$rows = $db->query("SELECT id, patient_id, patient_name, baseline_fhr, created_at FROM labour_care_entries ORDER BY id DESC LIMIT 25")->fetchAll();

$labor = $db->prepare("SELECT * FROM labour_care_entries WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$labor->execute([':pid' => $patient_id]);
$labor = $labor->fetch(PDO::FETCH_ASSOC);
?>

<div class="container-fluid py-4">
	<!-- Hidden current entry id (set after first insert) -->
	<input type="hidden" id="entry_id" value="">

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Data Entry (auto-saves when a field loses focus)</span>
			<span id="saveBadge" class="badge text-bg-success save-badge">Saved</span>
		</div>
		<div class="card-body">
			<div class="row g-3">

				<!-- Required identifiers (kept for insertion to work) -->
				<div class="col-md-3 mb-2">
					<label class="form-label">Patient ID</label>
					<input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">
					<input class="form-control" type="text" value="<?= htmlspecialchars($patient_id) ?>" disabled>
				</div>
				<div class="col-md-3 d-none">
					<label class="form-label">FOSA ID</label>
					<input class="form-control autosave" id="fosaid" type="hidden" value="512">
				</div>
				<div class="col-md-3">
					<label class="form-label">Ruptured membranes (Date)</label>
					<input class="form-control autosave" data-field="ruptured_membranes_date" type="date" value="<?= htmlspecialchars($labor['ruptured_membranes_date'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Time</label>
					<input class="form-control autosave" data-field="time_of_entry" type="time" value="<?= htmlspecialchars($labor['time_of_entry'] ?? '') ?>">
					<input class="form-control autosave" id="fosaid" type="hidden" value="512">
				</div>

				<div class="col-md-3">
					<label class="form-label">Labour onset</label>
					<input class="form-control autosave" data-field="labour_onset" type="text"
						placeholder="e.g., spontaneous" value="<?= htmlspecialchars($labor['labour_onset'] ?? '') ?>">
				</div>
				
				<div class="col-md-3 mb-2">
					<label class="form-label">Active labour diagnosis (Date)</label>
					<input class="form-control autosave" data-field="active_labour_date" type="date" value="<?= htmlspecialchars($labor['active_labour_date'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Gravida</label>
					<input class="form-control autosave" data-field="gravida" type="number" min="0"
						value="<?= htmlspecialchars($labor['gravida'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Para</label>
					<input class="form-control autosave" data-field="para" type="number" min="0" value="<?= htmlspecialchars($labor['para'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Live children</label>
					<input class="form-control autosave" data-field="live_children" type="number" min="0"
						value="<?= htmlspecialchars($labor['live_children'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Abortions</label>
					<input class="form-control autosave" data-field="abortions" type="number" min="0"
						value="<?= htmlspecialchars($labor['abortions'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Stillbirths</label>
					<input class="form-control autosave" data-field="stillbirths" type="number" min="0"
						value="<?= htmlspecialchars($labor['stillbirths'] ?? '') ?>">
				</div>
				<!-- ========================= Supportive Care ========================= -->
				<div class="col-12 form-section-title">Supportive Care</div>
				<div class="col-md-2">
					<div class="form-check mt-2">
						<input class="form-check-input autochek" data-field="companions" type="checkbox" id="companions"
							<?= (isset($labor['companions']) && $labor['companions']) ? 'checked' : '' ?>>
						<label class="form-check-label" for="companions">Companions</label>
					</div>
				</div>
				<div class="col-md-2">
					<div class="form-check mt-2">
						<input class="form-check-input autochek" data-field="pain_relief" type="checkbox" id="pain_relief"
							<?= (isset($labor['pain_relief']) && $labor['pain_relief']) ? 'checked' : '' ?>>
						<label class="form-check-label" for="pain_relief">Pain relief</label>
					</div>
				</div>
				<div class="col-md-2">
					<div class="form-check mt-2">
						<input class="form-check-input autochek" data-field="oral_fluid" type="checkbox" id="oral_fluid"
							<?= (isset($labor['oral_fluid']) && $labor['oral_fluid']) ? 'checked' : '' ?>>
						<label class="form-check-label" for="oral_fluid">Oral fluid</label>
					</div>
				</div>
				<div class="col-md-3">
					<label class="form-label">Posture</label>
					<input class="form-control autosave" data-field="posture" type="text" placeholder="SP, etc."
						value="<?= htmlspecialchars($labor['posture'] ?? '') ?>">
				</div>

				<!-- ============================== Baby ============================== -->
				<div class="col-12 form-section-title">Baby</div>
				<div class="col-md-2">
					<label class="form-label">Baseline FHR</label>
					<input class="form-control autosave" data-field="baseline_fhr" type="text" placeholder="<110, ≥160"
						value="<?= htmlspecialchars($labor['baseline_fhr'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">FHR acc/dec</label>
					<input class="form-control autosave" data-field="fhr_accdec" type="text" placeholder="L"
						value="<?= htmlspecialchars($labor['fhr_accdec'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Amniotic fluid</label>
					<input class="form-control autosave" data-field="amniotic_fluid" type="text" placeholder="M+++, B"
						value="<?= htmlspecialchars($labor['amniotic_fluid'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Fetal position</label>
					<input class="form-control autosave" data-field="fetal_position" type="text" placeholder="P, T"
						value="<?= htmlspecialchars($labor['fetal_position'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Caput</label>
					<input class="form-control autosave" data-field="caput" type="text" placeholder="+++"
						value="<?= htmlspecialchars($labor['caput'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Moulding</label>
					<input class="form-control autosave" data-field="moulding" type="text" placeholder="+++"
						value="<?= htmlspecialchars($labor['moulding'] ?? '') ?>">
				</div>

				<!-- ============================== Woman ============================= -->
				<div class="col-12 form-section-title">Woman</div>
				<div class="col-md-2">
					<label class="form-label">Pulse</label>
					<input class="form-control autosave" data-field="pulse" type="text" placeholder="<60, ≥129"
						value="<?= htmlspecialchars($labor['pulse'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Respirations</label>
					<input class="form-control autosave" data-field="respirations" type="text" placeholder="<12, ≥29"
						value="<?= htmlspecialchars($labor['respirations'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Systolic BP</label>
					<input class="form-control autosave" data-field="systolic_bp" type="text" placeholder="<80, ≥129"
						value="<?= htmlspecialchars($labor['systolic_bp'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Diastolic BP</label>
					<input class="form-control autosave" data-field="diastolic_bp" type="text" placeholder="≥90"
						value="<?= htmlspecialchars($labor['diastolic_bp'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Temperature</label>
					<input class="form-control autosave" data-field="temperature" type="text" placeholder="<35.0, ≥37.5"
						value="<?= htmlspecialchars($labor['temperature'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Urine (findings)</label>
					<input class="form-control autosave" data-field="urine_findings" type="text" placeholder="P++, A++"
						value="<?= htmlspecialchars($labor['urine_findings'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Urine volume</label>
					<input class="form-control autosave" data-field="urine_volume" type="text" placeholder="<30 mL/hr"
						value="<?= htmlspecialchars($labor['urine_volume'] ?? '') ?>">
				</div>

				<!-- Toasts -->
				<div class="toast-container" id="toastContainer"></div>
			</div>
		</div>
	</div>

	<!-- Recent table (kept minimal, still helpful) -->
	<div class="card">
		<div class="card-header d-flex justify-content-between align-items-center">
			<span>Recent Entries</span>
			<a class="btn btn-sm btn-outline-secondary" href="../labour-guide/labour_table.php">Refresh</a>
		</div>
		<div class="table-responsive">
			<table class="table table-sm table-striped table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>#</th>
						<th>Patient</th>
						<th>Baseline FHR</th>
						<th>Created</th>
					</tr>
				</thead>
				<tbody>
					<?php if (!$rows): ?>
						<tr>
							<td colspan="4" class="text-center text-muted">No data.</td>
						</tr>
						<?php else: foreach ($rows as $r): ?>
							<tr>
								<td><?= htmlspecialchars($r['id']) ?></td>
								<td>
									<div class="fw-semibold"><?= htmlspecialchars($r['patient_name']) ?></div>
									<div class="small text-muted"><?= htmlspecialchars($r['patient_id'] ?: '-') ?></div>
								</td>
								<td><?= htmlspecialchars($r['baseline_fhr'] ?: '-') ?></td>
								<td><span class="small text-muted"><?= htmlspecialchars($r['created_at']) ?></span></td>
							</tr>
					<?php endforeach;
					endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>