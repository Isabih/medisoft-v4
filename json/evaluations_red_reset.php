<?php
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0);
error_reporting(1 | 0);

echo '<html><head>
<meta http-equiv="refresh" content="" ></head>
</html>';

// include '../link.php';
$link = mysqli_connect("localhost","root","raymond1","rubungo");

$start = microtime(true);

$cashFile = '../../../database/tables' . DIRECTORY_SEPARATOR . 'evaluations_red.json';
$i = 0;
$k = 0;

$data = array();
if (file_exists($cashFile)) {
    $fh = fopen($cashFile, 'r');
    $file_created_time = strtotime(date("H:i:s", filemtime($cashFile)));
    $current_time = strtotime(date("H:i:s"));
    $interval = abs($current_time - $file_created_time);
    $minutes = round($interval / 2);

    if ($minutes > 1) {
        fclose($fh);
        unlink($cashFile);
        echo 'EVALUATIONS RED FILE DELETED';
        $cache=$link -> query("UPDATE `evaluations_red` SET `cache`= 0");
    } else {
        echo file_get_contents("../../../database/tables/evaluations_red.json");
    }
} else {
    // $cltt = json_decode(file_get_contents('../../database/red_register.json'));
    // foreach($cltt as $pcm){
    // $code=$pcm->client_id;
    // $da=$pcm->date;
    
    $i = 0;
    $query1 = $link->query("SELECT * FROM evaluations_red WHERE date BETWEEN '2022-08-01' AND '2022-08-31'");
    if ($query1->num_rows > 0) {
        while ($row_pcmi = $query1->fetch_assoc()) {
            $i++;
            $id_pcmi = $row_pcmi['id']; 
            $value_pcmi = $row_pcmi['value'];
            $client_pcmi = $row_pcmi['client_id'];
            $name_pcmi = $row_pcmi['pcmid'];
            $comment_pcmi = $row_pcmi['comment'];
            $user_id_pcmi = $row_pcmi['user_id'];
            $da = $row_pcmi['date'];
            $cache = $row_pcmi['cache'];
            $date_pcmi = date('Y-m-d', strtotime($da));
            $period_pcmi = date('F-Y', strtotime($da));

            $data[] = ["id"=>$i,"client_id" => $client_pcmi, "pcmid" => $name_pcmi, 
            "value" => $value_pcmi, "comment" => $comment_pcmi, "date" => $da,
            "period" => $period_pcmi, "user" => $user_id_pcmi,"regis"=>1];

            // $cache=$link -> query("UPDATE `evaluations_red` SET `cache`=1 WHERE client_id=$client_pcmi ");

            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            $fh = fopen($cashFile, 'w');
            fwrite($fh, $json);
            fclose($fh);
            echo $json;
        }
    }
// }
}