<?php
    // pages/cashier/souche/index.php
    // Daily invoice copies report interface
?>
<div class="col-span-12" x-data="soucheReport()" x-init="initReport()">
    <div class="rounded-2xl border border-gray-200 bg-white px-5 pb-5 pt-5 dark:border-gray-800 dark:bg-white/[0.03] sm:px-6 sm:pt-6">
        <div class="flex flex-col gap-5 mb-6 sm:flex-row sm:justify-between">
            <div class="w-full">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
                    Les copies des factures par jour
                </h3>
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
                    <input
                        x-model="date"
                        type="date"
                        class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-11 pr-4 text-sm focus:border-brand-300 focus:ring-0"
                    />
                </div>
                <button
                    @click="fetchCopies"
                    class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium text-white transition rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600"
                >
                    <!-- filter icon -->
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                        <path fill="none" stroke="#fff" stroke-linecap="round" stroke-width="1.5" d="M20.058 9.723c.948-.534 1.423-.801 1.682-1.232c.26-.43.26-.949.26-1.987v-.69c0-1.326 0-1.99-.44-2.402C21.122 3 20.415 3 19 3H5c-1.414 0-2.121 0-2.56.412S2 4.488 2 5.815v.69c0 1.037 0 1.556.26 1.986s.733.698 1.682 1.232l2.913 1.64c.636.358.955.537 1.183.735c.474.411.766.895.898 1.49c.064.284.064.618.064 1.285v2.67c0 .909 0 1.364.252 1.718c.252.355.7.53 1.594.88c1.879.734 2.818 1.101 3.486.683S15 19.452 15 17.542v-2.67c0-.666 0-1 .064-1.285a2.68 2.68 0 0 1 .899-1.49"/>
                    </svg>
                    Filter
                </button>
            </div>
        </div>

        <!-- Debug Info (hidden in production) -->
        <template x-if="debugInfo">
            <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded text-xs">
                <p x-text="debugInfo"></p>
            </div>
        </template>

        <!-- Loading -->
        <template x-if="loading">
            <div class="flex justify-center py-6">
                <div class="animate-spin rounded-full h-8 w-8 border-t-2 border-b-2 border-brand-500"></div>
            </div>
        </template>

        <!-- Error -->
        <template x-if="error">
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mt-4" role="alert">
                <p class="text-sm" x-text="error"></p>
            </div>
        </template>

        <!-- No Results Message -->
        <template x-if="!loading && !error && copies.length === 0 && hasSearched">
            <div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded mt-4" role="alert">
                <p class="text-sm">Aucune facture trouvée pour cette date.</p>
            </div>
        </template>

        <!-- Results -->
        <template x-if="!loading && copies.length > 0">
            <div class="overflow-x-auto mt-4">
                <h4 class="mb-4 text-gray-700 dark:text-white/80 text-md">
                    <strong x-text="`Date: ${formatDate(date)}`"></strong>
                    <span class="ml-2 text-sm text-gray-500" x-text="`(${copies.length} factures)`"></span>
                </h4>
                <table class="w-full text-sm text-gray-700 dark:text-gray-300 border-collapse">
                    <thead>
                        <tr class="bg-gray-200">
                            <th class="border px-3 py-2">No</th>
                            <th class="border px-3 py-2">Receipt #</th>
                            <th class="border px-3 py-2">Client ID</th>
                            <th class="border px-3 py-2">Beneficiary</th>
                            <th class="border px-3 py-2">Items</th>
                            <th class="border px-3 py-2">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(c, idx) in copies" :key="idx">
                            <tr :class="idx % 2 ? 'bg-white' : 'bg-gray-50'" class="hover:bg-gray-100">
                                <td class="border px-3 py-2 text-center" x-text="idx + 1"></td>
                                <td class="border px-3 py-2 text-center" x-text="c.receipt_id"></td>
                                <td class="border px-3 py-2 text-center" x-text="c.client_id"></td>
                                <td class="border px-3 py-2" x-text="c.beneficiary"></td>
                                <td class="border px-3 py-2">
                                    <template x-if="c.items && c.items.length > 0">
                                        <div class="space-y-1">
                                            <template x-for="(item, itemIdx) in c.items" :key="itemIdx">
                                                <div class="flex justify-between">
                                                    <span x-text="item.description"></span>
                                                    <span class="text-gray-600" x-text="`${formatNumber(item.quantity)}×${formatCurrency(item.unit_price)} = ${formatCurrency(item.total)}`"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="!c.items || c.items.length === 0">
                                        <span class="text-gray-400 italic">No items</span>
                                    </template>
                                </td>
                                <td class="border px-3 py-2 font-medium text-right" x-text="formatCurrency(c.total)"></td>
                            </tr>
                        </template>
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="5" class="border px-3 py-2 text-right">Total Général</td>
                            <td class="border px-3 py-2 text-right" x-text="formatCurrency(totalAll)"></td>
                        </tr>
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="5" class="border px-3 py-2 text-right">Dettes</td>
                            <td class="border px-3 py-2 text-right" x-text="formatCurrency(totalDettes)"></td>
                        </tr>
                        <tr class="bg-gray-200 font-bold">
                            <td colspan="5" class="border px-3 py-2 text-right">Grand Total</td>
                            <td class="border px-3 py-2 text-right" x-text="formatCurrency(grandTotal)"></td>
                        </tr>
                    </tbody>
                </table>

                <!-- Export/Print Options -->
                <div class="flex justify-end mt-4 gap-3">
                    <button
                        @click="printReport"
                        class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-gray-700 transition bg-white border border-gray-300 rounded-lg hover:bg-gray-100"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 6 2 18 2 18 9"></polyline>
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                            <rect x="6" y="14" width="12" height="8"></rect>
                        </svg>
                        Imprimer
                    </button>
                    <button
                        @click="exportCSV"
                        class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-gray-700 transition bg-white border border-gray-300 rounded-lg hover:bg-gray-100"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        Exporter CSV
                    </button>
                </div>
            </div>
        </template>
    </div>
