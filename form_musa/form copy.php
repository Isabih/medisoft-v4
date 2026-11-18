<?php
error_reporting(1 | 0);
// Include the main TCPDF library (search for installation path).
require_once('config/tcpdf_config.php');
require_once('tcpdf.php');

// create new PDF document
$pdf = new TCPDF('p', 'mm', 'A4', true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Nkubito');
$pdf->SetTitle($hie_username);
$pdf->SetSubject('Register');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');

// set default header data
// $pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING);


// $fpdf->Output();

// set header and footer fonts
$pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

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
if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
    require_once(dirname(__FILE__) . '/lang/eng.php');
    $pdf->setLanguageArray($l);
}

// ---------------------------------------------------------

// set font
$pdf->SetFont('helvetica', '', 13);

// add a page
$pdf->AddPage();

$pdf->SetFont('helvetica', '', 6);

// -----------------------------------------------------------------------------

// Load table data from database
function LoadRecto($page)
{
    $i = 0;
    $output = '';
    $connect = mysqli_connect("localhost", "root", "raymond1", "muhimalast");

    $query1 = "SELECT DISTINCT evaluations.client_id,evaluations.date FROM evaluations WHERE evaluations.page=$page ORDER BY evaluations.client_id ASC";
    $result1 = mysqli_query($connect, $query1);
    while ($row1 = mysqli_fetch_array($result1)) {
        $code = $row1['patient_id'];
        $date = $row1['date'];
        $query2 = "SELECT beneficiary,chef,age,sex FROM patients WHERE patient_id=$code";
        $result2 = mysqli_query($connect, $query2);
    }
    // }
    return $output;
}


//------------------------------------------------------------------------------
$connect = mysqli_connect("localhost", "root", "raymond1", "muhimalast");
$query = "SELECT DISTINCT page FROM evaluations ORDER BY page ASC";
$result = mysqli_query($connect, $query);
while ($row = mysqli_fetch_array($result)) {
    $page = $row['page'];

    $content = '';
    $content = '

<table border="1" width="100%">
    <tr>
        <td>RWANDA SOCIAL SECURITY BOARD (RSSB) </td>
    </tr>    
    <tr>
        <td>Community Based Health Insurance (CBHI)</td>
    </tr>
    <tr>
        <td>Tel: 4044	</td>
    </tr>
    <tr>
        <td><center>HEALTH CARE INVOICE/FACTURE POUR SOINS DE SANTE	</center></td> <td>Nº 1  </td> <td>CODE: 32</td>
    </tr>
    <tr>
        <table border="1">
            <tr>
                <td>hhhhhhhhhhh</td>
            </tr>
        </table>
    </tr>

    <tr>
        <table border="1">
            <tr>
                <td>hhhhhhhhhhh</td>
            </tr>
        </table>
    </tr>
    <tr>
    <table border="1">
        <tr>
            <td>hhhhhhhhhhh</td>
        </tr>
    </table>
    </tr>
    <tr>
    <table border="1">
        <tr>
            <td>hhhhhhhhhhh</td>
        </tr>
    </table>
    </tr>
    <tr>
    <table border="1">
        <tr>
            <td>hhhhhhhhhhh</td>
        </tr>
    </table>
    </tr>
    <tr>
        <table border="1">
            <tr>
                <td>hhhhhhhhhhh</td>
            </tr>
        </table>
    </tr>
    <tr>
        <table border="1">
            <tr>
                <td>hhhhhhhhhhh</td>
            </tr>
        </table>
    </tr>
    <tr>
        <table border="1">
            <tr>
                <td>hhhhhhhhhhh</td>
            </tr>
        </table>
    </tr>
    <tr>
        <table border="1">
            <tr>
                <td>hhhhhhhhhhh</td>
            </tr>
        </table>
    </tr>


';
    // </table>';
    $content .= LoadRecto($page);
    $content .= '</table>';
    // }

    $pdf->writeHTML($content);
}
// $pdf->writeHTML($content, true, false, false, false, '');

// -----------------------------------------------------------------------------




//Close and output PDF document
$pdf->Output('MUSA Form.pdf', 'I');

//============================================================+
// END OF FILE
//============================================================+