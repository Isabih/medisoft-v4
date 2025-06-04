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


