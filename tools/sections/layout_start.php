<?php

/** @var string $pageTitle */
/** @var string $pageSlug */
/** @var string $pageSubtitle */
/** @var array $extraCss */
/** @var array $extraHead */

$pageTitle = $pageTitle ?? 'RHIE Tools';
$pageSlug = $pageSlug ?? '';
$pageSubtitle = $pageSubtitle ?? '';
$extraCss = $extraCss ?? [];
$extraHead = $extraHead ?? [];

if (!function_exists('tools_nav_items')) {
  require_once dirname(__DIR__) . '/includes/bootstrap.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — RHIE Command Center</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/hub.css">
  <?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($css) ?>">
  <?php endforeach; ?>
  <?= is_array($extraHead) ? implode("\n", $extraHead) : (string) $extraHead /* 8 Dec 2026: was echoed as an array ("Array" + a warning that broke the page) */ ?>
</head>
<body class="hub-app">
  <aside class="hub-sidebar" id="hubSidebar">
    <div class="sidebar-brand">
      <div class="brand-mark">RH</div>
      <div>
        <strong>RHIE Command</strong>
        <span>Health Information Exchange</span>
      </div>
    </div>

    <nav class="sidebar-nav">
      <?php foreach (tools_nav_items() as $item): ?>
        <a href="<?= htmlspecialchars($item['href']) ?>"
           class="nav-item<?= $pageSlug === $item['slug'] ? ' active' : '' ?>"
           title="<?= htmlspecialchars($item['desc']) ?>">
          <span class="nav-icon"><?= tools_icon($item['icon']) ?></span>
          <span class="nav-text">
            <span class="nav-label"><?= htmlspecialchars($item['label']) ?></span>
            <span class="nav-desc"><?= htmlspecialchars($item['desc']) ?></span>
          </span>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
      <?php require_once __DIR__ . '/../../config/facility_name.php'; $msFac = medisoft_facility_foot_html('inherit', false); if ($msFac !== '') echo '<div style="padding:4px 12px 8px;font-size:11px;opacity:.9">' . $msFac . '</div>'; /* 17 Dec 2026 */ ?>
      <a href="../homex.php" class="nav-item subtle">
        <span class="nav-icon"><?= tools_icon('home') ?></span>
        <span class="nav-text"><span class="nav-label">Back to Medisoft</span></span>
      </a>
      <div class="sidebar-meta">
        <span class="pulse-dot"></span>
        Live monitoring
      </div>
    </div>
  </aside>

  <div class="hub-overlay" id="hubOverlay"></div>

  <main class="hub-main">
    <header class="hub-topbar">
      <button type="button" class="menu-toggle" id="menuToggle" aria-label="Toggle menu">
        <span></span><span></span><span></span>
      </button>
      <div class="topbar-titles">
        <h1><?= htmlspecialchars($pageTitle) ?></h1>
        <?php if ($pageSubtitle): ?>
          <p><?= htmlspecialchars($pageSubtitle) ?></p>
        <?php endif; ?>
      </div>
      <div class="topbar-actions">
        <div class="live-clock" id="liveClock"><?= date('D, d M Y — H:i') ?></div>
        <?php if (!empty($showRefresh)): ?>
          <button type="button" class="btn-ghost" id="btnRefresh" title="Refresh data">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            Refresh
          </button>
        <?php endif; ?>
      </div>
    </header>

    <div class="hub-content">
