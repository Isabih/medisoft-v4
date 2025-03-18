<!-- <form method="POST" action="/register"> -->
  <div class="row g-3 mx-1 rounded mb-2">
    <div id="documentNumberContainer" class="position-relative col-md-3">
      <input type="text" id="documentNumber" name="documentNumber" placeholder="search by NIDA" maxlength="16" class="form-control border border-secondary mb-2" required>
    </div>
    <div id="documentNumberContainer" class="position-relative col-md-3">
      <select id="insuranceSelect" name="insurance_id" class="form-control border border-secondary mb-2">
        <option value="">Select Insurance</option>
        <?php foreach ($insurances as $insurance): ?>
          <option value="<?= $insurance['id']; ?>"><?= $insurance['insurance']; ?></option>
        <?php endforeach; ?>
      </select>
      <!-- <input type="text" id="documentNumberUipd" name="documentNumber" placeholder="search by UPID " maxlength="16" class="form-control border border-secondary mb-2" required> -->
    </div>
  </div>
  <div class="row g-3 mx-1 rounded">
    <div class="col-md-3">
      <!-- <input type="date" name="date" value="<?= date('Y-m-d'); ?>" class="form-control border border-secondary mb-2"> -->
    </div>
    <div class="col-md-3">

    </div>
    <div class="col-md-12">
      <input type="text" name="sex" class="form-control border border-secondary mb-2" placeholder="GENDER">
    </div>
    <div class="col-md-12">
      <select name="disability" id="" class="form-control border border-secondary mb-2" required>
        <option value="">Select a Disability</option>
        <option value="YES">YES</option>
        <option value="NO">NO</option>
      </select>
    </div>
    <div class="col-12">
      <input type="hidden" name="insurance" value="MUSA" />
      <button class="btn btn-primary mb-3 mt-2" onclick="return stringleng(document.form1.abc)"><span>Save</span></button>
    </div>
  </div>

  <!-- Mutuel de Sante (CBHI) -->

  <fieldset id="musa" class="row g-6 mx-1 rounded" style="display: none;">
    <legend>Mutuel de Sante (CBHI)</legend>
    <div class="col-md-4">
      <div class="col-md-12">
        <input type="text" name="id" class="form-control border border-secondary mb-2" placeholder="ID">
      </div>
      <div class="col-md-12">
        <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="SELECT A NAME">
      </div>
      <div class="col-md-12">
        <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="district" class="form-control border border-secondary mb-2" name="district" required>
            <option value="" disabled selected>Select a district</option>
          </select>
          <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
            <option value="" disabled selected>Select a sector</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="cell" class="form-control border border-secondary mb-2" name="cell" required>
            <option value="" disabled selected>Select a cell</option>
          </select>
          <select id="village" class="form-control border border-secondary mb-2" name="village" required>
            <option value="" disabled selected>Select a village</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <input type="text" name="nida2" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
      </div>
      <div class="col-md-12">
        <input type="text" id="dob" name="nida2" class="form-control border border-secondary mb-2" placeholder="CATEGORY">
      </div>
    </div>

    <div class="col-md-4">
      <div class="col-md-12">
        <input type="text" id="name" name="famille" class="form-control border border-secondary mb-2" placeholder="NOM DU CHEF DE MENAGE">
      </div>
      <div class="col-md-12">
        <input type="text" id="nida" name="famille" class="form-control border border-secondary mb-2" placeholder="NOM DU CHEF DE MENAGE">
      </div>
      <div class="col-md-12">
        <input type="text" id="upid" name="famille" class="form-control border border-secondary mb-2" placeholder="NOM DU CHEF DE MENAGE">
      </div>

      <div class="col-md-12">
        <span class="bg-light mr-5">Prisoner</span>
        Yes<input type="checkbox" value="yes" name="prisoner" class="mx-2">&emsp;&emsp;&emsp;
        No<input type="checkbox" value="no" name="prisoner" class="mx-2">
      </div>
      <div class="col-md-12">
        <select name="d" id="d" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Day</option>
          <?php
          for ($day = 1; $day <= 31; $day++) {
            echo "<option value='$day'>$day</option>";
          }
          ?>
        </select>
        <select name="m" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Month</option>
          <?php
          for ($mon = 1; $mon <= 12; $mon++) {
            echo "<option value='$mon'>$mon</option>";
          }
          ?>
        </select>
        <select name="age" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Year</option>
          <?php
          $y = date('Y');
          for ($yrs = $y; $yrs >= 1900; $yrs--) {
            echo "<option value='$yrs'>$yrs</option>";
          }
          ?>
        </select>
      </div>
      <div class="col-md-12">
        <input type="text" id="gender" name="sex" class="form-control border border-secondary mb-2" placeholder="GENDER">
      </div>
      <div class="col-md-12">
        <select name="disability" id="" class="form-control border border-secondary mb-2" required>
          <option value="">Select a Disability</option>
          <option value="YES">YES</option>
          <option value="NO">NO</option>
        </select>
      </div>
      <div class="col-12">
        <input type="hidden" name="insurance" value="MUSA" />
        <!-- <button class="btn btn-primary mb-3 mt-2" onclick="return stringleng(document.form1.abc)"><span>Save</span></button> -->
      </div>
    </div>

    <div class="col-md-12">
      <button type="submit" class="btn btn-success">Save</button>
      <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
    </div>
  </fieldset>

  <!-- RSSB -->

  <fieldset id="rssb" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>RSSB</legend>
    <div class="col-md-6">

      <div class="col-md-12">
        <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
      </div>


      <div class="col-md-12">
        <div class="d-flex m-1">
          <?php
