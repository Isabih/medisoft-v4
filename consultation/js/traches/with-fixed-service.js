$(document).ready(function () {
  function fetchClients(query = "") {
    let serviceId = 1; // You can dynamically set this from URL or user selection
    let today = new Date().toISOString().split("T")[0];

    $.ajax({
      url: "http://localhost/medisoft/app/api/search_patients_complete.php",
      method: "GET",
      data: { service: serviceId, search: query },
      dataType: "json",
      success: function (response) {
        console.log("Response received:", response);
        let output = "";

        if (response && response.status === "success") {
          response.data.forEach((client) => {
            output += `<tr>
                <td>${client.client_id}</td>
                <td>${client.beneficiary}</td>
                <td>${client.upid}</td>
                <td>${client.nida}</td>
                <td>${client.sex}</td>
                <td><input type='date' class='form-control visit-date' value='${today}'></td>
                <td><a href='#' class='btn btn-primary go-btn' data-id='${client.client_id}'>Go</a></td>
            </tr>`;
          });
        } else {
          output =
            '<tr><td colspan="7" class="text-center">No results found</td></tr>';
        }
        $("#results").html(output);
      },
      error: function (xhr, status, error) {
        console.error("AJAX Error:", error);
        alert("Error: " + error + "\nResponse: " + xhr.responseText);
      },
    });
  }

  // Trigger search on input
  $("#searchNotcomplete").on("keyup", function () {
    let query = $(this).val();
    fetchClients(query);
  });

  // Load initial data
  fetchClients();

  // Delegate event to dynamically created "Go" buttons
  $(document).on("click", ".go-btn", function (e) {
    e.preventDefault();
    let client_id = $(this).data("id");
    let date = $(this).closest("tr").find(".visit-date").val(); // Get selected date
    window.location.href = `opd-adult.php?service=1&client_id=${client_id}&date=${date}`;
  });
});
