<?php
/**
 * Stores each data manager's HMIS Personal Access Token encrypted (AES-256-GCM).
 * The plain token only ever exists in server memory during a request; it is never
 * returned to the browser and never written to logs.
 */
final class HmisTokenVault
{
    public function __construct(private PDO $dbh, private string $key) {}

    public function save(int $userId, string $token, ?string $hmisUsername, ?array $orgUnits, ?string $expiresOn): void
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($token, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $iv, $tag, 'hmis:' . $userId);
        if ($cipher === false) {
            throw new RuntimeException('Token encryption failed.');
        }
        $sql = "INSERT INTO hmis_credentials
                  (user_id, hmis_username, token_cipher, token_iv, token_tag, token_hint, expires_on, org_units_json, status, verified_at)
                VALUES (:u, :n, :c, :iv, :t, :h, :e, :o, 'active', NOW())
                ON DUPLICATE KEY UPDATE
                  hmis_username = VALUES(hmis_username), token_cipher = VALUES(token_cipher),
                  token_iv = VALUES(token_iv), token_tag = VALUES(token_tag), token_hint = VALUES(token_hint),
                  expires_on = VALUES(expires_on), org_units_json = VALUES(org_units_json),
                  status = 'active', verified_at = NOW()";
        $st = $this->dbh->prepare($sql);
        $st->bindValue(':u', $userId, PDO::PARAM_INT);
        $st->bindValue(':n', $hmisUsername);
        $st->bindValue(':c', $cipher, PDO::PARAM_LOB);
        $st->bindValue(':iv', $iv, PDO::PARAM_LOB);
        $st->bindValue(':t', $tag, PDO::PARAM_LOB);
        $st->bindValue(':h', substr($token, -4));
        $st->bindValue(':e', $expiresOn);
        $st->bindValue(':o', $orgUnits === null ? null : json_encode($orgUnits));
        $st->execute();
    }

    /** Returns the plain token, or null if none / not active. */
    public function load(int $userId): ?string
    {
        $st = $this->dbh->prepare("SELECT token_cipher, token_iv, token_tag FROM hmis_credentials
                                   WHERE user_id = ? AND status = 'active'");
        $st->execute([$userId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $plain = openssl_decrypt($row['token_cipher'], 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA,
                                 $row['token_iv'], $row['token_tag'], 'hmis:' . $userId);
        return $plain === false ? null : $plain;
    }

    /** Safe to show in the UI. */
    public function status(int $userId): ?array
    {
        $st = $this->dbh->prepare("SELECT hmis_username, token_hint, expires_on, status, verified_at, org_units_json
                                   FROM hmis_credentials WHERE user_id = ?");
        $st->execute([$userId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $row['org_units'] = $row['org_units_json'] ? json_decode($row['org_units_json'], true) : [];
        unset($row['org_units_json']);
        return $row;
    }

    public function mark(int $userId, string $status): void
    {
        $this->dbh->prepare("UPDATE hmis_credentials SET status = ? WHERE user_id = ?")->execute([$status, $userId]);
    }

    /** Remove the stored token entirely (a revoked token should not stay in the database, even encrypted). */
    public function delete(int $userId): void
    {
        $this->dbh->prepare("DELETE FROM hmis_credentials WHERE user_id = ?")->execute([$userId]);
    }
}
