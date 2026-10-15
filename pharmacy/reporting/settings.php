<head>
    <meta charset="utf-8">
    <title>Laboratory - Home</title>
    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
    <script src="../../bootstrap/js/jquery.min.js"></script>
    <script src="../../bootstrap/js/bootstrap.min.js"></script>
    <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../../css/sidenav-home.css">
    <link rel="stylesheet" href="../../css/home-sidenav.css">
    <?php
    session_start();
    include('../../link.php');
    $user_id = $_SESSION['user_id'];
    ?>

<body>
    <?php include "../section/sidenav-reporting.html"; ?>
    <div class="container-fluid">
        <div class="container" style="height: 95vh; overflow: auto;">
            <!-- header section -->
            <?php
            require "../../php/header.php";
            createHeaderPharmacy('home', $_SESSION['name'], $_SESSION['post']);
            ?>

            <body>
                <div class="container mt-4">
                    <div class="row g-4">
                        <!-- IFRAME COLUMN -->
                        <div class="col-md-4">
                            <iframe src="internal.php" class="w-100"
                                style="height: 287px; background-color: #EBEBEB; border: 1px solid #ccc;">
                            </iframe>
                        </div>

                        <!-- TABLE COLUMN -->
                        <div class="col-md-8">
                            <div class="mb-2">
                                <button class="btn btn-outline-primary"
                                    onclick="openCity(event, 'London')">Address</button>
                            </div>

                            <div id="London" class="tabcontent">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover table-sm align-middle text-center"
                                        style="font-size: 14px;">
                                        <thead class="table-light">
                                            <tr>
                                                <th>District</th>
                                                <th>Hospital</th>
                                                <th>Health center</th>
                                                <th>Titulaire's Phone</th>
                                                <th>Accountant's Phone</th>
                                                <th>Store Manager's Phone</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            if (isset($_POST['delete'])) {
                                                mysqli_query($link, "TRUNCATE address");
                                            }

                                            $med1 = "SELECT * FROM address";
                                            $retvalmed1 = mysqli_query($link, $med1);

                                            if (!$retvalmed1) {
                                                die('Could not get data: ' . mysqli_error($link));
                                            }

                                            while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
                                                echo '<tr>';
                                                echo '<td>' . $rowmed1['district'] . '</td>';
                                                echo '<td>' . $rowmed1['hospital'] . '</td>';
                                                echo '<td>' . $rowmed1['hc'] . '</td>';
                                                echo '<td>' . $rowmed1['titulaire'] . '</td>';
                                                echo '<td>' . $rowmed1['comptable'] . '</td>';
                                                echo '<td>' . $rowmed1['comptable'] . '</td>';
                                                echo '<td>';
                                                echo '<form action="settings.php" method="post" onsubmit="return confirm(\'Are you sure?\')">';
                                                echo '<input type="hidden" name="delete" value="delete" />';
                                                echo '<button type="submit" class="btn btn-sm btn-danger">x</button>';
                                                echo '</form>';
                                                echo '</td>';
                                                echo '</tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                function openCity(evt, cityName) {
                    var i, tabcontent, tablinks;
                    tabcontent = document.getElementsByClassName("tabcontent");
                    for (i = 0; i < tabcontent.length; i++) {
                        tabcontent[i].style.display = "none";
                    }
                    tablinks = document.getElementsByClassName("tablinks");
                    for (i = 0; i < tablinks.length; i++) {
                        tablinks[i].className = tablinks[i].className.replace(" active", "");
                    }
                    document.getElementById(cityName).style.display = "block";
                    evt.currentTarget.className += " active";
                }
                </script>
            <?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
            </body>