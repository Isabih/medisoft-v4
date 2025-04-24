// Helper function to safely set text content
function setText(id, value) {
  const el = document.getElementById(id);
  if (el) el.textContent = value ?? "-";
}

// Get values from hidden inputs
var code = $("#code").val(); // client_id
var date = $("#date").val(); // date
var service = $("#service").val(); // service (unused here)
var insu = $("#insu").val(); // insurance

// Display initial values
setText("client_id", code);
setText("date", date);
setText("insu", insu);

// Check if required fields are present
if (code && date && insu) {
  fetch(
    `http://localhost/hie/medisoft/app/api/make_tot_invoice.php?client_id=${code}&date=${date}&insu=${insu}`
  )
    .then((response) => response.json())
    .then((data) => {
      if (data.status === "success") {
        setText("insured", data.total_insured);
        setText("not_insured", data.total_not_insured);
        setText("ambulance", data.total_ambulance);
        // make tm round to 2 decimal places
        const tm = parseFloat(data.tm || 0).toFixed(2);
        setText("tm", tm);
        const insured_ambulance =  parseInt(data.total_insured || 0) + parseInt(data.total_ambulance || 0);
        setText("insured_ambulance", insured_ambulance);
        const assurance =
          parseInt(data.total_insured || 0) -
          parseInt(tm || 0);

        setText("assurance", assurance);
      } else {
        const msgEl = document.getElementById("responseMsg");
        if (msgEl) {
          msgEl.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
        }
      }
    })
    .catch((error) => {
      const msgEl = document.getElementById("responseMsg");
      if (msgEl) {
        msgEl.innerHTML = `<div class="alert alert-danger">Error: ${error}</div>`;
      }
    });
} else {
  const msgEl = document.getElementById("responseMsg");
  if (msgEl) {
    msgEl.innerHTML = `<div class="alert alert-warning">Missing URL parameters.</div>`;
  }
}
