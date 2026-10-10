<!-- fragments/sidebar.php -->
<aside class="w-64 bg-blue-900 text-white flex flex-col shadow-lg h-screen sticky top-0">
  <div class="flex items-center gap-3 px-4 py-6 border-b border-blue-700">
    <img src="../../img/logo.png" class="w-10 h-10 " alt="Logo">
    <span class="text-xl font-bold tracking-wide">CASHIER</span>
  </div>

  <nav class="flex-1 px-4 py-6 space-y-2 text-sm">
    <?php
   $pages = [
  'reports' => ['icon' => 'fas fa-chart-line', 'label' => 'Reports', 'path' => 'dashboard.php'],
  'finder' => ['icon' => 'fas fa-search', 'label' => 'Invoice Finder', 'path' => 'cashedx.php'],
  'souches' => ['icon' => 'fas fa-receipt', 'label' => 'Souches', 'path' => 'mustpayx.php'],
  'analysis' => ['icon' => 'fas fa-chart-pie', 'label' => 'Analysis', 'path' => 'analysis1x.php'],
  'debts' => ['icon' => 'fas fa-money-bill-wave', 'label' => 'Debts', 'path' => 'debt2x.php'],
  'users' => ['icon' => 'fas fa-users', 'label' => 'Users', 'path' => 'usersx.php'],
  'deleted' => ['icon' => 'fas fa-trash', 'label' => 'Deleted', 'path' => 'deletedx.php'],
  'received' => ['icon' => 'fas fa-inbox', 'label' => 'Received Clients', 'path' => 'reclientx.php'],
];
$currentFile = basename($_SERVER['PHP_SELF']);

foreach ($pages as $key => $item) {
  $isActive = $currentFile === $item['path'] ? 'bg-blue-700' : '';
  echo "<a href='{$item['path']}' class='flex items-center px-3 py-2 rounded-lg hover:bg-blue-700 $isActive'>
    <i class='{$item['icon']} w-5'></i><span class='ml-3'>{$item['label']}</span>
  </a>";
}


    ?>
  </nav>
</aside>