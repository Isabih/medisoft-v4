<?php
// Include the authorization check.
include("config/checkAuth.php");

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

include("includes/header.php");
?>
<div class="flex h-screen overflow-hidden">

    <div class="relative flex flex-1 flex-col overflow-y-auto overflow-x-hidden">
        <div
            @click="sidebarToggle = false"
            :class="sidebarToggle ? 'block lg:hidden' : 'hidden'"
            class="block lg:hidden"></div>

        <?php include 'includes/navbar.php' ?>

        <main>
            <div class="mx-auto max-w-full p-4 md:p-6">
                <div class="space-y-5 sm:space-y-6">
                    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                        <div class="px-6 py-5">
                            <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                                Invoices
                            </h3>
                        </div>
                        <div class="border-t border-gray-100 p-4 dark:border-gray-800 sm:p-6">
                            <div
                                class="rounded-xl border border-gray-200 p-6 dark:border-gray-800"
                                x-data="{ activeTab: window.location.hash.replace('#','') || 'dashboard' }"
                                x-init="$watch('activeTab', value => window.location.hash = value)">
                                <div class="flex flex-col gap-6 sm:flex-row sm:gap-8">
                                    <div class="overflow-x-auto pb-2 sm:w-[200px] [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-gray-100 dark:[&::-webkit-scrollbar-thumb]:bg-gray-600 [&::-webkit-scrollbar-track]:bg-white dark:[&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar]:h-1.5">
                                        <nav class="flex w-full flex-row sm:flex-col sm:space-y-2">
                                            <!-- Dashboard -->
                                            <button
                                                id="dashboard"
                                                class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                :class="activeTab === 'dashboard'
                                                    ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                    : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                x-on:click="activeTab = 'dashboard'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                                    <path fill="currentColor" fill-rule="evenodd" d="M19 11a2 2 0 0 1 1.995 1.85L21 13v6a2 2 0 0 1-1.85 1.995L19 21h-4a2 2 0 0 1-1.995-1.85L13 19v-6a2 2 0 0 1 1.85-1.995L15 11zm0-8a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" class="duoicon-secondary-layer" opacity="0.3" />
                                                    <path fill="currentColor" fill-rule="evenodd" d="M9 3a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" class="duoicon-primary-layer" />
                                                    <path fill="currentColor" fill-rule="evenodd" d="M9 15a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 1 2-2z" class="duoicon-secondary-layer" opacity="0.3" />
                                                </svg>
                                                <span class="px-2">Dashboard</span>
                                            </button>
                                            <!-- Invoices -->
                                            <button
                                                id="invoices"
                                                class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                :class="activeTab === 'invoices'
                                                    ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                    : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                x-on:click="activeTab = 'invoices'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                                    <path fill="currentColor" d="M17.5 14.75a2.75 2.75 0 1 0 0 5.5a2.75 2.75 0 0 0 0-5.5m-4.25 2.75a4.25 4.25 0 1 1 8.5 0a4.25 4.25 0 0 1-8.5 0m6.093-1.405a.75.75 0 0 1 0 1.06l-2.28 2.28l-1.406-1.405a.75.75 0 1 1 1.06-1.06l.346.344l1.22-1.22a.75.75 0 0 1 1.06 0" opacity="8" />
                                                    <path fill="currentColor" d="M6 2.25A2.75 2.75 0 0 0 3.25 5v14.382a1.75 1.75 0 0 0 2.533 1.565l1-.5a.25.25 0 0 1 .261.024l.906.679a1.75 1.75 0 0 0 2.1 0l.862-.647a.25.25 0 0 1 .279-.014l.673.404a.75.75 0 1 0 .772-1.286l-.674-.404a1.75 1.75 0 0 0-1.95.1l-.862.647a.25.25 0 0 1-.3 0l-.906-.68a1.75 1.75 0 0 0-1.832-.164l-1 .5a.25.25 0 0 1-.362-.224V5c0-.69.56-1.25 1.25-1.25h10c.69 0 1.25.56 1.25 1.25v5.5a.75.75 0 0 0 1.5 0V5A2.75 2.75 0 0 0 16 2.25z" />
                                                    <path fill="currentColor" d="M7 6.25a.75.75 0 0 0 0 1.5h6.5a.75.75 0 0 0 0-1.5zm0 3a.75.75 0 0 0 0 1.5h8a.75.75 0 0 0 0-1.5zm0 3a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5zm0 3a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5z" />
                                                </svg>
                                                <span class="px-2">Invoices</span>
                                            </button>
                                            <!-- Revenues -->
                                            <button
                                                id="revenues"
                                                class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                :class="activeTab === 'revenues'
                                                    ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                    : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                x-on:click="activeTab = 'revenues'">

                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                                    <g fill="none" stroke="currentColor" stroke-width="1.5">
                                                        <path d="M17.414 10.414C18 9.828 18 8.886 18 7s0-2.828-.586-3.414m0 6.828C16.828 11 15.886 11 14 11h-4c-1.886 0-2.828 0-3.414-.586m10.828 0Zm0-6.828C16.828 3 15.886 3 14 3h-4c-1.886 0-2.828 0-3.414.586m10.828 0Zm-10.828 0C6 4.172 6 5.114 6 7s0 2.828.586 3.414m0-6.828Zm0 6.828ZM13 7a1 1 0 1 1-2 0a1 1 0 0 1 2 0Z" />
                                                        <path stroke-linecap="round" d="M18 6a3 3 0 0 1-3-3m3 5a3 3 0 0 0-3 3M6 6a3 3 0 0 0 3-3M6 8a3 3 0 0 1 3 3M4 21.388h2.26c1.01 0 2.033.106 3.016.308a14.9 14.9 0 0 0 5.33.118m-.93-3.297q.18-.021.345-.047c.911-.145 1.676-.633 2.376-1.162l1.808-1.365a1.89 1.89 0 0 1 2.22 0c.573.433.749 1.146.386 1.728c-.423.678-1.019 1.545-1.591 2.075m-5.544-1.229l-.11.012m.11-.012a1 1 0 0 0 .427-.24a1.49 1.49 0 0 0 .126-2.134a1.9 1.9 0 0 0-.45-.367c-2.797-1.669-7.15-.398-9.779 1.467m9.676 1.274a.5.5 0 0 1-.11.012m0 0a9.3 9.3 0 0 1-1.814.004" />
                                                    </g>
                                                </svg>
                                                <span class="px-2">Revenues</span>
                                            </button>
                                            <!-- releve -->
                                            <button
                                                id="releve"
                                                class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                :class="activeTab === 'releve'
                                                ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                x-on:click="activeTab = 'releve'">

                                                <!-- PDF-style file icon -->
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M14 2H6a2 2 0 0 0-2 2v16c0 1.104.896 2 2 2h12a2 2 0 0 0 2-2V8l-6-6z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M14 2v6h6" />
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M9 14h.01M12 14h.01M15 14h.01" />
                                                </svg>

                                                <span class="px-2">releve</span>
                                            </button>

                                            <!-- Data Collection -->
                                            <button
                                                id="data_collection"
                                                class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                :class="activeTab === 'data_collection'
                                                ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                x-on:click="activeTab = 'data_collection'">

                                                <!-- Collected data icon: clipboard with check -->
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M9 2h6a1 1 0 0 1 1 1v1h2a1 1 0 0 1 1 1v15a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a1 1 0 0 1 1-1h2V3a1 1 0 0 1 1-1z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M9 12l2 2l4-4" />
                                                </svg>

                                                <span class="px-2">data_collection</span>
                                            </button>

                                            <!-- Debts -->
                                            <button
                                                id="debts"
                                                class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                :class="activeTab === 'debts' ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400': 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                x-on:click="activeTab = 'debts'">

                                                <!-- Debt icon: dollar with down arrow -->
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor"
                                                    stroke-width="1.5" viewBox="0 0 24 24">
                                                    <path d="M12 3v18m0 0l-3-3m3 3l3-3" stroke-linecap="round" stroke-linejoin="round" />
                                                    <circle cx="12" cy="6" r="4" stroke="currentColor" stroke-width="1.5" fill="none" />
                                                </svg>

                                                <span class="px-2">debts</span>
                                            </button>

                                        </nav>
                                    </div>
                                    <div class="flex-1">
                                        <div>
                                            <div x-show="activeTab === 'dashboard'">
                                                <?php include 'pages/invoice/dashboard.php' ?>
                                            </div>
                                            <div x-show="activeTab === 'invoices'">
                                                <?php include 'pages/invoice/factures.php' ?>
                                            </div>
                                            <div x-show="activeTab === 'revenues'">
                                                <?php include 'pages/invoice/vouchers.php' ?>
                                            </div>
                                            <div x-show="activeTab === 'releve'">
                                                <?php include 'pages/invoice/releve.php' ?>
                                            </div>
                                            <div x-show="activeTab === 'data_collection'">
                                                <?php include 'pages/invoice/data_collection.php' ?>
                                            </div>
                                            <div x-show="activeTab === 'debts'">
                                                <?php include 'pages/invoice/debts.php' ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const hash = window.location.hash.substring(1);
        if (hash) {
            const btn = document.getElementById(hash);
            if (btn) btn.click();
        }
    });
</script>

<?php include("includes/footer.php"); ?>