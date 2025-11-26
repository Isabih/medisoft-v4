<?php
session_start();

$client_id = $_GET["client_id"] ?? null;
$service   = $_GET["service"] ?? null;
$date      = $_GET["date"] ?? date('Y-m-d');
$user_id   = $_SESSION["user_id"] ?? null;

$API = "/hie/medisoft/app/api/plaintes/plaintes_api.php";

/* ---- Load initial saved items ---- */
$initial_url = $API . "?mode=initial&client_id={$client_id}&date={$date}";
$initial_json = file_get_contents($initial_url);
$initial = json_decode($initial_json, true);
if (!is_array($initial)) $initial = [];
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">

<div class="col-md-7 p-3 rounded">
  <select id="plaintes-select" multiple placeholder="Add complaint...">
    <?php foreach ($initial as $item): ?>
      <option selected value="<?= htmlspecialchars($item) ?>"><?= htmlspecialchars($item) ?></option>
    <?php endforeach; ?>
  </select>
</div>

<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>

<script>
(function() {

  const API = "<?= $API ?>";
  const base = {
    client_id: "<?= $client_id ?>",
    service: "<?= $service ?>",
    user_id: "<?= $user_id ?>",
    date: "<?= $date ?>"
  };

  async function send(mode, comment) {
    const body = new URLSearchParams({...base, comment});

    const res = await fetch(API + "?mode=" + mode, {
      method: "POST",
      headers: {"Content-Type": "application/x-www-form-urlencoded"},
      body
    });

    const data = await res.json();
    if (!data || data.status !== "success") {
      console.error("API ERROR", data);
    }
  }

  new TomSelect('#plaintes-select', {
    plugins: ['remove_button'],
    create: true,
    persist: false,

    valueField: 'comment',
    labelField: 'comment',
    searchField: ['comment'],

    load: function(query, callback) {
      fetch(API + "?mode=fetch&q=" + encodeURIComponent(query))
        .then(r => r.json())
        .then(callback)
        .catch(() => callback());
    },

    onItemAdd: value => send("insert", value),
    onItemRemove: value => send("delete", value)
  });

})();
</script>
