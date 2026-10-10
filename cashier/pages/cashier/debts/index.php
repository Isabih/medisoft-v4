<?php
// pages/cashier/debts/index.php
// Debts interface — integrates GET‑based debts API with pagination
?>
<div class="col-span-12" x-data="debtsReport()" x-init="fetchDebts()">
    <div class="rounded-2xl border border-gray-200 bg-white px-5 pb-5 pt-5 dark:border-gray-800 dark:bg-white/[0.03] sm:px-6 sm:pt-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Outstanding Debts</h3>
            <div class="flex items-center space-x-2">
                <label class="text-sm text-gray-600 dark:text-gray-400">Per page:</label>
                <select x-model.number="perPage" @change="fetchDebts(1)" class="border rounded px-2 py-1 text-sm">
                    <option :value="7">7</option>
                    <option :value="14">14</option>
                    <option :value="28">28</option>
                </select>
            </div>
        </div>
        <!-- Loading -->
        <template x-if="loading">
            <div class="text-center py-6 text-gray-500">Loading debts...</div>
        </template>
        <!-- Error -->
        <template x-if="error">
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-4" role="alert">
                <p class="text-sm" x-text="error"></p>
            </div>
        </template>
        <!-- Debts Table -->
        <template x-if="!loading && records.length">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-gray-700 dark:text-gray-300 border-collapse">
                    <thead>
                        <tr class="bg-gray-100 dark:bg-gray-800">
                            <th class="border px-3 py-2">No</th>
                            <!-- <th class="border px-3 py-2">Client ID</th> -->
                            <th class="border px-3 py-2">Beneficiary</th>
                            <th class="border px-3 py-2">NID</th>
                            <th class="border px-3 py-2">Tel</th>
                            <th class="border px-3 py-2">District</th>
                            <th class="border px-3 py-2">Sector</th>
                            <th class="border px-3 py-2">Cell</th>
                            <th class="border px-3 py-2">Village</th>
                            <th class="border px-3 py-2">Total</th>
                            <th class="border px-3 py-2">Paid</th>
                            <th class="border px-3 py-2">Reste</th>
                            <th class="border px-3 py-2">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="rec in records" :key="rec.dette_id">
                            <tr :class="rec.no % 2 ? 'bg-white' : 'bg-gray-50 dark:bg-gray-800'" class="hover:bg-gray-100 dark:hover:bg-gray-700">
                                <td class="border px-3 py-2 text-center" x-text="rec.no"></td>
                                <!-- <td class="border px-3 py-2 text-center" x-text="rec.client_id"></td> -->
                                <td class="border px-3 py-2" x-text="rec.beneficiary"></td>
                                <td class="border px-3 py-2 text-center" x-text="rec.nida"></td>
                                <td class="border px-3 py-2 text-center" x-text="rec.tel"></td>
                                <td class="border px-3 py-2" x-text="rec.district"></td>
                                <td class="border px-3 py-2" x-text="rec.sector"></td>
                                <td class="border px-3 py-2" x-text="rec.cell"></td>
                                <td class="border px-3 py-2" x-text="rec.village"></td>
                                <td class="border px-3 py-2 text-right" x-text="rec.total"></td>
                                <td class="border px-3 py-2 text-right" x-text="rec.paid"></td>
                                <td class="border px-3 py-2 text-right" x-text="rec.reste"></td>
                                <td class="border px-3 py-2 text-center" x-text="rec.pdate"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </template>
        <!-- No data message -->
        <template x-if="!loading && !records.length">
            <div class="text-center py-6 text-gray-500">No outstanding debts found.</div>
        </template>
        <!-- Pagination -->
        <template x-if="totalPages > 1">
            <div class="flex justify-center mt-4 space-x-2">
                <button 
                    class="px-3 py-1 border rounded disabled:opacity-50" 
                    :disabled="page === 1" 
                    @click="fetchDebts(page - 1)">
                Previous
                </button>
                <template x-for="p in totalPages" :key="p">
                    <button
                        class="px-3 py-1 border rounded"
                        :class="{'bg-brand-500 text-white': p === page, 'hover:bg-gray-100': p !== page}"
                        @click="fetchDebts(p)"
                        x-text="p">
                    </button>
                </template>
                <button 
                    class="px-3 py-1 border rounded disabled:opacity-50" 
                    :disabled="page === totalPages" 
                    @click="fetchDebts(page + 1)">
                Next
                </button>
            </div>
        </template>
    </div>
</div>

<script>
    function debtsReport() {
        return {
            page: 1,
            perPage: 7,
            totalPages: 0,
            records: [],
            loading: false,
            error: '',

            async fetchDebts(p = this.page) {
                this.page = p;
                this.error = '';
                this.records = [];
                this.loading = true;
                try {
                    const res = await fetch(`api/cashier/debts/getDebts.php?page=${this.page}&per_page=${this.perPage}`);
                    const json = await res.json();
                    if (json.status === 'success') {
                        this.records = json.data.records;
                        this.totalPages = json.data.total_pages;
                } else {
                    this.error = json.data || 'Failed to load debts.';
                }
                } catch (err) {
                    this.error = 'Request failed. Please try again.';
                } finally {
                    this.loading = false;
                }
            }
        }
    }
</script>
