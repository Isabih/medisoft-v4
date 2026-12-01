<?php
/* app/support/SupportMail.php - 29 Nov 2026.
   Online support chat: keeps each message in support_messages and e-mails it to the support address.

   The e-mail shows the user's own name and e-mail (users table) as the sender - "<name> via Medisoft", Reply-To the user's
   e-mail - so a reply goes straight to the user. It is sent through ONE Gmail account (below): sending from each user's
   own mailbox would need every user's Gmail password, which Medisoft does not have.
   Mail settings (.env, next to link.php) - nothing is sent until SUPPORT_SMTP_USER / SUPPORT_SMTP_PASS are filled:
     SUPPORT_MAIL_TO=medisoftmercy@gmail.com      where the messages go
     SUPPORT_SMTP_HOST=smtp.gmail.com
     SUPPORT_SMTP_PORT=465                        465 = SSL, 587 = STARTTLS
     SUPPORT_SMTP_USER=the Gmail address that sends
     SUPPORT_SMTP_PASS=its 16-letter Google "app password" (not the normal password)
     SUPPORT_SMTP_VERIFY=1                        0 only if the computer has no certificate list
   Messages that cannot be sent yet (no internet, settings empty) stay 'pending' and are retried by flush(). */

final class SupportMail
{
    public const DEFAULT_TO = 'medisoftmercy@gmail.com';

