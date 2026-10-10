<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

if (empty($_SESSION['valid_user'])) {
  header('Location: ../login.php');
  exit;
}

define('TOOLS_ROOT', dirname(__DIR__));
define('TOOLS_BASE', rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/tools'), '/') . '/tools');
if (TOOLS_BASE === '/tools/tools') {
  define('TOOLS_URL', '/tools');
} else {
  define('TOOLS_URL', str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/tools')));
}

function tools_nav_items(): array
{
  return [
    [
      'slug' => 'overview',
      'label' => 'Command Center',
      'href' => 'index.php',
      'icon' => 'grid',
      'desc' => 'Executive overview & charts',
    ],
    [
      'slug' => 'uploaded',
      'label' => 'HIE Uploaded',
      'href' => 'uploaded.php',
      'icon' => 'check-circle',
      'desc' => 'Successfully synced to HIE',
    ],
    [
      'slug' => 'pending',
      'label' => 'Pending Sync',
      'href' => 'pending.php',
      'icon' => 'clock',
      'desc' => 'Awaiting upload or retry',
    ],
    [
      'slug' => 'upids',
      'label' => 'UPID Collection',
      'href' => 'collect_upids.php',
      'icon' => 'id-card',
      'desc' => 'Fix invalid patient UPIDs',
    ],
    [
      'slug' => 'upids-watch',
      'label' => 'UPID Auto Watch',
      'href' => 'collect_upids_watch.php',
      'icon' => 'radar',
      'desc' => 'Background UPID collector',
    ],
  ];
}

function tools_icon(string $name): string
{
  $icons = [
    'grid' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>',
    'check-circle' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
    'clock' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
    'id-card' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M7 15h.01"/><path d="M11 15h2"/></svg>',
    'radar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2v4"/><path d="m4.93 4.93 2.83 2.83"/><path d="M2 12h4"/><path d="m4.93 19.07 2.83-2.83"/><path d="M12 18v4"/><path d="m19.07 19.07-2.83-2.83"/><path d="M18 12h4"/><path d="m19.07 4.93-2.83 2.83"/></svg>',
    'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
    'layers' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>',
    'upload' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>',
    'activity' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
    'share' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>',
    'refresh' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>',
    'home' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
  ];

  return $icons[$name] ?? $icons['grid'];
}
