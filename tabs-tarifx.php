<html>

<head>
    <title>EasyTabs Demo</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet">

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>


    <?php
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ////////////////////////
  $idletime = 900;
  if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
      header("Location: logout.php");
    }
  }
  $_SESSION['timeout'] = time();
  ///////////////////
  ?>

</head>

<body>
    <div class="container-fluid mt-3">

        <?php
    require __DIR__ . '/sections/manage_tabs.php';

    // Tabs buttons
    tabs_start();

    tab_button('med', 'MEDICAMENTS', 'tarifxy.php', true);
    tab_button('conso', 'CONSUMABLES', 'tarif-consox.php');
    tab_button('act', 'ACTS MEDICAL', 'tarif-actsx.php');

    if ($_SESSION['post'] == 'admin' && $_SESSION['post'] != 'pharmacist') {
      tab_button('reset', 'RESET Products TABLES', 'corrections/reset_tables.php');
      tab_button('reset_conso', 'RESET Consommable TABLES', 'corrections/reset_tables_conso.php');
    }

    tabs_end();

    // Tab content containers
    tabs_content_start();

    tab_pane('med', true);
    tab_pane('conso');
    tab_pane('act');
    tab_pane('reset');
    tab_pane('reset_conso');

    tabs_content_end();
    ?>

    </div>
    <script>
    document.addEventListener("DOMContentLoaded", function() {

        function loadTabContent(tabBtn) {
            const target = tabBtn.getAttribute("data-bs-target");
            const url = tabBtn.getAttribute("data-url");
            const pane = document.querySelector(target);

            if (!pane) return;

            // prevent reloading if already loaded
            if (pane.dataset.loaded === "true") return;

            pane.innerHTML = "<div class='text-center p-4'>Loading...</div>";

            fetch(url)
                .then(res => res.text())
                .then(html => {
                    pane.innerHTML = html;
                    pane.dataset.loaded = "true";

                    // 🔥 VERY IMPORTANT: initialize scripts for loaded content
                    if (typeof initTarifxy === "function") {
                        initTarifxy();
                    }
                })
                .catch(() => {
                    pane.innerHTML = "<div class='text-danger p-3'>Failed to load content</div>";
                });
        }

        // Load active tab on page load
        const activeTab = document.querySelector(".nav-link.active");
        if (activeTab) loadTabContent(activeTab);

        // On tab click
        document.querySelectorAll('[data-bs-toggle="tab"]').forEach(btn => {
            btn.addEventListener("shown.bs.tab", function() {
                loadTabContent(this);
            });
        });

    });
    // ADD CONSUMABLE
    $(document).off("submit", "#addConsoForm").on("submit", "#addConsoForm", function(e) {
        e.preventDefault();

        $.post("tarif-consox.php", $(this).serialize(), function(res) {
            console.log("ADD CONSO:", res);
            reloadActiveTab();
        });
    });

    // UPDATE CONSUMABLE
    $(document).off("submit", ".updateConsoForm").on("submit", ".updateConsoForm", function(e) {
        e.preventDefault();

        $.post("tarif-consox.php", $(this).serialize(), function(res) {
            console.log("UPDATE CONSO:", res);
            reloadActiveTab();
        });
    });

    // DELETE CONSUMABLE
    $(document).off("submit", ".deleteConsoForm").on("submit", ".deleteConsoForm", function(e) {
        e.preventDefault();

        if (!confirm("Delete item?")) return;

        $.post("tarif-consox.php", $(this).serialize(), function(res) {
            console.log("DELETE CONSO:", res);
            reloadActiveTab();
        });
    });
    </script>
    <script>
    function initTarifxy() {
        // SEARCH MEDICAMENTS
        const searchMedInput = document.getElementById('searchMedInput');
        const medTableBody = document.getElementById('medTableBody');

        if (searchMedInput && medTableBody) {
            searchMedInput.addEventListener('input', function() {
                const searchValue = this.value.toLowerCase();

                const rows = medTableBody.getElementsByTagName('tr');

                for (let i = 0; i < rows.length; i++) {
                    const row = rows[i];
                    const cells = row.getElementsByTagName('td');

                    let found = false;

                    for (let j = 0; j < cells.length; j++) {
                        const cellValue = cells[j].textContent.toLowerCase();

                        if (cellValue.includes(searchValue)) {
                            found = true;
                            break;
                        }
                    }

                    row.style.display = found ? '' : 'none';
                }
            });
        }
        // SEARCH CONSUMABLES
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.getElementById('tableBody');

        if (searchInput && tableBody) {
            searchInput.addEventListener('input', function() {
                const searchValue = this.value.toLowerCase();

                const rows = tableBody.getElementsByTagName('tr');

                for (let i = 0; i < rows.length; i++) {
                    const row = rows[i];
                    const cells = row.getElementsByTagName('td');

                    let found = false;

                    for (let j = 0; j < cells.length; j++) {
                        const cellValue = cells[j].textContent.toLowerCase();

                        if (cellValue.includes(searchValue)) {
                            found = true;
                            break;
                        }
                    }

                    row.style.display = found ? '' : 'none';
                }
            });
        }

        console.log("Tarifxy initialized");

        // ADD
        $(document).off("submit", "#addForm").on("submit", "#addForm", function(e) {
            e.preventDefault();

            console.log("ADD clicked");

            $.ajax({
                url: "tarifxy.php",
                method: "POST",
                data: $(this).serialize(),
                success: function(res) {
                    console.log("ADD response:", res);
                    reloadActiveTab();
                }
            });
        });

        // UPDATE
        $(document).off("submit", ".updateForm").on("submit", ".updateForm", function(e) {
            e.preventDefault();

            console.log("UPDATE clicked");

            $.ajax({
                url: "tarifxy.php",
                method: "POST",
                data: $(this).serialize(),
                success: function(res) {
                    console.log("UPDATE response:", res);
                    reloadActiveTab();
                }
            });
        });

        // DELETE
        $(document).off("submit", ".deleteForm").on("submit", ".deleteForm", function(e) {
            e.preventDefault();

            if (!confirm("Delete item?")) return;

            console.log("DELETE clicked");

            $.ajax({
                url: "tarifxy.php",
                method: "POST",
                data: $(this).serialize(),
                success: function(res) {
                    console.log("DELETE response:", res);
                    reloadActiveTab();
                }
            });
        });
    }
    // ADD ACT
    $(document).off("submit", "#addActForm").on("submit", "#addActForm", function(e) {
        e.preventDefault();

        $.post("tarif-actsx.php", $(this).serialize(), function(res) {
            console.log("ADD ACT:", res);
            reloadActiveTab();
        });
    });

    // UPDATE ACT
    $(document).off("submit", ".updateActForm").on("submit", ".updateActForm", function(e) {
        e.preventDefault();

        $.post("tarif-actsx.php", $(this).serialize(), function(res) {
            console.log("UPDATE ACT:", res);
            reloadActiveTab();
        });
    });

    // DELETE ACT
    $(document).off("submit", ".deleteActForm").on("submit", ".deleteActForm", function(e) {
        e.preventDefault();

        if (!confirm("Delete act?")) return;

        $.post("tarif-actsx.php", $(this).serialize(), function(res) {
            console.log("DELETE ACT:", res);
            reloadActiveTab();
        });
    });

    // SEARCH ACT
    const searchActInput = document.getElementById('searchActInput');
    const actTableBody = document.getElementById('actTableBody');

    if (searchActInput && actTableBody) {
        searchActInput.addEventListener('input', function() {
            const val = this.value.toLowerCase();
            const rows = actTableBody.getElementsByTagName('tr');

            for (let row of rows) {
                let found = row.innerText.toLowerCase().includes(val);
                row.style.display = found ? '' : 'none';
            }
        });
    }
    // reload active tab
    function reloadActiveTab() {
        const activeTab = document.querySelector(".nav-link.active");
        if (!activeTab) return;

        const target = activeTab.getAttribute("data-bs-target");
        const url = activeTab.getAttribute("data-url");
        const pane = document.querySelector(target);

        fetch(url)
            .then(res => res.text())
            .then(html => {
                pane.innerHTML = html;

                // 🔁 re-init again after reload
                if (typeof initTarifxy === "function") {
                    initTarifxy();
                }
            });
    }
    </script>

</body>

</html>