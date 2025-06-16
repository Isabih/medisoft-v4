<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Vertical Fieldsets</title>
  <style>
    fieldset {
      font-size: 16px;
      border: 2px solid orange;
      border-radius: 8px;
      margin: 10px 0;
      padding: 10px;
      width: fit-content;
    }

    legend {
      color: #17a2b8;
      font-size: medium;
    }

    .container {
      margin: 20px;
    }

    .row {
      display: flex;
      flex-direction: row;
      gap: 10px;
    }

    .column {
      display: flex;
      flex-direction: column;
      width: 100%;
    }

    .half {
      width: 50%;
    }

    .label-row {
      margin: 4px 0;
    }

    .border-box {
      border: 1px solid #ccc;
      padding: 15px;
      border-radius: 8px;
    }
  </style>
</head>
<body>

  <div class="container border-box">
    <!-- First Fieldset -->
    <fieldset>
      <!-- <legend>Historique Obstetricale</legend> -->
      <div class="row">
        <div class="half column">
          <div class="label-row"><b>Etat matrimonial</b> : single</div>
          <div class="label-row"><b>Gestite</b> : N/A</div>
          <div class="label-row"><b>Parite</b> : N/A</div>
          <div class="label-row"><b>Nombre d'enfants vivants</b> : N/A</div>
          <div class="label-row"><b>Nombre d'enfants morts nés</b> : N/A</div>
          <div class="label-row"><b>Nombre d'avortements</b> : N/A</div>
          <div class="label-row"><b>Nombre de césariennes</b> : N/A</div>
        </div>
        <div class="half column">
          <div class="label-row">
            <b>Date de naissance</b> : <span style="border-bottom:1px solid #000;">N/A</span><br>
            <b>Vivant/Décédé</b> : N/A
          </div>
          <div class="label-row"><b>Date de dernière règles DDR</b> : N/A</div>
          <div class="label-row"><b>Date probable d'accouchement DPA</b> : N/A</div>
          <div class="label-row"><b>Age gest.</b> : N/A</div>
        </div>
      </div>
    </fieldset>

    <!-- Second Fieldset -->
    <fieldset>
      <!-- <legend>Accompagnement</legend> -->
      <div class="column">
        <div class="label-row"><b>Age gest.</b> : N/A</div>
        <div class="label-row"><b>Accompagnée par le partenaire</b> : Y/N</div>
        <div class="label-row"><b>Si accompagnée par le partenaire, à quelle visite?</b> : N/A</div>
      </div>
    </fieldset>
  </div>

</body>
</html>
