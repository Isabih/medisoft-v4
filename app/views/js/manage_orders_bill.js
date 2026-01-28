async function fetchOrders(code, date, insu, cat) {
  const msgEl = document.getElementById("responseMsg");
  const tableBody = document.querySelector("#orders-body");

  const elements = {
    total: document.querySelector("#total-amount"),
    insured: document.querySelector("#total-insured"),
    notInsured: document.querySelector("#total-not-insured"),
    tm: document.querySelector("#tm-amount"),
    ambulance: document.querySelector("#tm-ambulance-amount"),
    due: document.querySelector("#tot-due-amount"),
  };

  if (!code || !date || !insu) {
    if (msgEl) {
      msgEl.innerHTML = `<div class="alert alert-warning">Missing URL parameters.</div>`;
    }
    return;
  }

  try {
    if (msgEl)
      msgEl.innerHTML = `<div class="alert alert-info">Loading orders...</div>`;
    if (tableBody) tableBody.innerHTML = "";

    const response = await fetch(
      base_url +
        `../../app/api/make_receipt.php?client_id=${code}&date=${date}&insu=${insu}&cat=${cat}`
    );

    const result = await response.json();

    const renderOrders = (orders, key) => {
      if (!Array.isArray(orders)) return;

      orders.forEach((order) => {
        const row = document.createElement("tr");

        // const amount = Number(order[`line_total_${key}`]) || 0;
        const unit = Number(order.unityp) || 0;
        // All details in one cell
        if (order.item_name == "TM-MUSA"){
          const amount = Number(order.unityp) || 0;
          row.innerHTML = `
          <td colspan="2">
            ${order.item_name} — ${order.quantity} × ${unit.toFixed(
              0
            )} RWF = ${amount.toFixed(0)} RWF
          </td>`;
        }else{
          const amount = Number(order[`line_total_${key}`]) || 0;   
          row.innerHTML = `
          <td colspan="2">
            ${order.item_name} — ${order.quantity} × ${unit.toFixed(
              0
            )} RWF = ${amount.toFixed(0)} RWF
          </td>`;       
        }
        

        tableBody.appendChild(row);
      });
    };

    renderOrders(result.orders_insured, "insured");
    renderOrders(result.orders_not_insured, "not_insured");
    renderOrders(result.orders_ambulance, "ambulance");

    const totalAmount = Number(result.total_global) || 0;
    const tm = Number(result.total_tm) || 0;
    const totalInsured = Number(result.total_insured) || 0;
    const totalNotInsured = Number(result.total_not_insured) || 0;
    const tmAmbulance = Number(result.tm_ambulance) || 0;

    const totalDue = tm + totalNotInsured;
    // alert(totalAmount);
    if (elements.total)
      elements.total.textContent = `${totalAmount.toFixed(0)} RWF`;
    if (elements.insured)
      elements.insured.textContent = `${totalInsured.toFixed(0)} RWF`;
    if (elements.notInsured)
      elements.notInsured.textContent = `${totalNotInsured.toFixed(0)} RWF`;
    if (elements.tm) elements.tm.textContent = `${tm.toFixed(0)} RWF`;
    if (elements.ambulance)
      elements.ambulance.textContent = `${tmAmbulance.toFixed(0)} RWF`;
    if (elements.due) elements.due.textContent = `${totalDue.toFixed(0)} RWF`;

    const receiptBox = document.getElementById("printMe");
    const printBtn = document.getElementById("printBtn");
    const payerBtn = document.getElementById("payerBtn");

    if (totalDue > 0 || tmAmbulance > 0) {
      if (receiptBox) receiptBox.style.border = "solid 3px #00CC00";
      if (printBtn) printBtn.style.display = "none";
      if (payerBtn) payerBtn.style.display = "inline-block";
    } else if ((totalAmount > 0 && insu === "PRIVE") || insu === "GBV") {
      if (receiptBox) receiptBox.style.border = "solid 3px #00CC00";
      if (printBtn) printBtn.style.display = "none";
      if (payerBtn) payerBtn.style.display = "inline-block";
    } else {
      if (receiptBox) receiptBox.style.border = "solid 3px #000000";
      if (payerBtn) payerBtn.style.display = "none";
      if (printBtn) printBtn.style.display = "none";
    }

    if (msgEl) msgEl.innerHTML = "";
  } catch (error) {
    console.error("Error fetching orders:", error);
    if (msgEl) {
      msgEl.innerHTML = `<div class="alert alert-danger">Failed to load order data. Please try again later.</div>`;
    }

    Object.values(elements).forEach((el) => {
      if (el) el.textContent = "-";
    });
  }
}

