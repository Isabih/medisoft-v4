<?php require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select ?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Relevé de Caisse</title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body { background: #f8f9fa; }
    .table thead th { background: #0d6efd; color: white; }
    .card { border-radius: 10px; }
    .item-list { background: #f1f1f1; border-radius: 6px; padding: 10px; }
  </style>
</head>

<body>
  <div class="container mt-5">

    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white">
        <h4 class="mb-0">Relevé de Caisse</h4>
      </div>

      <div class="card-body">

        <!-- Search -->
        <div class="row mb-4">
          <div class="col-md-4">
            <input type="text" id="search" class="form-control" placeholder="Search…">
          </div>
        </div>

        <!-- Table -->
        <div class="table-responsive">
          <table class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Receipt ID</th>
                <th>Date</th>
                <th>Beneficiary</th>
                <th>Insurance</th>
                <th>Total Amount</th>
                <th>Items</th>
              </tr>
            </thead>
            <tbody id="releve-table"></tbody>

            <tfoot>
              <tr>
                <th colspan="4" class="text-end">GLOBAL TOTAL</th>
                <th id="global-total" class="text-danger fw-bold"></th>
                <th></th>
              </tr>
            </tfoot>
          </table>
        </div>

      </div>
    </div>
  </div>

<script>
document.addEventListener("DOMContentLoaded", function () {

  const API_URL = base_url + "app/api/cashier/releve_caisse.php?startDate=2025-11-01&endDate=2025-11-30";

  fetch(API_URL)
    .then(res => res.json())
    .then(data => {

      // Insert global total
      document.getElementById("global-total").textContent =
        Number(data.global_total).toFixed(2);

      // Group data by receipt_id
      const grouped = {};

      data.data.forEach(row => {
        if (!grouped[row.receipt_id]) {
          grouped[row.receipt_id] = {
            receipt_id: row.receipt_id,
            receipt_date: row.receipt_date,
            beneficiary: row.beneficiary,
            insurance: row.insurance,
            total: 0,
            items: []
          };
        }

        grouped[row.receipt_id].items.push(row);
        grouped[row.receipt_id].total += Number(row.total_item);
      });

      // Display rows
      const tbody = document.getElementById("releve-table");
      tbody.innerHTML = "";

      Object.values(grouped).forEach(r => {

        // Build item names list
        let itemList = "<ul>";
        r.items.forEach(i => {
          itemList += `<li><strong>${i.item_name}</strong> — ${Number(i.total_item).toFixed(2)}</li>`;
        });
        itemList += "</ul>";

        const collapseId = "items_" + r.receipt_id;

        tbody.innerHTML += `
          <tr>
            <td>${r.receipt_id}</td>
            <td>${r.receipt_date}</td>
            <td>${r.beneficiary}</td>
            <td>${r.insurance}</td>
            <td><strong>${r.total.toFixed(2)}</strong></td>

            <td>
              <button class="btn btn-sm btn-outline-primary" 
                      data-bs-toggle="collapse" 
                      data-bs-target="#${collapseId}">
                ${r.items.length} item(s)
              </button>

              <div id="${collapseId}" class="collapse mt-2">
                <div class="item-list">
                  ${itemList}
                </div>
              </div>
            </td>
          </tr>
        `;
      });

      // Live search
      document.getElementById("search").addEventListener("keyup", function() {
        const term = this.value.toLowerCase();
        const rows = tbody.querySelectorAll("tr");

        rows.forEach(row => {
          row.style.display = row.innerText.toLowerCase().includes(term) ? "" : "none";
        });
      });

    });
});
</script>

<script src="<?= ms_vendor('bootstrap-js') ?>"></script>

</body>
</html>
