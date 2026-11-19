(function () {
  "use strict";

  window.medisoftSecureReceiptFetch = async function (url, options = {}) {
    const paymentUrl = new URL(url, window.location.href);

    if (
      paymentUrl.origin !== window.location.origin ||
      !paymentUrl.pathname.endsWith("/app/api/insert_receipt.php")
    ) {
      throw new Error("Invalid Medisoft receipt endpoint.");
    }

    const csrfUrl = new URL(
      paymentUrl.href.replace(
        /insert_receipt\.php$/,
        "payments/csrf.php"
      )
    );

    const tokenResponse = await fetch(csrfUrl.href, {
      method: "GET",
      credentials: "same-origin",
      cache: "no-store",
    });

    if (!tokenResponse.ok) {
      throw new Error(
        "Payment authorization failed. Please sign in with an authorized account."
      );
    }

    const tokenResult = await tokenResponse.json();

    if (
      tokenResult.status !== "success" ||
      !tokenResult.csrf_token
    ) {
      throw new Error("Could not obtain payment security token.");
    }

    const headers = new Headers(options.headers || {});

    headers.set("X-CSRF-Token", tokenResult.csrf_token);

    return fetch(paymentUrl.href, {
      ...options,
      credentials: "same-origin",
      headers,
    });
  };
})();
