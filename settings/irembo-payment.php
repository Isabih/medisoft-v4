<?php
declare(strict_types=1);

require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

require_once __DIR__ . '/../link2.php';

require_once __DIR__ . '/../app/logics/LocalIremboSettings.php';
require_once __DIR__ . '/../app/logics/MedisoftFacilityPaymentConfig.php';

$hz_settings_page = 'irembo-payment';
$hz_settings_crumb = 'IremboPay';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = '';
$saved = null;
$fosa = '';

try {
    $fosa = (string) MedisoftFacilityPaymentConfig::load()[
        'HEALTH_CENTER_FOSA_ID'
    ];

    LocalIremboSettings::migrate();
    $saved = LocalIremboSettings::get(false);
} catch (Throwable $e) {
    error_log('[IremboPay Settings Page] ' . $e->getMessage());
    $error = 'The local payment settings could not be loaded. Check database permissions and server logs.';
}

$notice = $_SESSION['irembo_settings_notice'] ?? null;
unset($_SESSION['irembo_settings_notice']);


require_once __DIR__ . '/../app/logics/IremboPaymentMode.php';

$activePaymentMode = 'unavailable';

try {
    $modePdo = (new Database())->connect();
    $activePaymentMode = IremboPaymentMode::current($modePdo);
} catch (Throwable $e) {
    error_log('[Irembo mode display] ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <base href="<?= htmlspecialchars(app_href()) ?>">
    <title>IremboPay &middot; Medisoft Settings</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="care/css/hearts.css">
    <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/css/settings.css') ?: '1' ?>">
    <link rel="stylesheet" href="settings/css/irembo-payment.css?v=20261101-3">
</head>
<body class="hz-body">
<div class="hz-app">

    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <div class="hz-main">
        <?php require __DIR__ . '/layout/topbar.php'; ?>

        <main class="hz-content">
            <div class="hz-irembo-page">

                <div class="hz-rp-head">
                    <h1 class="hz-rp-h1">IremboPay Settings</h1>
                </div>

                <p class="hz-irembo-intro">
                    Manage automatic and local backup payment settings
                    for this Health Center.
                </p>

                <?php if ($error !== ''): ?>
                    <div class="hz-st-notice is-warn" role="alert">
                        <?= h($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (is_array($notice)): ?>
                    <div class="hz-st-notice <?= ($notice['type'] ?? '') === 'error' ? 'is-warn' : '' ?>"
                         role="status">
                        <?= h($notice['message'] ?? '') ?>
                    </div>
                <?php endif; ?>

                
<section class="hz-irembo-form-card hz-irembo-mode-panel">
    <div class="hz-irembo-summary-head">
        <div>
            <h2>Active IremboPay Payment Mode</h2>
            <p>Choose which integration handles new payments.</p>
        </div>

        <span class="hz-irembo-pill blue">
            <?= $activePaymentMode === 'central'
                ? 'Central Active'
                : ($activePaymentMode === 'local'
                    ? 'Local Active'
                    : 'Unavailable') ?>
        </span>
    </div>

    <form method="post"
      action="settings/api/irembo-mode.php"
      id="iremboModeSwitchForm">

    <input type="hidden"
           name="csrf_token"
           value="<?= h($_SESSION['csrf_token']) ?>">

    <div class="hz-mode-choice">

        <label class="hz-mode-choice-item">
            <input type="radio"
                   name="active_mode"
                   value="central"
                   <?= $activePaymentMode === 'central' ? 'checked' : '' ?>
                   required>
            <span>
                <strong>Automatic Central</strong>
                <small>Central IremboPay integration</small>
            </span>
        </label>

        <label class="hz-mode-choice-item">
            <input type="radio"
                   name="active_mode"
                   value="local"
                   <?= $activePaymentMode === 'local' ? 'checked' : '' ?>
                   required>
            <span>
                <strong>Local IremboPay</strong>
                <small>Saved Health Center credentials</small>
            </span>
        </label>

    </div>

    <p id="iremboModeWarning" class="hz-mode-warning"
       role="status"></p>

    <button type="submit"
            class="hz-irembo-save"
            id="confirmIremboMode"
            <?= !in_array($activePaymentMode, ['central', 'local'], true)
                ? 'disabled' : '' ?>>
        Confirm Switch
    </button>

</form>
</section>

<div class="hz-irembo-options">

                    <section class="hz-irembo-option primary">
                        <div class="hz-irembo-option-heading">
                            <span class="hz-irembo-icon">
                                <i class="fas fa-credit-card"></i>
                            </span>

                            <div>
                                <h2>Option 1 — Automatic Central Payment</h2>
                                <p>
                                    Uses the approved installation identity
                                    and central payment configuration.
                                </p>
                            </div>
                        </div>

                        <div class="hz-irembo-pills">
                            <span class="hz-irembo-pill blue">
                                Primary method
                            </span>
                        </div>
                    </section>

                    <section class="hz-irembo-option">
                        <div class="hz-irembo-option-heading">
                            <span class="hz-irembo-icon">
                                <i class="fas fa-database"></i>
                            </span>

                            <div>
                                <h2>Option 2 — Local Backup</h2>
                                <p>
                                    Store merchant credentials locally.
                                    This configuration is not enabled
                                    for payment initiation.
                                </p>
                            </div>
                        </div>

                        <div class="hz-irembo-pills">
                            <span class="hz-irembo-pill">
                                <?= $saved ? 'Credentials saved' : 'Not configured' ?>
                            </span>

                            <span class="hz-irembo-pill">
                                Backup disabled
                            </span>
                        </div>
                    </section>

                </div>

                <section class="hz-irembo-form-card">

                    <div class="hz-irembo-summary-head">
                        <div class="hz-irembo-form-heading">
                            <span class="hz-irembo-icon">
                                <i class="fas fa-store"></i>
                            </span>
                            <div>
                                <h2>Local Merchant Configuration</h2>
                                <p>
                                    View and manage saved IremboPay credentials.
                                </p>
                            </div>
                        </div>

                        <?php if ($error === ''): ?>
                            <button type="button"
                                    class="hz-irembo-save"
                                    id="openIremboModal">
                                <i class="fas <?= $saved ? 'fa-edit' : 'fa-plus' ?>"></i>
                                <?= $saved ? 'Edit Credentials' : 'Add Credentials' ?>
                            </button>
                        <?php endif; ?>
                    </div>

                    <?php if ($saved): ?>

                        <div class="hz-irembo-overview">

                            <div class="hz-irembo-detail">
                                <span>Local FOSA ID</span>
                                <strong><?= h($fosa) ?></strong>
                            </div>

                            <div class="hz-irembo-detail">
                                <span>Payment Account Identifier</span>
                                <strong><?= h($saved['payment_account_identifier']) ?></strong>
                            </div>

                            <div class="hz-irembo-detail">
                                <span>Irembo Item Code</span>
                                <strong><?= h($saved['item_code']) ?></strong>
                            </div>

                            <div class="hz-irembo-detail">
                                <span>Irembo Public Key</span>
                                <strong class="hz-irembo-break">
                                    <?= h($saved['public_key']) ?>
                                </strong>
                            </div>

                            <div class="hz-irembo-detail">
                                <span>Irembo Secret Key</span>
                                <strong>
                                    <i class="fas fa-lock"></i>
                                    Configured (hidden)
                                </strong>
                            </div>

                            <div class="hz-irembo-detail">
                                <span>Last Updated</span>
                                <strong><?= h($saved['updated_at'] ?? 'Unknown') ?></strong>
                            </div>

                        </div>

                        <div class="hz-irembo-readiness">
                            <i class="fas fa-info-circle"></i>
                            Credentials are stored locally.
                            Backup payment initiation remains disabled.
                            Verify that the merchant belongs to this FOSA
                            before enabling any payment integration.
                        </div>

                    <?php else: ?>

                        <div class="hz-irembo-empty">
                            <i class="fas fa-folder-open"></i>
                            <h3>No merchant credentials saved</h3>
                            <p>
                                Click Add Credentials to configure the
                                local backup payment account.
                            </p>
                        </div>

                    <?php endif; ?>

                </section>

            </div>
        </main>
    </div>
</div>

<?php if ($error === ''): ?>
<dialog id="iremboCredentialsModal" class="hz-irembo-dialog"
        aria-labelledby="iremboModalTitle">

    <div class="hz-irembo-dialog-head">
        <div>
            <h2 id="iremboModalTitle">
                <?= $saved ? 'Edit Merchant Credentials' : 'Add Merchant Credentials' ?>
            </h2>
            <p>
                Local IremboPay configuration for FOSA <?= h($fosa) ?>
            </p>
        </div>

        <button type="button"
                class="hz-irembo-close"
                id="closeIremboModal"
                aria-label="Close">
            &times;
        </button>
    </div>

    <form action="settings/api/irembo-settings.php"
          method="post"
          autocomplete="off">

        <input type="hidden"
               name="csrf_token"
               value="<?= h($_SESSION['csrf_token']) ?>">

        <div class="hz-irembo-dialog-body">
            <div class="hz-irembo-form-grid">

                <div class="hz-irembo-field">
                    <label for="modalFosa">Local FOSA ID</label>
                    <input id="modalFosa"
                           value="<?= h($fosa) ?>"
                           readonly>
                    <small>Automatically detected from Medisoft.</small>
                </div>

                <div class="hz-irembo-field">
                    <label for="modalPai">
                        Payment Account Identifier *
                    </label>
                    <input id="modalPai"
                           name="payment_account_identifier"
                           maxlength="150"
                           value="<?= h($saved['payment_account_identifier'] ?? '') ?>"
                           placeholder="Enter merchant account identifier"
                           required>
                    <small>Must belong to this Health Center.</small>
                </div>

                <div class="hz-irembo-field">
                    <label for="modalItem">
                        Irembo Item Code *
                    </label>
                    <input id="modalItem"
                           name="item_code"
                           maxlength="150"
                           value="<?= h($saved['item_code'] ?? '') ?>"
                           placeholder="PC-xxxxxxxx"
                           required>
                </div>

                <div class="hz-irembo-field">
                    <label for="modalPublic">
                        Irembo Public Key *
                    </label>
                    <input id="modalPublic"
                           name="public_key"
                           maxlength="500"
                           value="<?= h($saved['public_key'] ?? '') ?>"
                           placeholder="pk_live_..."
                           required>
                </div>

                <div class="hz-irembo-field">
                    <label for="modalSecret">
                        Irembo Secret Key <?= $saved ? '' : '*' ?>
                    </label>

                    <div class="hz-irembo-password-wrap">
                        <input id="modalSecret"
                               name="secret_key"
                               type="password"
                               maxlength="4096"
                               autocomplete="new-password"
                               placeholder="<?= $saved ? 'Leave blank to keep saved secret' : 'Enter merchant secret key' ?>"
                               <?= $saved ? '' : 'required' ?>>

                        <button type="button"
                                class="hz-irembo-reveal"
                                id="toggleIremboSecret"
                                aria-label="Show secret key"
                                aria-pressed="false">
                            <i class="fas fa-eye-slash"></i>
                        </button>
                    </div>
                    <small>
                        <?= $saved
                            ? 'Leave blank to preserve the saved secret.'
                            : 'Encrypted before storing in the local database.' ?>
                    </small>
                </div>

                <div class="hz-irembo-field">
                    <label for="modalCallback">Callback URL</label>
                    <input id="modalCallback"
                           type="url"
                           value="<?= h($saved['callback_url'] ?? '') ?>"
                           placeholder="System-managed"
                           readonly>
                    <small>Managed by the system, not editable here.</small>
                </div>

            </div>
        </div>

        <div class="hz-irembo-dialog-footer">
            <button type="button"
                    class="hz-irembo-cancel"
                    id="cancelIremboModal">
                Cancel
            </button>

            <button type="submit" class="hz-irembo-save">
                <i class="fas fa-save"></i>
                Save Credentials
            </button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<script>
(function () {
    "use strict";

    const modal = document.getElementById("iremboCredentialsModal");
    const openButton = document.getElementById("openIremboModal");
    const closeButton = document.getElementById("closeIremboModal");
    const cancelButton = document.getElementById("cancelIremboModal");
    const secretInput = document.getElementById("modalSecret");
    const revealButton = document.getElementById("toggleIremboSecret");

    if (!modal) return;

    openButton?.addEventListener("click", function () {
        modal.showModal();
    });

    function closeModal() {
        if (secretInput) {
            secretInput.value = "";
            secretInput.type = "password";
        }
        modal.close();
    }

    closeButton?.addEventListener("click", closeModal);
    cancelButton?.addEventListener("click", closeModal);

    modal.addEventListener("click", function (event) {
        if (event.target === modal) closeModal();
    });

    revealButton?.addEventListener("click", function () {
        if (!secretInput) return;

        const show = secretInput.type === "password";
        secretInput.type = show ? "text" : "password";

        this.setAttribute("aria-pressed", String(show));
        this.setAttribute(
            "aria-label",
            show ? "Hide secret key" : "Show secret key"
        );
    });
})();
</script>


<script>
(function () {
    const form = document.getElementById("iremboModeSwitchForm");
    if (!form) return;

    const warning = document.getElementById("iremboModeWarning");
    const radios = form.querySelectorAll('input[name="active_mode"]');

    function update() {
        const selected = form.querySelector(
            'input[name="active_mode"]:checked'
        );

        if (!selected) return;

        warning.textContent = selected.value === "local"
            ? "Local payments use this Health Center\'s saved merchant credentials. Complete the merchant configuration before accepting payments."
            : "Central payment uses the approved installation and existing payment gateway.";
    }

    radios.forEach(radio => radio.addEventListener("change", update));
    update();

    form.addEventListener("submit", function (event) {
        const selected = form.querySelector(
            'input[name="active_mode"]:checked'
        );

        if (!selected) {
            event.preventDefault();
            return;
        }

        if (!confirm(
            "Confirm payment mode selection: " +
            selected.value.toUpperCase() + "?"
        )) {
            event.preventDefault();
        }
    });
})();
</script>

</body>
</html>
