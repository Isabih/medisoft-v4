<html>

<head>
    <title>EasyTabs Demo</title> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">    
    <link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet">    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>    
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="lib/jquery.easytabs.min.js" type="text/javascript"></script>
    <style type="text/css">
     .etabs { margin: 0; padding: 0; }
    .tab { display: inline-block; zoom:1; text-decoration; *display:inline; background:#eee; border: solid 1px #06F; color:#000; border-bottom: none; -moz-border-radius: 4px 4px 0 0; -webkit-border-radius: 4px 4px 0 0; }
    .tab a { font-size: 16px; text-decoration:none; color:#000; line-height: 2em; display: block; padding: 0 5px; outline: none; }
    .tab a:hover { text-decoration: none; }
	.tab:hover { background-color:#CAE4FF; }
    .tab.active { background: #fff; box-shadow: 0px 0px 5px 0px #000; padding-top: 6px; position: relative; top: 1px; border: 3px solid rgb(30, 199, 250); }
    .tab a.active { font-weight: bold; }
    .tab-container .panel-container { background: #fff; border: solid #666 1px; padding: 10px; -moz-border-radius: 0 4px 4px 4px; -webkit-border-radius: 0 4px 4px 4px; }
    .panel-container { margin-bottom: 10px; height:620px;  }
  </style>
  <script type="text/javascript">
    $(document).ready( function() {
      $('#tab-container').easytabs();
    });
  </script>
</head>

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

<body>
  <div id="tab-container" class='tab-container'>
    <ul class='etabs'>
      <?php
      require __DIR__ . '/sections/manage_tabs.php';

      // Define the tabline function if not already defined
      if (!function_exists('tabline')) {
        function tabline($id, $label) {
          echo "<li class='tab'><a href='{$id}'>{$label}</a></li>";
        }
      }

      tabline('#med', 'MEDICAMENTS');
      // tabline('#sugg', 'MEDI SUGGESTION');
      tabline('#conso', 'CONSUMABLES');
      tabline('#act', 'ACTS MEDICAL ');
      // tabline('#prod', '(KWIVUZA to HC) PRODUCTS ');
      if ($_SESSION['post'] == 'admin' && $_SESSION['post'] != 'pharmacist') {
        tabline('#reset', 'RESET Products TABLES ');
        tabline('#reset_conso', 'RESET Consommable TABLES ');
      }
      // tarifxy-suggest
      ?>
    </ul>
    <div class='panel-container'>
      <?php
      // Define the tab_iframe_full_size function if not already defined
      if (!function_exists('tab_iframe_full_size')) {
        function tab_iframe_full_size($id, $src) {
          echo "<div id='{$id}'><iframe src='{$src}' style='width:100%;height:100%;border:none;'></iframe></div>";
        }
      }
      tab_iframe_full_size('med', 'tarifxy.php');
      // tab_iframe_full_size('sugg', 'tarifxy-suggest.php');
      tab_iframe_full_size('conso', 'tarif-consox.php');
      tab_iframe_full_size('act', 'tarif-actsx.php');
      // tab_iframe_full_size('prod', 'corrections/products.php');
      tab_iframe_full_size('reset', 'corrections/reset_tables.php');
      tab_iframe_full_size('reset_conso', 'corrections/reset_tables_conso.php');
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