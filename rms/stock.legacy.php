
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Reports Dashboard - Medisoft HIS</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../jquery.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../css/home.css">
  <?php 
  session_start();
  //include(__DIR__ . '/navbar.php'); 
  error_reporting(0|1);
  // include('daily_product_fetch_save.php');
  ?>
  <?php include(__DIR__ . '/../lib/library.php'); ?>

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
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
      height: 1600px;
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
        require __DIR__ . "/../php/header.php";
      createHeaderRMS('home', 'Reports Dashboard', 'Comprehensive reporting and analytics');

      ?>
      </div>

      <div class="row">
        <div class="col-lg-2">
          <div class="sidebar-nav">
            <h5 class="mb-3" style="color: #2d3748;">Report Categories</h5>
            <nav class="nav flex-column">
              <a class="nav-link-side active" href="#" data-target="orders">
                <i class="fas fa-list nav-icon"></i>
                ORDERS
              </a>
              <a class="nav-link-side" href="#" data-target="purchase_order">
                <i class="fas fa-shopping-cart nav-icon"></i>
                PURCHASE ORDER
              </a>
              <!-- <a class="nav-link-side" href="#" data-target="deliveries">
                <i class="fas fa-box nav-icon"></i>
                DELIVERIES
              </a>
              <a class="nav-link-side" href="#" data-target="price_lookup">
                 <i class="fas fa-tags nav-icon"></i>
                PRICES
              </a>
              <a class="nav-link-side" href="#" data-target="load_prices">
                 <i class="fas fa-upload nav-icon"></i>
                LOAD PRICES
              </a>
              <a class="nav-link-side" href="#" data-target="product_master">
                 <i class="fas fa-chart-line nav-icon"></i>
                PRODUCT MASTER
              </a>
              <a class="nav-link-side" href="#" data-target="product_master_review">
                 <i class="fas fa-chart-line nav-icon"></i>
                PRODUCT MASTER REVIEW
              </a> -->
              <a class="nav-link-side" href="#" data-target="delivery_confirmation">
                 <i class="fas fa-truck nav-icon"></i>
                DELIVERY CONFIRMATION
              </a>

            </nav>
          </div>
        </div>

        <div class="col-lg-10">
          <div class="content-panel">
            <iframe id="content-frame" class="content-iframe" src="rms_api_login.php"></iframe>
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
        'purchase_order': 'rms_submit_order.php',
        'orders': 'rms_orders.php',
        'deliveries': 'rms_deliveries.php',
        'price_lookup': 'rms_prices_lookup.php',
        'load_prices': 'rms_load_prices.php',
        'product_master': 'rms_product_master.php',
        'product_master_review': 'product_master_review.php',
        'delivery_confirmation': 'rms_delivery_confirmation.php'
      };

      navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
          e.preventDefault();

          navLinks.forEach(l => l.classList.remove('active'));

          this.classList.add('active');

          const target = this.getAttribute('data-target');
          if (reportUrls[target]) {
            contentFrame.src = reportUrls[target];
          }
        });
      });
    });
  </script>

  <?php include(__DIR__ . '/foot.php'); ?>