$conn = new mysqli("localhost", "root", "Hadassah", "gihogwenew");

          $districts = $conn->query("SELECT district_id, district FROM districts_client");
          echo '<select name="district" class="form-control border border-secondary mb-2" required>';
          echo '<option value="" disabled selected>Select a district</option>';
          while ($row = $districts->fetch_assoc()) {
            echo '<option value="' . $row['id'] . '">' . $row['district'] . '</option>';
          }
          echo '</select>'; ?>

          <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
            <option value="6" disabled selected>Select a sector</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="cell" class="form-control border border-secondary mb-2" name="cell" required>
            <option value="4" disabled selected>Select a cell</option>
          </select>
          <select id="village" class="form-control border border-secondary mb-2" name="village" required>
            <option value="3" disabled selected>Select a village</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <input type="text" name="tel" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
      </div>

      <div class="col-md-12">
        <div class="d-flex m-1">
          <input type="text" name="serie" id="" class="form-control border border-secondary mb-2" placeholder="Serie No.	" required>
          <input type="text" name="num_affiliation" id="" class="form-control border border-secondary mb-2" placeholder="No. d'affiliation	" required>
        </div>
        <input type="text" name="adherent" id="" class="form-control border border-secondary mb-2" placeholder="Noms de l'adherant	" required>
      </div>
      <div class="col-md-12">
        <input type="text" name="department_aff" id="" class="form-control border border-secondary mb-2" placeholder="Departement affectaire" required>

      </div>
    </div>

    <div class="col-md-6">
      <div class="col-md-12">
        <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME">
      </div>
      <div class="col-md-12">
        <select style="font-size:13px;" class="form-control border border-secondary mb-2" style="font-size:16px;" name="categorie" required>
          <option value="15">15%</option>
        </select>
      </div>

      <div class="col-md-12">
        <select name="age" id="d" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Day</option>
          <?php
          for ($day = 1; $day <= 31; $day++) {
            echo "<option value='$day'>$day</option>";
          }
          ?>
        </select>
        <select name="age" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Month</option>
          <?php
          for ($mon = 1; $mon <= 12; $mon++) {
            echo "<option value='$mon'>$mon</option>";
          }
          ?>
        </select>
        <select name="age" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Year</option>
          <?php
          $y = date('Y');
          for ($yrs = $y; $yrs >= 1900; $yrs--) {
            echo "<option value='$yrs'>$yrs</option>";
          }
          ?>
        </select>
      </div>
      <div class="col-md-12">
        <input type="text" name="sex" class="form-control border border-secondary mb-2" placeholder="GENDER">
      </div>

      <div class="col-md-12">
        <input type="text" name="nida" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY ID">
      </div>
      <div class="col-12">
        <input type="hidden" name="insurance" value="RSSB" />
        <!-- <button class="btn btn-primary mb-3 mt-2" onclick="return stringleng(document.form1.abc)"><span>Save</span></button> -->
      </div>
    </div>
    <div class="col-md-12">
      <button type="submit" class="btn btn-success">Save</button>
      <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
    </div>
  </fieldset>

  <!-- PRIVE -->

