<?php
/**
 * plaintes-red.php
 *
 * Multi-select “plaintes” for the red zone:
 * – Live-search (prefix match) in evaluations_red
 * – Insert & delete via AJAX
 * – Initial load of today’s comments for this client/page/pcmid
 * – Uses Tom Select for a polished tag-input UI
 */

include('../link.php');  // adjust as needed to your DB connection

// 1) Context parameters
$client_id = $_REQUEST['client_id'] ?? null;
$page      = isset($_REQUEST['page'])  ? (int)$_REQUEST['page']  : null;
$pcmid     = isset($_REQUEST['pcmid']) ? (int)$_REQUEST['pcmid'] : null;

// 2) Use today's date (Y-m-d)
$date_sql = date('Y-m-d');

// ------------------------------------------------------------
// 3) AJAX: fetch up to 10 comments (prefix match if `q` given; else all)
if (isset($_GET['mode']) && $_GET['mode'] === 'fetch') {
    header('Content-Type: application/json');
    $q_raw = $_GET['q'] ?? '';
    $like  = mysqli_real_escape_string($link, $q_raw) . '%';

    $sql = "
        SELECT DISTINCT comment
          FROM evaluations_red
         WHERE client_id = ?
           AND date      = ?
           AND page      = ?
           AND pcmid     = ?
           AND comment LIKE ?
         ORDER BY comment ASC
         LIMIT 10
    ";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "ssiii", $client_id, $date_sql, $page, $pcmid, $like);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $out = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $out[] = ['comment' => $row['comment']];
    }
    echo json_encode($out);
    exit;
}

// 4) AJAX: insert or delete a comment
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
            INSERT INTO evaluations_red
                (client_id, date, page, pcmid, comment)
            VALUES
                (?, ?, ?, ?, ?)
        ";
    } else { // delete
        $sql = "
            DELETE FROM evaluations_red
             WHERE client_id = ?
               AND date      = ?
               AND page      = ?
               AND pcmid     = ?
               AND comment   = ?
        ";
    }

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "ssiss", $client_id, $date_sql, $page, $pcmid, $comment);
    $ok = mysqli_stmt_execute($stmt);

    echo json_encode([
        'status'  => $ok ? 'success' : 'error',
        'message' => $ok ? '' : mysqli_error($link)
    ]);
    exit;
}

// 5) Initial load: fetch all today’s comments for this client/page/pcmid
$initial = [];
$sql0 = "
    SELECT DISTINCT comment
      FROM evaluations_red
     WHERE client_id = ?
       AND date      = ?
       AND page      = ?
       AND pcmid     = ?
     ORDER BY comment ASC
";
$stmt0 = mysqli_prepare($link, $sql0);
mysqli_stmt_bind_param($stmt0, "ssii", $client_id, $date_sql, $page, $pcmid);
mysqli_stmt_execute($stmt0);
$res0 = mysqli_stmt_get_result($stmt0);
while ($row = mysqli_fetch_assoc($res0)) {
    $initial[] = $row['comment'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Plaintes – Red Zone</title>
  <link
    href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css"
    rel="stylesheet"
  />
  <style>
    body { font-family: sans-serif; }
    .input-container {
      margin: 1.5rem auto;
      max-width: 85%;
    }
    label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 600;
    }
  </style>
</head>
<body>
  <div class="input-container">
    <label for="plaintes-red">Plaintes (Rouge)</label>
    <select
      id="plaintes-red"
      multiple
      placeholder="Tapez ou sélectionnez des plaintes…"
    ></select>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
  <script>
  (function() {
    // Shared parameters
    const params = {
      client_id: '<?= addslashes($client_id) ?>',
      page:      '<?= addslashes($page) ?>',
      pcmid:     '<?= addslashes($pcmid) ?>'
    };

    // Helper to insert/delete comment
    async function updateComment(mode, comment) {
      const body = new URLSearchParams({ mode, comment, ...params });
      try {
        const resp = await fetch('plaintes-red.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body
        });
        const result = await resp.json();
        if (result.status !== 'success') {
          console.error('Error:', result.message);
        }
      } catch (err) {
        console.error('Network error:', err);
      }
    }

    // Initialize Tom Select
    new TomSelect('#plaintes-red', {
      plugins: ['remove_button'],
      create: true,
      maxItems: null,
      valueField: 'comment',
      labelField: 'comment',
      searchField: ['comment'],
      sortField: [{ field: 'comment', direction: 'asc' }],
      preload: true,

      // Fetch suggestions on focus & as you type
      load: function(query, callback) {
        const fetchParams = new URLSearchParams(params);
        fetchParams.set('mode', 'fetch');
        if (query.length) {
          fetchParams.set('q', query);
        }
        fetch('plaintes-red.php?' + fetchParams)
          .then(r => r.json())
          .then(data => callback(data))
          .catch(() => callback());
      },

      // Pre-populate with existing comments
      items: <?= json_encode($initial) ?>,

      onItemAdd:    value => updateComment('insert', value),
      onItemRemove: value => updateComment('delete', value),

      // Trigger suggestions when focused
      onFocus: function() {
        this.load('');
      }
    });
  })();
  </script>
</body>
</html>
