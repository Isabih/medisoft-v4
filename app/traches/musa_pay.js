    // tm-musa
    document.addEventListener("DOMContentLoaded", function () {
      const musaBtn = document.getElementById("musaBtnTm");
      const resultDiv = document.getElementById("result");

      if (!musaBtn) {
        console.warn("musaBtnTm not found in the DOM.");
        return;
      }

      musaBtn.addEventListener("click", async function (e) {
        e.preventDefault();

        // Disable button to prevent multiple clicks
        musaBtn.disabled = true;
        musaBtn.innerText = "Processing...";
        musaBtn.classList.add("btn-warning");

        try {
          const data = {
            client_id: document.getElementById("clientId").value,
            insu: document.getElementById("insu").value,
            date: document.getElementById("clientDate").value,
            service: document.getElementById("service").value,
            user: document.getElementById("userId").value,
            tm_type: document.getElementById("tm_type").value,
            tm_item: document.getElementById("tm_item").value,
            unityp: document.getElementById("unityp").value,
          };

          // Check required fields
          if (!data.client_id || !data.date || !data.service || !data.user) {
            throw new Error("Please fill all required fields.");
          }

          // Convert to x-www-form-urlencoded format
          const formData = new URLSearchParams(data).toString();

          const response = await fetch(
            base_url +"app/api/insert_tm.php",
            {
              method: "POST",
              headers: {
                "Content-Type": "application/x-www-form-urlencoded",
              },
              body: formData,
            }
          );

          const result = await response.json();

          const alertType = result.status === "success" ? "success" : "danger";
          resultDiv.innerHTML = `<div class="alert alert-${alertType}">${result.message}</div>`;

          if (
            result.status === "success" ||
            result.message.includes("Duplicate entry")
          ) {
            musaBtn.innerText = "Already Submitted";
            musaBtn.classList.remove("btn-warning");
            musaBtn.classList.add("btn-success");
            musaBtn.disabled = true;

            // Optional: Refresh orders and invoice
            fetchOrders(data.client_id, data.date, data.insu);
            fetchAndDisplayInvoiceData(data.client_id, data.date, data.insu);
          } else {
            musaBtn.disabled = false;
            musaBtn.innerText = "TICKET MODERATEUR ( TM-MUSA )";
            musaBtn.classList.remove("btn-warning");
          }
        } catch (error) {
          console.error("Error:", error);
          resultDiv.innerHTML = `<div class="alert alert-danger">${error.message}</div>`;
          musaBtn.disabled = false;
          musaBtn.innerText = "TICKET MODERATEUR ( TM-MUSA )";
          musaBtn.classList.remove("btn-warning");
        }
      });
    });
    // tm-musa
    document.addEventListener("DOMContentLoaded", function () {
      const musaBtn = document.getElementById("musaBtnTm");
      const resultDiv = document.getElementById("result");

      if (!musaBtn) {
        console.warn("musaBtnTm not found in the DOM.");
        return;
      }

      musaBtn.addEventListener("click", async function (e) {
        e.preventDefault();

        // Disable button to prevent multiple clicks
        musaBtn.disabled = true;
        musaBtn.innerText = "Processing...";
        musaBtn.classList.add("btn-warning");

        try {
          const data = {
            client_id: document.getElementById("clientId").value,
            insu: document.getElementById("insu").value,
            date: document.getElementById("clientDate").value,
            service: document.getElementById("service").value,
            user: document.getElementById("userId").value,
            tm_type: document.getElementById("tm_type").value,
            tm_item: document.getElementById("tm_item").value,
            unityp: document.getElementById("unityp").value,
          };

          // Check required fields
          if (!data.client_id || !data.date || !data.service || !data.user) {
            throw new Error("Please fill all required fields.");
          }

          // Convert to x-www-form-urlencoded format
          const formData = new URLSearchParams(data).toString();

          const response = await fetch(
            base_url +"app/api/insert_tm.php",
            {
              method: "POST",
              headers: {
                "Content-Type": "application/x-www-form-urlencoded",
              },
              body: formData,
            }
          );

          const result = await response.json();

          const alertType = result.status === "success" ? "success" : "danger";
          resultDiv.innerHTML = `<div class="alert alert-${alertType}">${result.message}</div>`;

          if (
            result.status === "success" ||
            result.message.includes("Duplicate entry")
          ) {
            musaBtn.innerText = "Already Submitted";
            musaBtn.classList.remove("btn-warning");
            musaBtn.classList.add("btn-success");
            musaBtn.disabled = true;

            // Optional: Refresh orders and invoice
            fetchOrders(data.client_id, data.date, data.insu);
            fetchAndDisplayInvoiceData(data.client_id, data.date, data.insu);
          } else {
            musaBtn.disabled = false;
            musaBtn.innerText = "TICKET MODERATEUR ( TM-MUSA )";
            musaBtn.classList.remove("btn-warning");
          }
        } catch (error) {
          console.error("Error:", error);
          resultDiv.innerHTML = `<div class="alert alert-danger">${error.message}</div>`;
          musaBtn.disabled = false;
          musaBtn.innerText = "TICKET MODERATEUR ( TM-MUSA )";
          musaBtn.classList.remove("btn-warning");
        }
      });
    });