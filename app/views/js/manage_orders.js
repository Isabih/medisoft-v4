
$(document).ready(function () {
  loadDrugOrders(); // Load orders when page loads
  loadConsumOrders(); // Load orders when page loads

  // Form submission with AJAX
  $("#orderDrugForm").submit(function (e) {
    e.preventDefault();
    var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

    $.ajax({
      url: "http://localhost/medisoft/app/api/order_drugs.php",
      type: "POST",
      contentType: "application/json",
      data: formData,
      success: function (response) {
        // alert(response.message);
        $("#orderDrugForm")[0].reset();
        loadDrugOrders();
      },
      error: function () {
        alert("Error submitting order!");
      },
    });
  });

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

  // Load orders dynamically
  function loadDrugOrders() {
    $.ajax({
      url: "http://localhost/medisoft/app/api/order_drugs.php?client_id=695&date=2025-04-04", // Change to dynamic client_id
      type: "GET",
      success: function (response) {
        var ordersDrugTable = $("#ordersDrugTable #medicines-data");
        ordersDrugTable.empty();
        response.forEach(function (order) {
          let formattedTotal = (parseFloat(order.tot).toFixed(2)).replace(".", ",");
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
        alert("Error loading orders!");
      },
    });
  }
  function loadConsumOrders() {
    $.ajax({
      url: "http://localhost/medisoft/app/api/order_drugs.php?client_id=695&date=2025-04-04", // Change to dynamic client_id
      type: "GET",
      success: function (response) {
        var ordersDrugTable = $("#ordersDrugTable #medicines-data");
        ordersDrugTable.empty();
        response.forEach(function (order) {
          let formattedTotal = (parseFloat(order.tot).toFixed(2)).replace(".", ",");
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
        alert("Error loading orders!");
      },
    });
  }
});