$(document).ready(function () {
  $(document).ready(function () {
    var code = $("#code").val(); // Retrieve client ID from hidden input
    var date = $("#date").val(); // Retrieve date from hidden input
    var service = $("#service").val(); // Retrieve service from hidden input
    var insu = $("#insu").val(); // Retrieve insu from hidden input
    var cat = $("#categorie").val(); // Retrieve insu from hidden input
    // alert(cat);
    // var percentage = $("#percentage").val(); // Retrieve percentage from hidden input
    // Load orders when the page loads
    loadConsultOrders(code, date, service, base_url);
    loadExamOrders(code, date, service);
    loadDrugOrders(code, date, service);
    loadConsumOrders(code, date, service);
    loadActsOrders(code, date, service);
    loadHospOrders(code, date, service);
    loadAmbOrders(code, date, service);
    fetchOrders(code, date, insu, cat);
    fetchAndDisplayInvoiceData(code, date, insu, cat);
  });



  document.addEventListener("DOMContentLoaded", () => {
    const payerBtn = document.getElementById("payerBtn");
    const printBtn = document.getElementById("printBtn");
    const receiptBox = document.getElementById("printMe");

    if (!payerBtn) {
      console.error("❌ payerBtn not found in DOM");
      return;
    }

    payerBtn.addEventListener("click", async (event) => {
      event.preventDefault();
      console.log("✅ Payer button clicked");

      const client_id = document.getElementById("code")?.value;
      const receipt_date = document.getElementById("date")?.value;
      const insu = document.getElementById("insu")?.value;
      const cat = document.getElementById("percentage")?.value;

      if (!client_id || !receipt_date) {
        console.warn("Missing client_id or receipt_date");
        return;
      }

      const payload = {
        client_id: client_id,
        receipt_date: receipt_date,
        all: 1,
      };

      try {
        const response = await fetch(base_url + "../../app/api/insert_receipt.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload),
        });

        const result = await response.json();
        console.log("📦 Response from insert_receipt.php:", result);

        if (result.status === "success") {
          console.log("✅ Receipt inserted, updating UI...");

          payerBtn.classList.remove("btn-primary");
          payerBtn.classList.add("btn-success");

          payerBtn.onclick = () => window.print();

          if (receiptBox) {
            receiptBox.style.border = "3px solid green";
          }

          if (printBtn) {
            printBtn.style.display = "none";
          }

          fetchOrders(client_id, receipt_date, insu, cat);
        } else {
          console.warn("❌ Insert failed:", result.message);
        }
      } catch (error) {
        console.error("❌ Error sending data to insert_receipt.php:", error);
      }
    });
  });



  $(document).on("click", ".delete-amb", function () {
    const orderId = $(this).data("id");
    const clientId = $(this).data("client");
    const orderDate = $(this).data("date");

    // console.log("order_id:", orderId);
    // console.log("client_id:", clientId);
    // console.log("date:", orderDate);

    if (!orderId || !clientId || !orderDate) {
      return;
    }

    const deletePayload = {
      order_id: orderId,
      client_id: clientId,
      date: orderDate,
    };

    $.ajax({
      url: base_url + "../../app/api/order_ambulance.php",
      type: "PUT",
      contentType: "application/json",
      data: JSON.stringify(deletePayload),
      success: function (res) {
        console.log("Response from server:", res);
        if (res.status === "success") {
          loadAmbOrders(clientId, orderDate); // Reload orders after deletion
          // fetchAndDisplayInvoiceData(clientId, clientId, insu);
          fetchAndDisplayInvoiceData(code, date, insu);
        } else {
          // alert("Failed to delete order: " + res.message);
          console.error("Failed to delete order:", res.message);
        }
      },
      error: function (xhr, status, error) {
        // console.error("AJAX Error – Deleting Ambulance Order");
        // console.error("XHR Response:", xhr.responseText);
        // console.error("Status:", status);
        // console.error("Error:", error);
        // alert("Error deleting ambulance order!");
        console.error("Error deleting ambulance order!");
      },
    });
  });

  // Function to get URL query parameters
  function getUrlParam(param) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(param);
  }

  const service = getUrlParam("service"); // Get service from URL

  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value ?? "-";
  }

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(function (tab) {
      tab.addEventListener("shown.bs.tab", function (event) {
        const targetId = event.target.getAttribute("data-bs-target");
        if (targetId === "#nav-facture") {
          const iframe = document.querySelector("#nav-facture iframe");
          if (iframe) {
            const src = iframe.getAttribute("src");
            iframe.setAttribute("src", src);
            console.log("Iframe reloaded with src: " + src);
          } else {
            console.warn("Iframe not found in #nav-facture");
          }
        }
      });
    });

    const factureTab = document.getElementById("nav-facture-tab");

    if (factureTab) {
      factureTab.addEventListener("click", function () {
        const showPayerButton =
          document.getElementById("showPayerButton").value === "1";
        const code = $("#code").val();
        const date = $("#date").val();
        const service = $("#service").val();
        const insu = $("#insu").val();
        const cat = $("#categorie").val();
        let payerButtonHTML = "";

        if (showPayerButton) {
          payerButtonHTML =
            '<button type="button" class="btn btn-primary btn-sm w-100" id="payer-btn"><span>PAYER</span></button>';
        }

        factureContainer.innerHTML = `
        <div class="d-flex align-items-start">
          <iframe class="bg-white border border-dark rounded shadow" id="receipt-iframe" src="${src}" style="border: none; max-width: 34%; height: 180px;"></iframe>
          <div class="d-flex align-items-center justify-content-center" style="width: 9%; padding-left: 10px;">
            <input type="hidden" name="paid" id="paid" value="1">
            <input type="hidden" name="client_id" id="client_id" value="${code}">
            <input type="hidden" name="date" id="date" value="${date}">
            <input type="hidden" name="insu" id="insu" value="${insu}">
            <input type="hidden" name="cat" id="cat" value="${cat}">
            <input type="hidden" name="service" id="service" value="${service}">
            ${payerButtonHTML}
          </div>
        </div>
      `;

        const payerBtn = factureContainer.querySelector("#payer-btn");
        if (payerBtn) {
          payerBtn.addEventListener("click", async function () {
            const button = this;
            const client_id = document.querySelector(
              'input[name="client_id"]'
            ).value;
            const receipt_date =
              document.querySelector('input[name="date"]').value;
            const service = document.querySelector(
              'input[name="service"]'
            ).value;
            const insu = document.querySelector('input[name="insu"]').value;
            const iframe = document.getElementById("receipt-iframe");
            const tm = document.getElementById("tm-amount").textContent;
            // alert(cat);
            if (button.classList.contains("btn-success")) {
              const printAfterLoad = () => {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();

                setTimeout(() => {
                  try {
                    fetchOrders(client_id, receipt_date, null, cat);
                  } catch (err) {
                    console.error("Error fetching orders after print:", err);
                  }
                }, 1000);
              };

              if (iframe.contentWindow.document.readyState === "complete") {
                printAfterLoad();
              } else {
                iframe.onload = printAfterLoad;
                iframe.src = iframe.src;
              }

              return;
            }

            button.disabled = true;
            button.innerHTML = "<span>Processing...</span>";

            try {
              const response = await fetch(
                base_url + "../../app/api/insert_receipt.php",
                {
                  method: "POST",
                  headers: { "Content-Type": "application/json" },
                  body: JSON.stringify({
                    client_id: client_id,
                    receipt_date: receipt_date,
                    all: 1,
                  }),
                }
              );

              const data = await response.json();

              if (data.status === "success") {
                button.classList.remove("btn-primary");
                button.classList.add("btn-success");
                button.innerHTML = "<span>PRINT</span>";
                button.disabled = false;
                iframe.style.border = "2px solid green";

                const printButtonContainer = document.createElement("div");
                printButtonContainer.classList.add(
                  "d-flex",
                  "justify-content-center",
                  "mt-3"
                );
                const printButtonHTML = `
                <button type="button" class="btn btn-success btn-sm w-100" id="print-btn">
                  <span>PRINT</span>
                </button>
              `;
                printButtonContainer.innerHTML = printButtonHTML;
                document
                  .querySelector("#nav-facture")
                  .appendChild(printButtonContainer);

                const printBtn = document.getElementById("print-btn");
                printBtn.addEventListener("click", function () {
                  iframe.contentWindow.focus();
                  iframe.contentWindow.print();
                });
              } else {
                alert("Error: " + data.message);
                button.innerHTML = "<span>PAYER</span>";
                button.disabled = false;
                return;
              }
            } catch (err) {
              console.error("Failed to insert receipt:", err);
              alert("Failed to insert receipt");
              button.innerHTML = "<span>PAYER</span>";
              button.disabled = false;
              return;
            }

            try {
              const tmResponse = await fetch(
                base_url +
                  `../../app/api/make_receipt.php?client_id=${client_id}&date=${receipt_date}&insu=${insu}&cat=${cat}`
              );
              const tmData = await tmResponse.json();

              if (tmData.status === "success") {
                const total_tm = parseFloat(tmData.total_tm_not_printed || 0);
                const tm_ambulance = parseFloat(tmData.tm_ambulance || 0);
                const insutype = tmData.insutype || "RSSB";
                const insertedOrderIds = [];

                async function insertTM(unityp, insuType) {
                  const tmPayload = {
                    client_id: client_id,
                    service: service,
                    date: receipt_date,
                    user: 1,
                    quantity: 1,
                    unityp: unityp,
                    type: "TM",
                    tm_item: `TM-${insuType}`,
                    insu: insuType,
                  };

                  const insertResp = await fetch(
                    base_url + "../../app/api/insert_tm_other_insurance.php",
                    {
                      method: "POST",
                      headers: { "Content-Type": "application/json" },
                      body: JSON.stringify(tmPayload),
                    }
                  );

                  const insertData = await insertResp.json();

                  if (insertData.status === "success") {
                    insertedOrderIds.push(insertData.order_id);
                  } else if (!insertData.message.includes("Duplicate entry")) {
                    throw new Error("TM Insert Error: " + insertData.message);
                  }
                }

                if (total_tm > 0) {
                  await insertTM(total_tm, insutype);
                }

                if (tm_ambulance > 0) {
                  await insertTM(tm_ambulance, insutype);
                }

                console.log("Inserted TM order IDs:", insertedOrderIds);
              } else {
                console.error("TM data fetch failed:", tmData.message);
              }
            } catch (error) {
              console.error("Error in TM processing:", error);
            }
          });
        }
      });
    }
  });

  // });
  // tm-musa
  // document.addEventListener("DOMContentLoaded", function () {
  const musaBtn = document.getElementById("musaBtnTm");
  const resultDiv = document.getElementById("resultDiv");

  if (!musaBtn) {
    console.warn("musaBtnTm not found in the DOM.");
    return;
  }

  musaBtn.addEventListener("click", async function (e) {
    e.preventDefault();
    const resultDiv = document.getElementById("resultDiv");
    musaBtn.disabled = true;
    musaBtn.innerText = "Processing...";
    musaBtn.classList.add("btn-warning");

    const data = {
      client_id: document.getElementById("clientId").value,
      insu: document.getElementById("insu").value,
      date: document.getElementById("clientDate").value,
      service: document.getElementById("service").value,
      user: document.getElementById("userId").value,
      tm_type: document.getElementById("tm_type").value,
      tm_item: document.getElementById("tm_item").value,
      unityp: document.getElementById("unityp").value,
      cat: document.getElementById("cat").value,
    };

    try {
      if (!data.client_id || !data.date || !data.service || !data.user) {
        throw new Error("Please fill all required fields.");
      }

      const formData = new URLSearchParams(data).toString();

      const response = await fetch(base_url + "../../app/api/toggle_tm.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: formData,
      });

      const result = await response.json();

      const alertType = result.status === "success" ? "success" : "danger";
      resultDiv.innerHTML = `<div class="alert alert-${alertType}">${result.message}</div>`;

      if (result.status === "success") {
        if (result.action === "inserted") {
          musaBtn.innerText = "TM Inserted ✅";
          musaBtn.classList.remove("btn-warning");
          musaBtn.classList.add("btn-success");
        } else if (result.action === "deleted") {
          musaBtn.innerText = "TM Deleted ❌";
          musaBtn.classList.remove("btn-warning");
          musaBtn.classList.add("btn-danger");
        }

        // Refresh any displayed invoice or data
        fetchAndDisplayInvoiceData(
          data.client_id,
          data.date,
          data.insu,
          data.cat
        );
      } else {
        musaBtn.innerText = "TICKET MODERATEUR ( TM-MUSA )";
        musaBtn.classList.remove("btn-warning");
      }

      musaBtn.disabled = false;
    } catch (error) {
      resultDiv.innerHTML = `<div class="alert alert-danger">${error.message}</div>`;
      musaBtn.disabled = false;
      musaBtn.innerText = "TICKET MODERATEUR ( TM-MUSA )";
      musaBtn.classList.remove("btn-warning");
    }
  });
  async function updateTmButtonState() {
    const client_id = document.getElementById("clientId").value;
    const item = document.getElementById("tm_item").value;
    const date = document.getElementById("clientDate").value;

    const params = new URLSearchParams({
      client_id: client_id,
      tm_item: item,
      date: date,
    });

    const res = await fetch(
      base_url + `../../app/api/check_tm_status.php?${params.toString()}`
    );
    const json = await res.json();

    if (json.exists && !json.deleted) {
      musaBtn.innerText = "TM Present - Click to Delete";
      musaBtn.classList.add("btn-success");
    } else {
      musaBtn.innerText = "TM Not Present - Click to Insert";
      musaBtn.classList.add("btn-primary");
    }
  }
});
