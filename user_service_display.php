<?php include(__DIR__ . '/head.php'); ?>
<title>.::SERVICE::.</title>
<?php include(__DIR__ . '/navbar.php'); ?>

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

        /* OPTHALMOLOGY */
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

        /* EMERGENCY */
        .badge.service-14 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* ECHOGRAPHY */
        .badge.service-15 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* PHYSIOTHERAPY */
        .badge.service-0 {
            background-color: rgb(111, 179, 247);
            color: #000;
        }

        /* NONE */

        /* .date-range-form {
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: center;
        } */
        .date-range-form {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 20px;
        }

        .form-control {
            width: 180px;
            /* Adjust width for better alignment */
        }

        .btn {
            padding: auto;
            font-size: 16px;
        }
    </style>
</head>

<body>
    <div class="service-card">
        <h3>Clients per Services from <?php echo isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d'); ?> to <?php echo isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d'); ?></h3>

        <form method="GET" action="" class="date-range-form">
            <label for="from_date" class="form-label">From </label>
            <input type="date" id="from_date" name="from_date" class="form-control" value="<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d'); ?>" />

            <label for="to_date" class="form-label">To </label>
            <input type="date" id="to_date" name="to_date" class="form-control" value="<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d'); ?>" />

            <button type="submit" class="btn btn-primary ml-2">OK</button>
        </form>

        <div class="service-badges">
            <?php
            $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d');
            $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

            $med = "SELECT orders.service, COUNT(DISTINCT orders.client_id) AS client_count FROM orders WHERE orders.date BETWEEN '$from_date' AND '$to_date' GROUP BY orders.service ORDER BY orders.service";
            $retvalmed = mysqli_query($link, $med);
            if (!$retvalmed) {
                die('Could not get data: ' . mysqli_error($link));
            }

            $service_mapping = [
                1 => 'OPD ADULTS',
                2 => 'CPN',
                3 => 'OPTHALMOLOGY',
                4 => 'PF',
                5 => 'Maternity',
                6 => 'ARV',
                7 => 'OPD KIDS',
                8 => 'SURGERY',
                9 => 'DENTISTRY',
                10 => 'NCDs',
                11 => 'MENTAL HEALTH',
                13 => 'EMERGENCY',
                14 => 'ECHOGRAPHY',
                15 => 'PHYSIOTHERAPY',
                19 => 'ASRH',
                0 => 'NONE'
            ];

            $client_counts = [];

            while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                $service_id = $rowmed['service'];
                $client_counts[$service_id] = $rowmed['client_count'];
            }

            // Display the service badges
            foreach ($service_mapping as $service_id => $service_name) {
                $client_count = isset($client_counts[$service_id]) ? $client_counts[$service_id] : 0;
                echo "<span class='badge service-{$service_id}' onclick='location.href=\"user_service.php?service={$service_id}&from_date={$from_date}&to_date={$to_date}\"'>
                        {$service_name}: {$client_count}
                      </span>";
            }
            ?>
        </div>
    </div>

    <!-- Script to handle clicking -->
    <script>
        function goToServiceClients(serviceId, fromDate, toDate) {
            window.location.href = 'user_service.php?service=' + serviceId + '&from_date=' + fromDate + '&to_date=' + toDate;
        }
    </script>
</body>