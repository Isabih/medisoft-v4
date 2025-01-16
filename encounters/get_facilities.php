<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facility List</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/jquery.dataTables.min.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f0f5;
        }
        .container {
            margin: 50px auto;
            width: 80%;
            background-color: white;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        input, button {
            padding: 10px;
            margin-top: 5px;
            width: 100%;
        }
        button {
            background-color: #4CAF50;
            color: white;
            border: none;
            cursor: pointer;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Facility List</h2>
    <form method="GET" action="">
        <div class="form-group">
            <label for="limit">Enter Limit:</label>
            <input type="number" name="limit" value="10" required>
        </div>
        <button type="submit">Get Facilities</button>
    </form>

    <?php
    if (isset($_GET['limit'])) {
        $limit = $_GET['limit'];

        // API URL with pagination and limit parameter
        $url = "https://devhie.moh.gov.rw:5000/api/v1/fr?page=1&limit=" . urlencode($limit);

        // Initialize cURL session
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Return response as a string

        // Add JWT token in the header (replace with your actual token)
        $token = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiJoaWVtb2gyMDI0QGdtYWlsLmNvbSIsInJvbGUiOiJBRE1JTiIsImlhdCI6MTcyNzE3MzQxOCwiZXhwIjoxNzI3MTc3MDE4fQ.DRTZfsGoSMVTW_eW0ZqWXKfI1PjCCuDom-S55YSrUVg";

        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            "x-auth-token: $token"
        ]);

        // Execute the request and capture the response
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Handle the response
        if ($httpCode == 200 || $httpCode == 202) {
            $facilities = json_decode($response, true)['data'];

            echo "<h3>Facility Details (Limit: $limit)</h3>";
            echo "<table id='facilitiesTable' class='display'>";
            echo "<thead>
                    <tr>
                        <th>Facility Name</th>
                        <th>Type</th>
                        <th>Province</th>
                        <th>District</th>
                        <th>Sector</th>
                        <th>Status</th>
                    </tr>
                  </thead><tbody>";

            foreach ($facilities as $facility) {
                echo "<tr>
                        <td>{$facility['name']}</td>
                        <td>{$facility['type']}</td>
                        <td>{$facility['province']['name']}</td>
                        <td>{$facility['district']['name']}</td>
                        <td>{$facility['sector']['name']}</td>
                        <td>{$facility['status']}</td>
                      </tr>";
            }

            echo "</tbody></table>";
        } else {
            echo "<p>Failed to fetch facilities. HTTP Status Code: $httpCode</p>";
            echo "<pre>$response</pre>"; // Display response for debugging
        }
    }
    ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script>
    $(document).ready(function() {
        $('#facilitiesTable').DataTable();
    });
</script>
</body>
</html>