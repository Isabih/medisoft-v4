<?php 
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0); 
error_reporting(1|0);

echo'<html><head>
<meta http-equiv="refresh" content="" ></head>
</html>';

include '../link.php';
$start=microtime(true);

$cashFile ='../../database'.DIRECTORY_SEPARATOR. 'consummable.json';
$i=0;
$k=0;
$query1 = $link -> query("SELECT * FROM consommables");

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
        echo file_get_contents("../../database/consummable.json");
    }
}
else
{
    $i=0;
    if($query1->num_rows>0){
        while($row1=$query1->fetch_assoc()){
            $i++;
            $prod_id=$row1['id'];
            $desc=$row1['name_consommable'];
            $unit_price=$row1['unit_price'];
            $date=$row1['date'];
            $insured=$row1['insured'];
            $qtty=$row1['qtty'];
            $verified=$row1['verified'];
            $data[]=["id"=>$i,"item_id"=>$prod_id,"description"=>$desc,"unit_price"=>$unit_price,"date"=>$date
            ,"insured"=>$insured,"qtty"=>$qtty,"verified"=>$verified];
        }
    }
    $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
    $fh = fopen($cashFile, 'w');
    fwrite($fh,$json);
    fclose($fh);
    echo $json;
}