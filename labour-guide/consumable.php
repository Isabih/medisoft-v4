<h6 class="form-section-title">All Consumables Given</h6>

<div class="mb-2">
    <label class="form-check-label mx-4">
        <input type="checkbox" class="form-check-input" id="cons-show-all">
        All Consumables
    </label>
</div>

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Consumables Given</span>
        <button class="btn btn-sm btn-light" onclick="loadConsumables()">Refresh</button>
    </div>

    <div class="card-body two-col">
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item Code</th>
                        <th>Name/Desc</th>
                        <th>Qty</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody id="tbl-cons"></tbody>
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
const currentPatients = getQueryParam("client_id");
const urlDate = getQueryParam("date");

if (!currentPatients) {
    console.error("❌ patient_id missing in URL!");
}

// -------------------- Load Consumables --------------------
function loadConsumables() {
    if (!currentPatients) return;

    // If checkbox is checked → ignore date
    const showAll = document.getElementById("cons-show-all").checked;
    const finalDate = showAll ? "" : urlDate;

    const url = base_url +
        "../app/api/maternity/get_consumables.php?patient_id=" +
        currentPatients +
        (finalDate ? "&date=" + finalDate : "");

    console.log("🔍 Fetching Consumables URL:", url);

    fetch(url)
        .then(res => {
            if (!res.ok) throw new Error("HTTP error " + res.status);
            return res.json();
        })
        .then(data => {
            const tbody = document.getElementById("tbl-cons");
            tbody.innerHTML = "";

            if (!Array.isArray(data) || data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6">No consumables found</td></tr>`;
                return;
            }

            data.forEach((row, i) => {
                tbody.innerHTML += `
                    <tr>
                        <td>${i + 1}</td>
                        <td>${row.item || 'N/A'}</td>
                        <td>${row.name_consommable || 'N/A'}</td>
                        <td>${row.quantity || 0}</td>
                        <td>${row.date || ''}</td>
                    </tr>
                `;
            });
        })
        .catch(err => {
            console.error("❌ Fetch Error:", err);
            document.getElementById("tbl-cons").innerHTML =
                `<tr><td colspan="6">Error loading consumables</td></tr>`;
        });
}

// -------------------- Checkbox Toggle --------------------
document.getElementById("cons-show-all").addEventListener("change", loadConsumables);

// -------------------- Initial Load --------------------
loadConsumables();
</script>