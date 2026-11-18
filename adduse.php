<?php
// echo shell_exec('java -cp ".\dpuareu.jar;.\New Folder\UareUSampleJava.jar;.\mysql-connector-java.jar" UareUSampleJava');
$action = $_REQUEST['x'];

function send ($cmd){
 $handle = popen($cmd,'r');
 pclose($handle);
}

if($action == 'user'){
  send('start run.bat');
}else{
  send('start login.vbs');
}

// function send($cmd) {
//   $handle = popen($cmd, 'r');
//   $output = stream_get_contents($handle);
//   pclose($handle);
//   return $output;
// }

// if ($action == 'user') {
//   $output = send('start run.bat');
// } else {
//   $output = send('start login.bat');
// }

// echo $output;
?>