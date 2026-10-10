  <table border="0" class="ml-4 mb-3 border border-white" cellspacing="0" cellpadding="0" style="width:95%;">
    <col width="81" />
    <col width="100" />
    <col width="92" />
    <col width="107" />
    <col width="85" />
    <col width="102" />
    <col width="132" />
    <col width="95" />
    <tr>
      <th colspan="6" width="381" style="padding:6px;">

        <!-- FLEX CONTAINER -->
        <div style="display:flex; align-items:center; justify-content:space-between; width:100%;">

          <!-- LEFT SIDE: NAME + SIGNED/NO SIGN -->
          <div class="d-flex">
            Beneficiary name & signature / Nom et signature du bénéficiaire:
            <u><b><?= strtoupper(htmlspecialchars($patient['beneficiary'])) ?></b></u>&nbsp;&nbsp;

            <?php if (!empty($beneficiarySignature['signed'])): ?>
              <span style="color:blue;" id="sign">Signed</span>
            <?php else: ?>
              <span style="color:red;" id="nosign">No Signature</span>
            <?php endif; ?>
            <?php if (!empty($beneficiarySignature['signature_image'])): ?>
              <img id="signature" style="width:120px; height:45px;" src="<?= htmlspecialchars($beneficiarySignature['signature_image']) ?>" />
            <?php endif; ?>
          </div>

          <div>
          </div>

        </div>

      </th>
    </tr>

    <?php
    $treatedNurses = $data['treatedNurses'] ?? [];
    $nurseNames = $treatedNurses['nurseNames'] ?? [];
    $nurseSignature = $treatedNurses['signature_image'] ?? null;
    ?>
    <tr>

      <th colspan="3" width="449">
        Treated By:
        <?= !empty($nurseNames) ? implode(', ', $nurseNames) : 'N/A' ?>

        <?php if ($nurseSignature): ?>
          <img style="width:120px;height:49px;" src="<?= htmlspecialchars($nurseSignature) ?>" />
        <?php endif; ?>
      </th>

      <th colspan="3">
        <?php if ($nurseSignatureImage): ?>
          <img style="width:120px; height:49px;"
            src="<?= htmlspecialchars($nurseSignatureImage) ?>" />
        <?php endif; ?>
      </th>

    </tr>
    <tr>
      <th colspan="4"></th>
      <th colspan="4" style="text-align:left;">
        Approval of CBHI Verification agent/Approbation du Vérificateur CBHI<br />CBHI stamp/Cachet
      </th>
    </tr>
    <tr>
      <th colspan="4" style="text-align:left;">Health facility stamp/Cachet du CS/PS</th>
       <!-- <th colspan="4" style="text-align:left;">Health facility stamp/Cachet du CS/PS <img style="width:150px; height:150px;border:0px solid #f00; position:relative; left:-90px;" src="../../../img/stamp_rukira.png"/></th> -->
      <th colspan="4"></th>
    </tr>
    <tr>
      <th></th>
      <th></th>
      <th></th>
      <th></th>
    </tr>
  </table>