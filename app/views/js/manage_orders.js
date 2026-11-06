/* When saving a line fails the server says why in its JSON (message / error). Show it, so a failure on another
   computer (for example a strict MySQL server) is not silent and can be reported precisely. */
function orderErrorDetail(xhr) {
  var d = "";
  try {
    var j = JSON.parse(xhr.responseText);
    d = [j.message, j.error].filter(Boolean).join(": ");
  } catch (e) {
    d = xhr && xhr.status ? "unreadable answer from the server (HTTP " + xhr.status + ")" : "server not reached";
  }
  return d ? " (" + d.slice(0, 200) + ")" : "";
}
function orderFailed(what, xhr) {
  alert("The " + what + " could not be saved." + orderErrorDetail(xhr));
}

$(document).ready(function () {
  // $(document).ready(function () {
  var code = $("#code").val(); // Retrieve client ID from hidden input
  var date = $("#date").val(); // Retrieve date from hidden input
  var service = $("#service").val(); // Retrieve service from hidden input
  var insu = $("#insu").val(); // Retrieve insu from hidden input
  // var percentage = $("#percentage").val(); // Retrieve percentage from hidden input

  // Load orders when the page loads
  loadConsultOrders(code, date, service);
  loadRapidTestOrders(code, date, service);
  loadExamOrders(code, date, service);
  loadDrugOrders(code, date, service);
  loadConsumOrders(code, date, service);
  loadActsOrders(code, date, service);
  loadHospOrders(code, date, service);
  loadAmbOrders(code, date, service);
  loadDiagOrders(code, date, service);
  loadSecDiagOrders(code, date, service);
  loadReferOrders(code, date, service);
  loadVitals(code, date, service);
  // ✅ Try to fetch orders on page load
  try {
    fetchOrders(code, date, insu);
  } catch (err) {
    console.error("Error fetching initial orders:", err);
  }

  // });

  async function fetchOrders(code, date, insu) {
    try {
      const response = await fetch(
        base_url +
          `../app/api/make_receipt.php?client_id=${code}&date=${date}&insu=${insu}`,
      );

      const result = await response.json(); // parse once!

      const tableBody = document.querySelector("#orders-body");
      const totalElement = document.querySelector("#total-amount");
      const insuredElement = document.querySelector("#total-insured");
      const notinsuredElement = document.querySelector("#total-not-insured");
      const tmElement = document.querySelector("#tm-amount");
      const tmAmbulanceElement = document.querySelector("#tm-ambulance-amount");
      const totDueElement = document.querySelector("#tot-due-amount");

      tableBody.innerHTML = "";

      // Display insured orders
      if (Array.isArray(result.orders_insured)) {
        result.orders_insured.forEach((order) => {
          const itemRow = document.createElement("tr");
          itemRow.innerHTML = `<td colspan="2">${order.item_name}</td>`;
          tableBody.appendChild(itemRow);

          const detailRow = document.createElement("tr");
          detailRow.innerHTML = `
            <td>${order.quantity} x ${Number(order.unityp).toFixed(0)}</td>
            <td class="text-end">${Number(order.line_total_insured).toFixed(
              0,
            )} RWF</td>
          `;
          tableBody.appendChild(detailRow);
        });
      }

      // Display not insured orders
      if (Array.isArray(result.orders_not_insured)) {
        result.orders_not_insured.forEach((order) => {
          const itemRow = document.createElement("tr");
          itemRow.innerHTML = `<td colspan="2">${order.item_name}</td>`;
          tableBody.appendChild(itemRow);

          const detailRow = document.createElement("tr");
          detailRow.innerHTML = `
            <td>${order.quantity} x ${Number(order.unityp).toFixed(0)}</td>
            <td class="text-end">${Number(order.line_total_not_insured).toFixed(
              0,
            )} RWF</td>
          `;
          tableBody.appendChild(detailRow);
        });
      }

      // Display ambulance orders
      if (Array.isArray(result.orders_ambulance)) {
        result.orders_ambulance.forEach((order) => {
          const itemRow = document.createElement("tr");
          itemRow.innerHTML = `<td colspan="2">${order.item_name}</td>`;
          tableBody.appendChild(itemRow);

          const detailRow = document.createElement("tr");
          detailRow.innerHTML = `
            <td>${order.quantity} x ${Number(order.unityp).toFixed(0)}</td>
            <td class="text-end">${Number(order.line_total_ambulance).toFixed(
              0,
            )} RWF</td>
          `;
          tableBody.appendChild(detailRow);
        });
      }

      // Extract totals safely
      const totalInsured = Number(result.total_insured) || 0;
      const totalNotInsured = Number(result.total_not_insured) || 0;
      const tm = totalInsured * 0.15 || 0;
      const tmAmbulance = Number(result.total_ambulance) || 0;

      const totalAmount = totalInsured + totalNotInsured;
      const totalDue = tm + totalNotInsured + tmAmbulance;

      // Display values
      totalElement.textContent = `${totalAmount.toFixed(0)} RWF`;
      insuredElement.textContent = `${totalInsured.toFixed(0)} RWF`;
      notinsuredElement.textContent = `${totalNotInsured.toFixed(0)} RWF`;
      tmElement.textContent = `${tm.toFixed(0)} RWF`;
      tmAmbulanceElement.textContent = `${tmAmbulance.toFixed(0)} RWF`;
      totDueElement.textContent = `${totalDue.toFixed(0)} RWF`;
    } catch (error) {
      console.error("Error fetching updated orders after receipt:", error);
      // console.log("Une erreur est survenue lors du chargement des données.");
    }
  }

  $("#orderConsultForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    let insu = $("#insu").val(); // Get value of service input

    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_consults.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderConsultForm")[0].reset();
        loadConsultOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function (xhr) {
        console.log("Error submitting consult order!");
        orderFailed("consult order", xhr);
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
      url:
        base_url +
        `../app/api/order_consults.php?client_id=${code}&date=${date}&service=${service}`,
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
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`,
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
          error,
        );
      },
    });
  }

  $("#orderDrugForm").submit(function (e) {
    e.preventDefault(); // Prevent the default form submission

    // Get values from form fields
    const client_id = $("#code").val();
    const date = $("#date").val();
    const service = $("#service").val();
    const item = $("#drug_id").val(); // Use the correct field for item
    const insu = $("#insu").val();
    const submitBtn = $("#okConsult");

    submitBtn.prop("disabled", true); // Prevent double submission

    // Validate required fields
    if (!client_id || !date || !service || !item) {
      $("#drugOrderMessage")
        .text("Missing required information.")
        .removeClass("text-success")
        .addClass("text-danger");
      submitBtn.prop("disabled", false);
      return; // Exit if validation fails
    }

    // Step 1: Check if diagnostic exists
    $.ajax({
      url: base_url + "../app/api/check_diagnostic.php",
      type: "POST",
      contentType: "application/json",
      dataType: "json",
      data: JSON.stringify({ client_id, date }),
      success: function (resp) {
        console.log("Diagnostic check response:", resp);

        if (resp.exists === true) {
          // Step 2: Prepare form data and submit drug order
          const formObj = {};
          $("#orderDrugForm")
            .serializeArray()
            .forEach(function (field) {
              formObj[field.name] = field.value; // Convert form data to object
            });

          $.ajax({
            url: base_url + "../app/api/order_drugs.php",
            type: "POST",
            contentType: "application/json",
            dataType: "json",
            data: JSON.stringify(formObj),
            success: function (response) {
              console.log("Drug order submitted:", response);

              if (response.status === "success") {
                $("#drugOrderMessage")
                  .text("Drug order submitted successfully.")
                  .removeClass("text-danger")
                  .addClass("text-success");
                $("#orderDrugForm")[0].reset(); // Reset the form after submission
                loadDrugOrders(client_id, date, service);
                fetchOrders(client_id, date, insu);
              } else {
                $("#drugOrderMessage")
                  .text(response.message || "Failed to submit drug order.")
                  .removeClass("text-success")
                  .addClass("text-danger");
              }
            },
            error: function (xhr, textStatus, errorThrown) {
              console.error(
                "Drug order failed:",
                xhr.status,
                textStatus,
                errorThrown,
              );
              console.error("Server Response:", xhr.responseText);
              // Say why, so a failure on another computer can be reported precisely
              let detail = "";
              try {
                const j = JSON.parse(xhr.responseText);
                detail = [j.message, j.error].filter(Boolean).join(": ");
              } catch (e) {
                detail = xhr.status ? "unreadable answer from the server (HTTP " + xhr.status + ")" : "server not reached";
              }
              $("#drugOrderMessage")
                .text("Failed to submit drug order." + (detail ? " (" + detail.slice(0, 200) + ")" : ""))
                .removeClass("text-success")
                .addClass("text-danger");
            },
            complete: function () {
              submitBtn.prop("disabled", false); // Re-enable submit button after request completes
            },
          });
        } else {
          // Diagnostic is missing for the client
          console.warn("Diagnostic missing for client:", client_id, "on", date);
          $("#drugOrderMessage")
            .text("Diagnostic required before inserting medication.")
            .removeClass("text-success")
            .addClass("text-danger");
          submitBtn.prop("disabled", false);
        }
      },
      error: function (xhr) {
        console.error(
          "Error checking diagnostic:",
          xhr.status,
          xhr.responseText,
        );
        $("#drugOrderMessage")
          .text("Error checking diagnostic.")
          .removeClass("text-success")
          .addClass("text-danger");
        submitBtn.prop("disabled", false);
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
        code,
      )}&date=${encodeURIComponent(date)}&service=${encodeURIComponent(
        service,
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
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`,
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

    let availableQty = parseInt($("#qttyConsum").val() || 0);
    let enteredQty = parseInt($("#quantityConsum").val() || 0);
    let feedback = $("#qtyconsum-feedback");
    let submitBtn = $("#okConsult");

    if (availableQty <= 0) {
      feedback.html(`<div class="alert alert-danger">🚨 Stock Out!</div>`);
      submitBtn.prop("disabled", true);
      return false;
    } else if (enteredQty > availableQty) {
      feedback.html(
        `<div class="alert alert-warning">⚠ Only <strong>${availableQty}</strong> left.</div>`,
      );
      submitBtn.prop("disabled", true);
      return false;
    } else {
      feedback.html(
        `<div class="alert alert-success">✅ Stock Sufficient</div>`,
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
        $("#searchResultsConsum").hide();
        $("#qtyconsum-feedback").empty();
        loadConsumOrders(
          $("#code").val(),
          $("#date").val(),
          $("#service").val(),
        );
        fetchOrders($("#code").val(), $("#date").val(), $("#insu").val());
      },
      error: function (xhr) {
        feedback.html(
          `<div class="alert alert-danger">❌ Error submitting consumable order!${orderErrorDetail(xhr)}</div>`,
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
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`,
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

  $("#orderExamForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    let insu = $("#insu").val(); // Get value of service input

    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    // alert(formData);

    $.ajax({
      url: base_url + "../app/api/order_exams.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        const msgBox = $("#exam-message");

        // Reset message styles
        msgBox.removeClass().addClass("mt-2");

        console.log(response);

        // ❌ Duplicate / exists
        if (response.status === "exists") {
          msgBox.addClass("alert alert-danger").text(response.message);
          return;
        }

        // ❌ General error
        if (response.status === "error") {
          msgBox
            .addClass("alert alert-danger")
            .text(response.message || "Something went wrong");
          return;
        }

        // ✅ Success
        msgBox
          .removeClass()
          .addClass("alert alert-success")
          .text(response.message || "Exam added successfully")
          .stop(true, true)
          .show()
          .delay(2000)
          .fadeOut();

        $("#orderExamForm")[0].reset();

        setTimeout(() => {
          loadExamOrders(code, date, service);
          loadRapidTestOrders(code, date, service);
          fetchOrders(code, date, insu);
        }, 500);
      },

      error: function (xhr, status, error) {
        const msgBox = $("#exam-message");

        console.error("❌ AJAX ERROR:");
        console.error("Status:", status);
        console.error("Error:", error);
        console.error("Response:", xhr.responseText);

        msgBox
          .removeClass()
          .addClass("alert alert-danger mt-2")
          .text("Server error: " + xhr.responseText);
      },
    });
  });

  $("#orderRapidExamForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    let insu = $("#insu").val(); // Get value of service input

    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    // alert(formData);
    console.log(formData);

    $.ajax({
      url: base_url + "../app/api/lab_results/rapid_test_api.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        $("#orderRapidExamForm")[0].reset();
        loadExamOrders(code, date, service);
        loadRapidTestOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function (xhr) {
        console.log("Error submitting rapid test!");
        orderFailed("rapid test", xhr);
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
        const ordersExamTable = $("#exam-data");
        ordersExamTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response);
          } catch (e) {
            console.error("Invalid JSON received:", response);
            return;
          }
        }

        let grandTotal = 0;

        response.forEach(function (exams) {
          let total = parseFloat(exams.tot) || 0;
          grandTotal += total;
          let formattedTotal = total.toFixed(2).replace(".", ",");

          let interpretationClass = "";
          switch (exams.result_interpretation) {
            case "negative":
              interpretationClass = "text-success";
              break;
            case "positive":
              interpretationClass = "text-danger";
              break;
            default:
              interpretationClass = "text-primary";
          }

          // Extra input only for act_id = 347
          let extraInput = "";
          if (exams.item === "347") {
            extraInput = `
            <div class="mt-2">
              <select class="form-select form-select-sm rapid-result-select" aria-label="Rapid result select"
                      style="max-width: 200px;"
                      data-order="${exams.order_id}" 
                      data-client="${code}" 
                      data-date="${date}">
                <option value=""> Select Rapid Result</option>
                <option value="1" class="text-danger"> Positive</option>
                <option value="3" class="text-success"> Negative</option>
              </select>
            </div>
          `;
          }
          // alert(exams.act + " - " + exams.item + " - " + exams.result_interpretation);

          ordersExamTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-start py-2">
            <div>
              <b class="text-dark">${exams.act}</b>
              (<span class="text-dark">${exams.quantity}</span> x 
              <span class="text-dark">${exams.unityp}</span> =
              <b class="text-dark">${formattedTotal} Frw</b>)
              (<span class="${interpretationClass}">${exams.result_interpretation}</span>)
              ${extraInput}
            </div>
            <button class="btn btn-sm btn-danger delete-exam mt-1"
              data-id="${exams.order_id}" 
              data-client="${code}" 
              data-date="${date}">
              X
            </button>
          </div>
        `);
        });

        $("#ordersExamTable strong").text(
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`,
        );

        // Delete exam logic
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

        // Rapid result select logic
        $(".rapid-result-select").change(function () {
          const result = $(this).val();
          const orderId = $(this).data("order");
          const clientId = $(this).data("client");
          const examDate = $(this).data("date");

          if (!result) return;

          const updatePayload = {
            order_id: orderId,
            client_id: clientId,
            date: examDate,
            result: result,
          };

          $.ajax({
            url: base_url + "../app/api/update_rapid_result.php", // You'll create this
            type: "POST",
            contentType: "application/json",
            data: JSON.stringify(updatePayload),
            success: function (res) {
              try {
                const json = typeof res === "object" ? res : JSON.parse(res);
                if (json.status === "success") {
                  // alert("Rapid result saved.");
                  loadExamOrders(clientId, examDate, service);
                } else {
                  // alert("Failed to save result: " + json.message);
                }
              } catch (e) {
                console.error("Invalid response:", res);
              }
            },
            error: function (xhr, status, error) {
              console.error(
                "Error saving rapid result:",
                xhr.responseText,
                status,
                error,
              );
            },
          });
        });
      },
      error: function (xhr, status, error) {
        console.error(
          "Error loading exam orders:",
          xhr.responseText,
          status,
          error,
        );
      },
    });
  }
  function loadRapidTestOrders(code, date, service) {
    if (!code || !date || !service) return;

    $.ajax({
      url:
        base_url +
        `../app/api/lab_results/get_rapid_tests.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersRapidTable = $("#rapid-data");
        ordersRapidTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response);
          } catch (e) {
            console.error("Invalid JSON:", response);
            return;
          }
        }

        let grandTotal = 0;

        response.forEach(function (test) {
          let total = parseFloat(test.tot) || 0;
          grandTotal += total;
          let formattedTotal = total.toFixed(2).replace(".", ",");

          let resultDisplay = test.result_interpretation || "Pending";
          let resultClass = "text-muted";

          if (test.pos_neg_result === "1") {
            resultClass = "text-danger";
          } else if (test.pos_neg_result === "3") {
            resultClass = "text-success";
          } else if (test.pos_neg_result === "2") {
            resultClass = "text-warning";
          }

          ordersRapidTable.append(`
            <div class="border-bottom d-flex justify-content-between align-items-start py-2">
              <div>
                <b class="text-dark">${test.act}</b>
                (<span class="text-dark">${test.quantity}</span> x 
                <span class="text-dark">${test.unityp}</span> =
                <b class="text-dark">${formattedTotal} Frw</b>)
                <br>
                <span class="${resultClass}">Result: ${resultDisplay}</span>
              </div>
              <button class="btn btn-sm btn-danger delete-rapid-test"
                data-id="${test.order_id}" 
                data-client="${code}" 
                data-date="${date}"
                data-exam="${test.item}">
                X
              </button>
            </div>
          `);
        });

        $("#ordersExamTable strong").text(
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`,
        );

        $(".delete-rapid-test").click(function () {
          const orderId = $(this).data("id");
          const clientId = $(this).data("client");
          const testDate = $(this).data("date");
          const examId = $(this).data("exam");

          const deletePayload = {
            action: "delete",
            client_id: clientId,
            exam_id: examId,
            date: testDate,
          };

          $.ajax({
            url: base_url + "../app/api/lab_results/rapid_test_api.php",
            type: "POST",
            contentType: "application/json",
            data: JSON.stringify(deletePayload),
            success: function (res) {
              if (res.status === "success") {
                loadRapidTestOrders(clientId, testDate, service);
                loadExamOrders(code, date, service);
                fetchOrders(clientId, testDate, $("#insu").val());
              }
            },
            error: function () {
              console.log("Error deleting rapid test!");
            },
          });
        });
      },
      error: function () {
        console.log("Error loading rapid tests!");
      },
    });
  }

  $("#orderActForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    let insu = $("#insu").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_act_medicals.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderActForm")[0].reset();
        loadActsOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function (xhr) {
        console.log("Error submitting act order!");
        orderFailed("act order", xhr);
      },
    });
  });

  function loadActsOrders(code, date, service) {
    $.ajax({
      url:
        base_url +
        `../app/api/order_act_medicals.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersActMedicalTable = $(
          "#ordersActMedicalTable #act-medical-data",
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
            `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`,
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
                  error,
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
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_hospitalized.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderHospForm")[0].reset();
        loadHospOrders(code, date, service);
        fetchOrders(code, date, insu);
        if (response && response.id_hosp && typeof window.hzIpdAfterHospitalisation === "function") {
          window.hzIpdAfterHospitalisation(response, code, date, service);
        }
      },
      error: function (xhr) {
        console.log("Error submitting hospitalized order!");
        orderFailed("hospitalized order", xhr);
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
        base_url +
        `../app/api/order_hospitalized.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersHospTable = $("#ordersHospTable #hosp-data");
        ordersHospTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response);
          } catch (e) {
            ordersHospTable.append(
              "<div class='text-danger'>Failed to load data</div>",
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
          "TOTAL: " + grandTotal.toLocaleString("fr-FR") + " Frw",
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

  $("#orderAmbForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    let insu = $("#insu").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_ambulance.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        $("#orderAmbForm")[0].reset();
        loadAmbOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function (xhr) {
        console.log("Error submitting ambulance order!");
        orderFailed("ambulance order", xhr);
      },
    });
  });

  function loadAmbOrders(code, date, service) {
    $.ajax({
      url:
        base_url +
        `../app/api/order_ambulance.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersAmbTable = $("#ordersAmbTable #amb-data");
        ordersAmbTable.empty();

        response.forEach(function (amb) {
          let formattedTotal = parseFloat(amb.tot).toFixed(2).replace(".", ",");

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
      },
      error: function () {
        console.log("Error loading ambulance orders!");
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
        } else {
          console.log("Failed to delete order: " + res.message);
        }
      },
      error: function (xhr, status, error) {
        // console.error("AJAX Error – Deleting Ambulance Order");
        // console.error("XHR Response:", xhr.responseText);
        // console.error("Status:", status);
        // console.error("Error:", error);
        console.log("Error deleting ambulance order!");
      },
    });
  });

  $("#orderDiagForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_diagnostic.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderDiagForm")[0].reset();
        loadDiagOrders(code, date, service);
      },
      error: function (xhr) {
        console.log("Error submitting diagnostic order!");
        orderFailed("diagnostic order", xhr);
      },
    });
  });

  function loadDiagOrders(code, date, service) {
    if (!code || !date || !service) {
      console.error("loadDiagOrders called with invalid params:", {
        code,
        date,
        service,
      });
      return;
    }

    const encodedUrl =
      base_url +
      `../app/api/order_diagnostic.php?client_id=${encodeURIComponent(
        code,
      )}&date=${encodeURIComponent(date)}&service=${encodeURIComponent(
        service,
      )}`;

    $.ajax({
      url:
        base_url +
        `../app/api/order_diagnostic.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersDiagTable = $("#ordersDiagTable #diag-data");
        ordersDiagTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response);
          } catch (e) {
            console.error("Invalid JSON received:", response);
            return;
          }
        }

        response.forEach(function (diag) {
          let formattedTotal = parseFloat(diag.tot)
            .toFixed(2)
            .replace(".", ",");

          ordersDiagTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-center">
            <span><b class="text-dark">${diag.english}</b></span>
            <button class="btn btn-sm btn-danger delete-diag"
              data-id="${diag.id}" 
              data-client="${code}" 
              data-date="${date}">X</button>
          </div>
        `);
        });

        $(".delete-diag").click(function () {
          const diagId = $(this).data("id");
          const clientId = $(this).data("client");
          const diagDate = $(this).data("date");

          $.ajax({
            url: base_url + "../app/api/order_diagnostic.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify({
              client_id: clientId,
              diag_id: diagId,
              date: diagDate,
            }),
            success: function (res) {
              try {
                const json = typeof res === "object" ? res : JSON.parse(res);
                if (json.status === "success") {
                  loadDiagOrders(clientId, diagDate, service);
                } else {
                  console.error("Failed to update:", json.message);
                }
              } catch (e) {
                console.error("Invalid JSON from server:", res);
              }
            },
            error: function (xhr, status, error) {
              console.error("Update error:", xhr.responseText, status, error);
            },
          });
        });
      },
      error: function (xhr, status, error) {
        console.error("Load error:", xhr.responseText, status, error);
      },
    });
  }

  $("#orderSecondDiagForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_seconddiagnostic.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderSecondDiagForm")[0].reset();
        loadSecDiagOrders(code, date, service);
      },
      error: function (xhr) {
        console.log("Error submitting secondary diagnostic order!");
        orderFailed("secondary diagnostic order", xhr);
      },
    });
  });
  function loadSecDiagOrders(code, date, service) {
    if (!code || !date || !service) {
      return;
    }

    const encodedUrl =
      base_url +
      `../app/api/order_seconddiagnostic.php?client_id=${encodeURIComponent(
        code,
      )}&date=${encodeURIComponent(date)}`;

    $.ajax({
      url: encodedUrl,
      type: "GET",
      success: function (response) {
        const ordersSecDiagTable = $("#ordersSecDiagTable #secdiag-data");
        ordersSecDiagTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response);
          } catch (e) {
            console.log("Server returned invalid data.");
            return;
          }
        }

        if (!Array.isArray(response) || response.length === 0) {
          ordersSecDiagTable.append(
            `<div class="text-muted">No data available</div>`,
          );
          return;
        }

        response.forEach(function (second) {
          let formattedTotal = parseFloat(second.tot || 0)
            .toFixed(2)
            .replace(".", ",");

          ordersSecDiagTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-center">
            <span><b class="text-dark">${second.diagnostic}</b></span>
            <button class="btn btn-sm btn-danger delete-secdiag"
              data-id="${second.id}" 
              data-client="${code}" 
              data-date="${date}">X</button>
          </div>
        `);
        });

        $(".delete-secdiag").click(function () {
          const diagId = $(this).data("id");
          const clientId = $(this).data("client");
          const diagDate = $(this).data("date");

          $.ajax({
            url: base_url + "../app/api/order_seconddiagnostic.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify({
              client_id: clientId,
              diag_id: diagId,
              date: diagDate,
            }),
            success: function (res) {
              try {
                const json = typeof res === "object" ? res : JSON.parse(res);
                if (json.status === "success") {
                  loadSecDiagOrders(clientId, diagDate, service);
                } else {
                  console.log("Failed to update: " + json.message);
                }
              } catch (e) {
                console.log("Unexpected server response");
              }
            },
            error: function (xhr, status, error) {
              console.log("Error during update: " + xhr.responseText);
            },
          });
        });
      },
      error: function (xhr, status, error) {
        console.log(
          "Error loading secondary diagnostic orders: " + xhr.responseText,
        );
      },
    });
  }

  // referee
  $("#orderreferForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "../app/api/order_reference.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderreferForm")[0].reset();
        loadReferOrders(code, date, service);
      },
      error: function (xhr) {
        console.log("Error submitting reference order!");
        orderFailed("reference order", xhr);
      },
    });
  });

  function loadReferOrders(code, date, service) {
    if (!code || !date || !service) return;

    const encodedUrl =
      base_url +
      `../app/api/order_reference.php?client_id=${encodeURIComponent(
        code,
      )}&date=${encodeURIComponent(date)}&service=${encodeURIComponent(
        service,
      )}`;

    $.ajax({
      url:
        base_url +
        `../app/api/order_reference.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersReferTable = $("#ordersreferTable #refer-data");
        ordersReferTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response);
          } catch (e) {
            return;
          }
        }

        response.forEach(function (refer) {
          const hospitalName = refer.hospital || "";
          const reasonName = refer.reason || "";

          ordersReferTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-center">
            <span><b class="text-dark">${hospitalName} - ${reasonName}</b></span>
            <button class="btn btn-sm btn-danger delete-refer"
              data-id="${refer.id}"
              data-client="${code}"
              data-date="${date}"
              data-service="${service}">
              X
          </button>
          </div>
        `);
        });

        $(".delete-refer").click(function () {
          const referId = $(this).data("id");
          const clientId = $(this).data("client");
          const date = $(this).data("date");
          const service = $(this).data("service");

          $.ajax({
            url: base_url + "../app/api/order_reference.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify({
              client_id: clientId,
              id: referId,
              date: date,
              service: service,
            }),
            success: function (res) {
              try {
                const json = typeof res === "object" ? res : JSON.parse(res);
                if (json.status === "success") {
                  loadReferOrders(clientId, date, service);
                }
              } catch (e) {}
            },
            error: function () {},
          });
        });
      },
      error: function () {},
    });
  }

  // End referee

  // ADDED: live clinical condition badges for the OPD "Vital Sign" tab.
  // Same pattern/thresholds as vitals/triage-consult.php's vitals/js/triage.js, so the two
  // vitals-entry screens in the app give the clinician a consistent, at-a-glance read.

  // Shows/hides a small colored badge next to a vital's label. Pass text=null to hide it.
  function setConditionBadge($badge, text, colorClass) {
    if (!$badge || !$badge.length) return;
    if (text === null || text === undefined) {
      $badge.addClass("d-none").text("");
      return;
    }
    $badge
      .removeClass("bg-success bg-warning bg-danger bg-info")
      .addClass("modern-badge text-white " + colorClass)
      .removeClass("d-none")
      .text(text);
  }

  function bmiCategoryFor(bmi) {
    if (isNaN(bmi)) return null;
    if (bmi < 18.5) return ["Underweight", "bg-info"];
    if (bmi < 25) return ["Normal", "bg-success"];
    if (bmi < 30) return ["Overweight", "bg-warning"];
    return ["Obese", "bg-danger"];
  }

  function painCategoryFor(pain) {
    if (isNaN(pain)) return null;
    if (pain <= 3) return ["Mild", "bg-success"];
    if (pain <= 6) return ["Moderate", "bg-warning"];
    return ["Severe", "bg-danger"];
  }

  function tempCategoryFor(temp) {
    if (isNaN(temp)) return null;
    if (temp < 35.0) return ["Hypothermia", "bg-info"];
    if (temp < 36.1) return ["Low", "bg-info"];
    if (temp <= 37.2) return ["Normal", "bg-success"];
    if (temp <= 38.0) return ["Elevated", "bg-warning"];
    return ["Fever", "bg-danger"];
  }

  function oxygenCategoryFor(spo2) {
    if (isNaN(spo2)) return null;
    if (spo2 < 90) return ["Severe Hypoxemia", "bg-danger"];
    if (spo2 < 95) return ["Low", "bg-warning"];
    return ["Normal", "bg-success"];
  }

  function heartRateCategoryFor(hr) {
    if (isNaN(hr)) return null;
    if (hr < 60) return ["Bradycardia", "bg-info"];
    if (hr <= 100) return ["Normal", "bg-success"];
    return ["Tachycardia", "bg-danger"];
  }

  function respirationCategoryFor(rr) {
    if (isNaN(rr)) return null;
    if (rr < 12) return ["Low", "bg-info"];
    if (rr <= 20) return ["Normal", "bg-success"];
    return ["High", "bg-danger"];
  }

  // Judges systolic + diastolic TOGETHER (AHA-style adult categories), not independently.
  function bpCategoryFor(systolic, diastolic) {
    const hasSys = !isNaN(systolic);
    const hasDia = !isNaN(diastolic);
    if (!hasSys && !hasDia) return null;
    const sys = hasSys ? systolic : -Infinity;
    const dia = hasDia ? diastolic : -Infinity;
    const sysLow = hasSys ? systolic : Infinity;
    const diaLow = hasDia ? diastolic : Infinity;
    if (sys > 180 || dia > 120) return ["Hypertensive Crisis", "bg-danger"];
    if (sys >= 140 || dia >= 90) return ["High (Stage 2)", "bg-danger"];
    if (sys >= 130 || dia >= 80) return ["High (Stage 1)", "bg-warning"];
    if (sysLow < 90 || diaLow < 60) return ["Low", "bg-info"];
    if (sys >= 120) return ["Elevated", "bg-warning"];
    return ["Normal", "bg-success"];
  }

  // Age-aware (WHO): child thresholds differ from adult. Age is read from the hidden
  // #global-patient-age field added to opd/sections/patient.php. If age is unavailable,
  // falls back to adult thresholds. NOTE: verify against facility protocol before relying
  // on this clinically — MUAC cutoffs can vary by guideline/program.
  function muacCategoryFor(muac, ageYears) {
    if (isNaN(muac)) return null;
    const isChild = typeof ageYears === "number" && !isNaN(ageYears) && ageYears < 5;
    if (isChild) {
      if (muac < 11.5) return ["Severe Malnutrition", "bg-danger"];
      if (muac < 12.5) return ["Moderate Malnutrition", "bg-warning"];
      return ["Normal", "bg-success"];
    }
    if (muac < 21) return ["Severe Undernutrition", "bg-danger"];
    if (muac < 23) return ["Moderate Undernutrition", "bg-warning"];
    return ["Normal", "bg-success"];
  }

  // Wires an input's live value to a category function and its badge span.
  function bindConditionBadge(inputSelector, badgeSelector, categoryFn) {
    const $input = $(inputSelector);
    const $badge = $(badgeSelector);
    if (!$input.length || !$badge.length) return;
    $input.on("input", function () {
      const value = parseFloat($(this).val());
      const result = categoryFn(value);
      setConditionBadge($badge, result ? result[0] : null, result ? result[1] : null);
    });
  }

  bindConditionBadge("#vital-muac", "#vital-muac-category", function (value) {
    const age = parseFloat($("#global-patient-age").val());
    return muacCategoryFor(value, age);
  });
  bindConditionBadge("#vital-pain", "#vital-pain-category", painCategoryFor);
  bindConditionBadge("#vital-temp", "#vital-temp-category", tempCategoryFor);
  bindConditionBadge("#vital-oxygen", "#vital-oxygen-category", oxygenCategoryFor);
  bindConditionBadge("#vital-heart", "#vital-heart-category", heartRateCategoryFor);
  bindConditionBadge("#vital-resp", "#vital-resp-category", respirationCategoryFor);

  // Systolic + diastolic are judged together, so both badges update from a single shared handler.
  $("#vital-systolic, #vital-diastolic").on("input", function () {
    const systolic = parseFloat($("#vital-systolic").val());
    const diastolic = parseFloat($("#vital-diastolic").val());
    const result = bpCategoryFor(systolic, diastolic);
    setConditionBadge($("#vital-systolic-category"), result ? result[0] : null, result ? result[1] : null);
    setConditionBadge($("#vital-diastolic-category"), result ? result[0] : null, result ? result[1] : null);
  });

  // Vital ranges
  const vitalRanges = {
    1: [5, 80], // BMI
    2: [30, 300], // Height
    3: [1, 500], // Weight
    27: [5, 60], // MUAC
    28: [0, 10], // Pain
    29: [25, 45], // Temperature
    20: [50, 100], // Oxygen
    11: [50, 250], // Systolic
    12: [30, 150], // Diastolic
    30: [30, 200], // Heart Rate
    5: [0, 100], // SpO2
  };

  // Map IDs to human-readable names
  function getVitalName(vitalId) {
    const names = {
      1: "BMI",
      2: "Height (cm)",
      3: "Weight (kg)",
      27: "MUAC (cm)",
      28: "Pain Score",
      29: "Temperature (°C)",
      20: "Oxygen (%)",
      11: "Systolic (mmHg)",
      12: "Diastolic (mmHg)",
      30: "Heart Rate",
      5: "SpO2 (%)",
    };
    return names[vitalId] || "Unknown";
  }

  // Save a single vital
  function saveVital(vitalId, value, patientId) {
    $.ajax({
      url: base_url + "../app/api/opd/save_input_vitals.php",
      type: "POST",
      data: {
        patient_id: patientId,
        vital_id: vitalId,
        value: value,
        date: $("input[name='date']").val(),
        service: $("input[name='service']").val(),
        user_id: $("input[name='user_id']").val(),
      },
      success: function (res) {
        $("#vital-status").text(
          res.message || `Saved ${getVitalName(vitalId)}: ${value}`,
        );
      },
    });
  }

  // Handle input changes
  // $(document).on("blur", ".vital-input", function () {
  //   const patientId = $("#vital-patient-id").val();
  //   if (!patientId) return;

  //   const vitalId = $(this).data("vital-id");
  //   const valueStr = $(this).val();
  //   if (!valueStr) return;

  //   let value = parseFloat(valueStr);

  //   // Validate
  //   if (vitalRanges[vitalId]) {
  //     const [min, max] = vitalRanges[vitalId];
  //     if (value < min || value > max) {
  //       $(this).addClass("is-invalid");
  //       $("#vital-status").text(`Value out of range: ${min} - ${max}`);
  //       return;
  //     } else {
  //       $(this).removeClass("is-invalid");
  //     }
  //   }

  //   // Save
  //   saveVital(vitalId, value, patientId);

  //   // BMI update
  //   if (vitalId === 2 || vitalId === 3) calculateBMI();
  // });
  $("#save-vitals-btn").on("click", function () {
    const patientId = $("#vital-patient-id").val();
    if (!patientId) return;

    $(".vital-input").removeClass("is-invalid");
    $("#vital-status").text("");

    const REQUIRED_VITALS = [2, 3, 27, 28, 29, 20, 11, 12, 30, 5];
    let vitalsData = [];
    let hasError = false;

    REQUIRED_VITALS.forEach((vitalId) => {
      const input = $(`.vital-input[data-vital-id="${vitalId}"]`);
      const valueStr = input.val();

      if (valueStr === "" || valueStr === null) {
        input.addClass("is-invalid");
        hasError = true;
        return;
      }

      const value = parseFloat(valueStr);
      if (isNaN(value)) {
        input.addClass("is-invalid");
        hasError = true;
        return;
      }

      if (vitalRanges[vitalId]) {
        const [min, max] = vitalRanges[vitalId];
        if (value < min || value > max) {
          input.addClass("is-invalid");
          hasError = true;
          return;
        }
      }

      vitalsData.push({ vital_id: vitalId, value });
    });

    if (hasError) {
      $("#vital-status").text("Please correct highlighted fields.");
      return;
    }

    // BMI auto
    const height = parseFloat($("#vital-height").val());
    const weight = parseFloat($("#vital-weight").val());

    if (height && weight) {
      const bmi = (weight / Math.pow(height / 100, 2)).toFixed(1);
      $("#vital-bmi").val(bmi);
      vitalsData.push({ vital_id: 1, value: bmi });
    }

    saveAllVitals(vitalsData, patientId);
  });

  //
  function saveAllVitals(vitals, patientId) {
    $.ajax({
      url: base_url + "../app/api/opd/save_input_vitals.php",
      type: "POST",
      contentType: "application/json", // 🔥 REQUIRED
      dataType: "json",
      data: JSON.stringify({
        patient_id: patientId,
        vitals: vitals,
        date: $("input[name='date']").val(),
        service: $("input[name='service']").val(),
      }),
      success: function (res) {
        if (res.status === "success") {
          $("#vital-status")
            .text(res.message)
            .removeClass("text-danger")
            .addClass("text-success");
          resetVitalsForm();
        } else {
          $("#vital-status")
            .text(res.message)
            .removeClass("text-success")
            .addClass("text-danger");
        }
      },
      error: function () {
        $("#vital-status")
          .text("Server error saving vitals")
          .addClass("text-danger");
      },
    });
  }
  // reset vitals form
  function resetVitalsForm() {
    // Clear all inputs
    $(".vital-input").val("").removeClass("is-invalid");

    // Clear BMI
    $("#vital-bmi").val("");

    // ADDED: hide all live condition badges along with the values they described.
    [
      "#vital-bmi-category",
      "#vital-muac-category",
      "#vital-pain-category",
      "#vital-temp-category",
      "#vital-oxygen-category",
      "#vital-systolic-category",
      "#vital-diastolic-category",
      "#vital-heart-category",
      "#vital-resp-category",
    ].forEach((sel) => setConditionBadge($(sel), null));

    // Clear status text after a short delay (optional)
    setTimeout(() => {
      $("#vital-status").text("");
    }, 2000);
  }

  // Calculate BMI
  function calculateBMI() {
    const height = parseFloat($("#vital-height").val());
    const weight = parseFloat($("#vital-weight").val());

    if (!height || !weight) {
      $("#vital-bmi").val("");
      // ADDED: no height/weight yet, so no BMI condition to show.
      setConditionBadge($("#vital-bmi-category"), null);
      return null;
    }

    const bmi = (weight / Math.pow(height / 100, 2)).toFixed(1);
    $("#vital-bmi").val(bmi);
    // ADDED: live BMI condition badge, same thresholds as vitals/triage-consult.php.
    const result = bmiCategoryFor(parseFloat(bmi));
    setConditionBadge($("#vital-bmi-category"), result ? result[0] : null, result ? result[1] : null);
    return bmi;
  }

  // Recalculate whenever height or weight changes
  $("#vital-height, #vital-weight").on("input", calculateBMI);

  // Load latest vitals for input fields and fill modal for all readings
  $(document).ready(function () {
    const patientId = $("#vital-patient-id").val();
    if (!patientId) return;

    // 1. Set date picker to today
    const today = new Date().toISOString().split("T")[0];
    $("#vitals-filter-date").val(today);

    // 2. Load vitals function using the working endpoint
    function loadVitals(patientId, date) {
      if (!patientId || !date) return;

      const service = $("input[name='service']").val();

      console.log("Loading vitals with:");
      console.log("Patient:", patientId);
      console.log("Date:", date);
      console.log("Service:", service);

      $("#all-vitals-body").empty();
      $("#vitals-loading").removeClass("d-none");

      $.ajax({
        url: base_url + "../app/api/opd/get_input_vitals.php",
        type: "GET",
        data: {
          patient_id: patientId,
          date: date,
          service: service,
          page: 1,
          limit: 50,
        },
        dataType: "json",
        success: function (res) {
          $("#vitals-loading").addClass("d-none");

          if (!res || res.status !== "success" || !res.data.length) {
            $("#edit-vitals-btn").hide();
            $(".vital-input")
              .val("")
              .removeClass("is-valid is-invalid")
              .prop("readonly", false);
            // ADDED: no vitals for this date, so no condition to show yet.
            $("#vital-bmi").val("");
            [
              "#vital-bmi-category",
              "#vital-muac-category",
              "#vital-pain-category",
              "#vital-temp-category",
              "#vital-oxygen-category",
              "#vital-systolic-category",
              "#vital-diastolic-category",
              "#vital-heart-category",
              "#vital-resp-category",
            ].forEach((sel) => setConditionBadge($(sel), null));
            return;
          }

          // 👇 SHOW button if vitals exist
          $("#edit-vitals-btn").show();

          const latest = {};

          for (let i = 0; i < res.data.length; i++) {
            const v = res.data[i];
            if (!latest[v.vital_id]) {
              latest[v.vital_id] = v.value;
            }
          }

          Object.keys(latest).forEach((vitalId) => {
            const input = $(`[data-vital-id="${vitalId}"]`);
            if (!input.length) return;

            const rawValue = latest[vitalId];
            const value = isNaN(rawValue) ? rawValue : parseFloat(rawValue);

            input
              .val(value)
              .prop("readonly", true)
              .removeClass("is-valid is-invalid");

            if (vitalRanges[vitalId]) {
              const [min, max] = vitalRanges[vitalId];
              if (value < min || value > max) {
                input.addClass("is-invalid");
              } else {
                input.addClass("is-valid");
              }
            }
          });

          $("#vital-height, #vital-weight").trigger("input");
          // ADDED: fire the same "input" event on the other vitals so their live condition
          // badges compute immediately from the prefilled/saved values (mirrors the fix used
          // on vitals/triage-consult.php — .val() alone does not trigger jQuery input handlers).
          $(
            "#vital-pain, #vital-temp, #vital-oxygen, #vital-heart, #vital-resp, #vital-muac, #vital-systolic, #vital-diastolic",
          ).trigger("input");

          renderVitalsTable(res.data);
        },
      });
    }

    // render vitals modal
    function renderVitalsTable(data) {
      const tbody = $("#all-vitals-body").empty();
      const table = tbody.closest("table");
      const thead = table.find("thead").empty();

      if (!data || !data.length) {
        tbody.append("<tr><td colspan='10'>No vitals recorded</td></tr>");
        return;
      }

      const grouped = {};
      const times = [];

      data.forEach((v) => {
        if (!grouped[v.vital_id]) grouped[v.vital_id] = {};
        const t = v.created_at.substring(11, 16);
        grouped[v.vital_id][t] = v.value;
        if (!times.includes(t)) times.push(t);
      });

      times.sort();

      // Build header
      let header = "<tr><th>Vital</th>";
      times.forEach((t) => (header += `<th>${t}</th>`));
      header += "</tr>";
      thead.append(header);

      // Build rows
      Object.keys(grouped).forEach((vitalId) => {
        let row = `<tr><td><strong>${getVitalName(vitalId)}</strong></td>`;
        times.forEach((t) => {
          const value = grouped[vitalId][t] ?? "-";
          let cellClass = "";

          // Highlight abnormal values
          if (value !== "-" && vitalRanges[vitalId]) {
            const [min, max] = vitalRanges[vitalId];
            if (value < min || value > max) {
              cellClass = "table-danger"; // red background for abnormal
            }
          }

          row += `<td class="${cellClass}">${value}</td>`;
        });
        row += "</tr>";
        tbody.append(row);
      });
    }

    // 3. Load vitals on page load
    loadVitals(patientId, $("#vitals-filter-date").val());

    // 4. Filter button
    $("#filter-vitals-btn").click(function () {
      const date = $("#vitals-filter-date").val();
      loadVitals(patientId, date);
      $("#vitalsModalLabel").text(`All Vitals for ${date}`);
    });

    // 5. Modal open button
    $("#view-vitals-btn").click(function () {
      const date = $("#vitals-filter-date").val();
      loadVitals(patientId, date);
      $("#vitalsModalLabel").text(`All Vitals for ${date}`);
      new bootstrap.Modal(document.getElementById("vitalsModal")).show();
    });
    $(document).on("click", "#edit-vitals-btn", function () {
      const patientId = $("#vital-patient-id").val();
      const service = $("input[name='service']").val();
      const date = $("input[name='date']").val();

      console.log("Redirecting with:");
      console.log("Patient:", patientId);
      console.log("Service:", service);
      console.log("Date:", date);

      if (!patientId || !service || !date) {
        console.log("Missing redirect parameters");
        return;
      }

      window.location.href =
        base_url + `../vitals/triage-consult.php?service=${service}`;
      // `../vitals/triage-consult.php?service=${service}&client_id=${patientId}&date=${date}`;
    });
  });

  // Your existing loadVitals function stays the same
  function loadVitals(patientId) {
    if (!patientId) return;

    const date = $("input[name='date']").val(); // uses the datepicker value
    const service = $("input[name='service']").val();

    $.ajax({
      url: base_url + "../app/api/opd/get_vitals.php",
      type: "GET",
      data: { patient_id: patientId, date: date, service: service },
      dataType: "json",
      success: function (res) {
        if (!res || res.status !== "success") return;

        // Fill latest values in input fields
        const latestVitals = {};
        res.data.forEach((v) => {
          latestVitals[v.vital_id] = v.value;
        });
        Object.keys(latestVitals).forEach((vitalId) => {
          const input = $(`.vital-input[data-vital-id="${vitalId}"]`);
          if (input.length) input.val(latestVitals[vitalId]);
        });

        calculateBMI();

        // Fill modal with all readings
        const tbody = $("#all-vitals-body").empty();
        res.data.forEach((v) => {
          tbody.append(`
          <tr>
            <td>${getVitalName(v.vital_id)}</td>
            <td>${v.value}</td>
            <td>${v.created_at || v.date}</td>
          </tr>
        `);
        });
      },
    });
    // When closing the modal, reset everything
    $("#vitalsModal").on("hidden.bs.modal", function () {
      // Remove any leftover backdrops
      $(".modal-backdrop").remove();
    });

    //   // Clear table and loading spinner
    //   $("#all-vitals-body").empty();
    //   $("#vitals-loading").addClass("d-none");

    //   // Optionally reset input fields
    //   $(".vital-input").val("").removeClass("is-invalid");
    // });
  }

  // ✅ Payer button click handler
  $("#payer-btn").on("click", async function () {
    const button = this;

    // If already successful, just print
    if (button.classList.contains("btn-success")) {
      document.getElementById("receipt-iframe").contentWindow.print();
      return;
    }

    const client_id = $('input[name="client_id"]').val();
    const receipt_date = $('input[name="date"]').val();
    const insu = $('select[name="insu"]').val() || "0";

    button.disabled = true;
    button.innerHTML = "<span>Processing...</span>";

    try {
      const response = await fetch(base_url + "../app/api/insert_receipt.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          client_id: client_id,
          receipt_date: receipt_date,
          all: 1,
        }),
      });

      const data = await response.json();

      if (data.status === "success") {
        // ✅ Fetch orders again after receipt is created
        try {
          await fetchOrders(client_id, receipt_date, insu);
        } catch (fetchErr) {
          console.error(
            "Error fetching updated orders after receipt:",
            fetchErr,
          );
        }

        button.classList.remove("btn-primary");
        button.classList.add("btn-success");
        button.innerHTML = "<span>PRINT</span>";
        button.disabled = false;

        $("#receipt-iframe").css("border", "2px solid green");
      } else {
        console.log("Error: " + data.message);
        button.innerHTML = "<span>PAYER</span>";
        button.disabled = false;
      }
    } catch (err) {
      console.error("Failed to insert receipt:", err);
      console.log("Failed to insert receipt");
      button.innerHTML = "<span>PAYER</span>";
      button.disabled = false;
    }
  });
});
