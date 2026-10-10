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
        <?php include 'includes/sidebar.php' ?>

        <div class="relative flex flex-1 flex-col overflow-y-auto overflow-x-hidden">
            <div
                @click="sidebarToggle = false"
                :class="sidebarToggle ? 'block lg:hidden' : 'hidden'"
                class="block lg:hidden"
            ></div>

            <?php include 'includes/navbar.php' ?>

            <main>
                <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6">
                    <div class="space-y-5 sm:space-y-6">
                        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                            <div class="px-6 py-5">
                                <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                                    Invoices
                                </h3>
                            </div>
                            <div
                                class="border-t border-gray-100 p-4 dark:border-gray-800 sm:p-6"
                            >
                                <!-- initialize Alpine with default or hash -->
                                <div
                                    class="rounded-xl border border-gray-200 p-6 dark:border-gray-800"
                                    x-data="{ activeTab: window.location.hash.replace('#','') || 'resports' }"
                                    x-init="$watch('activeTab', value => { window.location.hash = value; })"
                                >
                                    <div class="flex flex-col gap-6 sm:flex-row sm:gap-8">
                                        <div
                                            class="overflow-x-auto pb-2 sm:w-[200px] [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-gray-100 dark:[&::-webkit-scrollbar-thumb]:bg-gray-600 [&::-webkit-scrollbar-track]:bg-white dark:[&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar]:h-1.5"
                                        >
                                            <nav class="flex w-full flex-row sm:flex-col sm:space-y-2">
                                                <!-- Reports tab -->
                                                <button
                                                    id="resports"
                                                    data-tab="resports"
                                                    class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                    :class="activeTab === 'resports' 
                                                        ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400' 
                                                        : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                    x-on:click="activeTab = 'resports'"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                                        <g fill="none" stroke="currentColor" stroke-width="1.5">
                                                            <path stroke-linecap="round" d="M18 10h-5" opacity="8" />
                                                            <path d="M10 3h6.5c.464 0 .697 0 .892.026a3 3 0 0 1 2.582 2.582c.026.195.026.428.026.892" opacity="8" />
                                                            <path d="M2 6.95c0-.883 0-1.324.07-1.692A4 4 0 0 1 5.257 2.07C5.626 2 6.068 2 6.95 2c.386 0 .58 0 .766.017a4 4 0 0 1 2.18.904c.144.119.28.255.554.529L11 4c.816.816 1.224 1.224 1.712 1.495a4 4 0 0 0 .848.352C14.098 6 14.675 6 15.828 6h.374c2.632 0 3.949 0 4.804.77q.119.105.224.224c.77.855.77 2.172.77 4.804V14c0 3.771 0 5.657-1.172 6.828S17.771 22 14 22h-4c-3.771 0-5.657 0-6.828-1.172S2 17.771 2 14z" />
                                                        </g>
                                                    </svg>
                                                    <span class="px-2">Reports</span>
                                                </button>

                                                <!-- Invoice Finder tab -->
                                                <button
                                                    id="invoiceFinder"
                                                    data-tab="invoiceFinder"
                                                    class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                    :class="activeTab === 'invoiceFinder'
                                                        ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                        : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                    x-on:click="activeTab = 'invoiceFinder'"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 20 20">
                                                        <path fill="currentColor" d="M2 5.5A2.5 2.5 0 0 1 4.5 3h2.482c.464 0 .91.184 1.238.513L9.707 5H15.5A2.5 2.5 0 0 1 18 7.5V12h-.027A4.5 4.5 0 0 0 17 9.671V7.5A1.5 1.5 0 0 0 15.5 6H9.707l-1.56 1.56A1.5 1.5 0 0 1 7.085 8H3v6.5A1.5 1.5 0 0 0 4.5 16h6.171a4.5 4.5 0 0 0 2.329.973V17H4.5A2.5 2.5 0 0 1 2 14.5zM4.5 4A1.5 1.5 0 0 0 3 5.5V7h4.086a.5.5 0 0 0 .353-.146L8.793 5.5l-1.28-1.28a.75.75 0 0 0-.53-.22zm9 12c.786 0 1.512-.26 2.096-.697l2.55 2.55a.5.5 0 1 0 .708-.707l-2.55-2.55A3.5 3.5 0 1 0 13.5 16m0-1a2.5 2.5 0 1 1 0-5a2.5 2.5 0 0 1 0 5" />
                                                    </svg>
                                                    <span class="px-2">Invoice Finder</span>
                                                </button>

                                                <!-- Souches tab -->
                                                <button
                                                    id="souches"
                                                    data-tab="souches"
                                                    class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                    :class="activeTab === 'souches' 
                                                        ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                        : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                    x-on:click="activeTab = 'souches'"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                                        <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" color="currentColor">
                                                            <path d="M14.499 19h-2c-2.828 0-4.243 0-5.121-.879c-.879-.878-.879-2.293-.879-5.121V8c0-2.828 0-4.243.879-5.121C8.256 2 9.67 2 12.499 2h1.343c.818 0 1.226 0 1.594.152c.367.152.657.442 1.235 1.02l2.657 2.656c.578.578.867.868 1.019 1.235s.152.776.152 1.594V13c0 2.828 0 4.243-.879 5.121c-.878.879-2.293.879-5.12.879" />
                                                            <path d="M14.999 2.5v1c0 1.886 0 2.828.586 3.414s1.528.586 3.414.586h1M6.499 5a3 3 0 0 0-3 3v8c0 2.828 0 4.243.879 5.121C5.256 22 6.67 22 9.499 22h5a3 3 0 0 0 3-3M10 11h4m-4 4h7" />
                                                        </g>
                                                    </svg>
                                                    <span class="px-2">Souches</span>
                                                </button>

                                                <!-- Analysis tab -->
                                                <button
                                                    id="analysis"
                                                    data-tab="analysis"
                                                    class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                    :class="activeTab === 'analysis'
                                                        ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                        : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                    x-on:click="activeTab = 'analysis'"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                                        <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" color="currentColor">
                                                            <path d="M21 21H10c-3.3 0-4.95 0-5.975-1.025S3 17.3 3 14V3m4 1h1M7 7h4" />
                                                            <path d="M5 20c1.07-1.947 2.523-6.981 5.306-6.981c1.924 0 2.422 2.453 4.308 2.453C17.857 15.472 17.387 10 21 10" />
                                                        </g>
                                                    </svg>
                                                    <span class="px-2">Analysis</span>
                                                </button>

                                                <!-- Debts tab -->
                                                <button
                                                    id="debts"
                                                    data-tab="debts"
                                                    class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                    :class="activeTab === 'debts'
                                                        ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                        : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                    x-on:click="activeTab = 'debts'"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                                        <g fill="none" stroke="currentColor" stroke-width="1.5">
                                                            <path d="M17.414 10.414C18 9.828 18 8.886 18 7s0-2.828-.586-3.414m0 6.828C16.828 11 15.886 11 14 11h-4c-1.886 0-2.828 0-3.414-.586m10.828 0Zm0-6.828C16.828 3 15.886 3 14 3h-4c-1.886 0-2.828 0-3.414.586m10.828 0Zm-10.828 0C6 4.172 6 5.114 6 7s0 2.828.586 3.414m0-6.828Zm0 6.828ZM13 7a1 1 0 1 1-2 0a1 1 0 0 1 2 0Z" />
                                                            <path stroke-linecap="round" d="M18 6a3 3 0 0 1-3-3m3 5a3 3 0 0 0-3 3M6 6a3 3 0 0 0 3-3M6 8a3 3 0 0 1 3 3M4 21.388h2.26c1.01 0 2.033.106 3.016.308a14.9 14.9 0 0 0 5.33.118m-.93-3.297q.18-.021.345-.047c.911-.145 1.676-.633 2.376-1.162l1.808-1.365a1.89 1.89 0 0 1 2.22 0c.573.433.749 1.146.386 1.728c-.423.678-1.019 1.545-1.591 2.075m-5.544-1.229l-.11.012m.11-.012a1 1 0 0 0 .427-.24a1.49 1.49 0 0 0 .126-2.134a1.9 1.9 0 0 0-.45-.367c-2.797-1.669-7.15-.398-9.779 1.467m9.676 1.274a.5.5 0 0 1-.11.012m0 0a9.3 9.3 0 0 1-1.814.004" />
                                                        </g>
                                                    </svg>
                                                    <span class="px-2">Debts</span>
                                                </button>

                                                <!-- Users tab -->
                                                <button
                                                    id="users"
                                                    data-tab="users"
                                                    class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                    :class="activeTab === 'users'
                                                        ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                        : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                    x-on:click="activeTab = 'users'"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                                        <g fill="none" stroke="currentColor" stroke-width="1.5">
                                                            <circle cx="12" cy="6" r="4" />
                                                            <path stroke-linecap="round" d="M18 9c1.657 0 3-1.12 3-2.5S19.657 4 18 4M6 9C4.343 9 3 7.88 3 6.5S4.343 4 6 4" />
                                                            <ellipse cx="12" cy="17" rx="6" ry="4" />
                                                            <path stroke-linecap="round" d="M20 19c1.754-.385 3-1.359 3-2.5s-1.246-2.115-3-2.5M4 19c-1.754-.385-3-1.359-3-2.5s1.246-2.115 3-2.5" />
                                                        </g>
                                                    </svg>
                                                    <span class="px-2">Users</span>
                                                </button>

                                                <!-- Deleted tab -->
                                                <button
                                                    id="deleted"
                                                    data-tab="deleted"
                                                    class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                    :class="activeTab === 'deleted'
                                                        ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                        : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                    x-on:click="activeTab = 'deleted'"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 20 20">
                                                        <path fill="currentColor" d="M8.5 4h3a1.5 1.5 0 0 0-3 0m-1 0a2.5 2.5 0 0 1 5 0h5a.5.5 0 0 1 0 1h-1.054l-1.194 10.344A3 3 0 0 1 12.272 18H7.728a3 3 0 0 1-2.98-2.656L3.554 5H2.5a.5.5 0 0 1 0-1zM5.741 15.23A2 2 0 0 0 7.728 17h4.544a2 2 0 0 0 1.987-1.77L15.439 5H4.561zM8.5 7.5A.5.5 0 0 1 9 8v6a.5.5 0 0 1-1 0V8a.5.5 0 0 1 .5-.5M12 8a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z" />
                                                    </svg>
                                                    <span class="px-2">Deleted</span>
                                                </button>

                                                <!-- Received Clients tab -->
                                                <button
                                                    id="receivedClients"
                                                    data-tab="receivedClients"
                                                    class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                    :class="activeTab === 'receivedClients'
                                                        ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                        : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                    x-on:click="activeTab = 'receivedClients'"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                                        <g fill="none">
                                                            <circle cx="12" cy="9" r="3" fill="currentColor" />
                                                            <path fill="currentColor" fill-opacity="0.25" fill-rule="evenodd" d="M17.451 15.908a.24.24 0 0 1-.067.304A8.96 8.96 0 0 1 12 18a8.96 8.96 0 0 1-5.384-1.788a.24.24 0 0 1-.067-.304C7.499 14.192 9.582 13 12 13s4.501 1.191 5.451 2.908" clip-rule="evenodd" />
                                                            <path stroke="currentColor" stroke-linecap="round" d="M17.5 3.5h.2c1.791 0 2.687 0 3.244.556c.556.557.556 1.453.556 3.244v.2m-4 13h.2c1.791 0 2.687 0 3.244-.556c.556-.557.556-1.453.556-3.244v-.2m-15-13h-.2c-1.791 0-2.687 0-3.243.556C2.5 4.614 2.5 5.51 2.5 7.3v.2m4 13h-.2c-1.791 0-2.687 0-3.243-.556C2.5 19.387 2.5 18.49 2.5 16.7v-.2" stroke-width="1" />
                                                        </g>
                                                    </svg>
                                                    <span class="px-2">Received Clients</span>
                                                </button>
                                            </nav>
                                        </div>
                                        <div class="flex-1">
                                            <div>
                                                <div x-show="activeTab === 'resports'">
                                                    <?php include 'pages/cashier/reports/index.php' ?>
                                                </div>
                                                <div x-show="activeTab === 'invoiceFinder'">
                                                    <?php include 'pages/cashier/invoice/index.php' ?>
                                                </div>
                                                <div x-show="activeTab === 'souches'">
                                                    <?php include 'pages/cashier/souche/index.php' ?>
                                                </div>
                                                <div x-show="activeTab === 'analysis'">
                                                    <?php include 'pages/cashier/analysis/index.php' ?>
                                                </div>
                                                <div x-show="activeTab === 'debts'">
                                                    <?php include 'pages/cashier/debts/index.php' ?>
                                                </div>
                                                <div x-show="activeTab === 'users'">
                                                    <?php include 'pages/cashier/users/index.php' ?>
                                                </div>
                                                <div x-show="activeTab === 'deleted'">
                                                    <h3 class="mb-1 text-xl font-medium text-gray-800 dark:text-white/90">
                                                        Deleted
                                                    </h3>
                                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                                        Deleted,...
                                                    </p>
                                                </div>
                                                <div x-show="activeTab === 'receivedClients'">
                                                    <h3 class="mb-1 text-xl font-medium text-gray-800 dark:text-white/90">
                                                        Received Clients
                                                    </h3>
                                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                                        Received Clients,...
                                                    </p>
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
    // On page load: if there's a hash, switch to that tab
    document.addEventListener('DOMContentLoaded', function () {
        const hash = window.location.hash.substring(1);
        if (hash) {
            const btn = document.getElementById(hash);
            if (btn) btn.click();
        }
    });
</script>

<?php include("includes/footer.php"); ?>
