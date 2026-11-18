<?php require_once __DIR__ . '/../header.php'; ?>

<div class="container mt-4">
    <h4>Complaints History</h4>

    <div class="row mb-3">
        <div class="col-md-3">
            <input type="number" id="client_id" class="form-control" placeholder="Client ID">
        </div>
        <div class="col-md-3">
            <input type="date" id="start" class="form-control">
        </div>
        <div class="col-md-3">
            <input type="date" id="end" class="form-control">
        </div>
        <div class="col-md-3">
            <button class="btn btn-primary w-100" onclick="loadComplaints()">Search</button>
        </div>
    </div>

    <table class="table table-bordered table-striped" id="complaintsTable">
        <thead class="table-dark">
            <tr>
                <th>Date</th>
                <th>Value</th>
                <th>Comment</th>
                <th>Source</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>

<script>
function loadComplaints() {
    let clientId = document.getElementById("client_id").value;
    let start = document.getElementById("start").value;
    let end = document.getElementById("end").value;

    if (!clientId || !start || !end) {
        alert("Please fill all fields");
        return;
    }

    fetch(`../api/reports/complaintes_api.php?client_id=${clientId}&start=${start}&end=${end}`)
        .then(response => response.json())
        .then(data => {
            let tbody = document.querySelector("#complaintsTable tbody");
            tbody.innerHTML = "";

            if (data.status === "success") {
                data.data.forEach(row => {
                    tbody.innerHTML += `
                        <tr>
                            <td>${row.date}</td>
                            <td>${row.value}</td>
                            <td>${row.comment ?? ""}</td>
                            <td>${row.source}</td>
                        </tr>
                    `;
                });
            }
        });
}
</script>

<?php require_once __DIR__ . '/../footer.php'; ?>
