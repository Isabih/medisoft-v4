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
                    <!-- Breadcrumb Start -->
                    <div x-data="{ pageName: `Users`}">
                        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                                Users
                            </h2>
                            <div x-data="{isModalOpen: false}">
                                <button
                                    class="px-4 py-3 text-sm font-medium text-white rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600"
                                    @click="isModalOpen = !isModalOpen"
                                    >
                                Add New User
                                </button>
                                <div
                                    x-show="isModalOpen"
                                    class="fixed inset-0 flex items-center justify-center p-5 overflow-y-auto modal z-99999"
                                    >
                                    <div
                                        class="modal-close-btn fixed inset-0 h-full w-full bg-gray-400/50 backdrop-blur-[32px]"
                                        ></div>
                                    <?php include 'pages/users/addUser.php' ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
                        >
                        <div class="px-5 py-4 sm:px-6 sm:py-5">
                            <h3
                                class="text-base font-medium text-gray-800 dark:text-white/90"
                                >
                                Existing Users
                            </h3>
                        </div>
                        <div
                            class="border-t border-gray-100 p-5 dark:border-gray-800 sm:p-6"
                            >
                            <?php include 'pages/users/getUsers.php' ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
<?php include("includes/footer.php"); ?>
