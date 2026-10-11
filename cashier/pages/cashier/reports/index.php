<?php
// pages/cashier/reports/reports.php - Combined Cashier, Income, and Monthly Reports
?>
<div class="col-span-12" x-data="cashierReport()">
    <div class="rounded-2xl border border-gray-200 bg-white px-5 pb-5 pt-5 dark:border-gray-800 dark:bg-white/[0.03] sm:px-6 sm:pt-6">
        <div class="flex flex-col gap-5 mb-6 sm:flex-row sm:justify-between">
            <div class="w-full">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
                    Filter Cashier Report by Date
                </h3>
            </div>
            <div class="flex flex-wrap items-start w-full gap-3 sm:justify-end">
                <!-- Date Picker -->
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
                <button class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium text-white transition rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600" @click="fetchReport">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                        <path fill="none" stroke="#fff" stroke-linecap="round" stroke-width="1.5" d="M20.058 9.723c.948-.534 1.423-.801 1.682-1.232c.26-.43.26-.949.26-1.987v-.69c0-1.326 0-1.99-.44-2.402C21.122 3 20.415 3 19 3H5c-1.414 0-2.121 0-2.56.412S2 4.488 2 5.815v.69c0 1.037 0 1.556.26 1.986s.733.698 1.682 1.232l2.913 1.64c.636.358.955.537 1.183.735c.474.411.766.895.898 1.49c.064.284.064.618.064 1.285v2.67c0 .909 0 1.364.252 1.718c.252.355.7.53 1.594.88c1.879.734 2.818 1.101 3.486.683S15 19.452 15 17.542v-2.67c0-.666 0-1 .064-1.285a2.68 2.68 0 0 1 .899-1.49" />
                    </svg>
                    Filter
                </button>
            </div>
        </div>

        <template x-if="loading">
            <p class="text-center text-gray-500">Loading report...</p>
        </template>

        <template x-if="!loading && result">
            <div class="overflow-x-auto">
                <h4 class="mb-4 text-gray-700 dark:text-white/80 text-md">
                    <strong x-text="`Period: ${result.from} to ${result.to}`"></strong>
                </h4>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-3">
                    <div
                        class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
                        >
                        <p class="text-theme-sm text-gray-500 dark:text-gray-400">
                            Total in caisse
                        </p>
                        <div class="mt-3 flex items-end justify-between">
                            <div>
                                <h4 class="text-2xl font-bold text-gray-800 dark:text-white/90" x-text="result.formatted.cash_total"></h4>
                            </div>
                        </div>
                    </div>
                    <div
                        class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
                        >
                        <p class="text-theme-sm text-gray-500 dark:text-gray-400">
                            Debts
                        </p>
                        <div class="mt-3 flex items-end justify-between">
                            <div>
                                <h4 class="text-2xl font-bold text-gray-800 dark:text-white/90" x-text="result.formatted.debt_total"></h4>
                            </div>
                        </div>
                    </div>
                    <div
                        class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
                        >
                        <p class="text-theme-sm text-gray-500 dark:text-gray-400">Total</p>
                        <div class="mt-3 flex items-end justify-between">
                            <div>
                                <h4 class="text-2xl font-bold text-gray-800 dark:text-white/90" x-text="result.formatted.grand_total"></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <template x-if="error">
            <p class="text-red-500 mt-4 text-sm" x-text="error"></p>
        </template>
    </div>
</div>

