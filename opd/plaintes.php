<?php
// plaintes.php

// 1) include your DB connection
include('../link.php');

// 2) grab context (adjust if you’re passing these as GET or POST instead)
$service    = $_GET['service'] ?? $service;
$code       = $_GET['code']    ?? $code;
$date_raw   = $_GET['date']    ?? $date;
$ind_id     = $_GET['ind_id']  ?? 9;           // your indicator_id
// normalize date
$date_sql   = date('Y-m-d', strtotime($date_raw));

// —————————————————————————————————————————————————————————————
// Handle AJAX “fetch” for live‐search suggestions
if (isset($_GET['mode']) && $_GET['mode'] === 'fetch') {
    $q = mysqli_real_escape_string($link, $_GET['q'] ?? '');
    $sql = "
      SELECT DISTINCT comment 
      FROM evaluations_old 
      WHERE client_id='$code'
        AND date='$date_sql'
        AND indicator_id=$ind_id
        AND service=$service
        AND comment LIKE '%$q%' 
      LIMIT 10
    ";
    $res = mysqli_query($link, $sql);
    $out = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $out[] = ['comment' => $row['comment']];
    }
    header('Content-Type: application/json');
    echo json_encode($out);
    exit;
}

// Handle AJAX “insert” / “delete”
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mode'])) {
    $comment = mysqli_real_escape_string($link, $_POST['comment']);
    if ($_POST['mode'] === 'insert') {
        $sql = "
          INSERT INTO evaluations_old
            (client_id, date, indicator_id, service, comment)
          VALUES
            ('$code','$date_sql',$ind_id,$service,'$comment')
        ";
        mysqli_query($link, $sql);
    } elseif ($_POST['mode'] === 'delete') {
        $sql = "
          DELETE FROM evaluations_old
          WHERE client_id='$code'
            AND date='$date_sql'
            AND indicator_id=$ind_id
            AND service=$service
            AND comment='$comment'
        ";
        mysqli_query($link, $sql);
    }
    // no output needed
    exit;
}

// 3) Fetch existing tags to pre-populate
$initial = [];
$sql0 = "
  SELECT comment
  FROM evaluations_old 
  WHERE client_id='$code'
    AND date='$date_sql'
    AND indicator_id=$ind_id
    AND service=$service
";
$res0 = mysqli_query($link, $sql0);
while ($r = mysqli_fetch_assoc($res0)) {
    $initial[] = $r['comment'];
}
?>
<!DOCTYPE html>
<html>
<head>
  <!-- Tom Select CSS (CDN) -->
  <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
</head>
<body>
  <div class="m-2" style="width:85% !important;">
    <select id="plaintes-select" multiple placeholder="Type to search existing complaints…"></select>
  </div>

  <!-- Tom Select JS (CDN) -->
  <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      new TomSelect('#plaintes-select', {
        plugins: ['remove_button'],
        maxItems: null,
        valueField: 'comment',
        labelField: 'comment',
        searchField: ['comment'],
        preload: true,

        // live-search: call same file with mode=fetch
        load: function(query, callback) {
          if (!query.length) return callback();
          fetch(`plaintes.php?mode=fetch
                  &code=<?= urlencode($code) ?>
                  &date=<?= urlencode($date_sql) ?>
                  &service=<?= $service ?>
                  &ind_id=<?= $ind_id ?>
                  &q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(json => callback(json))
            .catch(() => callback());
        },

        // pre-populate existing comments
        items: <?= json_encode($initial) ?>,

        // on add → AJAX insert
        onItemAdd: function(value) {
          fetch('plaintes.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: new URLSearchParams({
              mode: 'insert',
              comment: value
            })
          });
        },

        // on remove → AJAX delete
        onItemRemove: function(value) {
          fetch('plaintes.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: new URLSearchParams({
              mode: 'delete',
              comment: value
            })
          });
        }
      });
    });
  </script>
</body>
</html>
