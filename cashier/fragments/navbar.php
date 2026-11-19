<!-- fragments/navbar.php -->
<header class="bg-white shadow px-6 py-4 flex justify-between items-center w-full">
  <div class="flex items-center gap-4">
    <p class="text-lg font-semibold text-gray-800">
      <?= isset($_SESSION['name']) ? substr($_SESSION['name'], 0, 28) : "Login again please." ?>
    </p>
  </div>

  <div class="flex gap-3 flex-wrap">
    <a href="../../kwivuza.php" target="_blank" class="btn btn-primary shadow">Kwivuza</a>
    <a href="../../homex.php" class="btn btn-dark shadow"><i class="fas fa-home"></i></a>
    <a href="../../applicationsx.php" class="btn btn-dark shadow"><i class="fas fa-qrcode"></i></a>
    <a href="../../logout.php" class="btn btn-danger shadow"><i class="fas fa-power-off"></i></a>
  </div>
</header>
