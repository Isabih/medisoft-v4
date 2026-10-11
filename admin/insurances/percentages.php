<?php
$servername = "localhost"; 
$username = "root"; 
$password = "Hadassah"; 
$database = "gihogwenew";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Insurance Details</title>
     <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #f4f4f4;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .container {
            background: #fff;
            padding: 20px;
            width: 400px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }

        label {
            font-weight: bold;
            display: block;
            margin: 10px 0 5px;
        }

        select, button {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        select:focus {
            outline: none;
            border-color: #007bff;
        }

        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }

        .checkbox-group label {
            display: flex;
            align-items: center;
            background: #f8f9fa;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
        }

        .checkbox-group input {
            margin-right: 5px;
        }

        .checkbox-group label:hover {
            background: #007bff;
            color: white;
        }

        button {
            background: #007bff;
            color: white;
            border: none;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        button:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
  <div class="container">
    <h2>Add Insurance Details</h2>

    <form action="" method="post">
        <label for="insu_id">Select Insurance:</label>
        <select id="insu_id" name="insu_id" required>
            <option value="">-- Select Insurance --</option>
            <?php
           
            $result = $conn->query("SELECT id, insurance FROM insurances");
            while ($row = $result->fetch_assoc()) {
                echo "<option value='{$row['id']}'>{$row['insurance']}</option>";
            }
            ?>
        </select>

        <label>Select Percentage(s):</label>
        <div class="checkbox-group">
            <label><input type="checkbox" name="percentage[]" value="5"> 5%</label>
            <label><input type="checkbox" name="percentage[]" value="10"> 10%</label>
            <label><input type="checkbox" name="percentage[]" value="15"> 15%</label>
            <label><input type="checkbox" name="percentage[]" value="20"> 20%</label>
            <label><input type="checkbox" name="percentage[]" value="25"> 25%</label>
            <label><input type="checkbox" name="percentage[]" value="50"> 50%</label>
            <label><input type="checkbox" name="percentage[]" value="100"> 100%</label>
        </div>

        <button type="submit">Submit</button>
    </form>
</div>

</body>
</html>
<?php


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $insu_id = intval($_POST['insu_id']);
    $categorie = 0; // Always 0
    $percentages = isset($_POST['percentage']) ? $_POST['percentage'] : [];

    if ($insu_id > 0 && !empty($percentages)) {
        $stmt = $conn->prepare("INSERT INTO insurance_patients (categorie, percentage, insu_id) VALUES (?, ?, ?)");
        
        foreach ($percentages as $percentage) {
            $stmt->bind_param("iii", $categorie, $percentage, $insu_id);
            $stmt->execute();
        }
        
        echo "Records inserted successfully!";
        $stmt->close();
    } else {
        echo "Please select an insurance and at least one percentage.";
    }
}

$conn->close();
?>

