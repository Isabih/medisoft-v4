<?php 
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0); 
error_reporting(1|0);

echo'<html><head>
<meta http-equiv="refresh" content="" ></head>
</html>';

include '../link.php';
$start=microtime(true);

$cashFile ='../../database'.DIRECTORY_SEPARATOR. 'sectors.json';
$i=0;
$k=0;
$query1 = $link -> query("SELECT * FROM sector");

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
        echo file_get_contents("../../database/sectors.json");
    }
}
else
{
    $i=0;
    if($query1->num_rows>0){
        while($row1=$query1->fetch_assoc()){
            $i++;
            $location_id=$row1['location_id'];
            $distrcode=$row1['distrcode'];
            $sector_code=$row1['sector_code'];
            $district=$row1['district'];
            $section=$row1['section'];

            $data[]=["id"=>$i,"location_id"=>$location_id,"distrcode"=>$distrcode,
            "sector_code"=>$sector_code,"district"=>$district,"section"=>$section ];
        }
    }
    $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
    $fh = fopen($cashFile, 'w');
    fwrite($fh,$json);
    fclose($fh);
    echo $json;
}