<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Pharmacy - Pointage</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <script src="../bootstrap/js/jquery.min.js"></script>
    <script src="../bootstrap/js/bootstrap.min.js"></script>
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../css/home.css">

    <style>
        body {
            margin: 0;
            padding: 0;
            background-image: url('../img/31.jpg');
            background-size: cover;
            background-attachment: fixed;
            font-family: 'Arial', sans-serif;
        }
    </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>

    <div class="container-fluid bg-info">
        <div class="container">
            <!-- header section -->
            <?php
            session_start();
            include __DIR__ . '/../link.php';
            include __DIR__ . '/../link1.php';
            require "../php/header.php";
            require "section/manage_pointage.php";
            require "php/manage_pointage.php";
            createHeaderPointage('home', $_SESSION['name'], $_SESSION['post']);

            // include __DIR__ . '/../link.php';

            if (isset($_POST['code'], $_POST['date'], $_POST['pharmacy'])) {
                $id = $_POST['code'];
                $datee = $_POST['date'];
                $phramacy = $_POST['pharmacy'];
                mysqli_query($link, "UPDATE orders SET done ='$phramacy'  WHERE client_id ='$id' AND date='$datee' AND type='med'"); //update the stock qtty
                mysqli_query($link, "UPDATE orders SET done ='$phramacy'  WHERE client_id ='$id' AND date='$datee' AND type='consommable'"); //update the stock qtty
            }

            ?>
            <!-- header section end -->
            <!-- content section -->
            <div class="row">
                <div class="col-md-4 col-sm-12 sidebar">
                    <!-- side bar section -->
                    <?php include __DIR__ . '/../lib/section/inservice.php'; ?>
                    <!-- side bar section end -->
                    <?php
                    // Define two DateTime objects
                    $dateTime1 = new DateTime('2024-04-22 1:07:55');
                    $dateTime2 = new DateTime();

                    // Calculate the difference
                    $difference = $dateTime1->diff($dateTime2);

                    // Output the difference
                    // echo $difference->format('%H:%i');
                    if (isset($_POST['submit'])) {
                        $date = $_GET["date"];
                        $code = $_GET["code"];
                        $insu = $_GET["insu"];
                        $pending = $_GET["pending"];
                        $service = $_GET["service"];
                    } elseif (isset($_POST['search'])) {
                        $date = $_POST["date"];
                        $code = $_POST["code"];
                        $insu = $_POST["insu"];
                        $pending = $_POST["pending"];
                        // echo 'kkkkkkkkkkkkk'.$date.',,,'.$insu;
                    } else {
                        $date = date('Y-m-d');
                        $code = 0;
                        $insu = "";
                        $pending = 0;
                    }
                    ?>
                </div>
                <div class="col-md-8 col-sm-12 mainContent">
                    <!-- main content section -->
                    <div class="row">
                        <div class="col-md-12 border border-light">
                            <!-- from section folder manage_pointage file-->
                            <?php
                            if (empty($pending))
                                $pending = 0;
                            identification($code, $date, $pending, $link);
                            diag_nurse($code, $link);

                            // Query to get the current database name
                            $result = $link->query("SELECT DATABASE()");

                            // Fetch the result
                            $row = $result->fetch_row();
                            $current_db = $row[0];

                            // echo "Currently selected database: " . $current_db;
                            ?>
                            <!-- </div> -->
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-11 m-2 bg-light">
                            <div class="row rounded border border-info" style="height: 400px;">
                                <?php if (paid($link, $code, $date) == 0) { ?>
                                    <div class="col-md-6 border border-secondary" style="overflow: auto; height:400px;">
                                        <label class="shadow p-2 bg-info rounded" for="">
                                            <font size=+2>Medicaments</font>
                                        </label>
                                        <!-- this function from php folder manage_pointage file-->
                                        <?php medicaments($link, $code, $date, $insu); ?>
                                    </div>
                                    <div class="col-md-6 border border-secondary" style="overflow: auto; height:400px;">
                                        <label class="shadow p-2 bg-info rounded" for="">
                                            <font size=+2>Consommables</font>
                                        </label>
                                        <!-- this function from php folder manage_pointage file-->
                                        <?php consommables($link, $code, $date, $insu); ?>
                                    </div>
                                <?php } else { ?>
                                    <div class="col-md-12 border border-secondary" style="overflow: auto; height:400px;">
                                        <label class="shadow m-4 p-2 bg-danger rounded" for="">
                                            <font size=+2 color=white>Not PAID (return to reception first to pay)</font>
                                        </label>
                                    </div>
                                <?php } ?>

                            </div>
                            <div class="row">
                                <div class="col-md-2 mt-3">
                                    <form action="" method="POST">
                                        <input type="hidden" class="form-control" value="2" name="pharmacy"
                                            placeholder="qtty">
                                        <input type="hidden" class="form-control" value="<?php echo $code ?> "
                                            name="code" placeholder="qtty <?php echo $id ?>">
                                        <input type="hidden" class="form-control" value="<?php echo $date ?>"
                                            name="date" placeholder="qtty <?php echo $date ?>">
                                        <?php if ($current_db != 'remerakgl' && paid($link, $code, $date) == 0) { ?>
                                            <button class="btn btn text-white" style="background: indigo;"
                                                type="submit">Confirm</button>
                                        <?php } else {
                                            if ($insu != 'MUSA' && paid($link, $code, $date) == 0)
                                                echo '<button class="btn btn text-white" style="background: indigo;" type="submit">Confirm</button>';
                                        }
                                        ?>

                                    </form>

                                </div>
                                <div class="col-md-3 mt-3">
                                    <?php
                                    if (!empty($code)) {
                                        $products = "SELECT MAX(voucher_no) AS voucher, printed, service FROM orders WHERE client_id=$code AND date='$date' GROUP BY printed,service";
                                        $retval = mysqli_query($link, $products);
                                        if (!$retval) {
                                            die('Could not get data: ' . mysqli_error($link));
                                        }
                                        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                            $vn = $row['voucher'];
                                            $printed = $row['printed'];
                                            $serv = $row['service'];
                                            $rtvalmed = mysqli_query($link, "SELECT dc.client_id 
												FROM diag_client dc
												LEFT JOIN patients p ON p.patient_id = dc.client_id
												WHERE dc.client_id = $code 
													AND dc.date = '$date'");
                                            if (!$rtvalmed) {
                                                die('Could not get data: ' . mysqli_error($link));
                                            }
                                            if (mysqli_num_rows($rtvalmed) > 0) {
                                                if ($insu == 'MUSA' && paid($link, $code, $date) == 0) {
                                                    if(isset($service) ){
                                                        echo '<form action="../app/views/forms/form_copy_nurse.php?client_id=' . $code . '&date=' . $date . '&vn=' . $vn . '&service=' . $service . '" target="_blank" method="POST">';
                                                    }else{
                                                        echo '<form action="../app/views/forms/form_copy_nurse.php?client_id=' . $code . '&date=' . $date . '&vn=' . $vn . '&service=' . $serv . '" target="_blank" method="POST">';
                                                    }
                                                    echo '<input type="hidden" class="form-control" value="2" name="pharmacy" placeholder="qtty">';
                                                    echo '<input type="hidden" class="form-control" value="' . $code . ' " name="code">';
                                                    echo '<input type="hidden" class="form-control" value="' . $date . '" name="date">';
                                                    // echo '&nbsp;<a style="background-color:#fff;position:relative;right:0px;" href="../app/views/forms/form_copy_nurse.php?client_id=' . $code . '&date=' . $date . '&vn=' . $vn . '" target="_blank">';

                                                    if ($printed == 0) {
                                                        echo '<button class="btn btn-primary text-white">PRINT MUSA-FICHE</button>';
                                                    } else {
                                                        echo '<button class="btn btn-success text-white">MUSA-FICHE PRINTED</button>';
                                                    }
                                                    // echo '</a>';
                                                    echo '</form>';
                                                }
                                            } else {
                                                if ($insu == 'MUSA') {
                                                    echo '&nbsp;<button onclick="nodiag()" class="btn btn-danger text-white">PRINT MUSA-FICHE</button>';
                                                }
                                            }
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.getElementById('tableBody');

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

        function nodiag() {
            alert('No Diagnostics !');
        }

        function openModal() {
            document.getElementById('myModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('myModal').style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target === document.getElementById('myModal')) {
                closeModal();
            }
        };
    </script>
    <script type="text/javascript" src="../js/jquery.js"></script>
    <script type="text/javascript" src="../js/bootstrap.js"></script>
</body>

</html>