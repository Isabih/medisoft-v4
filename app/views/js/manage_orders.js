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
  loadRapidTestOrders(code, date, service);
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
          `app/api/make_receipt.php?client_id=${code}&date=${date}&insu=${insu}`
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
              0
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
              0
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
              0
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
      url: base_url + "app/api/order_consults.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderConsultForm")[0].reset();
        loadConsultOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function () {
        console.log("Error submitting order!");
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
        `app/api/order_consults.php?client_id=${code}&date=${date}&service=${service}`,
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
            url: base_url + "app/api/order_consults.php",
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
      url: base_url + "app/api/check_diagnostic.php",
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
            url: base_url + "app/api/order_drugs.php",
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
                errorThrown
              );
              console.error("Server Response:", xhr.responseText);
              $("#drugOrderMessage")
                .text("Failed to submit drug order.")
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
          xhr.responseText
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
      `app/api/order_drugs.php?client_id=${encodeURIComponent(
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
            url: base_url + "app/api/order_drugs.php",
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
        `<div class="alert alert-warning">⚠ Only <strong>${availableQty}</strong> left.</div>`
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
      url: base_url + "app/api/order_consums.php",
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
          $("#service").val()
        );
        fetchOrders($("#code").val(), $("#date").val(), $("#insu").val());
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
        `app/api/order_consums.php?client_id=${code}&date=${date}&service=${service}`,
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
            url: base_url + "app/api/order_consums.php",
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

    // alert(formData);

    $.ajax({
      url: base_url + "app/api/order_exams.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderExamForm")[0].reset();
        alert(response.message);
        loadExamOrders(code, date, service);
        loadRapidTestOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function () {
        console.log("Error submitting order!");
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
      url: base_url + "app/api/lab_results/rapid_test_api.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        $("#orderRapidExamForm")[0].reset();
        loadExamOrders(code, date, service);
        loadRapidTestOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function () {
        console.log("Error submitting rapid test!");
      },
    });
  });

  function loadRapidTestOrders(code, date, service) {
    if (!code || !date || !service) return;

    $.ajax({
      url: base_url + `app/api/lab_results/get_rapid_tests.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersRapidTable = $("#ordersRapidTestTable #rapid-test-data");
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

          let resultDisplay = test.rapid_result || "<span class='text-muted'>Pending</span>";
          let resultClass = "text-primary";
          if (test.rapid_result) {
            if (test.rapid_result.toLowerCase().includes("positive")) {
              resultClass = "text-danger";
            } else if (test.rapid_result.toLowerCase().includes("negative")) {
              resultClass = "text-success";
            }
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

        $("#ordersRapidTestTable strong").text(
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`
        );

        // Delete rapid test
        $(".delete-rapid-test").click(function () {
          const orderId = $(this).data("id");
          const clientId = $(this).data("client");
          const testDate = $(this).data("date");
          const examId = $(this).data("exam");

          const deletePayload = {
            action: "delete",
            client_id: clientId,
            exam_id: examId,
            date: testDate
          };

          $.ajax({
            url: base_url + "app/api/lab_results/rapid_test_api.php",
            type: "POST",
            contentType: "application/json",
            data: JSON.stringify(deletePayload),
            success: function (res) {
              if (res.status === "success") {
                loadRapidTestOrders(clientId, testDate, service);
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
  function loadExamOrders(code, date, service) {
    if (!code || !date || !service) {
      return;
    }

    $.ajax({
      url:
        base_url +
        `app/api/order_exams.php?client_id=${code}&date=${date}&service=${service}`,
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
              <select class="form-select form-select-sm" aria-label="Rapid result select"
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
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`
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
            url: base_url + "app/api/order_exams.php",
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
            url: base_url + "app/api/update_rapid_result.php", // You'll create this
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
                error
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
          error
        );
      },
    });
  }
  function loadRapidTestOrders(code, date, service) {
    if (!code || !date || !service) return;

    $.ajax({
      url:
        base_url +
        `app/api/lab_results/get_rapid_tests.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersRapidTable = $("#ordersExamTable #exam-data");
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
          `TOTAL: ${grandTotal.toFixed(2).replace(".", ",")} Frw`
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
            url: base_url + "app/api/lab_results/rapid_test_api.php",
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
      url: base_url + "app/api/order_act_medicals.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderActForm")[0].reset();
        loadActsOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function () {
        console.log("Error submitting order!");
      },
    });
  });

  function loadActsOrders(code, date, service) {
    $.ajax({
      url:
        base_url +
        `app/api/order_act_medicals.php?client_id=${code}&date=${date}&service=${service}`,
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
              url: base_url + "app/api/order_act_medicals.php",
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
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: base_url + "app/api/order_hospitalized.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderHospForm")[0].reset();
        loadHospOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function () {
        console.log("Error submitting order!");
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
        `app/api/order_hospitalized.php?client_id=${code}&date=${date}&service=${service}`,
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
            url: base_url + "app/api/order_hospitalized.php",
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
      url: base_url + "app/api/order_ambulance.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        $("#orderAmbForm")[0].reset();
        loadAmbOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function () {
        console.log("Error submitting order!");
      },
    });
  });

  function loadAmbOrders(code, date, service) {
    $.ajax({
      url:
        base_url +
        `app/api/order_ambulance.php?client_id=${code}&date=${date}&service=${service}`,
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
      url: base_url + "app/api/order_ambulance.php",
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
      url: base_url + "app/api/order_diagnostic.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderDiagForm")[0].reset();
        loadDiagOrders(code, date, service);
      },
      error: function () {
        console.log("Error submitting order!");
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
      `app/api/order_diagnostic.php?client_id=${encodeURIComponent(
        code
      )}&date=${encodeURIComponent(date)}&service=${encodeURIComponent(
        service
      )}`;

    $.ajax({
      url:
        base_url +
        `app/api/order_diagnostic.php?client_id=${code}&date=${date}&service=${service}`,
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
            url: base_url + "app/api/order_diagnostic.php",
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
      url: base_url + "app/api/order_seconddiagnostic.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderSecondDiagForm")[0].reset();
        loadSecDiagOrders(code, date, service);
      },
      error: function () {
        console.log("Error submitting order!");
      },
    });
  });
  function loadSecDiagOrders(code, date, service) {
    if (!code || !date || !service) {
      return;
    }

    const encodedUrl =
      base_url +
      `app/api/order_seconddiagnostic.php?client_id=${encodeURIComponent(
        code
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
            `<div class="text-muted">No data available</div>`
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
            url: base_url + "app/api/order_seconddiagnostic.php",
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
          "Error loading secondary diagnostic orders: " + xhr.responseText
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
      url: base_url + "app/api/order_reference.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // console.log(response.message);
        $("#orderreferForm")[0].reset();
        loadReferOrders(code, date, service);
      },
      error: function () {
        console.log("Error submitting order!");
      },
    });
  });

  function loadReferOrders(code, date, service) {
    if (!code || !date || !service) return;

    const encodedUrl =
      base_url +
      `app/api/order_reference.php?client_id=${encodeURIComponent(
        code
      )}&date=${encodeURIComponent(date)}&service=${encodeURIComponent(
        service
      )}`;

    $.ajax({
      url:
        base_url +
        `app/api/order_reference.php?client_id=${code}&date=${date}&service=${service}`,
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
          let formattedTotal = parseFloat(refer.tot)
            .toFixed(2)
            .replace(".", ",");

          ordersReferTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-center">
            <span><b class="text-dark">${refer.ref}</b></span>
            <button class="btn btn-sm btn-danger delete-refer"
              data-id="${refer.id}" 
              data-client="${code}" 
              data-date="${date}">X</button>
          </div>
        `);
        });

        $(".delete-refer").click(function () {
          const referId = $(this).data("id");
          const clientId = $(this).data("client");
          const referDate = $(this).data("date");

          $.ajax({
            url: base_url + "app/api/order_reference.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify({
              client_id: clientId,
              id: referId,
              date: referDate,
            }),
            success: function (res) {
              try {
                const json = typeof res === "object" ? res : JSON.parse(res);
                if (json.status === "success") {
                  loadReferOrders(clientId, referDate, service);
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
  // vitals
  // Load existing vitals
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
    };
    return names[vitalId] || "Unknown";
  }

  // Save a single vital
  function saveVital(vitalId, value, patientId) {
    $.ajax({
      url: base_url + "app/api/opd/save_input_vitals.php",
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
          res.message || `Saved ${getVitalName(vitalId)}: ${value}`
        );
      },
    });
  }

  // Handle input changes
  $(document).on("blur", ".vital-input", function () {
    const patientId = $("#vital-patient-id").val();
    if (!patientId) return;

    const vitalId = $(this).data("vital-id");
    const valueStr = $(this).val();
    if (!valueStr) return;

    let value = parseFloat(valueStr);

    // Validate
    if (vitalRanges[vitalId]) {
      const [min, max] = vitalRanges[vitalId];
      if (value < min || value > max) {
        $(this).addClass("is-invalid");
        $("#vital-status").text(`Value out of range: ${min} - ${max}`);
        return;
      } else {
        $(this).removeClass("is-invalid");
      }
    }

    // Save
    saveVital(vitalId, value, patientId);

    // BMI update
    if (vitalId === 2 || vitalId === 3) calculateBMI();
  });

  // Calculate BMI
  function calculateBMI() {
    const height = parseFloat($("#vital-height").val()) || 0;
    const weight = parseFloat($("#vital-weight").val()) || 0;
    const bmi =
      height && weight ? (weight / (height / 100) ** 2).toFixed(1) : 0;
    $("#vital-bmi").val(bmi);

    if (bmi > 0) {
      saveVital(1, bmi, $("#vital-patient-id").val());
    }
  }

  // Load latest vitals for input fields and fill modal for all readings
  function loadVitals(patientId) {
    if (!patientId) return;

    const date = $("input[name='date']").val();
    const service = $("input[name='service']").val();

    $.ajax({
      url: base_url + "app/api/opd/get_vitals.php",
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
  }

  // Show modal
  // new bootstrap.Modal(document.getElementById("vitalsModal")).show();
  const vitalsModal = new bootstrap.Modal(
    document.getElementById("vitalsModal")
  );
  $("#view-vitals-btn").click(function () {
    const patientId = $("#vital-patient-id").val();
    const date = $("input[name='date']").val(); // selected date
    const service = $("input[name='service']").val();

    if (!patientId) return;

    // Update modal title with date
    $("#vitalsModalLabel").text(`All Vitals for ${date}`);

    $.ajax({
      url: base_url + "app/api/opd/get_input_vitals.php",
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
        const table = $("#all-vitals-body").closest("table");
        const tbody = $("#all-vitals-body").empty();
        const thead = table.find("thead").empty();

        if (!res || res.status !== "success" || !res.data.length) {
          tbody.append("<tr><td colspan='10'>No vitals recorded</td></tr>");
          return;
        }

        const grouped = {};
        const times = [];

        res.data.forEach((v) => {
          if (!grouped[v.vital_id]) grouped[v.vital_id] = {};
          const t = v.created_at.substring(11, 16); // HH:mm
          grouped[v.vital_id][t] = v.value;
          if (!times.includes(t)) times.push(t);
        });

        times.sort();

        let header = "<tr><th>Vital</th>";
        times.forEach((t) => (header += `<th>${t}</th>`));
        header += "</tr>";
        thead.append(header);

        Object.keys(grouped).forEach((vitalId) => {
          let row = `<tr><td><strong>${getVitalName(vitalId)}</strong></td>`;
          times.forEach(
            (t) => (row += `<td>${grouped[vitalId][t] ?? "-"}</td>`)
          );
          row += "</tr>";
          tbody.append(row);
        });
      },
    });
  });

  // Initial load
  $(document).ready(function () {
    const patientId = $("#vital-patient-id").val();
    loadVitals(patientId);
  });

  // End referee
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
    };
    return names[vitalId] || "Unknown";
  }

  // Save a single vital
  function saveVital(vitalId, value, patientId) {
    $.ajax({
      url: base_url + "app/api/opd/save_input_vitals.php",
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
          res.message || `Saved ${getVitalName(vitalId)}: ${value}`
        );
      },
    });
  }

  // Handle input changes
  $(document).on("blur", ".vital-input", function () {
    const patientId = $("#vital-patient-id").val();
    if (!patientId) return;

    const vitalId = $(this).data("vital-id");
    const valueStr = $(this).val();
    if (!valueStr) return;

    let value = parseFloat(valueStr);

    // Validate
    if (vitalRanges[vitalId]) {
      const [min, max] = vitalRanges[vitalId];
      if (value < min || value > max) {
        $(this).addClass("is-invalid");
        $("#vital-status").text(`Value out of range: ${min} - ${max}`);
        return;
      } else {
        $(this).removeClass("is-invalid");
      }
    }

    // Save
    saveVital(vitalId, value, patientId);

    // BMI update
    if (vitalId === 2 || vitalId === 3) calculateBMI();
  });

  // Calculate BMI
  function calculateBMI() {
    const height = parseFloat($("#vital-height").val()) || 0;
    const weight = parseFloat($("#vital-weight").val()) || 0;
    const bmi =
      height && weight ? (weight / (height / 100) ** 2).toFixed(1) : 0;
    $("#vital-bmi").val(bmi);

    if (bmi > 0) {
      saveVital(1, bmi, $("#vital-patient-id").val());
    }
  }

  // Load latest vitals for input fields and fill modal for all readings
  function loadVitals(patientId) {
    if (!patientId) return;

    const date = $("input[name='date']").val();
    const service = $("input[name='service']").val();

    $.ajax({
      url: base_url + "app/api/opd/get_vitals.php",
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
  }

  // Show modal
  // new bootstrap.Modal(document.getElementById("vitalsModal")).show();
  const vitalsModal = new bootstrap.Modal(
    document.getElementById("vitalsModal")
  );
  $("#view-vitals-btn").click(function () {
    const patientId = $("#vital-patient-id").val();
    const date = $("input[name='date']").val(); // selected date
    const service = $("input[name='service']").val();

    if (!patientId) return;

    // Update modal title with date
    $("#vitalsModalLabel").text(`All Vitals for ${date}`);

    $.ajax({
      url: base_url + "app/api/opd/get_input_vitals.php",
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
        const table = $("#all-vitals-body").closest("table");
        const tbody = $("#all-vitals-body").empty();
        const thead = table.find("thead").empty();

        if (!res || res.status !== "success" || !res.data.length) {
          tbody.append("<tr><td colspan='10'>No vitals recorded</td></tr>");
          return;
        }

        const grouped = {};
        const times = [];

        res.data.forEach((v) => {
          if (!grouped[v.vital_id]) grouped[v.vital_id] = {};
          const t = v.created_at.substring(11, 16); // HH:mm
          grouped[v.vital_id][t] = v.value;
          if (!times.includes(t)) times.push(t);
        });

        times.sort();

        let header = "<tr><th>Vital</th>";
        times.forEach((t) => (header += `<th>${t}</th>`));
        header += "</tr>";
        thead.append(header);

        Object.keys(grouped).forEach((vitalId) => {
          let row = `<tr><td><strong>${getVitalName(vitalId)}</strong></td>`;
          times.forEach(
            (t) => (row += `<td>${grouped[vitalId][t] ?? "-"}</td>`)
          );
          row += "</tr>";
          tbody.append(row);
        });
      },
    });
  });

  // Initial load
  $(document).ready(function () {
    const patientId = $("#vital-patient-id").val();
    loadVitals(patientId);
  });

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
      const response = await fetch(base_url + "app/api/insert_receipt.php", {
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
            fetchErr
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
