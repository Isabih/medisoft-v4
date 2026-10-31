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
    if (tableBody) tableBody.innerHTML = "";

    const response = await fetch(
      base_url +
        `../../app/api/make_receipt.php?client_id=${code}&date=${date}&insu=${insu}&cat=${cat}`,
    );

    const result = await response.json();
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

    if (insu === "MUSA") {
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

    // ===============================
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
