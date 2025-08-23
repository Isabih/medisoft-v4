<form method="POST" action="/register">
  <div class="row g-3 mx-1 rounded mb-2">
    <div id="documentNumberContainer" class="position-relative col-md-3">
      <input type="text" name="documentNumber" id="documentNumber" oninput="fetchClientByNida(this.value)" placeholder="e.g., 1193000000000" maxlength="16" class="form-control border border-secondary mb-2" required>
      <ul id="suggestionsClientByNida" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></ul>
    </div>
    <div class="col-md-3">
      <input type="text" name="bene" id="bene" oninput="fetchClientByName(this.value)" placeholder="search by name or fullname" class="form-control border border-secondary mb-2" required>
      <ul id="suggestionsClientByName" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></ul>
    </div>
    <div class="col-md-2">
      <input type="text" name="upid" id="upid" oninput="fetchClientByUPID(this.value)" placeholder="e.g., 240113-0022-9088" class="form-control border border-secondary mb-2" required>
      <ul id="suggestionsClientByUPID" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></ul>
    </div>
    <div class="col-md-2">
      <input type="text" name="code" id="code" oninput="fetchClientByCode(this.value)" placeholder="e.g., 453" class="form-control border border-secondary mb-2" required>
      <ul id="suggestionsClientByCode" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></ul>
    </div>
  </div>
  <div class="row g-3 mx-1 rounded">
    <div class="col-md-3">
      <input type="date" name="date" value="<?= date('Y-m-d'); ?>" class="form-control border border-secondary mb-2">
    </div>
    <div class="col-md-3">
      <select id="insuranceSelect" name="insurance_id" class="form-control border border-secondary mb-2">
        <option value="">Select Insurance</option>
        <?php foreach ($insurances as $insurance): ?>
          <option value="<?= $insurance['id']; ?>"><?= $insurance['insurance']; ?></option>
        <?php endforeach; ?>
      </select>
    </div>

  </div>
  <fieldset id="nidaField" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>Mutuel de Sante (CBHI)</legend>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
  </fieldset>
  <fieldset id="nidaField" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>Mutuel de Sante (CBHI)</legend>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
  </fieldset>

  <!-- Mutuel de Sante (CBHI) -->

  <fieldset id="musa" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>Mutuel de Sante (CBHI)</legend>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
  </fieldset>

    <!-- RSSB -->

  <fieldset id="rssb" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>RSSB</legend>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
  </fieldset>

    <!-- MMI -->

  <fieldset id="mmi" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>MMI</legend>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
  </fieldset>
  <fieldset id="nidaField" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>Mutuel de Sante (CBHI)</legend>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
  </fieldset>
  <div class="d-flex">
    <div class="col-md-5">
      <label class="form-label h4">Old Case</label>
      <input type="number" name="district" class="form-control border border-secondary mb-2">
    </div>

    <div class="col-md-2">
      <label class="form-label h4">.</label>
      <button type="submit" class="form-control btn btn-primary">OK</button>
    </div>
  </div>
  <div class="d-flex gap-3">
    <div id="" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
    <div id="upidField" class="col-md-3" style="display: none;">
      <label class="form-label h4">UPID</label>
      <input type="text" name="upid" class="form-control border border-secondary mb-2">
    </div>
  </div>

</form>