<?php
	include("includes/header.php");
?>

<div class="relative p-6 bg-white z-1 dark:bg-gray-900 sm:p-0">
	<div class="relative flex flex-col justify-center w-full h-screen dark:bg-gray-900 sm:p-0 lg:flex-row">
		<div class="flex flex-col flex-1 w-full lg:w-1/2">
			<div class="flex flex-col justify-center flex-1 w-full max-w-md mx-auto">
				<div>
					<div class="mb-5 sm:mb-8">
						<img src="assets/img/logo.png" alt="Logo" style="width: 200px;" />
						<h1 class="mb-2 font-semibold text-gray-800 text-title-sm dark:text-white/90 sm:text-title-md">
							Sign In
						</h1>
						<!-- Message container and loading indicator -->
						<div id="loginMessage" class="mt-4 text-center"></div>
						<div id="loadingIndicator" class="mt-4 text-center" style="display:none;">
							<em>Logging in, please wait...</em>
						</div>
					</div>
					<div>
						<!-- The form uses method POST and an id for our JavaScript to hook into -->
						<form id="loginForm" method="post" action="#">
							<div class="space-y-5">
								<div>
									<label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
									Username
									<span class="text-error-500">*</span>
									</label>
									<!-- Note: Changed name to "username" (corrected spelling) -->
									<input type="text" id="username" name="username" placeholder="Enter your username"
										class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" required autofocus />
								</div>
								<div>
									<label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
									Password
									<span class="text-error-500">*</span>
									</label>
									<div x-data="{ showPassword: false }" class="relative">
										<!-- Added id and name "password" -->
										<input :type="showPassword ? 'text' : 'password'" id="password" name="password" placeholder="Enter your password"
											class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-4 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" required />
										<span @click="showPassword = !showPassword"
											class="absolute z-30 text-gray-500 -translate-y-1/2 cursor-pointer right-4 top-1/2 dark:text-gray-400">
											<!-- SVG icons for show/hide password -->
											<svg x-show="!showPassword" class="fill-current" width="20" height="20"
												viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
												<path fill-rule="evenodd" clip-rule="evenodd"
													d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z"
													fill="#98A2B3" />
											</svg>
											<svg x-show="showPassword" class="fill-current" width="20" height="20"
												viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
												<path fill-rule="evenodd" clip-rule="evenodd"
													d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z"
													fill="#98A2B3" />
											</svg>
										</span>
									</div>
								</div>
								<!-- Checkbox and forgot password link -->
								<div class="flex items-center justify-between">
									<div></div>
									<a href="" class="text-sm text-brand-500 hover:text-brand-600 dark:text-brand-400">
									Forgot password?
									</a>
								</div>
								<!-- Button -->
								<div>
									<button type="submit"
										class="flex items-center justify-center w-full px-4 py-3 text-sm font-medium text-white transition rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600">
									Login
									</button>
								</div>
							</div>
						</form>
						<div class="mt-5 text-center">
							<p class="text-sm font-normal text-center text-gray-700 dark:text-gray-400 sm:text-start">
								For support, call
								<span class="text-brand-500 hover:text-brand-600 dark:text-brand-400">
								<strong>0788210800</strong>
								</span>
							</p>
						</div>
					</div>
				</div>
			</div>
		</div>
		<div class="relative items-center hidden w-full h-full bg-brand-950 dark:bg-white/5 lg:grid lg:w-1/2">
			<div class="flex items-center justify-center z-1">
				<div class="absolute right-0 top-0 -z-1 w-full max-w-[250px] xl:max-w-[450px]">
					<img src="assets/img/grid-01.svg" alt="grid" />
				</div>
				<div class="absolute bottom-0 left-0 -z-1 w-full max-w-[250px] rotate-180 xl:max-w-[450px]">
					<img src="assets/img/grid-01.svg" alt="grid" />
				</div>
				<div class="flex flex-col items-center max-w-md">
					<h3 class="mb-2 font-semibold text-white text-title-sm dark:text-white/90 sm:text-title-md" style="font-size: 25px;">
						Welcome to Medisoft
					</h3>
					<p class="text-center text-sm text-white dark:text-white/60 pb-5">
						Medisoft is an advanced medical software designed for <strong>efficient patient management, insurance processing, and secure data handling</strong>.
					</p>
					<h5 class="mb-2 font-semibold text-white text-title-sm dark:text-white/90 sm:text-title-sm" style="font-size: 25px;">
						Connected to RHIE
					</h5>
					<p class="text-center text-sm text-white dark:text-white/60 pb-5">
						This system is securely connected to the <strong>Rwanda Health Information Exchange (RHIE)</strong>, enabling seamless <strong>data exchange and patient history retrieval</strong>.
					</p>
					<h5 class="mb-2 font-semibold text-white text-title-sm dark:text-white/90 sm:text-title-sm" style="font-size: 25px;">
						Available RHIE Services:
					</h5>
					<ul class="text-center text-white text-sm dark:text-white/60">
						<li>✅ Patient Registration</li>
						<li>✅ Medical History Access</li>
						<li>✅ Prescription Tracking</li>
						<li>✅ Encounter and <br> Observation Retrieval</li>
					</ul>
				</div>
			</div>
		</div>
	</div>
