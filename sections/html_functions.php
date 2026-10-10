<?php

function iframe($src){
    ?>
    <div class="col-lg-12 mt-5">
        <div class="iframe_div">
        <iframe class="iframe" src="<?=$src?>"></iframe>  
        </div>
    </div>
    <?php
}

function tab_line($href,$line_name){
    echo '<li class="tab"><a href="'.$href.'"><strong>'.$line_name.'</strong></a></li>';
}

function tab_iframe($div_id,$src){
    echo '
    <div id="'.$div_id.'">
        <iframe class="tab_iframe" src="'.$src.'"></iframe>
    </div>
    ';
}

function date_picker($name){
    echo'<input class="form-control date_picker" type="date" size="10" value="'.date('Y-m-d').'" name="'.$name.'">';
}
?>