<!doctype html>
<html lang="en">

<head>
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>PCMI</title>
    <style>
.button {
    border:hidden;
  display: inline-block;
  border-radius: 4px;
  background-color:#069;
  color: #FFFFFF;
  text-align: center;
  font-size: 16px;
  width: auto;
  transition: all 0.5s;
  cursor: pointer;
  margin: 12px;
  padding: 12px;
}
.button span {
  cursor: pointer;
  display: inline-block;
  position: relative;
  transition: 0.5s;
}
.button span:after {
  content: '»';
  position: absolute;
  opacity: 0;
  top: 0;
  right: -20px;
  transition: 0.5s;
}
.button:hover span {
  padding-right: 25px;
}
.button:hover span:after {
  opacity: 1;
  right: 0;
}

</style>
</head>

<body style="background-image:image('img/register.png');">
    <h3 class="text-center">Registre des Consultations Externes(Register for out Patient Department)</h3>
    <!-- Table Data -->
    <div style="background-color:#FFB; width:max-content;">
        <hr>
        <input type="text" style=" padding: 12px 20px;  margin: 8px 0;  display: inline-block;  border: 1px solid #ccc;  border-radius: 4px;  box-sizing: border-box;" id="myInput" onkeyup='tableSearch()' placeholder="search client by code">
        <a href="export_yellow.php"></a>
        <form action="export_yellow.php" method="post">
            <button class="button" type="submit" name="export"><span>export yellow</span></button>
        </form>
        <table border="1" class="table" id="myTable" data-filter-control="true" data-show-search-clear-button="true" cellspacing="0" cellpadding="0">
            <tr >
                <th>Date</th>
                <th rowspan="2">Code</th>
                <th>Non</th>
                <th>Age en jours</th>
                <th>Poids</th>
                <th rowspan="2">Plaintes actuelles</th>
                <th colspan="7">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION Si le signe est présent, cochez la case!</th>
                <th rowspan="2">Etat vaccinal à jour</th>
                <th rowspan="2">Autres problèmes</th>
                <th>Traitement </th>
                <th rowspan="2">Conseilller la mère </th>
                <th rowspan="2">Quand revenir <br> Immédiatement</th>
                <th rowspan="2">Réfère à</th>
                <th colspan="2">SUIVI</th>
            </tr>

            <tr>
                <th>No de serie</th>
                <th>Addresse</th>
                <th>Sexe</th>
                <th>To</th>
                <th>Rechercher une maladie grave ou une infection 
                    <br>bacterienne grave, une hypotherimie moderee et une 
                    <br>infection bacterienne locale
                </th>
                <th>Recherche d'une petit <br> poids </th>
                <th>Recherche d'une Infection <br> oculaire</th>
                <th>Rechercher l'ictère <br> néonatal </th>
                <th>VIH/SIDA</th>
                <th>Diffucltès d'alimentation </th>
                <th>Evaluer l'allaitement</th>
                <th>Medicament reçu</th>
                <th>Rendez-vous de <br> suivi (date)</th>
                <th>Fait le Date <hr> resultats</th>
            </tr>
            <?php
                require('link.php');
                $i=0;
                $query1 = "SELECT DISTINCT evaluations_yellow.client_id,evaluations_yellow.date FROM evaluations_yellow ORDER BY evaluations_yellow.id ASC";
                $result1 = mysqli_query($link,$query1);
                while ($row1 = mysqli_fetch_array($result1)) {
                    $code=$row1['client_id'];
                    $date=$row1['date'];
                    $query2 = "SELECT beneficiary,chef,age,sex FROM clients WHERE client_id=$code";
                    $result2 = mysqli_query($link,$query2);
                    while ($row2 = mysqli_fetch_array($result2)) {
                        $i++;
                        $age=$row2['age'];
                        $sex=$row2['sex'];
                        $year=strtotime(date('Y-m-d'));
                        //-----------Poids------------------
                        $query3 = "SELECT value FROM evaluations_yellow WHERE pcmid=307 AND evaluations_yellow.date='$date' AND client_id=$code";
                        $result3 = mysqli_query($link,$query3);
                        while ($row3 = mysqli_fetch_array($result3)) {
                            $Poids=$row3['value'];
                        }
                        //-----------Taille------------------
                        $query3 = "SELECT value FROM evaluations_yellow WHERE pcmid=211 AND evaluations_yellow.date='$date' AND client_id=$code";
                        $result3 = mysqli_query($link,$query3);
                        while ($row3 = mysqli_fetch_array($result3)) {
                            $Taille=$row3['value'];
                        }

                        //-----------Temperature--------------
                        $query3 = "SELECT value FROM evaluations_yellow WHERE pcmid=308 AND evaluations_yellow.date='$date' AND client_id=$code";
                        $result3 = mysqli_query($link,$query3);
                        while ($row3 = mysqli_fetch_array($result3)) {
                            $Temperature=$row3['value'];
                        }
                      
                        //-------------Plaintes---------------
                        $query3 = "SELECT comment FROM evaluations_yellow WHERE pcmid=309 AND evaluations_yellow.date='$date' AND client_id=$code";
                        $result3 = mysqli_query($link,$query3);
                        while ($row3 = mysqli_fetch_array($result3)) {
                            $Plaintes=$row3['comment'];
                        }                    
                        
                        //-------RMGIGB-----
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=310";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb310='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb310='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                        //============================================
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=311";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb311='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb311='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                        //============================================
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=312";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb312='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb312='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                        //============================================
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=313";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb313='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb313='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //============================================
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=314";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb314='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb314='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }    
                        //============================================
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=314";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb314='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb314='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }  
                        //-------------Toux et/ou Difficultés Respiratoirres-------------------
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=315";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb315='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb315='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                        //==================================================     
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=316";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb316='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb316='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }                       
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=317";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb317='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb317='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }                       
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=318";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb318='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb318='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=319";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb319='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb319='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=320";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb320='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb320='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }   
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=321";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb321='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb321='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }   
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=322";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb322='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb322='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }   
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=323";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb323='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb323='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }

                        //==================================================     
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=324";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rmgigb324='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rmgigb324='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }

                        //--------------------RPP-------------------------
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=325";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rpp325='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rpp325='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }  

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=326";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rpp326='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rpp326='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }       

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=327";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rpp327='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rpp327='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=328";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rpp328='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rpp328='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=329";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rpp329='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rpp329='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=330";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rpp330='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rpp330='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //=============================RIO=============================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=331";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rio331='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rio331='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=332";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rio332='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rio332='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=333";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rio333='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rio333='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=334";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rio334='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rio334='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=335";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rio335='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rio335='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=336";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rio336='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rio336='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================RIN================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=337";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rin337='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rin337='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=338";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rin338='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rin338='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=339";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rin339='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rin339='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=340";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rin340='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rin340='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=341";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rin341='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rin341='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=342";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $rin342='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $rin342='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //--------------------VIH---------------------------------    

                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=343";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $vih343='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $vih343='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=344";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $vih344='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $vih344='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=345";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $vih345='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $vih345='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=346";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $vih346='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $vih346='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=347";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $vih347='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $vih347='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=348";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $vih348='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $vih348='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=349";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $vih349='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $vih349='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //==========================DA================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=350";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $da350='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $da350='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=351";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $da351='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $da351='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=352";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $da352='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $da352='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=353";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $da353='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $da353='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=354";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $da354='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $da354='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=355";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $da355='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $da355='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=356";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $da356='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $da356='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=357";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $da357='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $da357='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=358";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $da358='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $da358='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=359";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $da359='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $da359='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=360";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $da360='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $da360='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //=========================EA=================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=361";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $ea361='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $ea361='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=362";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $ea362='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $ea362='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }                         

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=363";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $ea363='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $ea363='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=364";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $ea364='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $ea364='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }  
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=365";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $ea365='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $ea365='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }                        

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=366";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $ea366='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $ea366='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=367";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $ea367='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $ea367='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=368";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $ea368='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $ea368='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=369";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $ea369='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $ea369='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=370";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $ea370='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $ea370='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 

                        //----------------BCG -----------------------
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=371";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $bcg371='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $bcg371='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 

                        //==========================Polio================================
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=372";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $polio372='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $polio372='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }

                        //==========================VPAJ================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=373";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $vpaj373='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $vpaj373='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================AP================================    
                        $ap374='';
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=374";
                        $retval_select = mysqli_query($link,$select);
                            while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $ap374=$row3['comment'];
                            } 
                            
                        //==========================CM================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=375";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $cm375='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $cm375='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=376";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $cm376='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $cm376='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=377";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $cm377='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $cm377='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=378";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $cm378='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $cm378='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=379";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $cm379='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $cm379='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //===========================QRI===============================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=380";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $qri380='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $qri380='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }                         


                        //-----------------------------------------------------------
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=381";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $qri381='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $qri381='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }       
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=382";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $qri382='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $qri382='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=383";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $qri383='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $qri383='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=384";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $qri384='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $qri384='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=385";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $qri385='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $qri385='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }                         
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=386";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $qri386='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $qri386='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 

                        //-------------------------REFERENCE------------------------
                        $ref387='';
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=387";
                        $retval_select = mysqli_query($link,$select);
                            while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $ref387=$row3['comment'];
                            }    
                        
                        //=========================SUIVI================================= 
                        $suivi388='';   
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=388";
                        $retval_select = mysqli_query($link,$select);
                            while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $suivi388=$row3['comment'];
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=389";
                        $retval_select = mysqli_query($link,$select);
                            while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $suivi389=$row3['comment'];
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=390";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $suivi390='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $suivi390='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }                         

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=391";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $suivi391='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $suivi391='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=392";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $suivi392='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $suivi392='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }   
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=393";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $suivi393='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $suivi393='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }     
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=394";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $suivi394='&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot52.png" />';
                            }
                            else{
                                $suivi394='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot53.png" />';
                            }   
                        
                        //=======================MEDICINES============================    
                        $ii=0; 
                        if (!empty($code))
                        {
                        $med='';
                        $products = "SELECT * FROM orders,products WHERE orders.client_id=$code AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$date'";
                        $retval = mysqli_query($link,$products);
                        if(! $retval ){  die('Could not get data: ' . mysqli_error($link));  }                         
                        while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                        {
                        $itm=$row['description'];				
                        $ii++;
                        // $med= '<span style=" border-bottom:0px solid #000;"><br><br>'.$ii.'-'.$row['description'];
                        $pos = "SELECT posologie FROM posologie WHERE item='$itm' AND client_id='$code' AND date='$date'";
                        $retval1 = mysqli_query($link,$pos);
                        if(! $retval1 ){ die('Could not get data: ' . mysqli_error($link)); }    
                        while($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
                        { $posol=$rowp['posologie']; //}
                        $med.= '<span style=" border-bottom:0px solid #000;">'.$ii.'-'.$row['description'];
                        $med.='<b>(<font color="red">'.$posol.'</font>)</b><br>';				 
                        $med.='</span>';
                        }
                        }
                        }  
            ?>
            <tr >
                <td style="text-align: center;" ><?php echo $date.'<hr>'.$i; ?></td>
                <td style="text-align: center;" ><?php echo $code; ?></td>
                <td style="text-align: center;" ><?php echo $row2['beneficiary'] .'<br><br>'. $row2['chef']; ?></td>
                <td style="text-align: center;" ><?php echo round(($year-strtotime($age))/60/60/24/30).'<br><br>'.$sex; ?></td>
                <td style="text-align: center;" >
                    <div style=" border-bottom:1px solid #000;"><?php echo $Poids; ?>&nbsp;Kg<br><br></div><br><br><?php echo $Temperature; ?>&deg; C
                </td>
                <td style="text-align: center;" ><?php echo $Plaintes; ?></td>
                <td>
                    <?php echo $rmgigb310 ?> &nbsp;Convulsion<br>                            
                    <?php echo $rmgigb311 ?> &nbsp;Incapable de s\'alimenter <br>
                    <?php echo $rmgigb312 ?> &nbsp;Respiration rapide ( 60 resp/min)<br>
                    <?php echo $rmgigb313 ?> &nbsp;Tirage sous-costal grave <br>
                    <?php echo $rmgigb314 ?> &nbsp;Geignement expiratoire <br>
                    <?php echo $rmgigb315 ?> &nbsp;Movement si stimulation <br>
                    <?php echo $rmgigb316 ?> &nbsp;Pas de mouvement même à la stimulation <br>
                    <?php echo $rmgigb317 ?> &nbsp;Température &gt; 37,5<sup>o</sup>C <br>
                    <?php echo $rmgigb318 ?> &nbsp;Température &lt; 35,5<sup>o</sup>C <br>
                    <?php echo $rmgigb319 ?> &nbsp;Rougeur omblical s\'étendants à la peau <br>
                    <?php echo $rmgigb320 ?> &nbsp;pustules cutanées <br>

                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php echo $rmgigb321 ?> &nbsp;Infection bactérienne grave ou maladie grave <br>
                    <?php echo $rmgigb322 ?> &nbsp;Infection bactérienne locale <br>
                    <?php echo $rmgigb323 ?> &nbsp;Hypothermie modérée <br>
                    <?php echo $rmgigb324 ?> &nbsp;Infection bactérienne peu probable et pas d\'hypothérmie <br><br><br><br>
                
                </td>
                <td><br>
                    <?php echo $rpp325 ?> &nbsp; &lt; 1500g <br>
                    <?php echo $rpp326 ?> entre 1500g et 2500g<br>
                    <?php echo $rpp327 ?> &nbsp; &gt; 2500g <br><br><br><br><br><br><br><br><br><br><br><br>

                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php echo $rpp328 ?> &nbsp;Trés Petit Poids <br>
                    <?php echo $rpp329 ?> &nbsp; Petit Poids <br>
                    <?php echo $rpp330 ?> &nbsp; Pas de Petit Poids
                </td>
                <td>
                    <?php echo $rio331 ?> &nbsp;Yeux anflés <br>
                    <?php echo $rio332 ?> &nbsp;Yeux pulerents <br>
                    <?php echo $rio333 ?> &nbsp;Pas d\'Yeux enflés ni pulurents <br><br><br><br><br><br><br><br><br><br><br>

                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php echo $rio334 ?> &nbsp;Gonococcie Oculaire Probable <br>
                    <?php echo $rio335 ?> &nbsp;Conjoctivite <br>
                    <?php echo $rio336 ?> &nbsp;Pas d\'infection occulaire <br>
                </td>
                <td>
                    Quand la jaunisse a-t-elle apparu? <br>
                    <?php echo $rin337 ?> &nbsp; &lt; 24h de vie <br>
                    <?php echo $rin338 ?> &nbsp; &gt; 24h de vie <br>
                    <?php echo $rin339 ?> &nbsp;mains & pieds <br><br><br><br><br><br><br><br><br><br>
                    
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php echo $rin340 ?> &nbsp;Ictère grave <br>
                    <?php echo $rin341 ?> &nbsp;Ictère <br>
                    <?php echo $rin342 ?> &nbsp;Pas d\'Ictère <br>
                </td>
                <td>
                    <?php echo $vih343 ?> &nbsp;Mère et/ou Père séropositif <br>
                    <?php echo $vih344 ?> &nbsp;Sérologie des 2 parents inconue <br>
                    <?php echo $vih345 ?> &nbsp;Un parent séronégatif, l\'autre Inconnu <br>
                    <?php echo $vih346 ?> &nbsp;Sérologie des 2 parents négative <br><br><br><br><br><br><br>

                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php echo $vih347 ?> &nbsp;Transmission VIH Possible <br>
                    <?php echo $vih348 ?> &nbsp;Transmisssion VIH Probable <br>
                    <?php echo $vih349 ?> &nbsp;Transmission VIH Peu Probable <br>
                </td>
                <td>
                    <?php echo $da350 ?> &nbsp;Incapable de se nourrir <br>
                    <?php echo $da351 ?> &nbsp;Incapable de têter <br>
                    <?php echo $da352 ?> &nbsp;Mauvaise prise de sein <br>
                    <?php echo $da353 ?> &nbsp;Pas de succion <br>
                    <?php echo $da354 ?> &nbsp;Succion non efficace <br>
                    <?php echo $da355 ?> &nbsp;Reçoit d\'autres aliments ou liquides Observer dans la bouche <br>
                    <?php echo $da356 ?> &nbsp;Muguet <br>
                    <?php echo $da357 ?> &nbsp;Malformation au niveau dela bouche (bec de lièvre,...) <br><br><br><br>
                    
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php echo $da358 ?> &nbsp;Maladie ou infection bactérienne grave <br>
                    <?php echo $da359 ?> &nbsp;Problème d\'alimentation <br>
                    <?php echo $da360 ?> &nbsp;Pas de problème d\'alimentation <br>
                </td>
                <td>
                    <?php echo $ea361 ?> &nbsp;Le menton touche le sein<br>
                    <?php echo $ea362 ?> &nbsp;La bouche grandement ouverte<br>
                    <?php echo $ea363 ?> &nbsp;Lèvre inferieur éversé<br><br>
                    vers l\'exterieur<br>
                    <?php echo $ea364 ?> &nbsp; L\'aréole plus visible au dessus<br><br><br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    - Prise de sein:<br>
                    <?php echo $ea365 ?> Bonne
                    <?php echo $ea366 ?>Mauvaise
                    <?php echo $ea367 ?> Pas du tout<br><br>
                    - Succion:<br>
                    <?php echo $ea368 ?>Efficace 
                    <?php echo $ea369 ?> Non-Efficace
                    <?php echo $ea370 ?> Pas du tout<br><br>
                </td>
                <td>
                    <?php echo $bcg371 ?>&nbsp;BCG<br>
                    * Polio:<br>
                    &nbsp;<?php echo $polio372 ?>&nbsp;0 <br><br><br><br><br><br><br><br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php echo $vpaj373 ?>Vaccination pas à jour
                </td>
                <td ><br><br><br><br>&nbsp;<?php echo $ap374 ?></td>
                <td ><br><br><br>&nbsp;<?php echo $med ?></td>
                <td >
                    <?php echo $cm375 ?> &nbsp; Allaitement<br>
                    <?php echo $cm376 ?> &nbsp; Garde le nouveau-é à <br>
                    <?php echo $cm377 ?> &nbsp; Espacement des naissances <br>
                    <?php echo $cm378 ?> &nbsp; Soins du nouveau-né à domicile<br>
                    <?php echo $cm379 ?> &nbsp; Quand revenir<br> 
                </td>
                <td >                            
                    <?php echo $qri380 ?> &nbsp; S\'alimente difficilement<br>
                    <?php echo $qri381 ?> &nbsp; Devient plus malade<br>
                    <?php echo $qri382 ?> &nbsp; Dèveloppe de la fièvre<br>
                    <?php echo $qri383 ?> &nbsp; Respire rapidement<br> 
                    <?php echo $qri384 ?> &nbsp; Respire Léthargique<br> 
                    <?php echo $qri385 ?> &nbsp; Respiration difficile<br> 
                    <?php echo $qri386 ?> &nbsp; L\'abdomen semble froid<br> 
                </td>
                <td ><br><br><br>&nbsp;<?php echo $ref387 ?></td>
                <td ><br><br><br>&nbsp;<?php echo $suivi388 ?></td>
                <td ><br>
                    Fait le <br>(date): <u><b><?php echo $suivi389; ?></b></u><br><br><br>                         
                    <?php echo $suivi390; ?> &nbsp; Amélioré<br>
                    <?php echo $suivi391; ?> &nbsp; Détélioré <br>
                    <?php echo $suivi392; ?> &nbsp; Stationaire<br>
                    <?php echo $suivi393; ?> &nbsp; Non documenté<br> 
                    <?php echo $suivi394; ?> &nbsp; Décédé<br> 
                </td>
            </tr>
            <?php }}?>

</table>
</div>

<script type="application/javascript">
function tableSearch() {
    let input, filter, table, tr, td, txtValue;

    //Intialising Variables
    input = document.getElementById("myInput");
    filter = input.value.toUpperCase();
    table = document.getElementById("myTable");
    tr = table.getElementsByTagName("tr");

    for (let i = 0; i < tr.length; i++) {
        td = tr[i].getElementsByTagName("td")[1];
        if (td) {
            txtValue = td.textContent || td.innerText;
            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    }

}
</script>
</body>

<footer></footer>

</html>
