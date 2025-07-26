<div class="container-fluid">
  <div class="card-body">
    <form action="##" method="post">
      <div class="row mb-3">
        <div class="col-md-4">
          <label for="gestite">Gestité/Gestity</label>
          <select id="gestite" name="gestite" required class="form-control">
            <option value="" disabled selected>-- Select Gestité --</option>
            <?php for ($k = 0; $k <= 20; $k++) { echo "<option value=\"$k\">$k</option>"; } ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="parity">Parité/Parity</label>
          <select id="parity" name="parity" required class="form-control">
            <option value="" disabled selected>-- Select Parité --</option>
            <?php for ($b = 0; $b <= 20; $b++) { echo "<option value=\"$b\">$b</option>"; } ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="DDR">DDR/LMP</label>
          <input type="date" class="form-control" id="DDR" name="DDR" required>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label for="DPA">DPA/EDD</label>
          <input type="date" class="form-control" id="DPA" name="DPA" required>
        </div>
        <div class="col-md-4">
          <label for="gest_age">Âge gestationnel en semaines/Gestational age in weeks</label>
          <input type="text" id="gest_age" name="gest_age" class="form-control" inputmode="numeric" pattern="^([7-9]|[1-8][0-9]|90)$" required placeholder="Enter weeks (7-90)">
        </div>
        <div class="col-md-4">
          <label for="bpm">BCF/Fetal Heart Rate (bpm)</label>
          <select id="bpm" name="bpm" required class="form-select">
            <option value="">-- Select Heart Rate --</option>
            <?php for ($i = 60; $i <= 200; $i++) { echo "<option value=\"$i\">$i</option>"; } ?>
          </select>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label for="cs_count">Nombre de césarienne/Number of C/section</label>
          <select id="cs_count" name="cs_count" required class="form-select">
            <option value="" disabled selected>-- Select Number of C/Sections --</option>
            <?php for ($j = 0; $j <= 10; $j++) { echo "<option value=\"$j\">$j</option>"; } ?>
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
            <option value="term">A terme (37-42 SA)/Term delivery (37-42 weeks)</option>
            <option value="premature">Prémature (<37 SA)/Premature (<37 weeks)</option>
            <option value="post">Dépassement de terme (>42 SA)/Post term (>42 weeks)</option>
          </select>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label for="delivery_date">Date et heure d'accouchement/Date and time of delivery</label>
          <input type="datetime-local" class="form-control" id="delivery_date" name="delivery_date" required>
        </div>
        <div class="col-md-4">
          <label>Un accompagnant au choix pendant le travail et d'accouchement (Y/N)/Companion of choice during labor and delivery (Y/N)</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="accompany" value="Y" required>
            <label> Yes</label>
            <input class="p-2 mx-2" type="radio" name="accompany" value="N" required>
            <label> No</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>Description du début du travail d'accouchement/Onset of labour</label>
          <input type="text" class="form-control" name="onset_labour" required>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label>Travail prolongé (O/N)/Prolonged or obstructed labour (Y/N)</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="prolonged_labour" value="Y" required>
            <label> Yes</label>
            <input class="p-2 mx-2" type="radio" name="prolonged_labour" value="N" required>
            <label> No</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>Utilisation de l'oxytocine pour l'augmentation des contractions utérines (Y/N)/Use of Oxytocin for labour augmentation (Y/N)</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="oxytocin_use" value="Y" required>
            <label> Yes</label>
            <input class="p-2 mx-2" type="radio" name="oxytocin_use" value="N" required>
            <label> No</label>
          </div>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label for="delivery_place">Lieu d’accouchement/Delivery location (H: Home; F: Fosa/Facility)</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="delivery_place" value="H" required>
            <label> Home</label>
            <input class="p-2 mx-2" type="radio" name="delivery_place" value="F" required>
            <label> Facility</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>Accouchement avec episiotomie (Y/N)/Delivery with episiotomy (Y/N)</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="episiotomy" value="Y" required>
            <label> Yes</label>
            <input class="p-2 mx-2" type="radio" name="episiotomy" value="N" required>
            <label> No</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>Qualification du soignant qui a dirigé l’accouchement (D=Doct, M=Midwife, N=Nurse)/Qualification of the provider who conducted delivery</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="provider" value="D" required>
            <label> Doctor</label>
            <input class="p-2 mx-2" type="radio" name="provider" value="M" required>
            <label> Midwife</label>
            <input class="p-2 mx-2" type="radio" name="provider" value="N" required>
            <label> Nurse</label>
          </div>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-12">
          <label>L’oxytocin/utérotonics administré après l’accouchement (Y/N)/Oxytocin immediately after birth (Y/N)</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="oxytocin_birth" value="Y" required>
            <label> Yes</label>
            <input class="p-2 mx-2" type="radio" name="oxytocin_birth" value="N" required>
            <label> No</label>
          </div>
        </div>
      </div>

      <div class="text-end">
        <button type="submit" class="btn btn-warning">Proceed</button>
      </div>
    </form>
  </div>
</div>