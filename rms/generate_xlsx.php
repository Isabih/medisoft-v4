<?php
/**
 * Generate Excel Test Report for RMS System - Direct XLSX Creation
 */

class SimpleExcelWriter {
    private $sheets = [];
    private $tmpDir;
    private $zipPath;
    
    public function __construct($outputPath) {
        $this->zipPath = $outputPath;
        $this->tmpDir = sys_get_temp_dir() . '/xlsx_' . uniqid();
        @mkdir($this->tmpDir, 0777, true);
    }
    
    public function addSheet($name, $data) {
        $this->sheets[] = [
            'name' => $name,
            'data' => $data
        ];
    }
    
    public function save() {
        if (empty($this->sheets)) {
            return false;
        }
        
        // Create directory structure
        @mkdir($this->tmpDir . '/_rels', 0777, true);
        @mkdir($this->tmpDir . '/xl', 0777, true);
        @mkdir($this->tmpDir . '/xl/_rels', 0777, true);
        @mkdir($this->tmpDir . '/xl/worksheets', 0777, true);
        @mkdir($this->tmpDir . '/docProps', 0777, true);
        
        // Create [Content_Types].xml
        $this->createContentTypes();
        
        // Create .rels
        file_put_contents($this->tmpDir . '/_rels/.rels', $this->getRelsXml());
        
        // Create styles.xml
        file_put_contents($this->tmpDir . '/xl/styles.xml', $this->getStylesXml());
        
        // Create worksheets
        foreach ($this->sheets as $idx => $sheet) {
            $sheetFile = $this->tmpDir . '/xl/worksheets/sheet' . ($idx + 1) . '.xml';
            file_put_contents($sheetFile, $this->createWorksheet($sheet['data']));
        }
        
        // Create workbook.xml
        file_put_contents($this->tmpDir . '/xl/workbook.xml', $this->getWorkbookXml());
        
        // Create workbook.xml.rels
        file_put_contents($this->tmpDir . '/xl/_rels/workbook.xml.rels', $this->getWorkbookRelsXml(count($this->sheets)));
        
        // Create core.xml
        file_put_contents($this->tmpDir . '/docProps/core.xml', $this->getCoreXml());
        
        // Create ZIP archive
        return $this->createZip();
    }
    
    private function createContentTypes() {
        $types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $types .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' . "\n";
        $types .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' . "\n";
        $types .= '<Default Extension="xml" ContentType="application/xml"/>' . "\n";
        $types .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' . "\n";
        $types .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . "\n";
        
        foreach ($this->sheets as $idx => $sheet) {
            $types .= '<Override PartName="/xl/worksheets/sheet' . ($idx + 1) . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' . "\n";
        }
        
        $types .= '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>' . "\n";
        $types .= '</Types>';
        
        file_put_contents($this->tmpDir . '/[Content_Types].xml', $types);
    }
    
