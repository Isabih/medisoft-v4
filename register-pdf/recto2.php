<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
error_reporting(1|0);
// Include the main TCPDF library (search for installation path).
require_once('config/tcpdf_config.php');
require_once('tcpdf.php');

// create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR); 
$pdf->SetAuthor('Nkubito');
$pdf->SetTitle('Medisoft');
$pdf->SetSubject('Register');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');

// set default header data
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING);

// set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// set some language-dependent strings (optional)
if (@file_exists(dirname(__FILE__).'/lang/eng.php')) {
    require_once(dirname(__FILE__).'/lang/eng.php');
    $pdf->setLanguageArray($l);
}

// ---------------------------------------------------------

// set font
$pdf->SetFont('helvetica', '', 13);

// add a page
$pdf->AddPage();

// $pdf->Write(0, 'REGISTRE DES ENFANTS AGE DE 2 MOIS ET PLUS', '', 0, 'R', true, 0, true, false, 10);

$pdf->SetFont('helvetica', '', 6);

// -----------------------------------------------------------------------------

    // Load table data from database
    function check($pcmi,$code){
        $output = '';
        $pcmi_eval = json_decode(file_get_contents('../../database/pcmi/v_pcmi.json'));
        $pcmi_clt = json_decode(file_get_contents('../../database/pcmi/v_pcmi_clients.json'));
        // foreach($pcmi_clt as $pcmi){

            foreach($pcmi_eval as $eval ){

                if($eval->pcmid == $code && $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                }else{
                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                }
            // }
        }
    }
    function LoadRecto($page) {
        $i=0;
        $c=0;
        $mon=$_POST['periode'];
        $output = '';
        $pcmi_clt = json_decode(file_get_contents('../../database/pcmi/v_pcmi_clients.json'));
        $pcmi_eval = json_decode(file_get_contents('../../database/pcmi/v_pcmi.json'));
        $district = json_decode(file_get_contents('../../database/sector.json'));
        $pcmi_labo = json_decode(file_get_contents('../../database/pcmi/v_pcmi_labo.json'));

        $c=0;
        foreach($pcmi_clt as $pcmi){
            if($pcmi->period == $mon){
                $c++; 
                $i++; 
                if($c==4){
                    $output.= '
                    <tr bgcolor="#E5E5E5">
                        <th rowspan="3" style="width: 2.3%;text-align: left;"> <center><div style="border-bottom:1px solid #000;margin-bottom:1px;text-align:center;">Date</div>No <br>d\'ordre</center></th>
                        <th colspan="1" rowspan="1" style="width: 8%;text-align: left;">Non Enfant</th>
                        <th colspan="1" rowspan="1" style="width: 3.1%;text-align: left;">Age en mois</th>
                        <th colspan="1" rowspan="1" style="width: 2.5%;text-align: left;">Poids</th>
                        <th rowspan="3" style="width: 1.3%;text-align: center;"> <center><br><br>NC</center></th>
                        <th rowspan="3" style="width: 1.3%;text-align: center;"> <center><br><br>AC</center></th>
                        <th rowspan="3" style="width: 6%;text-align: center;"> <center><br><br>Plaintes actuelles</center></th>
                        <th colspan="18" rowspan="2" style="width: 78%;text-align: center;">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION</th>
                    </tr>
                    <tr bgcolor="#E5E5E5">
                        <th colspan="1" rowspan="1">Non Parents</th>
                        <th colspan="1" rowspan="1">Sexe</th>
                        <th colspan="1" rowspan="1">Taille</th>
                    </tr>
                    <tr bgcolor="#E5E5E5">
                        <th rowspan="1">Addresse <br>(Secteur/village)</th>
                        <th rowspan="1">Code</th>
                        <th rowspan="1">To</th>
                        <th colspan="" rowspan="1" style="width: 9%;text-align: left;height:0px;">Signes Generaux de danger</th>
                        <th colspan="" rowspan="1" style="width: 8.3%;text-align: left;">Toux et/ou Difficultés Respiratoirres</th>
                        <th colspan="" rowspan="1" style="width: 10.3%;text-align: left;">Diarrhée</th>
                        <th colspan="2" style="width: 22.3%;text-align: center;">Fievre</th>
                        <th rowspan="1" style="width: 10.8%;text-align: left;">Problemes d\'oreille</th>
                        <th rowspan="1" style="width: 5%;text-align: left;">Anemie</th>
                        <th rowspan="1" style="width: 12.3%;text-align: left;">Etat Nutritionnel</th>
                    </tr>
                    <tr>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br><br><br><div style="border-bottom:1px solid #000;margin-bottom:1px;text-align:center;">'.$pcmi->date.'<br><br><br></div><br>'.$i.'</td>
                        <td style="text-align: center;"><br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;">'.strtoupper($pcmi->beneficiary).'<br><br><br></div><br><br>
                        <div style=" border-bottom:1px solid #000;">';
                        if($pcmi->insurance=='MUSA'){$output.=strtoupper($pcmi->chef);}
                        elseif($pcmi->insurance=='MUSA'){$output.=strtoupper($pcmi->chef);}
                        else{$output.='N/A';}
                        $output.='<br><br></div><br><br>';
                        foreach($district as $dist ){
                            if($dist->sector_code == $pcmi->sector){
                                $output.= strtoupper($dist->section).'-/-'.strtoupper($pcmi->village);
                            }
                        }
                        
                        
                        $output.='<br><br></td>
                        <td style="text-align: center;"><br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;">'.$pcmi->age.'<br><br><br></div><br><br>
                        <div style=" border-bottom:1px solid #000;">'.$pcmi->sex.'<br><br></div>
                        <br><br>'.$pcmi->client_id.'<br><br>
                        </td>
                        <td style="text-align: center;"><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;margin-bottom:1px;">';
                            foreach ($pcmi_eval as $eval) :  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid==210){$output.=  $eval->value;}   
                                }                                              
                            endforeach;
                            $output.='&nbsp;Kg<br><br><br></div><br><br>
                            <div style=" border-bottom:1px solid #000;">';
                            foreach ($pcmi_eval as $eval) :  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid==211){$output.=  $eval->value;}    
                                }                                            
                            endforeach;
                            $output.='&nbsp;cm<br><br></div><br><br>';
                            foreach ($pcmi_eval as $eval) :  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){                             
                                    if($eval->pcmid==212 ){$output.=  $eval->value;}   
                                }                                             
                            endforeach;
                            $output.='&deg; C
                        </td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br><br><br><br><br><br>';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){ 
                                    if($eval->pcmid == 214){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }
                                }
                            }
                            $output.='<span style="font-family:zapfdingbats;">3</span>';

                        $output.='</td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br><br><br><br><br><br>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 213){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }
                                }
                            }
                        $output.='</td>
                        <td style="text-align: center;"><br><br><br><br><br><br>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){                             
                                    if($eval->pcmid==215){$output.= strtoupper($eval->comment);}   
                                }
                            }                                             
                            
                        $output.='</td>
                        <td>&nbsp;<br><br><br>&nbsp;';

                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==1){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==1 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            $output.=' &nbsp;Incapable de boir<br>  ou de prendre le sein <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==2){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==2 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            }
                            
                            $output.=' &nbsp;Vomit tout <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==3){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==3 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp;Antécédents de convulsions au<br> cours de la maladie actuelle <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==4){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==4 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }

                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp;Léthargique/ inconcient <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==5){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==5 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }

                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp;Convulsions actuelles <br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            Signes de danger présent <br>
                            &nbsp;&nbsp;&nbsp;&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==6){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
    
                                    }
                                }
                            }
                            if($pid==6 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";

                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }

                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==6){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
           
                                    }
                                }
                            }
                            if($pid==6 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>                          
                        </td>
                        <td>&nbsp;<br><br><br>&nbsp;';
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid ==7){
                                    $pid=$eval->pcmid;$cid=$eval->client_id;

                                }
                            }
                        }
                        if($pid==7 && $cid== $pcmi->client_id){
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                        }else{
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==7){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        
                                    }
                                }
                            }
                            if($pid==7 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>
                            &nbsp;&nbsp;<u><b>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid==8 ){$output.= $eval->value;}   }}                                             
                           
                            $output.='</b></u> Jours<br>
                            Respiration: 
                            <u><b>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid==9 ){$output.= $eval->value;}  }}                                              
                            
                            $output.='</b></u> /minute<br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==10){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==10 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Respiration rapide <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==11){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==11 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Tirage sous-costal <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==12){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==12 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Stridor <br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==13){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==13 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pneumonie Grave<br> ou Maladie très grave <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==14){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==14 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";


                            $output.=' &nbsp; Pneumonie <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==15){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==15 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pas de pneumonie: Toux ou
                        </td>
                        <td><br><br><br>';
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid ==16){
                                    $pid=$eval->pcmid;$cid=$eval->client_id;

                                }
                            }
                        }
                        if($pid==16 && $cid== $pcmi->client_id){
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                        }else{
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output,6);

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==16){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        
                                    }
                                }
                            }
                            if($pid==16 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output,6);

                            $output.='&nbsp;NO<br>
                            &nbsp;&nbsp;<u><b>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid==216 ){$output.= $eval->value;}    }}                                            
                           
                            $output.='</b></u> Jours<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==17){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==17 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Diarrhée durant 14 jours <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==18){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==18 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Sang dans les selles <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==19){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==19 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Léthargique/ inconscient<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==20){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==20 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Agité/ Irritable <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==21){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==21 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Yeux enfoncés <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==22){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==22 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Boit avidement<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==23){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==23 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Incapable de boire ou boit difficilement<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==24){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==24 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pli cutanee s\'efface lentement<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==25){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==25 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pli cutanee s\'efface tres lentement
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==26){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==26 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Déshydratation sévère <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==27){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==27 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Signe evidents de Déshydratation <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==28){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==28 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pas de déshydratation <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==29){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==29 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Diarrhée persistante sévère <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==30){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==30 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Diarrhée persistante <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==31){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==31 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Diarrhée sanglante <br>
                        </td>
                        <td style="height:286px;">&nbsp;<br><br>';
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid ==34){
                                    $pid=$eval->pcmid;$cid=$eval->client_id;
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                }
                            }
                        }
                        if($pid==34 && $cid== $pcmi->client_id){
                            $output.="";
                        }else{
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        }
                        // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Fièvre depuis 7 jours <br> et présente tous les jours<br>';

                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==35){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==35 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Diarrhée modérée <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==36){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==36 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Vomissements mineurs <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==37){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==37 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Raideur de la nuque <br>
                            - Résultats de GE<br>';
                            // foreach($pcmi_eval as $eval ){
                            //     if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            //         if($eval->pcmid ==38){
                            //             $pid=$eval->pcmid;$cid=$eval->client_id;
                            //             $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            //         }
                            //     }
                            // }
                            foreach($pcmi_labo as $lab){
                                if( ($lab->date == $pcmi->date) && $lab->client_id == $pcmi->client_id && $lab->lab_order_item == "107"){
                                    // echo '&#x2611;';
                                    if($lab->result==1 ){
                                        $positif=$lab->result;$cid=$pcmi->client_id;
    
                                    }elseif($lab->result==3){
                                        $negatif=$lab->result;$cid=$pcmi->client_id;
    
                                    }
                                }else{
                                    $no_ge=999;
                                    // echo '&#x2611;';
                                }
                            }
                            if($positif==1 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }elseif($negatif==3 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }elseif($no_ge==999){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;Positive &nbsp;';
                            foreach($pcmi_labo as $lab){
                                if( ($lab->date == $pcmi->date) && $lab->client_id == $pcmi->client_id && $lab->lab_order_item == "107"){
                                    // echo '&#x2611;';
                                    if($lab->result==1 ){
                                        $positif=$lab->result;$cid=$pcmi->client_id;
    
                                    }elseif($lab->result==3){
                                        $negatif=$lab->result;$cid=$pcmi->client_id;
    
                                    }
                                }else{
                                    $no_ge=999;
                                    // echo '&#x2611;';
                                }
                            }
                            if($positif==1 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }elseif($negatif==3 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }elseif($no_ge==999){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Negative<br>
                            - Résultats de TDR<br>'; 

                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_idv){
                                    if($eval->pcmid ==397){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==397 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;Positive &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==399){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==399 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Negative<br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==39){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==39 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Paludisme Grave <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==40){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==40 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Maladie fébrile très Grave <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==41){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==41 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Paludisme simple avec <br> Troubles digestifs mineurs <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==42){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==42 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Paludisme simple <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==43){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==43 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Paludisme peu probable <br><br>
                        </td>
                        <td>&nbsp;<br><br>';
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                                if($eval->pcmid == 44){
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                }else{
                                    // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                            }
                        }
                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Antécédents de rougeole au cours des 3 derniers mois <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==45){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==45 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Eruption géneralisée et un des signes suivats: <br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==46){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==46 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; toux<br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==47){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==47 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; yeux rouges <br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==48){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==48 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; écoulement nasal <br>
                            -><i><b>Rougeole?';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==49){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        
                                    }
                                }
                            }
                            if($pid==49 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==49){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        
                                    }
                                }
                            }
                            if($pid==49 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br> </b></i><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==50){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==50 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Ulcerations dans la bouche<br>
                            &nbsp;&nbsp;&nbsp;&nbsp;-Si ulcérations:<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==51){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==51 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='  profondes et/ou étendues? <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==52){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==52 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Opacités de la cornée<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==53){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==53 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pus aux yeux<br>
                            <hr>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==54){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==54 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Rougeole grave et compliquée<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==55){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==55 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Rougeole avec complications <br> aux yeux et/ou à la Bouche<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==56){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==56 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Rougeole<br>
                        </td>
                        <td>&nbsp;<br><br><br><br>';
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid ==57){
                                    $pid=$eval->pcmid;$cid=$eval->client_id;
                                    
                                }
                            }
                        }
                        if($pid==57 && $cid== $pcmi->client_id){
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                        }else{
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        }
                        // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==57){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        
                                    }
                                }
                            }
                            if($pid==57 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==58){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==58 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Douleur d\'oreille<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==59){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==59 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Ecoulement d\'oreille depuis <u><b>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){                             
                                if($eval->pcmid==60 ){$output.=  $eval->value;} }}                                               
                         
                            $output.='</b></u>&nbsp;jours<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==61){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==61 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp; Douleur à la pression du tragus <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==62){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==62 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Gonflement douloureux derrière l\'oreille <br><br><br><br><br>
                            
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==63){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==63 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Mastoïdïte <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==64){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==64 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Infection Aigue de l\'oreille <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==65){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==65 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Infection chronique de l\'oreille <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==66){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==66 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pas d\'infection d\'oreille <br>
                        </td>
                        <td>&nbsp;<br><br><br><br><br>
                            Pâleur palmaire<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==67){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==67 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                        // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Sévère<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==68){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==68 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Légère <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==69){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==69 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Absente<br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(Pas de pâleur) <br>
                            <br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==70){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==70 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Anémie sévère<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==71){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==71 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Anémie Légère<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==86){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==86 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pas d\'anémie<br> 
                        </td>
                        <td height="215px"><br><br><br><br><br>
                            Œdème des deux pieds? <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==73){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;

                                    }
                                }
                            }
                            if($pid==73 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==73){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==73 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>
                            Signe de gravite? <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==74){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
         
                                    }
                                }
                            }
                            if($pid==74 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==74){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==74 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>
                            MUAC (en mm) <u><b>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){                             
                                if($eval->pcmid==75 ){$output.=  $eval->value;} }}                                               
                              
                            $output.='</b></u><br><br>   
                            <table border="1">
                                <tr>
                                    <td style="width: 40%;text-align: left;">SD</td>
                                    <td style="width: 20%;text-align: center;">P/T</td>
                                    <td style="width: 20%;text-align: center;">T/A</td>
                                    <td style="width: 20%;text-align: center;">P/A</td>
                                </tr>
                                <tr>
                                    <td style="text-align: left;">&nbsp;< -3</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval == 76){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 77){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 78){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                </tr>
                                <tr>
                                    <td style="text-align: left;">&nbsp;Entre -2 et -3</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 79){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 80){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 81){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                </tr>
                                <tr >
                                    <td style="text-align: left;">&nbsp;> -2</td>
                                    <td style="text-align: center; margin:5px;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 82){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 83){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 84){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td> 
                                </tr>
                            </table><br><br><br>
                            <hr><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==85){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==85 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition Aigue sévère avec complication<br>';    
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==86){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==86 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition Aigue modérée avec complication<br>';
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==87){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==87 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition Aigue sévère sans complication<br>';
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==88){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==88 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition Aigue modérée sans complication<br>';
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==89){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==89 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition chronique sévère<br>';
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==90){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==90 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition chronique modérée<br>';
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==91){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==91 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Pas de Malnutrition
                        </td><br>&nbsp;
                    </tr>';        
                    $c=1;
                }else{   
                    $output.= '
                    <tr>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br><br><br><div style="border-bottom:1px solid #000;margin-bottom:1px;text-align:center;">'.$pcmi->date.'<br><br><br></div><br>'.$i.'</td>
                        <td style="text-align: center;"><br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;">'.strtoupper($pcmi->beneficiary).'<br><br><br></div><br><br>
                        <div style=" border-bottom:1px solid #000;">';
                        if($pcmi->insurance=='MUSA'){$output.=strtoupper($pcmi->chef);}
                        elseif($pcmi->insurance=='MUSA'){$output.=strtoupper($pcmi->chef);}
                        else{$output.='N/A';}
                        $output.='<br><br></div><br><br>';
                        foreach($district as $dist ){
                            if($dist->sector_code == $pcmi->sector){
                                $output.= strtoupper($dist->section).'-/-'.strtoupper($pcmi->village);
                            }
                        }
                        
                        
                        $output.='<br><br></td>
                        <td style="text-align: center;"><br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;">'.$pcmi->age.'<br><br><br></div><br><br>
                        <div style=" border-bottom:1px solid #000;">'.$pcmi->sex.'<br><br></div>
                        <br><br>'.$pcmi->client_id.'<br><br>
                        </td>
                        <td style="text-align: center;"><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;margin-bottom:1px;">';
                            foreach ($pcmi_eval as $eval) :  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid==210){$output.=  $eval->value;}   
                                }                                              
                            endforeach;
                            $output.='&nbsp;Kg<br><br><br></div><br><br>
                            <div style=" border-bottom:1px solid #000;">';
                            foreach ($pcmi_eval as $eval) :  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid==211){$output.=  $eval->value;}    
                                }                                            
                            endforeach;
                            $output.='&nbsp;cm<br><br></div><br><br>';
                            foreach ($pcmi_eval as $eval) :  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){                             
                                    if($eval->pcmid==212 ){$output.=  $eval->value;}   
                                }                                             
                            endforeach;
                            $output.='&deg; C
                        </td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br><br><br><br><br><br>';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){ 
                                    if($eval->pcmid == 214){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }
                                }
                            }
                            $output.='<span style="font-family:zapfdingbats;">3</span>';

                        $output.='</td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br><br><br><br><br><br>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 213){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }
                                }
                            }
                        $output.='</td>
                        <td style="text-align: center;"><br><br><br><br><br><br>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){                             
                                    if($eval->pcmid==215){$output.= strtoupper($eval->comment);}   
                                }
                            }                                             
                            
                        $output.='</td>
                        <td>&nbsp;<br><br><br>&nbsp;';

                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==1){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==1 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            $output.=' &nbsp;Incapable de boir<br>  ou de prendre le sein <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==2){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==2 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            }
                            
                            $output.=' &nbsp;Vomit tout <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==3){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==3 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp;Antécédents de convulsions au<br> cours de la maladie actuelle <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==4){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==4 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }

                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp;Léthargique/ inconcient <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==5){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==5 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }

                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp;Convulsions actuelles <br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            Signes de danger présent <br>
                            &nbsp;&nbsp;&nbsp;&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==6){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
    
                                    }
                                }
                            }
                            if($pid==6 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";

                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }

                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==6){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
           
                                    }
                                }
                            }
                            if($pid==6 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>                          
                        </td>
                        <td>&nbsp;<br><br><br>&nbsp;';
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid ==7){
                                    $pid=$eval->pcmid;$cid=$eval->client_id;

                                }
                            }
                        }
                        if($pid==7 && $cid== $pcmi->client_id){
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                        }else{
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==7){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        
                                    }
                                }
                            }
                            if($pid==7 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>
                            &nbsp;&nbsp;<u><b>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid==8 ){$output.= $eval->value;}   }}                                             
                           
                            $output.='</b></u> Jours<br>
                            Respiration: 
                            <u><b>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid==9 ){$output.= $eval->value;}  }}                                              
                            
                            $output.='</b></u> /minute<br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==10){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==10 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Respiration rapide <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==11){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==11 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Tirage sous-costal <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==12){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==12 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Stridor <br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==13){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==13 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pneumonie Grave<br> ou Maladie très grave <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==14){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==14 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";


                            $output.=' &nbsp; Pneumonie <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==15){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==15 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pas de pneumonie: Toux ou
                        </td>
                        <td><br><br><br>';
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid ==16){
                                    $pid=$eval->pcmid;$cid=$eval->client_id;

                                }
                            }
                        }
                        if($pid==16 && $cid== $pcmi->client_id){
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                        }else{
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output,6);

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==16){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        
                                    }
                                }
                            }
                            if($pid==16 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output,6);

                            $output.='&nbsp;NO<br>
                            &nbsp;&nbsp;<u><b>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid==216 ){$output.= $eval->value;}    }}                                            
                           
                            $output.='</b></u> Jours<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==17){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==17 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Diarrhée durant 14 jours <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==18){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==18 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Sang dans les selles <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==19){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==19 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Léthargique/ inconscient<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==20){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==20 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Agité/ Irritable <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==21){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==21 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Yeux enfoncés <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==22){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==22 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Boit avidement<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==23){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==23 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Incapable de boire ou boit difficilement<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==24){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==24 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pli cutanee s\'efface lentement<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==25){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==25 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pli cutanee s\'efface tres lentement
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==26){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==26 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Déshydratation sévère <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==27){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==27 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Signe evidents de Déshydratation <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==28){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==28 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pas de déshydratation <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==29){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==29 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Diarrhée persistante sévère <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==30){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==30 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Diarrhée persistante <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==31){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==31 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Diarrhée sanglante <br>
                        </td>
                        <td style="height:286px;">&nbsp;<br><br>';
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid ==34){
                                    $pid=$eval->pcmid;$cid=$eval->client_id;
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                }
                            }
                        }
                        if($pid==34 && $cid== $pcmi->client_id){
                            $output.="";
                        }else{
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        }
                        // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Fièvre depuis 7 jours <br> et présente tous les jours<br>';

                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==35){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==35 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Diarrhée modérée <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==36){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==36 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Vomissements mineurs <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==37){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==37 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Raideur de la nuque <br>
                            - Résultats de GE<br>';
                            // foreach($pcmi_eval as $eval ){
                            //     if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            //         if($eval->pcmid ==38){
                            //             $pid=$eval->pcmid;$cid=$eval->client_id;
                            //             $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            //         }
                            //     }
                            // }
                            foreach($pcmi_labo as $lab){
                                if( ($lab->date == $pcmi->date) && $lab->client_id == $pcmi->client_id && $lab->lab_order_item == "107"){
                                    // echo '&#x2611;';
                                    if($lab->result==1 ){
                                        $positif=$lab->result;$cid=$pcmi->client_id;
    
                                    }elseif($lab->result==3){
                                        $negatif=$lab->result;$cid=$pcmi->client_id;
    
                                    }
                                }else{
                                    $no_ge=999;
                                    // echo '&#x2611;';
                                }
                            }
                            if($positif==1 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }elseif($negatif==3 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }elseif($no_ge==999){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;Positive &nbsp;';
                            foreach($pcmi_labo as $lab){
                                if( ($lab->date == $pcmi->date) && $lab->client_id == $pcmi->client_id && $lab->lab_order_item == "107"){
                                    // echo '&#x2611;';
                                    if($lab->result==1 ){
                                        $positif=$lab->result;$cid=$pcmi->client_id;
    
                                    }elseif($lab->result==3){
                                        $negatif=$lab->result;$cid=$pcmi->client_id;
    
                                    }
                                }else{
                                    $no_ge=999;
                                    // echo '&#x2611;';
                                }
                            }
                            if($positif==1 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }elseif($negatif==3 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }elseif($no_ge==999){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Negative<br>
                            - Résultats de TDR<br>'; 

                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_idv){
                                    if($eval->pcmid ==397){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==397 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;Positive &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==399){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==399 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Negative<br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==39){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==39 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Paludisme Grave <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==40){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==40 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Maladie fébrile très Grave <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==41){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==41 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Paludisme simple avec <br> Troubles digestifs mineurs <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==42){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==42 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Paludisme simple <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==43){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==43 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Paludisme peu probable <br><br>
                        </td>
                        <td>&nbsp;<br><br>';
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                                if($eval->pcmid == 44){
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                }else{
                                    // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                            }
                        }
                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Antécédents de rougeole au cours des 3 derniers mois <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==45){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==45 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Eruption géneralisée et un des signes suivats: <br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==46){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==46 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; toux<br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==47){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==47 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; yeux rouges <br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==48){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==48 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; écoulement nasal <br>
                            -><i><b>Rougeole?';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==49){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        
                                    }
                                }
                            }
                            if($pid==49 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==49){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        
                                    }
                                }
                            }
                            if($pid==49 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br> </b></i><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==50){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==50 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Ulcerations dans la bouche<br>
                            &nbsp;&nbsp;&nbsp;&nbsp;-Si ulcérations:<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==51){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==51 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='  profondes et/ou étendues? <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==52){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==52 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Opacités de la cornée<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==53){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==53 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pus aux yeux<br>
                            <hr>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==54){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==54 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Rougeole grave et compliquée<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==55){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==55 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Rougeole avec complications <br> aux yeux et/ou à la Bouche<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==56){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==56 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Rougeole<br>
                        </td>
                        <td>&nbsp;<br><br><br><br>';
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid ==57){
                                    $pid=$eval->pcmid;$cid=$eval->client_id;
                                    
                                }
                            }
                        }
                        if($pid==57 && $cid== $pcmi->client_id){
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                        }else{
                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        }
                        // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==57){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        
                                    }
                                }
                            }
                            if($pid==57 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==58){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==58 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Douleur d\'oreille<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==59){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==59 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Ecoulement d\'oreille depuis <u><b>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){                             
                                if($eval->pcmid==60 ){$output.=  $eval->value;} }}                                               
                         
                            $output.='</b></u>&nbsp;jours<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==61){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==61 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp; Douleur à la pression du tragus <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==62){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==62 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Gonflement douloureux derrière l\'oreille <br><br><br><br><br>
                            
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==63){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==63 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Mastoïdïte <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==64){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==64 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Infection Aigue de l\'oreille <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==65){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==65 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Infection chronique de l\'oreille <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==66){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==66 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pas d\'infection d\'oreille <br>
                        </td>
                        <td>&nbsp;<br><br><br><br><br>
                            Pâleur palmaire<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==67){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==67 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                        // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Sévère<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==68){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==68 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Légère <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==69){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==69 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Absente<br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(Pas de pâleur) <br>
                            <br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==70){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==70 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Anémie sévère<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==71){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==71 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Anémie Légère<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==86){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==86 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp; Pas d\'anémie<br> 
                        </td>
                        <td height="215px"><br><br><br><br><br>
                            Œdème des deux pieds? <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==73){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;

                                    }
                                }
                            }
                            if($pid==73 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==73){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==73 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>
                            Signe de gravite? <br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==74){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
         
                                    }
                                }
                            }
                            if($pid==74 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==74){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==74 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>
                            MUAC (en mm) <u><b>';
                            foreach ($pcmi_eval as $eval)  {
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){                             
                                if($eval->pcmid==75 ){$output.=  $eval->value;} }}                                               
                              
                            $output.='</b></u><br><br>   
                            <table border="1">
                                <tr>
                                    <td style="width: 40%;text-align: left;">SD</td>
                                    <td style="width: 20%;text-align: center;">P/T</td>
                                    <td style="width: 20%;text-align: center;">T/A</td>
                                    <td style="width: 20%;text-align: center;">P/A</td>
                                </tr>
                                <tr>
                                    <td style="text-align: left;">&nbsp;< -3</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval == 76){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 77){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 78){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                </tr>
                                <tr>
                                    <td style="text-align: left;">&nbsp;Entre -2 et -3</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 79){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 80){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 81){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                </tr>
                                <tr >
                                    <td style="text-align: left;">&nbsp;> -2</td>
                                    <td style="text-align: center; margin:5px;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 82){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 83){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td>
                                    <td style="text-align: center;">';
                                    foreach ($pcmi_eval as $eval)  {
                                        if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 84){
                                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                                    }else{
                                        $output.="";
                                    }}}
                                    $output.=' &nbsp;</td> 
                                </tr>
                            </table><br><br><br>
                            <hr><br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==85){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==85 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition Aigue sévère avec complication<br>';    
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==86){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==86 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition Aigue modérée avec complication<br>';
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==87){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==87 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition Aigue sévère sans complication<br>';
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==88){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==88 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition Aigue modérée sans complication<br>';
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==89){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==89 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition chronique sévère<br>';
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==90){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==90 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Malnutrition chronique modérée<br>';
                                foreach($pcmi_eval as $eval ){
                                    if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                        if($eval->pcmid ==91){
                                            $pid=$eval->pcmid;$cid=$eval->client_id;
                                            $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                        }
                                    }
                                }
                                if($pid==91 && $cid== $pcmi->client_id){
                                    $output.="";
                                }else{
                                    $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                }
                                // $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                                $output.=' &nbsp;  Pas de Malnutrition
                        </td><br>&nbsp;
                    </tr>';                  
                }
            }
        }                   
        return $output;        
    }
      
