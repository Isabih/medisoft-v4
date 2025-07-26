<link rel="stylesheet" type="text/css" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1> Syphilis and HIV Information</h1>
      <p>Maternal HIV & Syphilis Info Entry</p>
    </div>

    <div class="form-container">
      <form action="##" method="post">
        <div class="form-grid">
          <div class="form-group">
            <label for="rpr_result">Résultat RPR / RPR Result (P/N)</label>
            <select id="rpr_result" name="rpr_result" required>
              <option value="" disabled selected>-- Select Result --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
              <option value="ND">Not done</option>
            </select>
          </div>

          <div class="form-group">
            <label for="hiv_status">Statut VIH à l'admission / HIV Status on Admission</label>
            <select id="hiv_status" name="hiv_status" required>
              <option value="" disabled selected>-- Select Status --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
            </select>
          </div>

          <div class="form-group">
            <label for="hiv_testing_labor">TEST VIH PENDANT LE TRAVAIL / HIV Testing During Labor</label>
            <select id="hiv_testing_labor" name="hiv_testing_labor" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
              <option value="ND">Not done</option>
            </select>
          </div>

          <div class="form-group">
            <label for="tracnet">TRACNET de la mère / Mother’s TracNet</label>
            <input type="text" id="tracnet" name="tracnet" required placeholder="TracNet ID">
            <input type="text" id="art_regimen" name="art_regimen" placeholder="ART Regimen" class="mt-2">
          </div>

          <div class="form-group">
            <label for="arv_started">Femme Séropositive / ARV started during labor</label>
            <select id="arv_started" name="arv_started" required>
              <option value="" disabled selected>-- ARV started during labor? --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
            <input type="date" id="arv_date" name="arv_date" class="mt-2">
          </div>

          <div class="form-group">
            <label for="tdf">TDF/ABC+3TC/DTG(3D) During labor</label>
            <select id="tdf" name="tdf" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label for="azt">AZT+NVP sirop / syrup</label>
            <input type="text" id="azt" name="azt" placeholder="En haut / Upper">
            <input type="time" id="azt_time" name="azt_time" class="mt-2">
          </div>

          <div class="form-group">
            <label for="exposed_followup">Enfant exposé au VIH / HIV-exposed infant</label>
            <input type="text" id="exposed_followup" name="exposed_followup" placeholder="Lieu de suivi">
            <select id="notified" name="notified" class="mt-2" required>
              <option value="" disabled selected>-- Notified to follow-up? --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label for="malformations">Malformations congénitales / Congenital malformations (Y/N)</label>
            <select id="malformations" name="malformations" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label for="breastfed">Allaitement dans une heure / Breastfed within 1 hour (Y/N)</label>
            <select id="breastfed" name="breastfed" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label for="observation">Placée sous observation / 24h Observation (Y/N)</label>
            <select id="observation" name="observation" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label for="discharge_newborn">Date de sortie du nouveau-né</label>
            <input type="date" id="discharge_newborn" name="discharge_newborn">
          </div>

          <div class="form-group">
            <label for="discharge_mother">Date de sortie de la mère</label>
            <input type="date" id="discharge_mother" name="discharge_mother">
          </div>
        </div>

        <div class="submit-container">
          <button type="submit" class="submit-btn">Save All Info</button>
        </div>
      </form>
    </div>
  </div>
</div>
