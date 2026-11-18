<?php
function umusambi($dbh, $period, $orders, $table, $name, $id, $type, $limit){
			
    $date = date("Y-m-d", strtotime($period));
    $date2 = date("Y-m-t", strtotime($period));
    while ($date <= $date2) {
        $i = 0;
        $sumation = 0;
        $medx = "SELECT DISTINCT $name,$id FROM $orders, $table WHERE $orders.period='$period' AND $orders.type ='$type' LIMIT $limit";
        $query = $dbh->prepare($medx);
        $query->execute();
        $results = $query->fetchAll(PDO::FETCH_OBJ);
        if ($query->rowCount() > 0) {
            foreach ($results as $result) {
                $mex = $result->$name;
                $mexid = $result->$id;
                $i++;
                if ($i % 2 == 0)
                    echo '<tr bgcolor="#D9FFD9">';
                else
                    echo '<tr>';
                echo '<td>' . $i . '</td>';
                // echo '<td>' . $mexid . '</td>';
                echo '<td>' .substr($mex,0,80) . '</td>';
                $datee = date("Y-m-d", strtotime($period));
                $datee2 = date("Y-m-t", strtotime($period));
                while ($datee <= $datee2) {
                    // $med1 = "SELECT SUM(quantity) AS sum FROM $orders, $table WHERE $orders.type='$type' AND $orders.item = $mexid AND $orders.date='$datee' ";
                    $med1="	SELECT SUM(quantity) AS sum FROM $orders WHERE type = '$type' AND item = $mexid AND date='$datee'";
                    $qry = $dbh->prepare($med1);
                    $qry->execute();
                    $resultz = $qry->fetchAll(PDO::FETCH_OBJ);
                    if ($qry->rowCount() > 0) {
                        foreach ($resultz as $res) {
                            $conso = $res->sum;
                            // $medcost = $res->sum * $res->unityp; ---' . $res->item . '==' . $datee . '
                            echo '<td><strong>' . $res->sum . '</strong></td>';
                            $sumation+=$res->sum;
                        }
                    }
                    $datee++;
                }
                $summ = "SELECT SUM(quantity) AS tot FROM $orders WHERE period='$period' AND type='$type' AND item = $mexid ";
                $qr = $dbh->prepare($summ);
                $qr->execute();
                $resulz = $qr->fetchAll(PDO::FETCH_OBJ);
                if ($qr->rowCount() > 0) {
                    foreach ($resulz as $resu) {
                        echo '<td align="right"><font color="#FF0000"><strong>' . $resu->tot . '</strong></font></td>';
                    }
                }
                echo '</tr>';
                $date++;
            }
            echo '</table>';
        }
        break;
    }}
    ?>

