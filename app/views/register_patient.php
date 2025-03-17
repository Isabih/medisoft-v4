<form method="POST" action="/register">
  <div class="row g-3 mx-1 rounded mb-2">
    <div id="documentNumberContainer" class="position-relative col-md-5">
      <input type="text" name="documentNumber" id="documentNumber" oninput="fetchClientByAny(this.value)" placeholder="search by Code / NIDA / UPID / Fullname" maxlength="16" class="form-control border border-secondary mb-2" required>
      <ul id="suggestionsClientByNida" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></ul>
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

  <div id="nidaUpidFields" class="col-12" style="display: none;">
    <div class="d-flex">
      <div class="col-md-6">
        <label class="form-label h4">NIDA</label>
        <input type="text" name="nida" class="form-control border border-secondary mb-2" required>
      </div>
      <div class="col-md-5">
        <label class="form-label h4">UPID</label>
        <input type="text" name="upid" class="form-control border border-secondary mb-2" required>
      </div>
    </div>
    <div class="d-flex">
      <div class="col-md-4">
        <label class="form-label h4">Beneficiary Name</label>
        <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" required>
      </div>
      <div class="col-md-2">
        <label class="form-label h4">Age</label>
        <input type="number" name="age" class="form-control border border-secondary mb-2" required>
      </div>
      <div class="col-md-2">
        <label class="form-label h4">Age</label>
        <input type="number" name="age" class="form-control border border-secondary mb-2" required>
      </div>
      <div class="col-md-2">
        <label class="form-label h4">Age</label>
        <input type="number" name="age" class="form-control border border-secondary mb-2" required>
      </div>

    </div>
    <div class="d-flex">
      <div class="col-md-3">
        <label class="form-label h4">Sex</label>
        <select name="sex" class="form-control border border-secondary mb-2">
          <option value="1">Male</option>
          <option value="2">Female</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label h4">Phone</label>
        <input type="text" name="tel" class="form-control border border-secondary mb-2">
      </div>
      <div class="col-md-4">
        <label class="form-label h4">Num affil</label>
        <input type="text" name="insu_client_id" class="form-control border border-secondary mb-2">
      </div>
    </div>
    <div class="d-flex">
      <div class="col-md-6">
        <label class="form-label h4">Prisoner</label>
        <select name="prisoner" class="form-control border border-secondary mb-2">
          <option value="0">No</option>
          <option value="1">Yes</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label h4">Disability</label>
        <select name="disability" class="form-control border border-secondary mb-2">
          <option value="0">No</option>
          <option value="1">Yes</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label h4">Service</label>
        <select name="service_id" class="form-control border border-secondary mb-2">
          <?php foreach ($services as $service): ?>
            <option value="<?= $service['id']; ?>"><?= $service['service']; ?></option>
          <?php endforeach; ?>
        </select>
      </div>



      <div class="col-12 mt-4">
        <button type="submit" class="btn btn-primary">Submit</button>
      </div>
    </div>
    <div class="d-flex">
      <div class="col-md-3">
        <label class="form-label h4">District</label>
        <input type="number" name="district" class="form-control border border-secondary mb-2">
      </div>
      <div class="col-md-3">
        <label class="form-label h4">Sector</label>
        <input type="number" name="sector" class="form-control border border-secondary mb-2">
      </div>
      <div class="col-md-3">
        <label class="form-label h4">Cellule</label>
        <input type="number" name="cellule" class="form-control border border-secondary mb-2">
      </div>
      <div class="col-md-3">
        <label class="form-label h4">Village</label>
        <input type="number" name="village" class="form-control border border-secondary mb-2">
      </div>
    </div>
  </div>
</form>