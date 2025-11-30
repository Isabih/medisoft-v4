<!DOCTYPE html
    PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
    <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link href="dist/css/style.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />


    <title>.::MEDICAMENTS</title>
    <?php
    include(__DIR__ . '/../../link.php');
    include(__DIR__ . '/../../link1.php');

    session_start();
    if (!$_SESSION['valid_user']) {
        header("Location: login.php");
        exit;
    }

    if (isset($_POST['p1']) && ($_POST['p2']))//get selected dates
    {
        $p1 = $_POST['p1'];
        $p2 = $_POST['p2'];
    }
    function period($p1, $p2)// displays selected dates
    {
        echo '<h3>' . $p1 . '_____' . $p2 . '</h3>';
    }
    // function caisse($date1, $date2)//show cash  in hands 
    // {
    //     include(__DIR__ . '/../../link1.php');
    //     // echo $date1 . '_____' . $date2;
    //     $gtotal = 0;
    //     $products = "SELECT o.unityp, o.quantity 
    //   FROM orders o
    //   INNER JOIN receipts r ON o.order_id = r.order_id 
    //   WHERE o.date BETWEEN '$date1' AND '$date2' AND r.active NOT IN(0,2)";
    //     $retval = mysqli_query($con, $products);
    //     if (!$retval) {
    //         die('Could not get data: ' . mysqli_error($con));
    //     }
    //     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    //         $total2 = $row['unityp'] * $row['quantity'];
    //         $gtotal += $total2;
    //     }
    //     if ($gtotal > 0)
    //         echo $gtotal . '  FRW';
    //     else
    //         echo 0;
    //     $t = $gtotal;
    //     return $_SESSION['tcashier'] = $t;
    
    // }// end of show cash  in hands
    
    function caisse($date1, $date2)
    {
        include(__DIR__ . '/../../link1.php');
        $gtotal = 0;
        $products = "SELECT o.unityp, o.quantity 
      FROM orders o
      INNER JOIN receipts r ON o.order_id = r.order_id 
      WHERE o.date BETWEEN '$date1' AND '$date2' AND r.active NOT IN(0,2)";
        $retval = mysqli_query($con, $products);
        if (!$retval) {
            die('Could not get data: ' . mysqli_error($con));
        }
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $gtotal += $row['unityp'] * $row['quantity'];
        }
        $_SESSION['tcashier'] = $gtotal;
        return $gtotal;
    }

    // 
    function dette($date1, $date2)
    {
        include(__DIR__ . '/../../link1.php');
        $total_dettes = 0;
        $query = "SELECT SUM(reste) AS total_dette FROM dettes2 WHERE date BETWEEN '$date1' AND '$date2'";
        $retval = mysqli_query($con, $query);
        if (!$retval) {
            die('Could not get data: ' . mysqli_error($con));
        }
        if ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $total_dettes = $row['total_dette'] ?? 0;
        }
        $_SESSION['tdette'] = $total_dettes;
        return $total_dettes;
    }

    function item($p11, $p22, $item) //filter by item
    {
        include(__DIR__ . '/../../link1.php');

        $gtotal = 0;
        $number = 0;
        $products = "SELECT o.unityp, o.quantity 
      FROM orders o
      INNER JOIN receipts r ON o.order_id = r.order_id 
      WHERE o.date BETWEEN '$p11' AND '$p22' AND r.active NOT IN(0,2)";
        $retval = mysqli_query($con, $products);
        if (!$retval) {
            die('Could not get data: ' . mysqli_error($con));
        }
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $total2 = $row['unityp'] * $row['quantity'];
            $gtotal += $total2;
            $number += $row['quantity'];
        }
        if ($gtotal > 0)
            echo '<strong>' . $item . '</strong>(<font color="#FF0000"><strong>' . $number . '</strong></font>):<strong>' . $gtotal . '</strong>  FRW';
        else
            echo '0';
    }// end of filter by item
    

    // Weekly Income
    $weeklyQuery = "SELECT DAYOFWEEK(date) AS day, SUM(unitp * qtty) AS total FROM receipt WHERE active = 1 AND YEARWEEK(date, 1) = YEARWEEK(CURDATE(), 1) GROUP BY DAYOFWEEK(date)";
    $weeklyResult = mysqli_query($con, $weeklyQuery);
    $weeklyData = array_fill(1, 7, 0);
    while ($row = mysqli_fetch_assoc($weeklyResult)) {
        $weeklyData[$row['day']] = $row['total'];
    }

    // Monthly Income
    $monthlyQuery = "SELECT MONTH(date) AS month, SUM(unitp * qtty) AS total FROM receipt WHERE active = 1 AND YEAR(date) = YEAR(CURDATE()) GROUP BY MONTH(date)";
    $monthlyResult = mysqli_query($con, $monthlyQuery);
    $monthlyData = array_fill(1, 12, 0);
    while ($row = mysqli_fetch_assoc($monthlyResult)) {
        $monthlyData[$row['month']] = $row['total'];
    }



