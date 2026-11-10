(function () {
  "use strict";

  function init() {
    const modal = document.getElementById("hzBlIremboModal");
    const tab = document.getElementById("nav-irembo-tab");

    if (!modal || !tab) {
      console.error("Cashier modal elements not found.");
      return;
    }

    const slot = modal.querySelector(
      '[data-hz-frame="nav-irembo"]'
    );

    if (!slot) {
      console.error("Irembo modal content slot not found.");
      return;
    }

    const legacyFrame = document.getElementById("nav-irembo");

    // Keep the original iframe in the DOM for legacy Billing code.
    // It must not be visible to the cashier.
    function hideLegacyFrame() {
      if (legacyFrame) {
        legacyFrame.style.setProperty(
          "display", "none", "important"
        );
      }
    }

    let paymentFrame = document.getElementById(
      "hzBlCashierReviewFrame"
    );

    if (!paymentFrame) {
      paymentFrame = document.createElement("iframe");
      paymentFrame.id = "hzBlCashierReviewFrame";
      paymentFrame.title = "Cashier payment review";
      slot.appendChild(paymentFrame);
    }

    paymentFrame.style.setProperty(
      "width", "100%", "important"
    );
    paymentFrame.style.setProperty(
      "height", "75vh", "important"
    );
    paymentFrame.style.setProperty(
      "min-height", "500px"
    );
    paymentFrame.style.setProperty(
      "border", "0"
    );
    paymentFrame.style.setProperty(
      "display", "block", "important"
    );

    slot.style.setProperty("padding", "0");

    function openPaymentReview() {
      const current = new URL(window.location.href);
      const oldUrl = legacyFrame && legacyFrame.src
        ? new URL(legacyFrame.src, window.location.href)
        : null;

      const clientId =
        current.searchParams.get("client_id") ||
        (oldUrl && (
          oldUrl.searchParams.get("code") ||
          oldUrl.searchParams.get("client_id")
        ));

      const visitDate =
        current.searchParams.get("date") ||
        (oldUrl && oldUrl.searchParams.get("date"));

      hideLegacyFrame();

      const validClient = /^[1-9]\d*$/.test(clientId || "");
      const validDate = /^\d{4}-\d{2}-\d{2}$/.test(
        visitDate || ""
      );

      if (!validClient || !validDate) {
        paymentFrame.removeAttribute("src");
        slot.textContent =
          "Unable to identify the selected patient and visit.";
        return;
      }

      const url = new URL(
        "../cashiers/payment-review.php",
        window.location.href
      );

      url.searchParams.set("client_id", clientId);
      url.searchParams.set("date", visitDate);
      url.searchParams.set("embed", "1");

      const target = url.href;

      if (paymentFrame.src !== target) {
        paymentFrame.src = target;
      }

      paymentFrame.style.setProperty(
        "display", "block", "important"
      );

      const title = document.getElementById(
        "hzBlIremboTitle"
      );

      if (title) {
        const patientName = title.querySelector("span");
        title.textContent = "Patient Payment";

        if (patientName) {
          title.appendChild(patientName);
        }
      }
    }

    // Prepare the content when the user clicks Irembo.
    tab.addEventListener("click", function () {
      openPaymentReview();
    }, true);

    // Also handle modal opening through another existing control.
    const observer = new MutationObserver(function () {
      if (!modal.hidden) {
        hideLegacyFrame();
        openPaymentReview();
      }
    });

    observer.observe(modal, {
      attributes: true,
      attributeFilter: ["hidden"]
    });

    // Existing modal may already be visible.
    if (!modal.hidden) {
      openPaymentReview();
    }

    // Keep the original receipt iframe hidden even if legacy
    // code reloads or restyles it.
    if (legacyFrame) {
      legacyFrame.addEventListener("load", hideLegacyFrame);
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
