<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laboratory</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.css">
</head>

<body>
    <div class="container">
        <div class="row">
            <div class="col-md-6">


                <?php
                // SELECT * FROM `acts` WHERE act_id BETWEEN 269 AND 290
                include "../link.php";

                if (isset($_POST['update'])) {

                    $type = $_POST['type'];
                    $act_id = $_POST['act_id'];
                    $less_unit = $_POST['less_unit'];
                    $great_unit = $_POST['great_unit'];
                    $unit_label = $_POST['unit_label'];

                    $sql = "UPDATE `acts` SET `act_id`='$act_id', `less_unit`='$less_unit',`great_unit`='$great_unit',`unit_label`='$unit_label' WHERE `act_id`='$act_id'";

                    $result = $link->query($sql);

                    if ($result == TRUE) {

                        echo "Record updated successfully.";
                        header('Location: labor_update.php');
                    } else {

                        echo "Error:" . $sql . "<br>" . $link->error;
                    }
                }

                if (isset($_GET['id'])) {

                    $act_id = $_GET['id'];
                    $sql = "SELECT * FROM `acts` WHERE `act_id`='$act_id'";
                    $result = $link->query($sql);

                    if ($result->num_rows > 0) {

                        while ($row = $result->fetch_assoc()) {

                            $type = $row['act'];
                            $less_unit = $row['less_unit'];
                            $great_unit = $row['great_unit'];
                            $unit_label = $row['unit_label'];
                            $id = $row['act_id'];
                        }

                ?>

                        <h2>Update</h2>

                        <form action="" method="post">
                            <div class="mb-3">
                                ID: <br>
                                <input type="text" class="form-control" name="act_id" value="<?php echo $id; ?>">
                                <br>
                                Type:<br>
                                <input type="text" name="type" class="form-control" value="<?php echo $type; ?>">
                                <br>

                                Less unit:<br>
                                <input type="text" name="less_unit" class="form-control" value="<?php echo $less_unit; ?>">
                                <br>
                                Great Unit:<br>
                                <input type="text" name="great_unit" class="form-control" value="<?php echo $great_unit; ?>">
                                <br>

                                Unit Label:<br>
                                <input type="text" name="unit_label" class="form-control" value="<?php echo $unit_label; ?>">
                                <br>
                                <br>
                                <input type="submit" value="Update" name="update" class="btn btn-primary">

                            </div>

                        </form>
            </div>
            <div>

            </div>
</body>

</html>

<?php

                    } else {

                        header('Location: labor_update.php');
                    }
                }

?>