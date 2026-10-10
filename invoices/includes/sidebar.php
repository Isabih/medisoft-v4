<?php 
	// Get current page basename (e.g. 'dashboard.php')
	$currentPage = basename($_SERVER['REQUEST_URI']);
	?>
<aside id="sidebar" class="sidebar -translate-x-full fixed left-0 top-0 z-40 h-screen w-[290px] overflow-y-hidden border-r border-gray-200 bg-white px-5 dark:border-gray-800 dark:bg-black lg:static lg:translate-x-0">
	<div class="flex items-center justify-between pt-8 pb-7">
		<a href="index.php">
		<span class="logo hidden lg:block">
		<img src="assets/img/logo.png" alt="Logo" style="width: 150px;" />
		</span>
		<img class="logo-icon lg:hidden" src="assets/img/logo-icon.jpg" alt="Logo" />
		</a>
	</div>
	<div class="flex flex-col overflow-y-auto duration-300 ease-linear no-scrollbar">
		<nav>
			<div>
				<ul class="flex flex-col gap-4 mb-6">
					<li>
						<a href="invoices.php" class="menu-item <?php echo ($currentPage == 'invoices.php' ? 'menu-item-active ' : 'menu-item-inactive'); ?> group">
							<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
								<path fill="currentColor" d="M3.5 5A2.5 2.5 0 0 1 6 2.5h10A2.5 2.5 0 0 1 18.5 5v5.5a.5.5 0 0 1-1 0V5A1.5 1.5 0 0 0 16 3.5H6A1.5 1.5 0 0 0 4.5 5v14.382a.5.5 0 0 0 .724.447l1-.5a1.5 1.5 0 0 1 1.57.142l.906.679a.5.5 0 0 0 .6 0l.862-.647a1.5 1.5 0 0 1 1.672-.086l.673.404a.5.5 0 1 1-.514.858l-.674-.404a.5.5 0 0 0-.557.028l-.862.647a1.5 1.5 0 0 1-1.8 0l-.906-.68a.5.5 0 0 0-.523-.046l-1 .5A1.5 1.5 0 0 1 3.5 19.382z" />
								<path fill="currentColor" d="M6.5 7a.5.5 0 0 1 .5-.5h6.5a.5.5 0 0 1 0 1H7a.5.5 0 0 1-.5-.5m0 3a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 0 1H7a.5.5 0 0 1-.5-.5m0 3a.5.5 0 0 1 .5-.5h3.5a.5.5 0 0 1 0 1H7a.5.5 0 0 1-.5-.5m0 3a.5.5 0 0 1 .5-.5h3.5a.5.5 0 0 1 0 1H7a.5.5 0 0 1-.5-.5m11-1.5a3 3 0 1 0 0 6a3 3 0 0 0 0-6m-4 3a4 4 0 1 1 8 0a4 4 0 0 1-8 0m5.666-1.229a.5.5 0 0 1 0 .708l-2.104 2.103l-1.228-1.228a.5.5 0 0 1 .707-.708l.521.522l1.397-1.397a.5.5 0 0 1 .707 0" />
							</svg>
							<span class="menu-item-text">
								Invoices
							</span>
						</a>
					</li>
				</ul>
			</div>
		</nav>
	</div>
</aside>
<div id="sidebarOverlay" class="fixed left-0 top-0 z-30 w-full h-screen bg-black opacity-0" style="display: none;"></div>