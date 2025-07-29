<?php
include_once '../../link.php';

$client_id = $_GET['client_id'] ?? '';
$age_gestation = "";

if ($client_id && $created_at) {
  $stmt = $conn->prepare("SELECT age_gestation FROM cpns WHERE client_id = ? LIMIT 1");
  $stmt->bind_param("s", $client_id);
  $stmt->execute();
  $result = $stmt->get_result();
  if ($row = $result->fetch_assoc()) {
    $age_gestation = $row['age_gestation'];
  }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Health Info Form</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    .feedback {
      /* margin-top: 10px 5px; */
      margin-left: 10px;
    }
  </style>
</head>

<body>
  <div class="container mt-2">
    <!-- Hidden for script usage -->
    <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id) ?>">

    <form id="healthInfoForm">
      <section class="questions">
        <div class="row">
          <div class="col-md-5">
            <form id="conductForm">
              <section class="form-section">
                <div class="row">
                  <div class="col-md-8">
                    <label for="contact" class="font-weight-bold">Conduct</label>
                    <select class="form-control mt-2" id="contact" name="contact" required>
                      <option value="">-- Select conduct --</option>
                      <option value="2">second conduct</option>
                      <option value="3">third conduct</option>
                      <option value="4">forth conduct</option>
                      <option value="5">fifth conduct</option>
                      <option value="6">sixth conduct</option>
                      <option value="7">seventh conduct</option>
                      <option value="8">eighth conduct</option>
                    </select>
                  </div>
                </div>
              </section>

              <div id="feedback" class="feedback"></div>
            </form>
          </div>

          <div class="col-md-4">
            <details>
              <summary style="border-radius: 2;">
                <br><label>
                  Risk factors
                </label><br>
                <textarea name="risk" id="risk" class="form-control" required></textarea>
              </summary>
            </details>
          </div>

          <div class="col-md-3">
            <details>
              <summary>
                Urinary infection<br>
                N <input type="radio" name="urinary" value="0" required>
                P <input type="radio" name="urinary" value="1"><br><br>

                <label style="font-size: medidum;">Provision of folic acid</label> 
                <br>
                N <input type="radio" name="pofa" value="0" required>
                Y <input type="radio" name="pofa" value="1">
              </summary>
            </details>
          </div>
        </div>
      </section>

      <div id="feedback" class="feedback"></div>
    </form>
  </div>


</body>

</html>