<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Live Search - Labo Orders</title>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <style>
    #searchResults {
      border: 1px solid #ccc;
      max-height: 200px;
      overflow-y: auto;
      display: none;
    }

    .result-item {
      padding: 10px;
      cursor: pointer;
      border-bottom: 1px solid #ddd;
    }

    .result-item:hover {
      background-color: #f0f0f0;
    }
  </style>
</head>

<body>

  <h2>Search Labo Acts and Place Order</h2>
  <input type="text" id="search" placeholder="Search Act..." autocomplete="off">
  <div id="searchResults"></div>

  <input type="hidden" id="client_id" value="9"> <!-- Example client ID -->

  <script>
    $(document).ready(function() {
      // Live Search
      $("#search").on("keyup", function() {
        let query = $(this).val();
        let type = "consultation";
        if (query.length > 1) {
          $.get("Acts.php", {
            query: query,
            type: type
          }, function(data) {
            let results = JSON.parse(data);
            let output = "";
            results.forEach(item => {
              output += `<div class="result-item" 
                                data-act="${item.act}" 
                                data-unityp="${item.ta}">
                                ${item.act} (${item.code}, ${item.category}) - Price: ${item.ta}
                            </div>`;
            });
            $("#searchResults").html(output).show();
          });
        } else {
          $("#searchResults").hide();
        }
      });

      // Insert act into orders when an item is clicked
      $(document).on("click", ".result-item", function() {
        let act = $(this).data("act");
        let unityp = $(this).data("unityp");
        let client_id = $("#client_id").val();

        $.post("Orders.php", {
          act: act,
          client_id: client_id,
          unityp: unityp
        }, function(response) {
          let result = JSON.parse(response);
          alert(result.message);
        });

        $("#search").val(act);
        $("#searchResults").hide();
      });
    });
  </script>

</body>

</html>