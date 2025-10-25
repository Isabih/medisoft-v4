<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Progress Note Form</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8f9fa;
      padding: 30px;
    }
    .card {
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    textarea {
      resize: vertical;
    }
  </style>
</head>
<body>

<div class="container">

  <!-- ✅ Added button group from progress_note.php -->
  <div class="d-flex justify-content-end align-items-center gap-2 mb-3">
    <button type="button" class="btn btn-danger d-flex align-items-center">
      <i class="bi bi-trash me-1"></i> Delete
    </button>

    <button type="button" class="btn btn-outline-secondary">Insert Below</button>
    <button type="button" class="btn btn-outline-secondary">Insert Above</button>

    <button type="button" class="btn btn-outline-secondary d-flex align-items-center">
      <i class="bi bi-files me-1"></i> Duplicate
    </button>

    <div class="btn-group">
      <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
        Move
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="#">Move Up</a></li>
        <li><a class="dropdown-item" href="#">Move Down</a></li>
      </ul>
    </div>
  </div>

  <h3 class="mb-4">Editing Row #1</h3>

  <div class="card p-4 mb-4">
    <form id="progressForm">
      <div class="row mb-3">
        <div class="col-md-6">
          <label for="practitioner" class="form-label">Healthcare Practitioner <span class="text-danger">*</span></label>
          <input type="text" id="practitioner" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label for="datetime" class="form-label">Datetime <span class="text-danger">*</span></label>
          <input type="datetime-local" id="datetime" class="form-control" required>
        </div>
      </div>

      <div class="col-md-6">
        <label for="consultation" class="form-label">Type of Consultation <span class="text-danger">*</span></label>
        <input type="text" id="consultation" class="form-control" required>
      </div>

      <h5 class="mt-4 mb-3">Notes</h5>
      <div class="row mb-3">
        <div class="col-md-6">
          <label for="subjective" class="form-label">Subjective <span class="text-danger">*</span></label>
          <textarea id="subjective" class="form-control" rows="3" required></textarea>
        </div>
        <div class="col-md-6">
          <label for="assessment" class="form-label">Assessment <span class="text-danger">*</span></label>
          <textarea id="assessment" class="form-control" rows="3" required></textarea>
        </div>
      </div>

      <div class="row mb-4">
        <div class="col-md-6">
          <label for="objective" class="form-label">Objective <span class="text-danger">*</span></label>
          <textarea id="objective" class="form-control" rows="3" required></textarea>
        </div>
        <div class="col-md-6">
          <label for="plan" class="form-label">Plan <span class="text-danger">*</span></label>
          <textarea id="plan" class="form-control" rows="3" required></textarea>
        </div>
      </div>

      <button type="submit" class="btn btn-primary">Submit</button>
    </form>
  </div>

  <!-- Progress Note Table -->
  <div class="table-responsive">
    <table class="table table-bordered align-middle text-center">
      <thead class="table-light">
        <tr>
          <th scope="col">No.</th>
          <th scope="col">Datetime <span class="text-danger">*</span></th>
          <th scope="col">Practitioner Name</th>
          <th scope="col">Subjective <span class="text-danger">*</span></th>
          <th scope="col">Objective <span class="text-danger">*</span></th>
          <th scope="col"><i class="bi bi-gear-fill"></i></th>
        </tr>
      </thead>
      <tbody id="progressTableBody">
        <tr>
          <td>1</td>
          <td><strong>25-10-2025 11:50:10</strong></td>
          <td></td>
          <td></td>
          <td></td>
          <td>
            <button class="btn btn-sm btn-outline-primary edit-btn">
              <i class="bi bi-pencil-square"></i>
            </button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
