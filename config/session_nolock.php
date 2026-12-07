<?php
/* config/session_nolock.php - 4 Dec 2026. Loaded before every PHP page by the .htaccess of the Medisoft folder
   (auto_prepend_file), it does something only for GET requests to the data endpoints (/api/, /APIs/, /endpoint/).

   Why: PHP keeps a lock on the user's session file from session_start() until the script ends. Opening a patient
   ("Open care") fires about 40 of these endpoints at once from the same browser, so they ran one after the other,
   each waiting for the previous one to release the session (the last one answered after ~5 s).
   For these read requests the session is now read without taking the lock; if a script changes the session, the
   change is still saved (short lock while writing). Pages, logins, form posts and every other request are unchanged. */
if (PHP_SAPI !== 'cli'
    && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
    && preg_match('#/(api|APIs|endpoint)/#', str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')))
    && session_status() === PHP_SESSION_NONE
    && ini_get('session.save_handler') === 'files'
    && !class_exists('MsSessionNoLock', false)) {

    class MsSessionNoLock extends SessionHandler
    {
        private $orig = '';
        private function file(string $id): string
        {
            $p = (string) session_save_path();
            if (strpos($p, ';') !== false) $p = substr($p, strrpos($p, ';') + 1);   // "N;/path" form
            if ($p === '') $p = sys_get_temp_dir();
            return rtrim($p, '/\\') . DIRECTORY_SEPARATOR . 'sess_' . $id;
        }
        #[\ReturnTypeWillChange]
        public function read($id)
        {
            if (!preg_match('/^[A-Za-z0-9,-]{1,256}$/', (string) $id)) return '';
            $f = $this->file($id);
            $d = @file_get_contents($f);
            if (($d === false || $d === '') && is_file($f)) {
                /* 7 Dec 2026: on Windows a locked file cannot be read at all. While another request of the same user
                   holds the session (a save, a page that is loading) the read above returns nothing, which looked
                   like "not signed in" and showed the FP "session expired" box. In that case wait for that request
                   to finish, exactly as before this file existed, and read the session then. */
                $d = '';
                $h = @fopen($f, 'rb');
                if ($h) {
                    if (@flock($h, LOCK_SH)) {
                        $r = stream_get_contents($h);
                        $d = $r === false ? '' : $r;
                        @flock($h, LOCK_UN);
                    }
                    fclose($h);
                }
            }
            $this->orig = $d === false ? '' : $d;
            return $this->orig;
        }
        #[\ReturnTypeWillChange]
        public function write($id, $data)
        {
            if ($data === $this->orig) {
                /* 7 Dec 2026: nothing changed, so no write and no lock - but still mark the session as in use.
                   PHP deletes session files not modified for session.gc_maxlifetime (24 min here); skipping the
                   write left the file untouched while the user worked only in pages that call these endpoints
                   (the FP module), so the session was deleted under them and they got "session expired". */
                $f = $this->file((string) $id);
                $m = @filemtime($f);
                if ($m !== false && time() - $m > 60) @touch($f);
                return true;
            }
            return parent::write($id, $data);
        }
    }
    session_set_save_handler(new MsSessionNoLock(), true);
    if (!headers_sent()) header('X-Medisoft-Session-Nolock: 1');   // 5 Dec 2026: shows it is active (browser dev tools > Network)
}
