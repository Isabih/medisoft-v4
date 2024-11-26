<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Diag Type Table</title>
  <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <div class="d-flex">
    <div class="container mt-5">
      <h2>Diag Type Table</h2>
      <!-- Search input -->
      <div class="mb-3">
        <input type="text" class="form-control" id="searchInput" placeholder="Search...">
      </div>
      <!-- Table -->
      <table class="table table-bordered">
        <thead>
          <tr>
            <th>ID</th>
            <th>Diag Type</th>
            <th>Type</th>
            <th>Online</th>
          </tr>
        </thead>
          <tbody id="tableBody">
            <?php
            // Connect to your database
            $servername = "localhost";
            $username = "root";
            $password = "raymond1";
            $dbname = "remerakgl";
  
            $conn = new mysqli($servername, $username, $password, $dbname);
  
            // Check connection
            if ($conn->connect_error) {
              die("Connection failed: " . $conn->connect_error);
            }
  
            // Fetch data from database
            $sql = "SELECT * FROM diag_type";
            $result = $conn->query($sql);
  
            if ($result->num_rows > 0) {
              // Output data of each row
              while($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>".$row["id"]."</td>";
                echo "<td>".$row["diag_type"]."</td>";
                echo "<td>".$row["type"]."</td>";
                echo "<td>".$row["online"]."</td>";
                echo "</tr>";
              }
            } else {
              echo "0 results";
            }
            $conn->close();
            ?>
          </tbody>
        </tbody>
      </table>
    </div>
    <div class="container mt-5">
      <h2>SYMPTO Diag Type</h2>
      <!-- Search input -->
      <div class="mb-3">
        <input type="text" class="form-control" id="searchInput1" placeholder="Search...">
      </div>
      <!-- Table -->
      <table class="table table-bordered">
        <thead>
          <tr>
            <!-- <th>Date</th> -->
            <!-- <th>Diagno</th> -->
            <th>Diag Type</th>
          </tr>
        </thead>
          <tbody id="tableBody1">
            <?php
            // Connect to your database
            $servername = "localhost";
            $username = "root";
            $password = "raymond1";
            $dbname = "mercy";
  
            $conn = new mysqli($servername, $username, $password, $dbname);
  
            // Check connection
            if ($conn->connect_error) {
              die("Connection failed: " . $conn->connect_error);
            }
  
            // Fetch data from database
            $sql = "SELECT DISTINCT diag_type FROM sympto";
            $result = $conn->query($sql);
  
            if ($result->num_rows > 0) {
              // Output data of each row
              while($row = $result->fetch_assoc()) {
                echo "<tr>";
                // echo "<td>".$row["date"]."</td>";
                // echo "<td>".$row["diagno"]."</td>";
                echo "<td>".$row["diag_type"]."</td>";
                echo "</tr>";
              }
            } else {
              echo "0 results";
            }
            $conn->close();
            ?>
          </tbody>
        </tbody>
      </table>
    </div>

  </div>

  <!-- JavaScript to handle search functionality -->
  <script>
    // Get the search input element
    const searchInput = document.getElementById('searchInput');
    const searchInput1 = document.getElementById('searchInput1');

    // Get the table body

    const tableBody = document.getElementById('tableBody');
    const tableBody1 = document.getElementById('tableBody1');

    // Add event listener for input on search input
    searchInput.addEventListener('input', function() {
      const searchValue = this.value.toLowerCase();

      // Loop through each row in the table body
      const rows = tableBody.getElementsByTagName('tr');
      for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');

        // Check if any cell in the row contains the search value
        let found = false;
        for (let j = 0; j < cells.length; j++) {
          const cellValue = cells[j].textContent.toLowerCase();
          if (cellValue.includes(searchValue)) {
            found = true;
            break;
          }
        }

        // Show or hide the row based on search result
        if (found) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      }
    });
    searchInput1.addEventListener('input', function() {
      const searchValue = this.value.toLowerCase();

      // Loop through each row in the table body
      const rows = tableBody1.getElementsByTagName('tr');
      for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');

        // Check if any cell in the row contains the search value
        let found = false;
        for (let j = 0; j < cells.length; j++) {
          const cellValue = cells[j].textContent.toLowerCase();
          if (cellValue.includes(searchValue)) {
            found = true;
            break;
          }
        }

        // Show or hide the row based on search result
        if (found) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      }
    });
  </script>
</body>
</html>