</div>
<script>
	document.addEventListener("DOMContentLoaded", function () {
		const loginForm = document.getElementById("loginForm");
		const loginMessage = document.getElementById("loginMessage");
		const loadingIndicator = document.getElementById("loadingIndicator");

		// Helper functions to build the message HTML:
		function displaySuccess(messageText) {
			return `<div class="rounded-xl border border-success-500 bg-success-50 p-4 dark:border-success-500/30 dark:bg-success-500/15">
				      	<div class="flex items-start gap-3">
					        <div class="-mt-0.5 text-success-500">
					          	<svg class="fill-current" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
					            	<path fill-rule="evenodd" clip-rule="evenodd" d="M3.70186 12.0001C3.70186 7.41711 7.41711 3.70186 12.0001 3.70186C16.5831 3.70186 20.2984 7.41711 20.2984 12.0001C20.2984 16.5831 16.5831 20.2984 12.0001 20.2984C7.41711 20.2984 3.70186 16.5831 3.70186 12.0001ZM12.0001 1.90186C6.423 1.90186 1.90186 6.423 1.90186 12.0001C1.90186 17.5772 6.423 22.0984 12.0001 22.0984C17.5772 22.0984 22.0984 17.5772 22.0984 12.0001C22.0984 6.423 17.5772 1.90186 12.0001 1.90186ZM15.6197 10.7395C15.9712 10.388 15.9712 9.81819 15.6197 9.46672C15.2683 9.11525 14.6984 9.11525 14.347 9.46672L11.1894 12.6243L9.6533 11.0883C9.30183 10.7368 8.73198 10.7368 8.38051 11.0883C8.02904 11.4397 8.02904 12.0096 8.38051 12.3611L10.553 14.5335C10.7217 14.7023 10.9507 14.7971 11.1894 14.7971C11.428 14.7971 11.657 14.7023 11.8257 14.5335L15.6197 10.7395Z" fill="#22C55E"/>
					          	</svg>
					        </div>
					        <div>
					          	<h4 class="mb-1 text-sm font-semibold text-gray-800 dark:text-white/90">
					            	Success
					          	</h4>
					          	<p class="text-sm text-gray-500 dark:text-gray-400">
					            	${messageText}
					          	</p>
					        </div>
				      	</div>
				    </div>`;
		}

		function displayError(messageText) {
			return `<div class="rounded-xl border border-error-500 bg-error-50 p-4 dark:border-error-500/30 dark:bg-error-500/15">
				      	<div class="flex items-start gap-3">
					        <div class="-mt-0.5 text-error-500">
					          	<svg class="fill-current" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
					            	<path fill-rule="evenodd" clip-rule="evenodd" d="M20.3499 12.0004C20.3499 16.612 16.6115 20.3504 11.9999 20.3504C7.38832 20.3504 3.6499 16.612 3.6499 12.0004C3.6499 7.38881 7.38833 3.65039 11.9999 3.65039C16.6115 3.65039 20.3499 7.38881 20.3499 12.0004ZM11.9999 22.1504C17.6056 22.1504 22.1499 17.6061 22.1499 12.0004C22.1499 6.3947 17.6056 1.85039 11.9999 1.85039C6.39421 1.85039 1.8499 6.3947 1.8499 12.0004C1.8499 17.6061 6.39421 22.1504 11.9999 22.1504ZM13.0008 16.4753C13.0008 15.923 12.5531 15.4753 12.0008 15.4753L11.9998 15.4753C11.4475 15.4753 10.9998 15.923 10.9998 16.4753C10.9998 17.0276 11.4475 17.4753 11.9998 17.4753L12.0008 17.4753C12.5531 17.4753 13.0008 17.0276 13.0008 16.4753ZM11.9998 6.62898C12.414 6.62898 12.7498 6.96476 12.7498 7.37898L12.7498 13.0555C12.7498 13.4697 12.414 13.8055 11.9998 13.8055C11.5856 13.8055 11.2498 13.4697 11.2498 13.0555L11.2498 7.37898C11.2498 6.96476 11.5856 6.62898 11.9998 6.62898Z" fill="#F04438"/>
					          	</svg>
					        </div>
					        <div>
					          	<h4 class="mb-1 text-sm font-semibold text-gray-800 dark:text-white/90">
					            	Error
					          	</h4>
					          	<p class="text-sm text-gray-500 dark:text-gray-400">
					            	${messageText}
					          	</p>
					        </div>
				      	</div>
				    </div>`;
		}

		loginForm.addEventListener("submit", function (event) {
			event.preventDefault(); // Prevent default submission

			// Clear previous messages and show the loading indicator
			loginMessage.innerHTML = "";
			loadingIndicator.style.display = "block";

			const username = document.getElementById("username").value.trim();
			const password = document.getElementById("password").value.trim();

			if (!username || !password) {
				loginMessage.innerHTML = displayError("Both username and password are required.");
				loadingIndicator.style.display = "none";
				return;
			}

			// Prepare URL-encoded form data
			const formData = new URLSearchParams();
			formData.append("username", username);
			formData.append("password", password);

			// Send the login request using the Fetch API
			fetch("api/auth/login.php", {
					method: "POST",
					headers: {
						"Content-Type": "application/x-www-form-urlencoded"
					},
					body: formData.toString()
				})
				.then(response => response.json())
				.then(data => {
					loadingIndicator.style.display = "none"; // Hide loading indicator

					if (data.status === "success") {
						loginMessage.innerHTML = displaySuccess(data.data.message);
						// Redirect to dashboard.php after a short delay
						setTimeout(() => {
							window.location.href = "dashboard.php";
						}, 1500);
					} else {
						loginMessage.innerHTML = displayError(data.data);
					}
				})
				.catch(error => {
					console.error("Login error:", error);
					loadingIndicator.style.display = "none";
					loginMessage.innerHTML = displayError("An error occurred during login. Please try again.");
				});
		});
	});
</script>

<?php
	include("includes/footer.php");
?>