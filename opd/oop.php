<?php
$patient_id = 123; // dynamic from your app
$vital_id   = 8;
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Vital Sign Radio API</title>
</head>
<body>
  <h3>Select Zone</h3>
  <label><input type="radio" name="zone" value="1"> Zone</label>
  <label><input type="radio" name="zone" value="2"> HZ</label>
  <label><input type="radio" name="zone" value="3"> HD</label>
  <p id="status"></p>

  <script>
  const patient_id = <?= $patient_id ?>;
  const vital_id   = <?= $vital_id ?>;

  // Load saved value
  fetch(`localhost/hieapp/api/get_vital.php?patient_id=${patient_id}&vital_id=${vital_id}`)
    .then(res => res.json())
    .then(data => {
      if (data.status === "success" && data.value) {
        document.querySelector(`input[name="zone"][value="${data.value}"]`).checked = true;
      }
    });

  // Save on change
  document.querySelectorAll('input[name="zone"]').forEach(radio => {
    radio.addEventListener("change", function() {
      let formData = new FormData();
      formData.append("patient_id", patient_id);
      formData.append("vital_id", vital_id);
      formData.append("value", this.value);

      fetch("api/save_vital.php", {
        method: "POST",
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        document.getElementById("status").innerText = data.message;
      });
    });
  });
  </script>
</body>
</html>
