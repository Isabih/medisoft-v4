<!DOCTYPE html>
<html lang="en">

<head>
  <?php include('../fragments/head.php'); ?>
  <script src="https://cdn.tailwindcss.com"></script>
  <script type="text/javascript" language="javascript">
    function getVote1(int) {
        if (window.XMLHttpRequest) {
            xmlhttp = new XMLHttpRequest();
        } else {
            xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
        }
        xmlhttp.onreadystatechange = function() {
            if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
                document.getElementById("poll1").innerHTML = xmlhttp.responseText;
            }
        }
        xmlhttp.open("GET", "datedetails.php?date=" + int, true);
        xmlhttp.send();
    }

    function stringleng(inputtxt) {
        var field = inputtxt.value;
        if (isNaN(field)) {
            alert("Please Enter a valid date !");
            return false;
            document.form1.date.focus();
        }
    }

    // Print function
    function printReport() {
        window.print();
    }
    </script>
    <style>
    @media print {
        .no-print {
            display: none !important;
        }

        body {
            background: white !important;
        }
    }
    </style>
</head>

<body class="bg-gray-50 min-h-screen">
  <?php
  include('../../link.php');
  if (isset($_POST['user']) && ($_POST['date'])) {
    $user = $_POST['user'];
    $date = $_POST['date'];
  }
  ?>

    <div class="container mx-auto px-4 py-6">
        <!-- Header Section -->
        <div class="bg-white rounded-lg shadow-lg mb-6 overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-blue-800 px-6 py-4">
                <div class="flex justify-between items-center">
                    <div class="text-white">
                        <h1 class="text-2xl font-bold">Client Receipt Report</h1>
                        <p class="text-blue-100 mt-1">Detailed client information and services</p>
                    </div>
                    <button onclick="printReport()"
                        class="no-print bg-white text-blue-600 px-4 py-2 rounded-lg font-medium hover:bg-blue-50 transition-colors duration-200 flex items-center space-x-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-2a2 2 0 00-2-2H9a2 2 0 00-2 2v2a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">
                            </path>
                        </svg>
                        <span>Print Report</span>
                    </button>
                </div>
            </div>

            <div class="px-6 py-4 bg-blue-50 border-b">
                <div class="flex flex-wrap items-center justify-center space-x-4 text-sm">
                    <div class="flex items-center space-x-2">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <span class="font-semibold text-gray-700">User:</span>
                        <span class="text-blue-800 font-bold"><?php echo htmlspecialchars($user); ?></span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7V3a2 2 0 012-2h4a2 2 0 012 2v4m-6 0H7a2 2 0 00-2 2v11a2 2 0 002 2h10a2 2 0 002-2V9a2 2 0 00-2-2h-1m-6 0V7">
                                </span>
                        </svg>
                        <span class="font-semibold text-gray-700">Date:</span>
                        <span class="text-blue-800 font-bold"><?php echo date('dS F, Y', strtotime($date)); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Clients Table -->
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                        <tr class="border-b border-gray-200">
                            <th
                                class="px-4 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider w-16">
                                No</th>
                            <th
                                class="px-4 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider min-w-48">
                                Beneficiary</th>
                            <th
                                class="px-4 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider w-20">
                                Code</th>
                            <th
                                class="px-4 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider w-20">
                                Category</th>
                            <th
                                class="px-4 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider w-16">
                                Age</th>
                            <th
                                class="px-4 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider w-16">
                                Gender</th>
                            <th
                                class="px-4 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                Services & Items</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php
            $i = 0;
            $defper1 = "SELECT DISTINCT client_id,client_name FROM receipt WHERE user='$user' AND date='$date' ORDER BY client_name ASC";
            $retvalper1 = mysqli_query($link, $defper1);

            if (!$retvalper1) {
              die('Could not get data: ' . mysqli_error($link));
            }

            while ($defrowper1 = mysqli_fetch_array($retvalper1, MYSQLI_ASSOC)) {
              $id = $defrowper1['client_id'];
              $i++;
              $rowClass = ($i % 2 == 0) ? 'bg-blue-50' : 'bg-white';
            ?>
                        <tr class="<?php echo $rowClass; ?> hover:bg-blue-100 transition-colors duration-150">
                            <td class="px-4 py-4 text-center text-sm font-medium text-gray-900">
                                <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs font-semibold">
                                    <?php echo $i; ?>
                                </span>
                            </td>
                            <td class="px-4 py-4 text-sm font-medium text-gray-900">
                                <div class="flex items-center">
                                    <div
                                        class="w-8 h-8 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full flex items-center justify-center text-white font-semibold text-xs mr-3">
                                        <?php echo strtoupper(substr($defrowper1['client_name'], 0, 2)); ?>
                                    </div>
                                    <?php echo htmlspecialchars($defrowper1['client_name']); ?>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-center text-sm text-gray-600">
                                <span class="bg-gray-100 px-2 py-1 rounded text-xs font-mono">
                                    <?php echo $id; ?>
                                </span>
                            </td>

                            <?php
                $defper = "SELECT * FROM patients WHERE patient_id=$id";
                $retvalper = mysqli_query($link, $defper);

                if (!$retvalper) {
                  die('Could not get data: ' . mysqli_error($link));
                }

                while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                ?>
                            <td class="px-4 py-4 text-center text-sm text-gray-600">
                                <span class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs font-medium">
                                    <?php echo htmlspecialchars($defrowper['categorie']); ?>
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center text-sm text-gray-600">
                                <?php echo htmlspecialchars($defrowper['age']); ?>
                            </td>
                            <td class="px-4 py-4 text-center text-sm text-gray-600">
                                <span
                                    class="<?php echo ($defrowper['sex'] == 'M') ? 'bg-blue-100 text-blue-800' : 'bg-pink-100 text-pink-800'; ?> px-2 py-1 rounded-full text-xs font-medium">
                                    <?php echo htmlspecialchars($defrowper['sex']); ?>
                                </span>
                            </td>
                            <?php
                }
                ?>

                            <td class="px-4 py-4 text-sm text-gray-600">
                                <div class="space-y-2">
                                    <?php
                    $retvalper11 = mysqli_query($link, "SELECT * FROM receipt WHERE date='$date' AND client_id=$id AND user='$user'");

                    if (!$retvalper11) {
                      die('Could not get data: ' . mysqli_error($link));
                    }

                    while ($defrowper11 = mysqli_fetch_array($retvalper11, MYSQLI_ASSOC)) {
                      $typ = $defrowper11['type'];
                      $itm = $defrowper11['item'];

                      // Services and medical procedures
                      if ($typ == 'soins' || $typ == 'ambulance' || $typ == 'consultation' || $typ == 'laboratoire' || $typ == 'hospitalisation') {
                        $produc = "SELECT acts.act, receipt.qtty, receipt.unitp FROM receipt,acts WHERE receipt.item=acts.act_id AND receipt.item='$itm' AND receipt.user='$user' AND receipt.date='$date' AND receipt.client_id=$id ";
                        $retv = mysqli_query($link, $produc);

                        if (!$retv) {
                          die('Could not get data: ' . mysqli_error($link));
                        }

                        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                          $total = $rw['unitp'] * $rw['qtty'];
                    ?>
                                    <div class="flex items-center justify-between bg-gray-50 rounded-lg p-2">
                                        <div class="flex-1">
                                            <span
                                                class="font-medium text-gray-800"><?php echo htmlspecialchars($rw['act']); ?></span>
                                            <div class="text-xs text-gray-500">
                                                <span
                                                    class="text-blue-600 font-medium"><?php echo $rw['qtty']; ?></span>
                                                ×
                                                <span
                                                    class="text-blue-600 font-medium"><?php echo number_format($rw['unitp'], 0); ?></span>
                                            </div>
                                        </div>
                                        <div class="font-bold text-green-600 text-sm">
                                            <?php echo number_format($total, 0); ?>
                                        </div>
                                    </div>
                                    <?php
                        }
                      }

                      // TM services
                      if ($typ == 'TM' && $itm !== 'MUSA-TM') {
                        $produc = "SELECT receipt.item, receipt.qtty, receipt.unitp, acts.act FROM receipt,acts WHERE receipt.item=acts.act_id AND receipt.type='TM' AND receipt.item='$itm' AND receipt.user='$user' AND receipt.date='$date' AND receipt.client_id=$id ";
                        $retv = mysqli_query($link, $produc);

                        if (!$retv) {
                          die('Could not get data: ' . mysqli_error($link));
                        }

                        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                          $total = $rw['unitp'] * $rw['qtty'];
                        ?>
                                    <div class="flex items-center justify-between bg-purple-50 rounded-lg p-2">
                                        <div class="flex-1">
                                            <span class="font-medium text-gray-800">TM -
                                                <?php echo htmlspecialchars($rw['act']); ?></span>
                                            <div class="text-xs text-gray-500">
                                                <span
                                                    class="text-purple-600 font-medium"><?php echo $rw['qtty']; ?></span>
                                                ×
                                                <span
                                                    class="text-purple-600 font-medium"><?php echo number_format($rw['unitp'], 0); ?></span>
                                            </div>
                                        </div>
                                        <div class="font-bold text-green-600 text-sm">
                                            <?php echo number_format($total, 0); ?>
                                        </div>
                                    </div>
                                    <?php
                        }
                      }

                      // MUSA-TM
                      if ($typ == 'TM' && $itm == 'MUSA-TM') {
                        $produc = "SELECT receipt.item, receipt.qtty, receipt.unitp FROM receipt WHERE receipt.type='TM' AND receipt.item='MUSA-TM' AND receipt.user='$user' AND receipt.date='$date' AND receipt.client_id=$id ";
                        $retv = mysqli_query($link, $produc);

                        if (!$retv) {
                          die('Could not get data: ' . mysqli_error($link));
                        }

                        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                          $total = $rw['unitp'] * $rw['qtty'];
                        ?>
                                    <div class="flex items-center justify-between bg-purple-50 rounded-lg p-2">
                                        <div class="flex-1">
                                            <span
                                                class="font-medium text-gray-800"><?php echo htmlspecialchars($rw['item']); ?></span>
                                            <div class="text-xs text-gray-500">
                                                <span
                                                    class="text-purple-600 font-medium"><?php echo $rw['qtty']; ?></span>
                                                ×
                                                <span
                                                    class="text-purple-600 font-medium"><?php echo number_format($rw['unitp'], 0); ?></span>
                                            </div>
                                        </div>
                                        <div class="font-bold text-green-600 text-sm">
                                            <?php echo number_format($total, 0); ?>
                                        </div>
                                    </div>
                                    <?php
                        }
                      }

                      // Medications
                      if ($typ == 'med') {
                        $produc = "SELECT products.description, receipt.qtty, receipt.unitp FROM receipt,products WHERE receipt.item=products.prod_id AND receipt.item='$itm' AND receipt.user='$user' AND receipt.date='$date' AND receipt.client_id=$id";
                        $retv = mysqli_query($link, $produc);

                        if (!$retv) {
                          die('Could not get data: ' . mysqli_error($link));
                        }

                        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                          $total = $rw['unitp'] * $rw['qtty'];
                        ?>
                                    <div class="flex items-center justify-between bg-green-50 rounded-lg p-2">
                                        <div class="flex-1">
                                            <span
                                                class="font-medium text-gray-800"><?php echo htmlspecialchars($rw['description']); ?></span>
                                            <div class="text-xs text-gray-500">
                                                <span
                                                    class="text-green-600 font-medium"><?php echo $rw['qtty']; ?></span>
                                                ×
                                                <span
                                                    class="text-green-600 font-medium"><?php echo number_format($rw['unitp'], 0); ?></span>
                                            </div>
                                        </div>
                                        <div class="font-bold text-green-600 text-sm">
                                            <?php echo number_format($total, 0); ?>
                                        </div>
                                    </div>
                                    <?php
                        }
                      }

                      // Reimbursements
                      if ($typ == 'Remboursement') {
                        $produc = "SELECT receipt.qtty, receipt.unitp, receipt.item FROM receipt WHERE receipt.item='$itm' AND receipt.user='$user' AND receipt.date='$date' AND receipt.client_id=$id";
                        $retv = mysqli_query($link, $produc);

                        if (!$retv) {
                          die('Could not get data: ' . mysqli_error($link));
                        }

                        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                          $total = $rw['unitp'] * $rw['qtty'];
                        ?>
                                    <div class="flex items-center justify-between bg-yellow-50 rounded-lg p-2">
                                        <div class="flex-1">
                                            <span
                                                class="font-medium text-gray-800"><?php echo htmlspecialchars($rw['item']); ?></span>
                                            <div class="text-xs text-gray-500">
                                                <span
                                                    class="text-yellow-600 font-medium"><?php echo $rw['qtty']; ?></span>
                                                ×
                                                <span
                                                    class="text-yellow-600 font-medium"><?php echo number_format($rw['unitp'], 0); ?></span>
                                            </div>
                                        </div>
                                        <div class="font-bold text-red-600 text-sm">
                                            -<?php echo number_format($total, 0); ?>
                                        </div>
                                    </div>
                                    <?php
                        }
                      }

                      // Consumables
                      if ($typ == 'consommable') {
                        $produc = "SELECT consommables.name_consommable, receipt.qtty, receipt.unitp FROM receipt,consommables WHERE receipt.item=consommables.id AND receipt.item='$itm' AND receipt.user='$user' AND receipt.date='$date' AND receipt.client_id=$id";
                        $retv = mysqli_query($link, $produc);

                        if (!$retv) {
                          die('Could not get data: ' . mysqli_error($link));
                        }

                        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                          $total = $rw['unitp'] * $rw['qtty'];
                        ?>
                                    <div class="flex items-center justify-between bg-orange-50 rounded-lg p-2">
                                        <div class="flex-1">
                                            <span
                                                class="font-medium text-gray-800"><?php echo htmlspecialchars($rw['name_consommable']); ?></span>
                                            <div class="text-xs text-gray-500">
                                                <span
                                                    class="text-orange-600 font-medium"><?php echo $rw['qtty']; ?></span>
                                                ×
                                                <span
                                                    class="text-orange-600 font-medium"><?php echo number_format($rw['unitp'], 0); ?></span>
                                            </div>
                                        </div>
                                        <div class="font-bold text-green-600 text-sm">
                                            <?php echo number_format($total, 0); ?>
                                        </div>
                                    </div>
                                    <?php
                        }
                      }
                    }
                    ?>
                                </div>
                            </td>
                        </tr>
                        <?php
            }

            if ($i == 0) {
            ?>
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                        </path>
                                    </svg>
                                    <h3 class="text-lg font-medium text-gray-900 mb-2">No Records Found</h3>
                                    <p class="text-gray-500">No clients were served by
                                        <strong><?php echo htmlspecialchars($user); ?></strong> on
                                        <strong><?php echo date('F j, Y', strtotime($date)); ?></strong></p>
                                </div>
                            </td>
                        </tr>
                        <?php
            }
            ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Footer -->
        <div class="mt-6 bg-white rounded-lg shadow p-4">
            <div class="flex justify-between items-center text-sm text-gray-500">
                <div>
                    <span class="font-medium">Total Clients Served:</span>
                    <span class="text-blue-600 font-bold"><?php echo $i; ?></span>
                </div>
                <div>
                    Generated on <?php echo date('F j, Y \a\t g:i A'); ?>
                </div>
            </div>
        </div>
    </div>

    <div id="poll1"></div>
</body>

</html>