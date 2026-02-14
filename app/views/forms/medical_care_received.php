<!-- =========================== DETAILS OF MEDICAL CARE RECEIVED/DETAILS DES SOINS RECUS ============================= -->
<table class="ml-4 mr-2 mt-1" style="border-collapse:collapse; border:2px solid #000; width:95%" cellpadding="0" cellspacing="0" border="1">
  <tr style="border:2px solid #000;">
    <th style="padding-left:1px;" colspan="5">
      <div style="background-color:#CCC;"><strong>III. DETAILS OF MEDICAL CARE RECEIVED/DETAILS DES SOINS RECUS</strong></div>
      <table border="0" class="mt-1 border border-white">
        <tr>
          <th colspan="4">Type of medical visit/Type de visite médicale:</th>
          <th colspan="15"> </th>
        </tr>
        <tr>
          <?php
          if (!empty($client_id)) {
          ?>
            <th colspan="">Outpatient/Ambulatoire</th>
            <th colspan="">
              <table border="1" class=" mt-1 ml-1">
                <tr>
                  <th style="width:20px;">
                    <?php
                    if ($hospitalisation === false) {
                      echo '&nbsp;<b>&#10004;</b>';
                    } else {
                      echo '&nbsp;&nbsp;';
                    }
                    ?>
                  </th>
                </tr>
              </table>
            </th>
            <th colspan="">Inpatient/Hospitalisation</th>
            <th colspan="">
              <table border="1" class=" mt-1 ml-1">
                <tr>
                  <th style="width:20px;">
                    <?php
                    if ($hospitalisation === true) {
                      echo '&nbsp;<b>&#10004;</b>';
                    } else {
                      echo '&nbsp;&nbsp;';
                    }
                    ?>
                  </th>
                </tr>
              </table>
            </th>
            <th colspan="15"></th>
          <?php
          }
          ?>
        </tr>
        <tr>
          <th colspan="">Disease episode/Episode de la maladie:</th>
          <th colspan=6> </th>
        </tr>
        <tr>
          <th colspan="">New case/Nouveaux cas</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;">
                  <?php if ($hasNewOldCase === false) {
                    echo '&nbsp;<b>&#10004;</b>';
                  } else {
                    echo '&nbsp;&nbsp;';
                  } ?>
                </th>
              </tr>
            </table>
          </th>
          <th colspan="">Old case/Ancien cas</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;">
                  <?php if ($hasNewOldCase === true) {
                    echo '&nbsp;<b>&#10004;</b>';
                  } else {
                    echo '&nbsp;&nbsp;';
                  } ?>
                </th>
              </tr>
            </table>
          </th>
          <th colspan="5"> </th>
        </tr>
        <tr>
          <th colspan="">Purpose of the visit/Motif de la visite:</th>
          <th colspan="6"></th>
        </tr>
        <tr>
          <th colspan=""> Natural disease/Maladie naturelle</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;"> &nbsp;&nbsp; </th>
              </tr>
            </table>
          </th>
          <th colspan="">Occupational disease/Maladie professionelle</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;"> &nbsp;&nbsp; </th>
              </tr>
            </table>
          </th>
          <th colspan="5"> </th>
        </tr>
        <tr>
          <th colspan="">Road traffic accident/Accident de la circulation</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;"> &nbsp;&nbsp; </th>
              </tr>
            </table>
          </th>
          <th colspan="">Work accident/Accident de travail</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;"> &nbsp;&nbsp; </th>
              </tr>
            </table>
          </th>
          <th colspan="">Other/Autre</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;"> &nbsp;&nbsp; </th>
              </tr>
            </table>
          </th>
          <th colspan="5"></th>
        </tr>
      </table>
    </th>
  </tr>
</table>

<!-- =========================== END OF DETAILS OF MEDICAL CARE RECEIVED/DETAILS DES SOINS RECUS ============================= -->


<center>
  <div style="background-color:#FFF; position:inherit; width:95%; height:437px; border:1px solid #000; margin-left:-5px; font-size: <?= $fontSize ?>;">
    <!-- =========================== DIAGNOSIS/DIAGNOSTIC ============================= -->
    <div style="background-color:#CCC;text-align:left;"><strong>DIAGNOSIS/DIAGNOSTIC</strong></div>

    <?php if (!empty($primaryDiagnoses)): ?>
      <b><i>First</i></b>
      <?php foreach ($primaryDiagnoses as $index => $diag): ?>
        <?= $index > 0 ? ',' : '' ?>
        <i><b>- <span style="color:blue;">
              <?= htmlspecialchars($diag) ?>
            </span></b></i>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($secondaryDiagnoses)): ?>
      <br>
      <b><i>Second</i></b>
      <?php foreach ($secondaryDiagnoses as $index => $diag): ?>
        <?= $index > 0 ? ',' : '' ?>
        <i><b>- <span style="color:blue;">
              <?= htmlspecialchars($diag) ?>
            </span></b></i>
      <?php endforeach; ?>
    <?php endif; ?>

    <!-- =========================== END OF DIAGNOSIS/DIAGNOSTIC ============================= -->
    <table border="1">
      <tr style="border:2px solid #000;">
        <th colspan="2" style="width:75%">Description</th>
        <th>Quantity/Days Quantité/Jour</th>
        <th>Unit cost/ Coût unitaire</th>
        <th>Total cost/ Coût total</th>
      </tr>
      
    </table>

  </div>
</center>