<h6 class="form-section-title">Exams</h6>

<div class="mb-2">
    <label class="form-check-label mx-4">
        <input type="checkbox" class="form-check-input" id="lab-show-all-partner">
        All Exams Given
    </label>
</div>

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


<script>
// -------------------- Utility: get query parameter --------------------
function getQueryParam(param) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(param) || "";
}

// -------------------- Get patient_id and date from URL --------------------
const currentPatientId = getQueryParam("client_id");
const dateFromUrl = getQueryParam("date"); // optional

if (!currentPatientId) {
    console.error("❌ patient_id missing in URL!");
}

// -------------------- Main function to fetch and populate exams --------------------
function loadMaternityExams(patientId, date = "") {
    if (!patientId) return;

    const url =
        base_url +
        "app/api/maternity/maternity_exams.php?patient_id=" +
        patientId +
        (date ? "&date=" + date : "");

    console.log("🔍 Fetching URL:", url);

    fetch(url)
        .then(res => {
            if (!res.ok) throw new Error("HTTP error " + res.status);
            return res.json();
        })
        .then(data => {
            const tbody = document.getElementById("tbl-lab");
            tbody.innerHTML = "";

            if (!Array.isArray(data) || data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4">No exams found</td></tr>`;
                return;
            }

            data.forEach((row, i) => {
                // Determine color
                let color = "gray"; // default pending
                if (row.pos_neg_result == 1) color = "red"; // Positive
                else if (row.pos_neg_result == 3) color = "green"; // Negative
                else if (row.pos_neg_result == 4) color = "orange"; // Not Done

                // Pending & comment logic
                let resultText = row.result_text || "Pending";
                if (row.pos_neg_result == 2 && row.comment) {
                    resultText += ` (${row.comment})`;
                }

                tbody.innerHTML += `
                    <tr>
                        <td>${i + 1}</td>
                        <td>${row.act_id || 'N/A'}</td>
                        <td>${row.act_name || 'N/A'}</td>
                        <td style="color:${color}; font-weight:bold">${resultText}</td>
                    </tr>
                `;
            });
        })
        .catch(err => {
            console.error("❌ Fetch Error:", err);
            document.getElementById("tbl-lab").innerHTML =
                `<tr><td colspan="4">Error loading exams</td></tr>`;
        });
}

// -------------------- Checkbox & Refresh Logic --------------------
const showAllCheckbox = document.getElementById("lab-show-all-partner");

function refreshExams() {
    const date = showAllCheckbox.checked ? "" : dateFromUrl;
    loadMaternityExams(currentPatientId, date);
}

// -------------------- Initial load --------------------
refreshExams();

// -------------------- Refresh when checkbox toggles --------------------
showAllCheckbox.addEventListener("change", refreshExams);
</script>