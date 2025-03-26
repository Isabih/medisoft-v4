<?php
$mysqli = new mysqli("localhost", "root", "raymond1", "gihogwenew");

// Check connection
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Migration</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

    <h2>Client Migration</h2>
    <button id="migrateButton">Migrate Clients</button>
    <p id="statusMessage"></p>

    <script>
        $(document).ready(function() {
            $("#migrateButton").click(function() {
                $.ajax({
                    url: "migrate.php",
                    type: "POST",
                    success: function(response) {
                        $("#statusMessage").html(response);
                    }
                });
            });
        });
    </script>

</body>
</html>
