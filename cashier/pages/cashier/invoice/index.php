<?php
// pages/cashier/invoice/index.php - Invoice Finder Interface with Cancel and Dette functionality
?>
<div class="col-span-12" x-data="invoiceFinder()">
    <div class="rounded-2xl border border-gray-200 bg-white px-5 pb-5 pt-5 dark:border-gray-800 dark:bg-white/[0.03] sm:px-6 sm:pt-6">
        <div class="flex flex-col gap-5 mb-6 sm:flex-row sm:justify-between">
            <div class="w-full">
                <h3 class="mb-1 text-xl font-medium text-gray-800 dark:text-white/90">
                    Invoice finder
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Enter the receipt number to view invoice details.
                </p>
            </div>
            <div class="flex items-start w-full gap-3 sm:justify-end">
                <div class="relative">
                    <button class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                        <svg
                            class="fill-current"
                            width="20"
                            height="20"
                            viewBox="0 0 20 20"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                            >
                            <path
                                fill-rule="evenodd"
                                clip-rule="evenodd"
                                d="M3.04199 9.37363C3.04199 5.87693 5.87735 3.04199 9.37533 3.04199C12.8733 3.04199 15.7087 5.87693 15.7087 9.37363C15.7087 12.8703 12.8733 15.7053 9.37533 15.7053C5.87735 15.7053 3.04199 12.8703 3.04199 9.37363ZM9.37533 1.54199C5.04926 1.54199 1.54199 5.04817 1.54199 9.37363C1.54199 13.6991 5.04926 17.2053 9.37533 17.2053C11.2676 17.2053 13.0032 16.5344 14.3572 15.4176L17.1773 18.238C17.4702 18.5309 17.945 18.5309 18.2379 18.238C18.5308 17.9451 18.5309 17.4703 18.238 17.1773L15.4182 14.3573C16.5367 13.0033 17.2087 11.2669 17.2087 9.37363C17.2087 5.04817 13.7014 1.54199 9.37533 1.54199Z"
                                fill=""
                                />
                        </svg>
                    </button>
                    <input
                        type="text"
                        x-model="receipt"
                        placeholder="Enter Receipt ID"
                        class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-11 pr-4 text-sm focus:border-brand-300 focus:ring-0"
                        />
                </div>
                <button
                    class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium text-white bg-brand-500 rounded-lg shadow-theme-xs hover:bg-brand-600"
                    @click="fetchInvoice"
                    >
                    <svg
                        class="fill-current"
                        width="20"
                        height="20"
                        viewBox="0 0 20 20"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                        >
                        <path
                            fill-rule="evenodd"
                            clip-rule="evenodd"
                            d="M3.04199 9.37363C3.04199 5.87693 5.87735 3.04199 9.37533 3.04199C12.8733 3.04199 15.7087 5.87693 15.7087 9.37363C15.7087 12.8703 12.8733 15.7053 9.37533 15.7053C5.87735 15.7053 3.04199 12.8703 3.04199 9.37363ZM9.37533 1.54199C5.04926 1.54199 1.54199 5.04817 1.54199 9.37363C1.54199 13.6991 5.04926 17.2053 9.37533 17.2053C11.2676 17.2053 13.0032 16.5344 14.3572 15.4176L17.1773 18.238C17.4702 18.5309 17.945 18.5309 18.2379 18.238C18.5308 17.9451 18.5309 17.4703 18.238 17.1773L15.4182 14.3573C16.5367 13.0033 17.2087 11.2669 17.2087 9.37363C17.2087 5.04817 13.7014 1.54199 9.37533 1.54199Z"
                            fill=""
                            />
                    </svg>
                    Search
                </button>
            </div>
        </div>
        <!-- Loading, Error & Invoice Display … -->
        <template x-if="loading">
            <p class="text-center text-gray-500 mt-4">Loading invoice...</p>
        </template>
        <template x-if="error">
            <p class="text-red-500 mt-4 text-sm" x-text="error"></p>
        </template>

        <!-- Invoice Display -->
        <template x-if="header">
            <div class="mt-6 overflow-x-auto">
                <h4 class="text-md mb-2 text-gray-700 dark:text-white/80">
                    <strong>Client:</strong> <span x-text="header.beneficiary"></span><br>
                    <strong>Receipt ID:</strong> <span x-text="header.receipt_id"></span><br>
                    <strong>Date:</strong> <span x-text="header.date"></span><br>
                    <strong>Handled by:</strong> <span x-text="header.beneficiary"></span><br>
                    <template x-if="header.canceled">
                        <p class="text-red-600 font-medium">
                            Canceled: <span x-text="header.reason"></span>
                        </p>
                    </template>
                </h4>

                <table class="w-full table-auto border-collapse text-sm">
                    <thead>
                        <tr class="bg-gray-200 text-left">
                            <th class="border px-4 py-2">No</th>
                            <th class="border px-4 py-2">Item Description</th>
                            <th class="border px-4 py-2">Quantity</th>
                            <th class="border px-4 py-2">U. Price</th>
                            <th class="border px-4 py-2">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.no">
                            <tr>
                                <td class="border px-4 py-2" x-text="item.no"></td>
                                <td class="border px-4 py-2" x-text="item.description"></td>
                                <td class="border px-4 py-2" x-text="item.quantity"></td>
                                <td class="border px-4 py-2" x-text="item.unit_price_formatted"></td>
                                <td class="border px-4 py-2" x-text="item.total_formatted"></td>
                            </tr>
                        </template>
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="4" class="border px-4 py-2 text-right">Grand Total</td>
                            <td class="border px-4 py-2" x-text="header.grand_total_formatted"></td>
                        </tr>
                    </tbody>
                </table>

                <!-- Actions -->
                <template x-if="!header.canceled">
                    <div class="mt-6 flex gap-4">
                        <div x-data="{isModalOpen: false}">
                            <button
                                class="inline-flex items-center gap-2 border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 transition rounded-lg shadow-theme-xs"
                                @click="isModalOpen = !isModalOpen"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                                    <g fill="none" stroke="currentColor" stroke-width="1">
                                        <circle cx="12" cy="12" r="8.5" fill="currentColor" fill-opacity="0.25" />
                                        <path d="M18 18L6 6" />
                                    </g>
                                </svg>
                                Cancel
                            </button>
                            <div
                                x-show="isModalOpen"
                                class="fixed inset-0 flex items-center justify-center p-5 overflow-y-auto modal z-99999"
                                >
                                <div
                                    class="modal-close-btn fixed inset-0 h-full w-full bg-gray-400/50 backdrop-blur-[32px]"
                                    ></div>
                                <?php include 'pages/cashier/invoice/cancelModal.php' ?>
                            </div>
                        </div>
                        <div x-data="{isModalOpen: false}">
                            <button
                                class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium text-white transition rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600"
                                @click="isModalOpen = !isModalOpen"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                                    <g fill="none" fill-rule="evenodd">
                                        <path d="m12.594 23.258l-.012.002l-.071.035l-.02.004l-.014-.004l-.071-.036q-.016-.004-.024.006l-.004.01l-.017.428l.005.02l.01.013l.104.074l.015.004l.012-.004l.104-.074l.012-.016l.004-.017l-.017-.427q-.004-.016-.016-.018m.264-.113l-.014.002l-.184.093l-.01.01l-.003.011l.018.43l.005.012l.008.008l.201.092q.019.005.029-.008l.004-.014l-.034-.614q-.005-.019-.02-.022m-.715.002a.02.02 0 0 0-.027.006l-.006.014l-.034.614q.001.018.017.024l.015-.002l.201-.093l.01-.008l.003-.011l.018-.43l-.003-.012l-.01-.01z" />
                                        <path fill="currentColor" d="M19 4a3 3 0 0 1 2.995 2.824L22 7v10a3 3 0 0 1-2.824 2.995L19 20H5a3 3 0 0 1-2.995-2.824L2 17V7a3 3 0 0 1 2.824-2.995L5 4zm1 6H4v7a1 1 0 0 0 .883.993L5 18h14a1 1 0 0 0 .993-.883L20 17zm-5.293 1.464l1.828 1.829a1 1 0 0 1 0 1.414l-1.828 1.828a1 1 0 1 1-1.414-1.414l.12-.121H9a1 1 0 1 1 0-2h4.414l-.121-.121a1 1 0 0 1 1.414-1.415M19 6H5a1 1 0 0 0-1 1v1h16V7a1 1 0 0 0-1-1" />
                                    </g>
                                </svg>
                                Dette
                            </button>
                            <div
                                x-show="isModalOpen"
                                class="fixed inset-0 flex items-center justify-center p-5 overflow-y-auto modal z-99999"
                                >
                                <div
                                    class="modal-close-btn fixed inset-0 h-full w-full bg-gray-400/50 backdrop-blur-[32px]"
                                    ></div>
                                <?php include 'pages/cashier/invoice/detteModal.php' ?>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div>
