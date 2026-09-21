<?php
/**
 * RED HTML register lives in reportz/ (red_script.php, periode.php, export_red.php, cache).
 * register-pdf/ holds TCPDF generators (red-pdf.php / red-pdf2.php).
 * This file was a broken copy that included missing local scripts — restore by redirecting.
 */
header('Location: ../reportz/red.php', true, 302);
exit;
