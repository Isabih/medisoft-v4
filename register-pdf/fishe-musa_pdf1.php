
<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
  include('../link.php');
  error_reporting(1|0);
  // Include the main TCPDF library (search for installation path).
  require_once('../register-pdf/config/tcpdf_config_fiche.php');
  require_once('../register-pdf/tcpdf.php');
// create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Nkubito');
$pdf->SetTitle('Medisoft');
$pdf->SetSubject('Form');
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
// $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
// $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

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
  $pdf->SetFont('helvetica', '', 14);
  
  // add a page
  $pdf->AddPage();
  
  // $pdf->Write(0, 'REGISTRE DES ENFANTS AGE DE 2 MOIS ET PLUS', '', 0, 'R', true, 0, true, false, 10);
  
  $pdf->SetFont('helvetica', '', 6);
  
  // -----------------------------------------------------------------------------
  require '../link.php'; 
  require 'php/manage_form.php';


  // Load table data from database
    function LoadHeador(){
      $output='';
      $output='
        <table border="0" class="ml-4 mb-1 " cellspacing="0" cellpadding="0" style="width:95%;">
        <col width="81" />
        <col width="100" />
        <col width="92" />
        <col width="107" />
        <col width="85" />
        <col width="102" />
        <col width="132" />
        <col width="95" />
        <tr >
          <th colspan="8" width="381">RWANDA SOCIAL SECURITY BOARD (RSSB) </th> <br>
        </tr>
        <tr>
          <th colspan="8" width="449">Community Based Health Insurance (CBHI)</th>
        </tr>
        <tr>
          <th colspan="2">Tel: 4044</th>
          <th colspan="6"></th>
        </tr>
      ';
      return $output;

    }

    function LoadCodeHeader($vrssb,$c1){  
      $output='';
      $output='
        <tr>
          <th colspan="8" width="381">&nbsp;</th> <br>
        </tr>
        <tr>
          <th></th>
          <th></th>
          <th width="99"></th>
          <th style="font-size:8px;" width="119">
            RSSB Nº&nbsp;&nbsp;<b style="font-size:12px;"><font color="salmon">'.$vrssb.'</font></b>
          </th>
          <th style="font-size:8px;" colspan="3" width="549">
            HEALTH CARE INVOICE/FACTURE POUR SOINS DE SANTE Nº'.$c1.' 
          </th>
        </tr>
      </table>
      ';
      return $output;
    }

    function LoadFacility($district,$hc) { 
      require '../link.php';  

      $output='';
      $output='
      <table border="0" class="mt-1 ml-4" style="width:98%">
        <thead>
          <tr class="table-secondary">
            <th style="font-size:8px; background-color:#CCC;" scope="col" colspan="">
              <strong>I. HEALTH FACILITY INFORMATION/INFORMATION SUR LA FORMATION SANITAIRE</strong>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr><th colspan="6"><br>&nbsp;</th></tr>
          <tr>
            <th style="font-size:8px; margin:2px;" colspan="6">
              Health facility name/Nom de la formation sanitaire: &nbsp;&nbsp;<b>'.$hc.'&nbsp;HC</b>
            </th>
          </tr>
          <tr><th colspan="6"><br>&nbsp;</th></tr>
          <tr>
            <th colspan="5" style="font-size:8px;width:60%;">
              District name/Nom du District: &nbsp;<b>'.strtoupper($district).'</b>
            </th>
            <th style="font-size:8px;width:40%;" colspan="">ID Number:</th>
          </tr>
          <tr><th colspan="6"><br>&nbsp;</th></tr>
          <tr>
            <th colspan="" style="font-size:8px;width:35%;">
              Type of health facility/Type de formation sanitaire:
            </th>
            <th class="align-right" style="font-size:8px;width: 45px;">	HC/CS</th>
            <th style="width: 45px;">'; 
              $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
              $output.='
            </th>
            <th style="font-size:8px;width: 45px;">PC/CS</th>
            <th style="width:35%;">';
              $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
              $output.='
            </th>
          </tr>
        </tbody>
      </table>
      ';
      return $output;
    }

    function LoadPatient($chef,$insurance_code,$beneficiary,$famille,$department_aff,$police,$sex,$cate,$age,$prisoner) { 

      require '../link.php';  
      $output='';

      $output='
      <table border="1" class="mt-3 ml-4" style="border:0px solid #000; width:98%">
        <thead>
          <tr class="table-secondary">
            <th style="font-size:8px; background-color:#CCC;border-top:0px solid #000;border-left:0px solid #000; border-right:0px solid #000;" scope="col" colspan="">
              <strong>II. PATIENT INFORMATION/INFORMATION SUR LE PATIENT</strong>
            </th>
          </tr>
        </thead>
        <tbody>
          <table border="0" class="border border-white" style="width:100%;" cellspacing="0" cellpadding="0">
            <tr><th colspan="3" style="width:100%;">&nbsp;</th></tr>
            <tr>
              <th colspan="" style="width:55%;">
                &nbsp;&nbsp;Name Head of the Household/Nom du chef de ménage:<u><b>'.strtoupper($chef).'</b></u>
              </th>
              <th width="94">ID Number: </th>
              <th colspan="" style="width:33%; font-size:10px;">
                <table border="1" class=" mt-1 ml-1">
                  <tr class="border border-left-0 border-right-0 border-bottom-0">
                    <th style="width:180px;">&nbsp;&nbsp;'.$insurance_code.'</th> 
                  </tr> 
                </table>
              </th>
            </tr>
            <tr><th colspan="3" style="width:100%;">&nbsp;</th></tr>
            <tr>
              <th colspan="" style="width:55%;"></th>
              <th colspan="" width="129">Application Number (if no ID):</th>
              <th colspan="" width="159" style=" font-size:10px;">
                <table border="1" class=" mt-1 ml-1">
                  <tr class="border border-left-0 border-right-0 border-bottom-0">
                    <th style="width:80px;"> &nbsp;&nbsp; </th>  
                  </tr> 
                </table>
              </th>
            </tr>
            <tr><th colspan="3" style="width:100%;">&nbsp;</th></tr>
            <tr>
              <th colspan="" style="width:55%;">
                &nbsp;&nbsp;Beneficiary name/Nom du bénéficiaire:
                <b><u>&nbsp;&nbsp;'.strtoupper($beneficiary).'</u></b>
              </th>
              <th  colspan="" style="width:14%;">ID Number : <br> (If exists)</th>
              <th colspan="" style="width:24%;">
                <table border="1" class=" mt-1 ml-1">
                  <tr class="border border-left-0 border-right-0 border-bottom-0">
                    <th style="width:180px; font-size:10px;">&nbsp;&nbsp;'.$famille.'</th> 
                  </tr> 
                </table>
              </th>
            </tr>
            <tr><th colspan="3">&nbsp;</th></tr>
          </table>
          <table border="0" class="border border-white mb-3" style="width:100%;">
            <tr>
              <th colspan="" style="width:33%;">
                Catchment area/Zone de rayonnement:&nbsp;&nbsp;&nbsp;&nbsp; 
              </th>
              <th colspan="" style="width:5%; font-size:10px;">Z:';
                if ($department_aff=="Z") { 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                }else{ 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                }
                $output .=' 
              </th>
              <th colspan="" style="width:7%; font-size:10px;">HZ:';
                if ($department_aff=="HZ") { 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                }else{ 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                }
                $output .=' 
              </th>
              <th colspan="" style="width:7%; font-size:10px;">HD:';
                if ($department_aff=="HD") { 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                }else{ 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                }
                $output .=' 
              </th>
              <th colspan="7" style="width:40%;">
                &nbsp;&nbsp;&nbsp;Telephone number/Numéro de téléphone:';
                if ($police!=='') {$output .='&nbsp;<u><b>'.$police.'</b></u>';}else{$output .='________________';}
                $output .='
              </th>
            </tr>
            <tr>
              <th colspan="">&nbsp;&nbsp;Sex/Sexe:</th>
              <th colspan="" style="width:8%;"> 
                Female &nbsp;';
                if ($sex=='F') { 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                }else{ 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                }
                $output .='
              </th>
              <th colspan="">Male &nbsp;';
                if ($sex=='M') { 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                }else{ 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                }
                $output .='
              </th>
              <th colspan="6" style="width:29%;">
                &nbsp;&nbsp;&nbsp;Ubudehe category/Catégorie Ubudehe (1, 2, 3 or 4):
              </th>
              <th colspan="">
                <table border="1" class=" mt-1 ml-1">
                  <tr>
                    <th style="width:20px;"><center>&nbsp;&nbsp;'.$cate.'</center></th> 
                  </tr> 
                </table>
              </th>
            </tr>
            <tr>
              <th colspan="6" style="width:49%;">&nbsp;&nbsp;Age:&nbsp;&nbsp;<b>'.$age.'</b></th>
              <th colspan="" style="width:12%;"> &nbsp;Prisonner/Prisonnier: </th>
              <th colspan="" style="width:8%; font-size:8px;">&nbsp;YES';
                if ($prisoner=='Oui') { 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                }else{ 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                }
                $output .='
                </th>
                <th colspan="" style="width:8%; font-size:8px;">&nbsp;NO';
                if ($prisoner=='Non') { 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                }else{ 
                  $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                }
                $output .='
              </th>
              <th colspan="" style="width:35px;"></th>
              <th colspan="" style="width:20px;"></th>
            </tr>
          </table>
        </tbody>
      </table>
      ';
      return $output;
    }

    function LoadSoinRecus($id,$date) { 
      require '../link.php';
      $output='';
      $output='
        <table border="1" class="mt-3 ml-4" style="border:0px solid #000; width:98%">
          <thead>
            <tr class="table-secondary">
              <th style="font-size:8px; background-color:#CCC;border-top:0px solid #000;border-left:0px solid #000; border-right:0px solid #000;" scope="col" colspan="">
                <strong>III. DETAILS OF MEDICAL CARE RECEIVED/DETAILS DES SOINS RECUS</strong>
              </th>
            </tr>
          </thead>
          <tbody>
            <table border="0" class="mt-1 border border-white" style="left:8px;">
              <tr>
                <th colspan="4">Type of medical visit/Type de visite médicale:</th>
                <th colspan=""></th>
              </tr>
              <tr>';
                if (!empty($id))
                {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  {  die('Could not get data: ' . mysqli_error($link));  }    
                  if($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)>0)
                  {              
                    $output.='
                    <th colspan=""  style="width:35%;">
                      Outpatient/Ambulatoire 
                    </th>
                    <th colspan="">&nbsp;&nbsp;';
                    $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                    $output.='
                    </th>
                    <th colspan="" style="width:24%;">Inpatient/Hospitalisation</th>
                    <th colspan="">&nbsp;&nbsp;';
                    $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                    $output.='
                    </th>
                    <th colspan=""></th>';
                  }
                  else
                  {
                    $output.='
                    <th colspan=""  style="width:35%;">Outpatient/Ambulatoire</th>
                    <th colspan="">&nbsp;&nbsp;';
                    $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                    $output.='
                    </th>
                    <th colspan="" style="width:24%;">Inpatient/Hospitalisation</th>
                    <th colspan="">&nbsp;&nbsp;';
                    $output.="&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                    $output.='
                    </th>
                    <th colspan=""></th>';
                  }
                }
                $output.='
              </tr> 
              <tr>
                <th colspan="">Disease episode/Episode de la maladie:</th>
                <th colspan=6></th>
              </tr>
              <tr>
                <th colspan="">New case/Nouveaux cas</th>
                <th colspan="">';
                  if (!empty($id))
                  {
                    $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date' LIMIT 1";
                    $retval = mysqli_query($link,$products);
                    if(! $retval )
                    {  die('Could not get data: ' . mysqli_error($link));  }  
                    if(mysqli_num_rows($retval)>0){   
                      while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                      {     
                        $cas=$row['cases'];
                        if($cas==0){
                          $output.="&nbsp;&nbsp;&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                        }else{
                          $output.="&nbsp;&nbsp;&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        }
                      }
                    }else{
                      $output.="&nbsp;&nbsp;&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                    }
                  }
                  $output.='
                </th>
                <th colspan="" style="width:24%;">Old case/Ancien cas</th>
                <th colspan="">';
                  if (!empty($id))
                  {
                    $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date' LIMIT 1";
                    $retval = mysqli_query($link,$products);
                    if(! $retval )
                    {  die('Could not get data: ' . mysqli_error($link));  }  
                    if(mysqli_num_rows($retval)>0){   
                      while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                      {     
                        $cas=$row['cases'];
                        if($cas==1){
                          $output.="&nbsp;&nbsp;&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                        }else{
                          $output.="&nbsp;&nbsp;&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        }
                      }
                    }else{
                      $output.="&nbsp;&nbsp;&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                    }
                  }
                  $output.='
                </th>
                <th colspan=""></th>
              </tr>
              <tr>
                <th colspan="">Purpose of the visit/Motif de la visite:</th>
                <th colspan=""></th>
              </tr>
              <tr>
                <th colspan=""> Natural disease/Maladie naturelle</th>
                <th colspan="">';
                  $output.="&nbsp;&nbsp;&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                  $output.='
                </th>
                <th colspan="" style="width:24%;">Occupational disease/Maladie professionelle</th>
                <th colspan="" style="width:4%;">';
                  $output.="&nbsp;&nbsp;&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                  $output.='
                </th>
                <th colspan=""></th>
              </tr>
              <tr>
                <th colspan="" >Road traffic accident/Accident de la circulation</th>
                <th colspan="">';
                  $output.="&nbsp;&nbsp;&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                  $output.='
                </th>
                <th colspan="" style="width:24%;">Work accident/Accident de travail</th>
                <th colspan="">';
                  $output.="&nbsp;&nbsp;&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                  $output.='
                </th>
                <th colspan="" style="width:7%;">Other/Autre</th>
                <th colspan="">';
                  $output.="&nbsp;&nbsp;&nbsp;<img width=\"10px;\" height=\"10px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                  $output.='
                </th>
                <th colspan=""></th>
              </tr>
            </table>
          </tbody>
        </table>
      ';
      return $output;
    }

    function LoadDiagnosis($id,$date) { 
      require '../link.php';  

      $output='';
      $output='
      <table border="0" class="mt-3 ml-4" style="border:0px solid #000; width:98%">
        <thead>
          <tr class="table-secondary">
            <th style="font-size:8px; background-color:#CCC;border-top:0px solid #000;border-left:0px solid #000; border-right:0px solid #000;" scope="col" colspan="">
              <strong>DIAGNOSIS/DIAGNOSTIC</strong>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <th colspan="" style="width:30%;"></th>
            <th colspan="" style="width:70%;">';
              if (!empty($id))
              {               
                $products = "SELECT * FROM diag_client,diagnostic WHERE diag_client.diag_id=diagnostic.id AND diag_client.client_id=$id AND diag_client.date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }                         
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                { $nurses=$row['user'];
                  $output.='<i>&nbsp;&nbsp;&nbsp;- <font color="blue">'.$row['diagnostic'].'</font></i><br>';  
                }
              }
              $output.='
            </th>
          </tr>
        </tbody>
      </table>';
      return $output;
    }

    function LoadConsumTitle() { 
      require '../link.php';  

      $output='';
      $output='
          <tr style="border:2px solid #000;">
            <th colspan="2" style="width:70%">Description</th>
            <th style="width:10%">Quantity/Days Quantité/Jour</th>
            <th style="width:10%">Unit cost/ Coût unitaire</th>
            <th style="width:10%">Total cost/ Coût total</th>
          </tr>';
    
      return $output;
    }

    function LoadConsultation($id,$date) { 
      require '../link.php';  

      $output='';
      $output='
      <tr height="10%">
        <th style="width:18%;">Consultation</th>
        <th style="width:52%">'; 
          $cons=0;
          $tot=0;
          if (!empty($id))
          {
            $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='consultation' AND orders.date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            {  die('Could not get data: ' . mysqli_error($link));   }                         
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
              $nurse_id=$row['user'];
              $cons+=$row['unityp'];
              $output.='<b>&nbsp;'.$row['act'].'</b><br>';
            }
          }
          $output.='
        </th>
        <th style="width:10%">
          <center><b>'; 
          if (!empty($id))
          {
            $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            { die('Could not get data: ' . mysqli_error($link)); }                         
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {  $output.='&nbsp;'.$row['quantity'].'<br>';  }
          }
          $output.='
          </b></center>
        </th>
        <th>
          <center><b>'; 
          if (!empty($id))
          {
            $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            {  die('Could not get data: ' . mysqli_error($link));  }                         
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {  $output.='&nbsp;'.$row['unityp'].'Frw<br>';  }
          }
          $output.='
          </b></center>
        </th>
        <th><center><b>'; 
          if (!empty($id))
          {
            $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            {
              die('Could not get data: ' . mysqli_error($link));
            }                         
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {              
              $output.='<b>&nbsp;'.$row['unityp']*$row['quantity'].'Frw</b><br>';
            }
          }		  
          $output.='<div style=" border-top:1px solid #000;">'.$cons.'Frw</div>';
          $output.='
          </b></center>
        </th>
      </tr>
      ';
      return $output;
    }

    function LoadLaboratory($id,$date) { 
      require '../link.php';  
      $c=0;
      if($c==4){

        $output='';
        $output='
          <tr height="20%" style="border:1px solid #000;">
            <th>Laboratory tests/Examens de laboratoire</th>
            <th>';
              $lab=0;
              $lab_not=0;//lab not covered by the insurance 
              $i=0;
              $total=0;
              if (!empty($id))
              { 
                $products ="SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                {  die('Could not get data: ' . mysqli_error($link)); }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {
                  $i++;$c++;
                  $unitpl=$row['unityp'];
                  $itm=$row['item'];
                  $qttyl=$row['quantity'];
                  if ($row['insured']=='1')
                  {
                    $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$itm' AND client_id='$id' AND date='$date'");
                    if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                    while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                    {
                      $azjm=$rowz['cn'];			               	
                      if($azjm<1){
                        $lab+=0;                
                      }else{ 
                        $lab+=$row['unityp'];                			 				  
                      }
                    }
                  }//calculation for insured services 
                  else
                  {$lab_not+=$row['unityp'];}//calculation for not insured services 
                  $output.='<b>&nbsp;'.$i.'-'.$row['act'].'</b>';	
                  $pducts = "SELECT * FROM lab_results WHERE lab_results.exam_id=$itm AND lab_results.client_id=$id AND date='$date'";
                  $rval = mysqli_query($link,$pducts);
                  if(! $rval )
                  {  die('Could not get data: ' . mysqli_error($link)); }    
                  if(mysqli_num_rows($rval)>0)
                  {
                    while($rowbv = mysqli_fetch_array($rval, MYSQLI_ASSOC))
                    {
                      $azm=$rowbv['pos_neg_result'];			 
                      $azc=$rowbv['comment'];	
                      if($azm=='1'){
                        $output.='<b>(<font color="red">Positive</font>)</b>';
                        '</b><br>';				 				  
                      }elseif($azm=='3'){
                        $output.='<b>(<font color="green">Negative</font>)</b>';
                        '</b><br>';	
                      }elseif($azm=='4'){
                        $output.='<b>(<font color="red">Not Done</font>)</b>';
                        '</b><br>';	
                      }elseif($azm=='2'){
                        $output.='<b>(<font color="blue">'.$azc.'</font>)</b>';
                        '</b><br>';	
                      }else{
                        $output.='<b>(<font color="violet">'.$azm.'</font>)</b>';
                        '</b><br>';	
                      } 
                      $output.='<br>';
                    }
                  }else{$output.='<br>';}
                }
                $total+=$lab;
              }
              $output.='
            </th>
            <th>
              <center><b>'; 
                if (!empty($id))
                {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                    $i++;
                    $actd=$row['item'];
                    $unitpl=$row['unityp'];
                    $qttyl=$row['quantity'];
                    if ($row['insured']=='1')
                    {                
                      $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$actd' AND client_id='$id' AND date='$date'");
                      if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                      while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                      {
                        $azjm=$rowz['cn'];			               	
                        if($azjm<1){
                          $lab+=0;                
                        }else{ 
                          $lab+=$row['unityp'];                			 				  
                        }
                      }
                    }//calculation for insured services
                    else
                    $lab_not+=$row['unityp'];//calculation for not insured services 
                    $output.='&nbsp;'.$row['quantity'].'<br>';				 				  
                  }			 
                }
                $output.='
              </b></center>
            </th>
            <th>
              <center><b>';
                if (!empty($id))
                {
                $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                { die('Could not get data: ' . mysqli_error($link)); }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {
                $i++;
                $acd=$row['item'];
                $unitpl=$row['unityp'];
                $qttyl=$row['quantity'];
                if ($row['insured']=='1')
                {                
                  $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$acd' AND client_id='$id' AND date='$date'");
                    if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                    while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                    {
                      $azjm=$rowz['cn'];			               	
                        if($azjm<1){
                          $lab+=0;                
                        }else{ 
                          $lab+=$row['unityp'];                			 				  
                        }
                    }
                }//calculation for insured services
                else
                {$lab_not+=$row['unityp'];}//calculation for not insured services 
                $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$acd' AND client_id='$id' AND date='$date'");
                  if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                  while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                  {
                    $azjm=$rowz['cn'];			               	
                      if($azjm<1){
                        $output.='&nbsp;0Frw<br>';
                      }else{
                        $output.='&nbsp;'.$row['unityp'].'Frw<br>';
                      }
                  }
                }			 
                }
                $output.='
              </b></center>
            </th>
            <th><center>'; 		  
              if (!empty($id))
              {
              $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
              $retval = mysqli_query($link,$products);
              if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }    
              while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
              {             
                $ite=$row['item'];
                $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$ite' AND client_id='$id' AND date='$date'");
                  if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                  while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                  {
                    $azjm=$rowz['cn'];			               	
                      if($azjm<1){
                        $output.='&nbsp;0Frw<br>';
                      }else{ 
                        $output.='<b>&nbsp;'.$row['quantity']*$row['unityp'].'Frw</b><br>';				 				  
                      }
                  }
              }			  
              }
              $output.='<div style=" border-top:1px solid #000;"><strong>'.$total.'Frw</strong></div>'; 
              $output.='</center>
            </th>
          </tr>
        ';
        $c=1;
      }else{
        $output='';
        $output='
          <tr height="20%" style="border:1px solid #000;">
            <th>Laboratory tests/Examens de laboratoire</th>
            <th>';
              $lab=0;
              $lab_not=0;//lab not covered by the insurance 
              $i=0;
              $total=0;
              if (!empty($id))
              { 
                $products ="SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                {  die('Could not get data: ' . mysqli_error($link)); }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {
                  $i++;
                  $unitpl=$row['unityp'];
                  $itm=$row['item'];
                  $qttyl=$row['quantity'];
                  if ($row['insured']=='1')
                  {
                    $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$itm' AND client_id='$id' AND date='$date'");
                    if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                    while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                    {
                      $azjm=$rowz['cn'];			               	
                      if($azjm<1){
                        $lab+=0;                
                      }else{ 
                        $lab+=$row['unityp'];                			 				  
                      }
                    }
                  }//calculation for insured services 
                  else
                  {$lab_not+=$row['unityp'];}//calculation for not insured services 
                  $output.='<b>&nbsp;'.$i.'-'.$row['act'].'</b>';	
                  $pducts = "SELECT * FROM lab_results WHERE lab_results.exam_id=$itm AND lab_results.client_id=$id AND date='$date'";
                  $rval = mysqli_query($link,$pducts);
                  if(! $rval )
                  {  die('Could not get data: ' . mysqli_error($link)); }    
                  if(mysqli_num_rows($rval)>0)
                  {
                    while($rowbv = mysqli_fetch_array($rval, MYSQLI_ASSOC))
                    {
                      $azm=$rowbv['pos_neg_result'];			 
                      $azc=$rowbv['comment'];	
                      if($azm=='1'){
                        $output.='<b>(<font color="red">Positive</font>)</b>';
                        '</b><br>';				 				  
                      }elseif($azm=='3'){
                        $output.='<b>(<font color="green">Negative</font>)</b>';
                        '</b><br>';	
                      }elseif($azm=='4'){
                        $output.='<b>(<font color="red">Not Done</font>)</b>';
                        '</b><br>';	
                      }elseif($azm=='2'){
                        $output.='<b>(<font color="blue">'.$azc.'</font>)</b>';
                        '</b><br>';	
                      }else{
                        $output.='<b>(<font color="violet">'.$azm.'</font>)</b>';
                        '</b><br>';	
                      } 
                      $output.='<br>';
                    }
                  }else{$output.='<br>';}
                }
                $total+=$lab;
              }
              $output.='
            </th>
            <th>
              <center><b>'; 
                if (!empty($id))
                {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                    $i++;
                    $actd=$row['item'];
                    $unitpl=$row['unityp'];
                    $qttyl=$row['quantity'];
                    if ($row['insured']=='1')
                    {                
                      $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$actd' AND client_id='$id' AND date='$date'");
                      if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                      while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                      {
                        $azjm=$rowz['cn'];			               	
                        if($azjm<1){
                          $lab+=0;                
                        }else{ 
                          $lab+=$row['unityp'];                			 				  
                        }
                      }
                    }//calculation for insured services
                    else
                    $lab_not+=$row['unityp'];//calculation for not insured services 
                    $output.='&nbsp;'.$row['quantity'].'<br>';				 				  
                  }			 
                }
                $output.='
              </b></center>
            </th>
            <th>
              <center><b>';
                if (!empty($id))
                {
                $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                { die('Could not get data: ' . mysqli_error($link)); }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {
                $i++;
                $acd=$row['item'];
                $unitpl=$row['unityp'];
                $qttyl=$row['quantity'];
                if ($row['insured']=='1')
                {                
                  $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$acd' AND client_id='$id' AND date='$date'");
                    if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                    while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                    {
                      $azjm=$rowz['cn'];			               	
                        if($azjm<1){
                          $lab+=0;                
                        }else{ 
                          $lab+=$row['unityp'];                			 				  
                        }
                    }
                }//calculation for insured services
                else
                {$lab_not+=$row['unityp'];}//calculation for not insured services 
                $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$acd' AND client_id='$id' AND date='$date'");
                  if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                  while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                  {
                    $azjm=$rowz['cn'];			               	
                      if($azjm<1){
                        $output.='&nbsp;0Frw<br>';
                      }else{
                        $output.='&nbsp;'.$row['unityp'].'Frw<br>';
                      }
                  }
                }			 
                }
                $output.='
              </b></center>
            </th>
            <th><center>'; 		  
              if (!empty($id))
              {
              $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
              $retval = mysqli_query($link,$products);
              if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }    
              while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
              {             
                $ite=$row['item'];
                $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$ite' AND client_id='$id' AND date='$date'");
                  if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                  while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                  {
                    $azjm=$rowz['cn'];			               	
                      if($azjm<1){
                        $output.='&nbsp;0Frw<br>';
                      }else{ 
                        $output.='<b>&nbsp;'.$row['quantity']*$row['unityp'].'Frw</b><br>';				 				  
                      }
                  }
              }			  
              }
              $output.='<div style=" border-top:1px solid #000;"><strong>'.$total.'Frw</strong></div>'; 
              $output.='</center>
            </th>
          </tr>
        ';
      }

      return $output;
    }

    function LoadHospitalisation($id,$date) { 
      require '../link.php';  

      $output='';
      $output='
      <tr style="height:20%;">
        <th>Hospitalization/Hospitalisation <br> From/Du';              
          if (!empty($id))
          {
          $products = "SELECT * FROM hospital WHERE client_id=$id AND date='$date'";
          $retval = mysqli_query($link,$products);
          if(! $retval )
          { die('Could not get data: ' . mysqli_error($link));}    
          if(mysqli_num_rows($retval)>0)
          {	
          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
          { $output.=':<b><u>&nbsp;'.$row['entry_date'].'</u></b>'; }             		  
          }else{ $output.=': ...................'; }			  
          }
          $output.=' 
          <br> To/Au';
          if (!empty($id))
          {
          $products = "SELECT * FROM hospital WHERE client_id=$id AND date='$date'";
          $retval = mysqli_query($link,$products);
          if(! $retval )
          { die('Could not get data: ' . mysqli_error($link));}  
          if(mysqli_num_rows($retval)>0)
          {			    
          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
          { $output.=':<b><u>&nbsp;'.$row['exit_date'].'</u></b>'; }             		  
          }else{ $output.=': ...................'; }
          }
          $output.=' 
        </th>
        <th>'; 
          $i=0;
          $tot=0;
          $hosp=0;
          $hosp_not=0;
          $total3=0;
          if (!empty($id))
          {
          $products="SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='hospitalisation' AND orders.date='$date'";
          $retval = mysqli_query($link,$products);
          if(! $retval )
          { die('Could not get data: ' . mysqli_error($link)); }    
          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
          {
          $unitph=$row['unityp'];
          $qttyh=$row['quantity'];
          $tot=$row['quantity']*$row['unityp'];
          if ($row['insured']=='1')
          $hosp+=$tot;
          else
          $hosp_not+=$tot;
          $i++;
          $output.='<b>&nbsp;'.$i.'-'.$row['act'].'</b><br>';
          }
          $total3+=$hosp;				  
          }
          $output.=' 
        </th>
        <th>
          <center><b>';
            if (!empty($id))
            {
            $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            { die('Could not get data: ' . mysqli_error($link));  }    
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
            $unitph=$row['unityp'];
            $qttyh=$row['quantity'];
            $tot=$row['quantity']*$row['unityp'];
            if ($row['insured']=='1')
            $hosp+=$tot;
            else
            $hosp_not+=$tot;
            $i++;
            $output.='&nbsp;'.$row['quantity'].'<br>';
            }		  
            }
            $output.='
          </b></center>
        </th>
        <th>
          <center><b>'; 
            if (!empty($id))
            {
            $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            {  die('Could not get data: ' . mysqli_error($link));  }    
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
            $unitph=$row['unityp'];
            $qttyh=$row['quantity'];
            $tot=$row['quantity']*$row['unityp'];
            if ($row['insured']=='1')
            $hosp+=$tot;
            else
            $hosp_not+=$tot;
            $i++;
            $output.='&nbsp;'.$row['unityp'].'Frw<br>';
            }		  
            }
            $output.='
          </b></center>
        </th>
        <th><center><b>'; 		  
          if (!empty($id))
          {
          $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
          $retval = mysqli_query($link,$products);
          if(! $retval )
          {
          die('Could not get data: ' . mysqli_error($link));
          }    
          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
          {             
          $tot=$row['quantity']*$row['unityp'];
          $output.='<b>&nbsp;'.$tot.'Frw</b><br>';
          }
          }
          $output.='<div style=" border-top:1px solid #000;">'.$total3.'Frw</b></center></div>
        </th>
      </tr>
      ';
  
      return $output;
    }

    function LoadMedicalProcedures($id,$date) { 
      require '../link.php';  

      $output='';
      $output='
      <tr style="height:20%;">
        <th>Medical procedures & consumables/Actes & consommables médicaux</th>
        <th>'; 
          $i=0;
          $totc=0;
          $conso=0;
          $conso_not=0;
          $total1=0;
          if (!empty($id))
          {
          $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
          $retval = mysqli_query($link,$products);
          if(! $retval )
          { die('Could not get data: ' . mysqli_error($link)); }    
          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
          {
          $ity=$row['item'];
          $tp=$row['type'];
          $unitpc=$row['unityp'];
          $qttyc=$row['quantity'];
          $totc=$row['quantity']*$row['unityp'];
          if ($row['insured']=='1')
          $conso+=$totc;
          else
          $conso_not+=$totc;             
          if ($row['insured']=='1')
          {
          if($tp=='soins')
          {
            $pr="SELECT * FROM acts WHERE act_id='$ity'";
          $re = mysqli_query($link,$pr);
          if(! $re )
          {  die('Could not get data: ' . mysqli_error($link));  }    
          while($rxow = mysqli_fetch_array($re, MYSQLI_ASSOC))
          {
           $i++;
          $output.='<b>&nbsp;'.$i.'-'.$rxow['act'].'</b><br>';
          }
          }
      
          if($tp=='consommable')
          {
          $pr="SELECT * FROM consommables WHERE id='$ity'";
          $re = mysqli_query($link,$pr);
          if(! $re )
          {  die('Could not get data: ' . mysqli_error($link));  }    
          while($rxow = mysqli_fetch_array($re, MYSQLI_ASSOC))
          {
           $i++;
          $output.='<b>&nbsp;'.$i.'-'.$rxow['name_consommable'].'</b><br>';
          }
          }
          }
          }
          $total1+=$conso;				  
          }								   
          $output.='      
        </th>
        <th>
          <center>'; 
            if (!empty($id))
            {
            $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            {  die('Could not get data: ' . mysqli_error($link));}    
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
            $unitpc=$row['unityp'];
            $qttyc=$row['quantity'];
            $totc=$row['quantity']*$row['unityp'];
            if ($row['insured']=='1')
            $conso+=$totc;
            else
            $conso_not+=$totc;
            if ($row['insured']=='1')
            {
            $i++;
            $output.='<b>&nbsp;'.$row['quantity'].'</b><br>';
            }
            }	
            }
            $output.='
          </center>
        </th>
        <th>
          <center>';
            if (!empty($id))
            {
            $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            {  die('Could not get data: ' . mysqli_error($link)); }    
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
            $unitpc=$row['unityp'];
            $qttyc=$row['quantity'];
            $totc=$row['quantity']*$row['unityp'];
            if ($row['insured']=='1')
            $conso+=$totc;
            else
            $conso_not+=$totc;
            if ($row['insured']=='1')
            {
            $i++;
            $output.='<b>&nbsp;'.$row['unityp'].'Frw</b><br>';
            }
            }				  
            }
            $output.='
          </center>
        </th>
        <th>
          <center>'; 		  
            if (!empty($id))
            {
            $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            {
            die('Could not get data: ' . mysqli_error($link));
            }    
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
            $unitpc=$row['unityp'];
            $qttyc=$row['quantity'];
            $totc=$row['quantity']*$row['unityp'];           
            if ($row['insured']=='1')
            {
            $output.='<b>&nbsp;'.$totc.'Frw</b><br>';
            }
            }			  
            }				
            $output.='<div style=" border-top:1px solid #000;"><strong>'.$total1.'Frw</strong>
          </center></div>
        </th>
      </tr>
      ';
      return $output;
    }

    function LoadMedicines($id,$date) { 
      require '../link.php';  

      $output='';
      $output='
      <tr style="height:20%;">
        <th>Medicines/Médicaments (Form/Forme & dosage)</th>
        <th>'; 
          $i=0;
          $tot=0;
          $med=0;
          $med_not=0;//not insured medecines 
          $total2=0;
          $a=0;
          $b=0;
          if (!empty($id))
          { 
          $products="SELECT * FROM orders,products WHERE orders.item=products.prod_id AND orders.client_id=$id AND orders.type='med' AND orders.date='$date' AND orders.insured=1";
          $retval = mysqli_query($link,$products);
          if(! $retval )
          {  die('Could not get data: ' . mysqli_error($link)); }    
          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
          {
          $unitpm=$row['unityp'];
          $itm=$row['description'];
          $itx=$row['item'];
          $qtty=$row['quantity'];              
          $tot=$row['quantity']*$row['unityp'];
          if ($row['insured']=='1')
          $med+=$tot;
          else
          $med_not+=$tot;
          $i++;
          $output.='<b>&nbsp;'.$i.'-'.$row['description'].'</b>';			                      

          $pducts = "SELECT * FROM posologie WHERE posologie.prod_id=$itx AND posologie.client_id=$id AND date='$date'";
          $rval = mysqli_query($link,$pducts);
          if(! $rval )
          {  die('Could not get data: ' . mysqli_error($link)); }    
          if(mysqli_num_rows($rval)>0)
          {
          while($rowbv = mysqli_fetch_array($rval, MYSQLI_ASSOC))
          {
            $posol=$rowbv['posologie'];			                 
            $output.='<b>(<font color="green">'.$posol.'</font>)</b><br>';
            } 
          }
          else{ $output.='<br>';}
          }
          $total2+=$med;
          }			  						   
          $output.='
        </th>
        <th>
          <center>';
            if (!empty($id))
            {
            $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            { die('Could not get data: ' . mysqli_error($link)); }    
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
            $unitpm=$row['unityp'];
            $qtty=$row['quantity'];
            $tot=$row['quantity']*$row['unityp'];
            if ($row['insured']=='1')
            $med+=$tot;
            else
            $med_not+=$tot;
            $i++;
            $output.='<b>&nbsp;'.$row['quantity'].'</b><br>';			 		
            }				  
            } 
            $output.='
          </center>
        </th>
        <th>
          <center>';
            if (!empty($id))
            {
            $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            { die('Could not get data: ' . mysqli_error($link)); }    
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
            $unitpm=$row['unityp'];
            $qtty=$row['quantity'];
            $tot=$row['quantity']*$row['unityp'];
            if ($row['insured']=='1')
            $med+=$tot;
            else
            $med_not+=$tot;
            $i++;
            $output.='<b>&nbsp;'.$row['unityp'].'Frw</b><br>';			 		
            }				  
            }
            $output.='
          </center>
        </th>
        <th>
          <center>'; 
            if (!empty($id))
            {
            $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            {
            die('Could not get data: ' . mysqli_error($link));
            }    
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
            $unitpm=$row['unityp'];
            $qtty=$row['quantity'];
            $tot=$row['quantity']*$row['unityp'];              
            $output.='<b>&nbsp;'.$tot.'Frw</b><br>';			 
            }
            }			  
            $output.='<div style=" border-top:1px solid #000;"><strong>'.$total2.'Frw</strong>
          </center></div>
        </th>
      </tr>
      ';

      return $output;
    }

    function LoadAmbulance($id,$date) { 
      require '../link.php';  

      $output='';
      $output='
      <tr style="height:5%;">
        <th>Ambulance <br> Date:……………………</th>
        <th>';
          $i=0;
          $tot=0;
          $amb=0;
          $amb_not=0;
          if (!empty($id))
          {
          $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='ambulance' AND orders.date='$date'";
          $retval = mysqli_query($link,$products);
          if(! $retval )
          {  die('Could not get data: ' . mysqli_error($link));   }    
          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
          {
          $qttya=$row['quantity'];
          $unitpa=$row['unityp'];
          $tot=$row['quantity']*$row['unityp'];
          if ($row['insured']=='1')
          $amb+=$tot;
          else
          $amb_not+=$tot;
          if ($row['insured']=='1')
          {
          $i++;
          $output.='<b>&nbsp;'.$i.'-'.$row['act'].'</b><br>';
          }
          }				 		
          }
          $output.='
        </th>
        <th>
          <center><b>'; 
            if (!empty($id))
            {
            $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            {  die('Could not get data: ' . mysqli_error($link)); }    
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
            $qttya=$row['quantity'];
            $unitpa=$row['unityp'];
            $tot=$row['quantity']*$row['unityp'];
            if ($row['insured']=='1')
            $amb+=$tot;
            else
            $amb_not+=$tot;
            $i++;
            if ($row['insured']=='1')
            { $output.='&nbsp;'.$row['quantity'].'KM<br>'; }
            }				 		
            }
            $output.=' 
          </b></center>
        </th>
        <th>
          <center><b>';
            if (!empty($id))
            {
            $qttya=0;
            $unitpa=0;
            $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            { die('Could not get data: ' . mysqli_error($link));  }    
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
            $qttya=$row['quantity'];
            $unitpa=$row['unityp'];
            $tot=$row['quantity']*$row['unityp'];
            if ($row['insured']=='1')
            $amb+=$tot;
            else
            $amb_not+=$tot;
            if ($row['insured']=='1')
            {
            $i++;
            $output.='&nbsp;'.$row['unityp'].'Frw<br>';
            }
            }				 		
            }
            $output.='
          </b></center>
        </th>
        <th>
          <center><b>'; 
            $total4=$qttya*$unitpa;
            if (!empty($id))
            {
            $qttya=0;
            $unitpa=0;
            $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            { die('Could not get data: ' . mysqli_error($link)); }    
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
            if ($row['insured']=='1')
            {  $output.= $total4.'Frw'; 	}
            }
            }
            $output.='
          </b></center>
        </th>
      </tr>
      ';
    
      return $output;
    }

    function LoadOther($id,$date) { 
      require '../link.php';  

      $output='';
      $output='
      <tr style="height:5%;">
        <th>Other/Autre <br>(to specify/à spécifier)</th>
        <th>';
          if (!empty($id)){
          $products = "SELECT ref FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> ''";
          $retval = mysqli_query($link,$products);
          if(! $retval )
          { die('Could not get data: ' . mysqli_error($link)); }                         
          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
          {  $output.='<i>&nbsp;- '.$row['ref'].'</i><br>'; }
          }
          $output.='
        </th>
        <th></th>
        <th></th>
        <th></th>
      </tr>
      ';

    
      return $output;
    }

    function LoadPercentage($id,$date,$cons,$total,$total3,$total1,$total2,$total4) { 
      require '../link.php';  
      $gt=$cons+$total+$total3+$total1+$total2+$total4;
      $output='';
      $output='
      <tr>
        <th colspan="2" style="margin-top:2%"> <br>&nbsp;
          <table cellspacing="0" style="border-collapse:collapse; width:90%;margin:2%;" border="1" cellpadding="0">
            <tr>
              <th colspan="13" >Total amount billed/Montant total facture (100%)</th>
              <th colspan="2">
                <center><b>'. $gt.' Rwf</b>
                </center>
              </th>
            </tr>
            <tr>
              <th colspan="13">Patient contribution/Ticket modérateur (200 Rwf/0 Rwf)</th>
              <th colspan="2">
                <center><b>';
                  $tm=0;
                  $ttm=0;
                  $tma=0;
                  $products = "SELECT unityp FROM orders WHERE client_id='$id' AND type='TM' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  {  die('Could not get data: ' . mysqli_error($link));  }              
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {	$tm=$row['unityp'];	} 
                  /////////////
                  $products = "SELECT unityp,quantity FROM orders WHERE client_id='$id' AND type='ambulance' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  { die('Could not get data: ' . mysqli_error($link)); }              
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {	if($cate==1){$tma=0;}else{$tma=($row['unityp']*$row['quantity'])/10; } } 
                  $ttm=$tma+$tm;
                  $output.=$ttm;
                  $output.='
                  Rwf</b>
                </center>
              </th>
            </tr>
            <tr>
              <th colspan="13">Amount to be paid by RSSB-CBHI/Montant à payer par RSSB-CBHI </th>
              <th colspan="2"><center><b>&nbsp;&nbsp;'.$gt-$ttm.' Rwf</b></center> </th>
            </tr>
          </table><br />
        </th>
        <th colspan="3"> <br>&nbsp;&nbsp; Date: <u><b>'. date('d/m/Y',strtotime($date)).'</b></u></th>
      </tr>
      ';

    
      return $output;
    }

    function LoadFooter($id,$date,$beneficiary) { 
      require '../link.php';  
      if (!empty($id))
      {
        $products = "SELECT * FROM diag_client,diagnostic WHERE diag_client.diag_id=diagnostic.id 
        AND diag_client.client_id=$id AND diag_client.date='$date'";
        $retval = mysqli_query($link,$products);
        if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }                         
        while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
        { 
          $nurses=$row['user'];
        }
      }
      $output='
      <table border="0" class="ml-4 mb-3 border border-white" cellspacing="0" cellpadding="0" style="width:98%;">
        <col width="100" />
        <col width="100" />
        <col width="92" />
        <col width="107" />
        <col width="85" />
        <col width="102" />
        <col width="132" />
        <col width="95" />
        <tr><th colspan="6"></th></tr>
        <tr >
          <th colspan="6">
            Beneficiary name & signature/Nom et signature du bénéficiaire: 
            <u><b>'.strtoupper($beneficiary).'</b></u>';
            $sig = "SELECT * FROM signatures WHERE client_id=$id AND date='$date'";
            $retval = mysqli_query($link,$sig);
            if(! $retval )
            { die('Could not get data: ' . mysqli_error($link)); }              
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {	$sign=$row['signature'];
              $z=explode('=', $sign);
              $y=$z[1];
              $w=explode('&', $y);	
              $t=$w[0];
              $output.='<img style="width:95px; height:29px;border:0px solid #f00; margin: 4px; mix-blend-mode:multiply;" src="@'.base64_encode(file_get_contents($t)).'"/>';
            } 
            $output.='
          </th> <br>
        </tr>
        <tr><th colspan="6"></th></tr>
        <tr>
        <th colspan="6">Nurse name & signature: <u><b>'.strtoupper($nurses).'</b></u><br></th>
        </tr>
        <tr>'; 
 
          $output.='
          <th colspan="" width="49"></th>
          <th colspan="" width="149">';
            $sig = "SELECT * FROM users WHERE fullname='$nurses'";
            $retval = mysqli_query($link,$sig);
            if(! $retval )
            { die('Could not get data: ' . mysqli_error($link)); }              
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {	$sign=$row['signature'];
              $z=explode('=', $sign);
              $y=$z[1];
              $w=explode('&', $y);	
              $t=$w[0];
              $output.='<img style="width:95px; height:29px; margin: 4px; border:0px solid #f00; mix-blend-mode:multiply;" src="@'.base64_encode(file_get_contents($t)).'"/>';
            } 
            $output.='
          </th>
          <th colspan="" width="189"></th>
          <th colspan="3" width="279">Approval of CBHI Verification agent/Approbation du Vérificateur CBHI<br />CBHI stamp/Cachet</th>
        </tr>
        <tr>
          <th colspan="6">Health facility stamp/Cachet du CS/PS</th>
        </tr>
      </table> 
      ';

      return $output;
    }

    function LoadForm() { 
      require '../link.php';  

      $output='';

    
      return $output;
    }
    
    $content='';
    $content  = LoadHeador();
    $content .= LoadCodeHeader($vrssb,$c1);
    $content .= LoadFacility($district,$hc);
    $content .= LoadPatient($chef,$insurance_code,$beneficiary,$famille,$department_aff,$police,$sex,$cate,$age,$prisoner);
    $content .= LoadSoinRecus($id,$date);
    $content .= LoadDiagnosis($id,$date);
    $content .= '<table border="1">';
    $content .= LoadConsumTitle();
    $content .= LoadConsultation($id,$date);
    $content .= LoadLaboratory($id,$date);
    $content .= LoadHospitalisation($id,$date);
    $content .= LoadMedicalProcedures($id,$date);
    $content .= LoadMedicines($id,$date);
    $content .= LoadAmbulance($id,$date);
    $content .= LoadOther($id,$date);
    $content .= LoadPercentage($id,$date,$cons,$total,$total3,$total1,$total2,$total4);
    $content .= "</table>";
    $content .= LoadFooter($id,$date,$beneficiary);
    

    // $content .= LoadHeador();
      
    $pdf->writeHTML($content);
      
  // -----------------------------------------------------------------------------
      
      
  //Close and output PDF document

    ob_end_clean();
    $pdf->Output('FICHE_MUSA_'.$date.'.pdf', 'I');
  
  //============================================================+
  // END OF FILE
  //============================================================+
  