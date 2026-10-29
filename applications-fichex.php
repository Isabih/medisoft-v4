<?php
session_start();
$percentage = $_SESSION['percentage'];

error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Reports & Analytics - Medisoft HCIS</title>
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
    <?php require_once __DIR__ . '/lang/i18n_tag.php'; ?>
    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url("img/31.jpg");
        background-size: cover;
        background-attachment: fixed;
        font-family: "Arial", sans-serif;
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
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    }

    .reports-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .modern-report-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        padding: 1.5rem;
        text-decoration: none;
        color: inherit;
        transition: all 0.3s ease;
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
        position: relative;
        overflow: hidden;
    }

    .modern-report-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.15);
        text-decoration: none;
        color: inherit;
    }

    .modern-report-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #FF6B6B, #4ECDC4);
    }

    .report-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: linear-gradient(135deg, #FF6B6B, #4ECDC4);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
        color: white;
        font-size: 1.5rem;
    }

    .report-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 0.5rem;
    }

    .report-description {
        font-size: 0.9rem;
        color: #718096;
        line-height: 1.4;
    }

    .sidebar-panel {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
        height: fit-content;
    }

    @media (max-width: 768px) {
        .reports-grid {
            grid-template-columns: 1fr;
        }

        .modern-reports-container {
            padding: 25px 15px;
        }
    }

    @media (min-width: 769px) and (max-width: 1024px) {
        .reports-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    </style>

    <div class="modern-reports-container">
        <!-- <div class="container-fluid"> -->
        <div class="reports-header text-center">

            <?php
      require __DIR__ . "/php/header.php";
      createHeaderApp('home', 'Reports & Analytics', 'Generate reports and export data');
      ?>
        </div>

        <div class="row">
            <div class="col-lg-3">
                <div class="sidebar-panel">
                    <h5 class="mb-3" style="color: #2d3748;">Quick Info</h5>
                    <?php
          if ($_SESSION['post'] == 'nurse' || $_SESSION['post'] == 'pharmacist') {
            echo '<div style="border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">';
            echo '<iframe src="iframe.php" style="width: 100%; height: 400px; border: none;"></iframe>';
            echo '</div>';
          } else {
            echo '<div class="text-center p-4">';
            echo '<i class="fas fa-chart-line" style="font-size: 3rem; color: #FF6B6B; margin-bottom: 1rem;"></i>';
            echo '<h6 style="color: #2d3748;">Reports Center</h6>';
            echo '<p class="text-muted small">Data Analytics & Exports</p>';
            echo '</div>';
          }
          ?>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="reports-grid">
                    <?php
          function modern_report_card($title, $icon, $link, $description = '')
          {
            echo '<a href="' . $link . '" class="modern-report-card">';
            echo '<div class="report-icon"><i class="fas fa-' . get_report_icon_class($title) . '"></i></div>';
            echo '<div class="report-title">' . $title . '</div>';
            echo '<div class="report-description">' . ($description ?: get_report_description($title)) . '</div>';
            echo '</a>';
          }

          function get_report_icon_class($title)
          {
            $icons = [
              'Generate JSON' => 'code',
              'FORMS' => 'file-alt',
              'PDF DOWNLOADS' => 'file-pdf',
              'REPORTS' => 'chart-bar',
              'PATIENTS SERVICES' => 'users'
            ];
            return $icons[$title] ?? 'file';
          }

          function get_report_description($title)
          {
            $descriptions = [
              'Generate JSON' => 'Export data in JSON format',
              'FORMS' => 'Access patient forms and documents',
              'PDF DOWNLOADS' => 'Download reports as PDF files',
              'REPORTS' => 'View comprehensive system reports',
              'PATIENTS SERVICES' => 'Patient service utilization data'
            ];
            return $descriptions[$title] ?? 'Report generation tool';
          }

          modern_report_card('Generate JSON', 'img/json.png', 'registre/export.php');

          if ($percentage == 1) {
            modern_report_card('FORMS', 'img/report.jpg', 'fiche-ten/fiche-musax.php');
          } else {
            modern_report_card('FORMS', 'img/report.jpg', 'fiche/fiche-musax.php');
          }

          modern_report_card('PDF DOWNLOADS', 'img/pdf1.png', 'fiche-musa-pdf.php');
          modern_report_card('REPORTS', 'img/report3.png', 'reports_musa.php');
          modern_report_card('PATIENTS SERVICES', 'img/report3.png', 'manager/dashboard.php');
          // modern_report_card('PATIENTS SERVICES', 'img/report3.png', 'user_service_display.php');
          ?>
                </div>
            </div>
        </div>
        <!-- </div> -->
    </div>
    <?php include(__DIR__ . '/foot.php'); ?>