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
					<!-- <li>
						<a href="dashboard.php" class="menu-item <?php echo ($currentPage == 'dashboard.php' ? 'menu-item-active ' : 'menu-item-inactive'); ?> group">
							<svg xmlns="http://www.w3.org/2000/svg" class="menu-item-icon-inactive" width="24" height="24" viewBox="0 0 24 24">
								<path fill="currentColor" d="M9 8.5a1 1 0 1 1-2 0a1 1 0 0 1 2 0M6 13a1 1 0 1 0 0-2a1 1 0 0 0 0 2m12 0a1 1 0 1 0 0-2a1 1 0 0 0 0 2m-2-3.5a1 1 0 1 0 0-2a1 1 0 0 0 0 2" opacity="0.5" />
								<path fill="currentColor" d="m15.943 10.498l-4.055 4.505A2 2 0 0 0 10 17h4a2 2 0 0 0-.603-1.431l3.66-4.067a.75.75 0 1 0-1.114-1.004M5 15.25a.75.75 0 0 0 0 1.5h1.5a.75.75 0 0 0 0-1.5zm14.75.75a.75.75 0 0 0-.75-.75h-1.5a.75.75 0 0 0 0 1.5H19a.75.75 0 0 0 .75-.75m-7-10a.75.75 0 0 0-1.5 0v1.5a.75.75 0 0 0 1.5 0z" />
								<path fill="currentColor" d="M12 3.25C6.063 3.25 1.25 8.063 1.25 14c0 1.498.307 2.927.862 4.224l.005.012c.215.502.363.848.817 1.332c.183.195.439.39.677.548c.238.157.519.315.77.407c.624.227 1.168.227 1.937.227h11.364c.769 0 1.313 0 1.937-.227c.252-.092.532-.25.77-.407s.494-.353.677-.548c.454-.484.603-.83.817-1.332l.005-.012c.555-1.297.862-2.726.862-4.224c0-5.937-4.813-10.75-10.75-10.75M2.75 14a9.25 9.25 0 0 1 18.5 0c0 1.292-.264 2.52-.741 3.634c-.204.477-.267.62-.536.907c-.071.075-.22.197-.41.323c-.19.125-.36.214-.458.25c-.352.128-.632.136-1.502.136H6.397c-.87 0-1.15-.008-1.502-.136a2.6 2.6 0 0 1-.458-.25a2.6 2.6 0 0 1-.41-.323c-.269-.287-.332-.43-.536-.907A9.2 9.2 0 0 1 2.75 14" />
							</svg>
							<span class="menu-item-text">
								Dashboard
							</span>
						</a>
					</li>
					<li>
						<a href="users.php" class="menu-item <?php echo ($currentPage == 'users.php' ? 'menu-item-active ' : 'menu-item-inactive'); ?> group">
							<svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24">
								<g fill="none" stroke="currentColor" stroke-width="1.5">
									<circle cx="9" cy="6" r="4" />
									<path stroke-linecap="round" d="M15 9a3 3 0 1 0 0-6M5.89 20.584C6.825 20.85 7.882 21 9 21c3.866 0 7-1.79 7-4s-3.134-4-7-4s-7 1.79-7 4c0 .345.077.68.22 1M18 14c1.754.385 3 1.359 3 2.5c0 1.03-1.014 1.923-2.5 2.37" />
								</g>
							</svg>
							<span class="menu-item-text">
								Users Management
							</span>
						</a>
					</li> -->
					<li>
						<a href="cashier.php" class="menu-item <?php echo ($currentPage == 'cashier.php' ? 'menu-item-active ' : 'menu-item-inactive'); ?> group">
							<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
								<path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.5 17.5c0 1.886 0 2.828.586 3.414s1.528.586 3.414.586h11c1.886 0 2.828 0 3.414-.586s.586-1.528.586-3.414m-11.5 2h4m2.5-14v3m-1.5-3h3c.466 0 .699 0 .883-.076a1 1 0 0 0 .54-.541c.077-.184.077-.417.077-.883s0-.699-.076-.883a1 1 0 0 0-.541-.54C18.699 2.5 18.466 2.5 18 2.5h-3c-.466 0-.699 0-.883.076a1 1 0 0 0-.54.541c-.077.184-.077.417-.077.883s0 .699.076.883a1 1 0 0 0 .541.54c.184.077.417.077.883.077m6.5 12h-19l1.304-5.868c.334-1.501.5-2.252 1.049-2.692S6.17 8.5 7.709 8.5h8.582c1.539 0 2.308 0 2.856.44c.549.44.715 1.19 1.05 2.692zm-14-6H8m3.75 0h.5m3.75 0h.5m-9 3H8m3.75 0h.5m3.75 0h.5" color="currentColor" />
							</svg>
							<span class="menu-item-text">
								Cashier
							</span>
						</a>
					</li>
					<!-- <li>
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
					<li>
						<a href="reports.php" class="menu-item <?php echo ($currentPage == 'reports.php' ? 'menu-item-active ' : 'menu-item-inactive'); ?> group">
							<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
								<g fill="none" stroke="currentColor" stroke-width="1.5">
									<path stroke-linecap="round" d="M18 10h-5" />
									<path d="M10 3h6.5c.464 0 .697 0 .892.026a3 3 0 0 1 2.582 2.582c.026.195.026.428.026.892" />
									<path stroke-linecap="round" d="M22 11.798c0-2.632 0-3.949-.77-4.804a3 3 0 0 0-.224-.225C20.151 6 18.834 6 16.202 6h-.374c-1.153 0-1.73 0-2.268-.153a4 4 0 0 1-.848-.352C12.224 5.224 11.816 4.815 11 4l-.55-.55c-.274-.274-.41-.41-.554-.53a4 4 0 0 0-2.18-.903C7.53 2 7.336 2 6.95 2c-.883 0-1.324 0-1.692.07A4 4 0 0 0 2.07 5.257C2 5.626 2 6.068 2 6.95M21.991 16c-.036 2.48-.22 3.885-1.163 4.828C19.657 22 17.771 22 14 22h-4c-3.771 0-5.657 0-6.828-1.172S2 17.771 2 14v-3" />
								</g>
							</svg>
							<span class="menu-item-text">
								Reports
							</span>
						</a>
					</li> -->
				</ul>
			</div>
		</nav>
	</div>
</aside>
<div id="sidebarOverlay" class="fixed left-0 top-0 z-30 w-full h-screen bg-black opacity-0" style="display: none;"></div>