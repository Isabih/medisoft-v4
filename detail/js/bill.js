const clientId = document.getElementById("code").value;
const date = document.getElementById("date").value;
// alert(clientId);
// alert(date);
async function fetchOrders() {
  const response = await fetch(
    `http://localhost/medisoft/app/api/make_receipt.php?client_id=${clientId}&date=${date}`
  );
  const result = await response.json();

  const tableBody = document.querySelector("#orders-body");
  const totalElement = document.querySelector("#total-amount");
  const insuredElement = document.querySelector("#total-insured");
  const notinsuredElement = document.querySelector("#total-not-insured");
  const tmElement = document.querySelector("#tm-amount");
  const tmAmbulanceElement = document.querySelector("#tm-ambulance-amount");
  const totDueElement = document.querySelector("#tot-due-amount");

  // Clear table before appending new rows
  tableBody.innerHTML = "";

  // Populate table with orders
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

  // Extract total as a number (for your calculations)
  const totalAmount = Number(result.total); // ← this is your usable total!

  // Update UI
  totalElement.textContent = `${totalAmount.toFixed(0)} RWF`;

  // Example usage: apply a discount or tax
  const insured = 0.15; // 15%
  const insuredTotal = totalAmount - totalAmount * insured;
  insuredElement.textContent = `${insuredTotal.toFixed(0)} RWF`;
  
  const tm = 0.85; // 85%
  const tmTotal = totalAmount - totalAmount * tm;
  tmElement.textContent = `${tmTotal.toFixed(0)} RWF`;

  const totDueTotal = tmTotal - insuredTotal;
  totDueElement.textContent = `${totDueTotal.toFixed(0)} RWF`;
  // console.log("Total:", totalAmount);
  // console.log("Discounted:", discountedTotal);

}

// setInterval(fetchOrders, 3000); // Refresh every 3 seconds
window.addEventListener("DOMContentLoaded", () => {
  fetchOrders(); // runs on page load
});


document.getElementById("payer-btn").addEventListener("click", function () {
  var button = this;
  button.classList.remove("btn-primary");
  button.classList.add("btn-success");
  button.innerHTML = "<span>PRINT</span>";

  var iframe = document.getElementById("receipt-iframe");
  iframe.style.border = "2px solid green";

  button.addEventListener("click", function () {
    iframe.contentWindow.print(); // Print the content of the iframe
  });
});
