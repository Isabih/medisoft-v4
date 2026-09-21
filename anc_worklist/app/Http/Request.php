<?php

declare(strict_types=1);

namespace ANC\Http;

/**
 * The incoming HTTP request, reduced to what the API needs.
 *
 * Path resolution works with or without mod_rewrite:
 *   /ANC/api/bootstrap            (rewrite on)
 *   /ANC/api/index.php/bootstrap  (rewrite off, PATH_INFO)
 *   /ANC/api/index.php?r=bootstrap (rewrite off, query fallback)
 */
final class Request
{
    /** @param array<string,mixed> $query @param array<string,mixed> $body */
    private function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query,
        private readonly array $body,
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        $raw  = file_get_contents('php://input') ?: '';
        $body = [];
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $body = $decoded;
            }
        }
        if ($body === [] && $_POST !== []) {
            $body = $_POST;
        }

        return new self($method, self::resolvePath(), $_GET, $body);
    }

    private static function resolvePath(): string
    {
        // Explicit override, used when mod_rewrite is unavailable.
        // 1. An explicit route always wins. api/.htaccess rewrites to
        //    index.php?r=<route>, so on a normal Apache this is the only branch
        //    that ever runs.
        if (isset($_GET['r']) && is_string($_GET['r']) && trim($_GET['r'], '/') !== '') {
            return '/' . trim($_GET['r'], '/');
        }

        $uri = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';

        // 2. Strip the directory the front controller lives in.
        //    SCRIPT_NAME is the usual source, but some Apache/PHP handler
        //    combinations report it as the *requested* path rather than the
        //    script, so it is only trusted when it actually names a script.
        //    Comparisons are case-insensitive because Windows serves /anc/ and
        //    /ANC/ from the same folder.
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $stripped = false;

        if (preg_match('#\.php$#i', $scriptName)) {
            $scriptDir = rtrim(dirname($scriptName), '/');
            if ($scriptDir !== '' && $scriptDir !== '/' && stripos($uri, $scriptDir) === 0) {
                $uri = substr($uri, strlen($scriptDir));
                $stripped = true;
            }
        }

        // 3. Fallback: cut everything up to and including the folder the front
        //    controller actually sits in on disk (normally "api"). Derived from
        //    SCRIPT_FILENAME, so it holds whatever the project folder is called.
        if (!$stripped) {
            $apiDir = basename(dirname(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''))));
            if ($apiDir !== '' && $apiDir !== '.' && $apiDir !== '/') {
                $needle = '/' . $apiDir;
                $at = stripos($uri, $needle . '/');
                if ($at !== false) {
                    $uri = substr($uri, $at + strlen($needle));
                } elseif (strcasecmp(substr($uri, -strlen($needle)), $needle) === 0) {
                    $uri = '';   // the request is for /…/api itself
                }
            }
        }

        // 4. Drop the script name when it is part of the URL (PATH_INFO style).
        if (stripos($uri, '/index.php') === 0) {
            $uri = substr($uri, strlen('/index.php'));
        }

        $uri = trim($uri, '/');

        return $uri === '' ? '/' : '/' . $uri;
    }

    /**
     * Where the path came from — attached to 404s while debugging so a routing
     * problem can be diagnosed from the response instead of by guesswork.
     *
     * @return array<string,string>
     */
    public static function diagnostics(): array
    {
        return [
            'requestUri'     => (string) ($_SERVER['REQUEST_URI'] ?? ''),
            'scriptName'     => (string) ($_SERVER['SCRIPT_NAME'] ?? ''),
            'scriptFilename' => (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''),
            'pathInfo'       => (string) ($_SERVER['PATH_INFO'] ?? ''),
            'queryRoute'     => (string) ($_GET['r'] ?? ''),
        ];
    }

    public function query(string $key, ?string $default = null): ?string
    {
        $value = $this->query[$key] ?? null;

        return is_scalar($value) ? (string) $value : $default;
    }

    /** Required string field from the JSON body. */
    public function required(string $key): string
    {
        $value = $this->body[$key] ?? null;
        if (!is_scalar($value) || trim((string) $value) === '') {
            throw ApiException::badRequest(sprintf('Field "%s" is required.', $key));
        }

        return trim((string) $value);
    }

    public function optional(string $key, string $default = ''): string
    {
        $value = $this->body[$key] ?? null;

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    /** Required field constrained to a fixed set of values. */
    public function enum(string $key, array $allowed): string
    {
        $value = $this->required($key);
        if (!in_array($value, $allowed, true)) {
            throw ApiException::badRequest(
                sprintf('Field "%s" must be one of: %s.', $key, implode(', ', $allowed))
            );
        }

        return $value;
    }
}
