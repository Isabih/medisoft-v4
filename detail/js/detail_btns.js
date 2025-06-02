document.getElementById("completeBtn").addEventListener("click", () => {
  const code = document.getElementById("clientId").value;
  const date = document.getElementById("clientDate").value;
  const resultDiv = document.getElementById("result");

  if (!code || !date) {
    resultDiv.innerHTML =
      '<div class="alert alert-warning">Please enter both Client ID and Date.</div>';
    return;
  }

  const formData = new URLSearchParams();
  formData.append("code", code);
  formData.append("date", date);

  fetch("http://localhost/hie/medisoft/app/api/update_complete.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded",
    },
    body: formData.toString(),
  })
    .then((response) => response.json())
    .then((data) => {
      const alertType = data.status === "success" ? "success" : "danger";
      resultDiv.innerHTML = `<div class="alert alert-${alertType}">${data.message}</div>`;
    })
    .catch((error) => {
      resultDiv.innerHTML = `<div class="alert alert-danger">Request failed: ${error}</div>`;
    });
});

document.addEventListener("DOMContentLoaded", () => {
  const clientIdEl = document.getElementById("musaClientId");
  const dateEl = document.getElementById("musaClientDate");
  const itemEl = document.getElementById("musaItem");
  const musaBtn = document.getElementById("musaBtn");

  if (!clientIdEl || !dateEl || !itemEl || !musaBtn) {
    console.error("Missing form element(s)");
    return;
  }

  const clientId = clientIdEl.value;
  const date = dateEl.value;
  const item = itemEl.value;

  if (!clientId || !date || !item) {
    console.warn("Required values are missing:", { clientId, date, item });
    return;
  }

  fetch(
    `http://localhost/hie/medisoft/app/api/check_tm_api.php?client_id=${clientId}&date=${date}&item=${item}`
  )
    .then((response) => response.json())
    .then((data) => {
      if (data.status === "exists") {
        musaBtn.classList.remove("btn-primary");
        musaBtn.classList.add("btn-success");
        musaBtn.style.background = "green";
        musaBtn.style.color = "white";
        musaBtn.innerText = "Already Submitted";
        musaBtn.disabled = true;
      } else {
        musaBtn.disabled = false;
      }
    })
    .catch((error) => {
      console.error("Error checking TM status:", error);
    });
});

// document.getElementById("payer-btn").addEventListener("click", (e) => {
//   alert("Button clicked!");
// });
