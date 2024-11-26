<?php
    include '../link.php';
    $data = array();
    if(isset($_GET["query"]))
    {
        $query = "SELECT DISTINCT comment FROM evaluations WHERE pcmid=215 and comment LIKE '".$_GET["query"]."%' ORDER BY comment ASC LIMIT 10";
        $statement=mysqli_query($link,$query);
        while($row = mysqli_fetch_array($statement))
        {  
            $data[] = $row["comment"]; 
        }
    }
    echo json_encode($data);
?>