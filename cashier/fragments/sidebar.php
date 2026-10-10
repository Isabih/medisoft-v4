<!-- fragments/sidebar.php -->
<aside class="w-64 bg-blue-900 text-white flex flex-col shadow-lg h-screen sticky top-0">
  <div class="flex items-center gap-3 px-4 py-6 border-b border-blue-700">
    <img src="../../img/logo.png" class="w-10 h-10 " alt="Logo">
    <span class="text-xl font-bold tracking-wide">CASHIER</span>
  </div>

  <nav class="flex-1 px-4 py-6 space-y-2 text-sm">
    <?php 
      $pages = [
        'reports' => ['icon' => 'fas fa-chart-line', 'label' => 'Reports'],
        'finder' => ['icon' => 'fas fa-search', 'label' => 'Invoice Finder'],
        'souches' => ['icon' => 'fas fa-receipt', 'label' => 'Souches'],
        'analysis' => ['icon' => 'fas fa-chart-pie', 'label' => 'Analysis'],
        'debts' => ['icon' => 'fas fa-money-bill-wave', 'label' => 'Debts'],
        'users' => ['icon' => 'fas fa-users', 'label' => 'Users'],
        'deleted' => ['icon' => 'fas fa-trash', 'label' => 'Deleted'],
        'received' => ['icon' => 'fas fa-inbox', 'label' => 'Received Clients'],
      ];
      $currentPage = $_GET['page'] ?? 'reports';
      foreach ($pages as $key => $item) {
        $active = $currentPage === $key ? 'bg-blue-700' : '';
        echo "<a href='?page=$key' class='flex items-center px-3 py-2 rounded-lg hover:bg-blue-700 $active'>
                <i class='{$item['icon']} w-5'></i><span class='ml-3'>{$item['label']}</span>
              </a>";
      }
    ?>
  </nav>
</aside>
