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

$cashFile ='../../../database/fetched'.DIRECTORY_SEPARATOR. 'posologie.json';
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
        echo '<h2 style="margin: 40px;">You have deleted all data from Posologie Json 
        and reseted cache for all orders to 0 </h2>';

        // $cache=$link -> query("UPDATE `posologie` SET `cache`= 0");
    }
    else
    {
        echo file_get_contents("../../../database/fecthed/posologie.json");
    }
}
else
{
    $i=0;
    $query1 = $link -> query("SELECT * FROM posologie WHERE date BETWEEN '2022-08-01' AND '2022-08-31' LIMIT 1");
    if($query1->num_rows>0){
        while($row_client=$query1->fetch_assoc()){
            $i++;
            $id = $row_client['id'];
            $clid = $row_client['client_id'];
            $prod_id=$row_client['prod_id'];
            $item=$row_client['item'];
            $posologie=$row_client['posologie'];
            $date=$row_client['date'];
            $period=date('F-Y',strtotime($date));
            
            $dat[]=["id"=>$i,"posolo_id"=> $id,"client_id"=>$clid,"prod_id"=>$prod_id,
            "item"=>$item,"posologie"=>$posologie,"date"=>$date,"period"=>$period,"regis"=>1];
            
            // $cache=$link -> query("UPDATE `posologie` SET `cache`=1 WHERE client_id=$id ");
            
            $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
            $fh = fopen($cashFile, 'w');
            fwrite($fh,$json);
            fclose($fh);
            echo $json;


        }
    }
    echo '<h2 style="margin: 40px;">You have created Posologie JSON Successfully</h2>';

}



 






