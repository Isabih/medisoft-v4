<?php
    function chech_box_ac($checked,$disabled){
        include('../link.php');
        echo'<input type="checkbox" id="pcm3" name="pcmi3" value="3" onclick="checkthis(this.type,'.date('Ymd',strtotime($date));
        echo' ,this.value,this.name,'.$code.';,false)"'; 
        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$in_id1";
        $retval_select = mysqli_query($link,$select);
        if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$in_id1";
        $retval_select = mysqli_query($link,$select);
        if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'disabled'; }
        echo'/>';
    }
?>
<?php echo left_radio_box("Signes Generaux de danger, Toux, Diarrhée",1,'GroupName')?>
<?php echo left_radio_box("Fievre, Problemes d'oreille",2,'GroupName')?>
<?php echo left_radio_box("Anemie, Etat Nutritionnel, Infection à VIH",3,'GroupName')?>
<?php echo left_radio_box("Risque de TB, Etat vaccinal, Vitamine A et Déparasitage",4,'GroupName')?>
<?php echo left_radio_box("Evaluer l'alimentation, Autres problemes",5,'GroupName')?>
<?php echo left_radio_box("Conseils à la mère, Quand revenir immédiatement ",6,'GroupName')?>
<?php echo left_radio_box("SUIVI, Nom, Prenom et Signature",7,'GroupName')?>
<?php echo left_radio_box("Autre",8,'GroupName')?>