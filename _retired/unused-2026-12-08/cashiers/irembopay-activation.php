<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/logics/PaymentApiSecurity.php';

PaymentApiSecurity::requireStaff(['admin']);

$csrf = PaymentApiSecurity::csrfToken();

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Medisoft - IremboPay Activation</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0;
    background: #f4f7fb;
    font-family: system-ui, Arial, sans-serif;
    color: #172b4d;
}
main {
    max-width: 570px;
    margin: 65px auto;
    padding: 30px;
    background: white;
    border-radius: 14px;
    box-shadow: 0 8px 35px #102a4312;
}
h1 { margin-top: 0; font-size: 25px; }
p { color: #526579; line-height: 1.6; }
.panel {
    padding: 17px;
    background: #f0f5fa;
    border-radius: 9px;
    margin: 20px 0;
}
button {
    width: 100%;
    padding: 13px;
    margin-top: 10px;
    border: 0;
    border-radius: 8px;
    background: #1565c0;
    color: white;
    font-weight: 600;
    cursor: pointer;
}
button:disabled {
    opacity: .5;
    cursor: not-allowed;
}
.secondary { background: #475569; }
.success { background: #087f5b; }
#message { white-space: pre-wrap; }
a { color: #1565c0; }
</style>
</head>
<body>
<main>
<h1>IremboPay Activation</h1>
<p>
Connect this Medisoft installation to its approved Health Center.
No payment credentials need to be entered manually.
</p>

<div class="panel">
<strong>Local FOSA ID:</strong>
<span id="fosa">Checking...</span>
<p id="message" role="status" aria-live="polite">
Checking activation status...
</p>
</div>

<button id="request" disabled>1. Request Activation</button>
<button id="complete" class="secondary" disabled>
2. Complete Activation
</button>
<button id="verify" class="success" disabled>
3. Verify Connection
</button>

<p>
Activation requests must be approved by the central Medisoft administrator.
Existing credentials will not be overwritten.
</p>

<a href="javascript:history.back()">Return to previous page</a>
</main>

<script>
(() => {
    "use strict";

    const csrf = <?= json_encode(
        $csrf,
        JSON_HEX_TAG | JSON_HEX_AMP |
        JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    const api = "../app/api/payments/irembo_activation.php";

    const requestButton = document.getElementById("request");
    const completeButton = document.getElementById("complete");
    const verifyButton = document.getElementById("verify");
    const message = document.getElementById("message");
    const fosa = document.getElementById("fosa");

    const buttons = [
        requestButton,
        completeButton,
        verifyButton
    ];

    let configured = false;
    let busy = false;

    function refreshButtons() {
        requestButton.disabled = busy || configured;
        completeButton.disabled = busy || configured;
        verifyButton.disabled = busy || !configured;
    }

    async function execute(action) {
        busy = true;
        refreshButtons();
        message.textContent = "Processing...";

        try {
            const response = await fetch(api, {
                method: "POST",
                credentials: "same-origin",
                cache: "no-store",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": csrf
                },
                body: JSON.stringify({action})
            });

            const result = await response.json();

            if (!response.ok || result.status !== "success") {
                throw new Error(
                    result.message || "Activation request failed."
                );
            }

            if (result.fosa_id) {
                fosa.textContent = result.fosa_id;
            }

            if (typeof result.configured === "boolean") {
                configured = result.configured;
            }

            message.textContent = result.message ||
                "Operation completed.";

        } catch (error) {
            message.textContent = error.message ||
                "Unable to contact the activation service.";
        } finally {
            busy = false;
            refreshButtons();
        }
    }

    requestButton.addEventListener(
        "click", () => execute("request")
    );

    completeButton.addEventListener(
        "click", () => execute("complete")
    );

    verifyButton.addEventListener(
        "click", () => execute("verify")
    );

    execute("status");
})();
</script>
</body>
</html>
