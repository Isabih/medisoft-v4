<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include(__DIR__ . '/../link.php');

?>
<html>

<head>
    <title>Kwivuza</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- <link rel="stylesheet" href="../css/medisoft.css"> -->
    <style>
        .nav-tabs .nav-link {
            border-radius: 8px 8px 0 0;
            font-weight: 500;
        }

        .nav-tabs .nav-link.active {
            background-color: #198754;
            /* medical green */
            color: #fff;
        }

        .tab-content {
            border-radius: 0 0 10px 10px;
        }
    </style>

    <?php
    session_start();
    if (!$_SESSION['name']) {
        header("Location: ../login.php");
        exit;
    }
    $name = $_SESSION['name'];
    ?>

</head>

<body>
    <?php
    include(__DIR__ . '/../sections/manage_tabs.php');
    ?>

    <div class="container-fluid mt-4">

        <?php
        tabs_start("kwivuzaTabs");

        tab_button("list", "List of Clients", "showList.php", true);
        tab_button("no_diag", "No Diagnostic", "no_diag.php");

        tabs_end();

        tabs_content_start();

        tab_pane("list", true);
        tab_pane("no_diag");

        tabs_content_end();
        ?>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {

            function loadTabContent(tabButton) {
                let targetSelector = tabButton.getAttribute("data-bs-target");
                let url = tabButton.getAttribute("data-url");
                let target = document.querySelector(targetSelector);

                if (!target.dataset.loaded) {
                    fetch(url)
                        .then(response => response.text())
                        .then(html => {
                            target.innerHTML = html;
                            target.dataset.loaded = "true";

                            // console.log("TARGET ELEMENT:", target);
                            // console.log("TARGET INNER HTML:", target.innerHTML);
                            // console.log("TARGET DISPLAY:", window.getComputedStyle(target).display);
                            // console.log("TARGET HEIGHT:", target.offsetHeight);
                        })
                        .catch(error => {
                            target.innerHTML = "<div class='text-danger'>Error loading content</div>";
                        });
                }
            }

            // 🔥 Force load first active tab manually
            let firstActive = document.querySelector(".nav-link.active");
            if (firstActive) {
                loadTabContent(firstActive);
            }

            // Load when switching tabs
            document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
                tab.addEventListener("shown.bs.tab", function(event) {
                    loadTabContent(event.target);
                });
            });

        });
        document.addEventListener("submit", function(e) {

            let form = e.target;

            // Only handle forms inside tab panes
            if (form.closest(".tab-pane")) {

                e.preventDefault();

                let formData = new FormData(form);

                let activeTab = document.querySelector(".nav-link.active");
                let targetSelector = activeTab.getAttribute("data-bs-target");
                let url = activeTab.getAttribute("data-url");
                let target = document.querySelector(targetSelector);

                fetch(url, {
                        method: "POST",
                        body: formData
                    })
                    .then(response => response.text())
                    .then(html => {
                        target.innerHTML = html;
                        target.dataset.loaded = "true";
                    });
            }
        });
    </script>
</body>

</html>