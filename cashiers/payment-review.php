<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['valid_user'])) {
    header('Location: ../login.php');
    exit;
}

$allowedRoles = ['admin', 'accountant'];
$userRole = strtolower(trim((string) ($_SESSION['post'] ?? '')));

if (!in_array($userRole, $allowedRoles, true)) {
    http_response_code(403);
    exit('Access denied. Cashier permissions are required.');
}

require_once __DIR__ . '/../link2.php';
require_once __DIR__ . '/../app/logics/PaymentPreflightService.php';

function paymentHtml($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$clientId = filter_input(INPUT_GET, 'client_id', FILTER_VALIDATE_INT);
$date = (string) ($_GET['date'] ?? '');

$error = null;
$invoice = null;

try {
    if (!$clientId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        throw new RuntimeException('Invalid patient or visit date.');
    }

    $pdo = (new Database())->connect();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $invoice = (new PaymentPreflightService($pdo))
        ->check($clientId, $date);

    if (empty($invoice['coverage_passed'])) {
        throw new RuntimeException('Invoice requires review.');
    }

    $patientStmt = $pdo->prepare("
        SELECT *
        FROM patients
        WHERE patient_id = ?
        LIMIT 1
    ");
    $patientStmt->execute([$clientId]);
    $patient = $patientStmt->fetch(PDO::FETCH_ASSOC);

    if (!$patient) {
        throw new RuntimeException('Patient not found.');
    }

    $patientName = trim(
        (string) ($patient['given_name'] ?? '') . ' ' .
        (string) ($patient['family_name'] ?? '')
    );

    if ($patientName === '') {
        $patientName = 'Patient #' . $clientId;
    }

    $historyStmt = $pdo->prepare("
        SELECT
            receipt_id,
            COUNT(*) AS order_count
        FROM receipts
        WHERE client_id = ?
          AND receipt_date = ?
          AND deleted = 0
        GROUP BY receipt_id
        ORDER BY receipt_id DESC
    ");

    $historyStmt->execute([$clientId, $date]);
    $receiptHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $error = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cashier Payment Review - Medisoft</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #f3f6fa;
            font: 15px Arial, sans-serif;
            color: #243247;
        }
        .top {
            background: #193b6d;
            color: white;
            padding: 20px max(20px, calc((100% - 1000px)/2));
        }
        .top h1 { font-size: 21px; margin: 0 0 7px; }
        .top p { margin: 0; color: #d7e4f6; }
        .wrap { max-width: 1000px; margin: 28px auto; padding: 0 16px; }
        .card {
            background: white;
            border: 1px solid #e1e6ee;
            border-radius: 13px;
            padding: 24px;
            margin-bottom: 18px;
        }
        .flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        h2 { margin: 0 0 15px; font-size: 19px; }
        .muted { color: #67768a; font-size: 13px; }
        .amount {
            font-size: 32px;
            font-weight: bold;
            color: #173d78;
        }
        .tag {
            color: #8c5800;
            background: #fff2d7;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td {
            text-align: left;
            border-bottom: 1px solid #e8edf3;
            padding: 13px 8px;
        }
        th { font-size: 12px; color: #68788c; }
        .right { text-align: right; }
        .methods { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .method {
            padding: 20px;
            border: 1px solid #d7dfe9;
            border-radius: 10px;
        }
        .method strong { display: block; margin-bottom: 7px; }
        .method button {
            border: 0;
            padding: 11px;
            border-radius: 7px;
            background: #e4e9f0;
            color: #7d8795;
            width: 100%;
            margin-top: 15px;
            cursor: not-allowed;
        }
        .notice {
            background: #fff6e5;
            color: #805100;
            padding: 14px;
            border-radius: 9px;
            margin-bottom: 17px;
            line-height: 1.5;
        }
        a { color: #2467c3; }
        @media(max-width: 640px) {
            .methods { grid-template-columns: 1fr; }
            .amount { font-size: 26px; }
            .card { padding: 18px; }
        }
    
        #confirmCashBtn:not(:disabled) {
            background: #167346;
            color: #ffffff;
            cursor: pointer;
            font-weight: bold;
        }

        #confirmCashBtn:disabled {
            background: #e4e9f0;
            color: #7d8795;
            cursor: not-allowed;
        }


        #initiateIremboBtn:not(:disabled) { background: #164c90; color: white; cursor: pointer; font-weight: bold; }
        #confirmCashBtn:not(:disabled) { background: #167346; color: white; cursor: pointer; font-weight: bold; }
        .method button[onclick]:not(:disabled) { background: #eef3fa; color: #164c90; cursor: pointer; }

        /* Cashier two-column layout */
        .wrap {
            max-width: 1440px;
        }

        .cashier-split-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(310px, 1fr);
            gap: 22px;
            align-items: start;
        }

        .cashier-payment-panel,
        .cashier-history-panel {
            min-width: 0;
        }

        .cashier-history-panel {
            position: sticky;
            top: 20px;
        }

        .cashier-panel-label {
            color: #173d78;
            font-size: 21px;
            font-weight: 700;
            margin: 0 0 16px;
        }

        .cashier-history-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            border-bottom: 1px solid #e8edf3;
            padding: 15px 0;
        }

        .cashier-history-row:last-child {
            border-bottom: none;
        }

        .cashier-history-number {
            font-weight: 700;
            color: #173d78;
        }

        .cashier-history-empty {
            padding: 20px;
            border: 1px dashed #d7dfe9;
            border-radius: 10px;
            color: #67768a;
            background: #f8fbff;
            text-align: center;
        }

        .cashier-history-count {
            background: #eef4fc;
            color: #173d78;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        @media (max-width: 1050px) {
            .cashier-split-layout {
                grid-template-columns: minmax(0, 1fr);
            }

            .cashier-history-panel {
                position: static;
            }
        }

        @media (max-width: 640px) {
            .cashier-split-layout {
                gap: 12px;
            }
        }

        /* Compact cashier layout when loaded inside Billing modal */
        body.cashier-embedded {
            background: #f3f6fa;
        }
        .cashier-embedded .top {
            display: none;
        }
        .cashier-embedded .wrap {
            max-width: 100%;
            margin: 0;
            padding: 16px;
        }
        .cashier-embedded .wrap > p:first-child {
            display: none;
        }
        .cashier-embedded .card {
            padding: 18px;
        }
        @media(max-width: 700px) {
            .cashier-embedded .wrap {
                padding: 8px;
            }
        }
    </style>

<style>/* simplified cashier layout */
.wrap { max-width: 1400px !important; }
.cashier-split-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
    gap: 18px;
    align-items: start;
}
.cashier-split-layout .card {
    padding: 18px;
    margin-bottom: 14px;
}
@media (max-width: 950px) {
    .cashier-split-layout {
        grid-template-columns: 1fr;
    }
}
</style>
</head>
<body class="<?= isset($_GET['embed']) && $_GET['embed'] === '1' ? 'cashier-embedded' : '' ?>">
    <header class="top">
        <h1>Medisoft · Cashier</h1>
        <p>Patient payment review</p>
    </header>

    <main class="wrap">
        <p><a href="cashier.php">← Cashier dashboard</a></p>

        <?php if ($error !== null): ?>
            <section class="card">
                <h2>Invoice unavailable</h2>
                <div class="notice">
                    <?= paymentHtml($error) ?>
                </div>
                <p class="muted">No payment or receipt was created.</p>
            </section>
        <?php else: ?>
            <div class="cashier-split-layout">
                <div class="cashier-payment-panel">
                    <h2 class="cashier-panel-label">Payment Options</h2>
            <section class="card">
                <div class="flex">
                    <div>
                        <div class="muted" style="margin-bottom: 7px;">
                            CASHIER · PATIENT PAYMENT
                        </div>
                        <h2 style="margin-bottom: 8px;">
                            <?= paymentHtml(strtoupper($patientName)) ?>
                        </h2>
                        <div class="muted">
                            Patient #<?= paymentHtml($clientId) ?>
                            · Visit <?= paymentHtml($date) ?>
                            · Insurance <?= paymentHtml($invoice['insurance']) ?>
                        </div>
                    </div>
                    <span class="tag">AWAITING PAYMENT</span>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Item</th>
                            <th class="right">Quantity</th>
                            <th class="right">Service amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoice['items'] as $item): ?>
                            <tr>
                                <td>#<?= paymentHtml($item['order_id']) ?></td>
                                <td><?= paymentHtml($item['display_name'] ?? $item['item_name']) ?></td>
                                <td class="right"><?= paymentHtml($item['quantity']) ?></td>
                                <td class="right">
                                    <?= paymentHtml($item['line_total']) ?> RWF
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="muted">
                    Service amounts shown above are before insurance adjustment.
                </p>
            </section>



            

            

            <section class="card">
                <h2>Choose payment method</h2>

                <div class="notice">
                    CASH requires confirmed receipt of money. IremboPay remains PENDING until verified by IremboPay.
                </div>

                <div class="methods">
                    <div class="method">
                        <strong>💵 CASH</strong>
                        <div class="muted">Cashier confirms money received.</div>
                        <button type="button" id="confirmCashBtn" disabled>
                            Confirm CASH payment
                        </button>
                    </div>

                    <div class="method">
                        <strong>📱 IremboPay</strong>
                        <div class="muted">
                            Payment must be verified by IremboPay.
                        </div>
                        


<button type="button" id="initiateIremboBtn" disabled>Pay with IremboPay</button>
                        
                    </div>
                </div>
            </section>

                </div>

                <aside class="cashier-history-panel">
                    <section class="card">
                        <div class="flex">
                            <h2 style="margin-bottom:0;">
                                Payment History
                            </h2>

                            <span class="cashier-history-count">
                                <?= count($receiptHistory) ?> receipt(s)
                            </span>
                        </div>

                        <p class="muted" style="margin-top:12px;">
                            Receipts recorded for this patient
                            on <?= paymentHtml($date) ?>.
                            Previously settled orders are excluded
                            from the outstanding amount.
                        </p>

                        <?php if (empty($receiptHistory)): ?>
                            <div class="cashier-history-empty">
                                No receipts found for this visit.
                            </div>
                        <?php else: ?>
                            <?php foreach ($receiptHistory as $receipt): ?>
                                <div class="cashier-history-row">
                                    <div>
                                        <div class="cashier-history-number">
                                            Receipt #<?= paymentHtml($receipt['receipt_id']) ?>
                                        </div>
                                        <div class="muted">
                                            <?= paymentHtml($date) ?>
                                        </div>
                                    </div>

                                    <span class="cashier-history-count">
                                        <?= paymentHtml($receipt['order_count']) ?>
                                        order(s)
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>
                </aside>
            </div>
        <?php endif; ?>
    </main>




<script>
(function () {
    const cashBtn = document.getElementById('confirmCashBtn');
    const iremboBtn = document.getElementById('initiateIremboBtn');

    if (!cashBtn) return;
    cashBtn.disabled = true;

    const params = new URLSearchParams(location.search);
    const clientId = params.get('client_id');
    const date = params.get('date');

    let verifiedInvoice = null;
    let processing = false;
    let requestKey = crypto.randomUUID();

    async function loadInvoice() {
        verifiedInvoice = null;
        cashBtn.disabled = true;

        const url = '../app/api/payments/cash_validate.php'
            + '?client_id=' + encodeURIComponent(clientId || '')
            + '&date=' + encodeURIComponent(date || '');

        const response = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store'
        });

        const data = await response.json();

        if (!response.ok || !data.can_proceed) {
            throw new Error(data.message || 'Payment requires review.');
        }

        verifiedInvoice = data;

        cashBtn.disabled = false;
    }

    cashBtn.addEventListener('click', async function () {
        if (processing || !verifiedInvoice) return;

        const amount = verifiedInvoice.payable_amount;

        if (!confirm(
            'Have you received ' + amount +
            ' RWF in CASH from the patient?'
        )) return;

        processing = true;
        cashBtn.disabled = true;

        try {
            const csrfResponse = await fetch(
                '../app/api/payments/csrf.php',
                { credentials: 'same-origin', cache: 'no-store' }
            );

            if (!csrfResponse.ok) {
                throw new Error('Could not verify cashier session.');
            }

            const csrfData = await csrfResponse.json();
            const token = csrfData.csrf_token || csrfData.token;

            if (!token) throw new Error('Missing security token.');

            const response = await fetch(
                '../app/api/payments/cash_confirm.php',
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': token
                    },
                    body: JSON.stringify({
                        client_id: Number(clientId),
                        date: date,
                        snapshot_hash: verifiedInvoice.snapshot_hash,
                        amount_received: String(amount),
                        idempotency_key: requestKey
                    })
                }
            );

            const result = await response.json();

            if (!response.ok || result.status !== 'success') {
                throw new Error(
                    result.message || 'Payment confirmation failed.'
                );
            }

            alert(
                'CASH payment recorded successfully.\\n' +
                'Receipt #' + result.receipt_id + '\\n' +
                'Amount: ' + result.amount_paid + ' RWF'
            );

            location.reload();
        } catch (error) {
            alert(error.message);
            cashBtn.disabled = true;
        } finally {
            processing = false;
        }
    });


    async function openIremboInside(invoiceNumber, checkoutUrl = '') {
        const invoice = String(invoiceNumber || '').trim();
        let publicKey = String(
            window.medisoftIremboPublicKey || ''
        ).trim();

        if (!publicKey) {
            try {
                publicKey = await window.medisoftLoadIremboPublicKey();
            } catch (error) {
                alert(
                    'Unable to verify the Health Center public key. ' +
                    'Payment cannot continue.'
                );
                console.error(error);
                return;
            }
        }

        if (!/^\d{6,20}$/.test(invoice)) {
            alert('Invalid IremboPay invoice number.');
            return;
        }

        if (!publicKey) {
            alert('Health Center IremboPay public key is missing.');
            return;
        }

        if (!window.IremboPay ||
            typeof window.IremboPay.initiate !== 'function') {
            alert('IremboPay payment popup is unavailable.');
            return;
        }

        window.IremboPay.initiate({
            publicKey: publicKey,
            invoiceNumber: invoice,
            locale: window.IremboPay.locale?.EN,
            callback: function (error, response) {
                if (error) {
                    console.error('IremboPay popup error:', error);
                    return;
                }

                // The popup response is not proof of payment.
                // Payment confirmation remains server-side.
                console.log('IremboPay popup completed.');
            }
        });
    }

    window.openMedisoftIremboInvoice = function () {
        alert('Manual invoice opening is disabled.');
    };

    iremboBtn?.addEventListener('click', async function () {
        if (processing) return;

        processing = true;
        iremboBtn.disabled = true;

        try {
            // Reuse any pending invoice instead of charging the patient twice.
            const existingResponse = await fetch(
                '../app/api/payments/irembo_status.php?client_id=' +
                encodeURIComponent(clientId) + '&date=' + encodeURIComponent(date),
                { credentials: 'same-origin', cache: 'no-store' }
            );
            const existing = await existingResponse.json();
            if (!existingResponse.ok || existing.status !== 'success') {
                throw new Error(existing.message || 'Unable to check existing Irembo payment.');
            }
            if (existing.payment_status === 'PAID') {
                alert('IremboPay payment already confirmed. Receipt #' + existing.receipt_id);
                location.reload();
                return;
            }
            if (existing.payment_status === 'PENDING') {
                const paymentId = Number(existing.payment_id);

                if (!Number.isSafeInteger(paymentId) || paymentId <= 0) {
                    throw new Error(
                        'Existing IremboPay payment reference is unavailable. ' +
                        'Contact cashier support.'
                    );
                }

                // Reuse the existing payment. This server-side checkout
                // verifies the central invoice and facility before opening.
                window.location.assign(
                    '../app/api/payments/irembo_checkout.php?payment_id=' +
                    encodeURIComponent(paymentId)
                );
                return;
            }
            if (existing.payment_status !== 'NONE') {
                throw new Error('Existing payment requires cashier reconciliation.');
            }
            await loadInvoice();

            if (!verifiedInvoice?.can_proceed) {
                throw new Error('Invoice is not eligible for payment.');
            }

            // IremboPay handles payment method selection in checkout.
            const phone = '';

            const csrfResponse = await fetch(
                '../app/api/payments/csrf.php',
                { credentials: 'same-origin', cache: 'no-store' }
            );

            if (!csrfResponse.ok) {
                throw new Error('Cashier session expired.');
            }

            const csrf = await csrfResponse.json();
            const token = csrf.csrf_token || csrf.token;

            if (!token) {
                throw new Error('CSRF token unavailable.');
            }

            const response = await fetch(
                '../app/api/payments/irembo_initiate.php',
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': token
                    },
                    body: JSON.stringify({
                        client_id: Number(clientId),
                        date: date,
                        snapshot_hash: verifiedInvoice.snapshot_hash,
                        phone: phone,
                        idempotency_key: crypto.randomUUID()
                    })
                }
            );

            const result = await response.json();

            if (!response.ok || result.status !== 'success') {
                throw new Error(
                    result.message || 'Irembo initiation failed.'
                );
            }

            if (!result.invoice_number) {
                throw new Error('Irembo invoice number missing.');
            }

            openIremboInside(result.invoice_number);

        } catch (error) {
            alert(error.message);
        } finally {
            processing = false;
            iremboBtn.disabled = false;
        }
    });

    window.checkIremboPayment = async function () {
        const url = '../app/api/payments/irembo_status.php?client_id=' +
            encodeURIComponent(clientId) + '&date=' + encodeURIComponent(date);
        const response = await fetch(url, {credentials:'same-origin',cache:'no-store'});
        const data = await response.json();
        alert(data.payment_status === 'PAID'
            ? 'Irembo payment confirmed. Receipt #' + data.receipt_id
            : 'Irembo payment status: ' + (data.payment_status || 'UNKNOWN'));
        if (data.payment_status === 'PAID') location.reload();
    };

    loadInvoice().catch(function (error) {
        console.error('Cashier validation:', error.message);
    });
})();
</script>


<script src="https://dashboard.irembopay.com/assets/payment/inline.js"></script>
<script>
// No fallback to a locally configured IremboPay merchant key.
// A verified Health Center key must be provided by the central API.
window.medisoftIremboPublicKey = '';

window.medisoftLoadIremboPublicKey = async function () {
    const response = await fetch(
        '../app/api/payments/irembo_public_key.php',
        {
            credentials: 'same-origin',
            cache: 'no-store'
        }
    );

    const data = await response.json();

    if (
        !response.ok ||
        data.status !== 'success' ||
        !data.public_key
    ) {
        throw new Error(
            data.message ||
            'Verified Health Center public key unavailable.'
        );
    }

    window.medisoftIremboPublicKey = data.public_key;

    return data.public_key;
};

window.medisoftLoadIremboPublicKey().catch(function (error) {
    console.error('IremboPay configuration:', error.message);
});
</script>

<script src="irembo-auto-bootstrap.js?v=20261101-1"></script>
</body>
</html>
