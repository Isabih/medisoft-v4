// Helper function to safely set text content
function setText(id, value) {
  const el = document.getElementById(id);
  if (el) el.textContent = value ?? "-";
}

// Function to fetch and display invoice data
function fetchAndDisplayInvoiceData(clientId, date, insurance, categorie) {
  // Display initial values
  setText("client_id", clientId);
  setText("date", date);
  setText("insu", insurance);
  setText("cat", categorie);

  // Validate required fields
  if (!clientId || !date || !insurance) {
    const msgEl = document.getElementById("responseMsg");
    if (msgEl) {
      msgEl.innerHTML = `<div class="alert alert-warning">Missing required parameters.</div>`;
    }
    return;
  }

  // Construct the API URL
  const apiUrl = base_url +`../app/api/make_tot_invoice.php?client_id=${encodeURIComponent(
    clientId
  )}&date=${encodeURIComponent(date)}&insu=${encodeURIComponent(insurance)}`;

  // Fetch data from the API
  fetch(apiUrl)
    .then((response) => {
      if (!response.ok) {
        throw new Error(`HTTP error! Status: ${response.status}`);
      }
      return response.json();
    })
    .then((data) => {
      if (data.status === "success") {
        // Display fetched data
        setText("insured", data.total_insured);
        setText("not_insured", data.total_not_insured);
        setText("ambulance", data.total_ambulance);

        // Calculate and display total medical cost (tm)
        const tm = parseFloat(data.tm || 0).toFixed(2);
        setText("tm", tm);

        // Calculate and display insured ambulance total
        const insuredAmbulance =
          parseInt(data.total_insured || 0) +
          parseInt(data.total_ambulance || 0);
        setText("insured_ambulance", insuredAmbulance);

        // Calculate and display assurance amount
        const assurance = parseInt(data.total_insured || 0) - parseInt(tm || 0);
        setText("assurance", assurance);
      } else {
        // Display error message from API
        const msgEl = document.getElementById("responseMsg");
        if (msgEl) {
          msgEl.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
        }
      }
    })
    .catch((error) => {
      // Handle fetch errors
      const msgEl = document.getElementById("responseMsg");
      if (msgEl) {
        msgEl.innerHTML = `<div class="alert alert-danger">Error: ${error.message}</div>`;
      }
    });
}

// Execute when the DOM is fully loaded
$(function () {
  const clientId = $("#code").val();
  const date = $("#date").val();
  const insurance = $("#insu").val();
  const categorie = $("#categorie").val();

  fetchAndDisplayInvoiceData(clientId, date, insurance, categorie);
});
