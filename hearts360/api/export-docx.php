<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

safe_endpoint(function (): void {
    require_method(['GET']);
    /* A .docx is a zip file. PHP's zip extension is off in a stock XAMPP (Windows)
       and is a separate package on Ubuntu; without it the export crashed. Say how
       to turn it on instead (2026-09-23). */
    if (!class_exists('ZipArchive')) {
        error_log('[export-docx] PHP zip extension missing - Word export unavailable');
        json_error(PHP_OS_FAMILY === 'Windows'
            ? 'Word export needs the PHP zip extension: in ' . (php_ini_loaded_file() ?: 'C:\\xampp\\php\\php.ini') . ' remove the ; before extension=zip, then restart Apache.'
            : 'Word export needs the PHP zip extension: sudo apt install php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '-zip && sudo systemctl restart apache2', 503);
    }
    $month = query_param('month');
    if (!$month) { json_error('Month is required', 422); }
    
    $pdo = db();
    $stmt = $pdo->prepare("
        SELECT 
            CASE 
                WHEN n.type LIKE '%asthma%' THEN 'Asthma/Asthme'
                WHEN n.type LIKE '%hypertension%' OR n.value='4' THEN 'Hypertension/Hypertension'
                WHEN n.type LIKE '%diabetes%' OR n.value IN ('1','2','3') THEN 'Diabetes'
                ELSE n.type 
            END as disease, 
            c.sex, 
            c.age as dob, 
            n.date_erollement, 
            n.date,
            n.comment,
            n.deleted,
            n.deleted_at
        FROM " . MEDISOFT_DB . ".ncds n
        JOIN " . MEDISOFT_DB . ".patients c ON n.client_id = c.patient_id
        LEFT JOIN " . MEDISOFT_DB . ".vitael_sign vs ON n.vitael_id = vs.id
        WHERE (
            (n.type IS NOT NULL AND n.type != '') OR
            (vs.vitael = 'diagnosis' AND n.value IN ('1','2','3','4'))
        )
        AND (DATE_FORMAT(n.date, '%Y-%m') = ? OR DATE_FORMAT(n.date_erollement, '%Y-%m') = ?)
    ");
    $stmt->execute([$month, $month]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $reportTable = [];
    $totalNewM = 0; $totalNewF = 0; $totalOldM = 0; $totalOldF = 0;
    
    // Aggregate exactly like reports-hmis.php
    $diseases = [
        'Suspected Cancer',
        'Asthma/Asthme',
        'Other Chronic respiratory diseases',
        'Diabetes - Type 1',
        'Diabetes - Type 2',
        'Diabetes gestational',
        'Hypertension/Hypertension',
        'Epilepsy',
        'Heart failure',
        'Rheumatic heart diseases',
        'Others'
    ];

    foreach ($diseases as $d) {
        $row = [
            'condition' => $d,
            'icd' => '',
            'new_0_39_m' => 0, 'new_0_39_f' => 0, 'new_40_m' => 0, 'new_40_f' => 0,
            'old_0_39_m' => 0, 'old_0_39_f' => 0, 'old_40_m' => 0, 'old_40_f' => 0
        ];
        
        foreach ($rows as $r) {
            $match = false;
            if ($d === 'Diabetes - Type 1' && (strpos($r['disease'], 'Type 1') !== false || $r['disease'] === '1')) $match = true;
            else if ($d === 'Diabetes - Type 2' && (strpos($r['disease'], 'Type 2') !== false || $r['disease'] === '2')) $match = true;
            else if ($d === 'Diabetes gestational' && (strpos($r['disease'], 'gestational') !== false || $r['disease'] === '3')) $match = true;
            else if (strpos($r['disease'], $d) !== false) $match = true;
            
            if ($match) {
                // Determine age group and sex
                $age = (int)$r['dob'];
                $is40 = $age >= 40;
                $isF = (strtoupper($r['sex']) === 'F' || $r['sex'] == '2');
                
                $enrolledMonth = substr($r['date_erollement'], 0, 7);
                $visitedMonth = substr($r['date'], 0, 7);
                
                if ($enrolledMonth === $month) {
                    if ($is40) { $isF ? $row['new_40_f']++ : $row['new_40_m']++; } 
                    else { $isF ? $row['new_0_39_f']++ : $row['new_0_39_m']++; }
                } else if ($visitedMonth === $month) {
                    if ($is40) { $isF ? $row['old_40_f']++ : $row['old_40_m']++; } 
                    else { $isF ? $row['old_0_39_f']++ : $row['old_0_39_m']++; }
                }
            }
        }
        $reportTable[] = $row;
    }
    
    $template = __DIR__ . '/../NCDs Health Centers HMIS Reporting Form.docx';
    if (!file_exists($template)) { json_error('Template not found', 500); }
    $tempDocx = tempnam(sys_get_temp_dir(), 'docx_');
    copy($template, $tempDocx);
    
    $zip = new ZipArchive;
    if ($zip->open($tempDocx) === TRUE) {
        $xml = $zip->getFromName('word/document.xml');
        $dom = new DOMDocument();
        $dom->loadXML($xml);
        
        $tables = $dom->getElementsByTagName('tbl');
        
        // --- Populate Table 2 (VI. Chronic) ---
        if ($tables->length > 2) {
            $tableVi = $tables->item(2);
            $tableRows = $tableVi->getElementsByTagName('tr');
            // Data rows start at index 2 (skip header rows)
            $rowIndex = 2;
            foreach ($reportTable as $r) {
                if ($rowIndex >= $tableRows->length) break;
                $row = $tableRows->item($rowIndex);
                $cells = $row->getElementsByTagName('tc');
                
                // Cells: 0=No, 1=Disease, 2=ICD, 3=New 0-39 M, 4=New 0-39 F, 5=New >=40 M, 6=New >=40 F
                // 7=Old 0-39 M, 8=Old 0-39 F, 9=Old >=40 M, 10=Old >=40 F
                
                $values = [
                    3 => $r['new_0_39_m'], 4 => $r['new_0_39_f'], 5 => $r['new_40_m'], 6 => $r['new_40_f'],
                    7 => $r['old_0_39_m'], 8 => $r['old_0_39_f'], 9 => $r['old_40_m'], 10 => $r['old_40_f']
                ];
                
                foreach ($values as $colIdx => $val) {
                    if ($colIdx < $cells->length) {
                        $cell = $cells->item($colIdx);
                        // Find the <w:t> element or create one
                        $t = $cell->getElementsByTagName('t')->item(0);
                        if ($t) {
                            $t->nodeValue = $val;
                        } else {
                            // Find the <w:p>
                            $p = $cell->getElementsByTagName('p')->item(0);
                            if ($p) {
                                $rElem = $dom->createElement('w:r');
                                $tElem = $dom->createElement('w:t', $val);
                                $rElem->appendChild($tElem);
                                $p->appendChild($rElem);
                            }
                        }
                    }
                }
                $rowIndex++;
            }
        }
        
        $zip->addFromString('word/document.xml', $dom->saveXML());
        $zip->close();
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="Medisoft_NCD_HMIS_Chronic_Report_'.$month.'.docx"');
        header('Content-Length: ' . filesize($tempDocx));
        readfile($tempDocx);
        unlink($tempDocx);
        exit;
    } else {
        json_error('Failed to open template', 500);
    }
}, 'export-docx');
