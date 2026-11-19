<!-- ============================PATIENT INFORMATION================================ -->
<table class="ml-4 mr-2 mt-1" style="border-collapse:collapse; border:2px solid #000; width:95%" cellpadding="0"
  cellspacing="0" border="1">
  <tr style="border:2px solid #000;">
    <th style="padding-left:1px;" colspan="5">
      <div style="background-color:#CCC;"><strong>II. PATIENT INFORMATION/INFORMATION SUR LE PATIENT</strong></div>
      <table border="1" class="border border-white" style="width:100%;" cellspacing="0" cellpadding="0">
        <col width="81" />
        <col width="100" />
        <col width="92" />
        <col width="107" />
        <col width="85" />
        <col width="68" />
        <col width="102" />
        <col width="95" />
        <tr>
          <th colspan="3" style="width:57%;">Name Head of the Household/Nom du chef de
            ménage:<u><b><?php echo strtoupper(htmlspecialchars($patient['chef'])); ?></b></u>
          </th>
          <th>
            ID Number:
          </th>
          <th colspan="3" width="449">
            <table border="1" class=" mt-1 ml-1">
              <tr class="border border-left-0 border-right-0 border-bottom-0">
                <th style="width:280px;"> <?php echo '&nbsp;' . htmlspecialchars($patient['insurance_code']); ?> </th>
              </tr>
            </table>
          </th>
        </tr>
        <tr>
          <th></th>
          <th></th>
          <th></th>
          <th></th>
          <th></th>
          <th></th>
          <th></th>
          <th></th>
        </tr>
        <tr>
          <th colspan="3"></th>
          <th colspan="2">Application Number (if no ID):</th>
          <th colspan="2">
            <table border="1" class=" mt-1 ml-1">
              <tr class="border border-left-0 border-right-0 border-bottom-0">
                <th style="width:180px;"> &nbsp;&nbsp; </th>
              </tr>
            </table>
          </th>
        </tr>
        <tr>
          <th colspan="3">Beneficiary name/Nom du
            bénéficiaire:<b><u><?php echo '&nbsp;' . strtoupper(htmlspecialchars($patient['beneficiary'])); ?></u></b></th>
          <th colspan="" style="width:14%;">ID Number : <br> (If exists)
          </th>
          <th colspan="2">
            <table border="1" class=" mt-1 ml-1">
              <tr class="border border-left-0 border-right-0 border-bottom-0">
                <th style="width:280px;"> <?php echo '&nbsp;' . htmlspecialchars($patient['famille'] ?? ''); ?> </th>
              </tr>
            </table>
          </th>
        </tr>
        <tr>
          <th></th>
          <th></th>
          <th></th>
          <th></th>
          <th></th>
          <th></th>
          <th></th>
          <th></th>
        </tr>
      </table>
      <table border="1" class="border border-white mb-3" style="width:100%;">
        <tr>
          <th colspan="1" style="width:33%;">Catchment area/Zone de
            rayonnement:&nbsp;&nbsp;&nbsp;&nbsp; Z
          </th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;">
                  <?php if (htmlspecialchars($patient['department_aff']) == 'Z') {
                    echo '<b>&nbsp;&#10004;</b>';
                  } else {
                    echo '&nbsp;&nbsp;';
                  } ?>
                </th>
              </tr>
            </table>
          </th>
          <th colspan="">HZ</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;">
                  <?php if (htmlspecialchars($patient['department_aff']) == 'HZ') {
                    echo '<b>&nbsp;&#10004;</b>';
                  } else {
                    echo '&nbsp;&nbsp;';
                  } ?>
                </th>
              </tr>
            </table>
          </th>
          <th colspan="">HD</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;">
                  <?php if (htmlspecialchars($patient['department_aff']) == 'HD') {
                    echo '<b>&nbsp;&#10004;</b>';
                  } else {
                    echo '&nbsp;&nbsp;';
                  } ?>
                </th>
              </tr>
            </table>
          </th>
          <th colspan="7" style="width:40%;">
            &nbsp;&nbsp;&nbsp;Telephone number/Numéro de
            téléphone:<?php if (htmlspecialchars($patient['tel']) !== '') {
                        echo '&nbsp;<u><b>' . htmlspecialchars($patient['tel']) . '</b></u>';
                      } else {
                        echo '________________';
                      } ?>
          </th>
        </tr>
        <tr>
          <th colspan="">Sex/Sexe:</th>
          <th colspan=""> Female</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;">
                  <?php if (htmlspecialchars($patient['sex']) == 2) {
                    echo '&nbsp;<b>&#10004;</b>';
                  } else {
                    echo '&nbsp;&nbsp;';
                  } ?>
                </th>
              </tr>
            </table>
          </th>
          <th colspan="">Male</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;">
                  <?php if (htmlspecialchars($patient['sex']) == 1) {
                    echo '&nbsp;<b>&#10004;</b>';
                  } else {
                    echo '&nbsp;&nbsp;';
                  } ?>
                </th>
              </tr>
            </table>
          </th>
          <th></th>
          <th colspan="6" style="width:34%;">
            &nbsp;&nbsp;&nbsp;Ubudehe category/Catégorie Ubudehe (1, 2, 3 or 4):
          </th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:30px;">
                  <center> <?php echo htmlspecialchars($patient['categorie']); ?> </center>
                </th>
              </tr>
            </table>
          </th>
        </tr>
        <tr>
          <th colspan="6" style="width:47%;">Age:&nbsp;&nbsp;<b><?php echo htmlspecialchars($patient['age']); ?></b></th>
          <th colspan="">
            &nbsp;&nbsp;&nbsp;&nbsp;Prisonner/Prisonnier:
          </th>
          <th colspan="">
            Yes
          </th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;">
                  <?php if (htmlspecialchars($patient['prisoner']) == 1) {
                    echo '<b>&nbsp;&#10004;</b>';
                  } else {
                    echo '&nbsp;&nbsp;';
                  } ?>
                </th>
              </tr>
            </table>
          </th>
          <th colspan="">
            NO
          </th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;">
                  <?php if (htmlspecialchars($patient['prisoner']) == 0) {
                    echo '<b>&nbsp;&#10004;</b>';
                  } else {
                    echo '&nbsp;&nbsp;';
                  } ?>
                </th>
              </tr>
            </table>
          </th>
          <th colspan="" style="width:35px;"></th>
          <th colspan="" style="width:20px;"> </th>
        </tr>
      </table>
    </th>
  </tr>
</table>
<!-- ===========================END PATIENT INFORMATION ===========================  -->