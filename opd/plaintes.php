<?php
/**
 * plaintes.php
 * Multi-select complaints input with live search, insert & delete
 */

include('../link.php');  // your DB connection

// —————————————————————————————————————————————————————————————
// 1) Context: client, date, service, indicator
$code     = isset($_GET['code'])    ? $_GET['code']    : ($_POST['code']    ?? null);
$date_raw = isset($_GET['date'])    ? $_GET['date']    : ($_POST['date']    ?? null);
$service  = isset($_GET['service']) ? $_GET['service'] : ($_POST['service'] ?? null);
$ind_id   = isset($_GET['ind_id'])  ? (int)$_GET['ind_id']  : 9;

// normalize date
$date_sql = date('Y-m-d', strtotime($date_raw));

// —————————————————————————————————————————————————————————————
// 2) AJAX: fetch suggestions
if (isset($_GET['mode']) && $_GET['mode'] === 'fetch') {
    header('Content-Type: application/json');
    $q = "%". mysqli_real_escape_string($link, $_GET['q'] ?? '') ."%";

    $stmt = mysqli_prepare($link,
        "SELECT DISTINCT comment
           FROM evaluations_old
          WHERE client_id = ?
            AND date      = ?
            AND indicator_id = ?
            AND service   = ?
            AND comment   LIKE ?
          LIMIT 10"
    );
    mysqli_stmt_bind_param($stmt, "ssiss", $code, $date_sql, $ind_id, $service, $q);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $out = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $out[] = ['comment' => $row['comment']];
    }
    echo json_encode($out);
    exit;
}

// 3) AJAX: insert or delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mode'])) {
    header('Content-Type: application/json');
    $comment = $_POST['comment'] ?? '';
    $mode    = $_POST['mode'];

    if ($mode === 'insert') {
        $stmt = mysqli_prepare($link,
            "INSERT INTO evaluations_old 
               (client_id, date, indicator_id, service, comment)
             VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "ssiss", $code, $date_sql, $ind_id, $service, $comment);
        $ok = mysqli_stmt_execute($stmt);

    } elseif ($mode === 'delete') {
        $stmt = mysqli_prepare($link,
            "DELETE
               FROM evaluations_old
              WHERE client_id    = ?
                AND date         = ?
                AND indicator_id = ?
                AND service      = ?
                AND comment      = ?"
        );
        mysqli_stmt_bind_param($stmt, "ssiss", $code, $date_sql, $ind_id, $service, $comment);
        $ok = mysqli_stmt_execute($stmt);

    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid mode']);
        exit;
    }

    if ($ok) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($link)]);
    }
    exit;
}

// 4) On initial page load: fetch existing comments
$initial = [];
$stmt0 = mysqli_prepare($link,
    "SELECT comment
       FROM evaluations_old
      WHERE client_id    = ?
        AND date         = ?
        AND indicator_id = ?
        AND service      = ?"
);
mysqli_stmt_bind_param($stmt0, "ssii", $code, $date_sql, $ind_id, $service);
mysqli_stmt_execute($stmt0);
$res0 = mysqli_stmt_get_result($stmt0);
while ($r = mysqli_fetch_assoc($res0)) {
    $initial[] = $r['comment'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Complaints Input</title>
  <!-- Tom Select CSS -->
  <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
  <style>
    .complaints-container { margin: 1rem auto; max-width: 85%; }
    .form-label { display: block; margin-bottom: 0.5rem; font-weight: bold; }
  </style>
</head>
<body>
  <div class="complaints-container">
    <label class="form-label" for="complaints-select">Plaintes</label>
    <select id="complaints-select" multiple placeholder="Type or select plaintes"></select>
  </div>

  <!-- Tom Select JS -->
  <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
  <script>
  (function(){
    const endpoint = new URL(window.location.href);

    /**
     * Send insert/delete requests
     */
    async function sendComplaint(mode, comment) {
      try {
        const resp = await fetch('plaintes.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/x-www-form-urlencoded'},
          body: new URLSearchParams({
            mode, 
            comment,
            code:   endpoint.searchParams.get('code'),
            date:   endpoint.searchParams.get('date'),
            service:endpoint.searchParams.get('service'),
            ind_id: endpoint.searchParams.get('ind_id')
          })
        });
        const json = await resp.json();
        if (json.status !== 'success') {
          console.error('Server error:', json.message);
        }
      } catch(err) {
        console.error('Network error:', err);
      }
    }

    // Initialize Tom Select
    new TomSelect('#complaints-select', {
      plugins: ['remove_button'],
      create: true,
      maxItems: null,
      valueField: 'comment',
      labelField: 'comment',
      searchField: ['comment'],
      preload: true,

      load: function(query, callback) {
        if (!query.length) return callback();
        endpoint.searchParams.set('mode', 'fetch');
        endpoint.searchParams.set('q', query);
        fetch(endpoint)
          .then(r => r.json())
          .then(data => callback(data))
          .catch(() => callback());
      },

      items: <?= json_encode($initial) ?>,

      onItemAdd:    (value) => sendComplaint('insert', value),
      onItemRemove: (value) => sendComplaint('delete', value)
    });
  })();
  </script>
</body>
</html>
