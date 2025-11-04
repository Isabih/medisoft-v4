<?php
session_start();
include(__DIR__ . '/../link.php');

// Inputs
$code = $_REQUEST['client_id'] ?? null;
$service = $_REQUEST['service'] ?? null;
$uid = $_SESSION['user_id'] ?? null;

$ind_id = 9;
$date_sql = date('Y-m-d');

// // Guard: require essential params + session user
// if ($code === null || $service === null || $uid === null) {
//   http_response_code(400);
//   echo "Missing parameters or session expired";
//   exit;
// }

// 1. Fetch autocomplete suggestions
if (isset($_GET['mode']) && $_GET['mode'] === 'fetch') {
  header('Content-Type: application/json');
  $q_raw = $_GET['q'] ?? '';
  $like = '%' . strtolower(mysqli_real_escape_string($link, $q_raw)) . '%';

  $sql = "SELECT DISTINCT plainte FROM plaintes WHERE LOWER(plainte) LIKE ? ORDER BY plainte ASC LIMIT 10";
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
  // echo $code . '---' . $service . '---' . $uid;
  header('Content-Type: application/json');
  $comment = trim($_POST['comment'] ?? '');
<<<<<<< HEAD
  $mode    = $_POST['mode'];
=======
  $mode = $_POST['mode'];
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
  if ($comment === '') {
    echo json_encode(['status' => 'error', 'message' => 'Empty comment']);
    exit;
  }

  if ($mode === 'insert') {
    // ensure plainte exists in plaintes table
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

    // insert into vital_sign
    $stmt = mysqli_prepare(
      $link,
      "INSERT IGNORE INTO vital_sign (patient_id, date, vital_id, service, value, user_id) VALUES (?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, "ssiiii", $code, $date_sql, $ind_id, $service, $plainte_id, $uid);
    $ok = mysqli_stmt_execute($stmt);

    echo json_encode(['status' => $ok ? 'success' : 'error', 'message' => $ok ? '' : mysqli_error($link)]);
    exit;
  }

  if ($mode === 'delete') {
    $stmt = mysqli_prepare($link, "SELECT id FROM plaintes WHERE plainte = ?");
    mysqli_stmt_bind_param($stmt, "s", $comment);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    $plainte_id = $row['id'] ?? null;

    if ($plainte_id !== null) {
      $stmt = mysqli_prepare(
        $link,
        "DELETE FROM vital_sign WHERE patient_id = ? AND date = ? AND vital_id = ? AND service = ? AND value = ?"
      );
      mysqli_stmt_bind_param($stmt, "ssiii", $code, $date_sql, $ind_id, $service, $plainte_id);
      $ok = mysqli_stmt_execute($stmt);
    } else {
      $ok = false;
    }

    echo json_encode(['status' => $ok ? 'success' : 'error', 'message' => $ok ? '' : 'Plainte not found']);
    exit;
  }
}

// 3. Initial load plaintes
function getInitialPlaintes(mysqli $link, $code, $date_sql, $ind_id): array
{
  $initial = [];
  $sql = "SELECT DISTINCT p.plainte FROM vital_sign vs LEFT JOIN plaintes p ON vs.value = p.id WHERE vs.patient_id = ? AND vs.date = ? AND vs.vital_id = ? ORDER BY p.plainte ASC";

  $stmt = mysqli_prepare($link, $sql);
  if ($stmt === false) {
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

$initial = getInitialPlaintes($link, $code, $date_sql, $ind_id);

// fallback: last available plaintes (ignoring date)
if (empty($initial)) {
  // Step 1: Try fetching plaintes from evaluations_old first
  $sql_eval = "
      SELECT DISTINCT p.plainte
      FROM evaluations_old e
      LEFT JOIN plaintes p ON e.value = p.id
      WHERE e.client_id = ? AND e.indicator_id = ?
      ORDER BY p.plainte ASC
      LIMIT 10
  ";

  $stmt_eval = mysqli_prepare($link, $sql_eval);
  mysqli_stmt_bind_param($stmt_eval, "ii", $code, $ind_id); // assuming $code = client_id
  mysqli_stmt_execute($stmt_eval);
  $res_eval = mysqli_stmt_get_result($stmt_eval);

  while ($row = mysqli_fetch_assoc($res_eval)) {
    if (!empty($row['plainte'])) {
      $initial[] = $row['plainte'];
    }
  }

  // Step 2: If nothing found in evaluations_old, try fetching from vital_sign
  if (empty($initial)) {
    $sql_vital = "
        SELECT DISTINCT p.plainte
        FROM vital_sign vs
        LEFT JOIN plaintes p ON vs.value = p.id
        WHERE vs.patient_id = ? AND vs.vital_id = ?
        ORDER BY p.plainte ASC
        LIMIT 10
    ";

    $stmt_vital = mysqli_prepare($link, $sql_vital);
    mysqli_stmt_bind_param($stmt_vital, "ii", $code, $ind_id);
    mysqli_stmt_execute($stmt_vital);
    $res_vital = mysqli_stmt_get_result($stmt_vital);

    while ($row = mysqli_fetch_assoc($res_vital)) {
      if (!empty($row['plainte'])) {
        $initial[] = $row['plainte'];
      }
    }
  }
}

?>

<!-- HTML -->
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
      service: '<?= addslashes($service) ?>',
      user_id: '<?= addslashes($uid) ?>'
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
