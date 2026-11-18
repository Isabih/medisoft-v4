<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Encounters</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
      line-height: 1.6;
    }
  </style>
</head>

<body>
  <div class="container mt-5">
    <div class="row bg-light p-3 rounded shadow" id="encounterData">
      <!-- Data will be loaded here dynamically -->
    </div>
  </div>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
    function fetchData() {
      $.ajax({
        url: "fetch_encounters.php",
        type: "GET",
        dataType: "json",
        success: function(response) {
          $("#encounterData").html(""); // Clear existing data

          response.forEach(function(encounter) {
            var html = `
            <div class="col-md-4 mb-3">
              <div class="card text-dark bg-light shadow">
                <div class="card-body text-center">
                  <h5 class="card-title">${encounter.label}</h5>
                  <p class="card-text display-4">${encounter.total}</p>
                  <p class="small">(${encounter.percentage}% of total)</p>
                  <hr>
                  <div class="d-flex">
                    <p class="text-dark bg-light rounded">
                      <i class="fas fa-check-circle text-success pl-2"></i>
                      <span class="bg-success text-white p-3 rounded"> ${encounter.uploaded}</span>
                    </p>
                    <p class="text-dark bg-light rounded mx-4">
                      <i class="fas fa-sync-alt text-warning pl-2"></i>
                      <span class="bg-warning p-3 rounded"> ${encounter.processing}</span>
                    </p>

                    <p class="text-dark bg-light rounded ">
                      <i class="fas fa-times-circle text-danger pl-2"></i>
                      <span class="bg-danger text-white p-3 rounded"> ${encounter.notUploaded}</span>
                    </p>
                  </div>
                </div>
              </div>
            </div>
          `;
            $("#encounterData").append(html);
          });
        },
        error: function(xhr, status, error) {
          console.error("Error fetching data:", error);
        }
      });
    }

    $(document).ready(function() {
      fetchData(); // Initial call
      setInterval(fetchData, 3000); // Fetch every 3 seconds
    });
  </script>

</body>

</html>