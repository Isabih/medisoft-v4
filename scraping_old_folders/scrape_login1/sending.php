<?php
$username = $_REQUEST['username'];
$password = $_REQUEST['password'];

  $pack = '
  PHONE='.$username.'
  PASSWORD='.$password.'
  ';
  
$file = '.env';
file_put_contents($file, $pack);

$file2 = 'run.js';
file_put_contents($file2, $pack);
// function send ($cmd){
//   popen($cmd,'r');
// }

// send('start Downloads/login.bat');
?>