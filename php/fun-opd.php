<?php
function was_here()
{
    global $link, $code, $date;
    if (empty($code)) {
        echo 'First visit';
        return;
    }
    if (!empty($date)) {
        $current_date = date('Y-m-d', strtotime($date));
    } else {
        $current_date = date('Y-m-d');
    }

    $client_id = mysqli_real_escape_string($link, $code);

    $sql = "
        SELECT MAX(DATE(`date`)) AS last_visit
        FROM evaluations_old
        WHERE client_id = '$client_id'
          AND DATE(`date`) < '$current_date'
    ";

    $result = mysqli_query($link, $sql);
    if (!$result) {
        echo 'Was here error';
        return;
    }

    $row = mysqli_fetch_assoc($result);
    if (empty($row['last_visit'])) {
        echo 'First visit';
        return;
    }
    $last_visit = $row['last_visit'];

    $days_sql = "
        SELECT DATEDIFF(
            '$current_date',
            '$last_visit'
        ) AS days_ago
    ";

    $days_result = mysqli_query($link, $days_sql);

    if (!$days_result) {
        echo 'Was here error';
        return;
    }

    $days_row = mysqli_fetch_assoc($days_result);

    $days = intval($days_row['days_ago']);
    if ($days <= 0) {
        echo 'First visit';
    } elseif ($days == 1) {
        echo 'Was here 1 day ago';
    } else {
        echo 'Was here ' . $days . ' days ago';
    }
}
function check_box($link, $checked, $disabled, $code, $date, $service)
{
    if (isset($code)) {
        // include('../link.php');
        echo '<input type="checkbox" id="pcm' . $checked . '" name="pcmi' . $checked . '" value="' . $checked . '" onclick="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',false,' . $service . ')"';
        $date = date('Y-m-d', strtotime($date)); // Convert to correct format

        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$checked AND service=$service";
        $retval_select = mysqli_query($link, $select);
        if ($retval_select = mysqli_num_rows($retval_select) > 0) {
            echo 'checked';
        }
        echo '>';    }
}

function input_box($link, $ind_id, $code, $date, $width, $service)
{
    if (isset($code)) {
        echo ' <input type="text" style="width:' . $width . 'px;padding:2px;border-radius:5px;border:1px solid #92f;" size="1" id="pcm' . $ind_id . '" name="' . $ind_id . '" 
                onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',false,' . $service . ')"';
        $date = date('Y-m-d', strtotime($date)); 

        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$ind_id AND service=$service";
        $retval_select = mysqli_query($link, $select);
        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                echo 'value="' . $rowselect['value'] . '"';
            }
        }
        echo '/>';
    }
}

function input_box_depistage($link, $ind_id, $code, $date, $width, $service)
{
    if (isset($code)) {
        // include('../link.php');
        echo ' <input type="text" style="width:' . $width . 'px;padding:2px;border-radius:5px;border:1px solid #92f;" size="1" id="pcm' . $ind_id . '" name="' . $ind_id . '" 
                onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',true,' . $service . ')"';
        $date = date('Y-m-d', strtotime($date)); // Convert to correct format

        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$ind_id AND service=$service";
        $retval_select = mysqli_query($link, $select);
        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                echo 'value="' . $rowselect['comment'] . '"';
            }
        }
        echo '/>';
    }
}

function plaintes($link, $date, $code, $ind_id, $service)
{
    // include('../link.php');

    echo ' <textarea class="form-control h4" style="padding:6px;border-radius:5px;border:1px solid #92f;" col="20" rows="1" id="pcm' . $ind_id . '" name="' . $ind_id . '" value="' . $ind_id . '" placeholder="Plaintes....." onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',true,' . $service . ')">';
    $select = "SELECT comment FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$ind_id AND service=$service";
    $retval_select = mysqli_query($link, $select);
    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
        while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
            echo $rowselect['comment'];
        }
    }
    echo '</textarea>';
}
function doctor($link)
{
    if (isset($_POST["noted"])) {
        // Retrieve data from the form
        $client_id = mysqli_real_escape_string($link, $_POST['client_id']); // Sanitize input
        $doctor_id = mysqli_real_escape_string($link, $_POST['doctor_id']);
        $note = mysqli_real_escape_string($link, $_POST['note']);
        $date_note = mysqli_real_escape_string($link, $_POST['date']);
        $sql = "INSERT INTO doctors_notes (client_id, doctor_id, note, date) VALUES ('$client_id', '$doctor_id', '$note', '$date_note')";

        try {
            $result = mysqli_query($link, $sql);
            if (!$result) {
                throw new Exception(mysqli_error($link));
            }
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage();
        }
    }
    if (isset($_POST['note_id'])) {
        $id = $_POST['note_id'];
        mysqli_query($link, "DELETE FROM doctors_notes WHERE id=$id ");
    }
}
