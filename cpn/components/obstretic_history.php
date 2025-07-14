<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>

<form id="autoForm">
  <section class="questions">
    <div class="row p-3">
      <!-- Column 1 -->
      <div class="col-md-3 p-2 rounded">
        <select class="form-control" id="martial_status" name="martial_status" required>
          <option value="" selected>-- Select marital status--</option>
          <option value="1">Single</option>
          <option value="2">Married</option>
          <option value="3">Divorced</option>
          <option value="4">Widower</option>
        </select>&nbsp;
        <input type="text" class="form-control my-2" id="gestite" name="gestite" placeholder="gestite" required>&nbsp;
        <input type="text" class="form-control" id="parite" name="parite" placeholder="Parite" required>
      </div>

      <!-- Column 2 -->
      <div class="col-md-3">
        <input type="text" class="form-control my-2" id="alive" name="alive" placeholder="Child alive" required>&nbsp;
        <input type="text" class="form-control my-2" id="stillbirth" name="stillbirth" placeholder="Stillbirth" required>&nbsp;
        <input type="text" class="form-control" id="abortion" name="abortion" placeholder="Abortion" required>
      </div>

      <!-- Column 3 -->
      <div class="col-md-3">
        <input type="text" class="form-control my-2" id="caesarian" name="caesarian" placeholder=" caesarian" required>&nbsp;
        <fieldset class="col-md-12 border p-2">
          <legend class="text-info" style="font-size: medium;">Born</legend>
          <div class="d-flex">
            <div class="mr-3">
              <input type="date" class="form-control" id="last_born_bd" name="last_born_bd" required>
            </div>
            <div class="ml-3">
              Yes <input type="radio" name="last_born" value="yes" required>
              No <input type="radio" name="last_born" value="no">
            </div>
          </div>
        </fieldset>
      </div>

      <!-- Column 4 -->
      <div class="col-md-3">
        <input type="text" class="form-control my-2" id="ddr" name="ddr" placeholder="DDR" required>&nbsp;
        <input type="text" class="form-control my-2" id="dpa" name="dpa" placeholder="DPA" required>&nbsp;
        <input type="text" class="form-control" id="age_gestation" name="age_gestation" placeholder="Age gestation" required>
      </div>
    </div>
  </section>
</form>

<!-- JavaScript to submit form automatically when last field changes -->
<script>
  document.getElementById("age_gestation").addEventListener("change", function () {
    const form = document.getElementById("autoForm");
    const formData = new FormData(form);

    fetch("app/api/cpn/save_obstrestic.php", {
      method: "POST",
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        alert("Form submitted successfully!");
        console.log(data);
      } else {
        alert("Submission failed: " + data.message);
      }
    })
    .catch(err => {
      console.error("Error submitting form:", err);
      alert("An error occurred while submitting.");
    });
  });
</script>

</body>
</html>
