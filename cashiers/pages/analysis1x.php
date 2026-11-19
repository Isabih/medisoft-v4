<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}
?>
<?php
include('../../link.php');
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0);
$tdue = 0;
function gaby($insu, $code, $date, $cat)
{
  include('../../link1.php');
  $tottm = 0;
  $tot_insured = 0;
  $tot_not_insured = 0;
  $tot = 0;
  global $due;
  $due = 0;
  $histo = "SELECT * FROM orders WHERE client_id=$code AND date='$date' AND status !=1"; // get the date 
  $retval1 = mysqli_query($con, $histo);
  if (!$retval1) {
    die('Could not get data: ' . mysqli_error($con));
  }
  while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
    $verified = $row1['verified'];
    $item = $row1['item'];
    $type = $row1['type'];
    $qtty = $row1['quantity'];
    $order = $row1['order_id'];
    $unitp = $row1['unityp'];
    $tot += $row1['unityp'] * $qtty;

    if ($row1['insured'] == 1 && $insu !== 'MUSA' && $insu !== 'PRIVE') {
      $tot_insured += $row1['unityp'] * $qtty;
    }

    if ($row1['insured'] == 1 && $type == 'ambulance' && $cat == 1) {
      $tot_insured = 0;
    } elseif ($row1['insured'] == 1 && $type == 'ambulance' && $cat > 0 && $cat > 1 && $insu == 'MUSA') {
      $tot_insured += ($row1['unityp'] * $qtty) / 10;
    } elseif ($row1['insured'] == 1 && $type == 'ambulance') {
      $tot_insured += $row1['unityp'] * $qtty;
    } elseif ($row1['insured'] == 0) {
      $tot_not_insured += $row1['unityp'] * $qtty;
    } elseif ($type == 'TM') {
      $tottm += $row1['unityp'] * $qtty;
    }
    if ($cat == 1 && $insu == 'MUSA' && $type == 'ambulance') {
    } elseif ($cat !== 1 && $insu == 'MUSA' && $type == 'ambulance') {
      $produc = "SELECT acts.act,orders.quantity,orders.unityp,orders.user,fullname FROM users,orders,acts WHERE orders.user=users.id AND orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
      $retv = mysqli_query($con, $produc);
      if (!$retv) {
        die('Could not get data:' . mysqli_error($con));
      }
      while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
        $usr = $rw['fullname'];
        echo '<div class="text-sm text-gray-700 mb-1">-TM Ambulance(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')x10%=' . ($rw['quantity'] * $rw['unityp']) * 0.1 . ' <span class="text-blue-600 font-medium">(' . strtoupper($usr) . ')</span></div>';
      }
    } elseif ($insu !== 'MUSA' && $type == 'ambulance') {
      $produc = "SELECT acts.act,orders.quantity,orders.unityp,orders.user,fullname FROM users,orders,acts WHERE orders.user=users.id AND orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
      $retv = mysqli_query($con, $produc);
      if (!$retv) {
        die('Could not get data:' . mysqli_error($con));
      }
      while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
        $usr = $rw['fullname'];
        echo '<div class="text-sm text-gray-700 mb-1">-' . $rw['act'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . ' <span class="text-blue-600 font-medium">(' . strtoupper($usr) . ')</span></div>';
      }
    }

    if ($type == 'soins' || $type == 'consultation' || $type == 'laboratoire' || $type == 'hospitalisation') {
      $produc = "SELECT acts.act,orders.quantity,orders.unityp,orders.user,fullname,orders.insured FROM users,orders,acts WHERE orders.user=users.id AND orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
      $retv = mysqli_query($con, $produc);
      if (!$retv) {
        die('Could not get data:' . mysqli_error($con));
      }
      while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
        if ($item == 10 || $item == 11 || $item == 12 || $item == 108 || $item == 109 || $item == 113 || $item == 114 || $item == 115 || $item == 110 || $item == 111 || $item == 112 || $item == 127 || $item == 125 || $item == 124 || $item == 126 || $item == 133 || $item == 130 || $item == 131 || $item == 132) {
        } else {
          $usr = $rw['fullname'];
          if ($rw['insured'] == 0 && $insu == 'PRISONER')
            act_item($rw, $usr);
          elseif ($rw['insured'] == 0 && $insu == 'ALIGHT/UNHCR')
            act_item($rw, $usr);
          elseif ($rw['insured'] == 0 && $insu == 'MUSA')
            act_item($rw, $usr);
          elseif ($insu == 'UR')
            act_item($rw, $usr);
          elseif ($insu == 'UBF')
            act_item($rw, $usr);
          elseif ($insu == 'GBV')
            act_item($rw, $usr);
          elseif ($insu == 'PRIVE')
            act_item($rw, $usr);
          elseif ($insu == 'RSSB')
            act_item($rw, $usr);
          elseif ($insu == 'MMI')
            act_item($rw, $usr);
        }
      }
    }

    if ($type == 'med') {
      $produc = "SELECT products.description,orders.quantity,orders.unityp,orders.user,fullname,orders.insured FROM users,orders,products WHERE orders.user=users.id AND orders.item=products.prod_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
      $retv = mysqli_query($con, $produc);
      if (!$retv) {
        die('Could not get data:' . mysqli_error($con));
      }
      while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
        $usr = $rw['fullname'];
        if ($rw['insured'] == 0 && $insu == 'PRISONER')
          med_item($rw, $usr);
        elseif ($rw['insured'] == 0 && $insu == 'ALIGHT/UNHCR')
          med_item($rw, $usr);
        elseif ($rw['insured'] == 0 && $insu == 'MUSA')
          med_item($rw, $usr);
        elseif ($insu == 'UR')
          med_item($rw, $usr);
        elseif ($insu == 'UBF')
          med_item($rw, $usr);
        elseif ($insu == 'GBV')
          med_item($rw, $usr);
        elseif ($insu == 'PRIVE')
          med_item($rw, $usr);
        elseif ($insu == 'RSSB')
          med_item($rw, $usr);
        elseif ($insu == 'MMI')
          med_item($rw, $usr);
      }
    }

    if ($type == 'consommable') {
      $produc = "SELECT consommables.name_consommable,orders.quantity,orders.unityp,orders.user,fullname,orders.insured FROM users,orders,consommables WHERE orders.user=users.id AND orders.item=consommables.id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status!=1 AND orders.order_id='$order' AND item NOT IN(288)";
      $retv = mysqli_query($con, $produc);
      if (!$retv) {
        die('Could not get data:' . mysqli_error($con));
      }
      while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
        $usr = $rw['fullname'];
        if ($rw['insured'] == 0 && $insu == 'PRISONER')
          conso_item($rw, $usr);
        elseif ($rw['insured'] == 0 && $insu == 'ALIGHT/UNHCR')
          conso_item($rw, $usr);
        elseif ($rw['insured'] == 0 && $insu == 'MUSA')
          conso_item($rw, $usr);
        elseif ($insu == 'UR')
          conso_item($rw, $usr);
        elseif ($insu == 'UBF')
          conso_item($rw, $usr);
        elseif ($insu == 'GBV')
          conso_item($rw, $usr);
        elseif ($insu == 'PRIVE')
          conso_item($rw, $usr);
        elseif ($insu == 'RSSB')
          conso_item($rw, $usr);
        elseif ($insu == 'MMI')
          conso_item($rw, $usr);
      }
    }
    if ($type == 'TM') {
      $produc = "SELECT orders.item,orders.quantity,orders.unityp,orders.user,fullname FROM users,orders WHERE orders.user=users.id AND orders.type='TM' AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
      $retv = mysqli_query($con, $produc);
      if (!$retv) {
        die('Could not get data:' . mysqli_error($con));
      }
      while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
        $usr = $rw['fullname'];
        echo '<div class="text-sm text-gray-700 mb-1">-' . $rw['item'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . ' <span class="text-blue-600 font-medium">(' . strtoupper($usr) . ')</span></div>';
      }
    }
  }
  if ($insu == 'MUSA') {
    $ticket = $tottm;
    if ($cat == 1)
      $due = $tot_not_insured;
    else
      $due = $tot_not_insured + $tot_insured;
  } elseif ($insu == 'PRIVE') {
    $due = $tot;
  } elseif ($insu == 'RSSB') {
    $due = $tot;
  } elseif ($insu == 'MMI') {
    $due = $tot;
  } elseif ($insu == 'ALIGHT/UNHCR') {
    $due = $tot_not_insured;
  } elseif ($insu == 'PRISONER') {
    $due = $tot_not_insured;
  } else {
    $ticket = $tot_insured * ($cat / 100);
    $due = $ticket + $tot_not_insured;
  }
}