$content='';
$content='

<table border="1" width="100%">
<tr bgcolor="#E5E5E5">
    <th rowspan="3" style="width: 2.3%;text-align: left;"> <center><div style="border-bottom:1px solid #000;margin-bottom:1px;text-align:center;">Date</div>No <br>d\'ordre</center></th>
    <th colspan="1" rowspan="" style="width: 8%;text-align: left;">Non Enfant</th>
    <th colspan="1" rowspan="" style="width: 3.1%;text-align: left;">Age en mois</th>
    <th colspan="1" rowspan="1" style="width: 2.5%;text-align: left;">Poids</th>
    <th rowspan="3" style="width: 1.3%;text-align: center;"> <center><br><br>NC</center></th>
    <th rowspan="3" style="width: 1.3%;text-align: center;"> <center><br><br>AC</center></th>
    <th rowspan="3" style="width: 6%;text-align: center;"> <center><br><br>Plaintes actuelles</center></th>
    <th colspan="15" rowspan="2" style="width: 78%;text-align: center;">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION</th>
</tr>
<tr bgcolor="#E5E5E5">
<th colspan="1" rowspan="">Non Parents</th>
<th colspan="1" rowspan="1">Sexe</th>
<th colspan="1" rowspan="1">Taille</th>
</tr>
<tr bgcolor="#E5E5E5">
    <th rowspan="1">Addresse <br>(Secteur/village)</th>
    <th rowspan="1">Code</th>
    <th rowspan="1">To</th>
    <th colspan="" rowspan="1" style="width: 9%;text-align: left;height:0px;">Signes Generaux de danger</th>
    <th colspan="" rowspan="1" style="width: 8.3%;text-align: left;">Toux et/ou Difficultés Respiratoirres</th>
    <th colspan="" rowspan="1" style="width: 10.3%;text-align: left;">Diarrhée</th>
    <th colspan="2" style="width: 22.3%;text-align: center;">Fievre</th>
    <th rowspan="1" style="width: 10.8%;text-align: left;">Problemes d\'oreille</th>
    <th rowspan="1" style="width: 5%;text-align: left;">Anemie</th>
    <th rowspan="1" style="width: 12.3%;text-align: left;">Etat Nutritionnel</th>
</tr>';

$content .=LoadRecto($page);
        
$content .='</table>';
        
$pdf->writeHTML($content);
//}
// $pdf->writeHTML($content, true, false, false, false, '');

// -----------------------------------------------------------------------------


//Close and output PDF document
$pdf->Output('Registre_PCMI_recto.pdf', 'I');

//============================================================+
// END OF FILE
//============================================================+