<?php
session_start();
//include(__DIR__ . '/head.php'); 
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Applications - Medisoft HIS</title>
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

    .modern-app-container {
        background: white;
        min-height: 100vh;
        padding: 25px;
        margin-left: 25px;
        margin-right: 25px;
        border-radius: 2px;

    }

    .app-header {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        /* padding: 2rem; */
        /* margin-bottom: 2rem; */
        /* box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1); */
    }

    .app-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .modern-app-card {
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

    .modern-app-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.15);
        text-decoration: none;
        color: inherit;
    }

    .modern-app-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #667eea, #764ba2);
    }

    .app-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
        color: white;
        font-size: 1.5rem;
    }

    .app-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 0.5rem;
    }

    .app-description {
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

    .role-badge {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.9rem;
        font-weight: 500;
        display: inline-block;
        margin-bottom: 1rem;
    }

    @media (max-width: 768px) {
        .app-grid {
            grid-template-columns: 1fr;
        }

        .modern-app-container {
            padding: 25px 15px;
        }
    }

    @media (min-width: 769px) and (max-width: 1024px) {
        .app-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    </style>

    <div class="modern-app-container">
        <div class="app-header text-center">
            <?php
      require __DIR__ . "/php/header.php";
      createHeaderApp('home', 'Applications Dashboard', '');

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
            echo '<i class="fas fa-hospital-alt" style="font-size: 3rem; color: #667eea; margin-bottom: 1rem;"></i>';
            echo '<h6 style="color: #2d3748;">Medisoft HCIS</h6>';
            echo '<p class="text-muted small">Health Center Information System</p>';
            echo '</div>';
          }
          ?>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="role-badge">
                    <?php echo ucfirst($_SESSION['post']); ?> Dashboard
                </div>

                <div class="app-grid">
                    <?php
          function modern_app_card($title, $icon, $link, $description = '')
          {
            if ($link === '#') return;
            echo '<a href="' . $link . '" class="modern-app-card">';
            echo '<div class="app-icon"><i class="fas fa-' . get_icon_class($title) . '"></i></div>';
            echo '<div class="app-title">' . $title . '</div>';
            echo '<div class="app-description">' . ($description ?: get_app_description($title)) . '</div>';
            echo '</a>';
          }

          function get_icon_class($title)
          {
            $icons = [
              'REPORTS' => 'chart-bar',
              'PRICING' => 'tags',
              'PHARMACY' => 'pills',
              'POINTAGE' => 'clock',
              'CONSULTATION' => 'stethoscope',
              'CASHIER' => 'cash-register',
              'INVOICES' => 'file-invoice',
              'DATA MANAGER' => 'database',
              'LABORATORY' => 'microscope',
              'HISTORIQUE' => 'history',
              'VERIFICATION' => 'shield-alt',
              'USERS' => 'users',
              'CONSUMABLES' => 'boxes',
              'Medisoft Admin' => 'cog'
            ];
            return $icons[$title] ?? 'cube';
          }

          function get_app_description($title)
          {
            $descriptions = [
              'REPORTS' => 'Generate and view system reports',
              'PRICING' => 'Manage pricing and tariffs',
              'PHARMACY' => 'Pharmacy management system',
              'POINTAGE' => 'Time tracking and attendance',
              'CONSULTATION' => 'Patient consultation module',
              'CASHIER' => 'Payment and billing management',
              'INVOICES' => 'Invoice generation and tracking',
              'DATA MANAGER' => 'Data management dashboard',
              'LABORATORY' => 'Lab tests and results',
              'HISTORIQUE' => 'Patient history and records',
              'VERIFICATION' => 'System verification tools',
              'USERS' => 'User management system',
              'CONSUMABLES' => 'Inventory and consumables',
              'Medisoft Admin' => 'System administration'
            ];
            return $descriptions[$title] ?? 'Healthcare management tool';
          }

          if ($_SESSION['post'] == 'nurse' || $_SESSION['post'] == 'pharmacist' || $_SESSION['post'] == 'midwife' || $_SESSION['post'] == 'doctor' || $_SESSION['post'] == 'dentist') {
            modern_app_card('REPORTS', 'img/report.png', 'applications-fichex.php');
            modern_app_card('PRICING', 'img/tarif.JPG', 'pricingx.php');
            modern_app_card('PHARMACY', 'img/med.png', 'applications0x.php');
            modern_app_card('POINTAGE', 'img/open.png', 'pharmacy/pointage.php');
            modern_app_card('CONSULTATION', 'img/opdd.png', 'applications1x.php');
          } elseif ($_SESSION['post'] == 'reception' || $_SESSION['post'] == 'caissiere' || $_SESSION['post'] == 'other') {
            modern_app_card('CASHIER', 'img/Journal.png', 'cashier/pages/dashboard.php');
            modern_app_card('INVOICES', 'img/fac.JPG', 'reports/factures.php');
            modern_app_card('DATA MANAGER', 'img/income.jpg', 'manager/dashboard.php');
            modern_app_card('PHARMACY', 'img/med.png', 'applications0x.php');
            modern_app_card('LABORATORY', 'img/lab1.png', 'labo/laboratoryx.php');
            modern_app_card('PRICING', 'img/tarif.JPG', 'pricingx.php');
            modern_app_card('HISTORIQUE', 'img/client.JPG', 'clientsx.php');
            modern_app_card('REPORTS', 'img/report.png', 'applications-fichex.php');
            modern_app_card('VERIFICATION', 'https://cdn-icons-png.flaticon.com/512/847/847969.png', 'accessx.php');
            modern_app_card('USERS', 'img/users.png', 'usercontrolx.php');
            modern_app_card('CONSUMABLES', 'img/cons-image.png', 'consum-recx.php');
          } else if ($_SESSION['post'] == 'admin') {
            modern_app_card('CASHIER', 'img/Journal.png', 'journalx.php');
            modern_app_card('INVOICES', 'img/fac.JPG', 'reports/factures.php');
            modern_app_card('DATA MANAGER', 'img/income.jpg', 'manager/dashboard.php');
            modern_app_card('PHARMACY', 'img/med.png', 'applications0x.php');
            modern_app_card('LABORATORY', 'img/lab1.png', 'labo/laboratoryx.php');
            modern_app_card('PRICING', 'img/tarif.JPG', 'pricingx.php');
            modern_app_card('HISTORIQUE', 'img/client.JPG', 'clientsx.php');
            modern_app_card('REPORTS', 'img/report.png', 'applications-fichex.php');
            modern_app_card('Medisoft Admin', 'https://cdn-icons-png.flaticon.com/512/847/847969.png', 'settings/dashboard.php');
            modern_app_card('USERS', 'img/users.png', 'usercontrolx.php');
            modern_app_card('CONSUMABLES', 'img/cons-image.png', 'consum-recx.php');
            modern_app_card('CONSULTATION', 'img/consult.png', 'applications1x.php');
          } else {
            modern_app_card('CASHIER', 'img/Journal.png', 'journalx.php');
            modern_app_card('INVOICES', 'img/fac.JPG', 'reports/factures.php');
            modern_app_card('DATA MANAGER', 'img/income.jpg', 'manager/dashboard.php');
            modern_app_card('PHARMACY', 'img/med.png', 'applications0x.php');
            modern_app_card('LABORATORY', 'img/lab1.png', 'labo/laboratoryx.php');
            modern_app_card('PRICING', 'img/tarif.JPG', 'pricingx.php');
            modern_app_card('HISTORIQUE', 'img/client.JPG', 'clientsx.php');
            modern_app_card('REPORTS', 'img/report.png', 'applications-fichex.php');
            modern_app_card('USERS', 'img/users.png', 'usercontrolx.php');
            modern_app_card('CONSUMABLES', 'img/cons-image.png', 'consum-recx.php');
            modern_app_card('CONSULTATION', 'img/consult.png', 'applications1x.php');
          }
          ?>
                </div>
            </div>
        </div>
    </div>

    <?php include(__DIR__ . '/foot.php'); ?>
    <?php
  function stock_out_alert()
  {
    if ($_SESSION['post'] == 'nurse' || $_SESSION['post'] == 'pharmacist') {
      echo '<div style="border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">';
      echo '<iframe src="iframe.php" style="width: 100%; height: 400px; border: none;"></iframe>';
      echo '</div>';
    } else {
      echo '<div class="text-center p-4">';
      echo '<i class="fas fa-hospital-alt" style="font-size: 3rem; color: #667eea; margin-bottom: 1rem;"></i>';
      echo '<h6 style="color: #2d3748;">Medisoft HIS</h6>';
      echo '<p class="text-muted small">Hospital Information System</p>';
      echo '</div>';
    }
  }
  ?>