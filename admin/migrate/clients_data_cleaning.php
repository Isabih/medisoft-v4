<?php
require_once '../../link2.php'; // Ensure this path is correct

// Initialize database connection
$database = new Database();
$pdo = $database->connect();

$message = ""; // Initialize notification message

// Handle button click
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Step 1: Remove spaces from `famille` if its length exceeds 16 after removal
    $sqlRemoveSpaces = "UPDATE clients 
                        SET famille = REPLACE(famille, ' ', '') 
                        WHERE LENGTH(REPLACE(famille, ' ', '')) > 16";
    
    $stmtRemoveSpaces = $pdo->prepare($sqlRemoveSpaces);
    $stmtRemoveSpaces->execute(); // Execute the first update

    // Step 2: Update `nida` where conditions are met
    $sqlUpdateNIDA = "UPDATE clients 
                      SET nida = famille 
                      WHERE nida = '0' 
                      AND LENGTH(famille) = 16 
                      AND famille REGEXP '^[0-9]{16}$'";
    
    $stmtUpdateNIDA = $pdo->prepare($sqlUpdateNIDA);
    
    if ($stmtUpdateNIDA->execute()) {
        $rowsAffected = $stmtUpdateNIDA->rowCount();
        if ($rowsAffected > 0) {
            $message = "<div class='alert alert-success text-center'>✅ NIDA updated successfully! $rowsAffected records affected.</div>";
        } else {
            $message = "<div class='alert alert-warning text-center'>⚠️ No records met the criteria.</div>";
        }
    } else {
        $message = "<div class='alert alert-danger text-center'>❌ Error updating NIDA.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Update NIDA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
      line-height: 1.6;
    }
  </style>
</head>

<body>
  <div class="container mt-5">
    <!-- Notification Area -->
    <div id="notification">
      <?php echo $message; ?>
    </div>

    <!-- Button to Trigger Update -->
    <div class="row justify-content-center bg-light p-4 rounded shadow">
      <div class="col-md-6 text-center">
        <form method="POST">
          <button type="submit" class="btn btn-primary btn-lg shadow">Update NIDA</button>
        </form>
      </div>
    </div>
  </div>

  <script>
    // Auto-hide notification after 5 seconds
    setTimeout(() => {
      $("#notification").fadeOut("slow");
    }, 5000);
  </script>
</body>

</html>
