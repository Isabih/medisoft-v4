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
          <?php if($transfer !== 'Unknown'){ ?>
          <th colspan=""><th style="font-size:10px;color:blue;">Transfer:&nbsp;&nbsp;&nbsp;</th><th style="font-size:10px;color:blue;">Yes<br/>From: <?php echo $transfer. '<br>' . 'To:' . $to_service . '<br/>Reason: ' . $reason; ?></th></th>          
          <?php }else{ ?>
          <th colspan=""></th>
          <?php } ?>
        </tr>
        <tr>
          <th colspan="">Purpose of the visit/Motif de la visite:</th>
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
