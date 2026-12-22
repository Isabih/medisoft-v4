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
    pushAll: document.getElementById("pushAllReadyBtn"),
    pushReadyCount: document.getElementById("pushReadyCount"),
    pushAllStatus: document.getElementById("pushAllStatus"),
    tableBody: document.getElementById("transfersTableBody"),
    loading: document.getElementById("transfersLoading"),
    empty: document.getElementById("transfersEmpty"),
    pager: document.getElementById("transfersPager"),
    pageLabel: document.getElementById("tdPageLabel"),
    btnPrev: document.getElementById("btnTdPrev"),
    btnNext: document.getElementById("btnTdNext"),
    cards: {
      total: document.getElementById("cardTotal"),
      referral: document.getElementById("cardReferral"),
      normal: document.getElementById("cardNormal"),
      counter: document.getElementById("cardCounter"),
      completed: document.getElementById("cardCompleted"),
      pending: document.getElementById("cardPending"),
      cancelled: document.getElementById("cardCancelled"),
      rhieUploaded: document.getElementById("cardRhieUploaded"),
      avgUpload: document.getElementById("cardAvgUpload"),
      minMaxUpload: document.getElementById("cardMinMaxUpload"),
      rhiePending: document.getElementById("cardRhiePending"),
      rhieError: document.getElementById("cardRhieError"),
      rhieNotQueued: document.getElementById("cardRhieNotQueued"),
      missingId: document.getElementById("cardMissingId"),
      transport: document.getElementById("cardTransport"),
    },
    detailModal: document.getElementById("transferDetailModal"),
    detailBody: document.getElementById("transferDetailBody"),
    detailPreviewBtn: document.getElementById("detailPreviewBtn"),
    detailEditBtn: document.getElementById("detailEditBtn"),
    detailForceBtn: document.getElementById("detailForceBtn"),
    forceModal: document.getElementById("forceTransferModal"),
    forceBody: document.getElementById("forceTransferBody"),
    editModal: document.getElementById("transferEditModal"),
    editForm: document.getElementById("transferEditForm"),
    editAlert: document.getElementById("editFormAlert"),
    clinicalChecks: document.getElementById("editClinicalChecks"),
    editSaveBtn: document.getElementById("editSaveBtn"),
    previewModal: document.getElementById("transferPreviewModal"),
    previewMeta: document.getElementById("transferPreviewMeta"),
    previewForm: document.getElementById("transferPreviewForm"),
    previewPhotoWrap: document.getElementById("transferPreviewPhotoWrap"),
    previewPhoto: document.getElementById("transferPreviewPhoto"),
  };

  const RHIE_API = window.RHIE_UPLOAD_API || "../rhie-local/api/upload_manager_api.php";
  const FETCH_CITIZEN = window.FETCH_CITIZEN_URL || "../app/views/forms/fetch_citizen.php";
  const MOH_SEAL = window.MOH_SEAL_URL || "../rhie-local/assets/img/moh.png";
  let lastDetail = null;
  let clinicalCheckRequest = 0;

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
      if (key === "avgUpload") {
        el.textContent = summary.avg_upload_label || "—";
        return;
      }
      if (key === "minMaxUpload") {
        const min = summary.min_upload_label || "—";
        const max = summary.max_upload_label || "—";
        el.textContent = (summary.upload_duration_sample > 0) ? (min + " / " + max) : "—";
        return;
      }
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

  function setMissingCount(summary) {
    const missing = Number(summary?.missing_transfer_id || 0);
    if (els.missingCount) {
      els.missingCount.textContent = String(missing);
    }
    if (els.collectAll) {
      els.collectAll.disabled = missing === 0;
    }
  }

  function setPushReadyCount(summary) {
    // Estimate of transfers still to go to HIE in range (pending + error + not queued).
    const ready = Number(summary?.rhie_pending || 0)
      + Number(summary?.rhie_error || 0)
      + Number(summary?.rhie_not_queued || 0);
    if (els.pushReadyCount) {
      els.pushReadyCount.textContent = String(ready);
    }
  }

  function showPushStatus(type, message) {
    if (!els.pushAllStatus) return;
    els.pushAllStatus.className = "alert alert-" + type + " no-print py-2";
    els.pushAllStatus.textContent = message;
    els.pushAllStatus.classList.remove("d-none");
  }

  function showCollectStatus(type, message) {
    if (!els.collectAllStatus) return;
    els.collectAllStatus.className = "alert alert-" + type + " no-print py-2";
    els.collectAllStatus.textContent = message;
    els.collectAllStatus.classList.remove("d-none");
  }

  let page = 1;
  const PAGE_SIZE = 25;

  function renderPager(meta) {
    if (!els.pager) return;
    const total = Number(meta.total || 0);
    const pages = Math.max(1, Number(meta.pages || 1));
    page = Math.max(1, Math.min(pages, Number(meta.page || page)));
    els.pager.classList.toggle("d-none", total <= PAGE_SIZE);
    if (els.pageLabel) {
      els.pageLabel.textContent = "Page " + page + " / " + pages + " · " + total + " transfers";
    }
    if (els.btnPrev) els.btnPrev.disabled = page <= 1;
    if (els.btnNext) els.btnNext.disabled = page >= pages;
  }

  function renderRows(items) {
    if (!els.tableBody) return;
    els.tableBody.innerHTML = "";
    if (!items.length) {
      els.empty?.classList.remove("d-none");
      return;
    }
    els.empty?.classList.add("d-none");

    items.forEach((row, rowIdx) => {
      const tr = document.createElement("tr");
      const canCollect = !row.transfer_id;
      const actionClass = canCollect
        ? "btn btn-sm btn-outline-warning btn-view-detail"
        : "btn btn-sm btn-outline-primary btn-view-detail";
      const actionLabel = canCollect ? "Collect Transfer ID" : "Details";
      const encountId = row.ft_encount_id || row.et_encount_id || "";
      const previewBtn = encountId
        ? " <button type='button' class='btn btn-sm btn-outline-dark btn-preview-transfer' " +
          "data-encount='" + esc(encountId) + "' " +
          "data-nida='" + esc(row.nida || "") + "' " +
          "data-upid='" + esc(row.upid || "") + "'>" +
          "<i class='bi bi-eye'></i> Preview</button>"
        : "";
      const forceBtn = Number(row.referral_status) !== 3
        ? " <button type='button' class='btn btn-sm btn-outline-danger btn-force-transfer' " +
          "data-id='" + row.id + "' " +
          "data-patient='" + esc(row.patient_name || "") + "'>" +
          "<i class='bi bi-send-exclamation'></i> Force</button>"
        : "";
      tr.innerHTML =
        "<td class='text-muted'>" + ((page - 1) * PAGE_SIZE + rowIdx + 1) + "</td>" +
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
        "<td><span class='td-duration " + esc(row.upload_duration_state || "") + "'>" +
          esc(row.upload_duration_label || "—") + "</span></td>" +
        "<td>" + esc(row.destination_facility) + "</td>" +
        "<td>" + esc(row.caregiver_name) + "</td>" +
        "<td class='text-nowrap'><button type='button' class='" + actionClass + "' data-id='" +
          row.id + "'>" + actionLabel + "</button> " +
          "<button type='button' class='btn btn-sm btn-outline-info btn-edit-transfer' data-id='" +
          row.id + "'><i class='bi bi-pencil-square'></i> Edit</button>" +
          forceBtn +
          previewBtn + "</td>";
      els.tableBody.appendChild(tr);
    });

    document.querySelectorAll(".btn-view-detail").forEach((btn) => {
      btn.addEventListener("click", () => openDetail(btn.dataset.id));
    });
    document.querySelectorAll(".btn-edit-transfer").forEach((btn) => {
      btn.addEventListener("click", () => openTransferEditor(btn.dataset.id));
    });
    document.querySelectorAll(".btn-force-transfer").forEach((btn) => {
      btn.addEventListener("click", () => forceTransfer(btn.dataset.id, btn.dataset.patient || ""));
    });
    document.querySelectorAll(".btn-preview-transfer").forEach((btn) => {
      btn.addEventListener("click", () => {
        openTransferPreview(btn.dataset.encount, btn.dataset.nida || "", btn.dataset.upid || "");
      });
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
    els.detailPreviewBtn?.classList.add("d-none");
    els.detailEditBtn?.classList.add("d-none");
    els.detailForceBtn?.classList.add("d-none");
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
        lastDetail = d;
        const fb = d.feedback || {};
        const showCollectBtn = !d.transfer_id || !d.qr_code;
        const encountId = d.ft_encount_id || d.et_encount_id || "";
        if (els.detailPreviewBtn) {
          if (encountId) {
            els.detailPreviewBtn.classList.remove("d-none");
            els.detailPreviewBtn.dataset.encount = encountId;
            els.detailPreviewBtn.dataset.nida = d.nida || "";
            els.detailPreviewBtn.dataset.upid = d.upid || "";
          } else {
            els.detailPreviewBtn.classList.add("d-none");
          }
        }
        if (els.detailEditBtn) {
          els.detailEditBtn.classList.remove("d-none");
          els.detailEditBtn.dataset.id = String(d.id || "");
        }
        if (els.detailForceBtn) {
          if (Number(d.referral_status) !== 3) {
            els.detailForceBtn.classList.remove("d-none");
            els.detailForceBtn.dataset.id = String(d.id || "");
            els.detailForceBtn.dataset.patient = String(d.patient_name || "");
          } else {
            els.detailForceBtn.classList.add("d-none");
          }
        }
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
          detailItem("RHIE Status", d.rhie_status_label) +
          detailItem("Time to HIE", d.upload_duration_label) +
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

  function setEditAlert(type, message) {
    if (!els.editAlert) return;
    if (!message) {
      els.editAlert.className = "alert d-none py-2";
      els.editAlert.textContent = "";
      return;
    }
    els.editAlert.className = "alert alert-" + type + " py-2";
    els.editAlert.textContent = message;
  }

  function fillSelect(el, rows, selectedId, mapFn, placeholder) {
    if (!el) return;
    const list = Array.isArray(rows) ? rows : [];
    el.innerHTML =
      '<option value="">' + esc(placeholder || "Select") + "</option>" +
      list.map((row) => {
        const mapped = mapFn(row);
        const selected = String(selectedId || "") === String(mapped.value) ? " selected" : "";
        return '<option value="' + esc(mapped.value) + '"' + selected + ">" +
          esc(mapped.label) + "</option>";
      }).join("");
  }

  function insuranceOptionLabel(opt) {
    const name = String(opt.insurance || "");
    const category = Number(opt.categorie || 0);
    const percentage = Number(opt.percentage || 0);
    if (name.toUpperCase() === "MUSA" && category > 0) {
      return name + " — category " + category;
    }
    return name + " — " + percentage + "%";
  }

  function setEditValue(id, value) {
    const el = document.getElementById(id);
    if (!el) return;
    const next = value == null ? "" : String(value);
    if (el.tagName === "SELECT" && next !== "") {
      const exists = Array.from(el.options).some((option) => option.value === next);
      if (!exists) {
        const option = document.createElement("option");
        option.value = next;
        option.textContent = next + " (current)";
        el.appendChild(option);
      }
    }
    el.value = next;
  }

  function getEditValue(id) {
    return document.getElementById(id)?.value || "";
  }

  function setClinicalChecks(checks, date) {
    if (!els.clinicalChecks) return;
    const available =
      checks &&
      typeof checks.complaint === "boolean" &&
      typeof checks.diagnostic === "boolean" &&
      typeof checks.vital_signs === "boolean";
    if (!available) {
      els.clinicalChecks.className = "alert alert-danger py-2";
      els.clinicalChecks.textContent = "Could not verify same-day clinical records.";
      return;
    }

    const entries = [
      ["Complaint", checks.complaint],
      ["Diagnosis", checks.diagnostic],
      ["Vital signs", checks.vital_signs],
    ];
    const allPresent = entries.every((entry) => entry[1]);
    els.clinicalChecks.className = "alert alert-" + (allPresent ? "success" : "warning") + " py-2";
    els.clinicalChecks.textContent =
      "Clinical records for " + (date || "this visit") + ": " +
      entries.map((entry) => entry[0] + ": " + (entry[1] ? "Yes" : "No")).join(" · ");
  }

  function refreshClinicalChecks(referralId, date) {
    const requestId = ++clinicalCheckRequest;
    if (!els.clinicalChecks) return;
    if (!referralId || !date) {
      setClinicalChecks(null, "");
      return;
    }
    els.clinicalChecks.className = "alert alert-secondary py-2";
    els.clinicalChecks.textContent = "Checking same-day clinical records…";
    const params = new URLSearchParams({
      referral_id: referralId,
      clinical_date: date,
      clinical_only: "1",
    });
    fetch(BASE + "get_transfer_edit.php?" + params.toString())
      .then((response) => response.json())
      .then((response) => {
        if (requestId !== clinicalCheckRequest) return;
        if (response.status !== "success" || !response.data) {
          setClinicalChecks(null, date);
          return;
        }
        setClinicalChecks(response.data.clinical_checks, response.data.clinical_date || date);
      })
      .catch(() => {
        if (requestId === clinicalCheckRequest) setClinicalChecks(null, date);
      });
  }

  function openTransferEditor(referralId) {
    if (!els.editModal || !els.editForm || !referralId) return;
    const clinicalRequestAtOpen = ++clinicalCheckRequest;
    setEditAlert("", "");
    els.editForm.reset();
    if (els.clinicalChecks) {
      els.clinicalChecks.className = "alert alert-secondary py-2";
      els.clinicalChecks.textContent = "Checking same-day clinical records…";
    }
    setEditValue("editReferralId", referralId);
    const resync = document.getElementById("editResync");
    if (resync) resync.checked = true;
    if (els.editSaveBtn) {
      els.editSaveBtn.disabled = true;
      els.editSaveBtn.innerHTML =
        '<span class="spinner-border spinner-border-sm me-1"></span>Loading…';
    }
    bootstrap.Modal.getOrCreateInstance(els.editModal).show();

    fetch(BASE + "get_transfer_edit.php?referral_id=" + encodeURIComponent(referralId))
      .then((response) => response.json())
      .then((response) => {
        if (els.editSaveBtn) {
          els.editSaveBtn.disabled = false;
          els.editSaveBtn.innerHTML = '<i class="bi bi-save me-1"></i>Save transfer';
        }
        if (response.status !== "success" || !response.data) {
          setEditAlert("danger", response.message || "Could not load transfer");
          if (clinicalRequestAtOpen === clinicalCheckRequest) setClinicalChecks(null, "");
          return;
        }
        const data = response.data;
        const lookups = data.lookups || {};
        if (clinicalRequestAtOpen === clinicalCheckRequest) {
          setClinicalChecks(data.clinical_checks, data.clinical_date || data.visit_date || "");
        }
        setEditValue("editReferralId", data.referral_id || "");
        setEditValue("editPatientName", data.patient_name || "");
        setEditValue("editUpid", data.upid || "");
        setEditValue("editTransferId", data.transfer_id || "");
        setEditValue("editReferralType", data.referral_type || "");
        setEditValue("editRhieType", data.rhie_transfer_type || "2");
        setEditValue("editReferralDate", data.referral_date || "");
        setEditValue("editReferralStatus", data.referral_status || "");
        setEditValue("editParentReferralId", data.parent_referral_id || "");
        setEditValue("editServiceType", data.service_type || "");
        setEditValue("editReceivingService", data.receiving_service || "");
        setEditValue("editClinicianName", data.receiving_clinician_name || "");
        setEditValue("editClinicianContact", data.receiving_clinician_contact || "");
        setEditValue("editClinicianTitle", data.receiving_clinician_title || "");
        setEditValue("editCaregiverContact", data.caregiver_contact || "");
        setEditValue("editTransportType", data.transport_type || "");
        setEditValue("editAmbulanceSource", data.ambulance_source || "");
        setEditValue("editPrivateProvider", data.private_provider_name || "");
        setEditValue("editProviderPhone", data.provider_phone || "");
        setEditValue("editAmbulanceId", data.ambulance_id || "");
        setEditValue("editVehicleReg", data.vehicle_registration || "");
        setEditValue("editCallTime", data.ambulance_call_time || "");
        setEditValue("editDepartureTime", data.departure_time || "");
        setEditValue("editTransportComments", data.transport_comments || "");
        setEditValue("editInsuranceCode", data.insurance_code || "");
        setEditValue("editNida", data.nida || "");
        setEditValue("editPhone", data.phone || "");
        setEditValue("editNumAffiliation", data.num_affiliation || "");
        setEditValue("editChef", data.chef || "");
        setEditValue("editFamille", data.famille || "");
        setEditValue("editSerie", data.serie || "");
        setEditValue("editAdherent", data.adherent || "");
        setEditValue("editDepartment", data.department_aff || "");
        const transportRequired = document.getElementById("editTransportRequired");
        if (transportRequired) {
          transportRequired.checked = Number(data.transport_required || 0) === 1;
        }

        fillSelect(
          document.getElementById("editReasonId"),
          lookups.reasons,
          data.referral_reason_id,
          (row) => ({ value: row.id, label: row.name }),
          "Select reason"
        );
        fillSelect(
          document.getElementById("editFacilityId"),
          lookups.facilities,
          data.receiving_facility_id,
          (row) => ({
            value: row.id,
            label: row.name + (row.ref_fosaid ? " (" + row.ref_fosaid + ")" : ""),
          }),
          "Select facility"
        );
        fillSelect(
          document.getElementById("editProviderFacilityId"),
          lookups.facilities,
          data.provider_facility_id,
          (row) => ({
            value: row.id,
            label: row.name + (row.ref_fosaid ? " (" + row.ref_fosaid + ")" : ""),
          }),
          "Select facility"
        );
        const caregiverSelect = document.getElementById("editCaregiverId");
        const clinicianContacts = {};
        (lookups.clinicians || []).forEach((row) => {
          clinicianContacts[String(row.id)] = row.contact || "";
        });
        if (caregiverSelect) caregiverSelect._clinicianContacts = clinicianContacts;
        fillSelect(
          caregiverSelect,
          lookups.clinicians,
          data.caregiver_id,
          (row) => ({
            value: row.id,
            label: (row.fullname || "") + (row.post ? " — " + row.post : ""),
          }),
          "Select provider"
        );
        fillSelect(
          document.getElementById("editInsurancePatientId"),
          lookups.insurance_options,
          data.insurance_patient_id,
          (row) => ({ value: row.id, label: insuranceOptionLabel(row) }),
          "Select insurance"
        );
      })
      .catch(() => {
        if (els.editSaveBtn) {
          els.editSaveBtn.disabled = false;
          els.editSaveBtn.innerHTML = '<i class="bi bi-save me-1"></i>Save transfer';
        }
        setEditAlert("danger", "Network error while loading transfer");
        if (clinicalRequestAtOpen === clinicalCheckRequest) setClinicalChecks(null, "");
      });
  }

  function saveTransferEdit(event) {
    event.preventDefault();
    if (!els.editForm) return;
    const referralId = getEditValue("editReferralId");
    if (!referralId) {
      setEditAlert("danger", "Missing referral id");
      return;
    }

    const payload = {
      referral_id: Number(referralId),
      referral_type: getEditValue("editReferralType"),
      rhie_transfer_type: getEditValue("editRhieType"),
      referral_date: getEditValue("editReferralDate"),
      referral_status: getEditValue("editReferralStatus"),
      referral_reason_id: getEditValue("editReasonId"),
      receiving_facility_id: getEditValue("editFacilityId"),
      parent_referral_id: getEditValue("editParentReferralId"),
      service_type: getEditValue("editServiceType"),
      receiving_service: getEditValue("editReceivingService"),
      receiving_clinician_name: getEditValue("editClinicianName"),
      receiving_clinician_contact: getEditValue("editClinicianContact"),
      receiving_clinician_title: getEditValue("editClinicianTitle"),
      caregiver_id: getEditValue("editCaregiverId"),
      caregiver_contact: getEditValue("editCaregiverContact"),
      transport_type: getEditValue("editTransportType"),
      ambulance_source: getEditValue("editAmbulanceSource"),
      provider_facility_id: getEditValue("editProviderFacilityId"),
      private_provider_name: getEditValue("editPrivateProvider"),
      provider_phone: getEditValue("editProviderPhone"),
      transport_required: document.getElementById("editTransportRequired")?.checked ? 1 : 0,
      ambulance_id: getEditValue("editAmbulanceId"),
      vehicle_registration: getEditValue("editVehicleReg"),
      ambulance_call_time: getEditValue("editCallTime"),
      departure_time: getEditValue("editDepartureTime"),
      transport_comments: getEditValue("editTransportComments"),
      insurance_patient_id: getEditValue("editInsurancePatientId"),
      insurance_code: getEditValue("editInsuranceCode"),
      nida: getEditValue("editNida"),
      phone: getEditValue("editPhone"),
      num_affiliation: getEditValue("editNumAffiliation"),
      chef: getEditValue("editChef"),
      famille: getEditValue("editFamille"),
      serie: getEditValue("editSerie"),
      adherent: getEditValue("editAdherent"),
      department_aff: getEditValue("editDepartment"),
      resync: document.getElementById("editResync")?.checked ? 1 : 0,
    };

    if (els.editSaveBtn) {
      els.editSaveBtn.disabled = true;
      els.editSaveBtn.innerHTML =
        '<span class="spinner-border spinner-border-sm me-1"></span>Saving…';
    }
    setEditAlert("info", "Saving transfer…");

    fetch(BASE + "update_transfer_edit.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    })
      .then((response) => response.json())
      .then((response) => {
        if (els.editSaveBtn) {
          els.editSaveBtn.disabled = false;
          els.editSaveBtn.innerHTML = '<i class="bi bi-save me-1"></i>Save transfer';
        }
        if (response.status !== "success") {
          setEditAlert("danger", response.message || "Save failed");
          return;
        }
        const sync = response.data?.resync || {};
        let message = "Transfer saved.";
        if (sync.attempted) {
          message += sync.success
            ? " Resent to HIE."
            : " Marked for resync" + (sync.message ? ": " + sync.message : ".");
        } else if (sync.message) {
          message += " " + sync.message;
        }
        setEditAlert(sync.attempted && !sync.success ? "warning" : "success", message);
        loadTransfers(false);
        window.setTimeout(() => {
          bootstrap.Modal.getInstance(els.editModal)?.hide();
          if (lastDetail && String(lastDetail.id) === String(referralId)) {
            openDetail(referralId);
          }
        }, 900);
      })
      .catch(() => {
        if (els.editSaveBtn) {
          els.editSaveBtn.disabled = false;
          els.editSaveBtn.innerHTML = '<i class="bi bi-save me-1"></i>Save transfer';
        }
        setEditAlert("danger", "Network error while saving transfer");
      });
  }

  let loadSeq = 0;
  function loadTransfers(resetPage, silent) {
    if (resetPage) page = 1;
    const params = new URLSearchParams({
      from: els.from?.value || "",
      to: els.to?.value || "",
      limit: String(PAGE_SIZE),
      page: String(page),
    });
    if (els.type?.value) params.set("type", els.type.value);
    if (els.status?.value) params.set("status", els.status.value);
    if (els.rhieStatus?.value) params.set("rhie_status", els.rhieStatus.value);
    if (els.upid?.value.trim()) params.set("upid", els.upid.value.trim());

    if (!silent) els.loading?.classList.remove("d-none");   // the 1-minute background refresh redraws quietly, no spinner
    const mySeq = ++loadSeq;   // typing searches fast: only the newest answer may draw
    fetch(BASE + "list_transfers.php?" + params.toString())
      .then((r) => r.json())
      .then((res) => {
        if (mySeq !== loadSeq) return;
        if (res.status === "success") {
          setCards(res.summary || {});
          setMissingCount(res.summary || {});
          setPushReadyCount(res.summary || {});
          renderRows(res.items || []);
          renderPager(res);
          markRefreshed();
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
        loadTransfers(true);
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

  /* ========== Force single transfer to HIE (with exact error details) ========== */
  async function forceTransfer(referralId, patientLabel) {
    if (!referralId) return;

    const modal = els.forceModal ? bootstrap.Modal.getOrCreateInstance(els.forceModal) : null;
    if (els.forceBody) {
      els.forceBody.innerHTML =
        '<div class="text-center py-4">' +
          '<div class="spinner-border text-danger mb-2" role="status"></div>' +
          '<div>Forcing transfer #' + esc(referralId) +
            (patientLabel ? " (" + esc(patientLabel) + ")" : "") +
            " to HIE…</div>" +
        "</div>";
    }
    modal?.show();

    try {
      const form = new URLSearchParams();
      form.set("referral_id", String(referralId));

      const response = await fetch(BASE + "force_transfer.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: form.toString(),
      });
      const rawText = await response.text();
      let payload;
      try {
        payload = JSON.parse(rawText);
      } catch (parseErr) {
        throw new Error(
          "Server returned a non-JSON response (HTTP " + response.status + "): " +
            rawText.slice(0, 1500)
        );
      }

      if (payload.status !== "success" || !payload.data) {
        throw new Error(payload.message || "Force transfer request failed.");
      }

      const d = payload.data;
      const parts = [];

      // Header summary
      parts.push(
        '<div class="mb-3 small text-muted">' +
          '<strong>Patient:</strong> ' + esc(d.patient_name || "—") +
          ' &nbsp;|&nbsp; <strong>UPID:</strong> ' + esc(d.upid || "—") +
          ' &nbsp;|&nbsp; <strong>Transfer ID:</strong> ' + esc(d.transfer_id || "—") +
        '</div>'
      );

      if (d.success) {
        parts.push(
          '<div class="alert alert-success">' +
            '<i class="bi bi-check-circle me-1"></i><strong>Transfer sent to HIE.</strong> ' +
            esc(d.message || "") +
            (d.http_status ? ' <span class="badge text-bg-success ms-1">HTTP ' + esc(d.http_status) + "</span>" : "") +
          "</div>"
        );
      } else {
        parts.push(
          '<div class="alert alert-danger">' +
            '<i class="bi bi-x-octagon me-1"></i><strong>Transfer failed</strong>' +
            (d.stage ? ' at stage <code>' + esc(d.stage) + "</code>" : "") +
            (d.http_status ? ' <span class="badge text-bg-danger ms-1">HTTP ' + esc(d.http_status) + "</span>" : "") +
            '<div class="mt-2">' + esc(d.message || "Unknown error") + "</div>" +
          "</div>"
        );
      }

      // Exact errors list
      if (Array.isArray(d.errors) && d.errors.length) {
        parts.push(
          '<div class="mb-3">' +
            '<div class="fw-semibold text-danger mb-1">Exact problem(s):</div>' +
            '<ul class="mb-0 text-danger">' +
              d.errors.map((e) => "<li>" + esc(e) + "</li>").join("") +
            "</ul>" +
          "</div>"
        );
      }

      // Transport / cURL error
      if (d.curl_error) {
        parts.push(
          '<div class="alert alert-danger py-2"><strong>Network / cURL error:</strong> ' +
            esc(d.curl_error) +
          "</div>"
        );
      }

      // FHIR OperationOutcome issues
      const oo = d.operation_outcome;
      if (!d.success && oo && (oo.summary || (Array.isArray(oo.issues) && oo.issues.length))) {
        const issuesHtml = Array.isArray(oo.issues) && oo.issues.length
          ? '<ul class="mb-0 mt-1">' + oo.issues.map((iss) =>
              "<li><strong>" + esc(iss.severity || "error") +
              (iss.code ? " (" + esc(iss.code) + ")" : "") + ":</strong> " +
              esc(iss.diagnostics || iss.details || "") + "</li>"
            ).join("") + "</ul>"
          : "";
        parts.push(
          '<div class="alert alert-warning py-2">' +
            '<strong>HIE OperationOutcome:</strong> ' + esc(oo.summary || "") +
            issuesHtml +
          "</div>"
        );
      }

      // Warnings (e.g. patient registry pending)
      if (Array.isArray(d.warnings) && d.warnings.length) {
        parts.push(
          '<div class="alert alert-warning py-2">' +
            '<strong>Notes:</strong>' +
            '<ul class="mb-0 mt-1">' +
              d.warnings.map((w) => "<li>" + esc(w) + "</li>").join("") +
            "</ul>" +
          "</div>"
        );
      }

      // Patient registration result
      if (d.patient_registration && d.patient_registration.attempted) {
        const pr = d.patient_registration;
        const prOk = !!pr.success;
        parts.push(
          '<div class="alert alert-' + (prOk ? "info" : "warning") + ' py-2">' +
            '<strong>Client Registry:</strong> ' +
            (prOk
              ? "Patient confirmed on HIE (status → 2)."
              : "Pending — " + esc((pr.errors && pr.errors[0]) || pr.reason || "will retry automatically")) +
          "</div>"
        );
      }

      // Step-by-step trace
      if (Array.isArray(d.steps) && d.steps.length) {
        parts.push(
          '<details class="mt-2"' + (d.success ? "" : " open") + '>' +
            '<summary class="small fw-semibold text-secondary">Pipeline steps (' + d.steps.length + ")</summary>" +
            '<table class="table table-sm table-bordered mt-2 mb-0 small">' +
              '<thead><tr><th>Step</th><th>Result</th><th>Detail</th></tr></thead>' +
              "<tbody>" +
                d.steps.map((s) => {
                  const badge = s.ok === true
                    ? '<span class="badge text-bg-success">OK</span>'
                    : (s.ok === false
                      ? '<span class="badge text-bg-danger">FAIL</span>'
                      : '<span class="badge text-bg-secondary">INFO</span>');
                  return "<tr><td><code>" + esc(s.step) + "</code></td><td>" + badge + "</td><td>" + esc(s.note || "—") + "</td></tr>";
                }).join("") +
              "</tbody>" +
            "</table>" +
          "</details>"
        );
      }

      if (els.forceBody) {
        els.forceBody.innerHTML = parts.join("");
      }
    } catch (e) {
      if (els.forceBody) {
        els.forceBody.innerHTML =
          '<div class="alert alert-danger"><strong>Force transfer error:</strong> ' +
            esc(e.message || "Network or server error") +
          "</div>";
      }
    } finally {
      loadTransfers(true);
    }
  }

  /* ========== Push all ready transfers (bulk send to HIE) ========== */
  async function pushAllReady() {
    const from = els.from?.value || "";
    const to = els.to?.value || "";
    if (!from || !to) {
      showPushStatus("danger", "Select a From and To date first.");
      return;
    }

    if (!confirm("Push every ready transfer in this date range to HIE now? "
      + "Each transfer is sent first, then its patient is registered. "
      + "Transfers missing data (UPID, diagnosis, vitals, visit...) will be skipped and reported.")) {
      return;
    }

    if (els.pushAll) {
      els.pushAll.disabled = true;
    }

    const totals = { uploaded: 0, already: 0, skipped: 0, failed: 0 };
    const problems = [];
    const attemptedBlocked = new Set();
    let cycles = 0;

    try {
      // Small chunks: each request finishes quickly, progress stays visible,
      // and one slow HIE response cannot stall the whole range.
      while (cycles < 40) {
        cycles += 1;
        showPushStatus(
          "info",
          "Pushing transfers to HIE… uploaded " + totals.uploaded
            + ", skipped " + totals.skipped + ", failed " + totals.failed
        );

        const form = new URLSearchParams();
        form.set("from", from);
        form.set("to", to);
        form.set("limit", "10");
        if (attemptedBlocked.size) {
          form.set("exclude", Array.from(attemptedBlocked).join(","));
        }

        const response = await fetch(BASE + "push_all_transfers.php", {
          method: "POST",
          headers: { "Content-Type": "application/x-www-form-urlencoded" },
          body: form.toString(),
        });
        const payload = await response.json();
        if (payload.status !== "success") {
          throw new Error(payload.message || "Push failed.");
        }

        const d = payload.data || {};
        totals.uploaded += Number(d.uploaded || 0);
        totals.already += Number(d.already_on_hie || 0);
        totals.skipped += Number(d.skipped || 0);
        totals.failed += Number(d.failed || 0);

        (d.results || []).forEach((r) => {
          if (!r.success) {
            // Exclude blocked rows from later chunks of this run so the push
            // moves on to other transfers instead of retrying the same ones.
            if (r.referral_id) {
              attemptedBlocked.add(r.referral_id);
            }
            if (r.message) {
              problems.push((r.patient_name || r.upid || ("Ref #" + r.referral_id)) + " — " + r.message);
            }
          }
        });

        if (Number(d.attempted || 0) === 0) {
          break;
        }
      }

      const type = totals.failed > 0 ? "warning" : "success";
      let message = "Done — uploaded " + totals.uploaded
        + (totals.already ? ", already on HIE " + totals.already : "")
        + ", skipped " + totals.skipped
        + ", failed " + totals.failed + ".";
      if (problems.length) {
        message += " Not sent: " + problems.slice(0, 5).join(" | ");
        if (problems.length > 5) {
          message += " | …and " + (problems.length - 5) + " more (see RHIE status).";
        }
      }
      showPushStatus(type, message);
    } catch (e) {
      showPushStatus(
        "danger",
        "Push stopped: " + (e.message || "network error")
          + " Uploaded so far: " + totals.uploaded
          + ", skipped " + totals.skipped + ", failed " + totals.failed + "."
      );
    } finally {
      if (els.pushAll) {
        els.pushAll.disabled = false;
      }
      loadTransfers(true);
    }
  }

  /* ========== MoH transfer form preview (Upload Manager style) ========== */
  function mark(on) {
    return on
      ? '<span class="xfer-radio on" aria-checked="true">●</span>'
      : '<span class="xfer-radio" aria-checked="false">○</span>';
  }

  function line(v, cls) {
    const t = String(v ?? "").trim();
    return '<span class="xfer-line' + (cls ? " " + cls : "") + '">' + esc(t || "\u00a0") + "</span>";
  }

  function fullLine(v) {
    const t = String(v ?? "").trim();
    return '<div class="xfer-full">' + esc(t || "\u00a0") + "</div>";
  }

  function providerLabel(form) {
    const name = String(form.provider_name || "").trim();
    const lic = String(form.provider_license || "").trim();
    if (!lic) return name;
    if (name.includes(lic)) return name;
    return name + "(" + lic + ")";
  }

  function transportRadios(form) {
    const code = String(form.transport_code || "").toUpperCase();
    const label = String(form.transport_type || "").toLowerCase();
    const isAmb = code === "AMBULANCE" || label.includes("ambulance");
    const isNa = code === "NA" || code === "NONE" || label === "na" || label === "n/a";
    const isOther = !isAmb && !isNa && (code !== "" || label !== "");
    const otherText = isOther ? form.transport_type || "Other" : "";
    return (
      mark(isAmb) + " Ambulance " +
      mark(isOther) + " Other (specify): " + line(otherText, "sm") + " " +
      mark(isNa) + " NA"
    );
  }

  function insuranceRadios(form) {
    const code = String(form.insurance_code || "").toUpperCase();
    const label = String(form.insurance || "").toUpperCase();
    const hit = (keys) => keys.some((k) => code === k || label === k || label.includes(k));
    const isCbhi = hit(["CBHI"]);
    const isRssb = hit(["RSSB"]);
    const isMmi = hit(["MMI"]);
    const isNone = hit(["NONE", "NA", "N/A"]);
    const isOther = !isCbhi && !isRssb && !isMmi && !isNone && (code !== "" || label !== "");
    const otherText = isOther ? form.insurance || "" : "";
    return (
      mark(isCbhi) + " CBHI " +
      mark(isRssb) + " RSSB " +
      mark(isMmi) + " MMI " +
      mark(isOther) + " Other (Specify): " + line(otherText, "sm") + " " +
      mark(isNone) + " None"
    );
  }

  function qrBlock(form) {
    const payload = String(form.qr_code || form.transfer_id || "").trim();
    if (!payload) return "";
    const src =
      "https://api.qrserver.com/v1/create-qr-code/?size=120x120&margin=4&data=" +
      encodeURIComponent(payload);
    return (
      '<div class="xfer-qr">' +
      '<img src="' + esc(src) + '" alt="Transfer QR" width="110" height="110" ' +
      "onerror=\"this.style.display='none';this.nextElementSibling.hidden=false;\">" +
      '<div class="xfer-qr-fallback" hidden>' + esc(form.transfer_id || payload.slice(0, 40)) + "</div>" +
      "</div>"
    );
  }

  function renderTransferForm(f) {
    const form = f || {};
    const patientPhone = form.patient_phone || form.caregiver_phone || "";
    return (
      '<div class="xfer-header">' +
        '<div class="xfer-brand">' +
          '<img class="xfer-seal" src="' + esc(MOH_SEAL) + '" alt="Republic of Rwanda">' +
          "<div>" +
            '<div class="xfer-brand-title">REPUBLIC OF RWANDA</div>' +
            '<div class="xfer-brand-sub">MINISTRY OF HEALTH</div>' +
          "</div>" +
        "</div>" +
        '<div class="xfer-box">' +
          "<div><span class=\"xfer-k\">Province:</span> " + line(form.province) + "</div>" +
          "<div><span class=\"xfer-k\">District:</span> " + line(form.district) + "</div>" +
          "<div><span class=\"xfer-k\">Name of Hospital:</span> " + line(form.hospital, "fill") + "</div>" +
          "<div><span class=\"xfer-k\">Name of Referring Facility:</span> " + line(form.referring_facility, "fill") + "</div>" +
          "<div><span class=\"xfer-k\">Referring Unit:</span> " + line(form.referring_unit, "fill") + "</div>" +
          "<div><span class=\"xfer-k\">Receiving Clinician/Phone:</span> " + line(form.receiving_clinician_line, "fill") + "</div>" +
        "</div>" +
      "</div>" +
      '<div class="xfer-title">EXTERNAL TRANSFER FORM</div>' +
      '<div class="xfer-row">' +
        '<span class="xfer-k">Client Name:</span> ' + line(form.client_name, "md") +
        '<span class="xfer-k">Serial number in register/EMR ID:</span> ' + line(form.upid, "md") +
        '<span class="xfer-k">Telephone:</span> ' + line(patientPhone, "sm") +
      "</div>" +
      '<div class="xfer-row">' +
        '<span class="xfer-k">Age(DOB):</span> ' + line(form.age_dob, "sm") +
        '<span class="xfer-k">Sex:</span> ' + line(form.sex, "xs") +
        '<span class="xfer-k">Name of caregiver:</span> ' + line(form.caregiver_name, "md") +
        '<span class="xfer-k">Telephone:</span> ' + line(form.caregiver_phone, "sm") +
      "</div>" +
      '<div class="xfer-row">' +
        '<span class="xfer-k">District:</span> ' + line(form.patient_district, "sm") +
        '<span class="xfer-k">Sector:</span> ' + line(form.patient_sector, "sm") +
        '<span class="xfer-k">Cell:</span> ' + line(form.patient_cell, "sm") +
        '<span class="xfer-k">Village:</span> ' + line(form.patient_village, "sm") +
      "</div>" +
      '<div class="xfer-row">' +
        '<span class="xfer-k">Date and time of Admission:</span> ' + line(form.admission_datetime, "md") +
        '<span class="xfer-k">Date and Time of decision to transfer:</span> ' + line(form.decision_datetime, "md") +
      "</div>" +
      '<div class="xfer-row">' +
        '<span class="xfer-k">Receiving Facility:</span> ' + line(form.receiving_facility, "md") +
        '<span class="xfer-k">Receiving Service:</span> ' + line(form.receiving_service, "sm") +
        '<span class="xfer-k">Calling Time:</span> ' + line(form.calling_time, "sm") +
      "</div>" +
      '<div class="xfer-row">' +
        '<span class="xfer-k">Staff contacted at receiving facility:</span> ' + line(form.staff_contacted, "md") +
        '<span class="xfer-k">Phone:</span> ' + line(form.staff_phone, "sm") +
      "</div>" +
      '<div class="xfer-row">' +
        '<span class="xfer-k">Type of transfer:</span> ' +
        mark(form.is_emergency) + " Emergency " +
        mark(form.is_non_emergency) + " Not- Emergency " +
        mark(form.is_follow_up) + " Follow up" +
      "</div>" +
      '<div class="xfer-row">' +
        '<span class="xfer-k">If emergency:</span> ' +
        '<span class="xfer-k">Time ambulance called:</span> ' + line(form.ambulance_call_time, "sm") +
        '<span class="xfer-k">Time of departure:</span> ' + line(form.departure_time, "sm") +
      "</div>" +
      '<div class="xfer-row xfer-stack"><span class="xfer-k">Reason for Transfer:</span>' + fullLine(form.reason) + "</div>" +
      '<div class="xfer-section-title">Significant Findings</div>' +
      '<div class="xfer-row xfer-stack"><span class="xfer-k">Clinical Presentation:</span>' + fullLine(form.clinical_presentation) + "</div>" +
      '<div class="xfer-row xfer-stack"><span class="xfer-k">Vital Signs:</span>' + fullLine(form.vital_signs) + "</div>" +
      '<div class="xfer-row xfer-stack"><span class="xfer-k">Laboratory:</span>' + fullLine(form.lab_results) + "</div>" +
      '<div class="xfer-row xfer-stack"><span class="xfer-k">Others:</span>' + fullLine(form.others) + "</div>" +
      '<div class="xfer-row xfer-stack"><span class="xfer-k">Diagnosis:</span>' + fullLine(form.diagnosis) + "</div>" +
      '<div class="xfer-row xfer-stack"><span class="xfer-k">Procedures and Treatments:</span>' + fullLine(form.procedures_treatments) + "</div>" +
      '<div class="xfer-row"><span class="xfer-k">Type of Transportation:</span> ' + transportRadios(form) + "</div>" +
      '<div class="xfer-row"><span class="xfer-k">Health insurance:</span> ' + insuranceRadios(form) + "</div>" +
      '<div class="xfer-footer"><div class="xfer-provider">' +
        '<div class="xfer-row">' +
          '<span class="xfer-k">Referring Provider:</span> ' + line(providerLabel(form), "md") +
          '<span class="xfer-k">Qualification:</span> ' + line(form.provider_qualification, "sm") +
        "</div>" +
        '<div class="xfer-row">' +
          '<span class="xfer-k">Date:</span> ' + line(form.provider_date, "sm") +
          '<span class="xfer-k">Time:</span> ' + line(form.provider_time, "xs") +
          '<span class="xfer-k">Phone:</span> ' + line(form.provider_phone, "sm") +
        "</div>" +
      "</div>" + qrBlock(form) + "</div>"
    );
  }

  function clearPreviewPhoto() {
    if (els.previewPhoto) els.previewPhoto.removeAttribute("src");
    els.previewPhotoWrap?.classList.add("d-none");
  }

  function showPreviewPhoto(raw) {
    const photo = String(raw || "").trim();
    if (!photo || !els.previewPhoto || !els.previewPhotoWrap) {
      clearPreviewPhoto();
      return;
    }
    els.previewPhoto.src = photo.startsWith("data:") ? photo : "data:image/jpeg;base64," + photo;
    els.previewPhotoWrap.classList.remove("d-none");
  }

  function loadCitizenPhoto(nida, upid) {
    clearPreviewPhoto();
    const nid = String(nida || "").trim();
    const upi = String(upid || "").trim();
    let documentType = "";
    let documentNumber = "";
    if (nid.length === 16) {
      documentType = "NID";
      documentNumber = nid;
    } else if (upi) {
      documentType = "UPI";
      documentNumber = upi;
    } else {
      return;
    }

    fetch(FETCH_CITIZEN, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ documentType, documentNumber }),
    })
      .then((r) => r.json())
      .then((json) => {
        if (json.status !== "ok") return;
        let photo = typeof json.photo === "string" ? json.photo : "";
        if (!photo && json.data) {
          if (typeof json.data.photo === "string") {
            photo = json.data.photo;
          } else if (json.data.photo?.[0]?.data) {
            photo = json.data.photo[0].data;
          }
        }
        showPreviewPhoto(photo);
      })
      .catch(() => clearPreviewPhoto());
  }

  function openTransferPreview(encountId, nida, upid) {
    if (!encountId || !els.previewForm) return;
    if (els.previewMeta) els.previewMeta.textContent = "Building MoH form…";
    els.previewForm.innerHTML =
      '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';
    clearPreviewPhoto();
    const modal = bootstrap.Modal.getOrCreateInstance(els.previewModal);
    modal.show();

    fetch(
      RHIE_API +
        "?action=preview&encount_id=" +
        encodeURIComponent(encountId)
    )
      .then((r) => r.json())
      .then((res) => {
        if (!res.ok || !res.data) {
          els.previewForm.innerHTML =
            '<div class="alert alert-danger">' + esc(res.error || "Preview failed") + "</div>";
          if (els.previewMeta) els.previewMeta.textContent = "";
          return;
        }
        const data = res.data;
        const form = data.form_view || {};
        const warn = Array.isArray(data.warnings) ? data.warnings : [];
        const errs = Array.isArray(data.errors) ? data.errors : [];
        if (els.previewMeta) {
          els.previewMeta.innerHTML =
            "Stage: <strong>" + esc(data.stage || "—") + "</strong>" +
            " · Patient: <strong>" + esc(form.client_name || "—") + "</strong>" +
            (warn.length ? ' · <span class="text-warning">' + esc(warn.join("; ")) + "</span>" : "") +
            (errs.length ? ' · <span class="text-danger">' + esc(errs.join("; ")) + "</span>" : "");
        }
        els.previewForm.innerHTML = renderTransferForm(form);
        loadCitizenPhoto(nida, upid || form.upid || "");
      })
      .catch((err) => {
        els.previewForm.innerHTML =
          '<div class="alert alert-danger">' + esc(err.message || "Network error") + "</div>";
        if (els.previewMeta) els.previewMeta.textContent = "";
      });
  }

  els.detailPreviewBtn?.addEventListener("click", () => {
    const btn = els.detailPreviewBtn;
    openTransferPreview(btn.dataset.encount, btn.dataset.nida || "", btn.dataset.upid || "");
  });

  els.detailEditBtn?.addEventListener("click", () => {
    const referralId = els.detailEditBtn.dataset.id;
    if (!referralId || !els.detailModal) return;
    els.detailModal.addEventListener("hidden.bs.modal", () => openTransferEditor(referralId), { once: true });
    bootstrap.Modal.getOrCreateInstance(els.detailModal).hide();
  });
  els.editForm?.addEventListener("submit", saveTransferEdit);
  document.getElementById("editReferralDate")?.addEventListener("change", (event) => {
    const referralId = getEditValue("editReferralId");
    const dateTime = event.currentTarget.value || "";
    refreshClinicalChecks(referralId, dateTime.slice(0, 10));
  });
  document.getElementById("editCaregiverId")?.addEventListener("change", (event) => {
    const select = event.currentTarget;
    const contacts = select._clinicianContacts || {};
    if (Object.prototype.hasOwnProperty.call(contacts, select.value)) {
      const contactInput = document.getElementById("editCaregiverContact");
      if (contactInput) contactInput.value = contacts[select.value] || "";
    }
  });

  els.apply?.addEventListener("click", () => loadTransfers(true));
  els.collectAll?.addEventListener("click", collectAllMissing);
  els.pushAll?.addEventListener("click", pushAllReady);
  els.detailForceBtn?.addEventListener("click", () => {
    const id = els.detailForceBtn?.dataset.id;
    const patient = els.detailForceBtn?.dataset.patient || "";
    if (!id) return;
    if (els.detailModal) {
      bootstrap.Modal.getInstance(els.detailModal)?.hide();
    }
    forceTransfer(id, patient);
  });
  els.upid?.addEventListener("keydown", (e) => {
    if (e.key === "Enter") {
      window.clearTimeout(upidTimer);
      loadTransfers(true);
    }
  });
  /* Search as you type: the list is reloaded 0.4 s after the last keystroke (and when the box is cleared). */
  let upidTimer = null;
  els.upid?.addEventListener("input", () => {
    window.clearTimeout(upidTimer);
    upidTimer = window.setTimeout(() => loadTransfers(true), 400);
  });
  els.btnPrev?.addEventListener("click", () => {
    if (page > 1) {
      page -= 1;
      loadTransfers(false);
    }
  });
  els.btnNext?.addEventListener("click", () => {
    page += 1;
    loadTransfers(false);
  });
  /* Auto-refresh: every minute the list and the tiles are reloaded in place (same filters, same page), without a spinner.
     Nothing is refreshed while the tab is hidden; coming back to the tab refreshes at once when a minute has passed.
     These background requests do not count as user activity for the 15-minute idle sign-out. */
  const REFRESH_MS = 60000;
  let lastRefresh = 0;
  function markRefreshed() {
    lastRefresh = Date.now();
    const el = document.getElementById("tdUpdated");
    if (el) {
      const t = new Date();
      el.textContent = "Auto-refresh every minute · updated " + String(t.getHours()).padStart(2, "0") + ":" + String(t.getMinutes()).padStart(2, "0") + ":" + String(t.getSeconds()).padStart(2, "0");
    }
  }
  function refreshQuietly() {
    if (document.hidden) return;
    loadTransfers(false, true);
  }
  window.setInterval(refreshQuietly, REFRESH_MS);
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden && Date.now() - lastRefresh >= REFRESH_MS) refreshQuietly();
  });
  document.addEventListener("DOMContentLoaded", () => loadTransfers(true));
})();
