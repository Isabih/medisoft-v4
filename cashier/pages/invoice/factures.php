<div
    class="overflow-hidden rounded-2xl border border-gray-200 bg-white pt-4 dark:border-gray-800 dark:bg-white/[0.03]"
    x-data="facturesList()"
    x-init="fetchFactures()">
    <div
        class="flex flex-col gap-5 px-6 mb-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
                Recent Orders
            </h3>
        </div>
    </div>

    <template x-if="loading">
        <div class="flex justify-center py-6">
            <div class="animate-spin rounded-full h-8 w-8 border-t-2 border-b-2 border-brand-500"></div>
        </div>
    </template>

    <template x-if="error">
        <div class="px-6 pb-4 text-sm text-red-600" x-text="error"></div>
    </template>

    <div class="max-w-full overflow-x-auto custom-scrollbar" x-show="!loading && !error">
        <table class="min-w-full">
            <thead class="border-gray-100 border-y bg-gray-50 dark:border-gray-800 dark:bg-gray-900">
                <tr>
                    <th class="px-1 py-3 whitespace-nowrap">
                        <div class="flex items-center justify-center">
                            <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                Période
                            </p>
                        </div>
                    </th>
                    <template x-for="col in categories" :key="col.key">
                        <th class="px-1 py-3 whitespace-nowrap">
                            <div class="flex items-center justify-center">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400" x-text="col.label"></p>
                            </div>
                        </th>
                    </template>
                    <th class="px-1 py-3 whitespace-nowrap">
                        <div class="flex items-center justify-center">
                            <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                Total
                            </p>
                        </div>
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <template x-for="(f, idx) in factures" :key="f.period">
                    <tr
                        :class="idx % 2
                         ? 'bg-white dark:bg-gray-900'
                         : 'bg-gray-50 dark:bg-gray-800'"
                        class="hover:bg-gray-100 dark:hover:bg-gray-700">
                        <td class="px-2 py-3 whitespace-nowrap">
                            <span
                                class="text-theme-sm text-gray-700 dark:text-gray-400"
                                x-text="f.period"></span>
                        </td>

                        <!-- dynamically generate links -->
                        <template x-for="col in categories" :key="col.key">
                            <td class="px-2 py-3 whitespace-nowrap">
                                <a
                                    :href="`invoice-${col.key.replace('_','-')}-report.php?period=${encodeURIComponent(f.period)}`"
                                    class="font-semibold text-gray-800 dark:text-gray-200 hover:underline"
                                    target="_blank"
                                    x-text="f[col.key] || '-'"></a>

                                <!-- detail link only for MUSA & MMI -->
                                <template x-if="col.key==='musa' || col.key==='mmi'">
                                    <a
                                        :href="`invoice-${col.key.replace('_','-')}-report-details.php?period=${encodeURIComponent(f.period)}`"
                                        class="ml-2 text-sm text-brand-500 hover:underline"
                                        title="Details"
                                        target="_blank">…</a>
                                </template>
                            </td>
                        </template>

                        <!-- grand total -->
                        <td class="px-1 py-3 whitespace-nowrap">
                            <span
                                class="font-semibold text-gray-800 dark:text-gray-200"
                                x-text="f.grand_total"></span>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</div>

<script>
    function facturesList() {
        return {
            loading: false,
            error: '',
            factures: [],

            categories: [{
                    key: 'musa',
                    label: 'MUSA'
                },
                {
                    key: 'rssb-rama',
                    label: 'RSSB/RAMA'
                },
                {
                    key: 'mmi',
                    label: 'MMI'
                },
                {
                    key: 'mediplan',
                    label: 'MEDIPLAN'
                },
                {
                    key: 'sanlam',
                    label: 'SANLAM'
                },
                {
                    key: 'prime',
                    label: 'PRIME'
                },
                {
                    key: 'radiant',
                    label: 'RADIANT'
                },
                {
                    key: 'compassion',
                    label: 'COMPASSION'
                },
                {
                    key: 'indigents',
                    label: 'INDIGENTS'
                },
                {
                    key: 'prive',
                    label: 'PRIVE'
                },
                {
                    key: 'save-children',
                    label: 'ALIGHT/UNHCR'
                },
                {
                    key: 'misur',
                    label: 'MIS.UR'
                },
                {
                    key: 'prisoner',
                    label: 'PRISONER'
                },
                {
                    key: 'ubf',
                    label: 'UBF'
                },
                {
                    key: 'eden-care',
                    label: 'EDEN CARE'
                },
            ],

            async fetchFactures() {
                this.loading = true;
                this.error = '';
                try {
                    const res = await fetch('api/invoices/getFactures.php');
                    if (!res.ok) throw new Error(`Status ${res.status}`);
                    const {
                        status,
                        data
                    } = await res.json();
                    if (status === 'success') {
                        // normalize keys with hyphens
                        this.factures = data.map(row => {
                            const normalized = {
                                ...row
                            };
                            Object.keys(row).forEach(k => {
                                if (k.includes('_')) {
                                    normalized[k.replace('_', '-')] = row[k];
                                }
                            });
                            return normalized;
                        });
                    } else {
                        this.error = data || 'Échec de chargement.';
                    }
                } catch (e) {
                    this.error = `Erreur réseau : ${e.message}`;
                } finally {
                    this.loading = false;
                }
            }
        }
    }
</script>