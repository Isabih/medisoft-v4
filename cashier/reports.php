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
                        <div class="border-t border-gray-100 p-4 dark:border-gray-800 sm:p-6">
                            <div
                                class="rounded-xl border border-gray-200 p-6 dark:border-gray-800"
                                x-data="{ activeTab: window.location.hash.replace('#','') || 'generateJson' }"
                                x-init="$watch('activeTab', value => window.location.hash = value)"
                            >
                                <div class="flex flex-col gap-6 sm:flex-row sm:gap-8">
                                    <div class="overflow-x-auto pb-2 sm:w-[200px] [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-gray-100 dark:[&::-webkit-scrollbar-thumb]:bg-gray-600 [&::-webkit-scrollbar-track]:bg-white dark:[&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar]:h-1.5">
                                        <nav class="flex w-full flex-row sm:flex-col sm:space-y-2">
                                            <button
                                                id="generateJson"
                                                class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                :class="activeTab === 'generateJson'
                                                    ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                    : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                x-on:click="activeTab = 'generateJson'"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 512 512">
                                                    <path fill="currentColor" fill-rule="evenodd" d="M321.338 42.664H85.703l-.37 234.667h341.334v-128zm27.652 405.332V320.023h28.947l31.086 57.62q6.579 12.192 14.145 30.074q-.411-8.038-.411-24.475v-63.219h25.247v127.973H419.55l-29.113-53.645q-8.716-15.986-16.612-34.319q.412 11.47.412 30.706v57.258zM321.8 336.912q-14.638-19.146-42.106-19.146q-25.164 0-39.556 15.985q-16.612 18.605-16.612 49.491q0 29.533 14.063 47.866q14.638 19.146 42.105 19.146q25.248 0 39.557-16.076q16.611-18.603 16.612-50.123q0-28.81-14.063-47.143m-64.145 16.437q7.73-13.005 21.957-13.005q12.994 0 20.806 11.108q8.307 11.74 8.306 32.603q0 18.966-6.99 30.526q-7.895 13.095-22.04 13.095q-12.91 0-20.723-11.109q-8.306-11.74-8.306-33.054q0-18.423 6.99-30.164m-123.077 89.68l3.783-24.565q19.985 9.212 33.882 9.212q9.046 0 13.323-4.877q3.7-4.245 3.7-10.386q0-5.509-3.618-8.58q-3.619-3.07-17.846-9.482q-10.526-4.787-14.885-7.135a51 51 0 0 1-7.895-5.328q-10.28-8.4-10.279-24.204q0-13.637 6.743-23.933q10.362-15.985 34.047-15.985q17.105 0 37.171 6.954l-5.263 23.481q-11.843-4.786-17.846-6.322q-5.921-1.535-12.418-1.535q-7.401 0-11.266 3.612q-4.03 3.884-4.03 9.844q0 5.149 3.372 8.128q3.453 2.89 16.447 8.761q12.912 5.87 17.106 8.218a48 48 0 0 1 7.895 5.329q10.115 8.489 10.115 25.919q0 20.592-12.747 31.158q-10.856 8.941-30.428 8.941q-20.395 0-39.063-7.225m-12.059-123.006H96.285v81.733q0 8.49-.575 12.554q-.494 3.973-1.892 6.502q-3.7 6.232-12.335 6.232q-6.168 0-14.803-4.335l-2.138 23.662q9.21 3.883 21.957 3.883q28.208 0 34.211-24.113q1.809-7.316 1.809-30.707z" clip-rule="evenodd" />
                                                </svg>
                                                <span class="px-2">Generate JSON</span>
                                            </button>

                                            <button
                                                id="forms"
                                                class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                :class="activeTab === 'forms'
                                                    ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                    : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                x-on:click="activeTab = 'forms'"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 48 48">
                                                    <path fill="currentColor" d="M21 21.5a4.5 4.5 0 1 1-9 0a4.5 4.5 0 0 1 9 0m-2.5 0a2 2 0 1 0-4 0a2 2 0 0 0 4 0m-2 15.5a4.5 4.5 0 1 0 0-9a4.5 4.5 0 0 0 0 9m0-2.5a2 2 0 1 1 0-4a2 2 0 0 1 0 4M13.25 12a1.25 1.25 0 1 0 0 2.5h21.5a1.25 1.25 0 1 0 0-2.5zM23 21.75c0-.69.56-1.25 1.25-1.25h10.5a1.25 1.25 0 1 1 0 2.5h-10.5c-.69 0-1.25-.56-1.25-1.25M24.25 31a1.25 1.25 0 1 0 0 2.5h10.5a1.25 1.25 0 1 0 0-2.5zm-12-25A6.25 6.25 0 0 0 6 12.25v23.5A6.25 6.25 0 0 0 12.25 42h23.5A6.25 6.25 0 0 0 42 35.75v-23.5A6.25 6.25 0 0 0 35.75 6zM8.5 12.25a3.75 3.75 0 0 1 3.75-3.75h23.5a3.75 3.75 0 0 1 3.75 3.75v23.5a3.75 3.75 0 0 1-3.75 3.75h-23.5a3.75 3.75 0 0 1-3.75-3.75z" />
                                                </svg>
                                                <span class="px-2">Forms</span>
                                            </button>

                                            <button
                                                id="PDFDownloads"
                                                class="inline-flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                :class="activeTab === 'PDFDownloads'
                                                    ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                    : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                x-on:click="activeTab = 'PDFDownloads'"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                                    <g fill="none">
                                                        <path fill="currentColor" d="m15.393 4.054l-.502.557zm3.959 3.563l-.502.557zm2.302 2.537l-.685.305zM3.172 20.828l.53-.53zm17.656 0l-.53-.53zM14 21.25h-4v1.5h4zM2.75 14v-4h-1.5v4zm18.5-.437V14h1.5v-.437zM14.891 4.61l3.959 3.563l1.003-1.115l-3.958-3.563zm7.859 8.952c0-1.689.015-2.758-.41-3.714l-1.371.61c.266.598.281 1.283.281 3.104zm-3.9-5.389c1.353 1.218 1.853 1.688 2.119 2.285l1.37-.61c-.426-.957-1.23-1.66-2.486-2.79zM10.03 2.75c1.582 0 2.179.012 2.71.216l.538-1.4c-.852-.328-1.78-.316-3.248-.316zm5.865.746c-1.086-.977-1.765-1.604-2.617-1.93l-.537 1.4c.532.204.98.592 2.15 1.645zM10 21.25c-1.907 0-3.261-.002-4.29-.14c-1.005-.135-1.585-.389-2.008-.812l-1.06 1.06c.748.75 1.697 1.081 2.869 1.239c1.15.155 2.625.153 4.489.153zM1.25 14c0 1.864-.002 3.338.153 4.489c.158 1.172.49 2.121 1.238 2.87l1.06-1.06c-.422-.424-.676-1.004-.811-2.01c-.138-1.027-.14-2.382-.14-4.289zM14 22.75c1.864 0 3.338.002 4.489-.153c1.172-.158 2.121-.49 2.87-1.238l-1.06-1.06c-.424.422-1.004.676-2.01.811c-1.027.138-2.382.14-4.289.14zM21.25 14c0 1.907-.002 3.262-.14 4.29c-.135 1.005-.389 1.585-.812 2.008l1.06 1.06c.75-.748 1.081-1.697 1.239-2.869c.155-1.15.153-2.625.153-4.489zm-18.5-4c0-1.907.002-3.261.14-4.29c.135-1.005.389-1.585.812-2.008l-1.06-1.06c-.75.748-1.081 1.697-1.239 2.869C1.248 6.661 1.25 8.136 1.25 10zm7.28-8.75c-1.875 0-3.356-.002-4.511.153c-1.177.158-2.129.49-2.878 1.238l1.06 1.06c.424-.422 1.005-.676 2.017-.811c1.033-.138 2.395-.14 4.312-.14z" />
                                                        <path stroke="currentColor" stroke-width="1.5" d="M13 2.5V5c0 2.357 0 3.536.732 4.268S15.643 10 18 10h4" />
                                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8.5 13.5v5m0 0l2-1.875m-2 1.875l-2-1.875" />
                                                    </g>
                                                </svg>
                                                <span class="px-2">PDF Downloads</span>
                                            </button>

                                            <button
                                                id="reports"
                                                class="py-2.5 inline-flex items-center rounded-lg px-3 text-sm font-medium transition-colors duration-200 ease-in-out sm:p-3"
                                                :class="activeTab === 'reports'
                                                    ? 'text-brand-500 bg-brand-50 dark:bg-brand-400/20 dark:text-brand-400'
                                                    : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                                x-on:click="activeTab = 'reports'"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                                    <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" color="currentColor">
                                                        <path d="M16 17H9m7-4h-3m7.5 1c0 3.771 0 5.657-1.245 6.828S16.007 22 12 22h-.773c-3.26 0-4.892 0-6.024-.798a4.1 4.1 0 0 1-.855-.805c-.848-1.066-.848-2.6-.848-5.67v-2.545c0-2.963 0-4.445.469-5.628c.754-1.903 2.348-3.403 4.37-4.113C9.595 2 11.168 2 14.318 2c1.798 0 2.698 0 3.416.252c1.155.406 2.066 1.263 2.497 2.35c.268.676.268 1.523.268 3.216z" />
                                                        <path d="M3.5 12a3.333 3.333 0 0 1 3.333-3.333c.666 0 1.451.116 2.098-.057a1.67 1.67 0 0 0 1.179-1.18c.173-.647.057-1.432.057-2.098A3.333 3.333 0 0 1 13.5 2" />
                                                    </g>
                                                </svg>
                                                <span class="px-2">Reports</span>
                                            </button>
                                        </nav>
                                    </div>
                                    <div class="flex-1">
                                        <div>
                                            <div x-show="activeTab === 'generateJson'">
                                                <h3 class="mb-1 text-xl font-medium text-gray-800 dark:text-white/90">
                                                    Generate JSON
                                                </h3>
                                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                                    Generate JSON here,...
                                                </p>
                                            </div>
                                            <div x-show="activeTab === 'forms'">
                                                <h3 class="mb-1 text-xl font-medium text-gray-800 dark:text-white/90">
                                                    Forms
                                                </h3>
                                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                                    Forms here,...
                                                </p>
                                            </div>
                                            <div x-show="activeTab === 'PDFDownloads'">
                                                <h3 class="mb-1 text-xl font-medium text-gray-800 dark:text-white/90">
                                                    PDF Downloads
                                                </h3>
                                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                                    PDF Downloads here,..
                                                </p>
                                            </div>
                                            <div x-show="activeTab === 'reports'">
                                                <h3 class="mb-1 text-xl font-medium text-gray-800 dark:text-white/90">
                                                    Reports
                                                </h3>
                                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                                    Reports here,...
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
