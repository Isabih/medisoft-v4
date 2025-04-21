const clientId = document.getElementById("code").value;
const date = document.getElementById("date").value;
const insu = document.getElementById("insu").value;
const percentage = document.getElementById("percentage").value;

async function fetchOrders() {
  const response = await fetch(
    `http://localhost/medisoft/app/api/make_receipt.php?client_id=${clientId}&date=${date}&insu=${insu}&percentage=${percentage}`
  );

  const result = await response.json(); // parse once!

  const tableBody = document.querySelector("#orders-body");
  const totalElement = document.querySelector("#total-amount");
  const insuredElement = document.querySelector("#total-insured");
  const notinsuredElement = document.querySelector("#total-not-insured");
  const tmElement = document.querySelector("#tm-amount");
  const tmAmbulanceElement = document.querySelector("#tm-ambulance-amount");
  const totDueElement = document.querySelector("#tot-due-amount");

  tableBody.innerHTML = "";

  // Display insured orders
  result.orders_insured.forEach((order) => {
    const itemRow = document.createElement("tr");
    itemRow.innerHTML = `<td colspan="2">${order.item_name}</td>`;
    tableBody.appendChild(itemRow);

    const detailRow = document.createElement("tr");
    detailRow.innerHTML = `
      <td>${order.quantity} x ${Number(order.unityp).toFixed(0)}</td>
      <td class="text-end">${Number(order.line_total_insured).toFixed(
        0
      )} RWF</td>
    `;
    tableBody.appendChild(detailRow);
  });

  // Display not insured orders
  result.orders_not_insured.forEach((order) => {
    const itemRow = document.createElement("tr");
    itemRow.innerHTML = `<td colspan="2">${order.item_name}</td>`;
    tableBody.appendChild(itemRow);

    const detailRow = document.createElement("tr");
    detailRow.innerHTML = `
      <td>${order.quantity} x ${Number(order.unityp).toFixed(0)}</td>
      <td class="text-end">${Number(order.line_total_not_insured).toFixed(
        0
      )} RWF</td>
    `;
    tableBody.appendChild(detailRow);
  });

  // Display ambulance orders
  result.orders_ambulance.forEach((order) => {
    const itemRow = document.createElement("tr");
    itemRow.innerHTML = `<td colspan="2">${order.item_name}</td>`;
    tableBody.appendChild(itemRow);

    const detailRow = document.createElement("tr");
    detailRow.innerHTML = `
      <td>${order.quantity} x ${Number(order.unityp).toFixed(0)}</td>
      <td class="text-end">${Number(order.line_total_ambulance).toFixed(
        0
      )} RWF</td>
    `;
    tableBody.appendChild(detailRow);
  });

  // Extract totals
  const totalInsured = Number(result.total_insured) || 0;
  const totalNotInsured = Number(result.total_not_insured) || 0;
  const tm = totalInsured * 0.15 || 0;
  const tmAmbulance = Number(result.total_ambulance) || 0;

  const totalAmount = totalInsured + totalNotInsured;
  const totalDue = tm + totalNotInsured + tmAmbulance;

  // Display values
  totalElement.textContent = `${totalAmount.toFixed(0)} RWF`;
  insuredElement.textContent = `${totalInsured.toFixed(0)} RWF`;
  notinsuredElement.textContent = `${totalNotInsured.toFixed(0)} RWF`;
  tmElement.textContent = `${tm.toFixed(0)} RWF`;
  tmAmbulanceElement.textContent = `${tmAmbulance.toFixed(0)} RWF`;
  totDueElement.textContent = `${totalDue.toFixed(0)} RWF`;
}

// setInterval(fetchOrders, 3000); // Refresh every 3 seconds
// fetchOrders();
// window.addEventListener("DOMContentLoaded", () => {
// });

// document.getElementById("payer-btn").addEventListener("click", function () {
//   var button = this;
//   button.classList.remove("btn-primary");
//   button.classList.add("btn-success");
//   button.innerHTML = "<span>PRINT</span>";

//   var iframe = document.getElementById("receipt-iframe");
//   iframe.style.border = "2px solid green";

//   button.addEventListener("click", function () {
//     iframe.contentWindow.print(); // Print the content of the iframe
//   });
// });

document.getElementById("payer-btn").addEventListener("click", function () {
  const button = this;

  // Check if already clicked (to print instead)
  if (button.classList.contains("btn-success")) {
    document.getElementById("receipt-iframe").contentWindow.print();
    return;
  }

  // Gather form data
  const client_id = document.querySelector('input[name="client_id"]').value;
  const receipt_date = document.querySelector('input[name="date"]').value;

  // Disable the button while processing
  button.disabled = true;
  button.innerHTML = "<span>Processing...</span>";

  // Send the data to insert into receipt
  fetch("http://localhost/hie/medisoft/app/api/insert_receipt.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      client_id: client_id,
      receipt_date: receipt_date,
      all: 1,
    }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.status === "success") {
        // Change button appearance
        button.classList.remove("btn-primary");
        button.classList.add("btn-success");
        button.innerHTML = "<span>PRINT</span>";
        button.disabled = false;

        // Style iframe (optional)
        const iframe = document.getElementById("receipt-iframe");
        iframe.style.border = "2px solid green";
      } else {
        alert("Error: " + data.message);
        button.innerHTML = "<span>PAYER</span>";
        button.disabled = false;
      }
    })
    .catch((err) => {
      console.error(err);
      alert("Failed to insert receipt");
      button.innerHTML = "<span>PAYER</span>";
      button.disabled = false;
    });
});