    private function getRelsXml() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
               '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . "\n" .
               '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' . "\n" .
               '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>' . "\n" .
               '</Relationships>';
    }
    
    private function createWorksheet($data) {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
        $xml .= '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane yTopRow="1" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' . "\n";
        $xml .= '<sheetFormatPr baseColWidth="10"/>' . "\n";
        
        // Add column widths
        $xml .= '<cols>' . "\n";
        $xml .= '<col min="1" max="1" width="25" customWidth="1"/>' . "\n"; // Test Case
        $xml .= '<col min="2" max="2" width="50" customWidth="1"/>' . "\n"; // Expected Results
        $xml .= '<col min="3" max="3" width="50" customWidth="1"/>' . "\n"; // Actual Results
        $xml .= '<col min="4" max="4" width="15" customWidth="1"/>' . "\n"; // Status
        $xml .= '</cols>' . "\n";
        
        $xml .= '<sheetData>' . "\n";
        
        foreach ($data as $rowIdx => $row) {
            $xml .= '<row r="' . ($rowIdx + 1) . '" ht="' . ($rowIdx === 0 ? '30' : '40') . '" customHeight="1">' . "\n";
            
            foreach ($row as $colIdx => $cellValue) {
                $cellRef = $this->getCellRef($rowIdx + 1, $colIdx + 1);
                $styleId = $rowIdx === 0 ? '2' : '1'; // Header style vs normal style
                $xml .= '<c r="' . $cellRef . '" t="inlineStr" s="' . $styleId . '"><is><t>' . $this->escapeXml($cellValue) . '</t></is></c>' . "\n";
            }
            
            $xml .= '</row>' . "\n";
        }
        
        $xml .= '</sheetData>' . "\n";
        $xml .= '<pageMargins left="0.7" top="0.75" right="0.7" bottom="0.75" header="0.3" footer="0.3"/>' . "\n";
        $xml .= '</worksheet>';
        
        return $xml;
    }
    
    private function getCellRef($row, $col) {
        $letters = '';
        $col--;
        while ($col >= 0) {
            $letters = chr(65 + ($col % 26)) . $letters;
            $col = intdiv($col, 26) - 1;
        }
        return $letters . $row;
    }
    
    private function escapeXml($text) {
        return htmlspecialchars($text, ENT_XML1, 'UTF-8');
    }
    
    private function getStylesXml() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
               '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n" .
               '<numFmts count="0"/>' . "\n" .
               '<fonts count="2">' . "\n" .
               '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/></font>' . "\n" .
               '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font>' . "\n" .
               '</fonts>' . "\n" .
               '<fills count="2">' . "\n" .
               '<fill><patternFill patternType="none"/></fill>' . "\n" .
               '<fill><patternFill patternType="gray125"/></fill>' . "\n" .
               '</fills>' . "\n" .
               '<borders count="2">' . "\n" .
               '<border><left/><right/><top/><bottom/></border>' . "\n" .
               '<border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/></border>' . "\n" .
               '</borders>' . "\n" .
               '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' . "\n" .
               '<cellXfs count="3">' . "\n" .
               '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyBorder="0"/>' . "\n" .
               '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>' . "\n" .
               '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyFill="0" applyBorder="1"><patternFill patternType="solid"><fgColor rgb="FF0070C0"/><bgColor indexed="64"/></patternFill></xf>' . "\n" .
               '</cellXfs>' . "\n" .
               '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>' . "\n" .
               '</styleSheet>';
    }
    
    private function getWorkbookXml() {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' . "\n";
        $xml .= '<sheets>' . "\n";
        
        foreach ($this->sheets as $idx => $sheet) {
            $xml .= '<sheet name="' . $this->escapeXml($sheet['name']) . '" sheetId="' . ($idx + 1) . '" r:id="rId' . ($idx + 1) . '"/>' . "\n";
        }
        
        $xml .= '</sheets>' . "\n";
        $xml .= '</workbook>';
        
        return $xml;
    }
    
    private function getWorkbookRelsXml($sheetCount) {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . "\n";
        
        for ($i = 0; $i < $sheetCount; $i++) {
            $xml .= '<Relationship Id="rId' . ($i + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . ($i + 1) . '.xml"/>' . "\n";
        }
        
        $xml .= '<Relationship Id="rId' . ($sheetCount + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' . "\n";
        $xml .= '</Relationships>';
        
        return $xml;
    }
    
    private function getCoreXml() {
        $date = date('Y-m-d\TH:i:s\Z');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
               '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/officeDocument/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">' . "\n" .
               '<dc:creator>RMS Test System</dc:creator>' . "\n" .
               '<cp:lastModifiedBy>RMS Test System</cp:lastModifiedBy>' . "\n" .
               '<dcterms:created xsi:type="dcterms:W3CDTF">' . $date . '</dcterms:created>' . "\n" .
               '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $date . '</dcterms:modified>' . "\n" .
               '</cp:coreProperties>';
    }
    
    private function createZip() {
        if (!extension_loaded('zip')) {
            return false;
        }
        
        $zip = new ZipArchive();
        if ($zip->open($this->zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }
        
        $this->addDirToZip($zip, $this->tmpDir, '');
        $zip->close();
        
        $this->cleanup();
        return true;
    }
    
    private function addDirToZip(&$zip, $dir, $basePath) {
        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            
            $path = $dir . '/' . $file;
            $arcPath = $basePath . $file;
            
            if (is_dir($path)) {
                $this->addDirToZip($zip, $path, $arcPath . '/');
            } else {
                $zip->addFile($path, $arcPath);
            }
        }
    }
    
    private function cleanup() {
        $this->removeDir($this->tmpDir);
    }
    
    private function removeDir($dir) {
        if (is_dir($dir)) {
            $files = scandir($dir);
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..') {
                    $path = $dir . '/' . $file;
                    if (is_dir($path)) {
                        $this->removeDir($path);
                    } else {
                        unlink($path);
                    }
                }
            }
            rmdir($dir);
        }
    }
}

