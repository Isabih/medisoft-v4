<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Encounters</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script>
        setTimeout(function(){
            location.reload();
        }, 10000); // Refresh every 10 seconds
    </script>
</head>
<body>
    <div class="container mt-5">
        <h2 class="mb-4">Update Encounter Status</h2>
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Encounter ID</label>
                <input type="text" name="encount_id" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Client ID</label>
                <input type="text" name="client_id" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Date</label>
                <input type="date" name="date" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Update</button>
        </form>
    </div>

    <?php
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        try {
            $dbh = new PDO("mysql:host=localhost;dbname=gihogwe", "root", "raymond1");
            $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $encount_id = $_POST['encount_id'];
            $client_id = $_POST['client_id'];
            $date = $_POST['date'];
            $time = date('Y-m-d H:i:s');

            // Update encounters table
            $updateEncounter = "UPDATE encounters SET rhie_status = 1, rhie_uploaded_at = :time WHERE encount_id = :encount_id AND type='medication' AND date = :date";
            $stmt = $dbh->prepare($updateEncounter);
            $stmt->bindParam(':encount_id', $encount_id, PDO::PARAM_STR);
            $stmt->bindParam(':date', $date, PDO::PARAM_STR);
            $stmt->bindParam(':time', $time, PDO::PARAM_STR);
            $stmt->execute();
            $stmt->closeCursor();

            // Check total encounters
            $query = "SELECT COUNT(*) AS total FROM encounters WHERE client_id = :client_id AND type IN ('medication') AND rhie_status = 2";
            $stmt = $dbh->prepare($query);
            $stmt->execute([':client_id' => $client_id]);
            $result = $stmt->fetch();
            $stmt->closeCursor();

            if ($result['total'] == 0) {
                $updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE encount_id = :encount_id AND type IN('encountermed')";
                $stmt = $dbh->prepare($updateEncounter);
                $stmt->execute([':encount_id' => $encount_id]);
                echo "<div class='alert alert-success mt-3'>Encounter updated successfully.</div>";
            } else {
                echo "<div class='alert alert-warning mt-3'>Client ID $client_id does not meet {$result['total']} the specified criteria.</div>";
            }
        } catch (PDOException $e) {
            echo "<div class='alert alert-danger mt-3'>Error: " . $e->getMessage() . "</div>";
        }
    }
    ?>
</body>
</html>
