<?php 
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0); 
error_reporting(1|0);

echo'<html><head>
<meta http-equiv="refresh" content="" ></head>
</html>';

include '../link.php';
$start=microtime(true);

$cashFile ='../../database'.DIRECTORY_SEPARATOR. 'users.json';
$i=0;
$k=0;
$query1 = $link -> query("SELECT * FROM users");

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
        echo file_get_contents("../../database/users.json");
    }
}
else
{
    $i=0;
    if($query1->num_rows>0){
        while($row1=$query1->fetch_assoc()){
            $i++;
            $user_id=$row1['id'];
            $fullname=$row1['fullname'];
            $post=$row1['post'];
            $username=$row1['username'];
            $password=$row1['password'];
            $qts1=$row1['1qts'];
            $ans1=$row1['1ans'];
            $qts2=$row1['2qts'];
            $ans2=$row1['2ans'];
            $levels=$row1['levels'];
            $signature=$row1['signature'];           
            $data[]=["id"=>$i,"user_id"=>$user_id,"fullname"=>$fullname,"post"=>$post,
            "username"=>$username,"password"=>$password,"1qts"=>$qts1,"1ans"=>$ans1,
            "2qts"=>$qts2,"2ans"=>$ans2,"levels"=>$levels,"signature"=>$signature];
        }
    }
    $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
    $fh = fopen($cashFile, 'w');
    fwrite($fh,$json);
    fclose($fh);
    echo $json;
}