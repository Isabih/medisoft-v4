
<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
include('link.php');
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
function LoadRecto($page) { 
define ("DB_HOST", "localhost"); // set database host 
define ("DB_USER", "root"); // set database user
define ("DB_PASS","Alsina2021benediction@mysql"); // set database password
define ("DB_NAME","rubungo1"); // set database name


$dbh = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME,DB_USER, DB_PASS,array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"));

$link = mysqli_connect(DB_HOST, DB_USER, DB_PASS) or die("Couldn't make connection." . mysqli_connect_error());
$db = mysqli_select_db($link,DB_NAME) or die("Couldn't select database" . mysqli_error($link));
date_default_timezone_set('Africa/Kigali');    
$content='';
$date=$_POST['date'];
$products1 = "SELECT DISTINCT voucher_no, client_id,date FROM orders WHERE date='$date' AND voucher_no != 0";
$retval1 = mysqli_query($link,$products1);
if(! $retval1 )
{  die('Could not get data: '.mysqli_error($link));  }                         
while($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)){
  $id=$row1['client_id'];
  $vn=$row1['voucher_no'];

  $section = "SELECT * FROM orders WHERE client_id='$id' AND date='$date' ORDER BY time ASC LIMIT 1";// get the location 
  $retval = mysqli_query($link,$section);
  if(! $retval )
  { die('Could not get data: ' . mysqli_error($link)); }    
  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
  { $tim=$row['date']; }
					
  $qry="UPDATE orders SET printed=1 WHERE client_id='$id' AND date='$date'";							
  $qry_run=mysqli_query($link,$qry);
  if(!$qry_run){ die('Could not Update data :'.mysqli_error($link)); }	

  if (!empty($id)){ $c1= '<u><b>&nbsp;'.$vn.'</b></u><i><font color="blue">&nbsp;&nbsp;CODE:'.$id.'</font></i><br>';} 

  $content .='
  <div class="container" style="background-color:#FFF;" >
  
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
    <tr>
      <th></th>
      <th></th>
      <th></th>
      <th></th>
      <th colspan="6" width="549">HEALTH CARE INVOICE/FACTURE POUR SOINS DE SANTE Nº'.$c1.' 
      </th>
    </tr>
    </table>

    <table border="0" class="mt-1 ml-4" style="border:0px solid #000; width:95%">
          <thead>
            <tr class="table-secondary">
              <th scope="col" colspan="12">I. HEALTH FACILITY INFORMATION/INFORMATION SUR LA FORMATION SANITAIRE</th>
            </tr>
          </thead>
          <tbody>
            
            <tr>
              <th scope="row" colspan="5">Health facility name/Nom de la formation sanitaire: </th>
              <th style="width:16%;" colspan="5">';
              $section = "SELECT * FROM address  LIMIT 1";// get the location 
                  $retval = mysqli_query($link,$section);
                  if(! $retval )
                  {    die('Could not get data: ' . mysqli_error($link));  }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                  $district=$row['district'];
                  $section1=$row['hc'];
                  $d1_dist= strtoupper($district);
                  echo strtoupper($row['hc']);
                  }

              $content .='HC
              </th>
              <th style="width:6%;"></th>
              <th style="width:30%;"></th>
            </tr>
            <tr>
            <th scope="row" colspan="4">District name/Nom du District: &nbsp; '.strtoupper($district).'</th>
              <th style="width:6%;" colspan=""> </th>
              <th style="width:6%;"></th>
              <th style="width:6%;"></th>
              <th style="width:6%;"></th>
              <th style="width:6%;"></th>
              
              <th colspan="2">ID Number:</th>
              <th style="width:6%;">'; 
              $section = "SELECT * FROM clients WHERE client_id='$id'";// get the location 
                    $retval = mysqli_query($link,$section);
                    if(! $retval )
                    {  die('Could not get data: ' . mysqli_error($link)); }    
                    while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                    {                  
                      $client_id=$row['client_id'];
                      $insurance=$row['insurance'];
                      $insurance_code=$row['insurance_code'];
                      $cate=$row['categorie'];
                      $famille=$row['famille'];
                      $chef=$row['chef'];
                      $beneficiary=$row['beneficiary'];
                      $serie=$row['serie'];
                      $adherent=$row['adherent'];
                      $department_aff=$row['department_aff'];
                      $age=$row['age'];
                      $sex=$row['sex'];				  
                      $police=$row['police'];
                      $date1=$row['date'];
                      $mois=$row['mois'];
                      $time=$row['time'];
                    } 
                    if ($department_aff=='Z') {$c2 ='&nbsp;<b>&#10004;</b>';}else{$c2= '&nbsp;&nbsp;';}
                    if ($department_aff=='HZ') {$c3= '&nbsp;<b>&#10004;</b>';}else{$c3= '&nbsp;&nbsp;';}
                    if ($department_aff=='HD') {$c4= '&nbsp;<b>&#10004;</b>';}else{$c4= '&nbsp;&nbsp;';}
                    if ($police!=='') {$c5= '&nbsp;<u><b>'.$police.'</b></u>';}else{$c5= '________________';}
                    if ($sex=='F') {$c6= '&nbsp;<b>&#10004;</b>';}else{$c6= '&nbsp;&nbsp;';}
                    if($sex=='M') {$c7= '&nbsp;<b>&#10004;</b>';}else{$c7= '&nbsp;&nbsp;';}
              $content .='</th>
              </tr>
              <tr>
                <th scope="row" colspan="5">Type of health facility/Type de formation sanitaire:</th>
                <th class="align-right">	HC/CS</th>
                <th>
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;"> &nbsp;<b>&#10004;</b></th>  
                    </tr> 
                  </table>
                </th>
                <th>HC/CS</th>
                <th>
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;"> &nbsp;&nbsp; </th>  
                    </tr> 
                  </table>
                </th>
                <th  colspan="3"></th>
              </tr>
            </tbody>
          </table>    


          <table class="ml-4 mr-2 mt-1" style="border-collapse:collapse; border:2px solid #000; width:95%" cellpadding="0" cellspacing="0" border="1">
        <tr style="border:2px solid #000;">
          <th style="padding-left:1px;"  colspan="5">
            <div style="background-color:#CCC;"><strong>II. PATIENT INFORMATION/INFORMATION SUR LE PATIENT</strong></div>
            <table border="0" class="border border-white" style="width:100%;" cellspacing="0" cellpadding="0">
              <col width="81" />
              <col width="100" />
              <col width="92" />
              <col width="107" />
              <col width="85" />
              <col width="68" />
              <col width="102" />
              <col width="95" />
              <tr >
                <th colspan="3" style="width:57%;">Name Head of the Household/Nom du chef de ménage:<u><b>'.strtoupper($chef).'</b></u></th>
                <th >ID Number: </th>
                <th colspan="3" width="449">
                  <table border="1" class=" mt-1 ml-1">
                    <tr class="border border-left-0 border-right-0 border-bottom-0">
                      <th style="width:280px;"> '.$insurance_code.' </th> 
                    </tr> 
                  </table>
                </th>
              </tr>
              <tr>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
              </tr>
              <tr>
                <th colspan="3"></th>
                <th colspan="2" >Application Number (if no ID):</th>
                <th colspan="2">
                  <table border="1" class=" mt-1 ml-1">
                    <tr class="border border-left-0 border-right-0 border-bottom-0">
                      <th style="width:180px;"> &nbsp;&nbsp; </th>  
                    </tr> 
                  </table>
                </th>
              </tr>
              <tr>
                <th colspan="3">Beneficiary name/Nom du bénéficiaire:<b><u>&nbsp'.strtoupper($beneficiary).'</u></b></th>
                <th  colspan="" style="width:14%;">ID Number : <br> (If exists)</th>
                <th colspan="2">
                  <table border="1" class=" mt-1 ml-1">
                    <tr class="border border-left-0 border-right-0 border-bottom-0">
                      <th style="width:280px;"> '.$famille.' </th> 
                    </tr> 
                  </table>
                </th>
              </tr>
              <tr>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
              </tr>
            </table>
            <table border="0" class="border border-white mb-3" style="width:100%;">
              <tr>
                <th colspan="1" style="width:33%;">Catchment area/Zone de rayonnement:&nbsp;&nbsp;&nbsp;&nbsp; Z</th>
                <th colspan="">
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;"> '.$c2.' </th> 
                    </tr> 
                  </table>
                </th>
                <th colspan="">HZ</th>
                <th colspan="" >
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;"> '.$c3.' </th> 
                    </tr> 
                  </table>
                </th>
                <th colspan="">HD</th>
                <th colspan="">
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;">'.$c4.' </th> 
                    </tr> 
                  </table>
                </th>
                <th colspan="7" style="width:40%;">
                  &nbsp;&nbsp;&nbsp;Telephone number/Numéro de téléphone:'.$c5.'
                </th>
              </tr>
              <tr>
                <th colspan="">Sex/Sexe:</th>
                <th colspan=""> Female</th>
                <th colspan="">
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;">'.$c6.' </th> 
                    </tr> 
                  </table>
                </th>
                <th colspan="">Male</th>
                <th colspan="">
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;"> '.$c7.' </th> 
                    </tr> 
                  </table>
                </th>
                <th></th>
                <th colspan="6" style="width:34%;">
                &nbsp;&nbsp;&nbsp;Ubudehe category/Catégorie Ubudehe (1, 2, 3 or 4):
                </th>
                <th colspan="">
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:30px;"><center> '.$cate.' </center></th> 
                    </tr> 
                  </table>
                </th>
              </tr>
              <tr>
                <th colspan="6" style="width:47%;">Age:&nbsp;&nbsp;<b>'.$age.'</b></th>
                <th colspan="">
                &nbsp;&nbsp;&nbsp;&nbsp;Prisonner/Prisonnier:
                </th>
                <th colspan="">
                  Yes
                </th>
                <th colspan="">
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;"> &nbsp;&nbsp; </th> 
                    </tr> 
                  </table>
                </th>
                <th colspan="">
                  NO
                </th>
                <th colspan="">
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;"> &nbsp;&nbsp; </th> 
                    </tr> 
                  </table>
                </th>
                <th colspan="" style="width:35px;">
                  
                </th>
                <th colspan="" style="width:20px;">
                  
                </th>
              </tr>
            </table>
            
          </th>
        </tr>
      </table>
      
      <table class="ml-4 mr-2 mt-1" style="border-collapse:collapse; border:2px solid #000; width:95%" cellpadding="0" cellspacing="0" border="1">
        <tr style="border:2px solid #000;">
          <th style="padding-left:1px;"  colspan="5">
            <div style="background-color:#CCC;"><strong>III. DETAILS OF MEDICAL CARE RECEIVED/DETAILS DES SOINS RECUS</strong></div>
            <table border="0" class="mt-1 border border-white">
              <tr>
                <th colspan="4">Type of medical visit/Type de visite médicale:</th>
                <th colspan="15">
                </th>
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
              $content.= '<th colspan="">Outpatient/Ambulatoire</th>
                <th colspan="">
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;"> &nbsp;&nbsp; </th> 
                    </tr> 
                  </table>
                </th>
                <th colspan="">Inpatient/Hospitalisation</th>
                <th colspan="">
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;">&nbsp;<b>&#10004;</b></th>  
                    </tr> 
                  </table>
                </th>
                <th colspan="15"></th>';
              }
			  else
			  {
			   $content.= '<th colspan="">Outpatient/Ambulatoire</th>
                <th colspan="">
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;">&nbsp;<b>&#10004;</b> </th> 
                    </tr> 
                  </table>
                </th>
                <th colspan="">Inpatient/Hospitalisation</th>
                <th colspan="">
                  <table border="1" class=" mt-1 ml-1">
                    <tr>
                      <th style="width:20px;"> &nbsp;&nbsp; </th>  
                    </tr> 
                  </table>
                </th>
                <th colspan="15"></th>';
			  }
        } 
        $content .='</tr>
        <tr>
          <th colspan="">Disease episode/Episode de la maladie:</th>
          <th colspan=6>
          </th>
        </tr>
        <tr>
          <th colspan="">New case/Nouveaux cas</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>';
              if (!empty($id))
              {
              $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date' LIMIT 1";
              $retval = mysqli_query($link,$products);
              if(! $retval )
              {  die('Could not get data: ' . mysqli_error($link));  }  
			  if(mysqli_num_rows($retval)>0){   
              while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
              {     $cas=$row['cases'];
                if($cas==0){$content .='<th style="width:20px;">&nbsp;<b>&#10004;</b></th>';}else{$content .='<th style="width:20px;">&nbsp;&nbsp;</th>';}
              }}else{$content .='<th style="width:20px;">&nbsp;&nbsp;</th>';}
            }  
            $content .='</tr> 
            </table>
          </th>
          <th colspan="">Old case/Ancien cas</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>'; 
              if (!empty($id))
              {
              $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date' LIMIT 1";
              $retval = mysqli_query($link,$products);
              if(! $retval )
              {  die('Could not get data: ' . mysqli_error($link));  } 
			  if(mysqli_num_rows($retval)>0){   
              while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
              {     $cas=$row['cases'];
                if($cas==1){$content .='<th style="width:20px;">&nbsp;<b>&#10004;</b></th>';}else{$content .='<th style="width:20px;">&nbsp;&nbsp;</th>';}
              }}else{$content .='<th style="width:20px;">&nbsp;&nbsp;</th>';}
            }  
            $content .='</tr> 
            </table>
          </th>
          <th colspan="5">
          </th>
        </tr>
        <tr>
          <th colspan="">Purpose of the visit/Motif de la visite:</th>
          <th colspan="6">
          </th>
        </tr>
        <tr>
          <th colspan=""> Natural disease/Maladie naturelle</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;"> &nbsp;&nbsp; </th>  
              </tr> 
            </table>
          </th>
          <th colspan="">Occupational disease/Maladie professionelle</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;"> &nbsp;&nbsp; </th>  
              </tr> 
            </table>
          </th>
          <th colspan="5">
          </th>
        </tr>
        <tr>
          <th colspan="">Road traffic accident/Accident de la circulation</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;"> &nbsp;&nbsp; </th>  
              </tr> 
            </table>
          </th>
          <th colspan="">Work accident/Accident de travail</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;"> &nbsp;&nbsp; </th>  
              </tr> 
            </table>
          </th>
          <th colspan="">Other/Autre</th>
          <th colspan="">
            <table border="1" class=" mt-1 ml-1">
              <tr>
                <th style="width:20px;"> &nbsp;&nbsp; </th>  
              </tr> 
            </table>
          </th>
          <th colspan="5">
          </th>
        </tr>
      </table>
    
    </th>
  </tr>
  </table>';   
      $query="SELECT COUNT(*) AS cnt FROM orders WHERE client_id=$id AND insured=1 AND date='$date'";
          $retval = mysqli_query($link,$query);
                  if(! $retval )
                  { die('Could not get data: ' . mysqli_error($link)); }                         
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  { $cnt=$row['cnt'];
            if($cnt>=20 && $cnt<=23){
    $content.= '<center><div style="background-color:#FFF;position:inherit;width:95%;height:535px;border:1px solid #000;margin-left:-5px;font-size:8.5px;">';}
    elseif($cnt>=24 && $cnt<=28){
    $content.= '<center><div style="background-color:#FFF;position:inherit;width:95%;height:535px;border:1px solid #000;margin-left:-5px;font-size:7.5px;">';}
    elseif($cnt>=29){
    $content.= '<center><div style="background-color:#FFF;position:inherit;width:95%;height:535px;border:1px solid #000;margin-left:-5px;font-size:7px;">';}
    else{
    $content.= '<center><div style="background-color:#FFF;position:inherit;width:95%;height:535px;border:1px solid #000;margin-left:-5px;">';		
      } }  
    $content .='<div style="background-color:#CCC;text-align:left;"><strong>DIAGNOSIS/DIAGNOSTIC</strong></div>';               
    if (!empty($id))
    {               
$products = "SELECT * FROM diag_client,diagnostic WHERE diag_client.diag_id=diagnostic.id AND diag_client.client_id=$id AND diag_client.date='$date'";
    $retval = mysqli_query($link,$products);
    if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }                         
    while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
    { $nurses=$row['user'];
      $content .= '<i>&nbsp;&nbsp;&nbsp;- <font color="blue">'.$row['diagnostic'].'</font></i><br>';  }
    }
