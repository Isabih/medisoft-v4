<?php
include('../../link.php');
include('../../link1.php');

?>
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
  function caisse($date1, $date2)//show cash  in hands 
  {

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
      $total2 = $row['unityp'] * $row['quantity'];
      $gtotal += $total2;
    }
    if ($gtotal > 0)
      echo $gtotal . '  FRW';
    else
      echo 0;
    $t = $gtotal;
    $_SESSION['tcashier'] = $t;
  }// end of show cash  in hands
  function dette($date1, $date2)//show cash  in dettes
  {

    $gtotal = 0;
    $products = "SELECT SUM(reste) AS total_dette FROM dettes2 WHERE  date BETWEEN '$date1' AND '$date2'";
    $retval = mysqli_query($con, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($con));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $total_dettes = $row['total_dette'];
    }
    if ($total_dettes > 0)
      echo $total_dettes . '  FRW';
    else
      echo 0;
    $_SESSION['tdette'] = $total_dettes;
  } //end of show cash  in dettes
  function item($p11, $p22, $item) //filter by item
  {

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
  

  // Weekly totals: Monday–Sunday
  $weeklyQuery = "SELECT DAYOFWEEK(date) as day, SUM(o.unityp * o.quantity) as total 
    FROM orders o 
    INNER JOIN receipts r ON o.order_id = r.order_id 
    WHERE r.active NOT IN (0,2) 
    AND YEARWEEK(o.date, 1) = YEARWEEK(CURDATE(), 1)
    GROUP BY DAYOFWEEK(date)";

  $weeklyData = array_fill(1, 7, 0); // 1=Sunday to 7=Saturday
  $result = mysqli_query($con, $weeklyQuery);
  while ($row = mysqli_fetch_assoc($result)) {
    $weeklyData[$row['day']] = (int) $row['total'];
  }

  // Monthly totals for the year
  $monthlyQuery = "SELECT MONTH(date) as month, SUM(o.unityp * o.quantity) as total 
    FROM orders o 
    INNER JOIN receipts r ON o.order_id = r.order_id 
    WHERE r.active NOT IN (0,2) 
    AND YEAR(date) = YEAR(CURDATE()) 
    GROUP BY MONTH(date)";

  $monthlyData = array_fill(1, 12, 0); // Jan–Dec
  $result = mysqli_query($con, $monthlyQuery);
  while ($row = mysqli_fetch_assoc($result)) {
    $monthlyData[$row['month']] = (int) $row['total'];
  }

  ?>

</head>

<body>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
    <div class="bg-white p-6 rounded-lg shadow">
      <h3 class="text-gray-700 text-lg font-semibold mb-2">Total in Caisse</h3>
      <p class="text-2xl font-bold text-blue-600">
        <?= number_format($_SESSION['tcashier'] ?? 0) ?> FRW
      </p>
    </div>
    <div class="bg-white p-6 rounded-lg shadow">
      <h3 class="text-gray-700 text-lg font-semibold mb-2">Debts</h3>
      <p class="text-2xl font-bold text-red-600">
        <?= number_format($_SESSION['tdette'] ?? 0) ?> FRW
      </p>
    </div>
    <div class="bg-white p-6 rounded-lg shadow">
      <h3 class="text-gray-700 text-lg font-semibold mb-2">Total</h3>
      <p class="text-2xl font-bold text-green-600">
        <?= number_format(($_SESSION['tcashier'] ?? 0) + ($_SESSION['tdette'] ?? 0)) ?> FRW
      </p>
    </div>
  </div>

  

<?php
if (isset($_POST['p1']) && ($_POST['p2'])) {
  $p1 = $_POST['p1'];
  $p2 = $_POST['p2'];
}


  ?>
  <?php if (!empty($p1)) { period($p1, $p2); } ?>

  <div class="bg-white p-6 rounded-xl shadow border border-gray-200 max-w-3xl mx-auto">

    <h3 class="text-xl font-semibold mb-4 flex items-center text-gray-700">
      <i class="fas fa-filter text-blue-500 mr-2"></i> Filter by Date
    </h3>

    <form action="globalx.php" method="post" class="flex flex-col md:flex-row items-center gap-4 mb-6">
      <div class="flex items-center gap-2">
        <label class="text-sm font-medium text-gray-600">From:</label>
        <input type="date" name="p1" value="<?php echo htmlspecialchars($p1); ?>"
          class="border rounded px-2 py-1 text-sm" />
      </div>
      <div class="flex items-center gap-2">
        <label class="text-sm font-medium text-gray-600">To:</label>
        <input type="date" name="p2" value="<?php echo htmlspecialchars($p2); ?>"
          class="border rounded px-2 py-1 text-sm" />
      </div>
      <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-1 rounded text-sm shadow">
        <i class="fas fa-check-circle mr-1"></i> OK
      </button>
    </form>

    <?php if (!empty($p1)) {
      period($p1, $p2);
    } ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-lg font-medium">
      <div class="flex items-center justify-between bg-blue-100 p-4 rounded-lg">
        <span class="flex items-center text-blue-800">
          <i class="fas fa-cash-register mr-2"></i> Total in Caisse
        </span>
        <span class="font-semibold text-blue-900">
          <?php if (!empty($p1))
            caisse($p1, $p2); ?>
        </span>
      </div>

      <div class="flex items-center justify-between bg-red-100 p-4 rounded-lg">
        <span class="flex items-center text-red-800">
          <i class="fas fa-money-bill-wave mr-2"></i> Debts
        </span>
        <span class="font-semibold text-red-900">
          <?php if (!empty($p1))
            dette($p1, $p2); ?>
        </span>
      </div>
    </div>

    <div class="mt-6 p-4 bg-green-100 rounded-lg flex items-center justify-between text-lg font-bold text-green-800">
      <span class="flex items-center">
        <i class="fas fa-coins mr-2"></i> TOTAL
      </span>
      <span>
        <?php
        if (!empty($p1)) {
          echo ($_SESSION['tcashier'] + $_SESSION['tdette']) . ' FRW';
        }
        ?>
      </span>
    </div>

  </div>



  <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-4">

    <!-- DETAILS OF ALL INCOME -->
    <div class="bg-white border border-blue-400 shadow-md rounded-xl p-6">
      <h2 class="text-xl font-semibold text-center text-blue-600 mb-4 flex items-center justify-center">
        <i class="fas fa-coins mr-2"></i> Details of All Income
      </h2>

      <form action="globalx.php" method="post" class="flex flex-col md:flex-row items-center justify-center gap-3 mb-4">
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
        <div class="text-center mt-2">
          <a href="analysis.php?p1=<?php echo $p11 ?>&p2=<?php echo $p22 ?>" target="_blank"
            class="inline-block bg-indigo-500 hover:bg-indigo-600 text-white px-4 py-1 rounded shadow text-sm">
            <i class="fas fa-chart-line mr-1"></i> Details
          </a>
        </div>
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

    // Weekly Chart
    const weeklyChart = new Chart(document.getElementById('weeklyChart').getContext('2d'), {
      type: 'line',
      data: {
        labels: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
        datasets: [{
          label: 'Weekly Income (FRW)',
          data: <?= json_encode(array_values($weeklyData)) ?>,
          fill: true,
          borderColor: '#10b981',
          backgroundColor: 'rgba(16, 185, 129, 0.2)',
          tension: 0.4
        }]
      }
    });

    // Monthly Chart
    const monthlyChart = new Chart(document.getElementById('monthlyChart').getContext('2d'), {
      type: 'bar',
      data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        datasets: [{
          label: 'Monthly Income (FRW)',
          data: <?= json_encode(array_values($monthlyData)) ?>,
          backgroundColor: '#6366f1'
        }]
      }
    });
  </script>

</body>

</html>