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

$cashFile ='../../../database/tables'.DIRECTORY_SEPARATOR. 'acts.json';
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
        echo '<h2 style="margin: 40px;">You have deleted all data from acts Json 
        and reseted cache for all orders to 0 </h2>';

        // $cache=$link -> query("UPDATE `acts` SET `cache`= 0");
    } 
    else
    {
        echo file_get_contents("../../../database/tables/acts.json");
    }
}
else
{
    $i=0;
    $query1 = $link -> query("SELECT * FROM acts");
    if($query1->num_rows>0){
        while($row_client=$query1->fetch_assoc()){
            $i++;
            $act_id = $row_client['act_id'];
            $act = $row_client['act'];
            $category=$row_client['category'];
            $type=$row_client['type'];
            $type2=$row_client['type2'];
            $ta=$row_client['ta'];
            $tb=$row_client['tb'];
            $tc=$row_client['tc'];
            $td=$row_client['td'];
            $te=$row_client['te'];
            $insured=$row_client['insured'];
            $date=$row_client['date'];
            $insured=$row_client['insured'];
            $verified=$row_client['verified'];
            
            $period=date('F-Y',strtotime($date));
            
            $dat[]=["id"=>$i,"act_id"=> $act_id,"act"=>$act,"category"=>$category,
            "type"=>$type,"type2"=>$type2,"ta"=>$ta, "tb"=> $tb, "tc"=>$tc, "td"=> $td , "te"=> $te, "insured"=> $insured,  "date"=>$date,"period"=>$period,"insured"=>1];
            
            // $cache=$link -> query("UPDATE `acts` SET `cache`=1 WHERE client_id=$id ");
            
            $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
            $fh = fopen($cashFile, 'w');
            fwrite($fh,$json);
            fclose($fh);
            echo $json;


        }
    }
    echo '<h2 style="margin: 40px;">You have created consommables JSON Successfully</h2>';

}
