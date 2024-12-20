<!DOCTYPE html>
<html>
<head>
    <title>Fetch Data with cURL</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1>Fetched Data</h1>
        <?php
            $curl = curl_init();
            $url = "https://197.243.24.138:5000/shr/Encounter?searchSet=LAB_TEST&value=231109-0004-6684&page=1&size=10";
            
            // Set cURL options
            curl_setopt($curl, CURLOPT_URL, $url);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false); // Disable SSL verification
            curl_setopt($curl, CURLOPT_HTTPHEADER, [
                'Authorization: Basic ' . base64_encode('medisoft:medisoft@hie2024')
            ]);

            // Execute cURL request
            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

            if ($httpCode === 200) {
                // Decode JSON response
                $data = json_decode($response, true);
                echo '<pre>' . print_r($data, true) . '</pre>';
            } else {
                echo '<p class="text-danger">Error: Unable to fetch data. HTTP Code: ' . $httpCode . '</p>';
            }

            // Close cURL session
            curl_close($curl);
        ?>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
