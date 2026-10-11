(function () {
  const BASE = window.USER_CONTROL_BASE || "users/api/";

  const summaryEls = {
    total: document.getElementById("ucTotal"),
    nurses: document.getElementById("ucNurses"),
    doctors: document.getElementById("ucDoctors"),
    license: document.getElementById("ucLicense"),
    phone: document.getElementById("ucPhone"),
    email: document.getElementById("ucEmail"),
  };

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
      })
      .catch(console.error);
  }

  function renderUsers(items) {
    const tbody = document.getElementById("usersTableBody");
    if (!tbody) return;
    tbody.innerHTML = "";

    if (!items.length) {
      tbody.innerHTML =
        '<tr><td colspan="11" class="text-center text-muted py-4">No users found.</td></tr>';
      return;
    }

    items.forEach((u, index) => {
      const tr = document.createElement("tr");
      const hasRhie = u.license_number || u.contact;
      tr.innerHTML =
        "<td>" + (index + 1) + "</td>" +
        "<td><strong>" + esc(u.fullname) + "</strong></td>" +
        "<td><span class='badge text-bg-light border'>" + esc(u.post) + "</span></td>" +
        "<td>" + esc(u.username) + "</td>" +
        "<td>" + esc(u.contact || "—") + "</td>" +
        "<td>" + esc(u.email || "—") + "</td>" +
        "<td>" + esc(u.license_number || "—") + "</td>" +
        "<td>" + esc(u.qualification_code || "—") + "</td>" +
        "<td>" + esc(u.gender || "—") + "</td>" +
        "<td>" + (hasRhie ? "<span class='uc-rhie-badge'>RHIE</span>" : "—") + "</td>" +
        "<td><button type='button' class='btn btn-sm btn-outline-primary btn-edit-user' data-user='" +
          encodeURIComponent(JSON.stringify(u)) + "'>Edit RHIE</button></td>";
      tbody.appendChild(tr);
    });

    document.querySelectorAll(".btn-edit-user").forEach((btn) => {
      btn.addEventListener("click", () => {
        const u = JSON.parse(decodeURIComponent(btn.dataset.user));
        openEditModal(u);
      });
    });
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
  document.getElementById("userSearch")?.addEventListener("keydown", (e) => {
    if (e.key === "Enter") {
      e.preventDefault();
      loadUsers();
    }
  });
  document.getElementById("saveEditUserBtn")?.addEventListener("click", saveEdit);
  document.getElementById("newUserForm")?.addEventListener("submit", createUser);

  const existingTabBtn = document.getElementById("tab-existing-btn");
  existingTabBtn?.addEventListener("shown.bs.tab", loadUsers);

  document.addEventListener("DOMContentLoaded", () => {
    loadSummary();
    loadUsers();
  });
})();
