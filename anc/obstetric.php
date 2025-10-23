<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Obstetric History</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">

<div class="container">
  <div class="card shadow-sm">
    <div class="card-header bg-success text-white">
      <h5 class="mb-0">Obstetric History</h5>
    </div>
    <div class="card-body">
      <form class="row g-3">

        <!-- Gravida -->
        <div class="col-md-6">
          <label for="gravida" class="form-label">Gravida (G)</label>
          <input type="number" class="form-control" id="gravida" min="1" max="20" required>
          <div class="form-text">Total number of pregnancies (Range: 1–20).</div>
        </div>

        <!-- Number of Abortions -->
        <div class="col-md-6">
          <label for="abortions" class="form-label">Number of Abortions</label>
          <input type="number" class="form-control" id="abortions" min="0" max="10" required>
          <div class="form-text">Total number of abortions (Range: 0–10).</div>
        </div>

        <!-- LMP -->
        <div class="col-md-6">
          <label for="lmp" class="form-label">LMP (Last Menstrual Period)</label>
          <input type="date" class="form-control" id="lmp" required>
          <div class="form-text">
            Must be ≤ today’s date and not earlier than 42 weeks ago.
          </div>
        </div>

        <!-- EDD -->
        <div class="col-md-6">
          <label for="edd" class="form-label">EDD (Estimated Date of Delivery)</label>
          <input type="date" class="form-control" id="edd" required>
          <div class="form-text">
            Must be ≥ today’s date and not more than 42 weeks in the future.
          </div>
        </div>

        <!-- Pregnancy Weeks -->
        <div class="col-md-6">
          <label for="pregnancyWeeks" class="form-label">Pregnancy Week(s)</label>
          <input type="number" class="form-control" id="pregnancyWeeks" min="4" max="42" required>
          <div class="form-text">Current gestational age (Range: 4–42 weeks).</div>
        </div>

        <!-- Submit -->
        <div class="col-12 text-end mt-3">
          <button type="submit" class="btn btn-success px-4">Save</button>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
  // Validation logic for LMP and EDD date ranges
  const lmpInput = document.getElementById('lmp');
  const eddInput = document.getElementById('edd');

  function setDateLimits() {
    const today = new Date();
    const msInWeek = 7 * 24 * 60 * 60 * 1000;
    
    // LMP range: today - 42 weeks to today
    const minLMP = new Date(today - 42 * msInWeek);
    lmpInput.min = minLMP.toISOString().split('T')[0];
    lmpInput.max = today.toISOString().split('T')[0];
    
    // EDD range: today to today + 42 weeks
    const maxEDD = new Date(today.getTime() + 42 * msInWeek);
    eddInput.min = today.toISOString().split('T')[0];
    eddInput.max = maxEDD.toISOString().split('T')[0];
  }

  setDateLimits();
</script>

</body>
</html>
