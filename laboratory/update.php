<?php
include __DIR__ . '/../link.php';

if (isset($_POST['actid'])) {

    $less = $_POST['less'];
    $greater = $_POST['greater'];
    $label = $_POST['label'];
    $id = $_POST['actid'];

    // SQL UPDATE statement
    $sql = "UPDATE acts SET less_unit=$less, great_unit=$greater, unit_label='$label' WHERE act_id=$id";

    // Execute the SQL UPDATE statement
    if ($link->query($sql) === TRUE) {
        echo "Record updated successfully";
    } else {
        echo "Error updating record: " . $link->error;
    }
}
