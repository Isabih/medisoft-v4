<?php 
error_reporting(E_ERROR | E_PARSE);
session_start();
if(!$_SESSION['valid_user']){
    header("Location: login.php");
    exit;
} 
?>
<?php
include('../../link.php');
if (isset($_POST["order"])) 
{
$user=$_SESSION['name'];
$prod=$_POST['pro'];
$qtty=$_POST['qtty'];
$deletet=$_POST['order'];
$code=$_POST['client2'];
$id=$_POST['id'];
$type=$_POST['type'];
$unityp=$_POST['unityp'];
$insured=$_POST['insured'];
$date=date('Y-m-d');
$period=date("F-Y", strtotime($date));
 mysqli_query ($link,"DELETE FROM recyclebin WHERE order_id=$deletet");
 
 mysqli_query ($link,"INSERT INTO orders (client_id,item, type, quantity, unityp, period, date, status, insured, user) 
                               VALUES ($id,'$prod', '$type', $qtty, $unityp, '$period', '$date','0', '$insured', '$user')");
}

$tdue=0;
function gaby($insu, $code, $date,$cat)
{
	include('link1.php');	
					  $tottm=0;
					  $tot_insured=0;
					  $tot_not_insured=0;
					  $tot=0;					  					  
					  global $due;
					  global $reason;
					  $due=0;
					 $histo = "SELECT * FROM recyclebin WHERE client_id=$code AND date='$date' AND status=0";// get the date 
                                $retval1 = mysqli_query($con,$histo);
                                    if(! $retval1 )
                                        {
                                      die('Could not get data: ' . mysqli_error($con));
                                        }               
                              while($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
                                       {										 
											   $verified=$row1['verified'];
											   $item=$row1['item'];
											   $type=$row1['type'];
											   $qtty=$row1['quantity'];
											   $order=$row1['order_id'];
											   $unitp=$row1['unityp'];
											   $reason=$row1['reason'];											   
											   $tot=$row1['unityp']*$qtty;
											   
									 if ($insu=='MUSA') 
											    {													
													if($type=='ambulance' && strpos($item, 'TM') !== false)
												       {
												     $qtty=0;
													 mysqli_query($con,"UPDATE orders SET type='TM' WHERE order_id=$order");
												       }													   													
											 }  
											  if ($row1['insured']==1)
													   {											   
												        $tot_insured+=$row1['unityp']*$qtty;
													   }
													   
											  if ($row1['insured']==0)
													   {											   
												        $tot_not_insured+=$row1['unityp']*$qtty;
													   }
											   
											   if ($type=='TM')
													   {
														   $tottm+=$row1['unityp']*$qtty;
													   }													   																					
											   													   
			if($type=='soins' || $type=='ambulance' || $type=='consultation' || $type=='laboratoire' || $type=='hospitalisation')
            {
$produc="SELECT acts.act,recyclebin.quantity,recyclebin.unityp FROM recyclebin,acts WHERE recyclebin.item=acts.act_id AND recyclebin.item='$item' AND recyclebin.client_id='$code' AND recyclebin.date='$date' AND recyclebin.status=0";
        $retv = mysqli_query($con, $produc);
        if(! $retv )
           {  die('Could not get data:' . mysqli_error($con)); }              
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo '-'.$rw['act'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>'; }
			}
								
			 if($type=='med')
            {
$produc="SELECT products.description,recyclebin.quantity,recyclebin.unityp FROM recyclebin,products WHERE recyclebin.item=products.prod_id AND recyclebin.item='$item' AND recyclebin.client_id='$code' AND recyclebin.date='$date' AND recyclebin.status=0";
        $retv = mysqli_query($con, $produc);
        if(! $retv )
           {  die('Could not get data:' . mysqli_error($con)); }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo '-'.$rw['description'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>'; }
			}
									
			if($type=='consommable')
            {
$produc="SELECT consommables.name_consommable,recyclebin.quantity,recyclebin.unityp FROM recyclebin,consommables WHERE recyclebin.item=consommables.id AND recyclebin.item='$item' AND recyclebin.client_id='$code' AND recyclebin.date='$date' AND recyclebin.status=0 AND recyclebin.order_id='$order'";
        $retv = mysqli_query($con, $produc);
        if(! $retv )
           {  die('Could not get data:' . mysqli_error($con)); }    
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {   echo '-'.$rw['name_consommable'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>'; }
			}
									
			if($type=='TM')
            {
$produc="SELECT recyclebin.item,recyclebin.quantity,recyclebin.unityp FROM recyclebin WHERE recyclebin.type='TM' AND recyclebin.item='$item' AND recyclebin.client_id='$code' AND recyclebin.date='$date' AND recyclebin.status=0";
        $retv = mysqli_query($con, $produc);
        if(! $retv )
           {  die('Could not get data:' . mysqli_error($con));  }    
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo '-'.$rw['item'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>'; }
			}
			
			if($type=='Receipt')
            {
$produc="SELECT recyclebin.item,recyclebin.quantity,recyclebin.unityp FROM recyclebin WHERE recyclebin.type='Receipt' AND recyclebin.item='$item' AND recyclebin.client_id='$code' AND recyclebin.date='$date' AND recyclebin.status=0";
        $retv = mysqli_query($con, $produc);
        if(! $retv )
           {  die('Could not get data:' . mysqli_error($con));  }    
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo '-'.$rw['item'].'<br>'; }
			}
			
										} 	   
											   
									if ($insu=='MUSA')	
									  {
										$ticket=$tottm;
										$due=$tot_not_insured;										
									  }
									  elseif ($insu=='PRIVE')									  
									  {
										$due=$tot;										
									  }	
									 else
									   {										   
										$ticket=$tot_insured*($cat/100); 
										$due=$ticket+$tot_not_insured;
									   }																								   																												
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
          <h3 class="text-2xl font-bold text-gray-900 mb-2">🗑️ Articles supprimés par date</h3>
          <p class="text-gray-600">Rapport des articles supprimés avec détails financiers</p>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow-md border border-gray-200 mb-6 overflow-hidden">
          <div class="bg-gradient-to-r from-red-500 to-red-600 px-6 py-4">
            <h4 class="text-lg font-semibold text-white">Filtre par date</h4>
          </div>
          
          <div class="p-6">
            <form action="deletedx.php" method="post" class="flex flex-col sm:flex-row gap-4 items-end">
              <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-2">Date de suppression</label>
                <input type="date" name="p1" value="<?php echo date('Y-m-d') ?>" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500">
              </div>
              <div>
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-6 rounded-md transition-colors duration-200 shadow-sm hover:shadow-md">
                  <span class="flex items-center">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    Rechercher
                  </span>
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Results Table -->
        <div class="bg-white rounded-lg shadow-lg border border-gray-200 overflow-hidden">
          <!-- Table Header -->
          <div class="bg-gradient-to-r from-red-600 to-red-700 px-6 py-4">
            <h4 class="text-xl font-bold text-white text-center">🗑️ ARTICLES SUPPRIMÉS</h4>
          </div>

          <!-- Scrollable Table Container -->
          <div class="max-h-96 overflow-y-auto bg-red-50">
            <table class="w-full">
              <!-- Table Header -->
              <thead class="bg-gray-200 sticky top-0">
                <tr>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700 border-r border-gray-300">No</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700 border-r border-gray-300">CODE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700 border-r border-gray-300">BÉNÉFICIAIRE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700 border-r border-gray-300">ASSURANCE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700 border-r border-gray-300">ARTICLES</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700 border-r border-gray-300">TYPE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700 border-r border-gray-300">
                    <div class="text-sm">TOTAL À PAYER</div>
                    <div class="text-xs text-gray-600">(TM + articles non assurés)</div>
                  </th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700 border-r border-gray-300">RAISON</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">UTILISATEUR</th>
                </tr>
              </thead>
              
              <!-- Table Body -->
              <tbody class="divide-y divide-gray-200">
                <?php
                if(isset($_POST['p1']))
                                     {					 
                					$p1=$_POST['p1'];						
                					 }
                else 
                 {
                 $p1=date('Y-m-d');
                 }
                					   // $p2=$_POST['p2'];
                $i=0;
                $analy = "SELECT  DISTINCT clients.client_id,clients.categorie, clients.beneficiary,clients.insurance, recyclebin.date, recyclebin.type, recyclebin.item, recyclebin.user FROM clients, recyclebin WHERE clients.client_id=recyclebin.client_id AND recyclebin.date='$p1'  ORDER BY recyclebin.time DESC";
                        $retvalanaly = mysqli_query($link,$analy);
                        if(! $retvalanaly )
                           {  die('Could not get data: ' . mysqli_error($link));    }                         
                         while($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC))
                                 {					 
                					 $code=$rowanaly['client_id'];
                					 $codechecker=$code;
                					 $insu=$rowanaly['insurance'];
                					 $date=$rowanaly['date'];
                					 $cat=$rowanaly['categorie'];
                					 $user=$rowanaly['user'];					 
                					 $i++;
                					 if($check!=$codechecker)
                					 {
                					 // Alternate row coloring
                					 $rowClass = $i % 2 == 0 ? 'bg-white' : 'bg-gray-50';
                					 echo '<tr class="' . $rowClass . ' hover:bg-red-50 transition-colors duration-200">';
                					 
                					 echo '<td class="px-4 py-3 font-medium text-gray-900 border-r border-gray-200">' . $i . '</td>';
                                      echo '<td class="px-4 py-3 text-gray-700 border-r border-gray-200">' . $rowanaly['client_id'] . '</td>';
                                      echo '<td class="px-4 py-3 text-gray-700 font-medium border-r border-gray-200">' . $rowanaly['beneficiary'] . '</td>';
                                      
                                      // Insurance with badge styling
                                      $insuranceClass = '';
                                      switch($rowanaly['insurance']) {
                                          case 'MUSA':
                                              $insuranceClass = 'bg-blue-100 text-blue-800';
                                              break;
                                          case 'PRIVE':
                                              $insuranceClass = 'bg-red-100 text-red-800';
                                              break;
                                          default:
                                              $insuranceClass = 'bg-gray-100 text-gray-800';
                                      }
                                      echo '<td class="px-4 py-3 border-r border-gray-200">';
                                      echo '<span class="px-2 py-1 text-xs font-semibold rounded-full ' . $insuranceClass . '">' . $rowanaly['insurance'] . '</span>';
                                      echo '</td>';
                                      
                                      echo '<td class="px-4 py-3 text-sm text-gray-700 border-r border-gray-200">';
                
                					  gaby($insu,$code,$date,$cat);
                					  
                					  echo '</td>';
                					  
                					  // Type with badge styling
                					  echo '<td class="px-4 py-3 border-r border-gray-200">';
                					  echo '<span class="px-2 py-1 text-xs font-medium rounded bg-gray-100 text-gray-700">' . $rowanaly['type'] . '</span>';
                					  echo '</td>';
                					  
                					  // Amount with red styling
                					  echo '<td class="px-4 py-3 font-bold text-red-600 border-r border-gray-200">' . number_format($due) . ' FRW</td>';
                                      echo '<td class="px-4 py-3 text-gray-700 border-r border-gray-200">' . (empty($reason) ? '<span class="text-gray-400">-</span>' : $reason) . '</td>';
                					  echo '<td class="px-4 py-3 text-gray-700">' . $user . '</td>';					  
                					  echo '</tr>';
                					  $tdue+=$due;
                					  $check=$codechecker;
                				 }
                				 }
                ?>
              </tbody>
            </table>
          </div>

          <!-- Empty State -->
          <?php if ($i == 0): ?>
          <div class="text-center py-12">
            <div class="text-gray-400 text-6xl mb-4">📋</div>
            <h3 class="text-lg font-medium text-gray-900 mb-2">Aucun article supprimé</h3>
            <p class="text-gray-500">Aucun article n'a été supprimé à cette date.</p>
          </div>
          <?php endif; ?>

          <!-- Total Footer -->
          <?php if ($tdue >= 1): ?>
          <div class="bg-gradient-to-r from-red-600 to-red-700 px-6 py-4 border-t">
            <div class="flex justify-between items-center">
              <span class="text-white font-medium">Total des montants supprimés:</span>
              <div class="flex items-center space-x-2">
                <span class="text-3xl font-bold text-white"><?php echo number_format($tdue); ?></span>
                <span class="text-xl font-bold text-red-200">FRW</span>
              </div>
            </div>
          </div>
          <?php endif; ?>

          <!-- Info Footer -->
          <div class="bg-gray-50 px-6 py-4 border-t">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-2 sm:space-y-0">
              <div class="text-sm text-gray-600">
                <span class="font-medium">Date consultée:</span> 
                <?php echo isset($_POST['p1']) ? date('d/m/Y', strtotime($_POST['p1'])) : date('d/m/Y'); ?>
              </div>
              <div class="text-sm text-gray-600">
                <span class="font-medium">Nombre d'entrées:</span> <?php echo $i; ?>
              </div>
              <div class="text-sm text-gray-600">
                <span class="font-medium">Rapport généré le:</span> <?php echo date('d/m/Y à H:i'); ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Info Panel -->
        <div class="mt-6 bg-amber-50 border border-amber-200 rounded-lg p-4">
          <div class="flex items-start">
            <div class="flex-shrink-0">
              <svg class="h-5 w-5 text-amber-400 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
              </svg>
            </div>
            <div class="ml-3">
              <h4 class="text-sm font-medium text-amber-800">Information importante</h4>
              <p class="text-sm text-amber-700 mt-1">
                Ce rapport affiche tous les articles supprimés pour la date sélectionnée. 
                Les montants affichés correspondent aux sommes qui auraient été dues (TM + articles non assurés).
              </p>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</body>
</html>