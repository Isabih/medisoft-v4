<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
error_reporting(1|0);

// Include the main TCPDF library (search for installation path).
require_once('config/tcpdf_config_opd.php');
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


$pdf->SetFont('helvetica', '', 6);


// -----------------------------------------------------------------------------

function LoadVerso() {    

    $i=0;
    $mon=$_POST['periode'];
    $service=$_POST['service'];
    if($service == 1)
    $se='opd';
    if($service == 3)
    $se='ophthalmology';
    if($service == 9)
    $se='dental';
    if($service == 10)
    $se='ncds';
    if($service == 11)
    $se='mental';
    $output = '';
    $clt = json_decode(file_get_contents('../../database/'.$se.'/v_'.$se.'_clients.json'));
    $me = json_decode(file_get_contents('../../database/'.$se.'/v_'.$se.'_med.json'));
    $dia = json_decode(file_get_contents('../../database/'.$se.'/v_'.$se.'_diag.json'));
    $eva = json_decode(file_get_contents('../../database/'.$se.'/v_'.$se.'.json'));
    $la = json_decode(file_get_contents('../../database/'.$se.'/v_'.$se.'_labo.json')); 
    $district = json_decode(file_get_contents('../../database/sector.json'));
    $c=0; $m=0; $j=0; $da=0; 
        foreach($clt as $opd){
        
        // if($opd->age >=5){

            $m++;
            $c++;
            $j++;
            $k=0;
            if($da!=$opd->date){ $j=1;}
            $da=$opd->date;
            // if($da==$opd->date){ $j=0;}
                        
                if($c==7){
                    $output.='    <br>
                        <tr bgcolor="#E5E5E5">
                            <td rowspan="2" style="text-align:center;width:35px;"><center>N<sup>o</sup> <br> mensuel <br> Month <br> serial <br> number</center></td>
                            <td rowspan="2" style="text-align:center;width:50px;">N<sup>o</sup> JOURNALIER Day serial number </td>
                            <td rowspan="2" style="text-align:center;">Date de visite date of visit </td>
                            <td rowspan="2" style="text-align:center;width:35px;">N<sup>o</sup> dossier du malade patient file number </td>
                            <td rowspan="2" style="text-align:center;width:120px;">
                            <div style=" border-bottom:1px solid #000;text-align:center;">
                            nom et prénom name in full En hout:Nom upper space surnameEn bas:prenom/lower space given name 
                            </div>
                            Service
                            </td>
                            <td rowspan="2" style="text-align:center;width:100px;">Chef de famille(NOM ET Prénom Family head (full names) </td>
                            <td rowspan="2" style="text-align:center;">En hout :district upper row:distrct  En bas :secteur Lower low :sector </td>
                            <td rowspan="2" style="text-align:center;width:70px;">En hout:cellule upper row:cell           En bas :umudugudu   lower low:village </td>
                            <td rowspan="2" style="text-align:center;" class="verticalTableHeader">transferé(e) par les <br> ASC refered CHW </td>
                            <td rowspan="2" style="text-align:center;width:83px;" class="verticalTableHeader">Provenance/catchement <br> area(Z,HZ,HD) </td>
                            <td rowspan="2" style="text-align:center;" class="verticalTableHeader">Nouveau  cas (NC) <br> Ancien Cas(AC)  </td>
                            <td rowspan="2" style="text-align:center;width:60px;" class="verticalTableHeader">Statut <br> d\'enregistrement  <br> 1.referé(e) <br> 2.patient habituel <br>  3.contre référe  </td>
                            <td colspan="11" style="text-align:center;width:418px;">AGE </td>
                            <td rowspan="2" style="text-align:center;width:45px;">SEXE<br>SEX<br>(M/F) </td>
                            <td rowspan="2" style="text-align:center;width:45px;">POIDS <br>WEIGHT<br>(KG) </td>
                            <td rowspan="2" style="text-align:center;width:45px;">Taille<br>(height)<br> cm </td>
                            <td rowspan="2" style="text-align:center;width:120px;">Plaintes/symptomes et signes    cliniques  presentation/clinical signs  And symptoms </td>
                        </tr>
                        <tr bgcolor="#E5E5E5">
                            <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>0-11 mois</td>
                            <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>1-4ans</td>
                            <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>5-9ans</td>
                            <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>10-14ans</td>
                            <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>15-19ans</td>
                            <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>20-24ans</td>
                            <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>25-29ans</td>
                            <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>30-34ans</td>
                            <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>35-49ans</td>
                            <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>50-70ans</td>
                            <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>70+..ans</td>
                        </tr>
                        '; 
                    $output .='
                    <tr bgcolor="#FFF">
                        <td style="text-align:center;">
                        <br><br><br><br>'.$m.'
                        </td>
                        <td style="text-align:center;">
                        <br><br><br><br>'.$j.'
                        </td>
                        <td style="text-align:center;">
                        <br><br><br><br>'.$opd->date.'
                        </td>
                        <td style="text-align:center;">
                        <br><br><br><br>'.$opd->client_id.'
                        </td>
                        <td style="text-align:center;width:120px;">
                        <br><br>
                        <div style=" border-bottom:1px solid #000;text-align:center;"><br>'.$opd->beneficiary.'<br></div><br>';
                        foreach($me as $other_service ){
                            if($opd->client_id==$other_service->client_id){
                                $os = $other_service->service;
                            }
                        }
                        $output.= $se;
                        // if($os == 1)
                        // $output.= '(OPD)';
                        // elseif($os == 3)
                        // $output.= '(OPHTHALMOLOGY)';
                        // elseif($os == 10)
                        // $output.= '(NCDs)';
                        // elseif($os == 11)
                        // $output.= '(MENTAL HEALTH)';
                        $output.='&nbsp;
                        </td>
                        <td style="text-align:center;">
                        <br><br><br><br>'.$opd->chef.'
                        </td>
                        <td style="text-align:center;">';
                        foreach($district as $dist ){
                            if($dist->sector_code == $opd->sector){
                                $output.= '
                                <div style=" border-bottom:1px solid #000;text-align:center;"><br><br>'.$dist->district.'<br><br></div><br><br>'.$dist->section.'';
                            }
                        }
                        $output.='&nbsp;
                        </td>
                        <td style="text-align:center;height:140px;">
                        <div style=" border-bottom:1px solid #000;text-align:center;"><br><br>'.$opd->cellule.'&nbsp;<br><br></div><br><br>'.$opd->village.'<br><br><br>
                        </td>
                        <td style="text-align:center;"><br><br><br><br><br>&nbsp;&nbsp;';
                        foreach($eva as $eval ){
                            if( ($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id){
                                if($eval->indicator_id ==1){
                                    $chw=$eval->indicator_id;$cid=$eval->client_id;
                                }
                            }
                        }
                        if($chw==1 && $cid== $opd->client_id)
                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                        else
                        $output.="No";

                        $output.='</td>
                        <td style="text-align:center;"><br><br><br><br><br>';
                        if($opd->department_aff =="Z" || $opd->department_aff =="HZ" || $opd->department_aff =="HD" )
                        {$output.= $opd->department_aff ;}else{$output.= 'Z';}
                        $output.='</td>
                        <td style="text-align:center;"><br><br><br><br><br>';
                        if($opd->insurance !="MUSA")
                                {$output.= '';}
                        foreach($eva as $nc_ac ){
                            if( $nc_ac->date == $opd->date && $nc_ac->client_id == $opd->client_id){                                
                                if($nc_ac->indicator_id =="2")
                                {$output.= 'NC';$pid=$nc_ac->indicator_id;$cid=$nc_ac->client_id;}
                                elseif($nc_ac->indicator_id =="3")
                                {$output.= 'AC';$pidd=$nc_ac->indicator_id;$cidd=$nc_ac->client_id;}
                            }
                        }
                        if($pid==2 && $cid== $opd->client_id){
                            $output.="";
                        }
                        elseif($pidd==3 && $cidd== $opd->client_id){
                            $output.="";
                        }else{
                            $output.="NC";
                        }
                        $output.='</td>
                        <td style="text-align:center;"><br><br><br><br><br>';
                        foreach($eva as $eval ){
                            if( ($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id){
                                if($eval->indicator_id =="4"){$output.= '1'; }
                                elseif($eval->indicator_id =="5"){$output.= '2';}
                                elseif($eval->indicator_id =="6"){$output.= '3';}
                            }
                        }
                        $output.='</td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age <1){$output.= $opd->age;}
                             $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=1 && $opd->age <=4){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=5 && $opd->age <=9){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=10 && $opd->age <=14){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=15 && $opd->age <=19){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=20 && $opd->age <=24){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=25 && $opd->age <=29){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=30 && $opd->age <=34){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=35 && $opd->age <=49){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=50 && $opd->age <=70){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >70){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            $output.=$opd->sex; 
                            $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            foreach($eva as $eval ){
                                if( ($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id){
                                    if($eval->indicator_id ==7){$output.= $eval->value;} 
                                }
                            }
                            $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            foreach($eva as $eval ){
                                if( ($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id){
                                    if($eval->indicator_id ==8){$output.= $eval->value;} 
                                }
                            }
                            $output.='</center></td>
                        <td style="text-align:center;width:120px;" height="105"><br><br><center>';
                            foreach($eva as $eval ){
                                if( ($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id){
                                    if($eval->indicator_id ==9){
                                        if(strlen($eval->comment)>150){
                                            $output.= '<font size="4">- '.strtoupper($eval->comment).'</font>';
                                        }else{
                                            $output.= strtoupper($eval->comment);
                                        }
                                    }
                                }
                            } 
                        $output.='</center></td>
        
                    </tr>';  
                    $c=1;      
                }else{
                    $output .='
                    <tr bgcolor="#FFF">
                        <td style="text-align:center;">
                        <br><br><br><br>'.$m.'
                        </td>
                        <td style="text-align:center;">
                        <br><br><br><br>'.$j.'
                        </td>
                        <td style="text-align:center;">
                        <br><br><br><br>'.$opd->date.'
                        </td>
                        <td style="text-align:center;">
                        <br><br><br><br>'.$opd->client_id.'
                        </td>
                        <td style="text-align:center;width:120px;">
                        <br><br>
                        <div style=" border-bottom:1px solid #000;text-align:center;"><br>'.$opd->beneficiary.'<br></div><br>';
                        foreach($me as $other_service ){
                            if($opd->client_id==$other_service->client_id){
                                $os = $other_service->service;
                            }
                        }
                        $output.= $se;
                        // if($os == 1)
                        // $output.= '(OPD)';
                        // elseif($os == 3)
                        // $output.= '(OPHTHALMOLOGY)';
                        // elseif($os == 10)
                        // $output.= '(NCDs)';
                        // elseif($os == 11)
                        // $output.= '(MENTAL HEALTH)';
                        $output.='&nbsp;
                        </td>
                        <td style="text-align:center;">
                            <br><br><br><br>'.$opd->chef.'
                        </td>
                        <td style="text-align:center;">';
                        foreach($district as $dist ){
                            if($dist->sector_code == $opd->sector){
                                $output.= '
                                <div style=" border-bottom:1px solid #000;text-align:center;"><br><br>'.$dist->district.'<br><br></div><br><br>'.$dist->section.'';
                            }
                        }
                        $output.='&nbsp;
                        </td>
                        <td style="text-align:center;height:140px;">
                        <div style=" border-bottom:1px solid #000;text-align:center;"><br><br>'.$opd->cellule.'&nbsp;<br><br></div><br><br>'.$opd->village.'<br><br><br>
                        </td>
                        <td style="text-align:center;"><br><br><br><br><br>&nbsp;&nbsp;';
                        foreach($eva as $eval ){
                            if( ($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id){
                                if($eval->indicator_id ==1){
                                    $chw=$eval->indicator_id;$cid=$eval->client_id;
                                }
                            }
                        }
                        if($chw==1 && $cid== $opd->client_id)
                        $output.='<span style="font-family:zapfdingbats;">3</span>';
                        else
                        $output.="No";

                        $output.='</td>
                        <td style="text-align:center;"><br><br><br><br><br>';
                        if($opd->department_aff =="Z" || $opd->department_aff =="HZ" || $opd->department_aff =="HD" )
                        {$output.= $opd->department_aff ;}else{$output.= 'Z';}
                        $output.='</td>
                        <td style="text-align:center;"><br><br><br><br><br>';
                        if($opd->insurance !="MUSA")
                                {$output.= '';}
                        foreach($eva as $nc_ac ){
                            if( $nc_ac->date == $opd->date && $nc_ac->client_id == $opd->client_id){                                
                                if($nc_ac->indicator_id =="2")
                                {$output.= 'NC';$pid=$nc_ac->indicator_id;$cid=$nc_ac->client_id;}
                                elseif($nc_ac->indicator_id =="3")
                                {$output.= 'AC';$pidd=$nc_ac->indicator_id;$cidd=$nc_ac->client_id;}
                            }
                        }
                        if($pid==2 && $cid== $opd->client_id){
                            $output.="";
                        }
                        elseif($pidd==3 && $cidd== $opd->client_id){
                            $output.="";
                        }else{
                            $output.="NC";
                        }
                        $output.='</td>
                        <td style="text-align:center;"><br><br><br><br><br>';
                        foreach($eva as $eval ){
                            if( ($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id){
                                if($eval->indicator_id =="4"){$output.= '1'; }
                                elseif($eval->indicator_id =="5"){$output.= '2';}
                                elseif($eval->indicator_id =="6"){$output.= '3';}
                            }
                        }
                        $output.='</td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age <1){$output.= $opd->age;}
                             $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=1 && $opd->age <=4){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=5 && $opd->age <=9){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=10 && $opd->age <=14){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=15 && $opd->age <=19){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=20 && $opd->age <=24){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=25 && $opd->age <=29){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=30 && $opd->age <=34){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=35 && $opd->age <=49){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >=50 && $opd->age <=70){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            if($opd->age >70){$output.= $opd->age;} $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            $output.=$opd->sex; 
                            $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            foreach($eva as $eval ){
                                if( ($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id){
                                    if($eval->indicator_id ==7){$output.= $eval->value;} 
                                }
                            }
                            $output.='</center></td>
                        <td style="text-align:center;"><br><br><br><br><br><center>';
                            foreach($eva as $eval ){
                                if( ($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id){
                                    if($eval->indicator_id ==8){$output.= $eval->value;} 
                                }
                            }
                            $output.='</center></td>
                        <td style="text-align:center;width:120px;" height="105"><br><br><center>';
                            foreach($eva as $eval ){
                                if( ($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id){
                                    if($eval->indicator_id ==9){
                                        if(strlen($eval->comment)>150){
                                            $output.= '<font size="4">- '.strtoupper($eval->comment).'</font>';
                                        }else{
                                            $output.= strtoupper($eval->comment);
                                        }
                                    }
                                }
                            } 
                        $output.='</center></td>
        
                    </tr>';  
                }                                                                       
                // $j=0;
            // } 
        
        }
        return $output;
    }

// }

$content='';
$content.='
<table border="1">
    <tr bgcolor="#E5E5E5">
        <td rowspan="2" style="text-align:center;width:35px;"><center>N<sup>o</sup> <br> mensuel <br> Month <br> serial <br> number</center></td>
        <td rowspan="2" style="text-align:center;width:50px;">N<sup>o</sup> JOURNALIER Day serial number </td>
        <td rowspan="2" style="text-align:center;">Date de visite date of visit </td>
        <td rowspan="2" style="text-align:center;width:35px;">N<sup>o</sup> dossier du malade patient file number </td>
        <td rowspan="2" style="text-align:center;width:120px;">
        <div style=" border-bottom:1px solid #000;text-align:center;">
        nom et prénom name in full En hout:Nom upper space surnameEn bas:prenom/lower space given name 
        </div>
        Service
        </td>
        <td rowspan="2" style="text-align:center;width:100px;">Chef de famille(NOM ET Prénom Family head (full names) </td>
        <td rowspan="2" style="text-align:center;">En hout :district upper row:distrct  En bas :secteur Lower low :sector </td>
        <td rowspan="2" style="text-align:center;width:70px;">En hout:cellule upper row:cell           En bas :umudugudu   lower low:village </td>
        <td rowspan="2" style="text-align:center;" class="verticalTableHeader">transferé(e) par les <br> ASC refered CHW </td>
        <td rowspan="2" style="text-align:center;width:83px;" class="verticalTableHeader">Provenance/catchement <br> area(Z,HZ,HD) </td>
        <td rowspan="2" style="text-align:center;" class="verticalTableHeader">Nouveau  cas (NC) <br> Ancien Cas(AC)  </td>
        <td rowspan="2" style="text-align:center;width:60px;" class="verticalTableHeader">Statut <br> d\'enregistrement  <br> 1.referé(e) <br> 2.patient habituel <br>  3.contre référe  </td>
        <td colspan="11" style="text-align:center;width:418px;">AGE </td>
        <td rowspan="2" style="text-align:center;width:45px;">SEXE<br>SEX<br>(M/F) </td>
        <td rowspan="2" style="text-align:center;width:45px;">POIDS <br>WEIGHT<br>(KG) </td>
        <td rowspan="2" style="text-align:center;width:45px;">Taille<br>(height)<br> cm </td>
        <td rowspan="2" style="text-align:center;width:120px;">Plaintes/symptomes et signes    cliniques  presentation/clinical signs  And symptoms </td>
    </tr>
    <tr bgcolor="#E5E5E5">
        <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>0-11 mois</td>
        <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>1-4ans</td>
        <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>5-9ans</td>
        <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>10-14ans</td>
        <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>15-19ans</td>
        <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>20-24ans</td>
        <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>25-29ans</td>
        <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>30-34ans</td>
        <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>35-49ans</td>
        <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>50-70ans</td>
        <td style="text-align:center;width:38px;" class="verticalTableHeader"><br><br>70+..ans</td>
    </tr>
    ';

$content .=LoadVerso();
$content .='</table>';

$pdf->writeHTML($content);
// }


//Close and output PDF document
$pdf->Output('Registre_recto.pdf', 'I');

//============================================================+
// END OF FILE
//============================================================+