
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

    .nav-link-side {
      display: flex;
      align-items: center;
      padding: 0.75rem 1rem;
      border-radius: 12px;
      color: #4a5568;
      text-decoration: none;
      transition: all 0.3s ease;
      border: 1px solid transparent;
    }

    .nav-link-side:hover {
      background: rgba(255, 107, 107, 0.1);
      color: #FF6B6B;
      text-decoration: none;
    }

    .nav-link-side.active {
      background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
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
      border-radius: 16px;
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
      createHeaderApp('home', 'Reports Dashboard', 'Comprehensive reporting and analytics');

      ?>
      </div>

      <div class="row">
        <div class="col-lg-3">
          <div class="sidebar-nav">
            <h5 class="mb-3" style="color: #2d3748;">Report Categories</h5>
            <nav class="nav flex-column">
              <a class="nav-link-side active" href="#" data-target="nurse">
                <i class="fas fa-user-nurse nav-icon"></i>
                Nurse Reports
              </a>
              <a class="nav-link-side" href="#" data-target="clients_opd_service">
                <i class="fas fa-users nav-icon"></i>
                Clients' Services OPD
              </a>
              <a class="nav-link-side" href="#" data-target="clients_service">
                <i class="fas fa-child nav-icon"></i>
                Clients' Services PCIME
              </a>
              <a class="nav-link-side" href="#" data-target="pcme_opd">
                <i class="fas fa-chart-line nav-icon"></i>
                PCME & OPD Display
              </a>
<<<<<<< HEAD
              <a class="nav-link" href="#" data-target="book">
              <i class="fas fa-solid fa-folder nav-icon"></i>
                Other Book Reports
              </a>
              <a class="nav-link" href="#" data-target="hmis">
=======
              <a class="nav-link-side" href="#" data-target="hmis">
>>>>>>> main
                <i class="fas fa-hospital nav-icon"></i>
                HMIS Report
              </a>
              <a class="nav-link-side" href="#" data-target="hospital">
                <i class="fas fa-bed nav-icon"></i>
                Hospitalisation Report
              </a>
              <a class="nav-link-side" href="#" data-target="diag">
                <i class="fas fa-stethoscope nav-icon"></i>
                Diagnostics' Report
              </a>
<<<<<<< HEAD
              <a class="nav-link" href="#" data-target="lab">
                <i class="fas fa-solid fa-flask"></i>
                <i class="fas fa-solid fa-vial nav-icon"></i>
=======
              <a class="nav-link-side" href="#" data-target="lab">
                <i class="fas fa-microscope nav-icon"></i>
>>>>>>> main
                Lab Reports
              </a>
              <a class="nav-link-side" href="#" data-target="ncds">
                <i class="fas fa-heartbeat nav-icon"></i>
                NCDs Reports
              </a>
              <a class="nav-link-side" href="#" data-target="secondD">
                <i class="fas fa-diagnoses nav-icon"></i>
                Second Diagnostic
              </a>
            </nav>
          </div>
        </div>

        <div class="col-lg-9">
          <div class="content-panel">
            <iframe id="content-frame" class="content-iframe" src="report_consx.php"></iframe>
          </div>
        </div>
      </div>
    <!-- </div> -->
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const navLinks = document.querySelectorAll('.nav-link-side');
      const contentFrame = document.getElementById('content-frame');

      const reportUrls = {
        'nurse': 'report_consx.php',
        'clients_opd_service': 'client_servicesx.php',
        'clients_service': 'app/views/reports/clientpcmi_report_frontend.php',
        'pcme_opd': 'app/views/reports/global_reports_copy.php',
        'book': 'app/views/reports/other_book_report.php',
        'hmis': 'hmis/hmis_period.php',
        'hospital': 'hospitalisation_report.php',
        'diag': 'hmis/hmis_report.php',
        'lab': 'examin/exrep.php',
        'ncds': 'client_services_pcmi_nc.php',
        'secondD': 'second_diagnostic.php'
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