<?php 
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
      
      <div class="p-6">
        <!-- Page Header -->
        <div class="mb-6">
          <h3 class="text-2xl font-bold text-gray-900 mb-2">💰 Caisse par utilisateur</h3>
          <p class="text-gray-600">Rapport des encaissements et dettes par utilisateur et période</p>
        </div>

        <!-- Filter Form -->
        <div class="bg-white rounded-lg shadow-md border border-gray-200 mb-6 overflow-hidden">
          <div class="bg-gradient-to-r from-blue-500 to-blue-600 px-6 py-4">
            <h4 class="text-lg font-semibold text-white">Filtres de recherche</h4>
          </div>
          
          <div class="p-6">
            <form action="usersx.php" method="post" class="space-y-4">
              <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                
                <!-- User Selection -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Utilisateur</label>
                  <?php 
                    $products = "SELECT DISTINCT user FROM receipt ORDER BY user ASC";
                    echo '<select name="user" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white">';
                        $retval = mysqli_query($link,$products);
                        if(! $retval )
                          { die('Could not get data: ' . mysqli_error($link));   }                         
                        while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                                {					 
                          echo'<option value="'.$row['user'].'">'.$row['user'].'</option>';					 					
                                }
                    echo '</select>';   
                  ?>
                </div>
                
                <!-- Date From -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Du</label>
                  <input type="date" name="p1" value="<?php echo date('Y-m-d') ?>" 
                         class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <!-- Date To -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Au</label>
                  <input type="date" name="p2" value="<?php echo date('Y-m-d') ?>" 
                         class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <!-- Submit Button -->
                <div>
                  <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md transition-colors duration-200 shadow-sm hover:shadow-md">
                    <span class="flex items-center justify-center">
                      <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                      </svg>
                      Rechercher
                    </span>
                  </button>
                </div>
                
              </div>
            </form>
          </div>
        </div>

        <!-- Results Table -->
        <div class="bg-white rounded-lg shadow-md border border-gray-200 overflow-hidden">
          <div class="bg-gradient-to-r from-green-500 to-green-600 px-6 py-4">
            <h4 class="text-lg font-semibold text-white">Résultats financiers</h4>
          </div>
          
          <div class="overflow-x-auto">
            <table class="w-full">
              
              <!-- Total Row -->
              <tr class="border-b border-gray-200 hover:bg-gray-50 transition-colors duration-200">
                <td class="px-6 py-4 font-medium text-gray-900 bg-gray-50">
                  <div class="flex items-center">
                    <div class="w-3 h-3 bg-blue-500 rounded-full mr-3"></div>
                    Total des ventes
                  </div>
                </td>
                <td class="px-6 py-4 bg-blue-50 border-l-4 border-blue-500">    
                  <?php	
                    if(isset($_POST['user']))
                      {						 
                          $user=$_POST['user'];
                          $p1=$_POST['p1'];
                          $p2=$_POST['p2'];						 
                          $gtotal=0;
                          $products = "SELECT unitp, qtty FROM receipt WHERE date BETWEEN '$p1' AND '$p2' AND active NOT IN(0,2) AND user='$user'";
                          $retval = mysqli_query($link,$products);
                          if(! $retval )
                            { die('Could not get data: ' . mysqli_error($link)); }                         
                          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                            {			   			 
                              $total2= $row['unitp']*$row['qtty'];
                              $gtotal+=$total2;
                            }
                                                  
                            if ($gtotal>0)
                            echo '<span class="text-2xl font-bold text-blue-700">'.number_format($gtotal).' FRW</span>';
                            else 
                            echo '<span class="text-2xl font-bold text-gray-500">0 FRW</span>'; 					 
                            $t=$gtotal;
                      }
                      else {
                        echo '<span class="text-gray-400 italic">Sélectionnez un utilisateur et une période</span>';
                      }
                  ?>    
                </td>
              </tr>
              
              <!-- Debts Row -->
              <tr class="border-b border-gray-200 hover:bg-gray-50 transition-colors duration-200">
                <td class="px-6 py-4 font-medium text-gray-900 bg-gray-50">
                  <div class="flex items-center">
                    <div class="w-3 h-3 bg-red-500 rounded-full mr-3"></div>
                    Dettes en cours
                  </div>
                </td>
                <td class="px-6 py-4 bg-red-50 border-l-4 border-red-500">    
                  <?php
                    if(isset($_POST['p1'])&&($_POST['p2']))
                    {
                          $user=$_POST['user'];
                          $p1=$_POST['p1'];
                          $p2=$_POST['p2'];						 						 
                          $gtotal=0;
                          $products = "SELECT SUM(reste) AS total_dette FROM dettes2 WHERE date BETWEEN '$p1' AND '$p2' AND user='$user'";
                          $retval = mysqli_query($link,$products);
                          if(! $retval )
                            { die('Could not get data: ' . mysqli_error($link));  }                         
                          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                              {			   			 
                                $total_dettes= $row['total_dette'];
                              }
                            if ($total_dettes>0)
                            echo '<span class="text-2xl font-bold text-red-700">'.number_format($total_dettes).' FRW</span>';
                            else 
                            echo '<span class="text-2xl font-bold text-gray-500">0 FRW</span>'; 
                    }
                    else {
                      echo '<span class="text-gray-400 italic">-</span>';
                    }
                  ?>  
                </td>
              </tr>
              
              <!-- Total Cash Row -->
              <tr class="bg-green-50 border-b-2 border-green-500">
                <td class="px-6 py-6 font-bold text-lg text-gray-900">
                  <div class="flex items-center">
                    <div class="w-4 h-4 bg-green-600 rounded-full mr-3"></div>
                    TOTAL EN CAISSE
                  </div>
                </td>
                <td class="px-6 py-6 bg-green-100 border-l-4 border-green-600">
                  <?php
                    if(isset($_POST['p1'])&&($_POST['p2']))
                      {
                        $caisse=$t+$total_dettes;
                        echo '<div class="flex items-center space-x-2">';
                        echo '<span class="text-3xl font-bold text-green-800">'.number_format($caisse).'</span>';
                        echo '<span class="text-xl font-bold text-green-700">FRW</span>';
                        echo '</div>';
                      }
                      else {
                        echo '<span class="text-gray-400 italic text-xl">Effectuez une recherche</span>';
                      }
                  ?>    
                </td>
              </tr>
              
            </table>
          </div>
          
          <!-- Footer Info -->
          <?php if(isset($_POST['user'])): ?>
          <div class="bg-gray-50 px-6 py-4 border-t">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-2 sm:space-y-0">
              <div class="text-sm text-gray-600">
                <span class="font-medium">Utilisateur:</span> <?php echo $_POST['user']; ?>
              </div>
              <div class="text-sm text-gray-600">
                <span class="font-medium">Période:</span> 
                <?php echo date('d/m/Y', strtotime($_POST['p1'])); ?> - <?php echo date('d/m/Y', strtotime($_POST['p2'])); ?>
              </div>
              <div class="text-sm text-gray-600">
                <span class="font-medium">Généré le:</span> <?php echo date('d/m/Y à H:i'); ?>
              </div>
            </div>
          </div>
          <?php endif; ?>
          
        </div>

        <!-- Help Section -->
        <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
          <div class="flex items-start">
            <div class="flex-shrink-0">
              <svg class="h-5 w-5 text-blue-400 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
              </svg>
            </div>
            <div class="ml-3">
              <h4 class="text-sm font-medium text-blue-800">Information</h4>
              <p class="text-sm text-blue-700 mt-1">
                Ce rapport affiche le total des ventes et des dettes pour un utilisateur spécifique sur une période donnée. 
                Le total en caisse représente la somme des ventes et des dettes.
              </p>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</body>
</html>