<!-- Income Report Summary -->
<div class="col-span-12 mt-8" x-data="incomeReport()">
    <div class="rounded-2xl border border-gray-200 bg-white px-5 pb-5 pt-5 dark:border-gray-800 dark:bg-white/[0.03] sm:px-6 sm:pt-6">
        <div class="flex flex-col gap-5 mb-6 sm:flex-row sm:justify-between">
            <div class="w-full">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
                    Income Report Summary
                </h3>
            </div>
            <div class="flex flex-wrap items-start w-full gap-3 sm:justify-end">
                <!-- Date Picker -->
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
                <button class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium text-white transition rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600" @click="fetchIncomeReport">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                        <path fill="none" stroke="#fff" stroke-linecap="round" stroke-width="1.5" d="M20.058 9.723c.948-.534 1.423-.801 1.682-1.232c.26-.43.26-.949.26-1.987v-.69c0-1.326 0-1.99-.44-2.402C21.122 3 20.415 3 19 3H5c-1.414 0-2.121 0-2.56.412S2 4.488 2 5.815v.69c0 1.037 0 1.556.26 1.986s.733.698 1.682 1.232l2.913 1.64c.636.358.955.537 1.183.735c.474.411.766.895.898 1.49c.064.284.064.618.064 1.285v2.67c0 .909 0 1.364.252 1.718c.252.355.7.53 1.594.88c1.879.734 2.818 1.101 3.486.683S15 19.452 15 17.542v-2.67c0-.666 0-1 .064-1.285a2.68 2.68 0 0 1 .899-1.49" />
                    </svg>
                    Filter
                </button>
            </div>
        </div>

        <template x-if="loading">
            <p class="text-center text-gray-500">Loading income summary...</p>
        </template>

        <template x-if="!loading && result">
            <div class="overflow-x-auto">
                <h4 class="mb-4 text-gray-700 dark:text-white/80 text-md">
                    <strong x-text="`Income from ${result.date_range[0]} to ${result.date_range[1]}`"></strong>
                </h4>
                <p class="text-md text-gray-700 dark:text-white/90">
                    <strong>Total Income:</strong> <span x-text="result.formatted.grand_total"></span>
                </p>
                <div class="mt-4">
                    <a :href="`cashier-report.php?from=${from}&to=${to}&full=true`" target="_blank">
                        <button class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium text-white transition rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                                <g fill="none" stroke="#fff" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                                    <path d="M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v0a2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2m0 12v-5m3 5v-1m3 1v-3" />
                                </g>
                            </svg>
                            View Full Report
                        </button>
                    </a>
                </div>
            </div>
        </template>

        <template x-if="error">
            <p class="text-red-500 mt-4 text-sm" x-text="error"></p>
        </template>
    </div>
</div>

<!-- Monthly Summary -->
<div class="col-span-12 mt-8" x-data="monthlyTool()">
    <div class="rounded-2xl border border-gray-200 bg-white px-5 py-6 dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-col gap-5 sm:flex-row sm:justify-between mb-4">
            <div class="w-full">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
                    Monthly Data Collection Summary
                </h3>
            </div>
            <div class="flex flex-wrap items-start w-full gap-3 sm:justify-end">
                <div class="relative">
                    <button class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                            <g fill="none">
                                <path stroke="currentColor" stroke-linecap="round" stroke-width="1.5" d="M14 22h-4c-3.771 0-5.657 0-6.828-1.172S2 17.771 2 14v-2c0-3.771 0-5.657 1.172-6.828S6.229 4 10 4h4c3.771 0 5.657 0 6.828 1.172S22 8.229 22 12v2c0 3.771 0 5.657-1.172 6.828c-.653.654-1.528.943-2.828 1.07M7 4V2.5M17 4V2.5M21.5 9H10.75M2 9h3.875" />
                                <path fill="currentColor" d="M18 17a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0" />
                            </g>
                        </svg>
                    </button>
                    <select x-model="period" class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-11 pr-4 text-sm focus:border-brand-300 focus:ring-0" x-init="loadPeriods">
                        <option value="">Select Month</option>
                        <template x-for="p in periods" :key="p">
                            <option :value="p" x-text="p"></option>
                        </template>
                    </select>
                </div>
                <button class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium text-white transition rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600" @click="fetchMonthly">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                        <path fill="none" stroke="#fff" stroke-linecap="round" stroke-width="1.5" d="M20.058 9.723c.948-.534 1.423-.801 1.682-1.232c.26-.43.26-.949.26-1.987v-.69c0-1.326 0-1.99-.44-2.402C21.122 3 20.415 3 19 3H5c-1.414 0-2.121 0-2.56.412S2 4.488 2 5.815v.69c0 1.037 0 1.556.26 1.986s.733.698 1.682 1.232l2.913 1.64c.636.358.955.537 1.183.735c.474.411.766.895.898 1.49c.064.284.064.618.064 1.285v2.67c0 .909 0 1.364.252 1.718c.252.355.7.53 1.594.88c1.879.734 2.818 1.101 3.486.683S15 19.452 15 17.542v-2.67c0-.666 0-1 .064-1.285a2.68 2.68 0 0 1 .899-1.49" />
                    </svg>
                    Filter
                </button>
            </div>
        </div>

        <template x-if="loading">
            <p class="text-center text-gray-500">Loading summary...</p>
        </template>

        <template x-if="!loading && result">
            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] xl:w-full"
            >
                <div
                    class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800"
                    >
                    <h3 class="font-medium text-gray-800 text-theme-xl dark:text-white/90">
                        Health: 
                    </h3>
                    <h4 class="text-base font-medium text-gray-700 dark:text-gray-400" x-text="result.hc"></h4>
                </div>
                <div class="p-5 xl:p-8">
                    <div
                        class="flex flex-col gap-6 mb-9 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <span
                                class="mb-2 text-base font-semibold text-gray-800 dark:text-white/90"
                            >
                                District:
                            </span>
                            <span class="block text-sm text-gray-500 dark:text-gray-400"  x-text="result.district"></span>
                            <span
                                class="mb-2 text-base font-semibold text-gray-800 dark:text-white/90"
                            >
                                Month:
                            </span>
                            <span class="block text-sm text-gray-500 dark:text-gray-400"  x-text="result.period"></span>
                        </div>
                        <div
                            class="h-px w-full bg-gray-200 dark:bg-gray-800 sm:h-[158px] sm:w-px"
                        ></div>
                        <div class="sm:text-right">
                            <span
                                class="mb-2 text-base font-semibold text-gray-800 dark:text-white/90"
                            >
                                Days in Month:
                            </span>
                            <span class="block text-sm text-gray-500 dark:text-gray-400" x-text="result.days_in_month"></span>
                            <span
                                class="mb-2 text-base font-semibold text-gray-800 dark:text-white/90"
                            >
                                Total Income:
                            </span>
                            <span class="block text-sm text-gray-500 dark:text-gray-400" x-text="result.grand_total.formatted + ' FRW'"></span>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-3">
                        <a :href="`cashier-data-collection.php?period=${period}`" target="_blank">
                            <button
                                class="flex items-center justify-center gap-2 px-4 py-3 text-sm font-medium text-white rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                                    <g fill="none" stroke="#fff" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                                        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                                        <path d="M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v0a2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2m0 12v-5m3 5v-1m3 1v-3" />
                                    </g>
                                </svg>
                                View Full Report
                            </button>
                        </a>
                    </div>
                </div>
            </div>
        </template>

        <template x-if="error">
            <p class="text-sm text-red-500" x-text="error"></p>
        </template>
    </div>
