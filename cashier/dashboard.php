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
                    <div x-data="{ pageName: `Blank Page`}">
                        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                                Dashboard
                            </h2>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
<?php include("includes/footer.php"); ?>
