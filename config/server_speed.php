<?php
/* config/server_speed.php - 8 Dec 2026. The server speed setup, run by itself when someone signs in.

   Windows (XAMPP) and anything that is not Linux: nothing to run at sign-in; Settings -> Server speed shows the checks.

   Linux (Ubuntu): the settings that make Medisoft fast (Apache reads .htaccess, PHP-FPM workers, OPcache, MySQL
   memory) belong to root, and Medisoft runs as www-data. So an administrator installs a small root helper ONCE:
       sudo bash tools/ubuntu/medisoft-speed.sh --install-auto
   which copies the script to /usr/local/sbin/medisoft-speed (owned by root: Medisoft cannot change what root runs)
   and makes systemd watch /var/lib/medisoft-speed/request. From then on a sign-in writes that one file - at most
   every 12 hours - and the helper checks and fixes the server as root. It reloads Apache and PHP-FPM without cutting
   anyone off; a MySQL restart, when needed, is scheduled for 02:30. Its report: /var/lib/medisoft-speed/last.txt.

   Never throws, never prints, never slows the sign-in (one stat, one small write at most). */

const MS_SPEED_SPOOL = '/var/lib/medisoft-speed';
const MS_SPEED_EVERY = 43200;   // 12 h between two requests from sign-ins

/** Called after a successful sign-in. Returns what it did (for tests): not_linux | not_installed | recent | requested | failed */
function medisoft_server_speed_on_login(string $who = ''): string
{
    try {
        if (PHP_OS_FAMILY !== 'Linux') return 'not_linux';
        $req = MS_SPEED_SPOOL . '/request';
        clearstatcache(true, $req);
        if (!is_file($req)) return 'not_installed';            // the helper creates it; www-data cannot create files there
        $last = @filemtime($req);
        if ($last && time() - $last < MS_SPEED_EVERY) return 'recent';
        $line = date('c') . ' sign-in ' . preg_replace('/[^A-Za-z0-9_.@ -]/', '', substr($who, 0, 60)) . "\n";
        return @file_put_contents($req, $line, LOCK_EX) !== false ? 'requested' : 'failed';
    } catch (Throwable $e) {
        return 'failed';
    }
}

/** For Settings -> Server speed: the helper's state on this machine (read only). */
function medisoft_server_speed_status(): array
{
    $root = dirname(__DIR__);
    $out = ['os' => PHP_OS_FAMILY, 'installed' => false, 'last_run' => null, 'report' => '', 'requested' => null, 'outdated' => false];
    if (PHP_OS_FAMILY !== 'Linux') return $out;
    $req = MS_SPEED_SPOOL . '/request';
    $out['installed'] = is_file($req) && is_file('/usr/local/sbin/medisoft-speed');
    $out['requested'] = is_file($req) ? (@filemtime($req) ?: null) : null;
    $rep = MS_SPEED_SPOOL . '/last.txt';
    if (is_readable($rep)) {
        $out['last_run'] = @filemtime($rep) ?: null;
        $out['report'] = (string) @file_get_contents($rep, false, null, 0, 20000);
    }
    $repo = $root . '/tools/ubuntu/medisoft-speed.sh';
    if ($out['installed'] && is_readable('/usr/local/sbin/medisoft-speed') && is_readable($repo)) {
        $out['outdated'] = sha1_file('/usr/local/sbin/medisoft-speed') !== sha1_file($repo);   // a git pull brought a newer one
    }
    return $out;
}