// Define test cases
$testCases = [
    ["Test Case", "Expected Results", "Actual Results", "Status (Pass/Fail)"],
    ["API Authentication", "Authenticate with valid username and password; Return JWT token on success; Return error on invalid credentials", "", ""],
    ["Fetch Product Master", "Retrieve complete product master list from API with valid token; Return product details including NPC codes and descriptions; Return 401 if no token provided", "", ""],
    ["Fetch Prices", "Fetch prices for specified products and programs; Return pricing data with applicable discounts; Validate facility ID and program parameters", "", ""],
    ["Load Prices from API", "Successfully load price data from external RMS API; Store prices in local database; Update timestamps for price records", "", ""],
    ["Create New Order", "Accept order with valid order number, facility ID, and order details; Validate all required fields; Store order in pending status", "", ""],
    ["Save Pending Products", "Save products pending approval to database; Mark products with pending status; Prevent duplicate product entries", "", ""],
    ["Get Pending Products", "Retrieve list of unapproved products; Filter by program; Return count of pending products by program", "", ""],
    ["Submit Order to API", "Send validated order to external RMS API with valid token; Return order confirmation number; Handle pending approval orders correctly", "", ""],
    ["Update Product Master", "Update product details in system; Maintain data integrity; Log update transactions", "", ""],
    ["Fetch Delivery Details", "Retrieve delivery information from API; Include delivery status and dates; Return delivery line items", "", ""],
    ["Delivery Confirmation", "Record delivery confirmation in system; Update order status to delivered; Validate received quantities; Update stock levels", "", ""],
    ["Update Stock", "Update inventory upon delivery receipt; Deduct pending stock; Maintain stock history; Validate stock calculations", "", ""],
    ["API Token Validation", "Validate token presence in Authorization header; Check token expiry; Reject requests with missing/invalid tokens", "", ""],
    ["Error Handling - Invalid Input", "Return 400 error for missing required fields; Return appropriate error messages; Validate data types", "", ""],
    ["Error Handling - API Connection", "Handle connection timeout errors gracefully; Return 500 error on server unavailability; Retry failed requests if applicable", "", ""],
    ["Search Products", "Search products by NPC code; Search by material description; Return filtered results matching search criteria", "", ""],
    ["Save Order Materials", "Save order line items/materials; Maintain product quantity and pricing; Link materials to parent order", "", ""],
    ["Dashboard Access", "Display authenticated user dashboard; Show order status; Display integration status and latest sync information", "", ""],
];

// Generate Excel file
$outputFile = __DIR__ . '/RMS_Test_Report.xlsx';
$writer = new SimpleExcelWriter($outputFile);
$writer->addSheet('RMS Test Report', $testCases);

if ($writer->save()) {
    echo "✓ Excel file created successfully: " . basename($outputFile) . "\n";
    echo "Location: " . $outputFile . "\n";
    echo "Test Cases: " . (count($testCases) - 1) . "\n";
} else {
    echo "✗ Failed to create Excel file\n";
    echo "ZIP extension may not be available\n";
    echo "CSV file can still be used: RMS_Test_Report.csv\n";
}
?>
