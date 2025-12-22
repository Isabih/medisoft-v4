<?php
require_once __DIR__ . '/_common.php';
?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js"></script>

<div class="anc-guard-container"></div>

<div class="card anc-card">
	<div class="card-header d-flex justify-content-between align-items-center">
		<span>Investigations</span>
	</div>
	<div class="card-body">

		<h6 class="form-section-title">Woman's Lab Tests (table) <?= $patient_id ?></h6>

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

		<h6 class="form-section-title">Partner's Rapid Tests (table) <?= $partner_id ?></h6>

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


<script>
	document.addEventListener("DOMContentLoaded", function() {

		const patient_id = "<?= $patient_id ?>";
		const partner_id = "<?= $partner_id ?>";
		const date = "<?= $date ?>";

		loadWomanTests(patient_id, date);
		loadPartnerTests(partner_id, date);
	});

	function getResultColor(result) {
		if (!result) return ""; // no result

		const r = result.toLowerCase();

		if (r.includes("negative")) return "color: green; font-weight: bold;";
		if (r.includes("positive")) return "color: salmon; font-weight: bold;";
		if (r.includes("pending")) return "color: orange; font-weight: bold;";

		return "color: blue; font-weight: bold;"; // other / unknown
	}

	// ============================
	//     WOMAN TESTS
	// ============================
	function loadWomanTests(patient_id, date) {
		const url = base_url + `../app/api/anc/get_woman_lab_exams.php?patient_id=${patient_id}&date=${date}`;

		fetch(url)
			.then(r => r.json())
			.then(data => renderWomanLabTests(data))
			.catch(err => console.error("Woman API error:", err));
	}

	function renderWomanLabTests(data) {
		const tbody = document.getElementById("tbl-lab-woman");
		tbody.innerHTML = "";

		if (!Array.isArray(data)) return;

		let normalRows = [];
		let rapid168 = null;

		data.forEach((row) => {
			if (row.act_id == 168) {
				rapid168 = row;
			} else {
				normalRows.push(row);
			}
		});

		// NORMAL ROWS
		normalRows.forEach((r, i) => {
			tbody.innerHTML += `
    <tr>
        <td>${i + 1}</td>
        <td>${r.act_code}</td>
        <td>${r.act_name}</td>
        <td style="${getResultColor(r.result_text)}">${r.result_text ?? ""}</td>
        <td>${r.date}</td>
        <td class="text-end"></td>
    </tr>
`;

		});

		// RAPID TEST 168
		if (rapid168) {
			tbody.innerHTML += `
            <tr>
                <th colspan="6" class="text-center bg-light">
                    Woman's Rapid Tests (table)
                </th>
            </tr>
        `;

			tbody.innerHTML += `
    <tr>
        <td>${normalRows.length + 1}</td>
        <td>${rapid168.act_code}</td>
        <td>${rapid168.act_name}</td>
        <td style="${getResultColor(rapid168.result_text)}">${rapid168.result_text}</td>
        <td>${rapid168.date}</td>
        <td class="text-end"></td>
    </tr>
`;

		}
	}


	// ============================
	//     PARTNER TESTS (NO CHECKBOX FILTER)
	// ============================

	document.addEventListener("DOMContentLoaded", function() {
		loadPartnerTests("<?= $partner_id ?>", "<?= $date ?>");
	});

	function loadPartnerTests(partner_id, date) {
		// Removed checkbox logic entirely ↓↓↓
		const url = base_url + `../app/api/anc/get_partner_lab_exams.php?partner_id=${partner_id}&date=${date}`;

		fetch(url)
			.then(r => r.json())
			.then(data => renderPartnerLabTests(data))
			.catch(err => console.error("Partner API error:", err));
	}

	function renderPartnerLabTests(data) {
		const tbody = document.getElementById("tbl-rapid-partner");
		tbody.innerHTML = "";

		if (!Array.isArray(data)) return;

		let normalRows = [];
		let rapid168 = null;

		data.forEach((row) => {
			if (row.act_id == 168) {
				rapid168 = row;
			} else {
				normalRows.push(row);
			}
		});

		// NORMAL ROWS
		normalRows.forEach((r, i) => {
			tbody.innerHTML += `
    <tr>
        <td>${i + 1}</td>
        <td>${r.act_code}</td>
        <td>${r.act_name}</td>
        <td style="${getResultColor(r.result_text)}">${r.result_text}</td>
        <td>${r.date}</td>
        <td class="text-end"></td>
    </tr>
`;

		});

		// RAPID TEST 168
		if (rapid168) {
			tbody.innerHTML += `
            <tr>
                <th colspan="6" class="text-center bg-light">
                    Partner's Rapid Tests (table)
                </th>
            </tr>
        `;

			tbody.innerHTML += `
    <tr>
        <td>${normalRows.length + 1}</td>
        <td>${rapid168.act_code}</td>
        <td>${rapid168.act_name}</td>
        <td style="${getResultColor(rapid168.result_text)}">${rapid168.result_text}</td>
        <td>${rapid168.date}</td>
        <td class="text-end"></td>
    </tr>
`;

		}
	}
</script>