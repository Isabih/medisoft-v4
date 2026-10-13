// Receipt totals: rounded to 2 decimals, shown only when there are any
// (1069 -> "1069", 74.5 -> "74.50", 1068.678 -> "1068.68").
function formatBillAmount(value) {
  const n = Math.round((Number(value) || 0) * 100) / 100;
  return Number.isInteger(n) ? n.toFixed(0) : n.toFixed(2);
}

// Reads a receipt amount back ("1068.68 RWF" -> 1068.68), keeping the decimals.
function parseBillAmount(text) {
  return parseFloat(String(text || "").replace(/[^\d.]/g, "")) || 0;
}

async function fetchOrders(code, date, insu, cat) {
  // console.log("fetchOrders CALLED");
  // console.log("FETCH ORDERS");
  // console.log("PRINT BTN:", document.getElementById("printBtn"));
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
    const response = await fetch(
      base_url +
        `../../app/api/make_receipt.php?client_id=${code}&date=${date}&insu=${insu}&cat=${cat}`,
    );

    const result = await response.json();
    // Cleared here, not before the fetch, so two overlapping calls (irembo.php
    // and detail/js/irembo.js both load the lines) never render the rows twice.
    if (tableBody) tableBody.innerHTML = "";
    const hasItems =
      (Array.isArray(result.orders_insured) &&
        result.orders_insured.length > 0) ||
      (Array.isArray(result.orders_not_insured) &&
        result.orders_not_insured.length > 0) ||
      (Array.isArray(result.orders_ambulance) &&
        result.orders_ambulance.length > 0);

    const renderOrders = (orders, key) => {
      if (!Array.isArray(orders)) return;

      orders.forEach((order) => {
        const row = document.createElement("tr");

        // const amount = Number(order[`line_total_${key}`]) || 0;
        const unit = Number(order.unityp) || 0;
        // All details in one cell
        if (order.item_name == "TM-MUSA") {
          const amount = Number(order.unityp) || 0;
          row.innerHTML = `
          <td colspan="2">
            ${order.item_name} — ${order.quantity} × ${unit.toFixed(
              0,
            )} RWF = ${amount.toFixed(0)} RWF
          </td>`;
        } else {
          const amount = Number(order[`line_total_${key}`]) || 0;
          row.innerHTML = `
          <td colspan="2">
            ${order.item_name} — ${order.quantity} × ${unit.toFixed(
              0,
            )} RWF = ${amount.toFixed(0)} RWF
          </td>`;
        }

        tableBody.appendChild(row);
      });
    };

    // ===============================
    // RENDER BASED ON INSURANCE
    // ===============================

    // MUSA Percentage mode (Settings > Insurance Billing, decided by make_receipt.php):
    // the receipt lists the insured lines too and splits them RSSB-CBHI / Copayment.
    const musaPercentageMode =
      insu === "MUSA" && result.musa_percentage_mode === true;

    if (musaPercentageMode) {
      // insured lines (ambulance included, its own row) but not the TM order itself
      renderOrders(
        (result.orders_insured || []).filter((o) => o.type !== "TM"),
        "insured",
      );
      renderOrders(result.orders_not_insured, "not_insured");
    } else if (insu === "MUSA") {
      // 🔥 For MUSA → show ONLY NOT INSURED items
      renderOrders(result.orders_not_insured, "not_insured");
    } else {
      // Other insurances → show everything normally
      renderOrders(result.orders_insured, "insured");
      renderOrders(result.orders_not_insured, "not_insured");
      renderOrders(result.orders_ambulance, "ambulance");
    }

    let totalAmount;
    const tm = Number(result.total_tm) || 0;
    const totalInsured = Number(result.total_insured) || 0;
    const totalNotInsured = Number(result.total_not_insured) || 0;
    const tmAmbulance = Number(result.tm_ambulance) || 0;
    window.currentTm = tm;
    window.currentTmAmb = Number(result.tm_ambulance) || 0;

    if (insu === "MUSA") {
      // 🔥 For MUSA → only NOT insured + TM
      totalAmount = totalNotInsured + tm + tmAmbulance;
    } else {
      totalAmount = Number(result.total_global) || 0;
    }

    if (insu === "MUSA") {
      // 🔥 For MUSA → only NOT insured + TM
      totalAmount = totalNotInsured + tm + tmAmbulance;
    } else {
      totalAmount = Number(result.total_global) || 0;
    }

    const totalDue = totalNotInsured + tm + tmAmbulance;

    if (musaPercentageMode) {
      // TOTAL = full price of everything listed; RSSB-CBHI pays the rest of it after
      // what the patient owes (TOTAL DUE).
      const ambulanceGross = (result.orders_ambulance || []).reduce(
        (sum, o) => sum + (Number(o.line_total_ambulance) || 0),
        0,
      );
      totalAmount =
        (Number(result.musa_insured_gross) || 0) +
        ambulanceGross +
        totalNotInsured;
      const insurerEl = document.querySelector("#insurer-amount");
      if (insurerEl)
        insurerEl.textContent = `${formatBillAmount(totalAmount - totalDue)} RWF`;
      // TM-Ambulance / not-insured lines only when there is something on them
      const showIf = (el, value) => {
        const row = el?.closest(".musa-optional");
        if (row) row.style.display = value > 0 ? "" : "none";
      };
      showIf(elements.ambulance, tmAmbulance);
      showIf(elements.notInsured, totalNotInsured);
    }
    // alert(totalAmount);
    if (elements.total)
      elements.total.textContent = `${formatBillAmount(totalAmount)} RWF`;
    if (elements.insured)
      elements.insured.textContent = `${formatBillAmount(totalInsured)} RWF`;
    if (elements.notInsured)
      elements.notInsured.textContent = `${formatBillAmount(totalNotInsured)} RWF`;
    if (elements.tm) elements.tm.textContent = `${formatBillAmount(tm)} RWF`;
    if (elements.ambulance)
      elements.ambulance.textContent = `${formatBillAmount(tmAmbulance)} RWF`;
    if (elements.due) elements.due.textContent = `${formatBillAmount(totalDue)} RWF`;

    // ===============================
    // BUTTON VISIBILITY LOGIC
    // ===============================

    const receiptBox = document.getElementById("printMe");
    const printBtn = document.getElementById("printBtn");
    const payerBtn = document.getElementById("payerBtn");
    const payCashBtn = document.getElementById("payCashBtn");
    // console.log("AT START OF BUTTON LOGIC:", {
    //   paid: result.paid,
    //   hasItems: hasItems,
    //   printDisplay: printBtn?.style.display,
    // });
    // let tmValue = window.currentTm || 0;
    // let tmAmbValue = window.currentTmAmb || 0;

    // 🔥 Determine if payment is required
    let paymentRequired = false;

    if (insu === "MUSA") {
      // For MUSA → only not insured + TM matters
      paymentRequired = totalDue > 0;
    } else {
      // Other insurances → use global logic
      paymentRequired = totalAmount > 0;
    }

    // 🔥 Case 1: No items visible
    // Already paid
    // No items -> hide everything
    if (!hasItems) {
      if (payerBtn) payerBtn.style.display = "none";
      if (payCashBtn) payCashBtn.style.display = "none";
      if (printBtn) printBtn.style.display = "none";
    }

    // Paid and has items -> show print
    else if (result.paid) {
      if (payerBtn) payerBtn.style.display = "none";
      if (payCashBtn) payCashBtn.style.display = "none";

      if (printBtn) {
        printBtn.style.display = "inline-block";
        printBtn.classList.add("btn-print-paid");
      }
    }

    // Unpaid and has items -> show payment buttons
    else if (paymentRequired) {
      if (printBtn) printBtn.style.display = "none";
      if (payerBtn) payerBtn.style.display = "inline-block";
      if (payCashBtn) payCashBtn.style.display = "inline-block";
    }

    // 🔥 Case 4: Nothing to pay
    else {
      if (receiptBox) receiptBox.style.border = "solid 3px #000000";

      if (payerBtn) payerBtn.style.display = "none";
      if (payCashBtn) payCashBtn.style.display = "none";
      if (printBtn) printBtn.style.display = "none";
    }
    // 🔥 If not paid but payment required
    // else if (
    //   totalDue > 0 ||
    //   tmAmbulance > 0 ||
    //   (totalAmount > 0 && insu === "PRIVE") ||
    //   insu === "GBV"
    // ) {
    //   if (receiptBox) receiptBox.style.border = "solid 3px #00CC00";

    //   if (printBtn) printBtn.style.display = "none";
    //   if (payerBtn) payerBtn.style.display = "inline-block"; // Show Irembo
    //   if (payCashBtn) payCashBtn.style.display = "inline-block"; // Show Cash
    // }

    // // 🔥 Nothing to pay
    // else {
    //   if (receiptBox) receiptBox.style.border = "solid 3px #000000";

    //   if (payerBtn) payerBtn.style.display = "none";
    //   if (payCashBtn) payCashBtn.style.display = "none"; // Hide Cash
    //   if (printBtn) printBtn.style.display = "none";
    // }
    // console.log("PAID:", result.paid);
    // console.log("TOTAL DUE:", totalDue);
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
  // console.log("PAID:", result.paid);
  // console.log("TOTAL DUE:", totalDue);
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

    if (!payerBtn) return;

    payerBtn.addEventListener("click", async (event) => {
      event.preventDefault();

      const client_id = document.getElementById("code")?.value;
      const receipt_date = document.getElementById("date")?.value;
      const insu = document.getElementById("insu")?.value;
      const cat = document.getElementById("categorie")?.value;

      if (!client_id || !receipt_date) return;

      payerBtn.disabled = true;
      payerBtn.innerHTML = "Processing...";

      try {
        const response = await fetch(
          base_url + "../../app/api/insert_receipt.php",
          {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
              client_id,
              receipt_date,
              all: 1,
            }),
          },
        );

        const result = await response.json();

        if (result.status === "success") {
          // 🔥 Just refresh state
          await fetchOrders(client_id, receipt_date, insu, cat);
        } else {
          alert(result.message);
        }
      } catch (err) {
        console.error("Payment failed:", err);
      }

      payerBtn.disabled = false;
      payerBtn.innerHTML = "PAYER";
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
        const code = $("#code").val();
        const date = $("#date").val();
        const service = $("#service").val();
        const insu = $("#insu").val();
        const cat = $("#categorie").val();

        factureContainer.innerHTML = `
    <div class="d-flex align-items-start">
      <iframe class="bg-white border border-dark rounded shadow"
              id="receipt-iframe"
              src="${src}"
              style="border: none; max-width: 34%; height: 180px;">
      </iframe>
      <div class="d-flex align-items-center justify-content-center"
           style="width: 9%; padding-left: 10px;">
        <input type="hidden" name="client_id" value="${code}">
        <input type="hidden" name="date" value="${date}">
        <input type="hidden" name="insu" value="${insu}">
        <input type="hidden" name="cat" value="${cat}">
        <input type="hidden" name="service" value="${service}">
      </div>
    </div>
  `;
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
          data.cat,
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
      base_url + `../../app/api/check_tm_status.php?${params.toString()}`,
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
