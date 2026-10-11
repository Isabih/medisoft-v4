<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../fragments/head.php'); ?>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @media print {
      .no-print { display: none !important; }
      body { background: white !important; }
    }
    
    /* Loading animation */
    .loader {
      border: 4px solid #f3f4f6;
      border-top: 4px solid #3b82f6;
      border-radius: 50%;
      width: 40px;
      height: 40px;
      animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    
    .fade-in {
      animation: fadeIn 0.5s ease-in;
    }
    
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
  </style>
</head>
<body class="bg-gray-50 min-h-screen">
  <?php
  error_reporting(E_ERROR | E_PARSE);
  include('../../link.php');
  
  $choice = isset($_POST['item']) ? $_POST['item'] : '';
  $date = isset($_POST['date']) ? $_POST['date'] : '';
  ?>

  <div class="container mx-auto px-4 py-6">
    <!-- Header Section -->
    <div class="bg-white rounded-lg shadow-lg mb-6 overflow-hidden fade-in">
      <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4">
        <div class="flex justify-between items-center">
          <div class="text-white">
            <h1 class="text-2xl font-bold flex items-center">
              <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
              </svg>
              Report Generator
            </h1>
            <p class="text-indigo-100 mt-1">Loading your requested report...</p>
          </div>
          <button onclick="window.print()" class="no-print bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-4 py-2 rounded-lg font-medium transition-all duration-200 flex items-center space-x-2 backdrop-blur-sm">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-2a2 2 0 00-2-2H9a2 2 0 00-2 2v2a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
            </svg>
            <span>Print</span>
          </button>
        </div>
      </div>
      
      <!-- Report Info -->
      <div class="px-6 py-4 bg-gradient-to-r from-indigo-50 to-purple-50 border-b">
        <div class="flex flex-wrap items-center justify-center space-x-6 text-sm">
          <div class="flex items-center space-x-2">
            <div class="w-3 h-3 bg-indigo-500 rounded-full"></div>
            <span class="font-semibold text-gray-700">Report Type:</span>
            <span class="text-indigo-800 font-bold capitalize">
              <?php 
              if ($choice == 'souche') {
                  echo 'Souche Report';
              } else {
                  echo 'Standard Report';
              }
              ?>
            </span>
          </div>
          <?php if (!empty($date)): ?>
          <div class="flex items-center space-x-2">
            <div class="w-3 h-3 bg-purple-500 rounded-full"></div>
            <span class="font-semibold text-gray-700">Date:</span>
            <span class="text-purple-800 font-bold">
              <?php echo date('F j, Y', strtotime($date)); ?>
            </span>
          </div>
          <?php endif; ?>
          <div class="flex items-center space-x-2">
            <div class="w-3 h-3 bg-green-500 rounded-full animate-pulse"></div>
            <span class="font-semibold text-gray-700">Status:</span>
            <span class="text-green-800 font-bold">Processing</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Loading Indicator -->
    <div class="no-print bg-white rounded-lg shadow-lg p-8 mb-6 fade-in">
      <div class="flex items-center justify-center space-x-4">
        <div class="loader"></div>
        <div class="text-gray-600">
          <p class="font-medium">Generating report...</p>
          <p class="text-sm text-gray-500">Please wait while we process your request</p>
        </div>
      </div>
    </div>

    <!-- Report Content Container -->
    <div class="bg-white rounded-lg shadow-lg overflow-hidden fade-in" id="report-content">
      <div class="p-6">
        <?php
        // Validate inputs
        if (empty($choice)) {
            ?>
            <div class="text-center py-12">
              <svg class="w-16 h-16 text-red-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
              </svg>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Error: Missing Parameters</h3>
              <p class="text-gray-500 mb-4">Required report parameters are missing. Please go back and try again.</p>
              <button onclick="history.back()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium transition-colors duration-200">
                Go Back
              </button>
            </div>
            <?php
        } else {
            // Process the report based on choice
            try {
                if ($choice == 'souche') {
                    // Include souche report
                    if (file_exists('../../souche_loader.php')) {
                        include('../../souche_loader.php');
                    } else {
                        throw new Exception('Souche report file not found');
                    }
                } else {
                    // Include standard report
                    if (file_exists('../../releve.php')) {
                        include('../../releve.php');
                    } else {
                        throw new Exception('Standard report file not found');
                    }
                }
            } catch (Exception $e) {
                ?>
                <div class="text-center py-12">
                  <svg class="w-16 h-16 text-red-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                  <h3 class="text-lg font-medium text-gray-900 mb-2">Report Generation Error</h3>
                  <p class="text-gray-500 mb-4"><?php echo htmlspecialchars($e->getMessage()); ?></p>
                  <div class="space-x-4">
                    <button onclick="location.reload()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium transition-colors duration-200">
                      Retry
                    </button>
                    <button onclick="history.back()" class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg font-medium transition-colors duration-200">
                      Go Back
                    </button>
                  </div>
                </div>
                <?php
            }
        }
        ?>
      </div>
    </div>

    <!-- Footer -->
    <div class="mt-6 bg-white rounded-lg shadow p-4 fade-in">
      <div class="flex justify-between items-center text-sm text-gray-500">
        <div class="flex items-center space-x-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
          </svg>
          <span>Report generated automatically</span>
        </div>
        <div>
          <span class="font-medium">Generated:</span> <?php echo date('F j, Y \a\t g:i A'); ?>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Hide loading indicator after page loads
    window.addEventListener('load', function() {
      setTimeout(function() {
        const loader = document.querySelector('.no-print .loader');
        if (loader && loader.closest('.no-print')) {
          loader.closest('.no-print').style.display = 'none';
        }
      }, 1000);
    });

    // Add smooth transitions
    document.addEventListener('DOMContentLoaded', function() {
      const elements = document.querySelectorAll('.fade-in');
      elements.forEach((el, index) => {
        el.style.animationDelay = (index * 0.1) + 's';
      });
    });
  </script>
</body>
</html>