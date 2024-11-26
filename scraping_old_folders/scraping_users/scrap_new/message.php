<html>
<head>
<meta http-equiv="refresh" content="5">
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
<?php
$che = file_exists("content.json");
if ($che == 1){
    $status=unlink('content.json');    
    if($status){  
    echo "File deleted successfully";    
    }else{  
    echo "Sorry!";    
    }  
}
else{
    echo "Nothing Yet";
}
?>
</body>
</html>