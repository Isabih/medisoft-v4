<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// Fallback values if not logged in
$loggedInName = isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : 'Unknown User';
$loggedInPost = isset($_SESSION['post']) ? htmlspecialchars($_SESSION['post']) : 'Role';
?>


<header class="sticky top-0 z-50 flex w-full border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
	<div
		class="flex grow flex-col items-center justify-between lg:flex-row lg:px-6">
		<!-- Logo and User Info -->
		<div class="col-md-2 col-sm-4 col-xs-10 position-relative">
			<img src="assets/img/logo.png"
				class="img-fluid img-responsive border border-light shadow-sm rounded" alt="" srcset="">
		</div>
		<div class="col-md-4 col-sm-6 col-xs-12">
			<p class="h6 pt-2">
				&emsp;&emsp;<?php
						if (isset($_SESSION['name'])) {
							echo substr($_SESSION['name'], 0, 28);
						} else {
							echo "login again please.";
						}
						?>
			</p>
			<!-- &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small> -->
		</div>
		<div
			:class="menuToggle ? 'flex' : 'hidden'"
			class="shadow-theme-md w-full items-center justify-between gap-4 px-5 py-4 lg:flex lg:justify-end lg:px-0 lg:shadow-none">
			<!-- User Area -->
			
		</div>
	</div>
</header>

<script>
	document.addEventListener("DOMContentLoaded", function() {
		const logoutButton = document.getElementById("logoutButton");

		logoutButton.addEventListener("click", function() {
			fetch("api/auth/logout.php", {
					method: "POST",
				})
				.then(response => response.json())
				.then(data => {
					if (data.status === "success") {
						window.location.href = "login.php";
					} else {
						alert("Logout failed. Please try again.");
					}
				})
				.catch(error => {
					console.error("Logout error:", error);
					alert("An error occurred while logging out.");
				});
		});
	});
</script>