<div class="bg-gray-100 p-6 text-gray-800" x-data="incomeReportFull()" x-init="fetchReport()">
    <div class="max-w-6xl mx-auto bg-white rounded shadow-md p-6">
        <div class="flex justify-between items-center mb-6">
            <div>
                <img src="assets/img/moh.png" style="height: 100px;" />
                <h1 class="text-2xl font-bold">Income Report (Full)</h1>
                <p class="text-sm text-gray-600">Period: <span x-text="from"></span> to <span x-text="to"></span></p>
                <p class="text-sm text-gray-600">Health Center: <strong x-text="header.hc"></strong> | District: <strong x-text="header.district"></strong></p>
            </div>
            <a href="cashier.php" class="text-blue-500 hover:underline">Back to Reports</a>
        </div>
        <template x-if="loading">
            <p class="text-center text-gray-500">Loading full report...</p>
        </template>
        <template x-if="!loading && error">
            <p class="text-center text-red-500 text-sm" x-text="error"></p>
        </template>
        <template x-if="!loading && report.length">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse table-auto">
                    <thead>
                        <tr class="bg-gray-200 text-left">
                            <th class="border px-4 py-2">No</th>
                            <th class="border px-4 py-2">Item</th>
                            <th class="border px-4 py-2">Quantity</th>
                            <th class="border px-4 py-2">Total (FRW)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, index) in report" :key="index">
                            <tr>
                                <td class="border px-4 py-2" x-text="index + 1"></td>
                                <td class="border px-4 py-2" x-text="row.item"></td>
                                <td class="border px-4 py-2" x-text="row.quantity"></td>
                                <td class="border px-4 py-2 font-bold" x-text="row.total.toLocaleString(undefined, { minimumFractionDigits: 2 })"></td>
                            </tr>
                        </template>
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="3" class="border px-4 py-2 text-right">Grand Total</td>
                            <td class="border px-4 py-2" x-text="grandTotal.toLocaleString(undefined, { minimumFractionDigits: 2 })"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
</div>
<script>
    function incomeReportFull() {
        return {
            from: "<?php echo $from; ?>",
            to: "<?php echo $to; ?>",
            report: [],
            error: '',
            loading: true,
            grandTotal: 0,
            header: {
                hc: '',
                district: ''
            },

            fetchReport() {
                this.loading = true;
                fetch('api/cashier/report/incomeReport.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            from: this.from,
                            to: this.to,
                            full: true
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            this.report = data.data.rows || data.data.entries || [];
                            this.grandTotal = data.data.formatted.grand_total || 0;
                            this.header.hc = data.data.hc || '';
                            this.header.district = data.data.district || '';
                        } else {
                            this.error = data.data || 'Failed to load income report.';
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