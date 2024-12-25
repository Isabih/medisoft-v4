<?php include('head.php'); ?>
<title>.::SERVICE::.</title>
<?php include('navbar.php'); ?>

<head>
    <style>
        .service-card {
            width: 100%;
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .service-card h3 {
            text-align: center;
            margin-bottom: 20px;
            font-size: 24px;
        }

        .service-badges {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            justify-items: center;
        }

        .badge {
            padding: 10px;
            border-radius: 5px;
            background-color: #007bff;
            color: white;
            font-weight: bold;
            font-size: 16px;
            text-align: center;
            cursor: pointer;
            width: 100%;
            max-width: 180px;
        }

        .badge:hover {
            background-color: #0056b3;
            /* Darken on hover */
        }

        .badge.service-1 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* OPD ADULTS */
        .badge.service-2 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* CPN */
        .badge.service-3 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* IPD */
        .badge.service-4 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* PF */
        .badge.service-5 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* Maternity */
        .badge.service-6 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* ARV */
        .badge.service-7 {
            background-color: rgb(161, 181, 201);
            color: #000;
        }

        /* OPD KIDS */
        .badge.service-8 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* SURGERY */
        .badge.service-9 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* DENTISTRY */
        .badge.service-10 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* NCDs */
        .badge.service-11 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* MENTAL HEALTH */
        .badge.service-13 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* BABYL */
        .badge.service-14 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* BABYL */
        .badge.service-15 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* BABYL */
        .badge.service-0 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* NONE */
    </style>
</head>

<body>
    <div class="service-card">
        <h3>Clients per Services for <?php echo isset($_GET['date']) ? $_GET['date'] : date('Y-m-d'); ?></h3>

        <form method="GET" action="" class="mb-4">
            <label for="date" class="form-label">Select Date</label>
            <input type="date" id="date" name="date" class="form-control"
                value="<?php echo isset($_GET['date']) ? $_GET['date'] : date('Y-m-d'); ?>" />
            <button type="submit" class="btn btn-primary mt-2">OK</button>
        </form>

        <div class="service-badges">
            <?php
            $selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

            $med = "SELECT orders.service, COUNT(DISTINCT orders.client_id) AS client_count 
                    FROM orders WHERE orders.date = '$selected_date' GROUP BY orders.service ORDER BY orders.service";
            $retvalmed = mysqli_query($link, $med);
            if (!$retvalmed) {
                die('Could not get data: ' . mysqli_error($link));
            }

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

            $client_counts = [];

            while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                $service_id = $rowmed['service'];
                $client_counts[$service_id] = $rowmed['client_count'];
            }

            foreach ($service_mapping as $service_id => $service_name) {
                $client_count = isset($client_counts[$service_id]) ? $client_counts[$service_id] : 0;

                echo "<span class='badge service-{$service_id}' onclick='location.href=\"user_service.php?service={$service_id}&date={$selected_date}\"'>
                        {$service_name}: {$client_count} 
                      </span>";
            }
            ?>
        </div>
    </div>

    <!-- Script to handle clicking -->
    <script>
        function goToServiceClients(serviceId, selectedDate) {
            window.location.href = 'user_service.php?service=' + serviceId + '&date=' + selectedDate;
        }
    </script>
</body>