<form method="POST" action="/register">
  <fieldset class="row col-8 g-3 mx-1 rounded">
    <legend>
      <font color=salmon>REGISTER PATIENT</font>
    </legend>
    <div class="col-md-6">
      <label class="form-label h4">NIDA</label>
      <input type="text" name="nida" class="form-control border border-secondary mb-2" required>
    </div>
    <div class="col-md-6">
      <label class="form-label h4">UPID</label>
      <input type="text" name="upid" class="form-control border border-secondary mb-2" required>
    </div>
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
    <div class="col-md-2">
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
      <label class="form-label h4">Insurance</label>
      <select name="insurance_id" class="form-control border border-secondary mb-2">
        <?php foreach ($insurances as $insurance): ?>
          <option value="<?= $insurance['id']; ?>"><?= $insurance['insurance']; ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label h4">Num affil</label>
      <input type="text" name="insu_client_id" class="form-control border border-secondary mb-2">
    </div>
    <div class="col-md-4">
      <label class="form-label h4">Service</label>
      <select name="service_id" class="form-control border border-secondary mb-2">
        <?php foreach ($services as $service): ?>
          <option value="<?= $service['id']; ?>"><?= $service['service']; ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label h4">District</label>
      <input type="number" name="district" class="form-control border border-secondary mb-2">
    </div>
    <div class="col-md-6">
      <label class="form-label h4">Sector</label>
      <input type="number" name="sector" class="form-control border border-secondary mb-2">
    </div>
    <div class="col-md-6">
      <label class="form-label h4">Cellule</label>
      <input type="number" name="cellule" class="form-control border border-secondary mb-2">
    </div>
    <div class="col-md-6">
      <label class="form-label h4">Village</label>
      <input type="number" name="village" class="form-control border border-secondary mb-2">
    </div>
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
    <div class="col-12 mt-4">
      <button type="submit" class="btn btn-primary">Submit</button>
    </div>
  </fieldset>
</form>