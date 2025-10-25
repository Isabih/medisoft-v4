<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Right-Aligned Buttons</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-3">

<div class="d-flex justify-content-end align-items-center gap-2">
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</body>
</html>
