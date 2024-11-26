<?php
// Load the database configuration file
include_once '../../link.php';;

if(isset($_POST['importSubmit'])){
    
    // Allowed mime types
    $csvMimes = array('text/x-comma-separated-values', 'text/comma-separated-values', 'application/octet-stream', 'application/vnd.ms-excel', 'application/x-csv', 'text/x-csv', 'text/csv', 'application/csv', 'application/excel', 'application/vnd.msexcel', 'text/plain');
    
    // Validate whether selected file is a CSV file
    if(!empty($_FILES['file']['name']) && in_array($_FILES['file']['type'], $csvMimes)){
        
        // If the file is uploaded
        if(is_uploaded_file($_FILES['file']['tmp_name'])){
            
            // Open uploaded CSV file with read-only mode
            $csvFile = fopen($_FILES['file']['tmp_name'], 'r');
            
            // Skip the first line
            fgetcsv($csvFile);
            
            // Parse data from CSV file line by line
            while(($line = fgetcsv($csvFile)) !== FALSE){
                // Get row data
                $id   = $line[0];
                $english  = $line[1];
                $french  = $line[2];                

                $english = str_replace("'", "\'", $english);
                $french = str_replace("'", "\'", $french);
                
                // Check whether diag already exists in the database with the same name
                $prevQuery = "SELECT id FROM diags WHERE english = '".$line[1]."'";
                $prevResult = $link->query($prevQuery);
                
                if($prevResult->num_rows > 0){
                    // Update diag data in the database
                    $link->query("UPDATE diags SET english = '".$english."', french = '".$french."' WHERE id = '".$id."'");
                }else{
                    // Insert diag data in the database
                    $link->query("INSERT INTO diags (english, french) VALUES ('".$english."','".$french."')");
                }
            }
            
            // Close opened CSV file
            fclose($csvFile);
            
            $qstring = '?status=succ';
        }else{
            $qstring = '?status=err';
        }
    }else{
        $qstring = '?status=invalid_file';
    }
}

// Redirect to the listing page
header("Location: view_csv.php".$qstring);