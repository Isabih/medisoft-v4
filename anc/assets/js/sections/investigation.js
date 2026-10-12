/* =============================================================================
   anc/assets/js/sections/investigation.js — the investigation step (the woman's and the partner's tests).
   Moved out of anc/sections/investigation.php on 7 Oct 2026 (code quality pass, phase 4): the 1 inline
   script block of the section, unchanged and in their order, loaded where the last one stood.
   Per-visit values the PHP used to print into the script now arrive in window.ANC_CTX (set by the section just before this file).
   Relies on anc/assets/js/anc.js (ancSave / ancList / ancBindForm …) and jQuery, loaded earlier on cpn.php.
   ========================================================================== */
	document.addEventListener("DOMContentLoaded", function() {

		const patient_id = window.ANC_CTX.patientId;
		const partner_id = window.ANC_CTX.partnerId;
		const date = window.ANC_CTX.date;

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
		loadPartnerTests(window.ANC_CTX.partnerId, window.ANC_CTX.date);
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