function conso_item($rw, $usr)
{
  echo '<div class="text-sm text-gray-700 mb-1">-' . $rw['name_consommable'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . ' <span class="text-blue-600 font-medium">(' . strtoupper($usr) . ')</span></div>';
}

function med_item($rw, $usr)
{
  echo '<div class="text-sm text-gray-700 mb-1">-' . $rw['description'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . ' <span class="text-blue-600 font-medium">(' . strtoupper($usr) . ')</span></div>';
}

function act_item($rw, $usr)
{
  echo '<div class="text-sm text-gray-700 mb-1">-' . $rw['act'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . ' <span class="text-blue-600 font-medium">(' . strtoupper($usr) . ')</span></div>';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php include('../fragments/head.php'); ?>
</head>

<body class="bg-gray-50">
  <div class="flex min-h-screen">
    <?php include('../fragments/sidebar.php'); ?>

    <div class="flex-1 flex flex-col">
      <?php include('../fragments/navbar.php'); ?>

      <main class="flex-1 p-6">
        <div class="max-w-7xl mx-auto">
          <!-- Page Header -->
          <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Financial Analysis</h1>
            <p class="text-gray-600">Track and manage unpaid items and losses</p>
          </div>

          <!-- Date Filter Card -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
            <div class="flex items-center mb-4">
              <div class="p-2 bg-blue-100 rounded-lg">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
              </div>
              <h3 class="ml-3 text-lg font-semibold text-gray-900">Filter by Date</h3>
            </div>

            <form action="analysis1x.php" method="post" class="flex items-center space-x-4">
              <div class="flex items-center space-x-3">
                <label for="p1" class="text-sm font-medium text-gray-700">Date:</label>
                <input
                  type="date"
                  name="p1"
                  id="p1"
                  value="<?php echo date('Y-m-d') ?>"
                  class="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <button
                  type="submit"
                  class="px-6 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors">
                  Apply Filter
                </button>
              </div>
            </form>
          </div>

          <!-- Search Bar -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
            <div class="flex items-center space-x-3">
              <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
              </svg>
              <input
                type="text"
                id="searchInput"
                placeholder="Search by client code, beneficiary, or insurance..."
                class="flex-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
          </div>

          <!-- Results Table -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <!-- Table Header -->
            <div class="px-6 py-4 border-b border-gray-200 bg-red-50">
              <div class="text-center">
                <?php
                if (isset($_POST['p1'])) {
                  $p1 = $_POST['p1'];
                  echo '<h3 class="text-lg font-bold text-red-700">NOT PAID ITEMS OF ' . $p1 . '</h3>';
                } else {
                  echo '<h3 class="text-lg font-bold text-red-700">TODAY\'S NOT PAID ITEMS</h3>';
                }
                ?>
              </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                  <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Beneficiary</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Insurance</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      <div class="text-center">Total to be Paid</div>
                      <div class="text-xs text-gray-400 font-normal">(TM + not insured items)</div>
                    </th>
                    <?php
                    if ($_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin') {
                      echo '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>';
                    }
                    ?>
                  </tr>
                </thead>
                <tbody id="tableBody" class="bg-white divide-y divide-gray-200">
                  <?php
                  if (isset($_POST['p1'])) {
                    $p1 = $_POST['p1'];
                  } else {
                    $p1 = date('Y-m-d');
                  }
                  echo $p;

                  $i = 0;
                  $analy = "SELECT  DISTINCT clients.client_id,clients.categorie, clients.beneficiary,clients.insurance, orders.date FROM clients, orders WHERE clients.client_id=orders.client_id AND orders.date='$p1' AND item NOT IN(288) AND orders.status!=1 ORDER BY orders.date DESC";
                  $retvalanaly = mysqli_query($link, $analy);
                  if (!$retvalanaly) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
                    $code = $rowanaly['client_id'];
                    $insu = $rowanaly['insurance'];
                    $date = $rowanaly['date'];
                    $cat = $rowanaly['categorie'];
                    $i++;

                    $row_class = ($i % 2 == 0) ? 'bg-gray-50' : 'bg-white';
                    echo '<tr class="' . $row_class . ' hover:bg-blue-50 transition-colors">';
                    echo '<td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">' . $i . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-mono">' . $rowanaly['client_id'] . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . $rowanaly['beneficiary'] . '</td>';

                    // Insurance with color coding
                    $insurance_color = 'bg-gray-100 text-gray-800';
                    switch ($rowanaly['insurance']) {
                      case 'MUSA':
                        $insurance_color = 'bg-blue-100 text-blue-800';
                        break;
                      case 'PRIVE':
                        $insurance_color = 'bg-green-100 text-green-800';
                        break;
                      case 'RSSB':
                        $insurance_color = 'bg-purple-100 text-purple-800';
                        break;
                      case 'MMI':
                        $insurance_color = 'bg-orange-100 text-orange-800';
                        break;
                    }
                    echo '<td class="px-6 py-4 whitespace-nowrap"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ' . $insurance_color . '">' . $rowanaly['insurance'] . '</span></td>';

                    echo '<td class="px-6 py-4 text-sm text-gray-900 max-w-xs">';
                    gaby($insu, $code, $date, $cat);
                    echo '</td>';

                    // Amount with proper formatting
                    $amount = round($due, 1);
                    $amount_color = $amount > 0 ? 'text-red-600 font-semibold' : 'text-green-600';
                    echo '<td class="px-6 py-4 whitespace-nowrap text-sm ' . $amount_color . '">' . number_format($amount, 1) . ' FRW</td>';

                    if ($_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin') {
                      echo '<td class="px-6 py-4 whitespace-nowrap">
                        <form action="details.php" method="post" target="_blank" class="inline">
                          <input type="hidden" name="code" value="' . $code . '">
                          <input type="hidden" name="date" value="' . $date . '">
                          <input type="hidden" name="loss" value="1">
                          <button type="submit" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-colors">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            Clear
                          </button>
                        </form>
                      </td>';
                    }

                    $tdue += $due;
                    echo '</tr>';
                  }

                  // Permission notice for non-authorized users
                  if ($_SESSION['acc'] !== 'accountant' && $_SESSION['titu'] !== 'titulaire' && $_SESSION['adm'] !== 'admin') {
                    echo '<tr><td colspan="' . (($_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin') ? '7' : '6') . '" class="px-6 py-4 text-center">
                      <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <div class="flex items-center justify-center">
                          <svg class="w-5 h-5 text-yellow-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                          </svg>
                          <span class="text-yellow-800 font-medium">To Clear a Loss you need Accountant\'s or Titulaire\'s permission!</span>
                        </div>
                      </div>
                    </td></tr>';
                  }
                  ?>
                </tbody>
              </table>
            </div>

            <!-- Summary Footer -->
            <?php if ($tdue >= 1): ?>
              <div class="px-6 py-4 border-t border-gray-200 bg-red-50">
                <div class="flex items-center justify-center">
                  <div class="flex items-center space-x-2">
                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <h4 class="text-xl font-bold text-red-700">
                      TOTAL LOSSES: <span class="text-2xl"><?php echo number_format($tdue, 1); ?> FRW</span>
                    </h4>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </main>
    </div>
  </div>

  <!-- Scripts -->
  <script type="text/javascript" src="js/jquery.js"></script>
  <script type="text/javascript" src="js/bootstrap.js"></script>
  <script type="text/javascript" src="lib/search.js"></script>
  <script>
    $(document).ready(function() {
      $('#brand').change(function() {
        var brand_id = $(this).val();
        $.ajax({
          url: "../../load_data.php",
          method: "POST",
          data: {
            brand_id: brand_id
          },
          success: function(data) {
            $('#show_product').html(data);
          }
        });
      });
    });
  </script>
</body>

</html>