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
		class="flex grow flex-col items-center justify-between lg:flex-row lg:px-6"
		>
		<div
			class="flex w-full items-center justify-between gap-2 border-b border-gray-200 px-3 py-3 sm:gap-4 lg:justify-normal lg:border-b-0 lg:px-0 lg:py-4 dark:border-gray-800"
			>
			<img src="assets/img/logo.png" alt="Logo" style="width: 150px;" />
		</div>
		<div
			:class="menuToggle ? 'flex' : 'hidden'"
			class="shadow-theme-md w-full items-center justify-between gap-4 px-5 py-4 lg:flex lg:justify-end lg:px-0 lg:shadow-none"
			>
			<!-- User Area -->
			<div class="relative" id="profileArea">
				<button id="dropdownToggleButton" class="flex items-center text-gray-700 dark:text-gray-400 focus:outline-none" aria-label="Toggle User Menu">
					<span class="mr-3 h-11 w-11 overflow-hidden rounded-full">
						<img src="assets/img/avatar.png" alt="User" />
					</span>
					<span class="text-theme-sm mr-1 block font-medium">
						<?= $loggedInName ?>
					</span>
					<svg
						:class="dropdownOpen && 'rotate-180'"
						class="stroke-gray-500 dark:stroke-gray-400"
						width="18"
						height="20"
						viewBox="0 0 18 20"
						fill="none"
						xmlns="http://www.w3.org/2000/svg"
					>
						<path
							d="M4.3125 8.65625L9 13.3437L13.6875 8.65625"
							stroke=""
							stroke-width="1.5"
							stroke-linecap="round"
							stroke-linejoin="round"
						/>
					</svg>
				</button>
				<!-- Dropdown Start -->
				<div id="dropdownMenu" class="shadow-theme-lg dark:bg-gray-dark absolute right-0 mt-[17px] flex w-[260px] flex-col rounded-2xl border border-gray-200 bg-white p-3 dark:border-gray-800" style="display: none; opacity: 0;">
					<div>
						<span class="text-theme-sm block font-medium text-gray-700 dark:text-gray-400">
							<?= $loggedInName ?>
						</span>
						<span class="text-theme-xs mt-0.5 block text-gray-500 dark:text-gray-400">
							<?= ucfirst($loggedInPost) ?>
						</span>
					</div>
					<button id="logoutButton" class="group text-theme-sm mt-3 flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300">
						<svg
							class="fill-gray-500 group-hover:fill-gray-700 dark:group-hover:fill-gray-300"
							width="24"
							height="24"
							viewBox="0 0 24 24"
							fill="none"
							xmlns="http://www.w3.org/2000/svg"
						>
							<path
								fill-rule="evenodd"
								clip-rule="evenodd"
								d="M15.1007 19.247C14.6865 19.247 14.3507 18.9112 14.3507 18.497L14.3507 14.245H12.8507V18.497C12.8507 19.7396 13.8581 20.747 15.1007 20.747H18.5007C19.7434 20.747 20.7507 19.7396 20.7507 18.497L20.7507 5.49609C20.7507 4.25345 19.7433 3.24609 18.5007 3.24609H15.1007C13.8581 3.24609 12.8507 4.25345 12.8507 5.49609V9.74501L14.3507 9.74501V5.49609C14.3507 5.08188 14.6865 4.74609 15.1007 4.74609L18.5007 4.74609C18.9149 4.74609 19.2507 5.08188 19.2507 5.49609L19.2507 18.497C19.2507 18.9112 18.9149 19.247 18.5007 19.247H15.1007ZM3.25073 11.9984C3.25073 12.2144 3.34204 12.4091 3.48817 12.546L8.09483 17.1556C8.38763 17.4485 8.86251 17.4487 9.15549 17.1559C9.44848 16.8631 9.44863 16.3882 9.15583 16.0952L5.81116 12.7484L16.0007 12.7484C16.4149 12.7484 16.7507 12.4127 16.7507 11.9984C16.7507 11.5842 16.4149 11.2484 16.0007 11.2484L5.81528 11.2484L9.15585 7.90554C9.44864 7.61255 9.44847 7.13767 9.15547 6.84488C8.86248 6.55209 8.3876 6.55226 8.09481 6.84525L3.52309 11.4202C3.35673 11.5577 3.25073 11.7657 3.25073 11.9984Z"
								fill=""
							/>
						</svg>
						Sign out
					</button>
				</div>
			</div>
		</div>
	</div>
</header>

<script>
	document.addEventListener("DOMContentLoaded", function () {
	    const logoutButton = document.getElementById("logoutButton");

	    logoutButton.addEventListener("click", function () {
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