</div>

<div class="col-span-12 mt-8" x-data="printedReceipt()" x-init="fetchReport()">
    <div class="rounded-2xl border border-gray-200 bg-white px-5 pb-5 pt-5 dark:border-gray-800 dark:bg-white/[0.03] sm:px-6 sm:pt-6">
        <div class="flex flex-col gap-5 mb-6 sm:flex-row sm:justify-between">
            <div class="w-full">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
                    Printed Receipts
                </h3>
            </div>
            <div class="flex items-start w-full gap-3 sm:justify-end">
                <!-- Date Picker -->
                <div class="relative">
                    <button class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                            <g fill="none">
                                <path stroke="currentColor" stroke-linecap="round" stroke-width="1.5"
                                    d="M14 22h-4c-3.771 0-5.657 0-6.828-1.172S2 17.771 2 14v-2c0-3.771 0-5.657 1.172-6.828S6.229 4 10 4h4c3.771 0 5.657 0 6.828 1.172S22 8.229 22 12v2c0 3.771 0 5.657-1.172 6.828c-.653.654-1.528.943-2.828 1.07M7 4V2.5M17 4V2.5M21.5 9H10.75M2 9h3.875" />
                                <path fill="currentColor"
                                    d="M18 17a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m-5 4a1 1 0 1 1-2 0a1 1 0 0 1 2 0m0-4a1 1 0 1 1-2 0a1 1 0 0 1 2 0" />
                            </g>
                        </svg>
                    </button>
                    <input
                        type="date"
                        x-model="date"
                        class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-11 pr-4 text-sm focus:border-brand-300 focus:ring-0"
                        @change="fetchReport"
                    />
                </div>
            </div>
        </div>

        <!-- Debug Info -->
        <template x-if="debugInfo">
            <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded text-xs">
                <p x-text="'Response data: ' + debugInfo"></p>
            </div>
        </template>

        <!-- Loading Indicator -->
        <template x-if="loading">
            <p class="text-center text-gray-500">Loading report…</p>
        </template>

        <!-- Error Message -->
        <template x-if="error">
            <p class="text-red-500 mt-4 text-sm" x-text="error"></p>
        </template>

        <!-- No Data Message -->
        <template x-if="!loading && !rows.length && !error">
            <p class="text-center text-gray-500">No receipts found for <strong x-text="date"></strong>.</p>
        </template>

        <!-- Receipts Table -->
        <template x-if="!loading && rows.length > 0">
            <div class="overflow-x-auto">
                <table class="w-full table-auto border-collapse text-sm text-gray-700 dark:text-gray-300">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border px-4 py-2">No</th>
                            <th class="border px-4 py-2">Name</th>
                            <th class="border px-4 py-2">Code</th>
                            <th class="border px-4 py-2">Rec#</th>
                            <th class="border px-4 py-2">Items</th>
                            <th class="border px-4 py-2">Tot</th>
                            <th class="border px-4 py-2">Date</th>
                            <th class="border px-4 py-2">User</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="row in rows" :key="row.no">
                            <tr>
                                <td class="border px-4 py-2" x-text="row.no"></td>
                                <td class="border px-4 py-2" x-text="row.beneficiary"></td>
                                <td class="border px-4 py-2" x-text="row.code"></td>
                                <td class="border px-4 py-2" x-text="row.receipt_id"></td>
                                <td class="border px-4 py-2">
                                    <template x-for="(item, idx) in row.items" :key="idx">
                                        <span x-text="item"></span><span x-show="idx < row.items.length - 1">, </span>
                                    </template>
                                </td>
                                <td class="border px-4 py-2" x-text="formatCurrency(row.total)"></td>
                                <td class="border px-4 py-2" x-text="row.date"></td>
                                <td class="border px-4 py-2" x-text="row.user"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </template>

        <!-- Pagination Controls -->
        <template x-if="totalPages > 1 && !loading">
            <div class="flex justify-center gap-2 mt-4">
                <button
                    class="px-3 py-1 rounded border"
                    :class="page === 1 ? 'opacity-50 cursor-not-allowed' : ''"
                    @click="changePage(page - 1)"
                    :disabled="page === 1"
                >&laquo; Prev</button>
                <template x-for="p in pages" :key="p">
                    <button
                        class="px-3 py-1 rounded border"
                        :class="page === p ? 'bg-brand-500 text-white' : 'hover:bg-gray-100'"
                        @click="changePage(p)"
                        x-text="p"
                    ></button>
                </template>
                <button
                    class="px-3 py-1 rounded border"
                    :class="page === totalPages ? 'opacity-50 cursor-not-allowed' : ''"
                    @click="changePage(page + 1)"
                    :disabled="page === totalPages"
                >Next &raquo;</button>
            </div>
        </template>
    </div>
