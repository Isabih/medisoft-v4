<?php
/* =============================================================================
   db/comment-audit.php - read-only, local-only.

   Catches the failure that put a page of explanatory prose on the FP
   consultation screen on 2026-09-13: a long banner comment in index.html that
   quoted a comment closing marker as an example, ended itself at that quote,
   and printed the rest of its own text to the nurse.

   Checks every HTML comment in index.html for:
     1. a banner whose "==== " terminator line is NOT the comment's real end
        (i.e. the comment closed early somewhere inside it);
     2. real tags left inside comment text - if a comment ever does break, an
        angle-bracket tag in it becomes live markup, not visible text;
     3. an unclosed comment, which swallows the rest of the document.

   Run: http://localhost/hie/medisoft/fp/db/comment-audit.php
   ============================================================================= */

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Local only.');
}

header('Content-Type: text/plain; charset=utf-8');

$files = [
    'index.html' => __DIR__ . '/../index.html',
];

$fail = 0; $warn = 0; $ok = 0;
$TAGS = ['<div', '<span', '<template', '</template', '<svg', '<table', '<tbody',
         '<section', '<button', '<input', '<select', '<label', '<script'];

foreach ($files as $label => $path) {
    echo "=== $label ===\n";
    if (!is_file($path)) { echo "FAIL  file not found\n"; $fail++; continue; }
    $s = file_get_contents($path);

    $i = 0;
    while (($a = strpos($s, '<!--', $i)) !== false) {
        $b = strpos($s, '-->', $a + 4);
        $line = substr_count(substr($s, 0, $a), "\n") + 1;

        if ($b === false) {
            echo "FAIL  line $line: comment is never closed - it swallows the rest of the file\n";
            $fail++;
            break;
        }

        $body = substr($s, $a + 4, $b - $a - 4);
        $i = $b + 3;

        /* 1. a banner that was meant to run to a "====" terminator */
        if (strpos($body, '=========') === 0 || substr($body, 0, 12) === ' ==========') {
            $tail = substr($s, $b + 3, 4000);
            if (preg_match('/^[^<]*={10,}\s*-->/', $tail)) {
                $endLine = substr_count(substr($s, 0, $b), "\n") + 1;
                echo "FAIL  line $line: banner comment ends early (at line $endLine); its "
                   . "'====' terminator is still ahead, so everything between them "
                   . "renders on the page\n";
                $fail++;
                continue;
            }
        }

        /* 2. real tags parked inside comment text */
        $found = [];
        foreach ($TAGS as $t) {
            if (stripos($body, $t) !== false) $found[] = $t . '...>';
        }
        if ($found) {
            echo "WARN  line $line: comment contains markup (" . implode(', ', $found)
               . ") - harmless while the comment is intact, but it becomes live markup "
               . "the moment the comment breaks. Describe tags in words instead.\n";
            $warn++;
            continue;
        }

        $ok++;
    }
}

echo "\n";
echo "comments checked: " . ($ok + $warn + $fail) . "\n";
echo "clean: $ok | warn: $warn | fail: $fail\n";
echo $fail ? "\nRESULT: BROKEN - a comment is leaking onto the page.\n"
           : "\nRESULT: OK\n";
