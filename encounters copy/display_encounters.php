<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Display</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>
  <div class="container mt-5">
    <h2 class="text-center">Data Table</h2>
    <div class="table-responsive">
      <table class="table table-bordered table-striped">
        <thead class="table-dark">
          <tr>
            <th>ID</th>
            <th>UPID</th>
            <th>Client ID</th>
            <th>Date</th>
            <!-- Add additional columns based on your table -->
          </tr>
        </thead>
        <tbody id="data-table">
          <!-- Dynamic rows will be inserted here -->
        </tbody>
      </table>
    </div>
  </div>

  <script>
    // Function to fetch data from the server
    function fetchData() {
      $.ajax({
        url: 'fetch_data.php',
        method: 'GET',
        success: function(data) {
          const tableBody = $('#data-table');
          tableBody.empty(); // Clear existing rows

          const rows = JSON.parse(data);
          rows.forEach(row => {
            const htmlRow = `<tr>
                            <td>${row.encount_id}</td>
                            <td>${row.upid}</td>
                            <td>${row.client_id}</td>
                            <td>${row.date}</td>
                            <!-- Match these with your table's column names -->
                        </tr>`;
            tableBody.append(htmlRow);
          });
        },
        error: function(err) {
          console.error('Error fetching data:', err);
        }
      });
    }

    // Initial fetch
    fetchData();

    // Refresh data every 5 seconds
    setInterval(fetchData, 5000);
  </script>
</body>

</html>