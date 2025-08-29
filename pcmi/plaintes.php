<?php
include(__DIR__ . '/../link.php');

$code = $_REQUEST['client_id'] ?? null;
$service = $_REQUEST['service'] ?? null;
$ind_id = 215;
$date_sql = date('Y-m-d');
$uid = $_SESSION['user_id'] ?? null;

// 1. Fetch autocomplete suggestions from plaintes table only
if (isset($_GET['mode']) && $_GET['mode'] === 'fetch') {
  header('Content-Type: application/json');
  $q_raw = $_GET['q'] ?? '';
  $like = '%' . strtolower(mysqli_real_escape_string($link, $q_raw)) . '%';

  $sql = "SELECT DISTINCT plainte 
            FROM plaintes 
            WHERE LOWER(plainte) LIKE ? 
            ORDER BY plainte ASC 
            LIMIT 10";
  $stmt = mysqli_prepare($link, $sql);
  mysqli_stmt_bind_param($stmt, "s", $like);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);

  $out = [];
  while ($row = mysqli_fetch_assoc($res)) {
    $out[] = ['comment' => $row['plainte']];
  }
  echo json_encode($out);
  exit;
}

// 2. Insert or delete plaintes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mode'])) {
  header('Content-Type: application/json');
  $comment = trim($_POST['comment'] ?? '');
  $mode = $_POST['mode'];

  if ($comment === '') {
    echo json_encode(['status' => 'error', 'message' => 'Empty comment']);
    exit;
  }

  if ($mode === 'insert') {
    $stmt = mysqli_prepare($link, "SELECT id FROM plaintes WHERE plainte = ?");
    mysqli_stmt_bind_param($stmt, "s", $comment);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
      $plainte_id = $row['id'];
    } else {
      $stmt = mysqli_prepare($link, "INSERT INTO plaintes (plainte) VALUES (?)");
      mysqli_stmt_bind_param($stmt, "s", $comment);
      mysqli_stmt_execute($stmt);
      $plainte_id = mysqli_insert_id($link);
    }

    $stmt = mysqli_prepare($link, "INSERT IGNORE INTO evaluations (client_id, date, pcmid, value, user_id) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssiii", $code, $date_sql, $ind_id, $plainte_id, $uid);
    $ok = mysqli_stmt_execute($stmt);

    echo json_encode([
      'status' => $ok ? 'success' : 'error',
      'message' => $ok ? '' : mysqli_error($link)
    ]);
    exit;
  } elseif ($mode === 'delete') {
    $stmt = mysqli_prepare($link, "SELECT id FROM plaintes WHERE plainte = ?");
    mysqli_stmt_bind_param($stmt, "s", $comment);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    $plainte_id = $row['id'] ?? null;

    if ($plainte_id !== null) {
      $stmt = mysqli_prepare($link, "DELETE FROM evaluations WHERE client_id = ? AND date = ? AND pcmid = ? AND value = ?");
      mysqli_stmt_bind_param($stmt, "ssii", $code, $date_sql, $ind_id, $plainte_id);
      $ok = mysqli_stmt_execute($stmt);
    } else {
      $ok = false;
    }

    echo json_encode([
      'status' => $ok ? 'success' : 'error',
      'message' => $ok ? '' : 'Plainte not found'
    ]);
    exit;
  }
}

// 3. Initial load: get today's plaintes or fallback to last available date
$initial = [];

if (empty($initial)) {
  $sql = "SELECT DISTINCT p.plainte
            FROM evaluations evo
            LEFT JOIN plaintes p ON evo.value = p.id
            WHERE evo.client_id = ? AND evo.pcmid = ? AND evo.date = ?
            ORDER BY p.plainte ASC";
  
  $stmt = mysqli_prepare($link, $sql);
  if (!$stmt) {
    die("Prepare failed: " . mysqli_error($link));
  }

  // Update type string to match parameters
  if (!mysqli_stmt_bind_param($stmt, "sis", $code, $ind_id, $date_sql)) {
    die("Bind failed: " . mysqli_stmt_error($stmt));
  }

  if (!mysqli_stmt_execute($stmt)) {
    die("Execute failed: " . mysqli_stmt_error($stmt));
  }

  $res = mysqli_stmt_get_result($stmt);
  if (mysqli_num_rows($res) === 0) {
    // echo "No plaintes found.";
  }

  while ($row = mysqli_fetch_assoc($res)) {
    $initial[] = $row['plainte'];
  }
}


