<div class="container-fluid">
  <div class="card-body">
    <form action="##" method="post">
      <div class="row mb-3">
        <div class="col-md-4">
          <label for="weight">Poids en Kilos/Weight in Kg</label>
          <input type="number" class="form-control" id="weight" name="weight" required>
        </div>
        <div class="col-md-4">
          <label for="gestity">Gestité/Gestity</label>
          <select id="gestity" name="gestity" required class="form-control">
            <option value="" disabled selected>-- Select Gestité --</option>
            <?php
            for ($k = 0; $k <= 20; $k++) {
              echo "<option value=\"$k\">$k</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="parity">Parité/Parity</label>
          <select id="parity" name="parity" required class="form-control">
            <option value="" disabled selected>-- Select Parité --</option>
            <?php
            for ($b = 0; $b <= 20; $b++) {
              echo "<option value=\"$b\">$b</option>";
            }
            ?>
          </select>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label for="DDR">DDR/LMP:</label>
          <input type="date" class="form-control" id="DDR" name="DDR" required>
        </div>
        <div class="col-md-4">
          <label for="DPA">DPA/EDD:</label>
          <input type="date" class="form-control" id="DPA" name="DPA" required>
        </div>
        <div class="col-md-4">
          <label for="gest_age">Âge gestationnel en semaines/Gestational age in weeks:</label>
          <input type="text" id="gest_age" name="gest_age" class="form-control" inputmode="numeric"
            pattern="^([7-9]|[1-8][0-9]|90)$" required placeholder="Enter weeks (7-90)">
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label for="bp">Tension artérielle/Blood pressure</label>
          <input type="text" class="form-control" id="bp" name="bp" required>
        </div>
        <div class="col-md-4">
          <label for="bpm">BCF/Fetal Heart Rate</label>
          <select id="bpm" name="bpm" required class="form-select">
            <option value="">-- Select Heart Rate --</option>
            <?php
            for ($i = 60; $i <= 200; $i++) {
              echo "<option value=\"$i\">$i</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="Foetus">Présentation du foetus / Foetus presentation</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="Foetus" id="Cephalic" value="C" required>
            <label for="Cephalic"> C</label>
            <input class="p-2 mx-2" type="radio" name="Foetus" id="Breech" value="B" required>
            <label for="Breech"> B</label>
            <input class="p-2 mx-2" type="radio" name="Foetus" id="Transverse" value="T" required>
            <label for="Transverse"> T</label>
          </div>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label for="cs_count">Nombre de césarienne/Number of C/section</label>
          <select id="cs_count" name="cs_count" required class="form-select">
            <option value="" disabled selected>-- Select Number of C/Sections --</option>
            <?php
            for ($j = 0; $j <= 10; $j++) {
              echo "<option value=\"$j\">$j</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="last_birth_date">Date de naissance du dernier né/Date of birth for last born</label>
          <input type="date" class="form-control" id="last_birth_date" name="last_birth_date" required>
        </div>
        <div class="col-md-4">
          <label for="term">Terme de la grossesse / Term of Pregnancy</label>
          <select class="form-select" id="term" name="term" required>
            <option value="" disabled selected>-- Select Term --</option>
            <option value="1st Trimester">Accouchement à terme (37-42 semaines)</option>
            <option value="2nd Trimester">Prématuré (moins de 37 semaines)</option>
            <option value="3rd Trimester">Post-terme (plus de 42 semaines)</option>
          </select>
        </div>
      </div>

      <div class="text-end">
        <button type="submit" class="btn btn-warning">Proceed</button>
      </div>
    </form>
  </div>
</div>
