<?php
require_once __DIR__ . '/_common.php';
?>

<div class="anc-guard-container"></div>

<div class="card anc-card">
	<div class="card-header d-flex justify-content-between align-items-center">
		<span>Investigations</span>
	</div>
	<div class="card-body">

		<h6 class="form-section-title">Woman's lab tests</h6>

		<div class="table-responsive">
			<table class="table table-sm table-striped">
				<thead>
					<tr>
						<th>#</th>
						<th>Code</th>
						<th>Name</th>
						<th>Result</th>
						<th>Requested At</th>
						<th class="text-end">Actions</th>
					</tr>
				</thead>
				<tbody id="tbl-lab-woman"></tbody>
			</table>
		</div>

		<hr />

		<h6 class="form-section-title">Partner's rapid tests</h6>

		<div class="table-responsive">
			<table class="table table-sm table-striped">
				<thead>
					<tr>
						<th>#</th>
						<th>Item Code</th>
						<th>Name</th>
						<th>Result</th>
						<th>Requested At</th>
						<th class="text-end">Actions</th>
					</tr>
				</thead>
				<tbody id="tbl-rapid-partner"></tbody>
			</table>
		</div>
	</div>
</div>


<script>window.ANC_CTX = Object.assign(window.ANC_CTX || {}, { patientId: <?= json_encode((string) $patient_id) ?>, partnerId: <?= json_encode((string) $partner_id) ?>, date: <?= json_encode((string) $date) ?> });</script>
<script src="../anc/assets/js/sections/investigation.js?v=1"></script>