<<<<<<< HEAD
    session_start();
    if (!$_SESSION['valid_user']) {
        header("Location: login.php");
        exit;
    }

    $p1 = $_POST['p1'] ?? date('Y-m-01');
    $p2 = $_POST['p2'] ?? date('Y-m-d');

    // Total in Caisse
    $cashQuery = "SELECT SUM(unitp * qtty) AS total FROM receipt WHERE active = 1 AND date BETWEEN '$p1' AND '$p2'";
    $cashResult = mysqli_query($con, $cashQuery);
    $cashRow = mysqli_fetch_assoc($cashResult);
    $tcashier = 125000;

    // Total Debts
    $debtQuery = "SELECT SUM(unitp * qtty) AS total FROM receipt WHERE active = 2 AND date BETWEEN '$p1' AND '$p2'";
    $debtResult = mysqli_query($con, $debtQuery);
    $debtRow = mysqli_fetch_assoc($debtResult);
    $tdette = $debtRow['total'] ?? 0;

    $_SESSION['tcashier'] = $tcashier;
    $_SESSION['tdette'] = $tdette;

    // Weekly Income
    $weeklyQuery = "SELECT DAYOFWEEK(date) AS day, SUM(unitp * qtty) AS total FROM receipt WHERE active = 1 AND YEARWEEK(date, 1) = YEARWEEK(CURDATE(), 1) GROUP BY DAYOFWEEK(date)";
    $weeklyResult = mysqli_query($con, $weeklyQuery);
    $weeklyData = array_fill(1, 7, 0);
    while ($row = mysqli_fetch_assoc($weeklyResult)) {
        $weeklyData[$row['day']] = $row['total'];
    }

    // Monthly Income
    $monthlyQuery = "SELECT MONTH(date) AS month, SUM(unitp * qtty) AS total FROM receipt WHERE active = 1 AND YEAR(date) = YEAR(CURDATE()) GROUP BY MONTH(date)";
    $monthlyResult = mysqli_query($con, $monthlyQuery);
    $monthlyData = array_fill(1, 12, 0);
    while ($row = mysqli_fetch_assoc($monthlyResult)) {
        $monthlyData[$row['month']] = $row['total'];
    }

    $tcashier = 150000;  // Dummy total cash
    $tdette = 50000;     // Dummy debts

    $weeklyData = [0, 10000, 15000, 20000, 18000, 12000, 22000]; // Sun to Sat
    $monthlyData = [10000, 12000, 18000, 15000, 20000, 22000, 25000, 23000, 24000, 26000, 28000, 30000];
    ?>

=======
    // Get or set default dates
    $p1 = $_POST['p1'] ?? date('Y-m-01'); // default: start of current month
    $p2 = $_POST['p2'] ?? date('Y-m-d');  // default: today
    
    ?>
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd

</head>