</div>

<script>
    function cashierReport() {
        const today = new Date().toISOString().split('T')[0];
        return {
            from: today,
            to: today,
            result: null,
            error: '',
            loading: false,

            fetchReport() {
                this.error = '';
                this.result = null;

                if (!this.from || !this.to) {
                    this.error = 'Please select both from and to dates.';
                    return;
                }

                this.loading = true;

                fetch('api/cashier/report/getSummary.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ from: this.from, to: this.to })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        this.result = data.data;
                    } else {
                        this.error = data.data || 'Failed to load report.';
                    }
                })
                .catch(() => {
                    this.error = 'Request failed. Please try again.';
                })
                .finally(() => {
                    this.loading = false;
                });
            }
        }
    }

    function incomeReport() {
        const today = new Date().toISOString().split('T')[0];
        return {
            from: today,
            to: today,
            result: null,
            error: '',
            loading: false,

            fetchIncomeReport() {
                this.error = '';
                this.result = null;

                if (!this.from || !this.to) {
                    this.error = 'Please select both from and to dates.';
                    return;
                }

                this.loading = true;

                fetch('api/cashier/report/incomeReport.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ from: this.from, to: this.to, full: true })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        this.result = data.data;
                    } else {
                        this.error = data.data || 'Failed to load income report.';
                    }
                })
                .catch(() => {
                    this.error = 'Income report request failed.';
                })
                .finally(() => {
                    this.loading = false;
                });
            }
        }
    }

    function monthlyTool() {
        return {
            period: '',
            periods: [],
            result: null,
            loading: false,
            error: '',

            loadPeriods() {
                fetch('api/cashier/report/getPeriods.php')
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            this.periods = data.data;
                        } else {
                            this.error = 'Failed to load periods.';
                        }
                    });
            },

            fetchMonthly() {
                if (!this.period) {
                    this.error = 'Please select a month.';
                    return;
                }

                this.loading = true;
                this.error = '';
                this.result = null;

                fetch('api/cashier/report/monthlyReport.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ period: this.period })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        this.result = data.data;
                    } else {
                        this.error = data.data || 'Failed to load data.';
                    }
                })
                .catch(() => {
                    this.error = 'Request failed. Please try again.';
                })
                .finally(() => {
                    this.loading = false;
                });
            }
        }
    }
</script>