</div>

<script>
function soucheReport() {
    const today = new Date().toISOString().split('T')[0];
    return {
        date: today,
        copies: [],
        totalAll: 0,
        totalDettes: 0,
        grandTotal: 0,
        loading: false,
        error: '',
        debugInfo: '',
        hasSearched: false,

        initReport() {
            // Automatically fetch report on page load
            this.fetchCopies();
        },

        formatDate(dateString) {
            try {
                const options = { year: 'numeric', month: 'long', day: 'numeric' };
                return new Date(dateString).toLocaleDateString('fr-FR', options);
            } catch (e) {
                console.error('Date formatting error:', e);
                return dateString;
            }
        },

        formatNumber(value) {
            return new Intl.NumberFormat('fr-FR').format(value);
        },

        formatCurrency(value) {
            try {
                return new Intl.NumberFormat('fr-FR', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2
                }).format(parseFloat(value)) + ' FRW';
            } catch (e) {
                return value + ' FRW';
            }
        },

        async fetchCopies() {
            this.error = '';
            this.debugInfo = '';
            this.copies = [];
            this.loading = true;
            this.hasSearched = true;

            console.log("Fetching souche report for date:", this.date);

            try {
                const res = await fetch('api/cashier/souche/dailyReport.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ type: 'souche', date: this.date })
                });

                if (!res.ok) {
                    throw new Error(`Server responded with status: ${res.status}`);
                }

                const json = await res.json();
                console.log("API Response:", json);

                if (json.status === 'success') {
                    // Ensure all properties exist
                    this.copies = Array.isArray(json.data.copies) ? json.data.copies : [];
                    this.totalAll = parseFloat(json.data.total_all || 0);
                    this.totalDettes = parseFloat(json.data.total_dettes || 0);
                    this.grandTotal = parseFloat(json.data.grand_total || 0);
                    
                    // Debug info
                    this.debugInfo = `Found ${this.copies.length} invoices. Total: ${this.totalAll}, Dettes: ${this.totalDettes}, Grand Total: ${this.grandTotal}`;
                    
                    console.log(`Loaded ${this.copies.length} copies`);
                } else {
                    this.error = json.data || 'Échec du chargement des données.';
                    console.error("API Error:", json.data);
                }
            } catch (err) {
                this.error = `La requête a échoué: ${err.message}`;
                console.error("Fetch Error:", err);
            } finally {
                this.loading = false;
            }
        },

        printReport() {
            // Create a printable version
            const printContent = document.createElement('div');
            printContent.innerHTML = `
                <style>
                    @media print {
                        body { font-family: Arial, sans-serif; }
                        table { width: 100%; border-collapse: collapse; }
                        th, td { border: 1px solid #ddd; padding: 8px; }
                        th { background-color: #f2f2f2; }
                        .total-row { font-weight: bold; background-color: #f9f9f9; }
                        .text-right { text-align: right; }
                        .report-title { text-align: center; margin-bottom: 20px; }
                    }
                </style>
                <div class="report-title">
                    <h2>Rapport des Factures</h2>
                    <h3>Date: ${this.formatDate(this.date)}</h3>
                </div>
            `;

            // Create print window
            const printWindow = window.open('', '_blank');
            printWindow.document.write('<html><head><title>Rapport des Factures</title></head><body>');
            printWindow.document.write(printContent.innerHTML);
            printWindow.document.write(document.querySelector('.overflow-x-auto').innerHTML);
            printWindow.document.write('</body></html>');
            
            printWindow.document.close();
            printWindow.focus();
            
            // Print after resources are loaded
            printWindow.onload = function() {
                printWindow.print();
                printWindow.close();
            };
        },

        exportCSV() {
            // Prepare CSV content
            let csvContent = 'data:text/csv;charset=utf-8,';
            
            // Headers
            csvContent += 'No,Receipt ID,Client ID,Beneficiary,Items,Amount\n';
            
            // Data rows
            this.copies.forEach((c, idx) => {
                const items = c.items.map(item => 
                    `${item.description} (${item.quantity}×${item.unit_price})`
                ).join('|');
                
                const row = [
                    idx + 1,
                    c.receipt_id,
                    c.client_id,
                    c.beneficiary.replace(/,/g, ' '),
                    items.replace(/,/g, ' '),
                    c.total
                ];
                
                csvContent += row.join(',') + '\n';
            });
            
            // Totals
            csvContent += `,,,,Total Général,${this.totalAll}\n`;
            csvContent += `,,,,Dettes,${this.totalDettes}\n`;
            csvContent += `,,,,Grand Total,${this.grandTotal}\n`;
            
            // Create download link
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement('a');
            link.setAttribute('href', encodedUri);
            link.setAttribute('download', `factures_${this.date}.csv`);
            document.body.appendChild(link);
            
            // Trigger download
            link.click();
            document.body.removeChild(link);
        }
    }
}
</script>