// Fallback if no plaintes today
if (empty($initial)) {
  $sql = "SELECT DISTINCT p.plainte
            FROM evaluations evo
            LEFT JOIN plaintes p ON evo.value = p.id
            WHERE evo.client_id = ? AND evo.pcmid = ?
            AND evo.date = ?

            ORDER BY p.plainte ASC";

            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param($stmt, "sis", $code, $date_sql, $ind_id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($res)) {
              $initial[] = $row['plainte'];
            }
}
function getInitialPlaintes(mysqli $link,  $code,  $date_sql,  $ind_id): array
{
  $initial = [];

  $sql = "SELECT DISTINCT p.plainte
            FROM evaluations_old evo
            LEFT JOIN plaintes p ON evo.value = p.id
            WHERE evo.client_id = ? AND evo.date = ? AND evo.indicator_id = ?
            ORDER BY p.plainte ASC";

  $stmt = mysqli_prepare($link, $sql);
  if ($stmt === false) {
    // Handle preparation error
    error_log("MySQLi prepare failed: " . mysqli_error($link));
    return $initial;
  }

  mysqli_stmt_bind_param($stmt, "ssi", $code, $date_sql, $ind_id);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);

  while ($row = mysqli_fetch_assoc($res)) {
    $initial[] = $row['plainte'];
  }

  mysqli_stmt_close($stmt);

  return $initial;
}

// Attempt to fetch plaintes for today
$initial = getInitialPlaintes($link, $code, $date_sql, $ind_id);

// Fallback if no plaintes for today
if (empty($initial)) {
  $sql = "SELECT DISTINCT p.plainte
            FROM evaluations evo
            LEFT JOIN plaintes p ON evo.value = p.id
            WHERE evo.client_id = ? AND evo.pcmid = ?
            AND evo.date = (
                SELECT MAX(date)
                FROM evaluations
                WHERE client_id = ? AND pcmid = ?
            )
            ORDER BY p.plainte ASC";

  $stmt = mysqli_prepare($link, $sql);
  mysqli_stmt_bind_param($stmt, "sisi", $code, $ind_id, $code, $ind_id);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);

  while ($row = mysqli_fetch_assoc($res)) {
    $initial[] = $row['plainte'];
  }
}

?>




<!-- HTML Section -->
<div class="col-md-7 p-3 rounded">
  <select id="plaintes-select" class="border border-dark rounded" placeholder="Tapez ou sélectionnez…">
    <?php if (!empty($initial)): ?>
      <?php foreach ($initial as $item): ?>
        <option value="<?= htmlspecialchars($item) ?>"><?= htmlspecialchars($item) ?></option>
      <?php endforeach; ?>
    <?php else: ?>
      <option disabled>Aucune plainte trouvée</option>
    <?php endif; ?>
  </select>
</div>



<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
<script>
  (function () {
    const baseParams = {
      client_id: '<?= addslashes($code) ?>',
      service: '<?= addslashes($service) ?>'
    };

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
      load: function (query, callback) {
        const params = new URLSearchParams(baseParams);
        params.set('mode', 'fetch');
        if (query.length) params.set('q', query);
        fetch('plaintes.php?' + params.toString())
          .then(r => r.json())
          .then(data => callback(data))
          .catch(() => callback());
      },
      items: <?= json_encode($initial) ?>,
      onItemAdd: value => send('insert', value),
      onItemRemove: value => send('delete', value),
      onFocus: function () {
        this.load('');
      }
    });
  })();
</script>