<?php
function generate_upid($existing,$nida,$code,$date)
{
?>
  <form method="POST" action="" class="" name="form1" onsubmit="return stringlength(document.form1.documentNumber,16,16)">
    <h6>Generate UPID for New Patient</h6>
    <!-- Select Document Type: -->
    <label for="documentType"></label>
    <select name="documentType" id="documentType" class="form-control" required>
      <option value="">-- Select Document Type --</option>
      <?php if (isset($existing)): ?>
        <option value="NID">National ID</option>
        <option value="TEMPID">No Document</option>
      <?php else: ?>
        <option value="NID">National ID</option>
        <option value="UPID">UPID</option>
        <option value="NID_APP_NO">NID Application Number</option>
        <option value="NIN">NIN</option>
        <option value="Passport">Passport</option>
        <option value="ForeignerID">Foreigner ID</option>
        <option value="TEMPID">No Document</option>
      <?php endif; ?>
    </select>
    <!-- Enter Document Number: -->
    <label for="documentNumber"></label>
    <?php if (isset($existing)): ?>
      <?php if (strlen($nida) >= 16): ?>
        <input class="form-control" type="text" name="documentNumber" id="documentNumber" value="<?= $nida ?>" placeholder="e.g., 1193000000000" required>
      <?php else: ?>
        <input class="form-control" type="text" name="documentNumber" id="documentNumber" placeholder="e.g., 1193000000000" required>
      <?php endif; ?>
      <input type="hidden" name="code" value="<?= $code ?>">
      <input type="hidden" name="date" value="<?= $date ?>">
    <?php else: ?>
      <input class="form-control" type="text" name="documentNumber" id="documentNumber" placeholder="e.g., 1193000000000" required>
    <?php endif; ?>
    <button type="submit" class="mt-5 btn btn-primary">Generate UPID</button>
  </form>

<?php } ?>