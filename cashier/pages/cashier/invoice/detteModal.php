<?php
    // File: pages/cashier/invoice/detteModal.php
    // Dette Registration Modal with Invoice Summary
?>
<div
    @click.outside="isModalOpen = false"
    class="relative w-full max-w-[584px] rounded-3xl bg-white p-6 dark:bg-gray-900 lg:p-10"
    >
    <!-- close btn -->
    <button
        @click="isModalOpen = false"
        class="group absolute right-3 top-3 z-999 flex h-9.5 w-9.5 items-center justify-center rounded-full bg-gray-200 text-gray-500 transition-colors hover:bg-gray-300 hover:text-gray-500 dark:bg-gray-800 dark:hover:bg-gray-700 sm:right-6 sm:top-6 sm:h-11 sm:w-11"
        >
        <svg
            class="transition-colors fill-current group-hover:text-gray-600 dark:group-hover:text-gray-200"
            width="24"
            height="24"
            viewBox="0 0 24 24"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            >
            <path
                fill-rule="evenodd"
                clip-rule="evenodd"
                d="M6.04289 16.5413C5.65237 16.9318 5.65237 17.565 6.04289 17.9555C6.43342 18.346 7.06658 18.346 7.45711 17.9555L11.9987 13.4139L16.5408 17.956C16.9313 18.3466 17.5645 18.3466 17.955 17.956C18.3455 17.5655 18.3455 16.9323 17.955 16.5418L13.4129 11.9997L17.955 7.4576C18.3455 7.06707 18.3455 6.43391 17.955 6.04338C17.5645 5.65286 16.9313 5.65286 16.5408 6.04338L11.9987 10.5855L7.45711 6.0439C7.06658 5.65338 6.43342 5.65338 6.04289 6.0439C5.65237 6.43442 5.65237 7.06759 6.04289 7.45811L10.5845 11.9997L6.04289 16.5413Z"
                fill=""
                />
        </svg>
    </button>
    <!-- Feedback Message -->
    <div id="detteMessage" class="mb-4"></div>

    <h4 class="font-semibold text-gray-800 mb-7 text-title-sm dark:text-white/90">
        Register Dette
    </h4>
    <div class="mb-4">
        <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
            <strong>Client:</strong> <span x-text="header.beneficiary"></span>
        </p>
        <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
            <strong>Receipt ID:</strong> <span x-text="header.receipt_id"></span>
        </p>
        <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
            <strong>Date:</strong> <span x-text="header.date"></span>
        </p>
        <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
            <strong>Handled by:</strong> <span x-text="header.user"></span>
        </p>
        <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
            <strong>Total:</strong> <span x-text="header.grand_total_formatted"></span>
        </p>
    </div>
    <form id="detteForm" method="POST">
        <!-- Hidden Inputs -->
        <input type="hidden" name="receipt"   x-bind:value="header.receipt_id">
        <input type="hidden" name="client_id" x-bind:value="header.client_id">
        <input type="hidden" name="amount"    x-bind:value="header.grand_total_raw">
        <input type="hidden" name="date"      x-bind:value="header.date">
        <input type="hidden" name="pdate"     x-bind:value="(new Date()).toISOString().split('T')[0]">

        <div class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    ID Number
                </label>
                <input type="text" name="nid" placeholder="Enter ID Number" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10" />
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Phone Number
                </label>
                <input type="number" name="tel" placeholder="Enter Phone Number" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10" />
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    District
                </label>
                <input type="text" name="district" placeholder="Enter District" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10" />
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Sector
                </label>
                <input type="text" name="sector" placeholder="Enter Sector" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10" />
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Cell
                </label>
                <input type="text" name="cell" placeholder="Enter Cell" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10" />
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Village
                </label>
                <input type="text" name="village" placeholder="Enter Village" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10" />
            </div>
            <div class="col-span-1 sm:col-span-2">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Amount Available
                </label>
                <input type="number" name="dispo" placeholder="Enter Amount Available" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 mt-6">
            <button
                @click="isModalOpen = false"
                type="button"
                class="inline-flex items-center gap-2 border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 transition rounded-lg shadow-theme-xs"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                    <g fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M2 12c0-4.714 0-7.071 1.464-8.536C4.93 2 7.286 2 12 2s7.071 0 8.535 1.464C22 4.93 22 7.286 22 12s0 7.071-1.465 8.535C19.072 22 16.714 22 12 22s-7.071 0-8.536-1.465C2 19.072 2 16.714 2 12Z" opacity="8" />
                        <path stroke-linecap="round" d="m14.5 9.5l-5 5m0-5l5 5" />
                    </g>
                </svg>
                Close
            </button>
            <button type="submit" class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium text-white transition rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                    <defs>
                        <path id="letsIconsSendDuotone0" fill="currentColor" d="m7.692 11.897l1.41.47c.932.31 1.397.466 1.731.8s.49.8.8 1.73l.47 1.41c.784 2.354 1.176 3.53 1.897 3.53c.72 0 1.113-1.176 1.897-3.53l2.838-8.512c.552-1.656.828-2.484.391-2.921s-1.265-.161-2.92.39l-8.515 2.84C5.34 8.887 4.162 9.279 4.162 10s1.177 1.113 3.53 1.897" />
                    </defs>
                    <use href="#letsIconsSendDuotone0" fill-opacity="0.25" />
                    <use href="#letsIconsSendDuotone0" fill-opacity="0.25" />
                    <path fill="currentColor" d="m9.526 13.842l-2.062-.687a1 1 0 0 0-.87.116l-1.09.726a.8.8 0 0 0 .25 1.442l1.955.488a.5.5 0 0 1 .364.364l.488 1.955a.8.8 0 0 0 1.442.25l.726-1.09a1 1 0 0 0 .116-.87l-.687-2.062a1 1 0 0 0-.632-.632" />
                </svg>
                <span id="submitLabel">
                    Submit
                </span>
            </button>
        </div>
    </form>
</div>

<script>
    (() => {
        const form       = document.getElementById('detteForm');
        const messageBox = document.getElementById('detteMessage');
        if (!form) return;

        form.addEventListener('submit', async e => {
            e.preventDefault();
            messageBox.innerHTML = '';

            const payload = Object.fromEntries(new FormData(form).entries());

            try {
                const res    = await fetch('api/cashier/invoice/registerDette.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body:    JSON.stringify(payload)
                });
                const result = await res.json();

                if (result.status === 'success') {
                    messageBox.innerHTML = displaySuccess(result.data);

                    // close modal + redirect to Invoice Finder
                    setTimeout(() => {
                        detteModalOpen = false;
                        window.location.hash = 'invoiceFinder';
                        window.location.reload();
                    }, 1500);

                } else {
                    messageBox.innerHTML = displayError(result.data);
                }
            } catch {
                messageBox.innerHTML = displayError('Network error. Please try again.');
            }
        });
    })();
</script>