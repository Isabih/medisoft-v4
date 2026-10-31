(function () {
    "use strict";

    const status = document.createElement("div");
    status.id = "iremboAutoStatus";
    status.setAttribute("role", "status");
    status.style.cssText =
        "padding:12px 16px;margin:12px 0;" +
        "border:1px solid #d7dfe9;border-radius:10px;" +
        "background:#eef5fc;color:#173d78;font:14px Arial;";

    status.textContent = "Checking IremboPay connection...";

    const paymentButton = document.getElementById("initiateIremboBtn");

    // Disabled until central readiness is confirmed.
    if (paymentButton) {
        paymentButton.disabled = true;
    }

    const container =
        document.querySelector(".cashier-payment-panel") ||
        document.querySelector(".wrap");

    if (!container) return;

    container.prepend(status);

    async function checkConnection() {
        try {
            const csrfResponse = await fetch(
                "../app/api/payments/csrf.php",
                {
                    credentials: "same-origin",
                    cache: "no-store"
                }
            );

            if (!csrfResponse.ok) {
                throw new Error("Cashier session unavailable.");
            }

            const csrf = await csrfResponse.json();

            const token = csrf.csrf_token || csrf.token;

            if (!token) {
                throw new Error("Security token unavailable.");
            }

            const response = await fetch(
                "../app/api/payments/irembo_auto_bootstrap.php",
                {
                    method: "POST",
                    credentials: "same-origin",
                    cache: "no-store",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-Token": token
                    },
                    body: JSON.stringify({})
                }
            );

            const result = await response.json();

            if (result.status === "ready" && response.ok) {
                if (paymentButton) {
                    paymentButton.disabled = false;
                }
                status.style.background = "#e8f7ee";
                status.style.color = "#166534";
                status.textContent =
                    "✓ " + result.message;
            } else if (result.status === "pending") {
                status.style.background = "#fff4db";
                status.style.color = "#895700";
                status.textContent =
                    "⏳ " + result.message;
            } else {
                status.style.background = "#fff0ed";
                status.style.color = "#b42318";
                status.textContent =
                    result.message || "IremboPay unavailable.";
            }
        } catch (error) {
            status.style.background = "#fff0ed";
            status.style.color = "#b42318";
            status.textContent =
                "IremboPay connection check failed. " +
                "No payment was created.";
        }
    }

    checkConnection();
})();
