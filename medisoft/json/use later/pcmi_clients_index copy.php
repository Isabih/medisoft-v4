<?php 
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0); 
error_reporting(1|0);

echo'<html><head>
<meta http-equiv="refresh" content="" ></head>
</html>';

include '../link.php';
$start=microtime(true);

$cashFile ='../../database'.DIRECTORY_SEPARATOR. 'pcmi_clients.json';
$i=0;
$k=0;
$query1 = $link -> query("SELECT DISTINCT evaluations.client_id,insurance,chef,sex,district,section,sector,categorie,beneficiary,
age,insurance_code,cellule,village,famille,department_aff FROM evaluations,clients WHERE
 evaluations.client_id=clients.client_id");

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
        echo file_get_contents("../../database/pcmi_clients.json");
    }
}
else
{
    $i=0;
    if($query1->num_rows>0){
        while($row1=$query1->fetch_assoc()){
            $i++;
            $client_id=$row1['client_id'];
            $district=$row1['district'];
            $section=$row1['section'];
            $sector2=$row1['sector'];
            $query_sector = "SELECT section FROM sector WHERE sector_code=$sector2";
            $ret_val_sector = mysqli_query($link, $query_sector);
            if (!$ret_val_sector) {	die('Could not get data: ' . mysqli_error($link));	}
            while ($row_sector = mysqli_fetch_array($ret_val_sector, MYSQLI_ASSOC)) {
                $sector=$row_sector['section'];
            }
            $cellule=$row1['cellule'];
            $insurance=$row1['insurance'];
            $insurance_code=$row1['insurance_code'];
            $categorie=$row1['categorie'];
            $famille=$row1['famille'];
            $chef=$row1['chef'];
            $beneficiary=$row1['beneficiary'];
            $serie=$row1['serie'];
            $adherent=$row1['adherent'];
            $department_aff=$row1['department_aff'];
            $age=$row1['age'];
            $sex=$row1['sex'];
            $police=$row1['police'];
            $date=$row1['date'];
            $mois=$row1['mois'];
            $time=$row1['time'];
            $user=$row1['user'];
            $village=$row1['village'];
            $data[]=[
                "id"=>$i,"client_id"=>$client_id,"district"=>$district,"section"=>$section,"sector"=>$sector,
                "cellule"=>$cellule,"insurance"=>$insurance,"insurance_code"=>$insurance_code,"categorie"=>$categorie,
                "famille"=>$famille,"chef"=>$chef,"beneficiary"=>$beneficiary,"serie"=>$serie
                ,"adherent"=>$adherent,"department_aff"=>$department_aff,"age"=>$age,"sex"=>$sex
                ,"police"=>$police,"date"=>$date,"mois"=>$mois,"time"=>$time,"user"=>$user,"errigible"=>0
                ,"errigible_date"=>"2022-05-05","errigible_date_expired"=>"2022-08-01"];
        }
    }
    $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
    $fh = fopen($cashFile, 'w');
    fwrite($fh,$json);
    fclose($fh);
    echo $json;
}