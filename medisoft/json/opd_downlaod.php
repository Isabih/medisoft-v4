
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Download JSON</title>
    <style>

        tr:hover {
            border: 2px solid red;
        }

        td {
            padding-left: 10px;
        }
    </style>
</head>

<body>
    <div style="margin-left:2%;background:whitesmoke;">
        <?php 
            include('../link.php');
            $cashFile = '../../database'.DIRECTORY_SEPARATOR.'opd_register.json';
            $cltt = json_decode(file_get_contents('../../database/opd_register.json'));
            $orders = json_decode(file_get_contents('../../database/orders.json'));


        ?>
        <span for="" ><h3>OPD Register</h3></span>
        <div style="display:flex;margin:1%;background:white; padding:2%;box-shadow: 0px 0px 4px #888888; border-radius:5px;">
            <?php
                // $query_client = "SELECT count(DISTINCT client_id) as clients FROM clients ";
                // $ret_val_client = mysqli_query($link, $query_client);
                // if (!$ret_val_client) {	die('Could not get data: ' . mysqli_error($link));	}
                // while ($row_client = mysqli_fetch_array($ret_val_client, MYSQLI_ASSOC)) {
                //     $clients=$row_client['clients'];
                // }
                if(file_exists($cashFile)) 
                {
                    echo'<a href="opd/opd_clients_reset.php" style="text-decoration: none;color:black;padding: 20px;margin:2px;" target="_blank" >
                    <span style="color:white; padding: 20px; margin:2px;background:#132AAA;box-shadow:1% solid black;border-radius:10px;">Reset Client OPD</span>';
                    // echo '<br><br><br>All Clients: <b>'.$clients.'</b></a>';
                }else{

                    echo'<h4>3</h4>.<a href="opd/opd_clients_reset.php" style="text-decoration: none;color:black;padding: 20px;margin:2px;" target="_blank" >
                    <span style="color:white; padding: 20px; margin:2px;background:red;box-shadow:1% solid black;border-radius:10px;">Reset Client OPD</span></a>';
                }
            ?> 
            <?php
                if(file_exists($cashFile))
                {
                    foreach($cltt as $client): $done =$client->id; endforeach;

                    echo'<a href="opd/opd_clients_reload.php?don='.$done.'" style="text-decoration: none;color:black;padding: 20px;margin:2px;" target="_blank" >
                    <span style="color:white; padding: 20px; margin:2px;background:#232323;box-shadow:1% solid black;border-radius:10px;">Reload Client OPD</span>';
                    if($done>0)
                    echo '<br><br><br>OPD not loaded : <b>'.$done.'</b></a>';
                    else
                    echo '<br><br><br>DEAL DONE</b></a>';

                }else{

                    echo'<h4>2</h4>.<a href="opd/opd_clients_reload.php" style="text-decoration: none;color:black;padding: 20px;margin:2px;" target="_blank" >
                    <span style="color:white; padding: 20px; margin:2px;background:red;box-shadow:1% solid black;border-radius:10px;">Reload Client OPD</span></a>';
                }
            ?>
            <?php
                $consul=0;
                foreach($cltt as $pcm){
                    $code=$pcm->client_id;
                    $da=$pcm->date;

                    foreach($orders as $order){
                        if($order->type=="consultation" && $order->client_id == $code && $order->date == $da){
                            $consul+=$order->id;
                        }
                    }
                }

                if(file_exists($cashFile)) 
                {
                    echo'<a href="opd/opd_consult_reset.php?don='.$consul.'" style="text-decoration: none;color:black;padding: 20px;margin:2px;" target="_blank" >
                    <span style="color:white; padding: 20px; margin:2px;background:#132AAA;box-shadow:1% solid black;border-radius:10px;">Reset Client OPD</span>';
                    // echo '<br><br><br>All consult: <b>'.$consult.'</b></a>';
                }else{
                    
                    echo'<h4>3</h4>.<a href="opd/opd_consult_reset.php" style="text-decoration: none;color:black;padding: 20px;margin:2px;" target="_blank" >
                    <span style="color:white; padding: 20px; margin:2px;background:red;box-shadow:1% solid black;border-radius:10px;">Reset Client OPD</span></a>';
                }
            
                
            ?> 
            <?php 
                if(file_exists($cashFile))
                {
                    echo'<a href="opd/opd_consult_reload.php?don='.$consul.'" style="text-decoration: none;color:black;padding: 20px;margin:2px;" target="_blank" >
                    <span style="color:white; padding: 20px; margin:2px;background:#232323;box-shadow:1% solid black;border-radius:10px;">Reload Client OPD</span>';
                    if($consul>0)
                    echo '<br><br><br>Consult not loaded : <b>'.$consul.'</b></a>';
                    else
                    echo '<br><br><br><b>DEAL DONE</b> <b>'.$consul.'</b></a>';

                }else{

                    echo'<h4>2</h4>.<a href="opd/opd_consult_reload.php" style="text-decoration: none;color:black;padding: 20px;margin:2px;" target="_blank" >
                    <span style="color:white; padding: 20px; margin:2px;background:red;box-shadow:1% solid black;border-radius:10px;">Reload Client OPD</span></a>';
                }
            ?>
            <?php
                if(file_exists($cashFile))
                {
                    echo'<a href="opd_temp.php?don='.$done.'" style="text-decoration: none;color:black;padding: 20px;margin:2px;" target="_blank" >
                    <span style="color:white; padding: 20px; margin:2px;background:#09F;box-shadow:1% solid black;border-radius:10px;">Download Register OPD</span></a>';
                }else{


                    echo'<h4>2</h4>.<a href="opd_temp.php" style="text-decoration: none;color:black;padding: 20px;margin:2px;" target="_blank" >
                    <span style="color:white; padding: 20px; margin:2px;background:red;box-shadow:1% solid black;border-radius:10px;">Download Register OPD</span></a>';
                }
            ?>
        </div>
        <span>&nbsp;</span>
    </div>
</body>

</html>