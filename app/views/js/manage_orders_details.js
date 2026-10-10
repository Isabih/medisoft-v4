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
        `../app/api/make_receipt.php?client_id=${code}&date=${date}&insu=${insu}&cat=${cat}`
    );

    const result = await response.json();

    const renderOrders = (orders, key) => {
      if (!Array.isArray(orders)) return;

      orders.forEach((order) => {
        const row = document.createElement("tr");

        const unit = Number(order.unityp) || 0;
        if (order.item_name == "TM-MUSA"){
          const amount = Number(order.unityp) || 0;
          // All details in one cell
          row.innerHTML = `
            <td colspan="2">
              ${order.item_name} — ${order.quantity} × ${unit.toFixed(
                0
              )} RWF = ${amount.toFixed(0)} RWF
            </td>`;
        } else if (order.item === "160") {
            const amount = Number(order[`line_total_${key}`]) || 0;
            row.innerHTML = `
              <td colspan="2">
                ${order.item_name} — ${order.quantity} × ${unit.toFixed(
                  0
                )} RWF = ${amount.toFixed(0)} RWF
              </td>`;
        } else {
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

  async function fetchAndDisplayInvoiceData(clientId, date, insurance, cat) {
    setText("client_id", clientId);
    setText("date", date);
    setText("insu", insurance);

    if (!clientId || !date || !insurance) {
      const msgEl = document.getElementById("responseMsg");
      if (msgEl) {
        msgEl.innerHTML = `<div class="alert alert-warning">Missing required parameters.</div>`;
      }
      return;
    }
    const catPercent = parseFloat(cat) || 0;
    const apiUrl =base_url + `../app/api/make_tot_invoice.php?client_id=${encodeURIComponent(
        clientId
      )}&date=${encodeURIComponent(date)}&insu=${encodeURIComponent(
        insurance
      )}&cat=${encodeURIComponent(cat)}`;

    try {
      const response = await fetch(apiUrl);
      if (!response.ok) {
        throw new Error(`HTTP error! Status: ${response.status}`);
      }
      const data = await response.json();
      if (data.status === "success") {
        const totalInsured = parseFloat(data.total_insured) || 0;
        const totalNotInsured = parseFloat(data.total_not_insured) || 0;
        const totalAmbulance = parseFloat(data.total_ambulance) || 0;
        const percentage = parseFloat(data.percentage) || 0;
        // MUSA Percentage mode (Settings > Insurance Billing), decided by
        // make_tot_invoice.php: there total_insured is the patient's share and
        // total_insured_gross the full price of the insured lines.
        const musaPercentageMode = data.musa_percentage_mode === true;
        const totalInsuredGross = parseFloat(data.total_insured_gross) || 0;
        // if (1 === 1) {
        // const tm = parseFloat(data.total_to_be_paid) || 0;
        // } else {
        const tm = parseFloat(data.tm) || 0;
        // }
        setText("not_insured", totalNotInsured.toFixed(2));
        setText("ambulance", totalAmbulance.toFixed(2));
        if (musaPercentageMode) {
          setText("total_insured", totalInsuredGross.toFixed(2));
        } else {
          setText("total_insured", totalInsured.toFixed(2));
        }

        if (insurance === "PRIVE" || insurance === "GBV") {
          const insuredSum = totalInsured + totalAmbulance + totalNotInsured;
          setText("insured", insuredSum.toFixed(2));
        } else {
          setText("insured", totalInsured.toFixed(2));
        }

        if (insurance === "PRIVE" || insurance === "GBV") {
          const tmSum = totalInsured + totalAmbulance + totalNotInsured;
          setText("tm", tmSum.toFixed(2));
        } else if (musaPercentageMode) {
          setText("tm", totalInsured.toFixed(2));
        } else {
          setText("tm", tm.toFixed(2));
        }

        const insuredAmbulance = totalInsured + totalAmbulance;
        setText("insured_ambulance", insuredAmbulance.toFixed(2));

        if (insurance === "PRIVE" || insurance === "GBV") {
          const assurance = totalInsured + totalAmbulance + totalNotInsured;
          setText("assurance", assurance.toFixed(2));
        } else if (musaPercentageMode) {
          // insurer's part = full price - patient's share
          const assurance = totalInsuredGross - totalInsured;

          setText("assurance", assurance.toFixed(2));
        } else {
          const assurance = totalInsured - tm;
          setText("assurance", assurance.toFixed(2));
        }

        // const toBePaid = insurance === "PRIVE" ? totalInsured + totalNotInsured + totalAmbulance : totalNotInsured + tm + totalAmbulance;
        if (insurance === "PRIVE" || insurance === "GBV") {
          toBePaid = totalInsured + totalNotInsured + totalAmbulance;
        } else if (insurance === "MUSA") {
          if (musaPercentageMode) {
            toBePaid = totalNotInsured + totalAmbulance + totalInsured;
          } else {
            toBePaid =
              totalNotInsured + percentage * totalInsured + totalAmbulance + tm;
          }
        } else {
          toBePaid = totalNotInsured + tm + totalAmbulance;
        }

        // alert(
        //   `Total to be paidsss: ${toBePaid.toFixed(
        //     2
        //   )} RWF ${cat} TM ${tm} `
        // );
        setText("to_be_paid", toBePaid.toFixed(2));
      } else {
        const msgEl = document.getElementById("responseMsg");
        if (msgEl) {
          msgEl.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
        }
      }
    } catch (error) {
      const msgEl = document.getElementById("responseMsg");
      if (msgEl) {
        msgEl.innerHTML = `<div class="alert alert-danger">Error: ${error.message}</div>`;
      }
    }
  }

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
        const response = await fetch(base_url + "../app/api/insert_receipt.php", {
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

  $("#orderConsultForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    let insu = $("#insu").val(); // Get value of service input
    let cat = $("#categorie").val(); // Get value of service input

    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_consults.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderConsultForm")[0].reset();
        loadConsultOrders(code, date, service, base_url);
        fetchOrders(code, date, insu, cat);
      },
      error: function () {
        // alert("Error submitting order!");
        console.error("Error submitting order!");
      },
    });
  });
  function loadConsultOrders(code, date, service) {
    if (!code || !date || !service) {
      console.error("loadConsultOrders called with invalid params:", {
        code,
        date,
        service,
      });
      return;
    }

    $.ajax({
      url: base_url + `../app/api/order_consults.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersConsultTable = $("#ordersConsultTable #consultation-data");
        ordersConsultTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response);
          } catch (e) {
            console.error("Invalid JSON received:", response);
            return;
          }
        }

        let grandTotal = 0; // initialize total

        response.forEach(function (consult) {
          let total = parseFloat(consult.tot) || 0;
          grandTotal += total; // add to grand total

          let formattedTotal = total.toFixed(2).replace(".", ",");

          ordersConsultTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-center">
            <span>
              <b class="text-dark">${consult.act}</b>
              (<span class="text-dark">${consult.quantity}</span> x 
              <span class="text-dark">${consult.unityp}</span> =
              <b class="text-dark">${formattedTotal} Frw</b>)
            </span>
            <button class="btn btn-sm btn-danger delete-consult"
              data-id="${consult.order_id}" 
              data-client="${code}" 
              data-date="${date}">
              X
            </button>
          </div>
        `);
        });

        // update TOTAL display
        $("#ordersConsultTable strong").text(
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`
        );

        // rebind delete buttons
        $(".delete-consult").click(function () {
          const consultId = $(this).data("id");
          const clientId = $(this).data("client");
          const consultDate = $(this).data("date");

          const deletePayload = {
            client_id: clientId,
            order_id: consultId,
            date: consultDate,
          };

          $.ajax({
            url: base_url + "../app/api/order_consults.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify(deletePayload),
            success: function (res) {
              try {
                const json = typeof res === "object" ? res : JSON.parse(res);
                if (json.status === "success") {
                  loadConsultOrders(clientId, consultDate, service);
                } else {
                  console.error("Failed to update:", json.message);
                }
              } catch (e) {
                console.error("Invalid JSON from server:", res);
              }
            },
            error: function (xhr, status, error) {
              console.error("Delete error:", xhr.responseText, status, error);
            },
          });
        });
      },
      error: function (xhr, status, error) {
        console.error(
          "Error loading consult orders:",
          xhr.responseText,
          status,
          error
        );
      },
    });
  }

  $("#orderConsumForm").submit(function (e) {
    e.preventDefault();

    let availableQty = Number($("#qttyConsumDetail").val());
    let enteredQty = Number($("#quantityConsum").val());
    let feedback = $("#qtyconsum-feedback");
    let submitBtn = $("#okConsult");

    if (availableQty <= 0) {
      feedback.html(`<div class="alert alert-danger">🚨 Stock Out!</div>`);
      submitBtn.prop("disabled", true);
      return false;
    } else if (enteredQty > availableQty) {
      feedback.html(
        `<div class="alert alert-warning">⚠ Only ${availableQty} available.</div>`
      );
      submitBtn.prop("disabled", true);
      return false;
    } else {
      feedback.html(
        `<div class="alert alert-success">✅ Stock Sufficient</div>`
      );
      submitBtn.prop("disabled", false);
    }

    const formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_consums.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        $("#orderConsumForm")[0].reset();
        $("#searchResultsConsumDetails").hide();
        feedback.empty();

        const code = $("input[name='client_id']").val();
        const date = $("input[name='date']").val();
        const service = $("#service").val();
        const insu = $("#insu").val();
        const cat = $("#categorie").val();

        loadConsumOrders(code, date, service);
        fetchOrders(code, date, insu, cat);
        fetchAndDisplayInvoiceData(code, date, insu, cat);
      },
      error: function () {
        feedback.html(
          `<div class="alert alert-danger">❌ Error submitting order!</div>`
        );
      },
    });
  });

  function loadExamOrders(code, date, service) {
    if (!code || !date || !service) {
      return;
    }

    $.ajax({
      url:
        base_url +
        `../app/api/order_exams.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersExamTable = $("#ordersExamTable #exam-data");
        ordersExamTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response);
          } catch (e) {
            console.error("Invalid JSON received:", response);
            return;
          }
        }

        let grandTotal = 0; // start total at 0

        response.forEach(function (exams) {
          let total = parseFloat(exams.tot) || 0;
          grandTotal += total;

          let formattedTotal = total.toFixed(2).replace(".", ",");

          // Determine the color class
          let interpretationClass = "";
          switch (exams.result_interpretation) {
            case "negative":
              interpretationClass = "text-success"; // green
              break;
            case "positive":
              interpretationClass = "text-danger"; // red
              break;
            default:
              interpretationClass = "text-primary"; // blue
          }

          ordersExamTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-center">
            <span>
              <b class="text-dark">${exams.act}</b>
              (<span class="text-dark">${exams.quantity}</span> x 
              <span class="text-dark">${exams.unityp}</span> =
              <b class="text-dark">${formattedTotal} Frw</b>)
              (<span class="${interpretationClass}">${exams.result_interpretation}</span>)
            </span>
            <button class="btn btn-sm btn-danger delete-exam"
              data-id="${exams.order_id}" 
              data-client="${code}" 
              data-date="${date}">
              X
            </button>
          </div>
        `);
        });

        // update TOTAL display
        $("#ordersExamTable strong").text(
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`
        );

        // rebind delete buttons
        $(".delete-exam").click(function () {
          const examId = $(this).data("id");
          const clientId = $(this).data("client");
          const examDate = $(this).data("date");

          const deletePayload = {
            client_id: clientId,
            order_id: examId,
            date: examDate,
          };

          $.ajax({
            url: base_url + "../app/api/order_exams.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify(deletePayload),
            success: function (res) {
              try {
                const json = typeof res === "object" ? res : JSON.parse(res);
                if (json.status === "success") {
                  loadExamOrders(clientId, examDate, service);
                } else {
                  console.error("Failed to update:", json.message);
                }
              } catch (e) {
                console.error("Invalid JSON from server:", res);
              }
            },
            error: function (xhr, status, error) {
              console.error("Delete error:", xhr.responseText, status, error);
            },
          });
        });
      },
      error: function (xhr, status, error) {
        console.error(
          "Error loading exam orders:",
          xhr.responseText,
          status,
          error
        );
      },
    });
  }

  $("#orderDrugForm").submit(function (e) {
    e.preventDefault();

    let code = $("#code").val();
    let date = $("#date").val();
    let service = $("#service").val();
    let insu = $("#insu").val();
    let cat = $("#categorie").val();

    const formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_drugs.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      beforeSend: function () {
        // Optional: show a loader
      },
      success: function (response) {
        $("#orderDrugForm")[0].reset();
        loadDrugOrders(code, date, service);
        fetchOrders(code, date, insu, cat);
      },
      error: function (xhr) {
        // alert("Error submitting order! " + xhr.responseText);
        console.error("Error submitting order!", xhr.responseText);
      },
    });
  });
  function loadDrugOrders(code, date, service) {
    if (!code || !date || !service) {
      console.warn("Missing parameters:", { code, date, service });
      return;
    }

    const url =
      base_url +
      `../app/api/order_drugs.php?client_id=${encodeURIComponent(
        code
      )}&date=${encodeURIComponent(date)}&service=${encodeURIComponent(
        service
      )}`;

    $.ajax({
      url: url,
      type: "GET",
      dataType: "json", // Expecting JSON response
      success: function (response) {
        const ordersDrugTable = $("#ordersDrugTable #medicines-data");
        ordersDrugTable.empty();

        if (!Array.isArray(response) || response.length === 0) {
          ordersDrugTable.append("<div>No drug orders found.</div>");
          $("#ordersDrugTable strong").text("TOTAL: 0.00 Frw"); // reset total
          return;
        }

        let grandTotal = 0;

        response.forEach(function (order) {
          if (!order.order_id) return;

          let total = parseFloat(order.tot) || 0;
          grandTotal += total;

          let formattedTotal = total.toFixed(2).replace(".", ",");

          ordersDrugTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-center">
            <span>
              <b class="text-dark">${order.description}</b>
              (<span class="text-dark">${order.quantity}</span> x 
              <span class="text-dark">${order.unityp}</span> =
              <b class="text-dark">${formattedTotal} Frw</b>)
              (<span class="text-danger">${order.posologie}</span> 
              [<span class="text-primary">${order.duration}</span>])
            </span>
            <button class="btn btn-sm btn-danger delete-drug"
              data-id="${order.order_id}" 
              data-client="${code}" 
              data-date="${date}">
              X
            </button>
          </div>
        `);
        });

        // update TOTAL
        $("#ordersDrugTable strong").text(
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`
        );

        // Attach delete handlers
        $(".delete-drug").click(function () {
          const drugId = $(this).data("id");
          const clientId = $(this).data("client");
          const drugDate = $(this).data("date");

          const deletePayload = {
            client_id: clientId,
            order_id: drugId,
            date: drugDate,
          };

          $.ajax({
            url: base_url + "../app/api/order_drugs.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify(deletePayload),
            success: function (res) {
              if (res.status === "success") {
                loadDrugOrders(clientId, drugDate, service);
              } else {
                console.log("Failed to delete drug order.");
              }
            },
            error: function (jqXHR, textStatus, errorThrown) {
              console.error("Delete error:", textStatus, errorThrown);
              console.log("Error deleting drug order!");
            },
          });
        });
      },
      error: function (jqXHR, textStatus, errorThrown) {
        console.error("Load error:", textStatus, errorThrown);
        console.error("Response text:", jqXHR.responseText);
        console.log("Error loading drug orders!");
      },
    });
  }

  $("#orderConsumForm").submit(function (e) {
    e.preventDefault();

    let availableQty = Number($("#availableQty").val()); // corrected ID
    let enteredQty = Number($("#quantityConsum").val());

    availableQty = isNaN(availableQty) ? 0 : availableQty;
    enteredQty = isNaN(enteredQty) ? 0 : enteredQty;

    let feedback = $("#qtyconsum-feedback");
    let submitBtn = $("#okConsult");

    if (availableQty <= 0) {
      feedback.html(`<div class="alert alert-danger">🚨 Stock Out!</div>`);
      submitBtn.prop("disabled", true);
      return false;
    } else if (enteredQty > availableQty) {
      feedback.html(
        `<div class="alert alert-warning">⚠ Only <strong>${availableQty}</strong> available.</div>`
      );
      submitBtn.prop("disabled", true);
      return false;
    } else {
      feedback.html(
        `<div class="alert alert-success">✅ Stock Sufficient</div>`
      );
      submitBtn.prop("disabled", false);
    }

    const formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_consums.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        $("#orderConsumForm")[0].reset();
        $("#searchResultsConsumDetails").hide(); // corrected element ID
        feedback.empty();

        const code = $("input[name='client_id']").val();
        const date = $("input[name='date']").val();
        const service = $("#service").val();
        const insu = $("#insu").val();
        const cat = $("#categorie").val();

        loadConsumOrders(code, date, service);
        fetchOrders(code, date, insu, cat);
        fetchAndDisplayInvoiceData(code, date, insu); // optional
      },
      error: function () {
        feedback.html(
          `<div class="alert alert-danger">❌ Error submitting order!</div>`
        );
      },
    });
  });
  function loadConsumOrders(code, date, service) {
    $.ajax({
      url:
        base_url +
        `../app/api/order_consums.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersConsumTable = $("#ordersConsumTable #consumable-data");
        ordersConsumTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response);
          } catch (e) {
            console.error("Invalid JSON:", response);
            return;
          }
        }

        if (response.length === 0) {
          ordersConsumTable.append("<div>No consumable orders found.</div>");
          $("#ordersConsumTable strong").text("TOTAL: 0.00 Frw"); // reset total
          return;
        }

        let grandTotal = 0;

        response.forEach(function (consum) {
          let total = parseFloat(consum.tot) || 0;
          grandTotal += total;

          let formattedTotal = total.toFixed(2).replace(".", ",");

          ordersConsumTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-center">
            <span>
              <b class="text-dark">${consum.name_consommable}</b>
              (<span class="text-dark mx-1">${consum.quantity}</span> x
              <span class="text-dark">${consum.unityp}</span> =
              <b class="text-dark">${formattedTotal} Frw</b>)
            </span>
            <button class="btn btn-sm btn-danger delete-consum"
              data-id="${consum.order_id}" 
              data-client="${code}" 
              data-date="${date}">
              X
            </button>
          </div>
        `);
        });

        // update TOTAL
        $("#ordersConsumTable strong").text(
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`
        );

        // delete buttons
        $(".delete-consum").click(function () {
          const orderId = $(this).data("id");
          const clientId = $(this).data("client");
          const orderDate = $(this).data("date");

          if (!orderId || !clientId || !orderDate) return;

          const deletePayload = {
            order_id: orderId,
            client_id: clientId,
            date: orderDate,
          };

          $.ajax({
            url: base_url + "../app/api/order_consums.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify(deletePayload),
            success: function (res) {
              if (res.status === "success") {
                loadConsumOrders(clientId, orderDate, service);
              }
            },
            error: function () {
              console.log("Error deleting consumable order!");
            },
          });
        });
      },
      error: function () {
        console.log("Error loading orders!");
      },
    });
  }

  $("#orderActForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    let insu = $("#insu").val(); // Get value of service input
    let cat = $("#categorie").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_act_medicals.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderActForm")[0].reset();
        loadActsOrders(code, date, service);
        fetchOrders(code, date, insu, cat);
        fetchAndDisplayInvoiceData(code, date, insu, cat);
      },
      error: function () {
        // alert("Error submitting order!");
        console.error("Error submitting order!");
      },
    });
  });
  function loadActsOrders(code, date, service) {
    $.ajax({
      url:
        base_url +`../app/api/order_act_medicals.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersActMedicalTable = $(
          "#ordersActMedicalTable #act-medical-data"
        );
        ordersActMedicalTable.empty();

        if (response && Array.isArray(response)) {
          let grandTotal = 0;

          response.forEach(function (act_med) {
            let total = parseFloat(act_med.tot) || 0;
            grandTotal += total;

            let formattedTotal = total.toFixed(2).replace(".", ",");

            ordersActMedicalTable.append(`
            <div class="border-bottom d-flex justify-content-between align-items-center">
              <span>
                <b class="text-dark">${act_med.act}</b>
                (<span class="text-dark mx-1">${act_med.quantity}</span> x
                <span class="text-dark">${act_med.unityp}</span> =
                <b class="text-dark">${formattedTotal} Frw</b>)
              </span>
              <button class="btn btn-sm btn-danger delete-act"
                data-id="${act_med.order_id}"
                data-client="${code}"
                data-date="${date}">
                X
              </button>
            </div>
          `);
          });

          // update TOTAL
          $("#ordersActMedicalTable strong").text(
            `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`
          );

          // Handle delete button clicks
          $(".delete-act").click(function () {
            const orderId = $(this).data("id");
            const clientId = $(this).data("client");
            const orderDate = $(this).data("date");

            if (!orderId || !clientId || !orderDate) return;

            const deletePayload = {
              order_id: orderId,
              client_id: clientId,
              date: orderDate,
            };

            $.ajax({
              url: base_url + "../app/api/order_act_medicals.php",
              type: "PUT",
              contentType: "application/json",
              data: JSON.stringify(deletePayload),
              success: function (res) {
                if (res.status === "success") {
                  loadActsOrders(clientId, orderDate, service);
                }
              },
              error: function (xhr, status, error) {
                console.error(
                  "Error deleting order:",
                  xhr.responseText,
                  status,
                  error
                );
                console.log("Error deleting order!");
              },
            });
          });
        } else {
          $("#ordersActMedicalTable strong").text("TOTAL: 0.00 Frw"); // reset if no data
          console.log("Invalid data received for orders.");
        }
      },
      error: function (xhr, status, error) {
        console.error("Error loading orders:", xhr.responseText, status, error);
        console.log("Error loading orders!");
      },
    });
  }

  $("#orderHospForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    let insu = $("#insu").val(); // Get value of service input
    let cat = $("#categorie").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_hospitalized.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderHospForm")[0].reset();
        loadHospOrders(code, date, service);
        fetchOrders(code, date, insu, cat);
      },
      error: function () {
        // alert("Error submitting order!");
        console.error("Error submitting order!");
      },
    });
  });
  function loadHospOrders(code, date, service) {
    if (!code || !date || !service) {
      console.error("Missing parameters:", { code, date, service });
      return;
    }

    $.ajax({
      url:
        base_url +`../app/api/order_hospitalized.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersHospTable = $("#ordersHospTable #hosp-data");
        ordersHospTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response);
          } catch (e) {
            ordersHospTable.append(
              "<div class='text-danger'>Failed to load data</div>"
            );
            return;
          }
        }

        if (response.length === 0) {
          ordersHospTable.append("<div>No hospitalized orders found.</div>");
        }

        let grandTotal = 0;

        response.forEach(function (hosp) {
          if (!hosp.order_id) return;

          let total = parseFloat(hosp.tot) || 0;
          grandTotal += total;

          let formattedTotal = total.toFixed(2).replace(".", ",");

          ordersHospTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-center">
            <span>
              <b class="text-dark">${hosp.act}</b>
              (<span class="text-dark mx-1">${hosp.quantity}</span> X
              <span class="text-dark">${hosp.unityp}</span> =
              <b class="text-dark">${formattedTotal} Frw</b>)
            </span>
            <button class="btn btn-sm btn-danger delete-hosp"
              data-id="${hosp.order_id}"
              data-client="${code}"
              data-date="${date}">
              X
            </button>
          </div>
        `);
        });

        // 🔥 Update total
        $("#ordersHospTable strong").text(
          "TOTAL: " + grandTotal.toLocaleString("fr-FR") + " Frw"
        );

        // Handle delete as before
        $(".delete-hosp").click(function () {
          const orderId = $(this).data("id");
          const clientId = $(this).data("client");
          const orderDate = $(this).data("date");

          const deletePayload = {
            order_id: orderId,
            client_id: clientId,
            date: orderDate,
          };

          $.ajax({
            url: base_url + "../app/api/order_hospitalized.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify(deletePayload),
            success: function (res) {
              if (res.status === "success") {
                loadHospOrders(clientId, orderDate, service); // Reload after delete
              }
            },
            error: function () {
              console.log("Error deleting order!");
            },
          });
        });
      },
      error: function () {
        console.log("Error loading orders!");
      },
    });
  }

  // Ambulance order form submission
  $("#orderAmbForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    let insu = $("#insu").val(); // Get value of service input
    let cat = $("#categorie").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_ambulance.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderAmbForm")[0].reset();
        loadAmbOrders(code, date, service);
        fetchOrders(code, date, insu, cat);
        fetchAndDisplayInvoiceData(code, date, insu, cat);
      },
      error: function () {
        // alert("Error submitting order Amb!");
        console.error("Error submitting order Amb!");
      },
    });
  });
  function loadAmbOrders(code, date, service) {
    $.ajax({
      url:
        base_url +`../app/api/order_ambulance.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersAmbTable = $("#ordersAmbTable #amb-data");
        ordersAmbTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response);
          } catch (e) {
            ordersAmbTable.append(
              "<div class='text-danger'>Failed to load ambulance data</div>"
            );
            return;
          }
        }

        if (response.length === 0) {
          ordersAmbTable.append("<div>No ambulance orders found.</div>");
        }

        let grandTotal = 0;

        response.forEach(function (amb) {
          let total = parseFloat(amb.tot) || 0;
          grandTotal += total;

          let formattedTotal = total.toFixed(2).replace(".", ",");

          ordersAmbTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-center">
            <span>
              <b class="text-dark">${amb.act}</b>
              (<span class="text-dark mx-1">${amb.quantity}</span> X
              <span class="text-dark">${amb.unityp}</span> =
              <b class="text-dark">${formattedTotal} Frw</b>)
            </span>
            <button class="btn btn-sm btn-danger delete-amb"
              data-id="${amb.order_id}" 
              data-client="${code}" 
              data-date="${date}">
              X
            </button>
          </div>
        `);
        });

        // 🔥 Update TOTAL inside <strong>
        $("#ordersAmbTable strong").text(
          "TOTAL: " + grandTotal.toLocaleString("fr-FR") + " Frw"
        );

        // Handle delete
        $(".delete-amb").click(function () {
          const orderId = $(this).data("id");
          const clientId = $(this).data("client");
          const orderDate = $(this).data("date");

          const deletePayload = {
            order_id: orderId,
            client_id: clientId,
            date: orderDate,
          };

          $.ajax({
            url: base_url + "../app/api/order_ambulance.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify(deletePayload),
            success: function (res) {
              if (res.status === "success") {
                loadAmbOrders(clientId, orderDate, service); // reload after delete
              }
            },
            error: function () {
              console.error("Error deleting ambulance order!");
            },
          });
        });
      },
      error: function () {
        console.error("Error loading ambulance orders!");
      },
    });
  }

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
      url: base_url + "../app/api/order_ambulance.php",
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
                base_url + "../app/api/insert_receipt.php",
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
                  `../app/api/make_receipt.php?client_id=${client_id}&date=${receipt_date}&insu=${insu}&cat=${cat}`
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
                    base_url + "../app/api/insert_tm_other_insurance.php",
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

      const response = await fetch(base_url + "../app/api/toggle_tm.php", {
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
      base_url + `../app/api/check_tm_status.php?${params.toString()}`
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