<fieldset id="prive" class="row g-3 mx-1 rounded" style="display: none;">
  <legend>PRIVE</legend>
  <div class="col-md-6">

      <div class="col-md-12">
        <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="district" class="form-control border border-secondary mb-2" name="district" required>
            <option value="" disabled selected>Select a district</option>
          </select>
          <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
            <option value="" disabled selected>Select a sector</option>
          </select>
        </div>
      </div>
    </div>
    <div class="col-md-12">
      <div class="d-flex m-1">
        <select id="cell" class="form-control border border-secondary mb-2" name="cell" required>
          <option value="" disabled selected>Select a cell</option>
        </select>
        <select id="village" class="form-control border border-secondary mb-2" name="village" required>
          <option value="" disabled selected>Select a village</option>
        </select>
      </div>
    </div>
    <div class="col-md-12">
      <input type="text" name="nida2" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
    </div>


  </div>

  <div class="col-md-6">
    <div class="col-md-12">
      <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME">
    </div>
    <div class="col-md-12">
      <input type="text" name="id" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY ID">
    </div>
    <div class="col-md-12">
      <select style="font-size:13px;" class="form-control border border-secondary mb-2" style="font-size:16px;" name="categorie" required>
        <option value="15">15%</option>
      </select>
    </div>

    <div class="col-md-12">
      <select name="d" id="d" class="bg-light px-4 border border-secondory py-2 rounded" required>
        <option value="" selected> Day</option>
        <?php
        for ($day = 1; $day <= 31; $day++) {
          echo "<option value='$day'>$day</option>";
        }
        ?>
      </select>
      <select name="m" class="bg-light px-4 border border-secondory py-2 rounded" required>
        <option value="" selected> Month</option>
        <?php
        for ($mon = 1; $mon <= 12; $mon++) {
          echo "<option value='$mon'>$mon</option>";
        }
        ?>
      </select>
      <select name="age" class="bg-light px-4 border border-secondory py-2 rounded" required>
        <option value="" selected> Year</option>
        <?php
        $y = date('Y');
        for ($yrs = $y; $yrs >= 1900; $yrs--) {
          echo "<option value='$yrs'>$yrs</option>";
        }
        ?>
      </select>
    </div>
    <div class="col-md-12">
      <input type="text" name="sex" class="form-control border border-secondary mb-2" placeholder="GENDER">
    </div>


    <div class="col-12">
      <input type="hidden" name="insurance" value="PRIVE" />
      <button class="btn btn-primary mb-3 mt-2" onclick="return stringleng(document.form1.abc)"><span>Save</span></button>
    </div>
  </div>
