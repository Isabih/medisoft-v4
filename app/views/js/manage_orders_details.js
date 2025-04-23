$(document).ready(function () {
  $(document).ready(function () {
    var code = $("#code").val(); // Retrieve client ID from hidden input
    var date = $("#date").val(); // Retrieve date from hidden input
    var service = $("#service").val(); // Retrieve service from hidden input
    var insu = $("#insu").val(); // Retrieve insu from hidden input
    // var percentage = $("#percentage").val(); // Retrieve percentage from hidden input

    // Load orders when the page loads
    loadConsumOrders(code, date, service);
    loadExamOrders(code, date, service);
    loadActsOrders(code, date, service);
    loadAmbOrders(code, date, service);
    fetchOrders(code, date, insu);
    // ✅ Try to fetch orders on page load
    // try {
    // } catch (err) {
    //   console.error("Error fetching initial orders:", err);
    // }
  });
  async function fetchOrders(code, date, insu) {
    const msgEl = document.getElementById("responseMsg");
    const tableBody = document.querySelector("#orders-body");

    // DOM elements for totals
    const elements = {
      total: document.querySelector("#total-amount"),
      insured: document.querySelector("#total-insured"),
      notInsured: document.querySelector("#total-not-insured"),
      tm: document.querySelector("#tm-amount"),
      ambulance: document.querySelector("#tm-ambulance-amount"),
      due: document.querySelector("#tot-due-amount"),
    };

    // Validate inputs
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

      // Optional: enable for debugging
      // alert(`${code} ~~ ${insu} --- ${date}`);

      const response = await fetch(
        `http://localhost/hie/medisoft/app/api/make_receipt.php?client_id=${code}&date=${date}&insu=${insu}`
      );

      const result = await response.json();

      // Render Orders
      const renderOrders = (orders, key) => {
        if (!Array.isArray(orders)) return;
        orders.forEach((order) => {
          const itemRow = document.createElement("tr");
          itemRow.innerHTML = `<td colspan="2">${order.item_name}</td>`;
          tableBody.appendChild(itemRow);

          const detailRow = document.createElement("tr");
          const amount = Number(order[`line_total_${key}`]) || 0;
          const unit = Number(order.unityp) || 0;

          detailRow.innerHTML = `
            <td>${order.quantity} x ${unit.toFixed(0)}</td>
            <td class="text-end">${amount.toFixed(0)} RWF</td>
          `;
          tableBody.appendChild(detailRow);
        });
      };

      renderOrders(result.orders_insured, "insured");
      renderOrders(result.orders_not_insured, "not_insured");
      renderOrders(result.orders_ambulance, "ambulance");

      // Totals
      const totalInsured = Number(result.total_insured) || 0;
      const totalNotInsured = Number(result.total_not_insured) || 0;
      const tm = totalInsured * 0.15;
      const tmAmbulance = Number(result.total_ambulance) || 0;

      const totalAmount = totalInsured + totalNotInsured;
      const totalDue = tm + totalNotInsured + tmAmbulance;

      // Update DOM if elements exist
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

      if (msgEl) msgEl.innerHTML = ""; // clear loading message
    } catch (error) {
      console.error("Error fetching updated orders after receipt:", error);
      if (msgEl) {
        msgEl.innerHTML = `<div class="alert alert-danger">Failed to load order data. Please try again later.</div>`;
      }
      // Optional: clear total values
      Object.values(elements).forEach((el) => {
        if (el) el.textContent = "-";
      });
    }
  }

  $("#orderConsumForm").submit(function (e) {
    e.preventDefault();
  
    // Get values from form fields
    const code = $("#code").val();
    const date = $("#date").val();
    const service = $("#service").val();
    const insu = $("#insu").val();
  
    // Convert form data to JSON
    const formData = JSON.stringify(Object.fromEntries(new FormData(this)));
  
    // Submit via AJAX
    $.ajax({
      url: "http://localhost/hie/medisoft/app/api/order_consums.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // Optionally display success message
        // alert(response.message);
  
        // Reset the form
        $("#orderConsumForm")[0].reset();
  
        // Reload orders in the UI
        loadConsumOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });  
  function loadConsumOrders(code, date, service) {
    $.ajax({
      url: `http://localhost/hie/medisoft/app/api/order_consums.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersConsumTable = $("#ordersConsumTable #consumable-data");
        ordersConsumTable.empty();

        response.forEach(function (consum) {
          let formattedTotal = parseFloat(consum.tot)
            .toFixed(2)
            .replace(".", ",");

          ordersConsumTable.append(`<div class="border-bottom d-flex justify-content-between align-items-center">
            <span>
              <b class="text-dark">${consum.name_consommable}</b>
              (<span class="text-dark mx-1">${consum.quantity}</span> X
              <span class="text-dark">${consum.unityp}</span>=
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

        // Attach delete handler after appending buttons
        $(".delete-consum").click(function () {
          const orderId = $(this).data("id");
          const clientId = $(this).data("client");
          const orderDate = $(this).data("date");
          const insu = $(this).data("insu");

          if (!orderId || !clientId || !orderDate) {
            return; // Exit if required data is missing
          }

          // Send the soft-delete request
          const deletePayload = {
            order_id: orderId,
            client_id: clientId,
            date: orderDate,
          };

          $.ajax({
            url: "http://localhost/medisoft/app/api/order_consums.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify(deletePayload),
            success: function (res) {
              if (res.status === "success") {
                loadConsumOrders(clientId, orderDate, service); // Reload orders after deletion
              }
            },
            error: function () {
              alert("Error deleting consumable order!");
            },
          });
        });
      },
      error: function () {
        alert("Error loading orders!");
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

    $.ajax({
      url: "http://localhost/hie/medisoft/app/api/order_exams.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderExamForm")[0].reset();
        loadExamOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });
  function loadExamOrders(code, date, service) {
    if (!code || !date || !service) {
      return; // Exit early if the parameters are invalid, no need for a console log here
    }

    const encodedUrl = `http://localhost/medisoft/app/api/order_exams.php?client_id=${encodeURIComponent(
      code
    )}&date=${encodeURIComponent(date)}&service=${encodeURIComponent(service)}`;

    $.ajax({
      url: `http://localhost/hie/medisoft/app/api/order_exams.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        const ordersExamTable = $("#ordersExamTable #exam-data");
        ordersExamTable.empty();

        if (!Array.isArray(response)) {
          try {
            response = JSON.parse(response); // Ensure we handle the response correctly if not an array
          } catch (e) {
            console.error("Invalid JSON received:", response);
            return;
          }
        }

        response.forEach(function (exams) {
          let formattedTotal = parseFloat(exams.tot)
            .toFixed(2)
            .replace(".", ",");

          ordersExamTable.append(`
          <div class="border-bottom d-flex justify-content-between align-items-center">
            <span>
              <b class="text-dark">${exams.act}</b>
              (<span class="text-dark">${exams.quantity}</span> x 
              <span class="text-dark">${exams.unityp}</span> =
              <b class="text-dark">${formattedTotal} Frw</b>)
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
            url: "http://localhost/medisoft/app/api/order_exams.php",
            type: "PUT",
            contentType: "application/json",
            data: JSON.stringify(deletePayload),
            success: function (res) {
              try {
                const json = typeof res === "object" ? res : JSON.parse(res);
                if (json.status === "success") {
                  loadExamOrders(clientId, examDate, service); // Reload orders after deletion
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

  $("#orderActForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    let insu = $("#insu").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/hie/medisoft/app/api/order_act_medicals.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderActForm")[0].reset();
        loadActsOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });
  function loadActsOrders(code, date, service) {
    $.ajax({
      url: `http://localhost/hie/medisoft/app/api/order_act_medicals.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersActMedicalTable = $(
          "#ordersActMedicalTable #act-medical-data"
        );
        ordersActMedicalTable.empty();

        if (response && Array.isArray(response)) {
          response.forEach(function (act_med) {
            let formattedTotal = parseFloat(act_med.tot)
              .toFixed(2)
              .replace(".", ",");
            ordersActMedicalTable.append(`
                        <div class="border-bottom d-flex justify-content-between align-items-center">
                            <span>
                                <b class="text-dark">${act_med.act}</b>
                                (<span class="text-dark mx-1">${act_med.quantity}</span> X
                                <span class="text-dark">${act_med.unityp}</span>=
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

          // Handle delete button clicks
          $(".delete-act").click(function () {
            const orderId = $(this).data("id");
            const clientId = $(this).data("client");
            const orderDate = $(this).data("date");

            // Exit if necessary data is missing
            if (!orderId || !clientId || !orderDate) {
              return;
            }

            const deletePayload = {
              order_id: orderId,
              client_id: clientId,
              date: orderDate,
            };

            $.ajax({
              url: "http://localhost/medisoft/app/api/order_act_medicals.php",
              type: "PUT",
              contentType: "application/json",
              data: JSON.stringify(deletePayload),
              success: function (res) {
                if (res.status === "success") {
                  loadActsOrders(clientId, orderDate, service); // Reload orders after deletion
                }
              },
              error: function (xhr, status, error) {
                console.error(
                  "Error deleting order:",
                  xhr.responseText,
                  status,
                  error
                );
                alert("Error deleting order!");
              },
            });
          });
        } else {
          alert("Invalid data received for orders.");
        }
      },
      error: function (xhr, status, error) {
        console.error("Error loading orders:", xhr.responseText, status, error);
        alert("Error loading orders!");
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
      url: "http://localhost/hie/medisoft/app/api/order_ambulance.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderAmbForm")[0].reset();
        loadAmbOrders(code, date, service);
        fetchOrders(code, date, insu);
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });
  function loadAmbOrders(code, date, service) {
    $.ajax({
      url: `http://localhost/hie/medisoft/app/api/order_ambulance.php?client_id=${code}&date=${date}&service=${service}`,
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
        alert("Error loading ambulance orders!");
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
      url: "http://localhost/hie/medisoft/app/api/order_ambulance.php",
      type: "PUT",
      contentType: "application/json",
      data: JSON.stringify(deletePayload),
      success: function (res) {
        console.log("Response from server:", res);
        if (res.status === "success") {
          loadAmbOrders(clientId, orderDate); // Reload orders after deletion
        } else {
          alert("Failed to delete order: " + res.message);
        }
      },
      error: function (xhr, status, error) {
        // console.error("AJAX Error – Deleting Ambulance Order");
        // console.error("XHR Response:", xhr.responseText);
        // console.error("Status:", status);
        // console.error("Error:", error);
        alert("Error deleting ambulance order!");
      },
    });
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
      const response = await fetch(
        "http://localhost/hie/medisoft/app/api/insert_receipt.php",
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            client_id: client_id,
            receipt_date: receipt_date,
            all: 1,
          }),
        }
      );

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
        alert("Error: " + data.message);
        button.innerHTML = "<span>PAYER</span>";
        button.disabled = false;
      }
    } catch (err) {
      console.error("Failed to insert receipt:", err);
      alert("Failed to insert receipt");
      button.innerHTML = "<span>PAYER</span>";
      button.disabled = false;
    }
  });
});
