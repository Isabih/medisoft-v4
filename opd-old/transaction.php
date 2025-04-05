    <?php
        function check_box($checked,$disabled,$code,$date){
            include('../link.php');
            echo'<input type="checkbox" id="pcm'.$checked.'" name="pcmi'.$checked.'" value="'.$checked.'" onclick="checkthis(this.type,'.date('Ymd',strtotime($date)).';';
            echo' ,this.value,this.name,'.$code.';,false)"'; 
            $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$checked";
            $retval_select = mysqli_query($link,$select);
            if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
            $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$disabled";
            $retval_select = mysqli_query($link,$select);
            if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'disabled'; }
            echo'/>';
        }
    ?> 


    <input type="checkbox" id="pcm3" name="pcmi3" value="3" 
        onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)) ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=3";
        $retval_select = mysqli_query($link,$select);
        if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=2";
        $retval_select = mysqli_query($link,$select);
        // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
        if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'disabled'; }
    ?>>


    ================================

    <input type="checkbox" <?php $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=3";
        $retval_select = mysqli_query($link,$select);
        if($qry_ret=mysqli_num_rows($retval_select)==0){ echo 'checked'; } ?> id="pcm2" name="pcmi2" value="2" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=2";
        $retval_select = mysqli_query($link,$select);
        if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=3";
        $retval_select = mysqli_query($link,$select);
        // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
        if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'disabled'; }
    ?>>