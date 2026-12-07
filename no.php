<?php
/* no.php - "Access denied" page. Redesigned 19 Nov 2026: Medisoft look, says who is signed in and offers a way out.
   Nothing here grants or checks access; the pages that redirect here do that. */
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
$signedIn = !empty($_SESSION['valid_user']) || !empty($_SESSION['name']);
$who  = trim((string) ($_SESSION['name'] ?? ''));
$role = trim((string) ($_SESSION['post'] ?? ''));
$e = function ($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); };
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Access denied - Medisoft</title>
<style>
  :root { --navy: #1B3B6F; --navy2: #122C56; --gold: #FFC857; --red: #B91C1C; --ink: #0F172A; --muted: #64748B; --line: #E2E8F0; }
  * { box-sizing: border-box; }
  body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: #F1F5F9; color: var(--ink);
         font-family: "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif; }
  .bar { background: linear-gradient(135deg, var(--navy), var(--navy2)); color: #fff; padding: 12px 22px; display: flex; align-items: center; gap: 12px; }
  .bar img { height: 34px; border-radius: 6px; background: #fff; padding: 2px 6px; }
  .bar b { font-size: 16px; letter-spacing: .02em; }
  .wrap { flex: 1; display: flex; align-items: center; justify-content: center; padding: 28px 16px; }
  .card { width: min(520px, 100%); background: #fff; border: 1px solid var(--line); border-radius: 16px; padding: 34px 32px 28px;
          text-align: center; box-shadow: 0 10px 34px rgba(15, 23, 42, .08); border-top: 5px solid var(--red); }
  .ico { width: 74px; height: 74px; margin: 0 auto 16px; border-radius: 50%; background: #FEE2E2; display: flex; align-items: center; justify-content: center; }
  .ico svg { width: 38px; height: 38px; stroke: var(--red); fill: none; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }
  h1 { margin: 0 0 8px; font-size: 26px; font-weight: 800; color: var(--navy); }
  p { margin: 0 0 6px; color: var(--muted); font-size: 14.5px; line-height: 1.5; }
  .who { display: inline-flex; align-items: center; gap: 8px; margin: 14px 0 4px; padding: 6px 14px; border-radius: 999px; background: #EFF4FB; color: var(--navy); font-size: 13px; font-weight: 600; }
  .who i { font-style: normal; background: var(--navy); color: #fff; border-radius: 999px; padding: 1px 9px; font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; }
  .acts { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 22px; }
  .btn { display: inline-flex; align-items: center; gap: 7px; padding: 10px 18px; border-radius: 10px; font-size: 14px; font-weight: 700; text-decoration: none; cursor: pointer;
         border: 1px solid var(--line); background: #fff; color: var(--navy); font-family: inherit; }
  .btn:hover { background: #F8FAFC; }
  .btn.primary { background: var(--navy); border-color: var(--navy); color: #fff; }
  .btn.primary:hover { background: var(--navy2); }
  .btn.out { color: var(--red); }
  .foot { margin-top: 18px; font-size: 12px; color: var(--muted); }
</style>
</head>
<body>
<div class="bar"><img src="img/medisoft.jpeg" alt="Medisoft"><b>Medisoft</b></div>
<div class="wrap">
  <div class="card" role="alert">
    <div class="ico"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg></div>
    <h1>Access denied</h1>
    <p>Your account does not have permission to open this page.</p>
    <?php if ($signedIn): ?>
      <div class="who"><?= $e($who !== '' ? $who : 'Signed in') ?><?php if ($role !== ''): ?> <i><?= $e($role) ?></i><?php endif; ?></div>
      <p>If you need it, ask the administrator to give your role access.</p>
    <?php else: ?>
      <p>Please sign in first.</p>
    <?php endif; ?>
    <div class="acts">
      <button type="button" class="btn" onclick="if (history.length > 1) history.back(); else location.href='applicationsx.php';">&larr; Go back</button>
      <?php if ($signedIn): ?>
        <a class="btn primary" href="applicationsx.php">Applications</a>
        <a class="btn out" href="logout.php">Sign out</a>
      <?php else: ?>
        <a class="btn primary" href="login.php">Sign in</a>
      <?php endif; ?>
    </div>
    <div class="foot">Medisoft HIS &middot; if you think this is a mistake, contact your facility administrator.</div>
  </div>
</div>
</body>
</html>
