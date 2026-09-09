(function () {
  const BASE = window.TRANSFER_DASHBOARD_BASE || "../transfert/api/";

  const els = {
    from: document.getElementById("filterFrom"),
    to: document.getElementById("filterTo"),
    type: document.getElementById("filterType"),
    status: document.getElementById("filterStatus"),
    rhieStatus: document.getElementById("filterRhieStatus"),
    upid: document.getElementById("filterUpid"),
    apply: document.getElementById("applyFiltersBtn"),
    collectAll: document.getElementById("collectAllMissingBtn"),
    missingCount: document.getElementById("missingIdCount"),
    collectAllStatus: document.getElementById("collectAllStatus"),
    tableBody: document.getElementById("transfersTableBody"),
    loading: document.getElementById("transfersLoading"),
    empty: document.getElementById("transfersEmpty"),
    cards: {
      total: document.getElementById("cardTotal"),
      referral: document.getElementById("cardReferral"),
      normal: document.getElementById("cardNormal"),
      counter: document.getElementById("cardCounter"),
      completed: document.getElementById("cardCompleted"),
      pending: document.getElementById("cardPending"),
      cancelled: document.getElementById("cardCancelled"),
      rhieUploaded: document.getElementById("cardRhieUploaded"),
      rhiePending: document.getElementById("cardRhiePending"),
      rhieError: document.getElementById("cardRhieError"),
      rhieNotQueued: document.getElementById("cardRhieNotQueued"),
      missingId: document.getElementById("cardMissingId"),
      transport: document.getElementById("cardTransport"),
    },
    detailModal: document.getElementById("transferDetailModal"),
    detailBody: document.getElementById("transferDetailBody"),
  };

  function badgeClass(typeId) {
    if (typeId === 1) return "td-badge-normal";
    if (typeId === 3) return "td-badge-counter";
    return "td-badge-referral";
  }

  function statusClass(statusId) {
    if (statusId === 2) return "td-badge-completed";
    if (statusId === 3) return "td-badge-cancelled";
    return "td-badge-pending";
  }

  function rhieStatusClass(statusId) {
    if (statusId === 1) return "td-badge-completed";
    if (statusId === 3) return "td-badge-cancelled";
    if (statusId === 2) return "td-badge-pending";
    return "td-badge-queued";
  }

  function esc(s) {
    const d = document.createElement("div");
    d.textContent = s ?? "";
    return d.innerHTML;
  }

  function setCards(summary) {
    Object.keys(els.cards).forEach((key) => {
      const el = els.cards[key];
      if (!el) return;
      const map = {
        total: summary.total,
        referral: summary.referral,
        normal: summary.normal_transfer,
        counter: summary.counter_referral,
        completed: summary.completed,
        pending: summary.pending,
        cancelled: summary.cancelled,
        rhieUploaded: summary.rhie_uploaded,
        rhiePending: summary.rhie_pending,
        rhieError: summary.rhie_error,
        rhieNotQueued: summary.rhie_not_queued,
        missingId: summary.missing_transfer_id,
        transport: summary.with_transport,
      };
      el.textContent = map[key] ?? "0";
    });
  }

  function setMissingCount(items) {
    const missing = (items || []).filter((row) => !row.transfer_id).length;
    if (els.missingCount) {
      els.missingCount.textContent = String(missing);
    }
    if (els.collectAll) {
      els.collectAll.disabled = missing === 0;
    }
  }

  function showCollectStatus(type, message) {
    if (!els.collectAllStatus) return;
    els.collectAllStatus.className = "alert alert-" + type + " no-print py-2";
    els.collectAllStatus.textContent = message;
    els.collectAllStatus.classList.remove("d-none");
  }

  function renderRows(items) {
    if (!els.tableBody) return;
    els.tableBody.innerHTML = "";
    setMissingCount(items);
    if (!items.length) {
      els.empty?.classList.remove("d-none");
      return;
    }
    els.empty?.classList.add("d-none");

    items.forEach((row) => {
      const tr = document.createElement("tr");
      const canCollect = !row.transfer_id;
      const actionClass = canCollect
        ? "btn btn-sm btn-outline-warning btn-view-detail"
        : "btn btn-sm btn-outline-primary btn-view-detail";
      const actionLabel = canCollect ? "Collect Transfer ID" : "Details";
      tr.innerHTML =
        "<td>" + esc(row.referral_date_display) + "</td>" +
        "<td><strong>" + esc(row.transfer_id || "—") + "</strong></td>" +
        "<td>" + esc(row.patient_name) + "</td>" +
        "<td><small class='text-muted'>" + esc(row.upid || "—") + "</small></td>" +
        "<td><span class='td-badge " + badgeClass(row.rhie_transfer_type) + "'>" +
          esc(row.transfer_type_label) + "</span></td>" +
        "<td><span class='td-badge " + statusClass(row.referral_status) + "'>" +
          esc(row.status_label) + "</span></td>" +
        "<td><span class='td-badge " + rhieStatusClass(row.rhie_status) + "'>" +
          esc(row.rhie_status_label) + "</span></td>" +
        "<td>" + esc(row.destination_facility) + "</td>" +
        "<td>" + esc(row.caregiver_name) + "</td>" +
        "<td><button type='button' class='" + actionClass + "' data-id='" +
          row.id + "'>" + actionLabel + "</button></td>";
      els.tableBody.appendChild(tr);
    });

    document.querySelectorAll(".btn-view-detail").forEach((btn) => {
      btn.addEventListener("click", () => openDetail(btn.dataset.id));
    });
  }

  function detailItem(label, value) {
    return (
      '<div class="td-detail-item"><label>' + esc(label) + "</label><span>" +
      esc(value || "—") + "</span></div>"
    );
  }

  function openDetail(id) {
    if (!els.detailBody) return;
    els.detailBody.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';
    const modal = bootstrap.Modal.getOrCreateInstance(els.detailModal);
    modal.show();

    fetch(BASE + "get_transfer_detail.php?id=" + encodeURIComponent(id))
      .then((r) => r.json())
      .then((res) => {
        if (res.status !== "success" || !res.data) {
          els.detailBody.innerHTML = '<div class="alert alert-danger">Could not load details.</div>';
          return;
        }
        const d = res.data;
        const fb = d.feedback || {};
        const showCollectBtn = !d.transfer_id || !d.qr_code;
        const collectAlertHtml = showCollectBtn
          ? '<div class="alert alert-warning no-print mt-3">' +
              '<strong>Transfer identifier missing.</strong> ' +
              'Click the button below to collect/generate `transfer_id` + `qr_code` and reset RHIE status so it can be re-sent.' +
            '</div>'
          : '';
        const collectBtnHtml = showCollectBtn
          ? '<div class="mt-3 no-print">' +
              '<button type="button" class="btn btn-warning" id="collectTransferIdBtn" data-referral-id="' + esc(d.id) + '">' +
                '<i class="bi bi-arrow-clockwise me-2"></i>Collect Transfer ID & Re-send RHIE' +
              '</button>' +
            '</div>'
          : '';
        const rhiePanelHtml =
          '<div class="mt-3 no-print">' +
            '<button type="button" class="btn btn-outline-secondary btn-sm" id="toggleRhieCauseBtn">' +
              '<i class="bi bi-info-circle me-1"></i>Show RHIE status &amp; cause' +
            '</button>' +
            '<div id="rhieCausePanel" class="d-none mt-3">' +
              '<div class="td-section-title">RHIE</div>' +
              '<div class="td-detail-grid">' +
                detailItem("RHIE Status", d.rhie_status_label) +
                detailItem("Cause", d.status_cause) +
              '</div>' +
            '</div>' +
          '</div>';
        els.detailBody.innerHTML =
          '<div class="td-section-title">Transfer</div>' +
          collectAlertHtml +
          '<div class="td-detail-grid">' +
          detailItem("Transfer ID", d.transfer_id) +
          detailItem("Date", d.referral_date_display) +
          detailItem("Type", d.transfer_type_label) +
          detailItem("Status", d.status_label) +
          detailItem("Reason", d.referral_reason) +
          detailItem("QR Code", d.qr_code) +
          "</div>" +
          rhiePanelHtml +
          '<div class="td-section-title">Patient</div>' +
          '<div class="td-detail-grid">' +
          detailItem("Name", d.patient_name) +
          detailItem("UPID", d.upid) +
          detailItem("Phone", d.patient_phone) +
          detailItem("Client ID", d.client_id) +
          "</div>" +
          '<div class="td-section-title">Facilities & Clinicians</div>' +
          '<div class="td-detail-grid">' +
          detailItem("Destination", d.destination_facility) +
          detailItem("FOSA ID", d.destination_fosaid) +
          detailItem("Referring Provider", d.caregiver_name) +
          detailItem("Provider Phone", d.caregiver_phone) +
          detailItem("License", d.caregiver_license) +
          detailItem("Qualification", d.caregiver_qualification) +
          detailItem("Receiving Clinician", d.receiving_clinician) +
          detailItem("Receiving Contact", d.receiving_clinician_contact) +
          "</div>" +
          '<div class="td-section-title">Transport</div>' +
          '<div class="td-detail-grid">' +
          detailItem("Transport", d.transport_label) +
          detailItem("Required", d.transport_required ? "Yes" : "No") +
          detailItem("Ambulance ID", d.ambulance_id) +
          detailItem("Vehicle Reg.", d.vehicle_registration) +
          detailItem("Provider Facility", d.provider_facility_name) +
          detailItem("Private Provider", d.private_provider_name) +
          detailItem("Comments", d.transport_comments) +
          "</div>" +
          (fb.outcome || fb.treatment
            ? '<div class="td-section-title">Referral Feedback</div><div class="td-detail-grid">' +
              detailItem("Outcome", fb.outcome) +
              detailItem("Final Diagnosis", fb.diagnosis) +
              detailItem("Treatment", fb.treatment) +
              detailItem("Comments", fb.comments) +
              detailItem("Recommendation", fb.recommendation) +
              detailItem("Follow-up", fb.follow_up_date) +
              "</div>"
            : "") +
          collectBtnHtml;

        const toggleRhieBtn = document.getElementById("toggleRhieCauseBtn");
        const rhiePanel = document.getElementById("rhieCausePanel");
        if (toggleRhieBtn && rhiePanel) {
          toggleRhieBtn.addEventListener("click", () => {
            const open = !rhiePanel.classList.contains("d-none");
            rhiePanel.classList.toggle("d-none", open);
            toggleRhieBtn.innerHTML = open
              ? '<i class="bi bi-info-circle me-1"></i>Show RHIE status &amp; cause'
              : '<i class="bi bi-eye-slash me-1"></i>Hide RHIE status &amp; cause';
          });
        }

        const collectBtn = document.getElementById("collectTransferIdBtn");
        if (collectBtn) {
          collectBtn.addEventListener("click", () => {
            const referralId = collectBtn.dataset.referralId;
            collectBtn.disabled = true;
            collectBtn.innerHTML =
              '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' +
              'Collecting...';

            const form = new URLSearchParams();
            form.set("referral_id", referralId);

            fetch(BASE + "collect_transfer_id.php", {
              method: "POST",
              headers: { "Content-Type": "application/x-www-form-urlencoded" },
              body: form.toString(),
            })
              .then((r) => r.json())
              .then((payload) => {
                if (payload.status !== "success") {
                  const msg = payload.message || payload.data?.message || "Collect failed";
                  els.detailBody.innerHTML = '<div class="alert alert-danger">' + esc(msg) + "</div>";
                  return;
                }
                openDetail(referralId);
              })
              .catch(() => {
                els.detailBody.innerHTML = '<div class="alert alert-danger">Network error while collecting.</div>';
              });
          });
        }
      })
      .catch(() => {
        els.detailBody.innerHTML = '<div class="alert alert-danger">Network error.</div>';
      });
  }

  function loadTransfers() {
    const params = new URLSearchParams({
      from: els.from?.value || "",
      to: els.to?.value || "",
    });
    if (els.type?.value) params.set("type", els.type.value);
    if (els.status?.value) params.set("status", els.status.value);
    if (els.rhieStatus?.value) params.set("rhie_status", els.rhieStatus.value);
    if (els.upid?.value.trim()) params.set("upid", els.upid.value.trim());

    els.loading?.classList.remove("d-none");
    fetch(BASE + "list_transfers.php?" + params.toString())
      .then((r) => r.json())
      .then((res) => {
        if (res.status === "success") {
          setCards(res.summary || {});
          renderRows(res.items || []);
        }
      })
      .catch(console.error)
      .finally(() => els.loading?.classList.add("d-none"));
  }

  function collectAllMissing() {
    const from = els.from?.value || "";
    const to = els.to?.value || "";
    if (!from || !to) {
      showCollectStatus("danger", "Select a From and To date first.");
      return;
    }

    if (!confirm("Collect transfer IDs for every transfer in this date range that is missing one? RHIE status will be reset to pending so they can be re-sent.")) {
      return;
    }

    if (els.collectAll) {
      els.collectAll.disabled = true;
    }
    showCollectStatus("info", "Collecting missing transfer IDs…");

    const form = new URLSearchParams();
    form.set("from", from);
    form.set("to", to);

    fetch(BASE + "collect_all_transfer_ids.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: form.toString(),
    })
      .then((r) => r.json())
      .then((payload) => {
        if (payload.status !== "success") {
          showCollectStatus("danger", payload.message || "Collect all failed.");
          return;
        }
        const d = payload.data || {};
        const found = d.found ?? 0;
        const collected = d.collected ?? 0;
        const failed = d.failed ?? 0;
        const type = failed > 0 ? "warning" : "success";
        showCollectStatus(
          type,
          "Found " + found + " missing. Collected " + collected +
            (failed ? ", failed " + failed : "") +
            ". RHIE can now resend those with IDs."
        );
        loadTransfers();
      })
      .catch(() => {
        showCollectStatus("danger", "Network error while collecting all missing IDs.");
      })
      .finally(() => {
        if (els.collectAll) {
          els.collectAll.disabled = false;
        }
      });
  }

  els.apply?.addEventListener("click", loadTransfers);
  els.collectAll?.addEventListener("click", collectAllMissing);
  els.upid?.addEventListener("keydown", (e) => {
    if (e.key === "Enter") loadTransfers();
  });
  document.addEventListener("DOMContentLoaded", loadTransfers);
})();
