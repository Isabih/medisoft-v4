<div class="container-fluid">
  <div class="card-body">
    <form action="##" method="post">
      <div class="row mb-3">
        <div class="col-md-4">
          <label for="newborn_name">Nom du nouveau-né / Name of newborn</label>
          <input type="text" class="form-control" id="newborn_name" name="newborn_name" required>
        </div>
        <div class="col-md-4">
          <label for="sex">Sexe/Sex (M/F)</label>
          <select class="form-select" id="sex" name="sex" required>
            <option value="" disabled selected>-- Select Sex --</option>
            <option value="M">M</option>
            <option value="F">F</option>
          </select>
        </div>
        <div class="col-md-4">
          <label for="status">État du nouveau né / Newborn status</label>
          <input type="text" class="form-control" id="status" name="status" required>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label for="apgar1">APGAR M1</label>
          <input type="number" class="form-control" id="apgar1" name="apgar1" min="0" max="10" required>
        </div>
        <div class="col-md-4">
          <label for="apgar5">APGAR 5 M</label>
          <input type="number" class="form-control" id="apgar5" name="apgar5" min="0" max="10" required>
        </div>
        <div class="col-md-4">
          <label for="apgar10">APGAR 10 M</label>
          <input type="number" class="form-control" id="apgar10" name="apgar10" min="0" max="10" required>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label for="live_outcome">Issue du bébé né vivant / Outcome of a live newborn</label>
          <input type="text" class="form-control" id="live_outcome" name="live_outcome" required>
        </div>
        <div class="col-md-4">
          <label>Newborns placed to skin after birth</label>
          <div class="d-flex">
            <input class="form-check-input mx-2" type="radio" name="skin_contact" value="Y" required>
            <label class="form-check-label"> Yes</label>
            <input class="form-check-input mx-2" type="radio" name="skin_contact" value="N" required>
            <label class="form-check-label"> No</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>Cri à la naissance / Cry at birth (Y/N)</label>
          <div class="d-flex">
            <input class="form-check-input mx-2" type="radio" name="cry_at_birth" value="Y" required>
            <label class="form-check-label"> Yes</label>
            <input class="form-check-input mx-2" type="radio" name="cry_at_birth" value="N" required>
            <label class="form-check-label"> No</label>
          </div>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label>Réanimé / Resuscitation actions taken (Y/N)</label>
          <div class="d-flex">
            <input class="form-check-input mx-2" type="radio" name="resuscitated" value="Y" required>
            <label class="form-check-label"> Yes</label>
            <input class="form-check-input mx-2" type="radio" name="resuscitated" value="N" required>
            <label class="form-check-label"> No</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>Réanimé et cri dans 5 minutes / Resuscitated and cried within 5 minutes (Y/N)</label>
          <div class="d-flex">
            <input class="form-check-input mx-2" type="radio" name="cry_5min" value="Y" required>
            <label class="form-check-label"> Yes</label>
            <input class="form-check-input mx-2" type="radio" name="cry_5min" value="N" required>
            <label class="form-check-label"> No</label>
          </div>
        </div>
        <div class="col-md-4">
          <label for="head_circumference">Périmètre crânien / Head circumference (cm)</label>
          <input type="number" class="form-control" id="head_circumference" name="head_circumference" min="10" max="50" required>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-6">
          <label for="height">Taille / Height (cm)</label>
          <input type="number" class="form-control" id="height" name="height" min="20" max="70" required>
        </div>
        <div class="col-md-6">
          <label for="weight">Poids à la naissance / Weight at birth (kg)</label>
          <input type="number" step="0.01" class="form-control" id="weight" name="weight" min="0.5" max="6" required>
        </div>
      </div>

      <div class="text-end">
        <button type="submit" class="btn btn-success">✅ Submit Newborn Info</button>
      </div>
    </form>
  </div>
</div>
