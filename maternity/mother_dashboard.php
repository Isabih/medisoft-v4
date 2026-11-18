<div class="container-fluid">
  <!-- Mother Info Card -->
  <div class="card-body">
    <form action="##" method="post">
      <div class="row mb-3">
        <div class="col-md-4">
          <label for="cs_count">Gestite/Gestire</label>
          <select id="bpm" name="bpm" required class="form-control">
            <option value="" disabled selected>-- Select Gestite --</option>
            <?php
            for ($k = 21; $k <= 42; $k++) {
              echo "<option value=\"$k\">$k</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="parity">Parity/parite</label>
          <select id="parity" name="parity" required class="form-control">
            <option value="" disabled selected>-- Select Number of parity --</option>
            <?php
            for ($b = 0; $b <= 50; $b++) {
              echo "<option value=\"$b\">$b</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="date">DDR/LMP:</label>
          <input type="date" class="form-control" id="DDR" name="DDR" required>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-4">
          <label for="date">DPA/EDD:</label>
          <input type="date" class="form-control" id="DPA" name="DPA" required>
        </div>
        <div class="col-md-4">
          <label for="text">Gestational age in weeks:</label>
          <input type="text" id="text" name="text" class="form-control" inputmode="numeric"
            pattern="^([7-9]|[1-8][0-9]|90)$" required placeholder="Enter weeks (7-90)">
        </div>
        <div class="col-md-4">
          <disabled for="bpm" disabled selected>fetal Heart Rate (bpm):</label>
            <select id="bpm" name="bpm" required class="form-select">
              <option value="">-- Select Heart Rate --</option>
              <?php
              for ($i = 60; $i <= 200; $i++) {
                echo "<option value=\"$i\">$i</option>";
              }
              ?>
            </select>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-4">
          <label for="cs_count">Number of C-Sections</label>
          <select id="cs_count" name="cs_count" required class="form-select">
            <option value="" disabled selected>-- Select Number of C-Sections --</option>
            <?php
            for ($j = 0; $j <= 50; $j++) {
              echo "<option value=\"$j\">$j</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="last_birth_date">Date of Last Birth</label>
          <input type="date" class="form-control" id="last_birth_date" name="last_birth_date" required>
        </div>
        <div class="col-md-4">
          <label for="term">Term of Pregnancy</label>
          <select class="form-select" id="term" name="term" required>
            <option value="" disabled selected>-- Select Term --</option>
            <option value="1st Trimester">term delivery (37-42 weeks)</option>
            <option value="2nd Trimester">Premature (Under 37 weeks)</option>
            <option value="3rd Trimester">Post term (above 42 weeks)</option>
          </select>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-4">
          <label for="delivery_date">Date of Delivery</label>
          <input type="date" class="form-control" id="delivery_date" name="delivery_date" required>
        </div>
        <div class="col-md-4">
          <label>Mode of Delivery</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="delivery" id="svd" value="C" required>
            <label for="svd"> SVD</label>
            <input class="p-2 mx-2" type="radio" name="delivery" id="ve" value="B" required>
            <label for="ve"> VE</label>
            <input class="p-2 mx-2" type="radio" name="delivery" id="cs" value="T" required>
            <label for="cs"> C/S</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>Foetus Presentation</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="Foetus" id="Cephalic" value="C" required>
            <label for="C"> C</label>
            <input class="p-2 mx-2" type="radio" name="Foetus" id="Breech" value="B" required>
            <label for="B"> B</label>
            <input class="p-2 mx-2" type="radio" name="Foetus" id="Transverse" value="T" required>
            <label for="T"> T</label>
          </div>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-4">
          <label>accompany during labour</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="accompany" id="accompany" required>
            <label for="Yes"> Yes</label>
            <input class="p-2 mx-2" type="radio" name="accompany" id="accompany" required>
            <label for="No"> No</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>on set labour</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="on_set" id="on_set" required>
            <label for="S"> S</label>
            <input class="p-2 mx-2" type="radio" name="on_set" id="on_set" required>
            <label for="I"> I</label>
            <input class="p-2 mx-2" type="radio" name="on_set" id="on_set" required>
            <label for="P"> P</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>Use of oxytocin for labour</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="oxycitocin_labour" id="oxycitocin_labour" required>
            <label for="yes"> Yes</label>
            <input class="p-2 mx-2" type="radio" name="oxycitocin_labour" id="oxycitocin_labour" required>
            <label for="no"> No</label>
          </div>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-4">
          <label>location of delivery</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="delivery_place" id="home" required>
            <label for="H"> Home</label>
            <input class="p-2 mx-2" type="radio" name="delivery_place" id="fostil" required>
            <label for="F"> Fostil</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>delivery with episiotomy</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="episiotomy" id="episiotomy" required>
            <label for="Y"> Yes</label>
            <input class="p-2 mx-2" type="radio" name="episiotomy" id="episiotomy" required>
            <label for="N"> No</label>
          </div>
        </div>
        <div class="row mb-3">
          <div class="col-md-4">
            <label>oxytocin immediately after birth</label>
            <div class="d-flex">
              <input class="p-2 mx-2" type="radio" name="oxytocin_birth" id="oxytocin_birth" required>
              <label for="Y"> Yes</label>
              <input class="p-2 mx-2" type="radio" name="oxytocin_birth" id="oxytocin_birth" required>
              <label for="N"> No</label>
            </div>
          </div>
          <div class="col-md-4">
            <label>Qualification of provider who conducted delivery</label>
            <div class="d-flex">
              <input class="p-2 mx-2" type="radio" name="provider" id="provider" required>
              <label for="D"> Doctor</label>
              <input class="p-2 mx-2" type="radio" name="provider" id="provider" required>
              <label for="M"> Midwife</label>
              <input class="p-2 mx-2" type="radio" name="provider" id="provider" required>
              <label for="N"> Nurse</label>
            </div>
          </div>
          <div class="col-md-4">
            <label>complications to mother or to newborn during <br> labor delivery or 24 hours after delivery</label>
            <select class="form-control " id="term" name="term" required>
              <option  value="" selected>-- Select complication --</option>
              <option id=1 value="1">fetal distress</option>
              <option id=2 value="2">antepartum hemorrhage</option>
              <option id=3 value="3">pre/eclampsia</option>
              <option id=4 value="4">PPH due to uterine atony,due to cervical tear,due to retention of placenta</option>
              <option id=5 value="5">injury of newborn</option>
              <option id=6 value="6">perineal tear(2nd,3rd,4th degree)</option>
              <option id=7 value="7">suspected obstetrical fidtul</option>
            </select>
          </div>
          <!-- </div> -->
        </div>
      </div>



      <div class="text-end">
        <button type="submit" class="btn btn-warning">proceed</button>
      </div>
    </form>
  </div>
</div>