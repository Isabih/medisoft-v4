<?php require_once __DIR__ . '/../../../config/app_paths.php'; ?>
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
    <div id="addUserMessage" class="mb-4"></div>
    <form id="addUserForm" method="POST">
        <h4 class="mb-6 text-lg font-medium text-gray-800 dark:text-white/90">Add New User</h4>
        <div class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
            <!-- Name -->
            <div class="col-span-1 sm:col-span-2">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Name</label>
                <input type="text" id="name" name="name" placeholder="Enter name" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10" />
            </div>
            <!-- Role -->
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Role</label>
                <select id="post" name="post" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10">
                    <option value="">Select role</option>
                    <option value="titulaire">Director</option>
                    <option value="accountant">Accountant</option>
                    <option value="reception">Reception</option>
                    <option value="caissiere">Cashier</option>
                    <option value="Verification">Verification</option>
                    <option value="laboratin">Laboratin</option>
                    <option value="pharmacist">Pharmacist</option>
                    <option value="doctor">Doctor</option>
                    <option value="dentist">Dentist</option>
                    <option value="midwife">Midwife</option>
                    <option value="nurse">Nurse</option>
                    <option value="manager">Data Manager</option>
                    <option value="babyl">Babyl</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <!-- Username -->
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter username" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10" />
            </div>
            <!-- Password -->
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter password" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10" />
            </div>
            <!-- Confirm Password -->
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Confirm Password</label>
                <input type="password" id="confirm" name="confirm" placeholder="Confirm password" required
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10" />
            </div>
        </div>
        <div class="flex items-center justify-end gap-3 mt-6">
            <button
                @click="isModalOpen = false"
                type="button"
                class="flex w-full justify-center rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200 sm:w-auto"
                >
            Close
            </button>
            <button type="submit" class="px-4 py-3 text-sm font-medium text-white rounded-lg bg-brand-500 hover:bg-brand-600">
            <span id="submitLabel">Add New User</span>
            </button>
        </div>
    </form>
</div>

<script>
    (document => {
        const form = document.getElementById('addUserForm');
        const msgDiv = document.getElementById('addUserMessage');
        const submitBtn = form.querySelector('button[type=submit]');
        const submitLabel = document.getElementById('submitLabel');

        function showSuccess(msg) {
            return `<div class="rounded-xl border border-success-500 bg-success-50 p-4">
                        <div class="flex items-start gap-3">
                            <div class="text-success-500">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M3.70186 12.0001C3.70186 7.41711 7.41711 3.70186 12.0001 3.70186C16.5831 3.70186 20.2984 7.41711 20.2984 12.0001C20.2984 16.5831 16.5831 20.2984 12.0001 20.2984C7.41711 20.2984 3.70186 16.5831 3.70186 12.0001ZM15.6197 10.7395C15.9712 10.388 15.9712 9.81819 15.6197 9.46672C15.2683 9.11525 14.6984 9.11525 14.347 9.46672L11.1894 12.6243L9.6533 11.0883C9.30183 10.7368 8.73198 10.7368 8.38051 11.0883C8.02904 11.4397 8.02904 12.0096 8.38051 12.3611L10.553 14.5335C11.8257 14.5335 15.6197 10.7395Z" fill="currentColor"/>
                                </svg>
                            </div>
                            <div>
                              <h4 class="mb-1 text-sm font-semibold text-gray-800">Success</h4>
                              <p class="text-sm text-gray-500">${msg}</p>
                            </div>
                        </div>
                    </div>`;
        }

        function showError(msg) {
            return `<div class="rounded-xl border border-error-500 bg-error-50 p-4">
                        <div class="flex items-start gap-3">
                            <div class="text-error-500">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M20.3499 12.0004C20.3499 16.612 16.6115 20.3504 11.9999 20.3504C7.38832 20.3504 3.6499 16.612 3.6499 12.0004C3.6499 7.38881 7.38833 3.65039 11.9999 3.65039C16.6115 3.65039 20.3499 7.38881 20.3499 12.0004ZM13.0008 16.4753C13.0008 15.923 12.5531 15.4753 12.0008 15.4753C11.4475 15.4753 10.9998 15.923 10.9998 16.4753C10.9998 17.0276 11.4475 17.4753 11.9998 17.4753C12.5531 17.4753 13.0008 17.0276 13.0008 16.4753ZM11.9998 6.62898C12.414 6.62898 12.7498 6.96476 12.7498 7.37898L12.7498 13.0555C12.7498 13.4697 12.414 13.8055 11.9998 13.8055C11.5856 13.8055 11.2498 13.4697 11.2498 13.0555L11.2498 7.37898C11.2498 6.96476 11.5856 6.62898 11.9998 6.62898Z" fill="currentColor"/>
                                </svg>
                            </div>
                            <div>
                                <h4 class="mb-1 text-sm font-semibold text-gray-800">Error</h4>
                                <p class="text-sm text-gray-500">${msg}</p>
                            </div>
                        </div>
                    </div>`;
        }

        form.addEventListener('submit', async e => {
            e.preventDefault();
            msgDiv.innerHTML = '';
            submitBtn.disabled = true;
            submitLabel.textContent = 'Adding...';

            const payload = {
                name: form.name.value.trim(),
                post: form.post.value,
                username: form.username.value.trim(),
                password: form.password.value,
                confirm: form.confirm.value
            };

            if (!payload.name || !payload.post || !payload.username || !payload.password || !payload.confirm) {
                msgDiv.innerHTML = showError('All fields are required.');
                submitBtn.disabled = false;
                submitLabel.textContent = 'Add New User';
                return;
            }
            if (payload.password !== payload.confirm) {
                msgDiv.innerHTML = showError('Passwords do not match.');
                submitBtn.disabled = false;
                submitLabel.textContent = 'Add New User';
                return;
            }

            try {
                const response = await fetch('<?= app_href('cashier/api/users/addUser.php') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();
                if (result.status === 'success') {
                    msgDiv.innerHTML = showSuccess(result.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    msgDiv.innerHTML = showError(result.message);
                    submitBtn.disabled = false;
                    submitLabel.textContent = 'Add New User';
                }
            } catch (err) {
                msgDiv.innerHTML = showError('Network error, please try again.');
                submitBtn.disabled = false;
                submitLabel.textContent = 'Add New User';
            }
        });
    })(document);
</script>
