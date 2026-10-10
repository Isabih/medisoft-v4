<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Insurance</title>
</head>
<body>
    <h2>Add Insurance</h2>
    <form action="" method="post">
        <label for="insurance">Insurance Name:</label>
        <input type="text" id="insurance" name="insurance" required>
        <button type="submit">Submit</button>
    </form>
</body>
</html>
<?php
$servername = "localhost"; 
$username = "root"; 
$password = "Hadassah"; 
$database = "gihogwenew";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $insurance = trim($_POST['insurance']);

    if (!empty($insurance)) {
        $stmt = $conn->prepare("INSERT INTO insurances (insurance) VALUES (?)");
        $stmt->bind_param("s", $insurance);
        
        if ($stmt->execute()) {
            echo "Insurance added successfully!";
        } else {
            echo "Error: " . $stmt->error;
        }

        $stmt->close();
    } else {
        echo "Insurance name cannot be empty.";
    }
}

$conn->close();
?>

