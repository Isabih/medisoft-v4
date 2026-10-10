<?php
	// pages/cashier/users/index.php
	// User‑by‑user Caisse Summary Interface (Alpine‑driven)

	// Fetch user list for the select box
	require_once __DIR__ . '/../../../config/db.php';
	$userOptions = $pdo
		->query("SELECT id, fullname FROM users ORDER BY fullname ASC")
		->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="col-span-12" x-data="userCaisseReport()" x-init="loadUsers()">
	<div class="rounded-2xl border border-gray-200 bg-white px-5 pb-5 pt-5 dark:border-gray-800 dark:bg-white/[0.03] sm:px-6 sm:pt-6">
		<div class="flex flex-col gap-5 mb-6 sm:flex-row sm:justify-between">
			<div class="w-full">
				<h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
					User Caisse Summary
				</h3>
			</div>
			<div class="flex items-start w-full gap-3 sm:justify-end">
				<!-- User selector -->
				<div class="relative">
					<button class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
						<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                            <g fill="none">
                                <path stroke="currentColor" stroke-linecap="round" stroke-width="1.5" d="M14 22h-4c-3.771 0-5.657 0-6.828-1.172S2 17.771 2 14v-2c0-3.771 0-5.657 1.172-6.828S6.229 4 10 4h4c3.771 0 5.657 0 6.828 1.172S22 8.229 22 12v2c0 3.771 0 5.657-1.172 6.828c-.653.654-1.528.943-2.828 1.07M7 4V2.5M17 4V2.5M21.5 9H10.75M2 9h3.875" />
                                <path fill="currentColor" d="M18 17a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0" />
                            </g>
                        </svg>
					</button>
					<select
						x-model="user"
						class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-11 pr-4 text-sm focus:border-brand-300 focus:ring-0"
					>
						<option value="">Select User</option>
						<template x-for="u in users" :key="u.id">
							<option :value="u.id" x-text="u.fullname"></option>
						</template>
					</select>
				</div>
				<!-- From date -->
				<div class="relative">
					<button class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
						<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                            <g fill="none">
                                <path stroke="currentColor" stroke-linecap="round" stroke-width="1.5" d="M14 22h-4c-3.771 0-5.657 0-6.828-1.172S2 17.771 2 14v-2c0-3.771 0-5.657 1.172-6.828S6.229 4 10 4h4c3.771 0 5.657 0 6.828 1.172S22 8.229 22 12v2c0 3.771 0 5.657-1.172 6.828c-.653.654-1.528.943-2.828 1.07M7 4V2.5M17 4V2.5M21.5 9H10.75M2 9h3.875" />
                                <path fill="currentColor" d="M18 17a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0" />
                            </g>
                        </svg>
					</button>
					<input
						type="date"
						x-model="from"
						class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-11 pr-4 text-sm focus:border-brand-300 focus:ring-0"
					/>
				</div>
				<!-- To date -->
				<div class="relative">
					<button class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
						<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                            <g fill="none">
                                <path stroke="currentColor" stroke-linecap="round" stroke-width="1.5" d="M14 22h-4c-3.771 0-5.657 0-6.828-1.172S2 17.771 2 14v-2c0-3.771 0-5.657 1.172-6.828S6.229 4 10 4h4c3.771 0 5.657 0 6.828 1.172S22 8.229 22 12v2c0 3.771 0 5.657-1.172 6.828c-.653.654-1.528.943-2.828 1.07M7 4V2.5M17 4V2.5M21.5 9H10.75M2 9h3.875" />
                                <path fill="currentColor" d="M18 17a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0" />
                            </g>
                        </svg>
					</button>
					<input
						type="date"
						x-model="to"
						class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-11 pr-4 text-sm focus:border-brand-300 focus:ring-0"
					/>
				</div>
				<!-- Filter button -->
				<button
					class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium text-white transition rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600"
					@click="fetchSummary"
				>
					<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                        <path fill="none" stroke="#fff" stroke-linecap="round" stroke-width="1.5" d="M20.058 9.723c.948-.534 1.423-.801 1.682-1.232c.26-.43.26-.949.26-1.987v-.69c0-1.326 0-1.99-.44-2.402C21.122 3 20.415 3 19 3H5c-1.414 0-2.121 0-2.56.412S2 4.488 2 5.815v.69c0 1.037 0 1.556.26 1.986s.733.698 1.682 1.232l2.913 1.64c.636.358.955.537 1.183.735c.474.411.766.895.898 1.49c.064.284.064.618.064 1.285v2.67c0 .909 0 1.364.252 1.718c.252.355.7.53 1.594.88c1.879.734 2.818 1.101 3.486.683S15 19.452 15 17.542v-2.67c0-.666 0-1 .064-1.285a2.68 2.68 0 0 1 .899-1.49" />
                    </svg>
					Filter
				</button>
			</div>
		</div>

		<!-- Loading -->
		<template x-if="loading">
			<p class="text-center text-gray-500">Loading...</p>
		</template>

		<!-- Error -->
		<template x-if="error">
			<p class="text-red-500 mt-2 text-sm" x-text="error"></p>
		</template>

		<!-- Summary Cards -->
		<template x-if="!loading && summary">
			<div class="overflow-x-auto">
				<h4 class="mb-4 text-gray-700 dark:text-white/80 text-md">
		          	<strong>User:</strong>
		          	<span x-text="summary.fullname"></span>
		        </h4>
		        <h4 class="mb-4 text-gray-700 dark:text-white/80 text-md">
		          	<strong>Period:</strong>
		          	<span x-text="summary.from"></span>
		          	&rarr;
		          	<span x-text="summary.to"></span>
		        </h4>
				<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-3">
					<div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
						<p class="text-sm text-gray-500">Cash Total</p>
						<h4 class="text-2xl font-bold text-gray-800 dark:text-white/90" x-text="summary.cash_total_formatted"></h4>
					</div>
					<div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
						<p class="text-sm text-gray-500">Debts</p>
						<h4 class="text-2xl font-bold text-gray-800 dark:text-white/90" x-text="summary.debt_total_formatted"></h4>
					</div>
					<div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
						<p class="text-sm text-gray-500">Grand Total</p>
						<h4 class="text-2xl font-bold text-gray-800 dark:text-white/90" x-text="summary.grand_total_formatted"></h4>
					</div>
				</div>
			</div>
		</template>
	</div>
</div>

<script>
	function userCaisseReport() {
		const today = new Date().toISOString().split('T')[0];
		return {
			users: [],        // loaded from PHP
			user: '',         // selected user id
			from: today,
			to: today,
			loading: false,
			error: '',
			summary: null,

			loadUsers() {
				// seed users list from PHP
				this.users = <?= json_encode($userOptions, JSON_NUMERIC_CHECK) ?>;
			},

			async fetchSummary() {
				this.error = '';
				this.summary = null;
				if (!this.user) {
					this.error = 'Please select a user.';
					return;
				}
				if (!this.from || !this.to) {
					this.error = 'Please select both from and to dates.';
					return;
				}
				this.loading = true;
				try {
					const res = await fetch('api/cashier/users/userCaisse.php', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({
							userId: this.user,
							from: this.from,
							to: this.to
						})
					});
					const json = await res.json();
					if (json.status === 'success') {
						this.summary = json.data;
					} else {
						this.error = json.data || 'Failed to load summary.';
					}
				} catch (e) {
					this.error = 'Request failed: ' + e.message;
				} finally {
					this.loading = false;
				}
			}
		}
	}
</script>
