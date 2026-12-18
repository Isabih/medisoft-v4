(function () {
  const BASE = window.USER_CONTROL_BASE || "users/api/";

  const summaryEls = {
    total: document.getElementById("ucTotal"),
    nurses: document.getElementById("ucNurses"),
    doctors: document.getElementById("ucDoctors"),
    license: document.getElementById("ucLicense"),
    phone: document.getElementById("ucPhone"),
    email: document.getElementById("ucEmail"),
    inactive: document.getElementById("ucInactive"),
  };

  // 18 Dec 2026: Paramedical and Social worker (saved as "paramedical" / "social")
  function postLabel(u) {
    if (u.post === "paramedical") return "Paramedical";
    if (u.post === "social") return "Social worker";
    return u.post || "";
  }
  function esc(s) {
    const d = document.createElement("div");
    d.textContent = s ?? "";
    return d.innerHTML;
  }

  function loadSummary() {
    fetch(BASE + "summary.php")
      .then((r) => r.json())
      .then((res) => {
        if (res.status !== "success" || !res.summary) return;
        const s = res.summary;
        if (summaryEls.total) summaryEls.total.textContent = s.total_users;
        if (summaryEls.nurses) summaryEls.nurses.textContent = s.nurses;
        if (summaryEls.doctors) summaryEls.doctors.textContent = s.doctors;
        if (summaryEls.license) summaryEls.license.textContent = s.with_license;
        if (summaryEls.phone) summaryEls.phone.textContent = s.with_phone;
        if (summaryEls.email) summaryEls.email.textContent = s.with_email;
        if (summaryEls.inactive) summaryEls.inactive.textContent = s.deactivated || 0;
      })
      .catch(console.error);
  }

  function renderUsers(items) {
    const tbody = document.getElementById("usersTableBody");
    if (!tbody) return;
    tbody.innerHTML = "";

    if (!items.length) {
      tbody.innerHTML =
        '<tr><td colspan="12" class="text-center text-muted py-4">No users found.</td></tr>';
      return;
    }

    items.forEach((u, index) => {
      const tr = document.createElement("tr");
      const hasRhie = u.license_number || u.contact;
      tr.innerHTML =
        "<td>" + (index + 1) + "</td>" +
        // 17 Dec 2026: small pencil beside the name -> rename in place (as in Global tarification)
        "<td class='nm-cell' data-id='" + u.id + "' data-name='" + esc(u.fullname) + "'><strong class='nm'>" + esc(u.fullname) + "</strong>" +
          "<button type='button' class='nm-edit' title='Rename' aria-label='Rename " + esc(u.fullname) + "'><i class='bi bi-pencil'></i></button></td>" +
        "<td><span class='badge text-bg-light border'>" + esc(postLabel(u)) + "</span></td>" +
        "<td>" + esc(u.username) + "</td>" +
        "<td>" + esc(u.contact || "—") + "</td>" +
        "<td>" + esc(u.email || "—") + "</td>" +
        "<td>" + esc(u.license_number || "—") + "</td>" +
        "<td>" + esc(u.qualification_code || "—") + "</td>" +
        "<td>" + esc(u.gender || "—") + "</td>" +
        "<td>" + (hasRhie ? "<span class='uc-rhie-badge'>RHIE</span>" : "—") + "</td>" +
        // one column: the status IS the button (view / replace, or sign)
        "<td><button type='button' class='uc-sig-badge btn-sign-user " + (u.has_signature ? "uc-sig-yes" : "uc-sig-no") +
          "' title='" + (u.has_signature ? "View or replace the signature" : "Add a signature") +
          "' data-user='" + encodeURIComponent(JSON.stringify(u)) + "'>" +
          (u.has_signature ? "✔ Signed" : "✍ Sign") + "</button></td>" +
        "<td class='text-nowrap'><button type='button' class='btn btn-sm btn-outline-primary btn-edit-user' data-user='" +
          encodeURIComponent(JSON.stringify(u)) + "'>Edit RHIE</button> " +
          // 9 Dec 2026: Service access button commented out - clinical services are set in the User Privileges tab (Clinical services).
          // (window.CAN_MANAGE_SERVICE_ACCESS ? "<button type='button' class='btn btn-sm btn-outline-dark btn-module-access' data-user='" + encodeURIComponent(JSON.stringify(u)) + "'><i class='bi bi-shield-lock'></i> Service access</button> " : "") +
          "<button type='button' class='btn btn-sm btn-outline-danger btn-deactivate-user' title='Deactivate this account: the person can no longer sign in' data-id='" + u.id +
          "' data-name='" + esc(u.fullname) + "'><i class='bi bi-person-slash'></i> Deactivate</button></td>";
      tbody.appendChild(tr);
    });

    document.querySelectorAll(".btn-deactivate-user").forEach((btn) => {
      btn.addEventListener("click", () => {
        if (!window.confirm("Deactivate " + btn.dataset.name + "?\n\nThis account will no longer be able to sign in and will move to Deactivated Users.")) return;
        setActive(btn.dataset.id, 0, "existingAlert");
      });
    });

    document.querySelectorAll(".btn-sign-user").forEach((btn) => {
      btn.addEventListener("click", () => openSignatureModal(JSON.parse(decodeURIComponent(btn.dataset.user))));
    });

    document.querySelectorAll(".btn-edit-user").forEach((btn) => {
      btn.addEventListener("click", () => {
        const u = JSON.parse(decodeURIComponent(btn.dataset.user));
        openEditModal(u);
      });
    });
    document.querySelectorAll(".btn-module-access").forEach((btn) => {
      btn.addEventListener("click", () => openModuleAccess(JSON.parse(decodeURIComponent(btn.dataset.user))));
    });
    document.querySelectorAll("#usersTableBody .nm-edit").forEach((btn) => {
      btn.addEventListener("click", () => startRename(btn.closest("td")));
    });
  }

  /* 17 Dec 2026: rename a user in place. Enter / check saves, Esc / cross cancels (users/api/update_rhie.php, fullname only). */
  function startRename(td) {
    if (!td || td.classList.contains("editing")) return;
    const old = td.dataset.name || "";
    td.classList.add("editing");
    td.innerHTML = "<input class='nm-in' type='text' maxlength='100' autocomplete='off' aria-label='Full name' value='" + esc(old) + "'>" +
      "<button type='button' class='nm-ok' title='Save (Enter)' aria-label='Save'><i class='bi bi-check-lg'></i></button>" +
      "<button type='button' class='nm-cancel' title='Cancel (Esc)' aria-label='Cancel'><i class='bi bi-x-lg'></i></button>";
    const inp = td.querySelector(".nm-in");
    inp.focus(); inp.select();
    const cancel = () => {
      td.classList.remove("editing");
      td.innerHTML = "<strong class='nm'>" + esc(old) + "</strong><button type='button' class='nm-edit' title='Rename' aria-label='Rename " + esc(old) + "'><i class='bi bi-pencil'></i></button>";
      td.querySelector(".nm-edit").addEventListener("click", () => startRename(td));
    };
    const showMsg = (t) => { let m = td.querySelector(".nm-msg"); if (!m) { m = document.createElement("span"); m.className = "nm-msg"; td.appendChild(m); } m.textContent = t; };
    const save = () => {
      const name = inp.value.replace(/\s+/g, " ").trim();
      if (name.length < 3) { inp.classList.add("bad"); showMsg("Enter the full name."); inp.focus(); return; }
      if (name === old) { cancel(); return; }
      const body = new FormData();
      body.append("user_id", td.dataset.id);
      body.append("fullname", name);
      td.querySelectorAll("button, input").forEach((el) => { el.disabled = true; });
      fetch(BASE + "update_rhie.php", { method: "POST", body })
        .then((r) => r.json())
        .then((res) => {
          if (res.status !== "success") throw new Error(res.message || "Not saved");
          td.dataset.name = name;
          loadUsers();
        })
        .catch((e) => { td.querySelectorAll("button, input").forEach((el) => { el.disabled = false; }); inp.classList.add("bad"); showMsg(e.message || "Not saved"); });
    };
    inp.addEventListener("input", () => inp.classList.remove("bad"));
    inp.addEventListener("keydown", (e) => { if (e.key === "Enter") { e.preventDefault(); save(); } else if (e.key === "Escape") { e.preventDefault(); cancel(); } });
    td.querySelector(".nm-ok").addEventListener("click", save);
    td.querySelector(".nm-cancel").addEventListener("click", cancel);
  }

  function loadUsers() {
    const q = document.getElementById("userSearch")?.value?.trim() || "";
    const params = q ? "?q=" + encodeURIComponent(q) : "";
    fetch(BASE + "list.php" + params)
      .then((r) => r.json())
      .then((res) => {
        if (res.status === "success") renderUsers(res.items || []);
      })
      .catch(console.error);
  }

  /* 19 Nov 2026: deactivate / reactivate an account (users/api/set_active.php) and the Deactivated Users tab */
  function showMsg(alertId, ok, text) {
    const a = document.getElementById(alertId);
    if (!a) return;
    a.classList.remove("d-none", "alert-success", "alert-danger");
    a.classList.add(ok ? "alert-success" : "alert-danger");
    a.textContent = text || "";
  }

  function setActive(id, active, alertId) {
    const body = new FormData();
    body.append("user_id", id);
    body.append("active", active ? "1" : "0");
    fetch(BASE + "set_active.php", { method: "POST", body })
      .then((r) => r.json())
      .then((res) => {
        showMsg(alertId, res.status === "success", res.message || (res.status === "success" ? "Done." : "Not saved."));
        if (res.status === "success") {
          loadUsers();
          loadInactive();
          loadSummary();
        }
      })
      .catch(() => showMsg(alertId, false, "The server could not be reached."));
  }

  function renderInactive(items) {
    const tbody = document.getElementById("inactiveTableBody");
    const badge = document.getElementById("inactiveCount");
    if (badge) badge.textContent = items.length;
    if (!tbody) return;
    if (!items.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No deactivated users.</td></tr>';
      return;
    }
    tbody.innerHTML = "";
    items.forEach((u, index) => {
      const tr = document.createElement("tr");
      tr.innerHTML =
        "<td>" + (index + 1) + "</td>" +
        "<td><strong>" + esc(u.fullname) + "</strong></td>" +
        "<td><span class='badge text-bg-light border'>" + esc(postLabel(u)) + "</span></td>" +
        "<td>" + esc(u.username) + "</td>" +
        "<td>" + esc(u.contact || "—") + "</td>" +
        "<td>" + esc(u.deactivated_at || "—") + "</td>" +
        "<td><button type='button' class='btn btn-sm btn-outline-success btn-reactivate-user' data-id='" + u.id + "' data-name='" + esc(u.fullname) +
          "'><i class='bi bi-person-check'></i> Reactivate</button></td>";
      tbody.appendChild(tr);
    });
    tbody.querySelectorAll(".btn-reactivate-user").forEach((btn) => {
      btn.addEventListener("click", () => {
        if (!window.confirm("Reactivate " + btn.dataset.name + "? The person will be able to sign in again.")) return;
        setActive(btn.dataset.id, 1, "inactiveAlert");
      });
    });
  }

  function loadInactive() {
    fetch(BASE + "list.php?status=inactive")
      .then((r) => r.json())
      .then((res) => { if (res.status === "success") renderInactive(res.items || []); })
      .catch(console.error);
  }

  function openEditModal(u) {
    document.getElementById("editUserId").value = u.id;
    document.getElementById("editFullname").textContent = u.fullname;
    document.getElementById("editContact").value = u.contact || "";
    document.getElementById("editEmail").value = u.email || "";
    document.getElementById("editGender").value = u.gender || "";
    document.getElementById("editLicense").value = u.license_number || "";
    document.getElementById("editQualification").value = u.qualification_code || "";
    document.getElementById("editSpecialty").value = u.specialty_code || "";
    bootstrap.Modal.getOrCreateInstance(document.getElementById("editUserModal")).show();
  }

  function accessAlert(ok, text) {
    const el = document.getElementById("accessAlert");
    el.className = "alert alert-" + (ok ? "success" : "danger");
    el.textContent = text;
  }

  function openModuleAccess(u) {
    document.getElementById("accessUserId").value = u.id;
    document.getElementById("accessFullname").textContent = u.fullname;
    document.getElementById("accessAlert").className = "alert d-none";
    document.getElementById("accessModuleList").innerHTML = "<div class='text-muted'>Loading services…</div>";
    bootstrap.Modal.getOrCreateInstance(document.getElementById("moduleAccessModal")).show();
    fetch(BASE + "module_access.php?user_id=" + encodeURIComponent(u.id))
      .then((r) => r.json()).then((res) => {
        if (res.status !== "success") throw new Error(res.message || "Could not load access");
        const access = res.access || { scope: "all", modules: [] };
        document.getElementById(access.scope === "selected" ? "accessSelected" : "accessAll").checked = true;
        const groups = {};
        Object.entries(res.catalogue || {}).forEach(([key, item]) => { (groups[item.group] ||= []).push([key, item]); });
        document.getElementById("accessModuleList").innerHTML = Object.entries(groups).map(([group, entries]) =>
          "<div class='col-12'><div class='fw-bold small text-uppercase text-muted mt-2'>" + esc(group) + "</div></div>" +
          entries.map(([key, item]) => "<div class='col-md-6'><label class='form-check border rounded p-2 w-100'><input class='form-check-input me-2 access-module' type='checkbox' value='" + esc(key) + "'" + (access.modules.includes(key) ? " checked" : "") + ">" + esc(item.label) + "</label></div>").join("")
        ).join("");
      }).catch((e) => accessAlert(false, e.message || "Could not load service access."));
  }

  function saveModuleAccess() {
    const userId = document.getElementById("accessUserId").value;
    const body = new FormData(); body.append("user_id", userId);
    body.append("scope", document.querySelector("input[name='accessScope']:checked")?.value || "all");
    document.querySelectorAll(".access-module:checked").forEach((box) => body.append("modules[]", box.value));
    fetch(BASE + "module_access.php", { method: "POST", body }).then((r) => r.json()).then((res) => {
      accessAlert(res.status === "success", res.message || (res.status === "success" ? "Service access saved." : "Not saved."));
    }).catch(() => accessAlert(false, "The server could not be reached."));
  }

  /* ---------------- staff signature (2026-10-14) ---------------- */
  const sig = { canvas: null, ctx: null, drawing: false, drawn: false };

  function sigAlert(type, text) {
    const a = document.getElementById("sigAlert");
    if (!a) return;
    a.classList.remove("d-none", "alert-success", "alert-danger", "alert-info");
    if (!text) { a.classList.add("d-none"); return; }
    a.classList.add("alert-" + type);
    a.textContent = text;
  }

  function sigClear() {
    if (!sig.ctx) return;
    sig.ctx.clearRect(0, 0, sig.canvas.width, sig.canvas.height);
    sig.drawn = false;
  }

  function sigPoint(e) {
    const r = sig.canvas.getBoundingClientRect();
    const p = e.touches && e.touches.length ? e.touches[0] : e;
    return { x: (p.clientX - r.left) * (sig.canvas.width / r.width), y: (p.clientY - r.top) * (sig.canvas.height / r.height) };
  }

  function sigInit() {
    if (sig.canvas) return;
    sig.canvas = document.getElementById("sigCanvas");
    if (!sig.canvas) return;
    sig.ctx = sig.canvas.getContext("2d");
    const start = (e) => {
      e.preventDefault();
      sig.drawing = true;
      const p = sigPoint(e);
      sig.ctx.lineWidth = 2.2; sig.ctx.lineCap = "round"; sig.ctx.lineJoin = "round"; sig.ctx.strokeStyle = "#0b1f4b";
      sig.ctx.beginPath(); sig.ctx.moveTo(p.x, p.y);
    };
    const move = (e) => {
      if (!sig.drawing) return;
      e.preventDefault();
      const p = sigPoint(e);
      sig.ctx.lineTo(p.x, p.y); sig.ctx.stroke();
      sig.drawn = true;
    };
    const end = () => { sig.drawing = false; };
    sig.canvas.addEventListener("mousedown", start);
    sig.canvas.addEventListener("mousemove", move);
    window.addEventListener("mouseup", end);
    sig.canvas.addEventListener("touchstart", start, { passive: false });
    sig.canvas.addEventListener("touchmove", move, { passive: false });
    sig.canvas.addEventListener("touchend", end);
    document.getElementById("sigClearBtn")?.addEventListener("click", () => { sigClear(); sigAlert(); });
    document.getElementById("sigSaveBtn")?.addEventListener("click", sigSave);
    document.getElementById("sigRemoveBtn")?.addEventListener("click", sigRemove);
  }

  function sigShowCurrent(img) {
    const wrap = document.getElementById("sigCurrentWrap");
    const el = document.getElementById("sigCurrent");
    const rm = document.getElementById("sigRemoveBtn");
    const label = document.getElementById("sigDrawLabel");
    if (img) { el.src = img; wrap.classList.remove("d-none"); rm.classList.remove("d-none"); label.textContent = "To replace it, sign again in the box below"; }
    else { el.removeAttribute("src"); wrap.classList.add("d-none"); rm.classList.add("d-none"); label.textContent = "Sign in the box below (mouse, finger or pen)"; }
  }

  function openSignatureModal(u) {
    sigInit();
    sigClear();
    sigAlert();
    document.getElementById("sigUserId").value = u.id;
    document.getElementById("sigFullname").textContent = u.fullname;
    sigShowCurrent(null);
    bootstrap.Modal.getOrCreateInstance(document.getElementById("signatureModal")).show();
    if (u.has_signature) {
      fetch(BASE + "signature.php?user_id=" + encodeURIComponent(u.id))
        .then((r) => r.json())
        .then((res) => { if (res.status === "success" && String(document.getElementById("sigUserId").value) === String(u.id)) sigShowCurrent(res.image); })
        .catch(console.error);
    }
  }

  function sigPost(body, okText) {
    return fetch(BASE + "signature.php", { method: "POST", body })
      .then((r) => r.json())
      .then((res) => {
        if (res.status !== "success") { sigAlert("danger", res.message || "Could not save the signature"); return false; }
        sigAlert("success", res.message || okText);
        loadUsers();
        return true;
      })
      .catch(() => { sigAlert("danger", "Could not reach the server - the signature was NOT saved."); return false; });
  }

  function sigSave() {
    if (!sig.drawn) { sigAlert("danger", "Draw the signature in the box first."); return; }
    const body = new FormData();
    body.append("user_id", document.getElementById("sigUserId").value);
    body.append("image", sig.canvas.toDataURL("image/png"));
    sigPost(body, "Signature saved").then((ok) => { if (ok) { sigShowCurrent(sig.canvas.toDataURL("image/png")); sigClear(); } });
  }

  function sigRemove() {
    if (!confirm("Remove this user's signature?")) return;
    const body = new FormData();
    body.append("user_id", document.getElementById("sigUserId").value);
    body.append("action", "remove");
    sigPost(body, "Signature removed").then((ok) => { if (ok) sigShowCurrent(null); });
  }

  function saveEdit() {
    const form = document.getElementById("editUserForm");
    const body = new FormData(form);
    fetch(BASE + "update_rhie.php", { method: "POST", body })
      .then((r) => r.json())
      .then((res) => {
        const alert = document.getElementById("editUserAlert");
        alert.classList.remove("d-none", "alert-success", "alert-danger");
        alert.classList.add(res.status === "success" ? "alert-success" : "alert-danger");
        alert.textContent = res.message || (res.status === "success" ? "Saved" : "Failed");
        if (res.status === "success") {
          loadUsers();
          loadSummary();
        }
      });
  }

  function createUser(e) {
    e.preventDefault();
    const form = document.getElementById("newUserForm");
    const body = new FormData(form);
    const alert = document.getElementById("newUserAlert");

    fetch(BASE + "create_user.php", { method: "POST", body })
      .then((r) => r.json())
      .then((res) => {
        alert.classList.remove("d-none", "alert-success", "alert-danger");
        alert.classList.add(res.status === "success" ? "alert-success" : "alert-danger");
        alert.textContent = res.message || "";
        if (res.status === "success") {
          form.reset();
          loadUsers();
          loadSummary();
        }
      });
  }

  document.getElementById("userSearchBtn")?.addEventListener("click", loadUsers);
  /* 19 Nov 2026: search as you type (a short pause after the last key, so one request per pause) */
  let searchTimer = null;
  document.getElementById("userSearch")?.addEventListener("input", () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadUsers, 250);
  });
  document.getElementById("userSearch")?.addEventListener("keydown", (e) => {
    if (e.key === "Enter") {
      e.preventDefault();
      loadUsers();
    }
  });
  document.getElementById("saveEditUserBtn")?.addEventListener("click", saveEdit);
  document.getElementById("saveModuleAccessBtn")?.addEventListener("click", saveModuleAccess);
  document.getElementById("newUserForm")?.addEventListener("submit", createUser);

  const existingTabBtn = document.getElementById("tab-existing-btn");
  existingTabBtn?.addEventListener("shown.bs.tab", loadUsers);
  document.getElementById("tab-inactive-btn")?.addEventListener("shown.bs.tab", loadInactive);

  document.addEventListener("DOMContentLoaded", () => {
    loadSummary();
    loadUsers();
    loadInactive();
  });
})();
