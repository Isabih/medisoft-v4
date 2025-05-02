<?php
    //=============UKORESHEJE CLASS=======================================
    require('consult.class.php');
    
    $cashFile = 'rugara.json';
    $data = array(); 
    if(file_exists($cashFile))
    {
        $new_client=["item"=>"Consultation","client_id"=>"55",
        "medi"=>["paracet","Amox","ibrufen"],"examin"=>["RPR","GE"]];
        
        $consult = new Consult('rugara.json');
        
        $consult->insertNewClient($new_client);
    }
    else{
        $data[]=["id"=>1,"client_id"=>"56","item"=>"Consultation (A1+A2)",
        "medi"=>["paracet","Amox","ibrufen"],"examin"=>["RPR","GE"]];
        $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
        $fh = fopen($cashFile, 'w');
        fwrite($fh,$json);
        fclose($fh);
        echo $json;
    }
    
    //=============UDAKORESHEJE CLASS=============================
    
    if(file_exists($cashFile))
    {
        $data=array("no"=>2,"client_id"=>5,"bene"=>$bene,"type"=>$type,"item"=>$prod,);
        if(filesize('rugarama.json') == 0){
            $fisrt_record=array($data);
            $data_to_save = $fisrt_record;
        }else{
            
            $records = json_decode(file_get_contents('rugarama.json'));
            array_push($records,$data);
            $data_to_save = $records;
        }
        if (!file_put_contents('rugarama.json',json_encode($data_to_save,JSON_PRETTY_PRINT),LOCK_EX)) {
            $error ="DATA NOT SAVED IN JSON";
        }else{
            $succ="GOOD TO GO...";
        }
    }
    else{
        $data[]=["no"=>1,"client_id"=>$id,"bene"=>$bene];
        $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
        $fh = fopen($cashFile, 'w');
        fwrite($fh,$json);
        fclose($fh);
        echo $json;
    }
    