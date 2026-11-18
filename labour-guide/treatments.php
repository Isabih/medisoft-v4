<div class="card-header d-flex justify-content-between align-items-center">
    <span>Medication </span>
    <button class="btn btn-sm btn-light anc-refresh" onclick="loadMedications()">Refresh</button>
</div>

<div class="card-body two-col">
    <div class="table-responsive">
        <table class="table table-sm table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Drug & Presentation</th>
                    <th>Qtty</th>
                    <th>Practitioner</th>
                    <th>Administered</th>
                    <th>Dosage</th>
                </tr>
            </thead>
            <tbody id="tbl-med-admin"></tbody>
        </table>
    </div>
</div>

<script>
// -------------------- Utility: get query param --------------------
function getQueryParam(param) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(param) || "";
}

const patientId = getQueryParam("client_id");
const currentDate = getQueryParam("date");

if (!patientId) {
    console.error("❌ patient_id missing in URL!");
}

// -------------------- Fetch and display medications --------------------
function loadMedications() {
    if (!patientId) return;

    const url = base_url + "../app/api/maternity/get_med.php?patient_id=" + patientId + (currentDate ? "&date=" +
        currentDate : "");
    console.log("🔍 Fetching Medications URL:", url);

    fetch(url)
        .then(res => {
            if (!res.ok) throw new Error("HTTP error " + res.status);
            return res.json();
        })
        .then(data => {
            console.log("🔍 Medications Data:", data);

            const tbody = document.getElementById("tbl-med-admin");
            tbody.innerHTML = "";

            if (!Array.isArray(data) || data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7">No medications found</td></tr>`;
                return;
            }

            data.forEach((row, i) => {
                tbody.innerHTML += `
                    <tr>
                        <td>${i + 1}</td>
                        <td>${row.drug_description || 'N/A'}</td>
                        <td>${row.quantity || 'N/A'}</td>
                        <td>${row.practitioner_name || 'N/A'}</td>
                        <td>${row.date || ''}</td>
                        <td>${row.dosage || ''} ${row.duration ? `(${row.duration})` : ''}</td>
                        
                    </tr>
                `;
            });
        })
        .catch(err => {
            console.error("❌ Fetch Error:", err);
            document.getElementById("tbl-med-admin").innerHTML =
                `<tr><td colspan="7">Error loading medications</td></tr>`;
        });
}

// Initial load
loadMedications();
</script>