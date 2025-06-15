<?php include(__DIR__ . '/../fragments/head.php'); ?>
<title>.::JOURNAL::.</title>

<div class="flex min-h-screen bg-gray-50">
  <!-- Sidebar -->
  <?php include(__DIR__ . '/../fragments/sidebar.php'); ?>

  <!-- Page Content Area (Right of Sidebar) -->
  <div class="flex flex-col flex-grow">
    <!-- Top Navbar (aligned with sidebar) -->
    <?php include(__DIR__ . '/../fragments/navbar.php'); ?>

    <!-- Main Content Section -->
    <main class="flex-1 p-6 overflow-auto bg-gray-100">
      <?php
      $currentPage = $_GET['page'] ?? 'reports';
      switch ($currentPage) {
        case 'reports':
          include(__DIR__ . '/globalx.php');
          break;
        case 'finder':
          include(__DIR__ . '/cashedx.php');
          break;
        case 'souches':
          include(__DIR__ . '/mustpayx.php');
          break;
        case 'analysis':
          include(__DIR__ . '/analysis1x.php');
          break;
        case 'debts':
          include(__DIR__ . '/debt2x.php');
          break;
        case 'users':
          include(__DIR__ . '/usersx.php');
          break;
        case 'deleted':
          include(__DIR__ . '/deletedx.php');
          break;
        case 'received':
          include(__DIR__ . '/reclientx.php');
          break;
        default:
          echo "<h2 class='text-xl text-red-500'>Page not found</h2>";
      }
      ?>
    </main>
  </div>
</div>

<?php include(__DIR__ . '/../fragments/foot.php'); ?>