<!-- ===========================title============================================ -->
<table border="0" class="ml-4 mb-1 " cellspacing="0" cellpadding="0" style="width:95%;">
  <col width="81" />
  <col width="100" />
  <col width="92" />
  <col width="107" />
  <col width="85" />
  <col width="102" />
  <col width="132" />
  <col width="95" />
  <tr>
    <th colspan="8" width="381">RWANDA SOCIAL SECURITY BOARD (RSSB) </th> <br>
  </tr>
  <tr>
    <th colspan="8" width="449">Community Based Health Insurance (CBHI)</th>
  </tr>
  <tr>
    <th colspan="2">Tel: 4044</th>
    <th colspan="6"></th>
  </tr>
  <tr>
    <th></th>
    <th></th>
    <th></th>
    <th></th>
    <th colspan="6" width="549">HEALTH CARE INVOICE/FACTURE POUR SOINS DE SANTE
      Nº<?php echo '<u><b style="color:#07B029; font-size:22px">&nbsp;' . htmlspecialchars($voucher) . '</b></u><i><font color="blue">&nbsp;&nbsp;CODE:' . htmlspecialchars($patient['patient_id']) . '</font></i><br>'; ?>
    </th>
  </tr>
</table>
<!-- ==========================end title========================================= -->

<!-- ====================HEALTH FACILITY INFORMATION============================= -->
<table border="0" class="mt-2 ml-4" style="border:0px solid #000; width:95%">
  <thead>
    <tr class="table-secondary">
      <th scope="col" colspan="14">I. HEALTH FACILITY INFORMATION/INFORMATION SUR LA FORMATION</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <th scope="row" colspan="5">Health facility name/Nom de la formation sanitaire: <?php echo strtoupper($health_center); ?> HC </th>
      <th style="width:16%;" colspan="5">
        
      </th>
      <th style="width:6%;"></th>
      <th style="width:30%;" colspan="4"></th>
    </tr>

    <tr>
      <th scope="row" style="width: 22%;" colspan="4">District name/Nom du District: <?php echo strtoupper($district); ?></th>
      <th style="width:6%;"></th>
      <th style="width:20%;" colspan="3">ID Number (FOSAID):<?php echo strtoupper($address['fosaid']); ?> </th>
      <th style="width:18%;color:#3e8e41;" colspan="5">Receptionist: <?php echo $receiver;   ?></th>

    </tr>
    <tr>
      <th scope="row" style="width: 32%;" colspan="">Type of health facility/Type de formation sanitaire:</th>
      <th class="align-right" style="width:6%;"> HC/CS</th>
      <th style="width:6%;">
        <table border="1" class=" mt-1 ml-1">
          <tr>
            <th style="width:20px;"> <?php echo '&nbsp;<b>&#10004;</b>'; ?> </th>
          </tr>
        </table>
      </th>
      <th style="width:6%;">HP/PS</th>
      <th style="width:6%;">
        <table border="1" class=" mt-1 ml-1">
          <tr>
            <th style="width:20px;"> &nbsp;&nbsp; </th>
          </tr>
        </table>
      </th>
      <th colspan="8"></th>
    </tr>
  </tbody>
</table>
<!-- =======================END HEALTH FACILITY INFORMATION====================== -->