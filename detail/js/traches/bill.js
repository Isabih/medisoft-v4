
const urlParams = new URLSearchParams(window.location.search);
// const clientId = urlParams.get("client_id") || "9643"; // Default to 9643 if not found
const clientId = urlParams.get("code1"); // Uncomment if you want to use dynamic client ID
const date = urlParams.get("date"); // Uncomment if you want to use dynamic date
// const clientId = "9643"; // Replace or get dynamically
// const date = "2025-04-07"; // Replace or get dynamically

async function fetchOrders() {
  const response = await fetch(
    `http://localhost/medisoft/app/api/make_receipt.php?client_id=${clientId}&date=${date}`
  );
  const result = await response.json();
  const tableBody = document.querySelector("#orders-body");
  const totalElement = document.querySelector("#total-amount");

  tableBody.innerHTML = "";
  result.orders.forEach((order) => {
    const itemRow = document.createElement("tr");
    itemRow.innerHTML = `<td colspan="2">${order.item_name}</td>`;
    tableBody.appendChild(itemRow);

    const detailRow = document.createElement("tr");
    detailRow.innerHTML = `
            <td>${order.quantity} x ${Number(order.unityp).toFixed(0)}</td>
            <td class="text-end">${Number(order.line_total).toFixed(0)} RWF</td>
        `;
    tableBody.appendChild(detailRow);
  });

  totalElement.textContent = `${Number(result.total).toFixed(0)} RWF`;
}

setInterval(fetchOrders, 3000); // Refresh every 3 seconds
fetchOrders(); // Initial load

function printDiv(printme) {
  var printContents = document.getElementById(printme).innerHTML;
  var originalContents = document.body.innerHTML;
  document.body.innerHTML = printContents;
  window.print();
  document.body.innerHTML = originalContents;
}
