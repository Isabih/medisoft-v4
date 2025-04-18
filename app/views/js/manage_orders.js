$(document).ready(function () {
  $(document).ready(function () {
    var code = $("#code").val(); // Retrieve client ID from hidden input
    var date = $("#date").val(); // Retrieve date from hidden input
    var service = $("#service").val(); // Retrieve service from hidden input

    // Load orders when the page loads
    loadDrugOrders(code, date, service);
    loadConsumOrders(code, date, service); // Load orders when page loads
    loadExamOrders(code, date, service); // Load orders when page loads
    loadConsultOrders(code, date, service); // Load orders when page loads
    loadDiagOrders(code, date, service); // Load orders when page loads
    loadSecDiagOrders(code, date, service); // Load orders when page loads
    loadActsOrders(code, date, service); // Load orders when page loads
    loadHospOrders(code, date, service); // Load orders when page loads
    loadAmbOrders(code, date, service); // Load orders when page loads
    loadReferOrders(code, date, service); // Load orders when page loads
  });
  // Form submission with AJAX
  $("#orderDrugForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));
    alert("Code: ", code, "Date: ", date, "Service: ", service);
    $.ajax({
      url: "http://localhost/hie/medisoft/app/api/order_drugs.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderDrugForm")[0].reset();
        loadDrugOrders(code, date, service);
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });
  function loadDrugOrders(code, date, service) {
    $.ajax({
      url: `http://localhost/hie/medisoft/app/api/order_drugs.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersDrugTable = $("#ordersDrugTable #medicines-data");
        ordersDrugTable.empty();
        response.forEach(function (order) {
          let formattedTotal = parseFloat(order.tot)
            .toFixed(2)
            .replace(".", ",");
          ordersDrugTable.append(`
              <div class="border-bottom d-flex">
                <b><span class="text-dark">${order.description}</span></b>
                (<span class="text-dark mx-1">${order.quantity}</span> X
                <span class="text-dark">${order.unityp}</span>=
                <b><span class="text-dark">${formattedTotal} Frw</span></b>)
                (<b><span class="text-danger">1-1-1</span></b>)
              </div>
  
            `);
        });
      },
      error: function () {
        // alert("Error loading orders!");
      },
    });
  }

  $("#orderConsumForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/hie/medisoft/app/api/order_consums.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderConsumForm")[0].reset();
        loadConsumOrders(code, date, service);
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
          ordersConsumTable.append(`
            <div class="border-bottom d-flex">
              <b><span class="text-dark">${consum.name_consommable}</span></b>
              (<span class="text-dark mx-1">${consum.quantity}</span> X
              <span class="text-dark">${consum.unityp}</span>=
              <b><span class="text-dark">${formattedTotal} Frw</span></b>)
            </div>

          `);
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
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });
  function loadExamOrders(code, date, service) {
    $.ajax({
      url: `http://localhost/hie/medisoft/app/api/order_exams.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersExamTable = $("#ordersExamTable #exam-data");
        ordersExamTable.empty();
        response.forEach(function (exams) {
          let formattedTotal = parseFloat(exams.tot)
            .toFixed(2)
            .replace(".", ",");
          ordersExamTable.append(`
            <div class="border-bottom d-flex">
              <b><span class="text-dark">${exams.act}</span></b>
              (<span class="text-dark mx-1">${exams.quantity}</span>x 
              <span class="text-dark mx-1">${exams.unityp}</span>=
              <b><span class="text-dark">${formattedTotal} Frw</span></b>)
            </div>

          `);
        });
      },
      error: function () {
        alert("Error loading orders!");
      },
    });
  }

  $("#orderConsultForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input

    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/hie/medisoft/app/api/order_consults.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderConsultForm")[0].reset();
        loadConsultOrders(code, date, service);
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });
  function loadConsultOrders(code, date, service) {
    $.ajax({
      url: `http://localhost/hie/medisoft/app/api/order_consults.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersConsultTable = $("#ordersConsultTable #consultation-data");
        ordersConsultTable.empty();
        response.forEach(function (consult) {
          let formattedTotal = parseFloat(consult.tot)
            .toFixed(2)
            .replace(".", ",");
          ordersConsultTable.append(`
            <div class="border-bottom d-flex">
              <b><span class="text-dark">${consult.act}</span></b>
              (<span class="text-dark mx-1">${consult.quantity}</span> X
              <span class="text-dark">${consult.unityp}</span>=
              <b><span class="text-dark">${formattedTotal} Frw</span></b>)
            </div>

          `);
        });
      },
      error: function () {
        alert("Error loading orders!");
      },
    });
  }
  $("#orderActForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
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
        response.forEach(function (act_med) {
          let formattedTotal = parseFloat(act_med.tot)
            .toFixed(2)
            .replace(".", ",");
          ordersActMedicalTable.append(`
            <div class="border-bottom d-flex">
              <b><span class="text-dark">${act_med.act}</span></b>
              (<span class="text-dark mx-1">${act_med.quantity}</span> X
              <span class="text-dark">${act_med.unityp}</span>=
              <b><span class="text-dark">${formattedTotal} Frw</span></b>)
            </div>

          `);
        });
      },
      error: function () {
        alert("Error loading orders!");
      },
    });
  }
  $("#orderHospForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/hie/medisoft/app/api/order_hospitalized.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderHospForm")[0].reset();
        loadHospOrders(code, date, service);
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });
  function loadHospOrders(code, date, service) {
    $.ajax({
      url: `http://localhost/hie/medisoft/app/api/order_hospitalized.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersHospTable = $("#ordersHospTable #hosp-data");
        ordersHospTable.empty();
        response.forEach(function (hosp) {
          let formattedTotal = parseFloat(hosp.tot)
            .toFixed(2)
            .replace(".", ",");
          ordersHospTable.append(`
            <div class="border-bottom d-flex">
              <b><span class="text-dark">${hosp.act}</span></b>
              (<span class="text-dark mx-1">${hosp.quantity}</span> X
              <span class="text-dark">${hosp.unityp}</span>=
              <b><span class="text-dark">${formattedTotal} Frw</span></b>)
            </div>

          `);
        });
      },
      error: function () {
        alert("Error loading orders!");
      },
    });
  }
  // amb
  $("#orderAmbForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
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
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });
  // loadAmb
  function loadAmbOrders(code, date, service) {
    $.ajax({
      url: `http://localhost/hie/medisoft/app/api/order_ambulance.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersAmbTable = $("#ordersAmbTable #amb-data");
        ordersAmbTable.empty();
        response.forEach(function (amb) {
          let formattedTotal = parseFloat(amb.tot).toFixed(2).replace(".", ",");
          ordersAmbTable.append(`
            <div class="border-bottom d-flex">
              <b><span class="text-dark">${amb.act}</span></b>
              (<span class="text-dark mx-1">${amb.quantity}</span> X
              <span class="text-dark">${amb.unityp}</span>=
              <b><span class="text-dark">${formattedTotal} Frw</span></b>)
            </div>

          `);
        });
      },
      error: function () {
        alert("Error loading orders!");
      },
    });
  }
  // form Diagnostic
  $("#orderDiagForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/hie/medisoft/app/api/order_diagnostic.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderDiagForm")[0].reset();
        loadDiagOrders(code, date, service);
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });
  // load diag
  function loadDiagOrders(code, date, service) {
    $.ajax({
      url: `http://localhost/hie/medisoft/app/api/order_diagnostic.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersDiagTable = $("#ordersDiagTable #diag-data");
        ordersDiagTable.empty();
        response.forEach(function (diag) {
          let formattedTotal = parseFloat(diag.tot)
            .toFixed(2)
            .replace(".", ",");
          ordersDiagTable.append(`
            <div class="border-bottom d-flex">
              <b><span class="text-dark">${diag.english}</span></b>
             
            </div>

          `);
        });
      },
      error: function () {
        alert("Error loading orders!");
      },
    });
  }

  // second diag form
  $("#orderSecondDiagForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/hie/medisoft/app/api/order_seconddiagnostic.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderSecondDiagForm")[0].reset();
        loadSecDiagOrders(code, date, service);
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });

  // trial secdiag
  function loadSecDiagOrders(code, date, service) {
    // Check for missing parameters before making the request
    if (!code || !date || !service) {
      alert("Missing required parameters (code, date, or service).");
      console.error("loadSecDiagOrders called with invalid params:", {
        code,
        date,
        service,
      });
      return;
    }

    // Encode URL parameters to avoid malformed URL
    const encodedUrl = `http://localhost/hie/medisoft/app/api/order_seconddiagnostic.php?client_id=${encodeURIComponent(
      code
    )}&date=${encodeURIComponent(date)}&service=${encodeURIComponent(service)}`;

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
            console.error("Invalid JSON received:", response);
            alert("Server returned invalid data.");
            return;
          }
        }

        response.forEach(function (second) {
          let formattedTotal = parseFloat(second.tot)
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

        // Rebind delete event after rendering
        $(".delete-secdiag").click(function () {
          const diagId = $(this).data("id");
          const clientId = $(this).data("client");
          const diagDate = $(this).data("date");

          $.ajax({
            url: "http://localhost/hie/medisoft/app/api/order_seconddiagnostic.php",
            type: "PUT",
            contentType: "application/json", // This tells the server we're sending JSON
            data: JSON.stringify({
              client_id: clientId,
              diag_id: diagId,
              date: diagDate,
            }),
            success: function (res) {
              try {
                const json = typeof res === "object" ? res : JSON.parse(res);
                if (json.status === "success") {
                  loadSecDiagOrders(clientId, diagDate, service); // reload list
                } else {
                  alert("Failed to update: " + json.message);
                }
              } catch (e) {
                console.error("Invalid JSON from server:", res);
                alert("Unexpected server response");
              }
            },
            error: function (xhr, status, error) {
              console.error("Update error:", xhr.responseText, status, error);
              alert("Error during update: " + xhr.responseText);
            },
          });
        });
      },
      error: function (xhr, status, error) {
        console.error("Load error:", xhr.responseText, status, error);
        alert("Error loading secondary diagnostic orders: " + xhr.responseText);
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
      url: "http://localhost/hie/medisoft/app/api/order_reference.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderreferForm")[0].reset();
        loadReferOrders(code, date, service);
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });
  // load refer --green #a3f099, red #f9b2b1,
  function loadReferOrders(code, date, service) {
    $.ajax({
      url: `http://localhost/hie/medisoft/app/api/order_reference.php?client_id=${code}&date=${date}&service=${service}`,
      type: "GET",
      success: function (response) {
        var ordersReferTable = $("#ordersreferTable #refer-data");
        ordersReferTable.empty();
        response.forEach(function (refer) {
          let formattedTotal = parseFloat(refer.tot)
            .toFixed(2)
            .replace(".", ",");
          ordersReferTable.append(`
            <div class="border-bottom d-flex">
              <b><span class="text-dark">${refer.ref}</span></b>
             
            </div>

          `);
        });
      },
      error: function () {
        alert("Error loading orders!");
      },
    });
  }
});
