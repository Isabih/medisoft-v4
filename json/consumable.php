<?php 
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0); 
error_reporting(1|0);

echo'<html><head> 
<meta http-equiv="refresh" content="" ></head>
</html>';

// include '../link.php';
$link = mysqli_connect("localhost","root","raymond1","rubungo");

$start=microtime(true);

$cashFile ='../../../database/tables'.DIRECTORY_SEPARATOR. 'consommables.json';
$i=0;
$k=0;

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
        echo '<h2 style="margin: 40px;">You have deleted all data from consommables Json 
        and reseted cache for all orders to 0 </h2>';

        // $cache=$link -> query("UPDATE `consommables` SET `cache`= 0");
    } 
    else
    {
        echo file_get_contents("../../../database/tables/consommables.json");
    }
}
else
{
    $i=0;
    $query1 = $link -> query("SELECT * FROM consommables");
    if($query1->num_rows>0){
        while($row_client=$query1->fetch_assoc()){
            $i++;
            $id = $row_client['id'];
            $name = $row_client['name_consommable'];
            $type=$row_client['type'];
            $item=$row_client['unit_price'];
            $date=$row_client['date'];
            $insured=$row_client['insured'];
            $verified=$row_client['verified'];
            $qtty=$row_client['qtty'];
            $period=date('F-Y',strtotime($date));
            
            $dat[]=["id"=>$i,"name"=> $name,"item"=>$item,"verified"=>$verified,
            "type"=>$type,"insured"=>$insured,"date"=>$date,"period"=>$period,"insured"=>1];
            
            // $cache=$link -> query("UPDATE `consommables` SET `cache`=1 WHERE client_id=$id ");
            
            $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
            $fh = fopen($cashFile, 'w');
            fwrite($fh,$json);
            fclose($fh);
            echo $json;


        }
    }
    echo '<h2 style="margin: 40px;">You have created consommables JSON Successfully</h2>';

}



 






