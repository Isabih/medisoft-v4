<h6 class="form-section-title">Exams</h6>

<div class="mb-2">
    <label class="form-check-label mx-4">
        <input type="checkbox" class="form-check-input" id="lab-show-all-partner">
        All Exams Given
    </label>
</div>

<!-- ================= NORMAL EXAMS ================= -->
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Laboratory Exams</span>
        <button class="btn btn-sm btn-light" onclick="refreshExams()">Refresh</button>
    </div>

    <div class="card-body two-col">
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item Code</th>
                        <th>Name</th>
                        <th>Results</th>
                    </tr>
                </thead>
                <tbody id="tbl-lab"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- ================= RAPID TEST (act_id = 168) ================= -->
<div id="rapid-168-card" class="card mb-3" style="display:none;">
    <div class="card-header bg-warning text-dark text-center">
        <strong>Rapid Test Results </strong>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Act ID</th>
                        <th>Name</th>
                        <th>Result</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody id="tbl-168-exams"></tbody>
            </table>
        </div>
    </div>
</div>



<script>
// -------------------- Utility: get query parameter --------------------
function getQueryParam(param) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(param) || "";
}

const currentPatientId = getQueryParam("client_id");
const dateFromUrl = getQueryParam("date");

// -------------------- Render Rapid Test (168) --------------------
function renderRapid168(rows) {
    const card = document.getElementById("rapid-168-card");
    const tbody = document.getElementById("tbl-168-exams");
    tbody.innerHTML = "";

    if (!rows.length) {
        card.style.display = "none";
        return;
    }

    card.style.display = "block"; // show card

    rows.forEach((r, i) => {
        let color = "gray";
        if (r.pos_neg_result == 1) color = "red";
        else if (r.pos_neg_result == 3) color = "green";
        else if (r.pos_neg_result == 4) color = "orange";

        let resultText = r.result_text || "Pending";

        tbody.innerHTML += `
                <tr>
                    <td>${i + 1}</td>
                    <td>${r.act_id}</td>
                    <td>${r.act_name}</td>
                    <td style="color:${color}; font-weight:bold">${resultText}</td>
                    <td>${r.date}</td>
                </tr>
            `;
    });
}

// -------------------- Load Exams --------------------
function loadMaternityExams(patientId, date = "") {
    if (!patientId) return;

    const url = base_url + "../app/api/maternity/maternity_exams.php?patient_id=" +
        patientId + (date ? "&date=" + date : "");

    fetch(url)
        .then(res => res.json())
        .then(data => {
            const tbody = document.getElementById("tbl-lab");
            tbody.innerHTML = "";

            if (!Array.isArray(data) || data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4">No exams found</td></tr>`;
                renderRapid168([]); // hide rapid section
                return;
            }

            let normalRows = [];
            let rapid168 = [];

            // Split rows
            data.forEach(row => {
                if (row.act_id == 168) rapid168.push(row);
                else normalRows.push(row);
            });

            // Render NORMAL EXAMS
            normalRows.forEach((row, i) => {
                let color = "gray";
                if (row.pos_neg_result == 1) color = "red";
                else if (row.pos_neg_result == 3) color = "green";
                else if (row.pos_neg_result == 4) color = "orange";

                let resultText = row.result_text || "Pending";
                if (row.pos_neg_result == 2 && row.comment) {
                    resultText += ` (${row.comment})`;
                }

                tbody.innerHTML += `
                        <tr>
                            <td>${i + 1}</td>
                            <td>${row.act_id}</td>
                            <td>${row.act_name}</td>
                            <td style="color:${color}; font-weight:bold">${resultText}</td>
                        </tr>
                    `;
            });

            // Render rapid test
            renderRapid168(rapid168);
        })
        .catch(() => {
            document.getElementById("tbl-lab").innerHTML =
                `<tr><td colspan="4">Error loading exams</td></tr>`;
            renderRapid168([]);
        });
}

// -------------------- Refresh & toggle --------------------
const showAll = document.getElementById("lab-show-all-partner");

function refreshExams() {
    const date = showAll.checked ? "" : dateFromUrl;
    loadMaternityExams(currentPatientId, date);
}

showAll.addEventListener("change", refreshExams);

// initial load
refreshExams();
</script>