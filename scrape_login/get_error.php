<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">    
    <meta http-equiv="refresh" content="5">    
</head>
<body style="text-align: center;background-color:aliceblue;">
<?php
// error.txt only exists after the scraper has written an error; without it there is simply nothing to show
$errFile = __DIR__ . '/error.txt';
$vouch = is_readable($errFile) ? @file_get_contents($errFile) : '';
echo $vouch === false ? '' : $vouch;
?>    
</body>
</html>

