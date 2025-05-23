<?php

/**
 * plaintes.php
 * — Fetch / insert / delete “plaintes” for indicator_id=9, today’s date,
 *   with prefix search and focus-triggered suggestions via Tom Select.
 */
include('../link.php');

// 1) Context from GET or POST
$code    = $_REQUEST['client_id'] ?? null;
$service = $_REQUEST['service']   ?? null;
$ind_id  = 9; // fixed for plaintes

// 2) Force today’s date
$date_sql = date('Y-m-d');

// 3) AJAX: fetch up to 10 comments (prefix match if q given; else all)
if (isset($_GET['mode']) && $_GET['mode'] === 'fetch') {
  header('Content-Type: application/json');
  $q_raw = $_GET['q'] ?? '';
  $like  = mysqli_real_escape_string($link, $q_raw) . '%';

  $sql = "
      SELECT DISTINCT comment
        FROM evaluations_old
       WHERE client_id    = ?
         AND date         = ?
         AND indicator_id = ?
         AND service      = ?
         AND comment LIKE ?
       ORDER BY comment ASC
       LIMIT 10
    ";
  $stmt = mysqli_prepare($link, $sql);
  mysqli_stmt_bind_param($stmt, "ssiss", $code, $date_sql, $ind_id, $service, $like);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);

  $out = [];
  while ($row = mysqli_fetch_assoc($res)) {
    $out[] = ['comment' => $row['comment']];
  }
  echo json_encode($out);
  exit;
}

// 4) AJAX: insert or delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mode'])) {
  header('Content-Type: application/json');
  $comment = trim($_POST['comment'] ?? '');
  $mode    = $_POST['mode'];
  if ($comment === '') {
    echo json_encode(['status' => 'error', 'message' => 'Empty comment']);
    exit;
  }

  if ($mode === 'insert') {
    $sql = "
          INSERT INTO evaluations_old
            (client_id, date, indicator_id, service, comment)
          VALUES (?, ?, ?, ?, ?)
        ";
  } else { // delete
    $sql = "
          DELETE FROM evaluations_old
           WHERE client_id    = ?
             AND date         = ?
             AND indicator_id = ?
             AND service      = ?
             AND comment      = ?
        ";
  }

  $stmt = mysqli_prepare($link, $sql);
  mysqli_stmt_bind_param($stmt, "ssiss", $code, $date_sql, $ind_id, $service, $comment);
  $ok = mysqli_stmt_execute($stmt);

  echo json_encode([
    'status'  => $ok ? 'success' : 'error',
    'message' => $ok ? '' : mysqli_error($link)
  ]);
  exit;
}

// 5) Initial load: fetch all today’s comments (no limit)
$initial = [];
$sql0 = "
  SELECT DISTINCT comment
    FROM evaluations_old
   WHERE client_id    = ?
     AND date         = ?
     AND indicator_id = ?
     AND service      = ?
   ORDER BY comment ASC
";
$stmt0 = mysqli_prepare($link, $sql0);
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
  <title>Plaintes (Live Search)</title>
  <link
    href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css"
    rel="stylesheet" />
  <style>
    .complaints-container {
      margin: 10px auto;
      padding: 0px;
      margin-left: 6px;
      margin-right: 722px;
      max-width: 85%;
      border-radius: 5px;
      /* border: 1px solid #ADACACFF; */
      border: 1px silver solid;
      background-color: white;
    }
    .plaintes-select {
      width: 100%;
      border-radius: 5px;
      font-weight: bold;
      /* font-size:large; */
    }

    .form-label {
      display: block;
      margin-bottom: .5rem;
      font-weight: bold;
       font-size:large;
    }
   
  </style>
</head>

<body>
  <div class="complaints-container">
    <!-- <label class="form-label" for="plaintes-select">Plaintes</label> -->
     <select  id="plaintes-select" class="plaintes-select" placeholder="Tapez ou sélectionnez…" style="font-size: large;"></select>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
  <script>
    (function() {
      // Shared params for every request
      const baseParams = {
        client_id: '<?= addslashes($code) ?>',
        service: '<?= addslashes($service) ?>'
      };

      // Send insert/delete via POST
      async function send(mode, comment) {
        const body = new URLSearchParams({
          mode,
          comment,
          ...baseParams
        });
        const res = await fetch('plaintes.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body
        });
        const json = await res.json();
        if (json.status !== 'success') {
          console.error('Error:', json.message);
        }
      }

      // Instantiate Tom Select
      const ts = new TomSelect('#plaintes-select', {
        plugins: ['remove_button'],
        create: true,
        maxItems: null,
        valueField: 'comment',
        labelField: 'comment',
        searchField: ['comment'],
        sortField: [{
          field: 'comment',
          direction: 'asc'
        }],
        preload: true,

        // Always fetch suggestions, even if query is empty
        load: function(query, callback) {
          const params = new URLSearchParams(baseParams);
          params.set('mode', 'fetch');
          if (query.length) params.set('q', query);
          fetch('plaintes.php?' + params.toString())
            .then(r => r.json())
            .then(data => callback(data))
            .catch(() => callback());
        },

        // Pre‐populate with today’s existing comments
        items: <?= json_encode($initial) ?>,

        onItemAdd: value => send('insert', value),
        onItemRemove: value => send('delete', value),

        // Trigger the dropdown (and a fetch) when focused
        onFocus: function() {
          this.load('');
        }
      });

    })();
  </script>
</body>

</html>