</fieldset>
<!-- MMI -->
<fieldset id="mmi" class="row g-3 mx-1 rounded" style="display: none;">
  <legend>MMI</legend>
  <div class="col-md-6">

    <div class="col-md-12">
      <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
    </div>


    <div class="col-md-12">
      <div class="d-flex m-1">
        <select id="district" class="form-control border border-secondary mb-2" name="district" required>
          <option value="" disabled selected>Select a district</option>
        </select>
        <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
          <option value="" disabled selected>Select a sector</option>
        </select>
      </div>
    </div>
    <div class="col-md-12">
      <div class="d-flex m-1">
        <select id="cell" class="form-control border border-secondary mb-2" name="cell" required>
          <option value="" disabled selected>Select a cell</option>
        </select>
        <select id="village" class="form-control border border-secondary mb-2" name="village" required>
          <option value="" disabled selected>Select a village</option>
        </select>
      </div>
    </div>
    <div class="col-md-12">
      <input type="text" name="nida2" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
    </div>

    <div class="col-md-12">
      <div class="d-flex m-1">
        <input type="text" name="no" id="" class="form-control border border-secondary mb-2" placeholder="No de feuille	" required>

        <input type="text" name="num_affiliation" id="" class="form-control border border-secondary mb-2" placeholder="No. d'affiliation	" required>
      </div>
    </div>
    <div class="col-md-12">
      <input type="text" name="adherent" id="" class="form-control border border-secondary mb-2" placeholder="Adherant	" required>



    </div>
  </div>

  <div class="col-md-6">

    <div class="col-md-12">
      <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME">
    </div>
    <div class="col-md-12">
      <button type="submit" class="btn btn-success">Save</button>
      <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
    </div>
  </fieldset>

  <!-- MMI -->

  <fieldset id="mmi" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>MMI</legend>
    <div class="col-md-6">
      <div class="col-md-12">
        <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="district" class="form-control border border-secondary mb-2" name="district" required>
            <option value="" disabled selected>Select a district</option>
          </select>
          <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
            <option value="" disabled selected>Select a sector</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="cell" class="form-control border border-secondary mb-2" name="cell" required>
            <option value="" disabled selected>Select a cell</option>
          </select>
          <select id="village" class="form-control border border-secondary mb-2" name="village" required>
            <option value="" disabled selected>Select a village</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <input type="text" name="nida2" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
      </div>

      <div class="col-md-12">
        <div class="d-flex m-1">
          <input type="text" name="no" id="" class="form-control border border-secondary mb-2" placeholder="No de feuille	" required>

          <input type="text" name="num_affiliation" id="" class="form-control border border-secondary mb-2" placeholder="No. d'affiliation	" required>
        </div>
      </div>
      <div class="col-md-12">
        <input type="text" name="adherent" id="" class="form-control border border-secondary mb-2" placeholder="Adherant	" required>



      </div>
    </div>

    <div class="col-md-6">
      <div class="col-md-12">
        <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME">
      </div>
      <div class="col-md-12">
        <input type="text" name="id" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY ID">
      </div>
      <div class="col-md-12">
        <select style="font-size:13px;" class="form-control border border-secondary mb-2" style="font-size:16px;" name="categorie" required>
          <option value="15">15%</option>
        </select>
      </div>

      <div class="col-md-12">
        <select name="d" id="d" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Day</option>
          <?php
          for ($day = 1; $day <= 31; $day++) {
            echo "<option value='$day'>$day</option>";
          }
          ?>
        </select>
        <select name="m" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Month</option>
          <?php
          for ($mon = 1; $mon <= 12; $mon++) {
            echo "<option value='$mon'>$mon</option>";
          }
          ?>
        </select>
        <select name="age" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Year</option>
          <?php
          $y = date('Y');
          for ($yrs = $y; $yrs >= 1900; $yrs--) {
            echo "<option value='$yrs'>$yrs</option>";
          }
          ?>
        </select>
      </div>
      <div class="col-md-12">
        <input type="text" name="sex" class="form-control border border-secondary mb-2" placeholder="GENDER">
      </div>


      <div class="col-12">
        <input type="hidden" name="insurance" value="MMI" />
        <button class="btn btn-primary mb-3 mt-2" onclick="return stringleng(document.form1.abc)"><span>Save</span></button>
      </div>
    </div>
    <div class="col-md-12">
      <button type="submit" class="btn btn-success">Save</button>
      <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
    </div>
  </fieldset>

  <!-- INDIGENTS -->

  <fieldset id="indigents" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>INDIGENTS</legend>
    <div class="col-md-6">
      <div class="col-md-12">
        <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="district" class="form-control border border-secondary mb-2" name="district" required>
            <option value="" disabled selected>Select a district</option>
          </select>
          <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
            <option value="" disabled selected>Select a sector</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="cell" class="form-control border border-secondary mb-2" name="cell" required>
            <option value="" disabled selected>Select a cell</option>
          </select>
          <select id="village" class="form-control border border-secondary mb-2" name="village" required>
            <option value="" disabled selected>Select a village</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <input type="text" name="nida2" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
      </div>


    </div>
    <div class="col-md-6">
      <div class="col-md-12">
        <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME">
      </div>
      <div class="col-md-12">
        <input type="text" name="id" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY ID">
      </div>
      <div class="col-md-12">
        <select name="d" id="d" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Day</option>
          <?php
          for ($day = 1; $day <= 31; $day++) {
            echo "<option value='$day'>$day</option>";
          }
          ?>
        </select>
        <select name="m" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Month</option>
          <?php
          for ($mon = 1; $mon <= 12; $mon++) {
            echo "<option value='$mon'>$mon</option>";
          }
          ?>
        </select>
        <select name="age" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Year</option>
          <?php
          $y = date('Y');
          for ($yrs = $y; $yrs >= 1900; $yrs--) {
            echo "<option value='$yrs'>$yrs</option>";
          }
          ?>
        </select>
      </div>
      <div class="col-md-12">
        <input type="text" name="sex" class="form-control border border-secondary mb-2" placeholder="GENDER">
      </div>


      <div class="col-12">
        <input type="hidden" name="insurance" value="MMI" />
        <button class="btn btn-primary mb-3 mt-2" onclick="return stringleng(document.form1.abc)"><span>Save</span></button>
      </div>
    </div>
    <div class="col-md-12">
      <button type="submit" class="btn btn-success">Save</button>
      <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
    </div>
  </fieldset>

  <!-- PRIME -->

  <fieldset id="prime" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>PRIME</legend>
    <div class="col-md-6">
      <div class="col-md-12">
        <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="district" class="form-control border border-secondary mb-2" name="district" required>
            <option value="" disabled selected>Select a district</option>
          </select>
          <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
            <option value="" disabled selected>Select a sector</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="cell" class="form-control border border-secondary mb-2" name="cell" required>
            <option value="" disabled selected>Select a cell</option>
          </select>
          <select id="village" class="form-control border border-secondary mb-2" name="village" required>
            <option value="" disabled selected>Select a village</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <input type="text" name="nida2" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
      </div>


      <div class="col-md-12">
        <input type="text" name="scheme" id="" class="form-control border border-secondary mb-2" placeholder="Scheme Name	" required>
      </div>
      <div class="col-md-12">
        <input type="text" name="card" id="" class="form-control border border-secondary mb-2" placeholder="Card no	" required>
      </div>
    </div>

    <div class="col-md-6">
      <div class="col-md-12">
        <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME">
      </div>
      <div class="col-md-12">
        <input type="text" name="id" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY ID">
      </div>
      <div class="col-md-12">
        <select style="font-size:13px;" class="form-control border border-secondary mb-2" style="font-size:16px;" name="categorie" required>
          <option value="15">15%</option>
        </select>
        <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
          <option value="" disabled selected>Select a sector</option>
        </select>
      </div>
    </div>
    <div class="col-md-12">
      <button type="submit" class="btn btn-success">Save</button>
      <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
    </div>
  </fieldset>

  <!-- UBF -->

  <fieldset id="ubf" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>UBF</legend>
    <div class="col-md-6">
      <div class="col-md-12">
        <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="district" class="form-control border border-secondary mb-2" name="district" required>
            <option value="" disabled selected>Select a district</option>
          </select>
          <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
            <option value="" disabled selected>Select a sector</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="cell" class="form-control border border-secondary mb-2" name="cell" required>
            <option value="" disabled selected>Select a cell</option>
          </select>
          <select id="village" class="form-control border border-secondary mb-2" name="village" required>
            <option value="" disabled selected>Select a village</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <input type="text" name="nida2" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
      </div>

      <div class="col-md-12">
        <input type="text" name="card" id="" class="form-control border border-secondary mb-2" placeholder="Card no	" required>
      </div>
    </div>
    <div class="col-md-6">
      <div class="col-md-12">
        <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME">
      </div>
      <div class="col-md-12">
        <input type="text" name="id" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY ID">
      </div>
      <div class="col-md-12">
        <select style="font-size:13px;" class="form-control border border-secondary mb-2" style="font-size:16px;" name="categorie" required>
          <option value="15">15%</option>
        </select>
      </div>

      <div class="col-md-12">
        <select name="d" id="d" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Day</option>
          <?php
          for ($day = 1; $day <= 31; $day++) {
            echo "<option value='$day'>$day</option>";
          }
          ?>
        </select>
        <select name="m" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Month</option>
          <?php
          for ($mon = 1; $mon <= 12; $mon++) {
            echo "<option value='$mon'>$mon</option>";
          }
          ?>
        </select>
        <select name="age" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Year</option>
          <?php
          $y = date('Y');
          for ($yrs = $y; $yrs >= 1900; $yrs--) {
            echo "<option value='$yrs'>$yrs</option>";
          }
          ?>
        </select>
      </div>
      <div class="col-md-12">
        <input type="text" name="sex" class="form-control border border-secondary mb-2" placeholder="GENDER">
      </div>


      <div class="col-12">
        <input type="hidden" name="insurance" value="UBF" />
        <button class="btn btn-primary mb-3 mt-2" onclick="return stringleng(document.form1.abc)"><span>Save</span></button>
      </div>
    </div>
    <div class="col-md-12">
      <button type="submit" class="btn btn-success">Save</button>
      <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
    </div>
  </fieldset>

  <!-- EDEN CARE -->

  <fieldset id="eden" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>EDEN CARE</legend>
    <div class="col-md-6">

      <div class="col-md-12">
        <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
      </div>


      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="district" class="form-control border border-secondary mb-2" name="district" required>
            <option value="" disabled selected>Select a district</option>
          </select>
          <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
            <option value="" disabled selected>Select a sector</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="cell" class="form-control border border-secondary mb-2" name="cell" required>
            <option value="" disabled selected>Select a cell</option>
          </select>
          <select id="village" class="form-control border border-secondary mb-2" name="village" required>
            <option value="" disabled selected>Select a village</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <input type="text" name="nida2" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
      </div>

      <div class="col-md-12">
        <input type="text" name="card" id="" class="form-control border border-secondary mb-2" placeholder="Card no	" required>
      </div>
    </div>


  </div>

  <div class="col-md-6">

    <div class="col-md-12">
      <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME">
    </div>
  </fieldset>
  <!-- UR -->
  <fieldset id="ur" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>UR</legend>
    <div class="col-md-6">
      <div class="col-md-12">
        <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="district" class="form-control border border-secondary mb-2" name="district" required>
            <option value="" disabled selected>Select a district</option>
          </select>
          <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
            <option value="" disabled selected>Select a sector</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="cell" class="form-control border border-secondary mb-2" name="cell" required>
            <option value="" disabled selected>Select a cell</option>
          </select>
          <select id="village" class="form-control border border-secondary mb-2" name="village" required>
            <option value="" disabled selected>Select a village</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <input type="text" name="nida2" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
      </div>

      <div class="col-md-12">
        <input type="text" name="card" id="" class="form-control border border-secondary mb-2" placeholder="Card no	" required>
      </div>
    </div>
    <div class="col-md-6">
      <div class="col-md-12">
        <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME">
      </div>
      <div class="col-md-12">
        <input type="text" name="id" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY ID">
      </div>
      <div class="col-md-12">
        <select style="font-size:13px;" class="form-control border border-secondary mb-2" style="font-size:16px;" name="categorie" required>
          <option value="15">15%</option>
        </select>
      </div>

      <div class="col-md-12">
        <select name="d" id="d" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Day</option>
          <?php
          for ($day = 1; $day <= 31; $day++) {
            echo "<option value='$day'>$day</option>";
          }
          ?>
        </select>
        <select name="m" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Month</option>
          <?php
          for ($mon = 1; $mon <= 12; $mon++) {
            echo "<option value='$mon'>$mon</option>";
          }
          ?>
        </select>
        <select name="age" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Year</option>
          <?php
          $y = date('Y');
          for ($yrs = $y; $yrs >= 1900; $yrs--) {
            echo "<option value='$yrs'>$yrs</option>";
          }
          ?>
        </select>
      </div>
      <div class="col-md-12">
        <input type="text" name="sex" class="form-control border border-secondary mb-2" placeholder="GENDER">
      </div>
      <div class="col-12">
        <input type="hidden" name="insurance" value="UR" />
        <!-- <button class="btn btn-primary mb-3 mt-2" onclick="return stringleng(document.form1.abc)"><span>Save</span></button> -->
      </div>
    </div>
    <div class="col-md-12">
      <button type="submit" class="btn btn-success">Save</button>
      <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
    </div>
  </fieldset>

  <!-- PRISONER -->

  <fieldset id="prisoner" class="row g-3 mx-1 rounded" style="display: none;">
    <legend>PRISONER</legend>
    <div class="col-md-6">
      <div class="col-md-12">
        <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="district" class="form-control border border-secondary mb-2" name="district" required>
            <option value="" disabled selected>Select a district</option>
          </select>
          <select id="sector" class="form-control border border-secondary mb-2" name="sector" required>
            <option value="" disabled selected>Select a sector</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <div class="d-flex m-1">
          <select id="cell" class="form-control border border-secondary mb-2" name="cell" required>
            <option value="" disabled selected>Select a cell</option>
          </select>
          <select id="village" class="form-control border border-secondary mb-2" name="village" required>
            <option value="" disabled selected>Select a village</option>
          </select>
        </div>
      </div>
      <div class="col-md-12">
        <input type="text" name="nida2" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
      </div>

     
    </div>

    <div class="col-md-6">
      <div class="col-md-12">
        <input type="text" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME">
      </div>
      <div class="col-md-12">
        <input type="text" name="id" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY ID">
      </div>
      <div class="col-md-12">
        <select style="font-size:13px;" class="form-control border border-secondary mb-2" style="font-size:16px;" name="categorie" required>
          <option value="15">15%</option>
        </select>
      </div>

      <div class="col-md-12">
        <select name="d" id="d" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Day</option>
          <?php
          for ($day = 1; $day <= 31; $day++) {
            echo "<option value='$day'>$day</option>";
          }
          ?>
        </select>
        <select name="m" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Month</option>
          <?php
          for ($mon = 1; $mon <= 12; $mon++) {
            echo "<option value='$mon'>$mon</option>";
          }
          ?>
        </select>
        <select name="age" class="bg-light px-4 border border-secondory py-2 rounded" required>
          <option value="" selected> Year</option>
          <?php
          $y = date('Y');
          for ($yrs = $y; $yrs >= 1900; $yrs--) {
            echo "<option value='$yrs'>$yrs</option>";
          }
          ?>
        </select>
      </div>
      <div class="col-md-12">
        <input type="text" name="sex" class="form-control border border-secondary mb-2" placeholder="GENDER">
      </div>
      <div class="col-12">
        <input type="hidden" name="insurance" value="PRISONER" />
        <!-- <button class="btn btn-primary mb-3 mt-2" onclick="return stringleng(document.form1.abc)"><span>Save</span></button> -->
      </div>
    </div>
    <div class="col-md-12">
      <button type="submit" class="btn btn-success">Save</button>
      <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
    </div>
  </fieldset>

<!-- </form> -->
