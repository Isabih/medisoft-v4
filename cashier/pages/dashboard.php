<?php include('../fragments/head.php'); ?>
<title>.::JOURNAL::.</title>

<div class="flex min-h-screen bg-gray-50">
  <!-- Sidebar -->
  <?php include('../fragments/sidebar.php'); ?>

  <!-- Page Content Area (Right of Sidebar) -->
  <div class="flex flex-col flex-grow">
    <!-- Top Navbar (aligned with sidebar) -->
    <?php include('../fragments/navbar.php'); ?>

    <!-- Main Content Section -->
    <main class="flex-1 p-6 overflow-auto bg-gray-100">
      <?php
        $currentPage = $_GET['page'] ?? 'reports';
        switch ($currentPage) {
          case 'reports': include('globalx.php'); break;
          case 'finder': include('cashedx.php'); break;
          case 'souches': include('mustpayx.php'); break;
          case 'analysis': include('analysis1x.php'); break;
          case 'debts': include('debt2x.php'); break;
          case 'users': include('usersx.php'); break;
          case 'deleted': include('deletedx.php'); break;
          case 'received': include('reclientx.php'); break;
          default: echo "<h2 class='text-xl text-red-500'>Page not found</h2>";
        }
      ?>
    </main>
  </div>
</div>

<?php include('../fragments/foot.php'); ?>
