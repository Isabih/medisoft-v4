<?php
function check_box($link, $checked, $disabled, $code, $date)
{
    if (isset($code)) {
        // include('../link.php');
        echo '<input type="checkbox" id="pcm' . $checked . '" name="pcmi' . $checked . '" value="' . $checked . '" 
                    onclick="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',false)"';
        $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=$checked";
        $retval_select = mysqli_query($link, $select);
        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
            echo 'checked';
        }
        echo '>';
    }
}

function input_box($link, $pcmid, $code, $date)
{
    if (isset($code)) {
        // include('../link.php');
        echo ' <input type="text" style="width:45px;padding:2px;border-radius:5px;border:0px;" size="1" id="pcm' . $pcmid . '" name="' . $pcmid . '" 
                    onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',false)"';
        $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=$pcmid";
        $retval_select = mysqli_query($link, $select);
        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                echo 'value="' . $rowselect['value'] . '"';
            }
        }
        echo '/>';
    }
}
