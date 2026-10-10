<?php
    // Include the authorization check.
    include("../../../config/checkAuth.php");

    // Define allowed roles for this page.
    checkAuthorization([
        "admin",
        "doctor",
        "manager",
        "titulaire",
        "pharmacist",
        "laboratin",
        "dentist",
        "midwife",
        "nurse",
        "babyl",
        "verification",
        "accountant"
    ]);

    // Determine period from query string (old “p” parameter)
    $period = isset($_GET['p']) ? $_GET['p'] : '';
    if (!$period) {
        // redirect back or show error – for brevity, we just exit
        echo "Missing period parameter";
        exit;
    }

    include("../../../includes/header.php");
?>
<div class="mx-auto max-w-7xl p-4 md:p-6" 
     x-data="musaReport('<?php echo htmlspecialchars($period, ENT_QUOTES) ?>')"
     x-init="fetchData()"
>
    <h2 class="text-2xl font-semibold mb-4 dark:text-white/90">
        MUSA Vouchers for <span x-text="period"></span>
    </h2>

    <!-- search box -->
    <div class="mb-4">
        <input
            type="text"
            x-model="search"
            placeholder="Search vouchers…"
            class="w-full sm:w-1/3 px-3 py-2 border rounded-lg focus:outline-none focus:ring"
        >
    </div>

    <!-- loading / error states -->
    <template x-if="loading">
        <div class="flex justify-center py-6">
            <div class="animate-spin rounded-full h-8 w-8 border-t-2 border-b-2 border-brand-500"></div>
        </div>
    </template>
    <template x-if="error">
        <div class="text-red-600 mb-4" x-text="error"></div>
    </template>

    <!-- table -->
    <div class="overflow-x-auto" x-show="!loading && !error">
        <table class="min-w-full text-sm border-collapse">
            <thead>
                <tr class="bg-gray-100 dark:bg-gray-800">
                    <th class="px-2 py-2 border">No</th>
                    <th class="px-2 py-2 border">Voucher No</th>
                    <th class="px-2 py-2 border">Client Code</th>
                    <th class="px-2 py-2 border">Date</th>
                    <th class="px-2 py-2 border">Category</th>
                    <th class="px-2 py-2 border">Beneficiary</th>
                    <th class="px-2 py-2 border">ID / App. No.</th>
                    <th class="px-2 py-2 border">Age</th>
                    <th class="px-2 py-2 border">Sex</th>
                    <th class="px-2 py-2 border">Head Household</th>
                    <th class="px-2 py-2 border">HH ID / App. No.</th>
                    <th class="px-2 py-2 border">Consultation</th>
                    <th class="px-2 py-2 border">Laboratory</th>
                    <th class="px-2 py-2 border">Imaging</th>
                    <th class="px-2 py-2 border">Hospitalisation</th>
                    <th class="px-2 py-2 border">Procedures</th>
                    <th class="px-2 py-2 border">Ambulance</th>
                    <th class="px-2 py-2 border">Consumables</th>
                    <th class="px-2 py-2 border">Medicines</th>
                    <th class="px-2 py-2 border">Total</th>
                    <th class="px-2 py-2 border">Deterrent Fee</th>
                    <th class="px-2 py-2 border">Net Payable</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="row in filtered" :key="row.no">
                    <tr class="even:bg-white odd:bg-gray-50 dark:even:bg-gray-900 dark:odd:bg-gray-800">
                        <td class="px-2 py-1 border" x-text="row.no"></td>
                        <td class="px-2 py-1 border" x-text="row.voucher_no"></td>
                        <td class="px-2 py-1 border" x-text="row.client_id"></td>
                        <td class="px-2 py-1 border" x-text="row.date"></td>
                        <td class="px-2 py-1 border" x-text="row.category"></td>
                        <td class="px-2 py-1 border" x-text="row.beneficiary"></td>
                        <td class="px-2 py-1 border" x-text="row.famille"></td>
                        <td class="px-2 py-1 border" x-text="row.age"></td>
                        <td class="px-2 py-1 border" x-text="row.sex"></td>
                        <td class="px-2 py-1 border" x-text="row.chef"></td>
                        <td class="px-2 py-1 border" x-text="row.insurance_code"></td>
                        <td class="px-2 py-1 border" x-text="row.consultation"></td>
                        <td class="px-2 py-1 border" x-text="row.laboratoire"></td>
                        <td class="px-2 py-1 border" x-text="row.imaging"></td>
                        <td class="px-2 py-1 border" x-text="row.hospitalisation"></td>
                        <td class="px-2 py-1 border" x-text="row.procedures"></td>
                        <td class="px-2 py-1 border" x-text="row.ambulance"></td>
                        <td class="px-2 py-1 border" x-text="row.consumables"></td>
                        <td class="px-2 py-1 border" x-text="row.medicines"></td>
                        <td class="px-2 py-1 border font-semibold" x-text="row.total_amount"></td>
                        <td class="px-2 py-1 border font-semibold" x-text="row.tm_fee"></td>
                        <td class="px-2 py-1 border font-semibold" x-text="row.net_payable"></td>
                    </tr>
                </template>
                <template x-if="!filtered.length">
                    <tr>
                        <td colspan="22" class="px-4 py-6 text-center text-gray-500">
                            No vouchers found.
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</div>

<script>
    function musaReport(initialPeriod) {
        return {
            period: initialPeriod,
            data: [],
            loading: false,
            error: '',
            search: '',

            get filtered() {
                if (!this.search) return this.data;
                return this.data.filter(r =>
                    Object.values(r)
                          .join(' ')
                          .toLowerCase()
                          .includes(this.search.toLowerCase())
                );
            },

            async fetchData() {
                this.loading = true;
                this.error = '';
                try {
                    const res = await fetch(`../../../api/invoices/musa/getReport.php?period=${encodeURIComponent(this.period)}`);
                    if (!res.ok) throw new Error(`Status ${res.status}`);
                    const json = await res.json();
                    if (json.status === 'success') {
                        this.data = json.data;
                    } else {
                        this.error = json.data || 'Failed to load data.';
                    }
                } catch (e) {
                    this.error = `Network error: ${e.message}`;
                } finally {
                    this.loading = false;
                }
            }
        }
    }
</script>
<?php include("../../../includes/footer.php"); ?>