    private static function env(string $k, string $default = ''): string
    {
        static $loaded = false;
        if (!$loaded) {
            $loaded = true;
            $file = dirname(__DIR__, 2) . '/.env';
            foreach (is_readable($file) ? (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) : [] as $line) {
                if (!preg_match('/^\s*(SUPPORT_[A-Z0-9_]+)\s*=\s*(.*)$/', $line, $m)) continue;
                $v = trim($m[2]);
                if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) $v = substr($v, 1, -1);
                if (getenv($m[1]) === false) putenv($m[1] . '=' . $v);
            }
        }
        $v = getenv($k);
        return ($v === false || $v === '') ? $default : (string) $v;
    }

    public static function to(): string { return self::env('SUPPORT_MAIL_TO', self::DEFAULT_TO); }
    public static function configured(): bool { return self::env('SUPPORT_SMTP_USER') !== '' && self::env('SUPPORT_SMTP_PASS') !== ''; }

    /** send every pending message (oldest first, at most $max); returns [sent, failed, error] */
    public static function flush(PDO $db, int $max = 10): array
    {
        if (!self::configured()) return [0, 0, 'Mail settings are not filled in yet'];
        $rows = $db->query("SELECT * FROM support_messages WHERE status = 'pending' AND attempts < 50 ORDER BY id LIMIT " . (int) $max)->fetchAll(PDO::FETCH_ASSOC);
        $sent = 0; $failed = 0; $err = '';
        foreach ($rows as $r) {
            try {
                self::sendOne($r);
                $db->prepare("UPDATE support_messages SET status = 'sent', sent_at = NOW(), attempts = attempts + 1, last_error = NULL WHERE id = ?")->execute([$r['id']]);
                $sent++;
            } catch (Throwable $e) {
                $err = substr($e->getMessage(), 0, 250);
                $db->prepare("UPDATE support_messages SET attempts = attempts + 1, last_error = ? WHERE id = ?")->execute([$err, $r['id']]);
                $failed++;
                if (stripos($err, 'connect') !== false) break;   // offline: try the rest later
            }
        }
        return [$sent, $failed, $err];
    }

    private static function sendOne(array $r): void
    {
        $fosa = (string) ($r['fosaid'] ?? '');
        $email = (string) ($r['sender_email'] ?? '');
        $who = trim(($r['fullname'] ?: $r['username']) . ($r['facility'] ? ' - ' . $r['facility'] : ''));
        $subject = 'Medisoft support: ' . ($who !== '' ? $who : 'message') . ($fosa !== '' ? ' [FOSA ' . $fosa . ']' : '') . ' (#' . $r['id'] . ')';
        $body = "New message from the Medisoft online support chat\r\n\r\n"
              . "Sender:      " . ($r['fullname'] ?: '-') . "\r\n"
              . "Username:    " . ($r['username'] ?: '-') . "\r\n"
              . "E-mail:      " . ($email !== '' ? $email : '- (no e-mail in the user account)') . "\r\n"
              . "Facility:    " . ($r['facility'] ?: '-') . "\r\n"
              . "FOSA ID:     " . ($fosa !== '' ? $fosa : '-') . "\r\n"
              . "Page:        " . ($r['page'] ?: '-') . "\r\n"
              . "Sent:        " . $r['created_at'] . "\r\n\r\n"
              . "Message:\r\n" . $r['message'] . "\r\n";
        /* the user's own name and e-mail are shown as the sender (From name, Reply-To); the mail itself is sent through
           the one account in SUPPORT_SMTP_USER, because sending from each user's mailbox would need each user's password */
        $fromName = trim(preg_replace('/\s+-\s+tel\s.*$/', '', (string) ($r['fullname'] ?: $r['username']))) . ' via Medisoft';
        self::smtp($r['email_to'] ?: self::to(), $subject, $body, filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '', $fromName);
    }

    /** minimal SMTP client (AUTH LOGIN over SSL 465 or STARTTLS 587) */
    private static function smtp(string $to, string $subject, string $body, string $replyTo = '', string $fromName = 'Medisoft support chat'): void
    {
        $host = self::env('SUPPORT_SMTP_HOST', 'smtp.gmail.com');
        $port = (int) self::env('SUPPORT_SMTP_PORT', '465');
        $user = self::env('SUPPORT_SMTP_USER');
        $pass = str_replace(' ', '', self::env('SUPPORT_SMTP_PASS'));
        $ssl = ['verify_peer' => self::env('SUPPORT_SMTP_VERIFY', '1') !== '0', 'verify_peer_name' => self::env('SUPPORT_SMTP_VERIFY', '1') !== '0'];
        foreach (['C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/xampp/php/extras/ssl/cacert.pem'] as $ca) if (is_file($ca)) { $ssl['cafile'] = $ca; break; }
        $ctx = stream_context_create(['ssl' => $ssl]);
        $fp = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port, $en, $es, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) throw new RuntimeException("Cannot connect to $host:$port ($es)");
        stream_set_timeout($fp, 20);
        $read = function () use ($fp) {
            $all = '';
            while (($line = fgets($fp, 515)) !== false) { $all .= $line; if (strlen($line) < 4 || $line[3] === ' ') break; }
            return $all;
        };
        $cmd = function (string $c, array $ok) use ($fp, $read) {
            if ($c !== '') fwrite($fp, $c . "\r\n");
            $res = $read();
            if (!in_array((int) substr($res, 0, 3), $ok, true)) throw new RuntimeException('Mail server said: ' . trim(preg_replace('/\s+/', ' ', $res)));
            return $res;
        };
        try {
            $cmd('', [220]);
            $cmd('EHLO medisoft.local', [250]);
            if ($port !== 465) {
                $cmd('STARTTLS', [220]);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('STARTTLS failed');
                $cmd('EHLO medisoft.local', [250]);
            }
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($user), [334]);
            $cmd(base64_encode($pass), [235]);
            $cmd('MAIL FROM:<' . $user . '>', [250]);
            $cmd('RCPT TO:<' . $to . '>', [250, 251]);
            $cmd('DATA', [354]);
            $enc = fn($s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
            $headers = "From: " . $enc($fromName) . " <$user>\r\nTo: <$to>\r\n" . ($replyTo !== '' ? "Reply-To: <$replyTo>\r\n" : '') . "Subject: " . $enc($subject) . "\r\n"
                     . "Date: " . date('r') . "\r\nMessage-ID: <" . bin2hex(random_bytes(8)) . "@medisoft.local>\r\n"
                     . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
            $data = $headers . "\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
            $cmd($data . "\r\n.", [250]);
            fwrite($fp, "QUIT\r\n");
        } finally {
            fclose($fp);
        }
    }
}
