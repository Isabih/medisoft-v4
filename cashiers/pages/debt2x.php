<?php 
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
        <div class="bg-white rounded-lg shadow-lg border border-blue-200 overflow-hidden">
          
          <!-- Header -->
          <div class="bg-gradient-to-r from-blue-500 to-blue-600 px-6 py-4">
            <h2 class="text-xl font-bold text-white">GESTION DES DETTES</h2>
          </div>

          <?php
          include('../../link.php');

          if (isset($_POST['pay'])) {
              $dette = $_POST['dette_id'];
              $reste = $_POST['reste']; 
              $paid = $_POST['paid'];
              $receipt_id = $_POST['receipt_id'];
              $client_id = $_POST['client_id'];
              $cname = $_POST['cname'];
              $pay = $_POST['pay']; 
              $rem = $reste - $pay;
              $date = date('Y-m-d');
              $name = $_SESSION['name'];

              $tpaid = $paid + $pay;

              mysqli_query ($link, "UPDATE dettes2 SET reste = $rem, paid = $tpaid WHERE dette_id = $dette");

              // get the number
              $number = "SELECT receipt_id FROM receipts ORDER BY receipt_id DESC LIMIT 1";
              $retvalmed1 = mysqli_query($link, $number);
              if (! $retvalmed1) {
                  die('Could not get data: ' . mysqli_error($link));
              }    

              while ($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
                  $no = $row['receipt_id'];
              }

              $no = $no + 1;

              mysqli_query ($link, "INSERT INTO receipts (receipt_id, client_id, client_name, item, type, unitp, qtty, receipt_date, user) 
                                    VALUES ('$no', '$client_id', '$cname', 'Remboursement-dette', 'Remboursement', '$pay', '1', '$date', '$name')");
          }

          if (isset($_POST['mid'])) {
              $mid = $_POST['mid']; 
              mysqli_query($link, "DELETE FROM products WHERE prod_id = '$mid'");
          }

          if (isset($_POST['item']) && isset($_POST['unityp'])) {
              $item = $_POST['item']; 
              $assure = $_POST['insured'];
              $type = $_POST['type']; 
              $unityp = $_POST['unityp'];
              $date = date('Y-m-d');
              mysqli_query($link, "INSERT INTO products (description, type, unit_price, date, insured) 
                                   VALUES ('$item', '$type', '$unityp', '$date', '$assure')");
          }
          ?>

          <!-- Table Container -->
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <!-- Table Header -->
              <thead>
                <tr class="bg-gray-100 border-b">
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">No</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">CODE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">NOMS</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">NO. D'IDENTITE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">TELEPHONE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">DISTRICT</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">SECTEUR</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">CELLULE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">VILLAGE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">MONTANT FACTURE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">MONTANT PAYE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">MONTANT EN DETTE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">DATE DE PAYEMENT</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">MONTANT REMBOURSE</th>
                  <th class="px-4 py-3 text-left font-semibold text-gray-700">ACTION</th>
                </tr>
              </thead>
              
              <!-- Table Body -->
              <tbody class="divide-y divide-gray-200">
                <?php 
                $i = 0;
                $tot = 0;
                $med = "SELECT * FROM dettes2, clients WHERE clients.client_id = dettes2.client_id AND reste > 0 ORDER BY dettes2.date DESC";
                $retvalmed = mysqli_query($link, $med);
                if (! $retvalmed) {
                    die('Could not get data: ' . mysqli_error($link));
                }

                while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                    $d = date('Y-m-d');
                    $i++;

                    // Alternate row coloring with Tailwind
                    $rowClass = $i % 2 == 0 ? 'bg-gray-50' : 'bg-white';
                    echo '<tr class="' . $rowClass . ' hover:bg-blue-50 transition-colors duration-200">';
                    echo '<form action="debt2.php" method="post" class="contents">';
                    echo '<td class="px-4 py-3 text-gray-900 font-medium">' . $i . '</td>';
                    echo '<td class="px-4 py-3 text-gray-700">' . (empty($rowmed['client_id']) ? '<span class="text-gray-400">N/A</span>' : $rowmed['client_id']) . '</td>';
                    echo '<td class="px-4 py-3 text-gray-700 font-medium">' . (empty($rowmed['beneficiary']) ? '<span class="text-gray-400">N/A</span>' : $rowmed['beneficiary']) . '</td>';
                    echo '<td class="px-4 py-3 text-gray-700">' . (empty($rowmed['nid']) ? '<span class="text-gray-400">N/A</span>' : $rowmed['nid']) . '</td>';
                    echo '<td class="px-4 py-3 text-gray-700">' . (empty($rowmed['tel']) ? '<span class="text-gray-400">N/A</span>' : $rowmed['tel']) . '</td>';
                    echo '<td class="px-4 py-3 text-gray-700">' . (empty($rowmed['district']) ? '<span class="text-gray-400">N/A</span>' : $rowmed['district']) . '</td>';
                    echo '<td class="px-4 py-3 text-gray-700">' . (empty($rowmed['sector']) ? '<span class="text-gray-400">N/A</span>' : $rowmed['sector']) . '</td>';
                    echo '<td class="px-4 py-3 text-gray-700">' . (empty($rowmed['cell']) ? '<span class="text-gray-400">N/A</span>' : $rowmed['cell']) . '</td>';
                    echo '<td class="px-4 py-3 text-gray-700">' . (empty($rowmed['village']) ? '<span class="text-gray-400">N/A</span>' : $rowmed['village']) . '</td>';
                    echo '<td class="px-4 py-3 text-gray-700 font-medium">' . (empty($rowmed['total']) ? '<span class="text-gray-400">N/A</span>' : number_format($rowmed['total']) . ' RWF') . '</td>';
                    echo '<td class="px-4 py-3 text-green-600 font-medium">' . (empty($rowmed['paid']) ? '<span class="text-gray-400">N/A</span>' : number_format($rowmed['paid']) . ' RWF') . '</td>';
                    echo '<td class="px-4 py-3"><span class="bg-red-600 text-white px-3 py-1 rounded-full text-xs font-bold">' . (empty($rowmed['reste']) ? 'N/A' : number_format($rowmed['reste']) . ' RWF') . '</span></td>';
                    echo '<td class="px-4 py-3 text-gray-700">' . (empty($rowmed['pdate']) ? '<span class="text-gray-400">N/A</span>' : date('d/m/Y', strtotime($rowmed['pdate']))) . '</td>';
                    echo '<td class="px-4 py-3"><input type="number" name="pay" required class="w-24 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm" placeholder="Montant"></td>';
                    echo '<input type="hidden" name="dette_id" value="' . $rowmed['dette_id'] . '">';
                    echo '<input type="hidden" name="receipt_id" value="' . $rowmed['receipt_id'] . '">';
                    echo '<input type="hidden" name="client_id" value="' . $rowmed['client_id'] . '">';
                    echo '<input type="hidden" name="cname" value="' . $rowmed['beneficiary'] . '">';
                    echo '<input type="hidden" name="reste" value="' . $rowmed['reste'] . '">';
                    echo '<input type="hidden" name="paid" value="' . $rowmed['paid'] . '">';
                    echo '<td class="px-4 py-3"><button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition-colors duration-200 text-sm font-medium shadow-sm hover:shadow-md">Payer</button></td>';
                    echo '</form>';
                    echo '</tr>';
                }
                ?>
              </tbody>
            </table>
          </div>

          <!-- Empty State -->
          <?php if ($i == 0): ?>
          <div class="text-center py-12">
            <div class="text-gray-400 text-6xl mb-4">💰</div>
            <h3 class="text-lg font-medium text-gray-900 mb-2">Aucune dette trouvée</h3>
            <p class="text-gray-500">Il n'y a actuellement aucune dette en cours.</p>
          </div>
          <?php endif; ?>

          <!-- Footer with Statistics -->
          <?php if ($i > 0): ?>
          <div class="bg-gray-50 px-6 py-4 border-t">
            <div class="flex justify-between items-center">
              <span class="text-sm text-gray-600">
                Total des dettes: <span class="font-bold text-gray-900"><?php echo $i; ?></span> client(s)
              </span>
              <span class="text-sm text-gray-600">
                Dernière mise à jour: <span class="font-medium"><?php echo date('d/m/Y H:i'); ?></span>
              </span>
            </div>
          </div>
          <?php endif; ?>

        </div>
      </div>

    </div>
  </div>
</body>
</html>