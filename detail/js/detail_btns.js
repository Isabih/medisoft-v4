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
// tm-musa
document.getElementById("musaBtn").addEventListener("click", (e) => {
  e.preventDefault();

  const code = document.getElementById("clientId").value;
  const date = document.getElementById("clientDate").value;
  const service = document.getElementById("service").value;
  const user = document.getElementById("userId").value;
  const tmMusa = document.getElementById("tmMusa").value;
  const unityp = document.getElementById("unityp").value;
  const resultDiv = document.getElementById("result");
  const musaBtn = document.getElementById("musaBtn");

  if (!code || !date || !service || !user) {
    resultDiv.innerHTML =
      '<div class="alert alert-warning">Please fill all required fields.</div>';
    return;
  }

  const formData = new URLSearchParams();
  formData.append("client_id", code);
  formData.append("date", date);
  formData.append("service", service);
  formData.append("user", user);
  formData.append("tmMusa", tmMusa);
  formData.append("unityp", unityp);

  fetch("http://localhost/hie/medisoft/app/api/insert_tm.php", {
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

      if (
        data.status === "success" ||
        (data.status === "error" && data.message.includes("Duplicate entry"))
      ) {
        musaBtn.disabled = true;
        musaBtn.innerText = "Already Submitted";
      }
    })
    .catch((error) => {
      console.error("Request failed:", error);
      resultDiv.innerHTML = `<div class="alert alert-danger">Request failed: ${error}</div>`;
    });
});
// signature
document.getElementById("saveSig").addEventListener("click", () => {
  const dataURL = canvas.toDataURL("image/png");
  const code = document.getElementById("clientId").value;
  const date = document.getElementById("clientDate").value;

  console.log("Sending signature data:", {
    image: dataURL.substring(0, 50) + "...",
    client: code,
    date: date,
  });

  fetch("http://localhost/hie/medisoft/app/api/insert_signature.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded",
    },
    body: new URLSearchParams({
      image: dataURL,
      client: code,
      date: date,
    }),
  })
    .then((response) => response.text())
    .then((result) => {
      alert(result);
      const modal = bootstrap.Modal.getInstance(
        document.getElementById("signatureModal")
      );
      if (modal) modal.hide();
    })
    .catch((err) => alert(" Error sending signature"));
});
