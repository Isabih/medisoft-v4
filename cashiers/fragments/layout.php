<?php
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  include('../../link.php'); 
  include('../../link1.php'); // or wherever your DB connection is
  include('../fragments/head.php');
?>
<title>.::JOURNAL::.</title>

<div class="flex min-h-screen bg-gray-50">
  <!-- Sidebar -->
  <?php include('../fragments/sidebar.php'); ?>

  <!-- Page Content Area -->
  <div class="flex flex-col flex-grow">
    <?php include('../fragments/navbar.php'); ?>

    <main class="flex-1 p-6 overflow-auto bg-gray-100">
      <?php include($page); ?>
    </main>
  </div>
</div>

<?php include('../fragments/foot.php'); ?>
