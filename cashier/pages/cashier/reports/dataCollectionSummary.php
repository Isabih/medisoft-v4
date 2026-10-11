<div x-data="monthlyFullTool()" x-init="fetchReport()">
    <div class="header text-center mb-6">
        <div class="font-bold">REPUBLIC OF RWANDA</div>
        <img src="assets/img/moh.png" alt="Header" class="mx-auto my-2" style="height:100px"/>
        <div class="font-bold">MINISTRY OF HEALTH</div>
        <div x-text="district + ' DISTRICT'" class="mt-1"></div>
        <div x-text="hc + ' HC'" class="mb-4"></div>
        <strong>MOIS DE: <span x-text="period"></span></strong>
    </div>

    <!-- Loading / Error -->
    <template x-if="loading">
        <p class="text-center text-gray-500">Loading report...</p>
    </template>
    <template x-if="!loading && error">
        <p class="text-center text-red-500" x-text="error"></p>
    </template>

    <!-- Report Table -->
    <template x-if="!loading && report.length">
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-200">
                        <th class="border px-2 py-1">NO</th>
                        <th class="border px-2 py-1">INDICATION</th>
                        <template x-for="day in days" :key="day">
                            <th class="border px-2 py-1" x-text="day"></th>
                        </template>
                        <th class="border px-2 py-1">TOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="row in report" :key="row.no">
                        <tr class="hover:bg-gray-50">
                            <td class="border px-2 py-1" x-text="row.no"></td>
                            <td class="border px-2 py-1" x-text="row.label"></td>
                            <template x-for="(val, idx) in row.daily_totals" :key="idx">
                                <td class="border px-2 py-1 text-right" x-text="val.formatted"></td>
                            </template>
                            <td class="border px-2 py-1 font-bold text-right" x-text="row.formatted_total + ' FRW'"></td>
                        </tr>
                    </template>
                    <!-- Grand Total Row -->
                    <tr class="bg-gray-100 font-bold">
                        <td colspan="2" class="border px-2 py-1 text-right">GRAND TOTAL</td>
                        <template>
                            <td v-for="day in days" class="border px-2 py-1"></td>
                        </template>
                        <td class="border px-2 py-1 text-right" x-text="grandTotal.formatted"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </template>
</div>

<script>
    function monthlyFullTool() {
        return {
            period: "<?php echo htmlspecialchars($period, ENT_QUOTES); ?>",
            report: [],
            days: [],
            hc: '',
            district: '',
            grandTotal: { raw:0, formatted: '0' },
            error: '',
            loading: true,

            fetchReport() {
                fetch('api/cashier/report/monthlyReport.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ period: this.period })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        const d = data.data;
                        this.report    = d.rows;
                        this.days      = Array.from({ length: d.days_in_month }, (_, i) => i + 1);
                        this.hc        = d.hc;
                        this.district  = d.district;
                        this.grandTotal = d.grand_total;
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
</script>
