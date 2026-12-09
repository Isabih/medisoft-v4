# Medisoft on Ubuntu — speed setup (8 Dec 2026)

Opening a patient ("Open care") fires about 45 requests at once. On Ubuntu, three default settings made them
queue up, on top of the causes fixed for Windows:

| Ubuntu default | Effect on Medisoft | Fixed by |
|---|---|---|
| `AllowOverride None` for `/var/www` | Apache ignores Medisoft's `.htaccess`: no session speed-up, no browser caching, no compression, no retired-pages safety net | the script (`/etc/apache2/conf-available/medisoft.conf`) |
| PHP-FPM `pm.max_children = 5` | the 45 requests run 5 at a time | the script (sized to the RAM) |
| PHP-FPM ignores `php_value` | the session lock stayed on, so the requests also waited for each other | Medisoft itself: `.htaccess` now also passes it as `PHP_VALUE` (8 Dec 2026) |
| `mod_rewrite`, `mod_headers` off | no safety net for retired pages, no browser caching | the script (`a2enmod`) |
| MySQL buffer 128 MB, OPcache settings default | reads go to the disk; PHP code re-read on each request | the script |

## Run it

```bash
cd /var/www/html/medisoft            # wherever Medisoft is
sudo bash tools/ubuntu/medisoft-speed.sh            # check only - changes nothing, lists what to fix
sudo bash tools/ubuntu/medisoft-speed.sh --apply    # makes the changes
```

`--apply` copies every file it changes to `/root/medisoft-speed-backup-<date>/` first and writes a `restore.sh`
there that undoes everything. Apache and PHP-FPM settings are tested before any restart and put back if the test
fails. MySQL/MariaDB is restarted once if its memory setting changes (a few seconds: do it outside clinic hours).
Running the script again only changes what is not right yet.

## Make it automatic (recommended)

```bash
sudo bash tools/ubuntu/medisoft-speed.sh --install-auto     # once per server
```

From then on the setup runs **by itself** when someone signs in to Medisoft (at most every 12 hours) and 3 minutes
after each boot, so a new server, an update or a changed setting is fixed without anyone typing a command.
How: a sign-in writes `/var/lib/medisoft-speed/request` (`config/server_speed.php`); systemd (`medisoft-speed.path`)
sees it and runs the root-owned copy `/usr/local/sbin/medisoft-speed --auto`. Medisoft can ask, but cannot change
what root runs. Automatic runs reload Apache and PHP-FPM gracefully (nobody is cut off), schedule a MySQL restart for
02:30 when the database memory changes, and never install packages. The last report is shown in
**Settings → Server speed** (`/var/lib/medisoft-speed/last.txt`).

After a `git pull` that changes the script, Settings → Server speed says so: run `--install-auto` again.
To stop the automatic runs: `sudo bash tools/ubuntu/medisoft-speed.sh --uninstall-auto`.

## Also check on the machine

* **Free disk**: keep at least 5 GB (better 15 GB) free on the disk of `/` and `/var/lib/mysql`. A full disk freezes
  the server; this is what slowed the Windows server on 8 Dec 2026 (3 % free).
* **Memory**: the script warns below 500 MB available. A server that is also used as a desktop (browsers open) needs 8 GB.

## nginx instead of Apache

nginx does not read `.htaccess`. In the PHP location of the Medisoft site add:

```nginx
fastcgi_param PHP_VALUE "auto_prepend_file=/var/www/html/medisoft/config/session_nolock.php";
gzip on; gzip_types text/css application/javascript application/json text/plain;
location ~* \.(js|css)$ { if ($args ~* "(^|&)(v|r|ver|version)=") { add_header Cache-Control "public, max-age=86400"; } }
```

and raise `pm.max_children` in `/etc/php/<version>/fpm/pool.d/www.conf` as the script would (it prints the value).