$content .='<table border="1">
<tr style="border:2px solid #000;">
 <th colspan="2" style="width:75%">Description</th>
 <th>Quantity/Days Quantité/Jour</th>
 <th style="width:10%">Unit cost/ Coût unitaire</th>
 <th style="width:10%">Total cost/ Coût total</th>
</tr>
<tr>
 <th style="width:8%">Consultation</th>
 <th>';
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
              $content .= '<b>&nbsp;'.$row['act'].'</b><br>';
              }
              }
              $content .='</th>
              <th>
                <center><b>';
                if (!empty($id))
                {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  { die('Could not get data: ' . mysqli_error($link)); }                         
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {  $content .= '&nbsp;'.$row['quantity'].'<br>';  }
                }
                $content .='<b></center>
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
                  {  $content .= '&nbsp;'.$row['unityp'].'Frw<br>';  }
                }
                $content .='<b></center>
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
              $content .= '<b>&nbsp;'.$row['unityp']*$row['quantity'].'Frw</b><br>';
              }
              }		  
		  $content .= '<div style=" border-top:1px solid #000;">'.$cons.'Frw';
      $content .='<b></center></div></th>
      </tr>
      <tr style="border:1px solid #000;">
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
              $content .= '<b>&nbsp;'.$i.'-'.$row['act'].'</b>';	
              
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
                  $content .='<b>(<font color="red">Positive</font>)</b>';
                  '</b><br>';				 				  
                }elseif($azm=='3'){
                 $content .='<b>(<font color="green">Negative</font>)</b>';
                  '</b><br>';	
                }elseif($azm=='4'){
                  $content .='<b>(<font color="red">Not Done</font>)</b>';
                  '</b><br>';	
                }elseif($azm=='2'){
                 $content .='<b>(<font color="blue">'.$azc.'</font>)</b>';
                  '</b><br>';	
                }else{
                 $content .='<b>(<font color="violet">'.$azm.'</font>)</b>';
                  '</b><br>';	
                } 
                $content .= '<br>';
              }
              }
              else{$content .= '<br>';}
              }
              $total+=$lab;
              }
              $content .='</th>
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
                $content .= '&nbsp;'.$row['quantity'].'<br>';				 				  
                }			 
                }
                $content .='</b></center>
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
                        $content .= '&nbsp;0Frw<br>';
                      }else{
                        $content .= '&nbsp;'.$row['unityp'].'Frw<br>';
                      }
                  }
                }			 
                }
              $content .='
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
                        $content .= '&nbsp;0Frw<br>';
                      }else{ 
                        $content .= '<b>&nbsp;'.$row['quantity']*$row['unityp'].'Frw</b><br>';				 				  
                      }
                  }
              }			  
              }
		  $content .='<div style=" border-top:1px solid #000;"><strong>'.$total.'Frw</strong></center></div></th>
        </tr>
        <tr>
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
              { $content .= ':<b><u>&nbsp;'.$row['entry_date'].'</u></b>'; }             		  
			  }else{ $content .= ': ...................'; }			  
              }
            
         $content .= '<br> To/Au';
                       
              if (!empty($id))
              {
              $products = "SELECT * FROM hospital WHERE client_id=$id AND date='$date'";
              $retval = mysqli_query($link,$products);
              if(! $retval )
              { die('Could not get data: ' . mysqli_error($link));}  
			  if(mysqli_num_rows($retval)>0)
			  {			    
              while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
              { $content .= ':<b><u>&nbsp;'.$row['exit_date'].'</u></b>'; }             		  
			  }else{ $content .= ': ...................'; }
              }
             
              $content .= '</th>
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
              $content .= '<b>&nbsp;'.$i.'-'.$row['act'].'</b><br>';
              }
              $total3+=$hosp;				  
              }
              $content .= ' 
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
              $content .= '&nbsp;'.$row['quantity'].'<br>';
              }		  
              }
              $content .= '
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
                $content .= '&nbsp;'.$row['unityp'].'Frw<br>';
                }		  
                }
                $content .= '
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
             $content .= '<b>&nbsp;'.$tot.'Frw</b><br>';
             }
             }
     $content .= '<div style=" border-top:1px solid #000;">'.$total3.'Frw </b></center></div></th>
        </tr>
        <tr>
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
						  $content .= '<b>&nbsp;'.$i.'-'.$rxow['act'].'</b><br>';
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
						  $content .= '<b>&nbsp;'.$i.'-'.$rxow['name_consommable'].'</b><br>';
						  }
			  		}
			  }
              }
              $total1+=$conso;				  
              }								   
              $content .= '      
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
                $content .= '<b>&nbsp;'.$row['quantity'].'</b><br>';
				}
                }	
                }
                $content .= '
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
                $content .= '<b>&nbsp;'.$row['unityp'].'Frw</b><br>';
				}
                }				  
                }
                $content .= '
            </center>
          </th>
          <th><center>';		  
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
              $content .= '<b>&nbsp;'.$totc.'Frw</b><br>';
			  }
              }			  
              }				
		  $content .='<div style=" border-top:1px solid #000;"><strong>'.$total1.'Frw</strong></center></div></th>
        </tr>
        <tr>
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
              $content .= '<b>&nbsp;'.$i.'-'.$row['description'].'</b>';			                      

              $pducts = "SELECT * FROM posologie WHERE posologie.prod_id=$itx AND posologie.client_id=$id AND date='$date'";
              $rval = mysqli_query($link,$pducts);
              if(! $rval )
              {  die('Could not get data: ' . mysqli_error($link)); }    
              if(mysqli_num_rows($rval)>0)
              {
              while($rowbv = mysqli_fetch_array($rval, MYSQLI_ASSOC))
              {
                $posol=$rowbv['posologie'];			                 
                  $content .='<b>(<font color="green">'.$posol.'</font>)</b><br>';
                } 
              }
              else{ $content .= '<br>';}
              }
              $total2+=$med;
              }			  						   
            
          $content .= '</th>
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
                $content .= '<b>&nbsp;'.$row['quantity'].'</b><br>';			 		
                }				  
                } 
                $content .= '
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
                $content .= '<b>&nbsp;'.$row['unityp'].'Frw</b><br>';			 		
                }				  
                }
                $content .= '
            </center>
          </th>
          <th><center>';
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
              $content .= '<b>&nbsp;'.$tot.'Frw</b><br>';			 
              }
              }			  
		  $content .='<div style=" border-top:1px solid #000;"><strong>'.$total2.'Frw</strong> center></div></th>
        </tr>
        <tr>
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
              $content .= '<b>&nbsp;'.$i.'-'.$row['act'].'</b><br>';
			  }
              }				 		
              }
              $content .= '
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
                /*if ($row['item']=='TM Ambulance')
                {
                echo '&nbsp;'.$row['quantity'].'<br>';
                }
                else
                {*/
			    if ($row['insured']=='1')
			    { $content .= '&nbsp;'.$row['quantity'].'KM<br>'; }
                }				 		
                }
                $content .= '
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
                $content .= '&nbsp;'.$row['unityp'].'Frw<br>';
				}
                }				 		
                }
                $content .= '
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
			    {  $content .= $total4.'Frw'; 	}
				}
				}
        $content .= '
            </b></center>
          </th>
        </tr>
        <tr>
          <th>Other/Autre <br>(to specify/à spécifier)</th>
          <th>';
            if (!empty($id))
              {
              $products = "SELECT ref FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> ''";
              $retval = mysqli_query($link,$products);
              if(! $retval )
              { die('Could not get data: ' . mysqli_error($link)); }                         
              while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
              {  $content .= '<i>&nbsp;- '.$row['ref'].'</i><br>'; }
              }
              $content .= '</th>
          <th></th>
          <th></th>
          <th></th>
        </tr>
         <tr>
          <th colspan="2"> <br>
            <table cellspacing="0" style="border-collapse:collapse; width:70%;" border="1" cellpadding="0">
              <tr>
                <th colspan="15" >Total amount billed/Montant total facture (100%)</th>
                <th>
                  <center><b>';
                    $gt=$cons+$total+$total3+$total1+$total2+$total4;
                    $content .= $gt.' Rwf</b>
                  </center>
                </th>
              </tr>
              <tr>
                <th colspan="15">Patient contribution/Ticket modérateur (200 Rwf/0 Rwf)</th>
                <th>
                  <center><b>';
                    
                      $tm=0;
                      $ttm=0;
                      $products = "SELECT unityp FROM orders WHERE client_id='$id' AND type='TM' AND date='$date'";
                      $retval = mysqli_query($link,$products);
                      if(! $retval )
                      {  die('Could not get data: ' . mysqli_error($link));  }              
                      while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                      {	$tm=$row['unityp'];$ttm=$tm;	} 
					  /////////////
					  $products = "SELECT unityp,quantity FROM orders WHERE client_id='$id' AND type='ambulance' AND date='$date'";
                      $retval = mysqli_query($link,$products);
                      if(! $retval )
                      { die('Could not get data: ' . mysqli_error($link)); }              
                      while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                      {	
                        if($cate!=1){
                          $tma=($row['unityp']*$row['quantity'])/10; 
                        }else{
                          $tma=0;
                        }
                      } 
            $ttm=$tma+$tm;
					  $content .= $ttm;
            $content .= '
                    Rwf</b>
                  </center>
                </th>
              </tr>
              <tr>
                <th colspan="15">Amount to be paid by RSSB-CBHI/Montant à payer par RSSB-CBHI </th>
                <th colspan="5"><center><b>'.$gt-$ttm.' Rwf</b></center> </th>
              </tr>
            </table><br />
          </th>
          <th colspan="3"> <br>&nbsp;&nbsp; Date: <u><b>'.date('d/m/Y',strtotime($date)).'</b></u></th>
        </tr>
        </table>
        </div></center> ';

       $content .='<div style="background-color:#FFF;position:inherit;width:95%;height:169px;border:0px solid #f00;margin-left:24px;">         
       <table border="0" class="ml-4 mb-3 border border-white" cellspacing="0" cellpadding="0" style="width:95%;">
         <col width="81" />
         <col width="100" />
         <col width="92" />
         <col width="107" />
         <col width="85" />
         <col width="102" />
         <col width="132" />
         <col width="95" />
         <tr >
           <th colspan="6" width="381">Beneficiary name & signature/Nom et signature du bénéficiaire: <u><b>'.strtoupper($beneficiary).'</b></u>';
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
			 $content .= '<img style="width:150px; height:30px; border:0px solid #f00;" src="'.$t.'"/>';} 
      $content .='  </th> <br>
      </tr>
     
      <tr>';
      $products = "SELECT * FROM users WHERE fullname='$nurses'";
                      $retval = mysqli_query($link,$products);
                      if(! $retval )
                      {  die('Could not get data: ' . mysqli_error($link)); }              
                      while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                      {	$nurse=$row['fullname']; } 
      $content .='<th colspan="3" width="449">Nurse name & signature: <u><b>'.strtoupper($nurse).'</b></u>';  
      $sig = "SELECT * FROM users WHERE fullname='$nurse'";
		  $retval = mysqli_query($link,$sig);
		  if(! $retval )
		  { die('Could not get data: ' . mysqli_error($link)); }              
		  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
		  {	$sign=$row['signature'];
			$z=explode('=', $sign);
			$y=$z[1];
			$w=explode('&', $y);	
			$t=$w[0];
		   $content .= '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#f00;" src="'.$t.'"/>';} 
       $content .='</th>
        <th colspan="7" width="849">Approval of CBHI Verification agent/Approbation du Vérificateur CBHI<br />CBHI stamp/Cachet</th>
        </tr>
        <tr>
          <th colspan="3">Health facility stamp/Cachet du CS/PS</th>
         <!-- <th colspan="6">CBHI stamp/Cachet</th>-->
        </tr>
        <tr>
          <th></th>
          <th></th>
          <th></th>
          <th></th>          
        </tr>
      </table> <br></div>';              







    
$content .='<b><hr></b></div>';
										 				 				 
}
return $content;
}

$content .= LoadRecto($page);
        
$pdf->writeHTML($content);
//}
// $pdf->writeHTML($content, true, false, false, false, '');

// -----------------------------------------------------------------------------


//Close and output PDF document
ob_end_clean();
$pdf->Output('Registre_PCMI_recto.pdf', 'I');

//============================================================+
// END OF FILE
//============================================================+