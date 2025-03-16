<form method="POST" action="/register">
  <div class="row g-3 mx-1 rounded">
    <div id="documentNumberContainer" class="position-relative col-md-3">
      <input type="text" name="documentNumber" id="documentNumber" oninput="fetchClientByNida(this.value)" placeholder="e.g., 1193000000000" maxlength="16" class="form-control border border-secondary mb-2" required>
      <ul id="suggestionsClientByNida" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></ul>
    </div>
    <div class="col-md-3">
      <input type="text" name="documentNumber" id="documentNumber" oninput="fetchClientByName(this.value)" placeholder="search by name or fullname" class="form-control border border-secondary mb-2" required>
      <ul id="suggestionsClientByName" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></ul>
    </div>
    <div class="col-md-2">
      <input type="text" name="documentNumber" id="documentNumber" oninput="fetchClientByUPID(this.value)" placeholder="e.g., 240113-0022-9088" class="form-control border border-secondary mb-2" required>
      <ul id="suggestionsList" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></ul>
    </div>
    <div class="col-md-2">
      <input type="text" name="documentNumber" id="documentNumber" oninput="fetchClientByCode(this.value)" placeholder="e.g., 453" class="form-control border border-secondary mb-2" required>
      <ul id="suggestionsList" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></ul>
    </div>
  </div>
  <div class="col-md-4">
    <label class="form-label h4"></label>
    <select id="insuranceSelect" name="insurance_id" class="form-control border border-secondary mb-2">
      <option value="">Select Insurance</option>
      <?php foreach ($insurances as $insurance): ?>
        <option value="<?= $insurance['id']; ?>"><?= $insurance['insurance']; ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="d-flex">
    <div class="col-md-5">
      <label class="form-label h4">Old Case</label>
      <input type="number" name="district" class="form-control border border-secondary mb-2">
    </div>
    <div class="col-md-5">
      <label class="form-label h4">Date</label>
      <input type="number" name="sector" class="form-control border border-secondary mb-2">
    </div>
    <div class="col-md-2">
      <label class="form-label h4">.</label>
      <button type="submit" class="form-control btn btn-primary">OK</button>
    </div>
  </div>
  <div id="nidaUpidFields" class="d-flex gap-3">
    <div id="nidaField" class="col-md-4" style="display: none;">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2">
    </div>
    <div id="upidField" class="col-md-3" style="display: none;">
      <label class="form-label h4">UPID</label>
      <input type="text" name="upid" class="form-control border border-secondary mb-2">
    </div>
  </div>

</form>