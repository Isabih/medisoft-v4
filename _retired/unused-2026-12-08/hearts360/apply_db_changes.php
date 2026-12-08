<?php
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__));
$files = [];
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php' && $file->getFilename() !== 'apply_db_changes.php' && $file->getFilename() !== 'link.php' && strpos($file->getPathname(), '\\vendor\\') === false) {
        $files[] = $file->getPathname();
    }
}

$count = 0;
foreach ($files as $file) {
    $content = file_get_contents($file);
    $original = $content;

    $tokens = token_get_all($content);
    $newContent = '';
    
    foreach ($tokens as $token) {
        if (is_array($token)) {
            if ($token[0] === T_CONSTANT_ENCAPSED_STRING) {
                $str = $token[1];
                if (stripos($str, 'zaza_445') !== false) {
                    if ($str[0] === "'") {
                        $str = str_ireplace('zaza_445.', "' . DB_NAME . '.", $str);
                        $str = str_ireplace('zaza_445', "' . DB_NAME . '", $str);
                        $str = str_replace("'' . ", "", $str);
                        $str = str_replace(" . ''", "", $str);
                    } 
                    elseif ($str[0] === '"') {
                        $str = str_ireplace('zaza_445.', '" . DB_NAME . ".', $str);
                        $str = str_ireplace('zaza_445', '" . DB_NAME . "', $str);
                        $str = str_replace('"" . ', '', $str);
                        $str = str_replace(' . ""', '', $str);
                    }
                }
                $newContent .= $str;
            } elseif ($token[0] === T_ENCAPSED_AND_WHITESPACE) {
                $str = $token[1];
                if (stripos($str, 'zaza_445') !== false) {
                    // This is INSIDE a double-quoted string (because variables are used).
                    // We must close the string, append DB_NAME, and reopen it.
                    // Wait! T_ENCAPSED_AND_WHITESPACE doesn't have quotes around it in the token!
                    // Example: `SELECT * FROM zaza_445.acts `
                    // It should become: `SELECT * FROM {DB_NAME}.acts `
                    // Wait, `{DB_NAME}` doesn't work for constants in PHP!
                    // In PHP double quotes, we CANNOT evaluate constants like `"{DB_NAME}"`.
                    // We must concatenate. So we close the string: `" . DB_NAME . "`
                    $str = str_ireplace('zaza_445.', '" . DB_NAME . ". "', $str);
                    $str = str_ireplace('zaza_445', '" . DB_NAME . "', $str);
                    // But wait, if we do `"` inside `T_ENCAPSED_AND_WHITESPACE`, we are closing the parent double quote!
                    // Example:
                    // `$q = "SELECT ... zaza_445.acts $var";`
                    // The tokens are:
                    // `"`
                    // `SELECT ... zaza_445.acts `
                    // `$var`
                    // `"`
                    // If we change the second token to `SELECT ... " . DB_NAME . ". "`, then the assembled string is:
                    // `"SELECT ... " . DB_NAME . ". "$var"`
                    // This is perfectly valid PHP!
                    $str = str_ireplace('zaza_445.', '" . DB_NAME . " . "', $str);
                    $str = str_ireplace('zaza_445', '" . DB_NAME . "', $str);
                }
                $newContent .= $str;
            } else {
                $newContent .= $token[1];
            }
        } else {
            $newContent .= $token;
        }
    }
    
    // Clean up empty concatenations from the hacky replacement above
    $newContent = str_replace('"" . ', '', $newContent);
    $newContent = str_replace(' . ""', '', $newContent);
    $newContent = str_replace('. ""', '.', $newContent); // edge case fixing

    if ($newContent !== $original) {
        file_put_contents($file, $newContent);
        $count++;
    }
}
echo "Total files updated for T_ENCAPSED_AND_WHITESPACE: $count\n";
