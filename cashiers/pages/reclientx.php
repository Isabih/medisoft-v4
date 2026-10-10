<?php 
error_reporting(E_ERROR | E_PARSE);
include('../../link.php');
session_start();
if(!$_SESSION['valid_user']){
    header("Location: login.php");
    exit;
} 
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../fragments/head.php'); ?>
</head>
<body class="bg-gray-50">
  <div class="flex min-h-screen">
    <?php include('../fragments/sidebar.php'); ?>
    
    <div class="flex-1 flex flex-col">
      <?php include('../fragments/navbar.php'); ?>
      
      <!-- Main Content -->
      <main class="flex-1 p-6">
        <div class="max-w-4xl mx-auto">
          <!-- Page Header -->
          <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Received Clients Report</h1>
            <p class="text-gray-600">Generate reports for clients received by specific users</p>
            <div class="mt-4 h-px bg-gradient-to-r from-blue-500 to-transparent"></div>
          </div>

          <!-- Report Form Card -->
          <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4">
              <h2 class="text-xl font-semibold text-white flex items-center">
                <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
                Report Parameters
              </h2>
            </div>
            
            <div class="p-6">
              <form action="reclients.php" method="post" target="_blank" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                  <!-- User Selection -->
                  <div class="lg:col-span-2">
                    <label for="user" class="block text-sm font-medium text-gray-700 mb-2">
                      Select User
                    </label>
                    <div class="relative">
                      <?php 
                        $products = "SELECT DISTINCT user FROM receipt ORDER BY user ASC";
                        echo '<select id="user" name="user" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors duration-200 appearance-none bg-white">
                              <option value="souche" class="text-gray-500">... Select a User ...</option>';
                        
                        $retval = mysqli_query($link, $products);
                        if(!$retval) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        
                        while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                            echo '<option value="'.$row['user'].'">'.$row['user'].'</option>';
                        }
                        
                        echo '</select>';
                      ?>
                      <!-- Custom dropdown arrow -->
                      <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                      </div>
                    </div>
                  </div>

                  <!-- Date Selection -->
                  <div>
                    <label for="date" class="block text-sm font-medium text-gray-700 mb-2">
                      Report Date
                    </label>
                    <input 
                      type="date" 
                      id="date"
                      name="date" 
                      value="<?php echo date('Y-m-d'); ?>" 
                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors duration-200"
                    >
                  </div>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-center pt-4">
                  <button 
                    type="submit" 
                    class="inline-flex items-center px-8 py-3 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-semibold rounded-lg shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                  >
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Generate Report
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Info Card -->
          <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="flex items-start">
              <svg class="w-5 h-5 text-blue-600 mt-0.5 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
              <div>
                <h3 class="text-sm font-medium text-blue-800 mb-1">Report Information</h3>
                <p class="text-sm text-blue-700">
                  The report will open in a new tab and display all clients received by the selected user on the specified date.
                </p>
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>
  </div>
</body>
</html>