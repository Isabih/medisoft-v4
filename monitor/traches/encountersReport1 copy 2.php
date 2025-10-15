<?php
include '../link.php';

$types = [
  'consultation' => 'Consultation',
  'observationpaint' => 'Plaint',
  'diagnostic' => 'Diagnostics',
  'encountermed' => 'Encounter Med',
  'medication' => 'Med',
  'encountervital' => 'Encounter Vital',
  'observationvital' => 'Vital',
  'encounterlabo' => 'Encounter Lab',
  'observationlabo' => 'Lab Test'
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Encounters</title>
  <meta http-equiv="refresh" content="3">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
      line-height: 1.6;
    }
  </style>
  <script>
    $(document).ready(function() {
      $("#searchInput, #statusFilter, #typeFilter, #dateFilter").on("input change", function() {
        var searchText = $("#searchInput").val().toLowerCase();
        var statusFilter = $("#statusFilter").val();
        var typeFilter = $("#typeFilter").val();
        var dateFilter = $("#dateFilter").val();

        $("#encounterTable tbody tr").filter(function() {
          var typeMatch = typeFilter === "" || $(this).find("td:nth-child(1)").text().toLowerCase().includes(typeFilter.toLowerCase());
          var upidMatch = searchText === "" || $(this).find("td:nth-child(2)").text().toLowerCase().includes(searchText);
          var statusMatch = statusFilter === "" || $(this).find("td:nth-child(6)").text().includes(statusFilter);
          var dateMatch = dateFilter === "" || $(this).find("td:nth-child(5)").text().includes(dateFilter);
          $(this).toggle(typeMatch && upidMatch && statusMatch && dateMatch);
        });
      });
    });
  </script>
</head>

<body>
  <div class="container mt-5">
    <div class="row mb-4">
      <div class="col-md-12">
        <div class="card text-white bg-success shadow">
          <div class="card-body text-center">
            <h4 class="card-title">Total Encounters</h4>
            <p class="card-text display-3"> <?php echo array_sum(array_map(fn($t) => tot($link, $t), array_keys($types))); ?> </p>
          </div>
        </div>
      </div>
    </div>
    <div class="row">
      <?php
      $statusNames = [
        0 => 'Old Data',
        1 => 'Uploaded',
        2 => 'Not Uploaded',
        3 => 'Processing'
      ];
      $statusIcons = [
        0 => 'bi-clock-history',
        1 => 'bi-check-circle-fill',
        2 => 'bi-exclamation-circle-fill',
        3 => 'bi-x-circle-fill'
      ];
      $statusColors = [
        0 => 'bg-secondary',
        1 => 'bg-success',
        2 => 'bg-danger',
        3 => 'bg-warning'
      ];

      $statusQuery = "SELECT rhie_status, COUNT(*) as count FROM encounters WHERE type NOT IN('encounter') GROUP BY rhie_status";
      $statusResult = mysqli_query($link, $statusQuery);
      while ($row = mysqli_fetch_assoc($statusResult)) {
        $status = $row['rhie_status'];
        echo "<div class='col-md-3'>";
        echo "<div class='card text-white {$statusColors[$status]} mb-3'>";
        echo "<div class='card-body text-center'>";
        echo "<h5 class='card-title'><i class='bi {$statusIcons[$status]}'></i> {$statusNames[$status]}</h5>";
        echo "<p class='card-text'>Total: " . $row['count'] . "</p>";
        echo "</div>";
        echo "</div>";
        echo "</div>";
      }

      ?>
    </div>
    <div class="row bg-light p-3 rounded shadow">
      <?php
      foreach ($types as $key => $label) {
        $total = tot($link, $key);
        $uploaded = uploaded($link, $key);
        $processing = processing($link, $key);
        $notUploaded = notuploaded($link, $key);
        $percentage = number_format(($total / array_sum(array_map(fn($t) => tot($link, $t), array_keys($types)))) * 100, 2);
      ?>
        <div class="col-md-4 mb-3">
          <div class="card text-white bg-primary shadow">
            <div class="card-body text-center">
              <h5 class="card-title"> <?php echo $label; ?> </h5>
              <p class="card-text display-4"> <?php echo $total; ?> </p>
              <p class="small">(<?php echo $percentage; ?>% of total)</p>
              <hr>
              <div class="d-flex">
                <p class="text-dark">
                  <i class="fas fa-check-circle text-white"></i>
                  <span class="bg-success text-white p-2 rounded"> <?php echo $uploaded; ?></span>
                </p>

                <p class="text-dark mx-4">
                  <i class="fas fa-sync-alt text-warning"></i>
                  <span class="bg-warning p-2 rounded"> <?php echo $processing; ?></span>
                </p>

                <p class="text-dark">
                  <i class="fas fa-times-circle text-danger"></i>
                  <span class="bg-danger text-white p-2 rounded"> <?php echo $notUploaded; ?></span>
                </p>
              </div>
            </div>
          </div>
        </div>
      <?php } ?>
    </div>
  </div>

  <?php
  function tot($link, $ty)
  {
    $query = "SELECT COUNT(*) as count FROM encounters WHERE type ='$ty'";
    $result = mysqli_query($link, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
  }
  function uploaded($link, $ty)
  {
    $query = "SELECT COUNT(*) as count FROM encounters WHERE type ='$ty' AND rhie_status = 1";
    $result = mysqli_query($link, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
  }
  function notuploaded($link, $ty)
  {
    $query = "SELECT COUNT(*) as count FROM encounters WHERE type ='$ty' AND rhie_status = 2";
    $result = mysqli_query($link, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
  }
  function processing($link, $ty)
  {
    $query = "SELECT COUNT(*) as count FROM encounters WHERE type ='$ty' AND rhie_status = 3";
    $result = mysqli_query($link, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
  }
  ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>