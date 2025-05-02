<?php 
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0); 
error_reporting(1|0);

echo'<html><head>
<meta http-equiv="refresh" content="" ></head>
</html>';

include '../link.php';
$start=microtime(true);

$cashFile ='../../database'.DIRECTORY_SEPARATOR. 'diagnostics.json';
$i=0;
$k=0;
$query1 = $link -> query("SELECT * FROM diagnostic");

$data = array(); 
if(file_exists($cashFile))
{
    $fh = fopen($cashFile, 'r');
    $file_created_time = strtotime(date("H:i:s",filemtime($cashFile)));
    $current_time = strtotime(date("H:i:s"));
    $interval = abs($current_time - $file_created_time);
    $minutes = round($interval / 2);

    if($minutes>1)
    {
        fclose($fh); 
        unlink($cashFile);
    }
    else
    {
        echo file_get_contents("../../database/diagnostics.json");
    }
}
else
{
    $i=0;
    if($query1->num_rows>0){
        while($row1=$query1->fetch_assoc()){
            $i++;
            $diag_id=$row1['id'];
            $type=$row1['type'];
            $diagnostic=$row1['diagnostic'];
            $icd=$row1['icd'];
            $status=$row1['status'];
            $data[]=["id"=>$i,"diag_id"=>$diag_id,"type"=>$type,"diagnostic"=>$diagnostic,"icd"=>$icd,"status"=>$status];
        }
    }
    $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
    $fh = fopen($cashFile, 'w');
    fwrite($fh,$json);
    fclose($fh);
    echo $json;
}