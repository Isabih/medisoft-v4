<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}
<<<<<<< HEAD
include(__dir__ . '../../link.php'); // make sure DB link is included
=======
include('../../link.php'); // make sure DB link is included
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
?>

<!DOCTYPE html>
<html lang="en">

<head>
<<<<<<< HEAD
    <?php include(__dir__ . '../fragments/head.php'); ?>
=======
  <?php include('../fragments/head.php'); ?>
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
</head>

<body class="bg-gray-50">
<<<<<<< HEAD
    <div class="flex min-h-screen">
        <?php include(__dir__ . '../fragments/sidebar.php'); ?>
=======
  <div class="flex min-h-screen">
    <?php include('../fragments/sidebar.php'); ?>
    
    <div class="flex-1 flex flex-col">
      <?php include('../fragments/navbar.php'); ?>
      
      <main class="flex-1 p-6">
        <div class="max-w-7xl mx-auto">
          <!-- Page Header -->
          <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Invoice Management</h1>
            <p class="mt-2 text-gray-600">Search and manage your invoices and receipts</p>
          </div>
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd

        <div class="flex-1 flex flex-col">
            <?php include(__dir__ . '../fragments/navbar.php'); ?>

            <main class="flex-1 p-6">
                <div class="max-w-7xl mx-auto">
                    <!-- Page Header -->
                    <div class="mb-8">
                        <h1 class="text-3xl font-bold text-gray-900">Invoice Management</h1>
                        <p class="mt-2 text-gray-600">Search and manage your invoices and receipts</p>
                    </div>

                    <!-- Action Cards -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

                        <!-- Find Invoice Card -->
                        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                            <div class="flex items-center mb-4">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                                <h3 class="ml-3 text-lg font-semibold text-gray-900">Find an Invoice</h3>
                            </div>

                            <form action="d.php" method="post" class="space-y-4">
                                <div>
                                    <label for="receipt" class="block text-sm font-medium text-gray-700 mb-2">Receipt
                                        Number</label>
                                    <div class="flex space-x-3">
                                        <input type="text" name="receipt" id="receipt"
                                            class="flex-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                            placeholder="Enter receipt number" required>
                                        <button type="submit"
                                            class="px-6 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors">
                                            Search
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <!-- Receipt by Date Card -->
                        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                            <div class="flex items-center mb-4">
                                <div class="p-2 bg-green-100 rounded-lg">
                                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                        </path>
                                    </svg>
                                </div>
                                <h3 class="ml-3 text-lg font-semibold text-gray-900">Receipts by Date</h3>
                            </div>

                            <form action="" method="post" class="space-y-4">
                                <div>
                                    <label for="finder" class="block text-sm font-medium text-gray-700 mb-2">Select
                                        Date</label>
                                    <div class="flex space-x-3">
                                        <input type="date" name="finder" id="finder" value="<?= date('Y-m-d') ?>"
                                            class="flex-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                        <button type="submit"
                                            class="px-6 py-2 bg-green-600 text-white font-medium rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-colors">
                                            Filter
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Results Section -->
                    <?php if (isset($_POST['finder']) || isset($_GET['finder'])): ?>
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                        <!-- Results Header -->
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900">Receipt Results</h3>
                                    <p class="text-sm text-gray-600">
                                        Showing receipts for
                                        <?= htmlspecialchars($_POST['finder'] ?? $_GET['finder']) ?>
                                    </p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <?php
                      if (isset($today)) {
                        $count_query = "SELECT COUNT(DISTINCT receipt_id) AS total FROM receipt WHERE date='$today' AND active>0";
                        $count_result = mysqli_query($link, $count_query);
                        $count_row = mysqli_fetch_array($count_result, MYSQLI_ASSOC);
                        echo $count_row['total'] . ' Total Records';
                      }
                      ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Results Table -->
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            No</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Customer Name</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Code</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Receipt #</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Items</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Total</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Date</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            User</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php
                    $limit = 125;
                    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
                    $today = $_POST['finder'] ?? $_GET['finder'];
                    $offset = ($page - 1) * $limit;

                    $start_receipt_id_query = "SELECT receipt_id FROM receipt WHERE date='$today' AND active>0 ORDER BY receipt_id DESC LIMIT 1 OFFSET $offset";
                    $start_receipt_id_result = mysqli_query($link, $start_receipt_id_query);
                    $start_receipt_id_row = mysqli_fetch_array($start_receipt_id_result, MYSQLI_ASSOC);
                    $start_receipt_id = $start_receipt_id_row['receipt_id'] ?? 0;

                    $products = "SELECT DISTINCT receipt_id FROM receipt WHERE date='$today' AND active>0 AND receipt_id <= $start_receipt_id ORDER BY receipt_id DESC LIMIT $limit";
                    $retval = mysqli_query($link, $products);

                    if (!$retval) {
                      die('Could not get data: ' . mysqli_error($link));
                    }

                    $j = $offset + 1;
                    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                      $row_class = ($j % 2 == 0) ? 'bg-gray-50' : 'bg-white';
                      echo '<tr class="' . $row_class . ' hover:bg-blue-50 transition-colors">';
                      echo '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . $j++ . '</td>';
                      include(__dir__ . 'copy2.php');
                      echo '</tr>';
                    }
                    ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if (isset($today)): ?>
                        <div class="px-6 py-4 border-t border-gray-200">
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-gray-700">
                                    Showing page <?= $page ?> of <?= $total_pages ?>
                                </div>
                                <div class="flex space-x-2">
                                    <?php
                      $count_query = "SELECT COUNT(DISTINCT receipt_id) AS total FROM receipt WHERE date='$today' AND active>0";
                      $count_result = mysqli_query($link, $count_query);
                      $count_row = mysqli_fetch_array($count_result, MYSQLI_ASSOC);
                      $total_records = $count_row['total'];
                      $total_pages = ceil($total_records / $limit);

                      // Previous button
                      if ($page > 1): ?>
                                    <a href="?page=<?= $page - 1 ?>&finder=<?= urlencode($today) ?>"
                                        class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">
                                        Previous
                                    </a>
                                    <?php endif;

                      // Page numbers
                      $start_page = max(1, $page - 2);
                      $end_page = min($total_pages, $page + 2);

