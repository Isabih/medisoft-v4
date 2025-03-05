$(document).ready(function () {
  // Live Search
  $("#searchConsult").on("keyup", function () {
    let query = $(this).val();
    let type = "consultation";
    if (query.length > 1) {
      $.get("../Controllers/Acts.php", {
        query: query,
        type: type
      }, function (data) {
        let results = JSON.parse(data);
        let output = "";
        results.forEach(item => {
          output += `<div class="result-item" 
                            data-act="${item.act}" 
                            data-unityp="${item.ta}">
                            ${item.act} (${item.code}, ${item.category}) - Price: ${item.ta}
                        </div>`;
        });
        $("#searchResultsConsult").html(output).show();
      });
    } else {
      $("#searchResultsConsult").hide();
    }
  });

  // Insert act into orders when an item is clicked
  $(document).on("click", ".result-item", function() {
    let act = $(this).data("act");
    let unityp = $(this).data("unityp");
    let client_id = $("#client_id").val();

    $.post("../Controllers/Orders.php", {
      act: act,
      client_id: client_id,
      unityp: unityp
    }, function(response) {
      let result = JSON.parse(response);
      alert(result.message);
    });

    $("#searchConsult").val(act);
    $("#searchResultsConsult").hide();
  });
});