<body>



    <!-- Filter form on top -->
    <div class=" mx-auto p-6 bg-white rounded-lg shadow-lg">
        <form action="" method="post" class="flex flex-col md:flex-row items-center gap-4 mb-6">
            <label class="text-sm font-medium text-gray-600">From:</label>
            <input type="date" name="p1" value="<?= htmlspecialchars($p1) ?>"
                class="border rounded px-2 py-1 text-sm" />

            <label class="text-sm font-medium text-gray-600">To:</label>
            <input type="date" name="p2" value="<?= htmlspecialchars($p2) ?>"
                class="border rounded px-2 py-1 text-sm" />

            <button type="submit"
                class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-1 rounded text-sm shadow flex items-center">
                <i class="fas fa-check-circle mr-1"></i> Filter
            </button>
        </form>

        <!-- <?php
        $cashInCaisse = caisse($p1, $p2);
        $debtTotal = dette($p1, $p2);
        ?> -->


        <!-- Cards container -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Total in Caisse card -->
            <div class="bg-blue-100 p-6 rounded-lg shadow flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-cash-register text-blue-600 text-3xl"></i>
                    <div>
                        <p class="text-sm font-semibold text-blue-700">Total in Caisse</p>
                        <p class="text-xl font-bold text-blue-900">
                            <?= $cashInCaisse = caisse($p1, $p2);//number_format($_SESSION['tcashier'] ?? 0) ?> FRW
                        </p>
                    </div>
                </div>
            </div>

            <!-- Debts card -->
            <div class="bg-red-100 p-6 rounded-lg shadow flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-money-bill-wave text-red-600 text-3xl"></i>
                    <div>
                        <p class="text-sm font-semibold text-red-700">Debts</p>
                        <p class="text-xl font-bold text-red-900"><?= $debtTotal = dette($p1, $p2); ?> FRW
                        </p>
                    </div>
                </div>
            </div>

            <!-- Total card -->
            <div class="bg-green-100 p-6 rounded-lg shadow flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-coins text-green-700 text-3xl"></i>
                    <div>
                        <p class="text-sm font-semibold text-green-800">TOTAL</p>
                        <p class="text-xl font-bold text-green-900">
                            <?= $cashInCaisse = caisse($p1, $p2) + $debtTotal = dette($p1, $p2); ?> FRW
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>





    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-4">

        <!-- DETAILS OF ALL INCOME -->
        <div class="bg-white border border-blue-400 shadow-md rounded-xl p-6">
            <h2 class="text-xl font-semibold text-center text-blue-600 mb-4 flex items-center justify-center">
                <i class="fas fa-coins mr-2"></i> Details of All Income
            </h2>

            <form action="globalx.php" method="post"
                class="flex flex-col md:flex-row items-center justify-center gap-3 mb-4">
                <?php
                $products = "SELECT DISTINCT item FROM receipt ORDER BY item ASC";
                $retval = mysqli_query($con, $products);
                if (!$retval) {
                    die('Could not get data: ' . mysqli_error($con));
                }
                while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                    echo '<input type="hidden" value="' . $row['item'] . '" name="item">';
                }
                ?>

                <label class="text-sm font-medium">From:</label>
                <input type="date" name="p11" value="<?php echo date('Y-m-d') ?>"
                    class="border rounded px-2 py-1 text-sm w-full md:w-auto" />
                <label class="text-sm font-medium">To:</label>
                <input type="date" name="p22" value="<?php echo date('Y-m-d') ?>"
                    class="border rounded px-2 py-1 text-sm w-full md:w-auto" />

                <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-1 rounded text-sm shadow">
                    <i class="fas fa-search mr-1"></i> OK
                </button>
            </form>

            <?php if (isset($_POST['p11']) && ($_POST['p22'])) {
                $p11 = $_POST['p11'];
                $p22 = $_POST['p22']; ?>
<<<<<<< HEAD
            <div class="text-center mt-2">
                <a href="analysis.php?p1=<?php echo $p11 ?>&p2=<?php echo $p22 ?>" target="_blank"
                    class="inline-block bg-indigo-500 hover:bg-indigo-600 text-white px-4 py-1 rounded shadow text-sm">
                    <i class="fas fa-chart-line mr-1"></i> Details
                </a>
            </div>
=======
                <div class="text-center mt-2">
                    <a href="analysis.php?p1=<?php echo $p11 ?>&p2=<?php echo $p22 ?>" target="_blank"
                        class="inline-block bg-indigo-500 hover:bg-indigo-600 text-white px-4 py-1 rounded shadow text-sm">
                        <i class="fas fa-chart-line mr-1"></i> Details
                    </a>
                </div>
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
            <?php } ?>
        </div>

        <!-- DATA COLLECTION TOOLS -->
        <div class="bg-white border border-gray-400 shadow-md rounded-xl p-6">
            <h2 class="text-xl font-semibold text-center text-gray-700 mb-4 flex items-center justify-center">
                <i class="fas fa-database mr-2"></i> Data Collection Tools
            </h2>

            <form action="cashier/cashier.php" method="POST" target="_blank"
                class="flex flex-col md:flex-row items-center justify-center gap-3">
                <label class="text-sm font-medium">Month:</label>
                <select name="period" class="border rounded px-2 py-1 text-sm w-full md:w-auto">
                    <?php
                    $retval = mysqli_query($link, "SELECT DISTINCT period FROM orders ORDER BY period DESC");
                    if (!$retval) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                        echo '<option value="' . $row['period'] . '">' . $row['period'] . '</option>';
                    }
                    ?>
                </select>

                <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-1 rounded text-sm shadow">
                    <i class="fas fa-check-circle mr-1"></i> OK
                </button>
            </form>
        </div>

    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-10">
        <!-- Graph 1: Caisse vs Debts -->
        <div class="bg-white p-4 rounded shadow">
            <canvas id="incomeChart" class="w-full h-64"></canvas>
        </div>

        <!-- Graph 2: Weekly Income -->
        <div class="bg-white p-4 rounded shadow">
            <canvas id="weeklyChart" class="w-full h-64"></canvas>
        </div>

        <!-- Graph 3: Monthly Income -->
        <div class="bg-white p-4 rounded shadow md:col-span-2">
            <canvas id="monthlyChart" class="w-full h-64"></canvas>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('incomeChart').getContext('2d');
        const incomeChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Caisse', 'Debts'],
                datasets: [{
                    label: 'Amount in FRW',
                    data: [<?= $_SESSION['tcashier'] ?? 0 ?>, <?= $_SESSION['tdette'] ?? 0 ?>],
                    backgroundColor: ['#3b82f6', '#ef4444'],
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Income Overview'
                    }
                }
            },
        });

        // Weekly Income
        const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
        new Chart(weeklyCtx, {
            type: 'line',
            data: {
                labels: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                datasets: [{
                    label: 'Weekly Income (FRW)',
                    data: <?= json_encode(array_values($weeklyData)) ?>,
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.2)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Weekly Income (Current Week)'
                    }
                }
            }
        });

        // Monthly Income
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Monthly Income (FRW)',
                    data: <?= json_encode(array_values($monthlyData)) ?>,
                    backgroundColor: '#3b82f6'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Monthly Income (Current Year)'
                    }
                }
            }
        });
    </script>

</body>

</html>