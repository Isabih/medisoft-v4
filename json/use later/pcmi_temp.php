<?php 
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0); 
error_reporting(1|0);

echo'<html><head>
<meta http-equiv="refresh" content="" ></head>
</html>';

include '../link.php';
require('pcmi_temp.class.php');
$start=microtime(true);

$cashFile ='../../database'.DIRECTORY_SEPARATOR. 'pcmi_temp.json';
$i=0;
$k=0;
// $query_eval = $link -> query("SELECT * FROM evaluations WHERE date='2022-08-18'");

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
        echo file_get_contents("../../database/pcmi_temp.json");
    }
}
else
{
    $i=0;
            $query_client = $link -> query("SELECT DISTINCT evaluations.client_id,insurance,chef,sex,sector,categorie,beneficiary,age,insurance_code,cellule,village,famille,department_aff FROM evaluations,clients WHERE evaluations.client_id=clients.client_id LIMIT 5");
            if($query_client->num_rows>0){
                while($row_client=$query_client->fetch_assoc()){
                    $id = $row_client['client_id'];
                    $bene=$row_client['beneficiary'];
                    $cat=$row_client['categorie'];
                    $age=$row_client['age'];
                    $insurance_code=$row_client['insurance_code'];
                    $sex=$row_client['sex'];
                    $chef=$row_client['chef'];
                    $sector2=$row_client['sector'];
                        $query_sector = "SELECT section FROM sector WHERE sector_code=$sector2";
                        $ret_val_sector = mysqli_query($link, $query_sector);
                        if (!$ret_val_sector) {	die('Could not get data: ' . mysqli_error($link));	}
                        while ($row_sector = mysqli_fetch_array($ret_val_sector, MYSQLI_ASSOC)) {
                            $sector=$row_sector['section'];
                        }
                    $cellule=$row_client['cellule'];
                    $village=$row_client['village'];
                    $famile=$row_client['famille'];
                    $insurance=$row_client['insurance'];
                    $dep=$row_client['department_aff'];
                    $today=date('Y-m-d');

                    $dat[]=["client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,"cat"=>$cat,"dep"=>$dep,"date"=>"","items"=>[]];

                    $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                    $fh = fopen($cashFile, 'w');
                    fwrite($fh,$json);
                    fclose($fh);
                    // echo $json;   

        // $data[]=["client_info"=>$dat,"items"=>$data12];
            // else{
            //     $data[]=["client_info"=>$dat,"items"=>[["id"=>$id_pcmi,"client_id"=>$client_pcmi,"pcmid"=>$name_pcmi,"value"=>$value_pcmi,"comment"=>$comment_pcmi,"date"=>$da,"user_id"=>$user_id_pcmi,"cache"=>$cache]]];
            // }
            
            
            // $query_client = $link -> query("SELECT * FROM clients WHERE client_id=$client_pcmi1");
            // if($query_client->num_rows>0){
            //     while($row_client=$query_client->fetch_assoc()){
            //         $id = $row_client['client_id'];
            //         $bene=$row_client['beneficiary'];
            //         $cat=$row_client['categorie'];
            //         $age=$row_client['age'];
            //         $insurance_code=$row_client['insurance_code'];
            //         $sex=$row_client['sex'];
            //         $chef=$row_client['chef'];
            //         $sector2=$row_client['sector'];
            //             $query_sector = "SELECT section FROM sector WHERE sector_code=$sector2";
            //             $ret_val_sector = mysqli_query($link, $query_sector);
            //             if (!$ret_val_sector) {	die('Could not get data: ' . mysqli_error($link));	}
            //             while ($row_sector = mysqli_fetch_array($ret_val_sector, MYSQLI_ASSOC)) {
            //                 $sector=$row_sector['section'];
            //             }
            //         $cellule=$row_client['cellule'];
            //         $village=$row_client['village'];
            //         $famile=$row_client['famille'];
            //         $insurance=$row_client['insurance'];
            //         $dep=$row_client['department_aff'];
            //         $today=date('Y-m-d');
            //         $date=date('Y-m-d',strtotime($today));
            //         $period=date('F-m',strtotime($today));  
            //         $time = date('Y-m-d H:i:s');           
            //                 $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>0,"verified"=>0,"done"=>0,"served"=>0,"voucher_no"=>0]];
            //                 $ve=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[]];
            //                 $de=['informations'=>$info,'musa_tm'=>[],'opd'=>[],'pcmi_white'=>[],'pcmi_red'=>[],'pcmi_yellow'=>[],'diagnostic'=>[],'medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[],'verification'=>$ve];
            //                 $data[]=["client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,"cat"=>$cat,"dep"=>$dep,'last_served'=>$today,'items'=>$de];
                        // }                
                    // }            
                // }
            // }
        }
    } 
}

$clt = json_decode(file_get_contents('../../database/pcmi_temp.json'));
foreach($clt as $pcmi){
    $code=$pcmi->client_id;
    // print_r($code);
$query_pcmi1 = $link -> query("SELECT id,value,evaluations.client_id,pcmid,comment,user_id,evaluations.date,cache FROM evaluations WHERE evaluations.client_id=$code ORDER BY evaluations.client_id LIMIT 60");
if($query_pcmi1->num_rows>0){
    while($row_pcmi=$query_pcmi1->fetch_assoc()){            
        $id_pcmi=$row_pcmi['id'];
        $value_pcmi=$row_pcmi['value'];
        $client_pcmi=$row_pcmi['client_id'];
        $name_pcmi=$row_pcmi['pcmid'];
        $comment_pcmi=$row_pcmi['comment'];
        $user_id_pcmi=$row_pcmi['user_id'];            
        $da=$row_pcmi['date'];
        $cache=$row_pcmi['cache'];
        $date_pcmi=date('Y-m-d',strtotime($da));
        $period_pcmi=date('F-m',strtotime($da));
        // $data1=array();
        if($client_pcmi==$code){
            // array_push($data1,["id"=>$id_pcmi,"client_id"=>$client_pcmi,"pcmid"=>$name_pcmi,"value"=>$value_pcmi,"comment"=>$comment_pcmi,"date"=>$da,"user_id"=>$user_id_pcmi,"cache"=>$cache]);
            if(file_exists($cashFile))
            {
            $pcmi = new Pcmi('../../database/pcmi_temp.json');

            // $time = date('Y-m-d H:i:s'); 
            // $today=date('Y-m-d');
            // $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>1,"verified"=>1,"done"=>0,"served"=>1,"voucher_no"=>$vn]];

            $data1=["pcmid"=>$name_pcmi,"value"=>$value_pcmi,"comment"=>$comment_pcmi,"date"=>$da,"user"=>$user_id_pcmi];
            $data=[$name_pcmi=>[$data1]];
            
            $pcmi->updatepcmi_temp($client_pcmi,'items',$da,$data);

            // $pcmi->updateinfo($client,'items',$info,1,$time,$date,1,1,$period,$vn,$today);

            }
        }
        }
    }
}

// $query_pcmi12 = $link -> query("SELECT DISTINCT client_id FROM evaluations WHERE date='2022-08-18'");
//     if($query_pcmi12->num_rows>0){
//         while($row_pcmi12=$query_pcmi12->fetch_assoc()){            
//             $client_pcmi12=$row_pcmi12['client_id'];

//             $query_pcmi = $link -> query("SELECT * FROM evaluations WHERE date='2022-08-18' AND client_id=$client_pcmi12");
//             if($query_pcmi->num_rows>0){
//                 while($row_pcmi=$query_pcmi->fetch_assoc()){
//                     $value_pcmi=$row_pcmi['value'];
//                     $client_pcmi=$row_pcmi['client_id'];
//                     $name_pcmi=$row_pcmi['pcmid'];
//                     $comment_pcmi=$row_pcmi['comment'];
//                     $user_id_pcmi=$row_pcmi['user_id'];
//                     $da=$row_pcmi['date'];
//                     $date_pcmi=date('Y-m-d',strtotime($da));
//                     $period_pcmi=date('F-m',strtotime($da));                    
//                     $r=[];
//                     $white=["period"=>$period_pcmi,"client_id"=>$client_pcmi,"pcmid"=>$name_pcmi,"value"=>$value_pcmi,"comment"=>$comment_pcmi,"date"=>$date_pcmi,"user"=>$user_id_pcmi];
//                     $white_data=[$name_pcmi=>[$white]];
//                     // array_push($r,$white_data);
//                     $pcmi->items->pcmi_white=$white_data;
//                     // $r+=$white_data;                    
//                     // print_r($r);        
//                     print_r($pcmi->items->pcmi_white);
//                         // $json1 = json_encode($white_data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
//                         // $fh1 = fopen($cashFile, 'w');
//                         // fwrite($fh1,$json1);
//                         // fclose($fh1);
//                     }
//                 }            
//             }
//         }


// $file = new SplFileObject($cashFile);

// 	while(!$file->eof())
// 	  {        
// 		echo $file->fgets()."<br/>";
//         // $r=$file->fgets();
//         // if($r == '}'){
//         //     echo $r;
//         // }
//         // $r='';
// 	  }

// 	$file = null;

// $white_data=stripslashes('fsggsfgsfs');
// $handle = fopen($cashFile, "r");
// if ($handle) {
//     while (($line = fgets($handle)) !== false) {
//         // process the line read.
//         // if($line=='"pcmi_white": [],'){
//         //     $y="pcmi_white";
//         // echo strcmp($line, $y);//==0){
//             if($line[9].$line[10].$line[11].$line[12].$line[13]=='items'){
//                     $json1 = json_encode($white_data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
//                     $fh1 = fopen($cashFile, 'w+');
//                     fwrite($fh1,$json1);
//                     fclose($fh1);
//                 // echo $line[30].'<br>';
//             // }else{
//                 // echo'yoyyoyo';
//             }
//         // }                    
//     }

//     fclose($handle);
// } else {
//     // error opening the file.
//     echo'NoFileError';
// } 

// $my_text_file = "mytextfile.txt";
// $lines = file($cashFile);
// if($lines[32]=='"pcmi_white": [],'){echo'yes';}else{echo'no';}
// echo $lines[33][9].$lines[33][10].$lines[33][11].$lines[33][12].$lines[33][13];


// if(strcmp('hello', 'hello')){
//     echo 'Yes';
// }else{echo'No';}

// echo strcmp('hello', 'hello');