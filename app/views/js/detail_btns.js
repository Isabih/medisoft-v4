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

  fetch(base_url +"../app/api/update_complete.php", {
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




document.getElementById("deleteTmBtn").addEventListener("click", () => {
  console.log("Delete TM button clicked");

  const client_id = document.getElementById("clientId").value;
  const date = document.getElementById("clientDate").value;
  const tm_item = "TM-MUSA"; // or get dynamically if needed

  if (!client_id || !date || !tm_item) {
    alert("Please enter Client ID, Date, and TM item to delete.");
    return;
  }

  console.log(`Deleting TM for Client ID: ${client_id}, Date: ${date}, Item: ${tm_item}`);

  const formData = new URLSearchParams();
  formData.append("client_id", client_id);
  formData.append("date", date);
  formData.append("tm_item", tm_item);

  fetch(base_url + "../app/api/delete_tm.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded",
    },
    body: formData.toString(),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.status === "success") {
        // desable the button after successful deletion
        document.getElementById("deleteTmBtn").disabled = true;
        alert("TM deleted successfully.");
      } else {
        alert("Failed to delete TM: " + data.message);
      }
    })
    .catch((error) => {
      console.error("Error deleting TM:", error);
      alert("An error occurred while deleting the TM.");
    });
});
