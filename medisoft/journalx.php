<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Reports Dashboard - Medisoft HIS</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <script src="bootstrap/js/jquery.min.js"></script>
    <script src="bootstrap/js/bootstrap.min.js"></script>
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="css/home.css">
    <?php //include(__DIR__ . '/navbar.php'); 
    ?>
    <?php include(__DIR__ . '/lib/library.php'); ?>

    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
        line-height: 1.6;
    }

    .modern-reports-container {
        background: white;
        min-height: 100vh;
        padding: 25px;
        margin-left: 25px;
        margin-right: 25px;
        border-radius: 2px;
    }

    .reports-header {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        /* padding: 2rem; */
        margin-bottom: 2rem;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    }

    .sidebar-nav {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
        height: fit-content;
    }

    .nav-item {
        margin-bottom: 0.5rem;
    }

    .nav-link-re {
        display: flex;
        align-items: center;
        padding: 0.75rem 1rem;
        border-radius: 12px;
        color: #4a5568;
        text-decoration: none;
        transition: all 0.3s ease;
        border: 1px solid transparent;
    }

    .nav-link-re:hover {
        /* background: rgba(255, 107, 107, 0.1); */
        background: linear-gradient(180deg, #0d6aa8 0%, #5fccdf 100%);
        color: #FFF;
        text-decoration: none;
    }

    .nav-link-re.active {
        /* background: linear-gradient(135deg, #FF6B6B, #4ECDC4); */

        background: linear-gradient(180deg, #0d6aa8 0%, #5fccdf 100%);
        color: white;
        box-shadow: 0 4px 12px rgba(255, 107, 107, 0.3);
    }

    .nav-icon {
        width: 20px;
        margin-right: 0.75rem;
        text-align: center;
    }

    .content-panel {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 6px;
        padding: 1.5rem;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
        min-height: 600px;
    }

    .content-iframe {
        width: 100%;
        height: 600px;
        border: none;
        border-radius: 12px;
    }

    @media (max-width: 768px) {
        .modern-reports-container {
            padding: 15px;
        }

        .sidebar-nav {
            margin-bottom: 1rem;
        }
    }
    </style>

    <div class="modern-reports-container">
        <!-- <div class="container-fluid"> -->
        <div class="reports-header text-center">
            <?php
            require __DIR__ . "/php/header.php";
            createHeaderCashier('home', 'Reports Dashboard', 'Comprehensive reporting and analytics');

            ?>
        </div>

        <div class="row">
            <div class="col-lg-2">
                <div class="sidebar-nav">
                    <h5 class="mb-3" style="color: #2d3748;">Report Categories</h5>
                    <nav class="nav flex-column">
                        <!-- dashboard -->
                        <a class="nav-link-re active" href="#" data-target="global">
                            <i class="fas fa-chart-pie nav-icon"></i>
                            Dashboard
                        </a>
                        <!-- detailed item -->
                        <!-- <a class="nav-link-re" href="#" data-target="details">
                            <i class="fas fa-fax nav-icon"></i>
                            Items Details Report
                        </a> -->
                        <!-- DATA COLLECTION TOOLs -->
                        <!-- <a class="nav-link-re" href="#" data-target="collection_tools">
                            <i class="fas fa-book nav-icon"></i>
                            Data Collection Tools
                        </a> -->
                        <a class="nav-link-re" href="#" data-target="finder">
                            <i class="fas fa-file nav-icon"></i>
                            Invoice finder
                        </a>
                        <a class="nav-link-re" href="#" data-target="souches">
                            <i class="fas fa-donate nav-icon"></i>
                            Souches
                        </a>
                        <a class="nav-link-re" href="#" data-target="analysis">
                            <i class="fas fa-chart-line nav-icon"></i>
                            Analysis
                        </a>
                        <a class="nav-link-re" href="#" data-target="debts">
                            <i class="fas fa-bookmark nav-icon"></i>
                            Debts
                        </a>
                        <!-- <a class="nav-link-re" href="#" data-target="users">
                            <i class="fas fa-users nav-icon"></i>
                            Users
                        </a> -->
                        <a class="nav-link-re" href="#" data-target="deleted">
                            <i class="fas fa-eraser nav-icon"></i>
                            Deleted
                        </a>
                        <a class="nav-link-re" href="#" data-target="received">
                            <i class="fas fa-newspaper nav-icon"></i>
                            Received Clients
                        </a>
                    </nav>
                </div>
            </div>

            <div class="col-lg-10">
                <div class="content-panel border border-secondary">
                    <iframe id="content-frame" class="content-iframe" src="journal/paid_item_report.php"></iframe>
                </div>
            </div>
        </div>
        <!-- </div> -->
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const navLinks = document.querySelectorAll('.nav-link-re');
        const contentFrame = document.getElementById('content-frame');

        const reportUrls = {
            'global': 'journal/paid_item_report.php',
            // 'details': 'analysis.php',
            // 'collection_tools': 'new-cashier.php',
            'finder': 'journal/invoice_finder.php',
            'souches': 'journal/souches_report.php',
            'analysis': 'journal/analysis_report.php',
            'debts': 'journal/debts.php',
            // 'users': 'usersx.php',
            'deleted': 'journal/deleted_report.php',
            'received': 'journal/receiveduser_report.php'
        };

        navLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();

                // Remove active class from all links
                navLinks.forEach(l => l.classList.remove('active'));

                // Add active class to clicked link
                this.classList.add('active');

                // Update iframe source
                const target = this.getAttribute('data-target');
                if (reportUrls[target]) {
                    contentFrame.src = reportUrls[target];
                }
            });
        });
    });
    </script>

    <?php include(__DIR__ . '/foot.php'); ?>