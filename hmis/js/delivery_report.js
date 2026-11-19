document.addEventListener("DOMContentLoaded", () => {
  console.log("Delivery report JS loaded.");

  loadDeliveryReport();

  const btn = document.querySelector('button[name="okBtn"]');

  if (btn) {
    btn.addEventListener("click", function (e) {
      e.preventDefault();

      console.log("OK button clicked.");

      loadDeliveryReport();
    });
  } else {
    console.warn("OK button not found.");
  }
});

function loadDeliveryReport() {
  const period = document.querySelector('select[name="period"]').value;

  console.log("Selected period:", period);

  const url = `../app/api/anc/delivery_report.php?period=${encodeURIComponent(period)}`;

  console.log("Fetching:", url);

  fetch(url)
    .then((response) => {
      console.log("Response status:", response.status);

      return response.json();
    })

    .then((result) => {
      console.log("API Response:", result);

      if (!result.success) {
        alert(result.message);
        return;
      }

      renderDeliveryReport(result.data);
    })

    .catch((error) => {
      console.error("Fetch Error:", error);

      alert("Unable to load report.");
    });
}

function renderDeliveryReport(data) {
  console.log("Rendering data:", data);

  Object.keys(data).forEach((key) => {
    console.log(`Updating ${key} = ${data[key]}`);

    const td = document.getElementById(key);

    if (td) {
      td.textContent = data[key];
    } else {
      console.warn(`No element found with id="${key}"`);
    }
  });
}
