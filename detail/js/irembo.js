function parseMoney(value) {
  // "2,000 RWF" => 2000
  return parseInt(String(value || "").replace(/[^\d]/g, ""), 10) || 0;
}

function setStatus(text, type = "") {
  const badge = document.getElementById("paymentStatusBadge");
  if (!badge) return;
  badge.textContent = text;
  badge.classList.remove("status-processing", "status-paid");
  if (type) badge.classList.add(type);
}

function getAmounts(insu) {
  let tmValue = 0;
  let tmAmbValue = 0;

  if (insu && insu !== "PRIVE") {
    tmValue = parseMoney(
      document.getElementById("tm-amount")?.textContent || "0",
    );
    tmAmbValue = parseMoney(
      document.getElementById("tm-ambulance-amount")?.textContent || "0",
    );
  }

  const dueEl =
    document.getElementById("tot-due-amount") ||
    document.getElementById("total-amount");
  const totalDue = parseMoney(dueEl?.textContent || "0");

  return { tmValue, tmAmbValue, totalDue };
}

function finalizeUI(mode) {
  const printBtn = document.getElementById("printBtn");
  const payCashBtn = document.getElementById("payCashBtn");
  const payerBtn = document.getElementById("payerBtn");
  const receiptBox = document.getElementById("printMe");

  if (payCashBtn) payCashBtn.style.display = "none";
  if (payerBtn) payerBtn.style.display = "none";
  if (printBtn) printBtn.style.display = "inline-block";
  if (receiptBox) receiptBox.style.border = "2px solid green";

  if (mode === "CASH") {
    setStatus("PAID (CASH)", "status-paid");
  } else {
    setStatus("PAYMENT INITIATED", "status-processing");
  }
}

async function sendPayment(paymentType) {
  const client_id = document.getElementById("code")?.value?.trim();
  const receipt_date = document.getElementById("date")?.value?.trim();
  const insu = document.getElementById("insu")?.value?.trim();
  const cat = document.getElementById("categorie")?.value?.trim();
  const service = document.getElementById("service")?.value?.trim();
  const user = document.getElementById("userId")?.value?.trim();
  const tm_type = document.getElementById("tm_type")?.value?.trim();
  const tm_item = document.getElementById("tm_item")?.value?.trim();

  const payCashBtn = document.getElementById("payCashBtn");
  const payerBtn = document.getElementById("payerBtn");

  const { tmValue, tmAmbValue, totalDue } = getAmounts(insu);

  if (
    !client_id ||
    !receipt_date ||
    !service ||
    !user ||
    !insu ||
    cat === undefined
  ) {
    alert("Missing required information.");
    return null;
  }

  const formData = new URLSearchParams({
    client_id,
    insu,
    date: receipt_date,
    service,
    user,
    tm_type,
    tm_item,
    unityp: tmValue,
    ambulance: tmAmbValue,
    cat,
    total_due: totalDue,
    payment_type: paymentType, // CASH | IREMBO
  }).toString();

  try {
    setStatus("PROCESSING...", "status-processing");
    if (payCashBtn) payCashBtn.disabled = true;
    if (payerBtn) payerBtn.disabled = true;

    const response = await fetch(
      base_url + "../../app/api/insert_tm_and_receipt.php",
      {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: formData,
      },
    );

    const result = await response.json();
    console.log("API response:", result);

    if (result.status !== "success") {
      setStatus("UNPAID");
      if (payCashBtn) payCashBtn.disabled = false;
      if (payerBtn) payerBtn.disabled = false;
      alert("Failed: " + (result.message || "Unknown error"));
      return null;
    }

    return result;
  } catch (err) {
    console.error("Payment error:", err);
    setStatus("UNPAID");
    if (payCashBtn) payCashBtn.disabled = false;
    if (payerBtn) payerBtn.disabled = false;
    alert("Unexpected error occurred while processing.");
    return null;
  }
}

document.addEventListener("DOMContentLoaded", () => {
  const printBtn = document.getElementById("printBtn");
  const payCashBtn = document.getElementById("payCashBtn");
  const payerBtn = document.getElementById("payerBtn");

  const client_id = document.getElementById("code")?.value?.trim();
  const receipt_date = document.getElementById("date")?.value?.trim();
  const insu = document.getElementById("insu")?.value?.trim();
  const cat = document.getElementById("categorie")?.value?.trim();

  // Load line items
  fetchOrders(client_id, receipt_date, insu, cat);

  // CASH
  payCashBtn?.addEventListener("click", async (e) => {
    e.preventDefault();
    const result = await sendPayment("CASH");
    if (!result) return;
    finalizeUI("CASH");
  });

  // IREMBO
  payerBtn?.addEventListener("click", async (e) => {
    e.preventDefault();
    const result = await sendPayment("IREMBO");
    if (!result) return;

    if (result.irembo && result.irembo.invoiceNumber) {
      IremboPay.initiate({
        publicKey: "add_your_live_public_key_here", // Replace with your live public key
        invoiceNumber: result.irembo.invoiceNumber,
        locale: IremboPay.locale.EN,
        callback: function (err, data) {
          if (err) {
            console.error("Irembo error:", err);
            alert(err.error || "Irembo payment failed");
            setStatus("UNPAID");
            if (payCashBtn) payCashBtn.disabled = false;
            if (payerBtn) payerBtn.disabled = false;
            return;
          }
          alert("Payment initiated successfully. Complete it on your phone.");
        },
      });
      finalizeUI("IREMBO");
    } else {
      alert(result.message || "Irembo payment initiated.");
      finalizeUI("IREMBO");
    }
  });

  // Print
  printBtn?.addEventListener("click", () => {
    printDiv("printMe");
  });
});

function printDiv(divId) {
  // ✅ Use @media print (POS optimized)
  window.print();
}
