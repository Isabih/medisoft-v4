<?php include(__DIR__ . '/head.php'); ?>
<title>.::CLIENTS FOR SELECTED SERVICE::.</title>
<?php include(__DIR__ . '/navbar.php'); ?>

<head>
    <style>
        body {
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 1000px;
            margin: 20px auto;
        }

        h3 {
            font-size: 24px;
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background-color: #fff;
        }

        .table th,
        .table td {
            padding: 12px 15px;
            text-align: left;
            border: 1px solid #ddd;
        }

        .table th {
            background-color: #f4f4f9;
            color: #333;
            font-weight: bold;
        }

        .table td {
            color: #555;
        }

        .table tr:hover {
            background-color: #f1f1f1;
        }

        .btn-success {
            background-color: #28a745;
            color: white;
            padding: 6px 12px;
            font-size: 14px;
            border-radius: 4px;
            text-decoration: none;
        }

        .btn-success:hover {
            background-color: #218838;
            text-decoration: none;
        }

        .btn-sm {
            font-size: 12px;
            padding: 4px 8px;
        }

        .dropdown {
            display: inline-block;
        }

        .dropdown select {
            padding: 5px;
            font-size: 14px;
            border-radius: 5px;
        }

        @media (max-width: 768px) {

            .table th,
            .table td {
                font-size: 12px;
                padding: 8px 10px;
            }

            h3 {
                font-size: 20px;
            }
        }

        .search-container {
            margin-bottom: 20px;
            text-align: center;
        }

        .search-input {
            padding: 10px;
            font-size: 16px;
            border-radius: 4px;
            border: 1px solid #ddd;
            width: 200px;
        }
    </style>
</head>

<div class="container mt-4">
    <?php
    $service_id = $_GET['service'];
    $date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
    $service_mapping = [
        1 => 'OPD ADULTS',
        2 => 'CPN',
        3 => 'IPD',
        4 => 'PF',
        5 => 'Maternity',
        6 => 'ARV',
        7 => 'OPD KIDS',
        8 => 'SURGERY',
        9 => 'DENTISTRY',
        10 => 'NCDs',
        11 => 'MENTAL HEALTH',
        // 12 => 'BABYL',
        13 => 'EMERGENCY',
        14 => 'ECHOGRAPHY',
        15 => 'PHYSIOTHERAPY',
        0 => 'NONE'
    ];

    $service_name = isset($service_mapping[$service_id]) ? $service_mapping[$service_id] : 'Unknown Service';
    ?>

    <h3>Clients for Service: <?php echo $service_name; ?> on <?php echo $date_filter; ?></h3>

    <div class="search-container">
        <input type="text" id="search-client" class="search-input" placeholder="Search by Client ID"
            onkeyup="searchClient()">
    </div>

    <table class="table table-bordered ">
        <thead class="table-secondary">
            <tr>
                <th>No</th>
                <th>CLIENT ID</th>
                <th>BENEFICIARY</th>
                <th>INSURANCE</th>
                <th>DATE</th>
                <th>SERVICE</th>
                <th>RECORDS</th>
            </tr>
        </thead>
        <tbody id="clients-table">
            <?php
            $i = 0;

            $med = "SELECT DISTINCT orders.client_id, patients.beneficiary, patients.insurance, orders.date, orders.service
                    FROM orders 
                    JOIN patients ON orders.client_id = patients.patient_id 
                    WHERE orders.service = '$service_id' 
                    AND orders.date = '$date_filter' 
                    ORDER BY orders.date";

            $retvalmed = mysqli_query($link, $med);
            if (!$retvalmed) {
                die('Could not get data: ' . mysqli_error($link));
            }

            while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                $i++;
                $client = $rowmed['patient_id'];
                $ben = $rowmed['beneficiary'];
                $serv = $rowmed['service'];
                $insur = $rowmed['insurance'];
                $datex = $rowmed['date'];

                $service_name = isset($service_mapping[$serv]) ? $service_mapping[$serv] : 'UNKNOWN';

                echo '<tr class="client-row" data-client-id="' . $client . '">';
                echo '<td>' . $i . '</td>';
                echo '<td>' . $client . '</td>';
                echo '<td>' . $ben . '</td>';
                echo '<td>' . $insur . '</td>';
                echo '<td>' . $datex . '</td>';
                echo '<td class="service-column" id="service-' . $client . '" data-client="' . $client . '" data-service="' . $serv . '">
                        <span class="service-name">' . $service_name . '</span>
                        <div class="dropdown" style="display:none;">
                            <select class="service-select" onchange="updateService(this)">
                                <option value="">Select Service</option>';
                foreach ($service_mapping as $key => $service) {
                    $selected = ($key == $serv) ? 'selected' : '';
                    echo "<option value=\"$key\" $selected>$service</option>";
                }
                echo '    </select>
                        </div>
                      </td>';

                echo '<td><button class="btn btn-success btn-sm" onclick="toggleServiceDropdown(' . $client . ')">UPDATE</button></td>';
                echo '</tr>';
            }
            ?>
        </tbody>
    </table>
</div>

<script>
    // Function to toggle the service dropdown
    function toggleServiceDropdown(clientId) {
        var serviceCell = document.getElementById('service-' + clientId);
        var serviceName = serviceCell.querySelector('.service-name');
        var dropdown = serviceCell.querySelector('.dropdown');

        if (dropdown.style.display === 'none') {
            serviceName.style.display = 'none'; // Hide the service name
            dropdown.style.display = 'block'; // Show the dropdown
        } else {
            serviceName.style.display = 'block'; // Show the service name
            dropdown.style.display = 'none'; // Hide the dropdown
        }
    }

    // Function to handle service selection and update
    function updateService(selectElement) {
        var client_id = selectElement.closest('td').getAttribute('data-client');
        var new_service = selectElement.value;

        if (new_service && client_id) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'service_update.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                if (xhr.status === 200) {
                    alert('Service updated successfully!');
                    window.location.href = 'user_service_display.php';
                } else {
                    alert('Error updating service');
                }
            };
            xhr.send('client=' + client_id + '&service=' + new_service);
        }
    }

    // Function to search for client by client ID
    function searchClient() {
        var input = document.getElementById('search-client').value.toLowerCase();
        var rows = document.querySelectorAll('.client-row');

        rows.forEach(function(row) {
            var clientId = row.getAttribute('data-client-id');
            if (clientId && clientId.toString().includes(input)) {
                row.style.display = ''; // Show row if it matches search
            } else {
                row.style.display = 'none'; // Hide row if it doesn't match
            }
        });
    }
</script>

</body>

</html>