<?php
    // pages/cashier/analysis/index.php
?>
<div class="col-span-12" x-data="analysisReport()" x-init="fetchData()">
    <div class="rounded-2xl border border-gray-200 bg-white px-5 py-5 dark:border-gray-800 dark:bg-white/[0.03] sm:px-6 sm:pt-6">
        <!-- Header & Controls -->
        <div class="flex flex-col gap-5 mb-6 sm:flex-row sm:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Analysis</h3>
            </div>
            <div class="flex flex-wrap items-start w-full gap-3 sm:justify-end">
                <div class="relative">
                    <button class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                        <!-- calendar icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                            <g fill="none">
                                <path stroke="currentColor" stroke-linecap="round" stroke-width="1.5" d="M14 22h-4c-3.771 0-5.657 0-6.828-1.172S2 17.771 2 14v-2c0-3.771 0-5.657 1.172-6.828S6.229 4 10 4h4c3.771 0 5.657 0 6.828 1.172S22 8.229 22 12v2c0 3.771 0 5.657-1.172 6.828c-.653.654-1.528.943-2.828 1.07M7 4V2.5M17 4V2.5M21.5 9H10.75M2 9h3.875"/>
                                <path fill="currentColor" d="M18 17a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0"/>
                            </g>
                        </svg>
                    </button>
                    <input type="date" x-model="date" class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-11 pr-4 text-sm focus:border-brand-300 focus:ring-0" />
                </div>
                <button
                    @click="fetchData"
                    class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium text-white transition rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                        <path fill="none" stroke="#fff" stroke-linecap="round" stroke-width="1.5" d="M20.058 9.723c.948-.534 1.423-.801 1.682-1.232c.26-.43.26-.949.26-1.987v-.69c0-1.326 0-1.99-.44-2.402C21.122 3 20.415 3 19 3H5c-1.414 0-2.121 0-2.56.412S2 4.488 2 5.815v.69c0 1.037 0 1.556.26 1.986s.733.698 1.682 1.232l2.913 1.64c.636.358.955.537 1.183.735c.474.411.766.895.898 1.49c.064.284.064.618.064 1.285v2.67c0 .909 0 1.364.252 1.718c.252.355.7.53 1.594.88c1.879.734 2.818 1.101 3.486.683S15 19.452 15 17.542v-2.67c0-.666 0-1 .064-1.285a2.68 2.68 0 0 1 .899-1.49"/>
                    </svg>
                    Filter
                </button>
            </div>
        </div>

        <!-- Loading -->
        <template x-if="loading">
            <div class="text-center py-6 text-gray-500">Loading...</div>
        </template>

        <!-- Error -->
        <template x-if="error">
            <div class="text-red-600 py-3" x-text="error"></div>
        </template>

        <!-- No data -->
        <template x-if="!loading && !error && records.length === 0">
            <div class="text-gray-600 py-3">No unpaid items found for this date.</div>
        </template>

        <!-- Data Table -->
        <template x-if="!loading && records.length">
            <div class="overflow-x-auto">
                <h4 class="mb-4 text-gray-700 dark:text-white/80"><strong x-text="`Date: ${formatDate(date)}`"></strong></h4>
                <table class="w-full text-sm border-collapse border">
                    <thead>
                        <tr class="bg-gray-200">
                            <th class="border px-3 py-2">No</th>
                            <th class="border px-3 py-2">Client ID</th>
                            <th class="border px-3 py-2">Beneficiary</th>
                            <th class="border px-3 py-2">Insurance</th>
                            <th class="border px-3 py-2">Items</th>
                            <th class="border px-3 py-2">Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="rec in records" :key="rec.no">
                            <tr :class="rec.no % 2 ? 'bg-white' : 'bg-gray-50'">
                                <td class="border px-3 py-2 text-center" x-text="rec.no"></td>
                                <td class="border px-3 py-2 text-center" x-text="rec.client_id"></td>
                                <td class="border px-3 py-2" x-text="rec.beneficiary"></td>
                                <td class="border px-3 py-2 text-center" x-text="rec.insurance"></td>
                                <td class="border px-3 py-2">
                                    <template x-for="itm in rec.items" :key="itm.description + itm.total">
                                        <div class="flex justify-between">
                                            <span x-text="itm.description"></span>
                                            <span x-text="`${itm.quantity}×${itm.unit_price} = ${itm.total}`"></span>
                                        </div>
                                    </template>
                                </td>
                                <td class="border px-3 py-2 text-right font-medium" x-text="rec.due"></td>
                            </tr>
                        </template>
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="5" class="border px-3 py-2 text-right">Total Général</td>
                            <td class="border px-3 py-2 text-right" x-text="totalDueAll"></td>
                        </tr>
                    </tbody>
                </table>

                <!-- Pagination -->
                <div class="flex justify-center items-center gap-2 mt-4">
                    <button 
                        class="px-3 py-1 border rounded disabled:opacity-50" 
                        :disabled="page<=1" 
                        @click="goPage(page-1)"
                    >&laquo; Prev</button>
                    <span>Page <span x-text="page"></span> / <span x-text="totalPages"></span></span>
                    <button 
                        class="px-3 py-1 border rounded disabled:opacity-50" 
                        :disabled="page>=totalPages" 
                        @click="goPage(page+1)"
                    >Next &raquo;</button>
                </div>
            </div>
        </template>
    </div>
</div>

<script>
    function analysisReport() {
        const today = new Date().toISOString().substr(0,10);
        return {
            date: today,
            page: 1,
            totalPages: 1,
            records: [],
            totalDueAll: '',
            loading: false,
            error: '',

            formatDate(d) {
                return new Date(d).toLocaleDateString('fr-FR', { year:'numeric',month:'long',day:'numeric' });
            },

            async fetchData() {
                this.loading = true;
                this.error = '';
                try {
                    const res = await fetch('api/cashier/analysis/notPaidItems.php', {
                        method:'POST',
                        headers:{'Content-Type':'application/json'},
                        body: JSON.stringify({ date:this.date, page:this.page })
                    });
                    const json = await res.json();
                    if (json.status==='success') {
                        this.page          = json.data.page;
                        this.totalPages    = json.data.total_pages;
                        this.records       = json.data.records;
                        this.totalDueAll   = json.data.total_due_all;
                    } else {
                        this.error = json.data || 'Failed to load.';
                    }
                } catch(e) {
                    this.error = 'Request failed.';
                } finally {
                    this.loading = false;
                }
            },

            goPage(n) {
                if (n>=1 && n<=this.totalPages) {
                    this.page = n;
                    this.fetchData();
                }
            }
        }
    }
</script>
