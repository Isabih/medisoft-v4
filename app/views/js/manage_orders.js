$(document).ready(function () {
  
  $(document).ready(function() {
    // Get values from hidden inputs (or from wherever you store these dynamic values)
    var code = $("#code").val(); // Retrieve client ID from hidden input
    var date = $("#date").val(); // Retrieve date from hidden input
    var service = $("#service").val(); // Retrieve service from hidden input
  
    // Log the values to make sure they are correct
    // console.log("Loading drug orders with:", code, date, service);
  
    // Load orders when the page loads
    loadDrugOrders(code, date, service);
  });
  // Form submission with AJAX
  $("#orderDrugForm").submit(function (e) {
    e.preventDefault();
    let code = $("#code").val(); // Get value of code input
    let date = $("#date").val(); // Get value of date input
    let service = $("#service").val(); // Get value of service input
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));
    // alert("Code: ", code, "Date: ", date, "Service: ", service);
    $.ajax({
      url: "http://localhost/medisoft/app/api/order_drugs.php",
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

  // Load orders dynamically
  function loadDrugOrders(code, date, service) {
    $.ajax({
      url: `http://localhost/medisoft/app/api/order_drugs.php?client_id=${code}&date=${date}&service=${service}`,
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
                (<span class="text-dark mx-1">${order.quantity}</span>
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

  loadConsumOrders(); // Load orders when page loads

  $("#orderConsumForm").submit(function (e) {
    e.preventDefault();
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/medisoft/app/api/order_consums.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        alert(response.message);
        $("#orderConsumForm")[0].reset();
        loadDrugOrders();
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });

  $("#orderExamForm").submit(function (e) {
    e.preventDefault();
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/medisoft/app/api/order_exams.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        alert(response.message);
        $("#orderExamForm")[0].reset();
        loadDrugOrders();
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });

  $("#orderConsultForm").submit(function (e) {
    e.preventDefault();
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/medisoft/app/api/order_consults.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        alert(response.message);
        $("#orderConsultForm")[0].reset();
        loadDrugOrders();
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });

  $("#orderActForm").submit(function (e) {
    e.preventDefault();
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/medisoft/app/api/order_act_medicals.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        alert(response.message);
        $("#orderActForm")[0].reset();
        loadDrugOrders();
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });

  $("#orderHospForm").submit(function (e) {
    e.preventDefault();
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/medisoft/app/api/order_hospitalized.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        alert(response.message);
        $("#orderHospForm")[0].reset();
        loadDrugOrders();
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });

  function loadConsumOrders() {
    $.ajax({
      url: "http://localhost/medisoft/app/api/order_consums.php?client_id=695&date=2025-04-04", // Change to dynamic client_id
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
              (<span class="text-dark mx-1">${consum.quantity}</span>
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
});
