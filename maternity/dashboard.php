<!-- <div class="container-fluid">
   Mother Info Card -->
<div class="card-body">
  <form action="##" method="post" style="box-shadow:inset;">

    <div class="row mb-3">
      <div class="col-md-4">
        <label>maternal outcome</label>
        <div class="col-md-4">
          <select class="form-select" id="maternal" name="maternal" required>
            <option value="" disabled selected>-- Select maternal outcome --</option>
            <option id=1 value="1">stable</option>
            <option id=2 value="2">referred</option>
            <option id=3 value="3a">died during labor, delivery, or within 24 hours after delivery</option>
            <option id=4 value="3b">died after 24 hours/option>
          </select>
        </div>
      </div>
      <div class="col-md-4">
        <label class="form-label">cause of maternal death </label>
        <input type="text" name="text" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">date sortie</label>
        <input type="date" class="form-control" id="date" name="date" required>
      </div>
    </div>
    <div class="row mb-3">
      <div class="col-md-4">
        <label class="form-label">newborn names</label>
        <input type="text" name="text" required><br>
      </div>
      <div class="col-md-4">
        <label class="form-label required">Sex</label>&nbsp;&nbsp;
        M <input type="radio" name="sex" id="male" value="M" required>&nbsp;&nbsp;
        F <input type="radio" name="sex" id="female" value="F" required>
      </div>
      <div class="col-md-4">
        <label>newborn status</label>
        <div class="d-flex">
          V <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
          MF <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
          MM <input type="radio" name="status" id="macerated_stillbirth" value="MM" required>

        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-4">
          <label for="APGAR">APGAR 1M</label>
          <select id="APGAR" name="APGAR-1" required class="form-select">
            <option value="" disabled selected>-- Select --</option>
            <?php
            for ($b = 0; $b <= 10; $b++) {
              echo "<option value=\"$b\">$b</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="APGAR">APGAR 5M</label>
          <select id="APGAR" name="APGAR-5" required class="form-select">
            <option value="" disabled selected>-- Select --</option>
            <?php
            for ($b = 0; $b <= 10; $b++) {
              echo "<option value=\"$b\">$b</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="APGAR">APGAR 10</label>
          <select id="APGAR" name="APGAR-10" required class="form-select">
            <option value="" disabled selected>-- Select --</option>
            <?php
            for ($b = 0; $b <= 10; $b++) {
              echo "<option value=\"$b\">$b</option>";
            }
            ?>
          </select>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-4">
          <label>outcome of alive newborn</label>
          <div class="d-flex">
            <input type="radio" name="alive_newborn" id="alive_newborn" value="1" required>
            <label for="alive_newborn"> 1</label>
            <input type="radio" name="alive_newborn" id="alive_newborn" value="2" required>
            <label for="alive_newborn"> 2</label>
            <input type="radio" name="alive_newborn" id="alive_newborn" value="3" required>
            <label for="alive_newborn"> 3</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>newborn placed skin to skin after birth</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="1a" required>
            <label for="1a"> 1a</label>
            <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="1b" required>
            <label for="1b"> 1b</label>
            <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="1c" required>
            <label for="1c"> 1c</label>
            <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="2" required>
            <label for="2"> 2</label>
          </div>
        </div>
        <div class="col-md-4">
          <label>cry at birth</label>
          <div class="d-flex">
            yes <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
            no <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
          </div>
        </div>
        <div class="col-md-4">
          <label>reanimeet cri dans 5minutes</label>
          <div class="d-flex">
            yes <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
            no <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
          </div>
        </div>
        <div class="col-md-4">
          <label>head circumference</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="text" name="head" id="head" required>
          </div>
        </div>
        <div class="col-md-4">
          <label>height in cm</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="text" name="height" id="head" required>
          </div>
        </div>
        <div class="col-md-4">
          <label>weight</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="text" name="weight" id="head" required>
          </div>
        </div>
        <div class="col-md-4">
          <label>malformations congenitales</label>
          <div class="d-flex">
            yes <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
            no <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
          </div>
        </div>
        <div class="col-md-4">
          <label>breastfed with 1 hour after delivery</label>
          <div class="d-flex">
            yes <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
            no <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
          </div>
        </div>
        <div class="col-md-4">
          <label>date de sortie</label>
          <div class="d-flex">
            <input class="p-2 mx-2" type="date" name="sortie" id="sortie" required>
          </div>
        </div>
        <div class="col-md-4">
          <label>placed under observation for 24 hours</label>
          <div class="d-flex">
            yes <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
            no <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
          </div>
        </div>
      </div>
    </div>
    <div class="row mb-3">
      <div class="col-md-4">
        <label>RPR result</label>
        <div class="d-flex">
          p <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
          n <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
          not done <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
        </div>
      </div>
      <div class="col-md-4">
        <label>statut VIH a l'admission</label>
        <div class="d-flex">
          upper row <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
          bottom row <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
        </div>
      </div>
      <div class="col-md-4">
        <label>HIV testing during labor</label>
        <div class="d-flex">
          upper row <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
          bottom row <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
          not done <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
        </div>
      </div>
      <div class="col-md-4">
        <label>mother's TRACNET</label>
        <div class="d-flex">
          upper row <input type="radio" name="TracNet" id="live_birth" value="V" required>&nbsp;&nbsp;
          bottom row <input type="radio" name="ART_Regimen" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
        </div>
      </div>
      <div class="col-md-4">
        <label>statut VIH a l'admission</label>
        <div class="d-flex">
          upper row <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
          bottom row <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
          not done <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
        </div>
      </div>

    </div>




    <div class="text-end">
      <button type="submit" class="btn btn-secondary">Save</button>
    </div>
  </form>
</div>
</div>