<?php
// require '../../link_postgres.php';
require '../../link2.php';

$db = new Database();
$conn = $db->connect();
$message = "";

// Insert new insurance (only if it doesn't exist)
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST['insurance_name'])) {
  $name = trim($_POST['insurance_name']);

  try {
    // Check for duplicates (case-insensitive)
    $check = $conn->prepare("SELECT COUNT(*) FROM insurances WHERE LOWER(insurance) = LOWER(:name)");
    $check->bindParam(':name', $name);
    $check->execute();

    if ($check->fetchColumn() > 0) {
      $message = "⚠️ Insurance already exists!";
    } else {
      $sql = "INSERT INTO insurances (insurance) VALUES (:name)";
      $stmt = $conn->prepare($sql);
      $stmt->bindParam(':name', $name);

      if ($stmt->execute()) {
        $message = "✅ Insurance added successfully!";
      } else {
        $message = "❌ Failed to add insurance.";
      }
    }
  } catch (PDOException $e) {
    $message = "❌ Error: " . $e->getMessage();
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add Insurance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
    body {
        display: flex;
        min-height: 100vh;
    }

    .sidebar {
        width: 250px;
        background: #343a40;
        color: #fff;
    }

    .sidebar a {
        color: #ddd;
        text-decoration: none;
        display: block;
        padding: 10px 15px;
    }

    .sidebar a:hover {
        background: #495057;
        color: #fff;
    }

    .content {
        flex: 1;
        padding: 20px;
        background: #f8f9fa;
    }

    /* Suggestions dropdown */
    #suggestions {
        position: absolute;
        z-index: 1000;
        width: 100%;
    }
    </style>
</head>

<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <h4 class="p-3">Admin Panel</h4>
        <a href="../dashboard.php">🏠 Dashboard</a>
        <a href="add_new_insurance.php" class="bg-secondary">➕ Add Insurance</a>
        <a href="view_insurances.php">📋 View Insurances</a>
    </div>

    <!-- Content -->
    <div class="content">
        <h2 class="mb-4">Add New Insurance</h2>

        <?php if (!empty($message)): ?>
        <div class="alert alert-info"><?= $message ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3 position-relative">
                        <label for="insurance_name" class="form-label">Insurance Name</label>
                        <input type="text" class="form-control" id="insurance_name" name="insurance" autocomplete="off"
                            required>
                        <div id="suggestions" class="list-group"></div>
                    </div>
                    <button type="submit" class="btn btn-primary">Add Insurance</button>
                </form>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        $("#insurance_name").keyup(function() {
            let query = $(this).val();
            if (query.length > 1) {
                $.ajax({
                    url: "search_insurance.php",
                    method: "POST",
                    data: {
                        query: query
                    },
                    success: function(data) {
                        $("#suggestions").fadeIn().html(data);
                    }
                });
            } else {
                $("#suggestions").fadeOut();
            }
        });

        // Click suggestion → fill input
        $(document).on('click', '.suggestion-item', function() {
            $('#insurance_name').val($(this).text());
            $('#suggestions').fadeOut();
        });
    });
    </script>

</body>

</html>