<<<<<<< HEAD
                      for ($i = $start_page; $i <= $end_page; $i++):
                        if ($i == $page): ?>
                                    <span
                                        class="px-3 py-2 text-sm font-medium text-white bg-blue-600 border border-blue-600 rounded-md">
                                        <?= $i ?>
                                    </span>
                                    <?php else: ?>
                                    <a href="?page=<?= $i ?>&finder=<?= urlencode($today) ?>"
                                        class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">
                                        <?= $i ?>
                                    </a>
                                    <?php endif;
                      endfor;
=======
                  $j = $offset + 1;
                  while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                    $row_class = ($j % 2 == 0) ? 'bg-gray-50' : 'bg-white';
                    echo '<tr class="' . $row_class . ' hover:bg-blue-50 transition-colors">';
                    echo '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . $j++ . '</td>';
                    include('copy2.php');
                    echo '</tr>';
                  }
                  ?>
                </tbody>
              </table>
            </div>
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd

                      // Next button
                      if ($page < $total_pages): ?>
                                    <a href="?page=<?= $page + 1 ?>&finder=<?= urlencode($today) ?>"
                                        class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">
                                        Next
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <!-- Empty State -->
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-12">
                        <div class="text-center">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                </path>
                            </svg>
                            <h3 class="mt-4 text-lg font-medium text-gray-900">No receipts selected</h3>
                            <p class="mt-2 text-gray-500">Search for a specific receipt or filter by date to view
                                results.</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
</body>

</html>