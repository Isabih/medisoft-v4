<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Encounters Report</title>
  <link href="../bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>
  <div class="container mt-4">
    <div id="lastEncounterCard">
      <p>Loading latest encounter...</p>
    </div>
  </div>

  <script>
    function fetchLastEncounter() {
      $.ajax({
        url: 'fetch_last_encounter.php', // Fetch data from this file
        type: 'GET',
        dataType: 'json',
        success: function(data) {
          if (data.error) {
            $('#lastEncounterCard').html('<p>' + data.error + '</p>');
          } else {
            $('#lastEncounterCard').html(`
                            <div class="card">
                                <div class="card-body ">
                                  <div class="row">
                                    <div class="col-md-4 rounded text-white bg-success">
                                      <h5 class="card-title">Last Uploaded Encounter</h5>
                                      <p><strong>Type:</strong> ${data.type}  || <strong>Item Id:</strong> ${data.item_id}</p>
                                      <p><strong>CLID:</strong> ${data.client_id}<strong>  || Date:</strong> ${data.date}</p>
                                      <p><strong>Uploaded At:</strong> ${data.rhie_uploaded_at}</p>
                                    </div>
                                  </div>
                                </div>
                            </div>
                        `);
          }
        },
        error: function() {
          $('#lastEncounterCard').html('<p>Error fetching data.</p>');
        }
      });
    }

    // Fetch data every 10 seconds
    setInterval(fetchLastEncounter, 10000);

    // Initial fetch
    fetchLastEncounter();
  </script>

</body>

</html>