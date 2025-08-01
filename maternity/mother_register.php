<link rel="stylesheet" type="text/css" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>🩺 Antenatal Check Form</h1>
      <p>Maternal Assessment and Observations</p>
    </div>

    <div class="form-container">
      <form action="##" method="post">
        <div class="form-grid">
          <div class="form-group">
            <label for="weight">Weight in Kg</label>
            <input type="number" id="weight" name="weight" required>
          </div>

          <div class="form-group">
            <label for="gestity">Gestité/Gestity</label>
            <select id="gestity" name="gestity" required>
              <option value="" disabled selected>-- Select Gestité --</option>
              <?php for ($k = 0; $k <= 20; $k++) { echo "<option value=\"$k\">$k</option>"; } ?>
            </select>
          </div>

          <div class="form-group">
            <label for="parity">Parité/Parity</label>
            <select id="parity" name="parity" required>
              <option value="" disabled selected>-- Select Parité --</option>
              <?php for ($b = 0; $b <= 20; $b++) { echo "<option value=\"$b\">$b</option>"; } ?>
            </select>
          </div>

          <div class="form-group">
            <label for="DDR">DDR/LMP</label>
            <input type="date" id="DDR" name="DDR" required>
          </div>

          <div class="form-group">
            <label for="DPA">DPA/EDD</label>
            <input type="date" id="DPA" name="DPA" required>
          </div>

          <div class="form-group">
            <label for="gest_age">Gestational age in weeks</label>
            <input type="text" id="gest_age" name="gest_age" inputmode="numeric" pattern="^([7-9]|[1-8][0-9]|90)$" required placeholder="Enter weeks (7-90)">
          </div>

          <div class="form-group">
            <label for="bp">Blood pressure</label>
            <input type="text" id="bp" name="bp" required>
          </div>

          <div class="form-group">
            <label for="bpm">Fetal Heart Rate (bpm)</label>
            <select id="bpm" name="bpm" required>
              <option value="">-- Select Heart Rate --</option>
              <?php for ($i = 60; $i <= 200; $i++) { echo "<option value=\"$i\">$i</option>"; } ?>
            </select>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Foetus presentation</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="Foetus" value="C" required> C</label>
              <label class="radio-option"><input type="radio" name="Foetus" value="B" required> B</label>
              <label class="radio-option"><input type="radio" name="Foetus" value="T" required> T</label>
            </div>
          </div>

          <div class="form-group">
            <label for="cs_count">Number of C/section</label>
            <select id="cs_count" name="cs_count" required>
              <option value="" disabled selected>-- Select Number of C/Sections --</option>
              <?php for ($j = 0; $j <= 10; $j++) { echo "<option value=\"$j\">$j</option>"; } ?>
            </select>
          </div>

          <div class="form-group">
            <label for="last_birth_date">Date of birth for last born</label>
            <input type="date" id="last_birth_date" name="last_birth_date" required>
          </div>

          <div class="form-group">
            <label for="term">Term of Pregnancy</label>
            <select id="term" name="term" required>
              <option value="" disabled selected>-- Select Term --</option>
              <option value="1st Trimester">Term delivery (37-42 weeks)</option>
              <option value="2nd Trimester">Premature (<37 weeks)</option>
              <option value="3rd Trimester">Post term (>42 weeks)</option>
            </select>
          </div>
        </div>
      </form>
    </div>
 <?php
// Ensure these are set
$client_id = $_GET['client_id'] ?? null;
$service = $_GET['service'] ?? 5;
$date = $_GET['date'] ?? date('Y-m-d');
?>

<!-- Then include the invoice -->
<div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
    
    <?php
    require __DIR__ . '/../app/views/manage_invoice.php';
    ?>
</div>


  </div>
</div>
