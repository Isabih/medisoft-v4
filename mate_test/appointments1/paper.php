<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <style>
    .main-fieldset {
      border: 2px solid #999;
      border-radius: 10px;
      padding: 20px;
      margin: 20px;
    }

    .fieldset-container {
      display: flex;
      flex-direction: row;
      gap: 20px;
      /* spacing between fieldsets */
    }

    fieldset {
      border: 2px solid orange;
      border-radius: 8px;
      padding: 10px 20px;
      min-width: 250px;
    }
  </style>
</head>

<body>

  <!-- Main Fieldset containing 3 horizontal fieldsets -->
  <fieldset class="main-fieldset">
    <div class="fieldset-container">
      <!-- First Fieldset -->
      <fieldset>
        <div class="p-1 bd-highligh"><b>District</b> : N/A</div>&nbsp;
        <div class="p-1 bd-highligh"><b>Sector</b> : N/A</div>&nbsp;
        <div class="p-1 bd-highligh"><b>Cell</b> : N</div>&nbsp;
        <div class="p-1 bd-highligh"><b>Village</b> : N/A</div>&nbsp;
        <div class="p-1 bd-highligh"><b>Zone</b> : N/A</div>
      </fieldset>
      <!-- Second Fieldset -->
      <fieldset>
        <div class="mr-4" style="width: 50%;">
          <div class="p-1 bd-highligh"><b>admission date and time</b> : single</div>
          <div class="p-1 bd-highligh"><b>accompanied by ASM</b> : N/A</div>
          <div class="p-1 bd-highligh"><b>weight in kg</b> : N/A</div>
          <div class="p-1 bd-highligh"><b>Gestite</b> : N</div>
          <div class="p-1 bd-highligh"><b>Parite</b> : N/A</div>
          <div class="p-1 bd-highligh"><b>DDR/LMP</b> : N/A</div>
          <div class="p-1 bd-highligh"><b>DPA/EDD</b> : N/A</div>
          <br>
        </div>
        <div class="ml-2" style="width:fit-content;"></div>
        <div class="p-1 bd-highligh"><b>gestational in weeks</b> : <span style="border-bottom:1px solid #000;">N/A</span></div>
        <div class="p-1 bd-highligh"><b>blood pressure</b> : N/A</div>
        <div class="p-1 bd-highligh"><b>fetal heart rate</b> : N/A</div>
        <div class="p-1 bd-highligh"><b>foetus presentation</b> : N/A</div>
        <div class="p-1 bd-highligh"><b>number of C section</b> : N/A</div>
    </div>
  </fieldset>

  <!-- Third Fieldset -->
  <fieldset>

    <div class="p-1 bd-highligh"><b>Age gest.</b> : N/A</div>
    <div class="p-1 bd-highligh"><b>Accompagnée par le partenaire</b> : Y/N</div>
    <div class="p-1 bd-highligh"><b>À quelle visite?</b> : N/A</div>
  </fieldset>
  </div>
  </fieldset>

</body>

</html>