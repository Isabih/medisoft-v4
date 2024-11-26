
<?php 
  
// Copying gfg.txt to geeksforgeeks.txt 
$srcfile = '../../scrape_login/.env_rssb_test1'; 
$destfile = '../../scrape_login/.env_rssb_test'; 
  
if (copy($srcfile, $destfile)) { 
    echo "File has been copied!"; 
} 
else { 
    echo "File cannot be copied! \n"; 
} 
  
?> 