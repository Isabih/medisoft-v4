$(document).ready(function () {
  // Live Search
  $("#searchConsult").on("keyup", function () {
    let query = $(this).val();
    let type = "consultation";

    if (query.length > 1) {
      $.get(
        "../Controllers/Acts.php",
        { query: query, type: type },
        function (data) {
          let results = JSON.parse(data);
          let output = "";

          results.forEach((item) => {
            output += `<div class="result-item" 
            data-act="${item.act}" 
            data-act_id="${item.act_id}" 
            data-unityp="${item.ta}">
            ${item.act_id} - ${item.act} (${item.code}, ${item.category}) - Price: ${item.ta}
            </div>`;
          });

          $("#searchResultsConsult").html(output).show();
        }
      );
    } else {
      $("#searchResultsConsult").hide();
    }
  });

  // Insert act into orders when an item is clicked
  $(document).on("click", ".result-item", function () {
    let act_id = $(this).data("act_id");
    let act = $(this).data("act");
    let unityp = $(this).data("unityp");
    let client_id = $("#client_id").val();
    let date = $("#date").val();

    // alert(act +'---'+unityp);

    // Check if already selected
    if ($(`#selectedActs .selected-item[data-act="${act}"]`).length > 0) {
      alert("This act is already added!");
      return;
    }

    $.post("../Controllers/Orders.php", {
      act_id: act_id,
      act: act,
      client_id: client_id,
      date: date,
      unityp: unityp,
    })
      .done(function (response) {
        console.log("Server Response:", response);
        try {
          let result = typeof response === "string" ? JSON.parse(response) : response;
          alert(result.message);

          // Append selected act to a list
          $("#selectedActs").append(`
              <div class="selected-item" data-act="${act}">
                ${act} - ${unityp} 
                <button class="remove-act">Remove</button>
              </div>
            `);
        } catch (e) {
          console.error("JSON Parse Error:", e, response);
          alert("Error: Invalid server response.");
        }
      })
      .fail(function (xhr, status, error) {
        console.error("AJAX Post Failed:", status, error, xhr.responseText);
        alert("Failed to send request.");
      });

    $("#searchConsult").val("");
    $("#searchResultsConsult").hide();
  });

  // Remove an act from the list
  $(document).on("click", ".remove-act", function () {
    $(this).parent().remove();
  });
});
