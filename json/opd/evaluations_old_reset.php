<?php
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0);
    error_reporting(1 | 0);
    
    echo '<html><head>
    <meta http-equiv="refresh" content="" ></head>
    </html>';

    include '../../link.php';
    $start = microtime(true);
    
    $cashFile = '../../../database' . DIRECTORY_SEPARATOR . 'evaluations_old.json';
    $i = 0;
    $k = 0;
    
    $data = array();
    if (file_exists($cashFile)) 
    {
        $fh = fopen($cashFile, 'r');
        $file_created_time = strtotime(date("H:i:s", filemtime($cashFile)));
        $current_time = strtotime(date("H:i:s"));
        $interval = abs($current_time - $file_created_time);
        $minutes = round($interval / 2);
        
        if ($minutes > 1) {
            fclose($fh);
            unlink($cashFile);
            echo 'EVALUATIONS FILE DELETED';
        } else {
            echo file_get_contents("../../../database/evaluations_old.json");
        }
        
    } else {
        $cltt = json_decode(file_get_contents('../../../database/opd_clients.json'));
        foreach($cltt as $pcm){
            $code=$pcm->client_id;
            $da=$pcm->date;
            
            $i = 0;
            $query1 = $link->query("SELECT * FROM evaluations_old WHERE client_id=$code AND date='$da'");
            if ($query1->num_rows > 0) {
                while ($row_pcmi = $query1->fetch_assoc()) {
                    $i++;
                    $id_pcmi = $row_pcmi['id'];
                    $value_pcmi = $row_pcmi['value'];
                    $client_pcmi = $row_pcmi['client_id'];
                    $name_pcmi = $row_pcmi['indicator_id'];
                    $comment_pcmi = $row_pcmi['comment'];
                    $user_id_pcmi = $row_pcmi['user_id'];
                    $da = $row_pcmi['date'];
                    $cache = $row_pcmi['cache'];
                    $date_pcmi = date('Y-m-d', strtotime($da));
                    $period_pcmi = date('F-Y', strtotime($da));
                    
                    $data[] = ["id"=>$i,"client_id" => $client_pcmi, "indicator_id" => $name_pcmi, 
                    "value" => $value_pcmi, "comment" => $comment_pcmi, "date" => $da,"period" => $period_pcmi,
                    "user" => $user_id_pcmi];
                    
                    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                    $fh = fopen($cashFile, 'w');
                    fwrite($fh, $json);
                    fclose($fh);
                    echo $json;
                }
            }
        }
    }
    