</div>

<script>
    function invoiceFinder() {
        return {
            receipt: '',
            loading: false,
            error: '',
            header: null,
            items: [],
            cancelModalOpen: false,
            detteModalOpen: false,

            fetchInvoice() {
                this.error = '';
                this.header = null;
                this.items = [];

                if (!this.receipt) {
                    this.error = 'Please enter a receipt number.';
                    return;
                }

                this.loading = true;

                fetch('api/cashier/invoice/getInvoiceDetails.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ receipt: this.receipt })
                })
                .then(res => res.json())
                .then(response => {
                    if (response.status === 'success') {
                        this.header = response.data.header;
                        this.items  = response.data.items;
                    } else {
                        this.error = response.data || 'Failed to retrieve invoice.';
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

    function printedReceipt() {
        const today = new Date().toISOString().split('T')[0];
        return {
            date: today,
            page: 1,
            perPage: 7,
            rows: [],
            totalPages: 1,
            loading: false,
            error: '',
            debugInfo: '',

            get pages() {
                return Array.from({ length: this.totalPages }, (_, i) => i + 1);
            },

            formatCurrency(value) {
                return new Intl.NumberFormat('en-US').format(value) + ' FRW';
            },

            fetchReport() {
                this.loading = true;
                this.error = '';
                this.debugInfo = '';
                this.rows = []; // Clear existing rows to ensure clean state
                
                console.log("Fetching receipts for date:", this.date, "page:", this.page);
                
                fetch('api/cashier/invoice/getReceiptPrinted.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ date: this.date, page: this.page })
                })
                .then(res => {
                    if (!res.ok) {
                        throw new Error(`HTTP error! Status: ${res.status}`);
                    }
                    return res.json();
                })
                .then(response => {
                    console.log("API Response:", response);
                    
                    if (response.status === 'success') {
                        const d = response.data;
                        this.totalPages = d.total_pages;
                        
                        // Debug info
                        this.debugInfo = `Records: ${d.total_records}, Pages: ${d.total_pages}, Current Page: ${d.page}`;
                        
                        // Check if rows exist and is an array
                        if (d.rows && Array.isArray(d.rows)) {
                            this.rows = d.rows;
                            console.log("Rows loaded:", this.rows.length);
                        } else {
                            this.error = 'No rows data in response';
                            console.error("No rows data in response");
                        }
                    } else {
                        this.error = response.data || 'Failed to load receipts.';
                        console.error("API Error:", response.data);
                    }
                })
                .catch(err => {
                    this.error = 'Request failed: ' + err.message;
                    console.error("Fetch Error:", err);
                })
                .finally(() => {
                    this.loading = false;
                });
            },

            changePage(p) {
                if (p < 1 || p > this.totalPages) return;
                this.page = p;
                this.fetchReport();
            }
        }
    }
</script>
