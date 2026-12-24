<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public readonly string $method;
    public readonly string $path;
    /** @var array<string, mixed> */
    public readonly array $query;
    /** @var array<string, mixed> */
    public readonly array $post;
    /** @var array<string, string> */
    public readonly array $cookies;
    /** @var array<string, mixed>|null */
    private ?array $jsonBody = null;
    private bool $jsonParsed = false;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, string> $cookies
     */
    public function __construct(
        string $method,
        string $path,
        array $query = [],
        array $post = [],
        array $cookies = []
    ) {
        $this->method = strtoupper($method);
        $this->path = self::normalizePath($path);
        $this->query = $query;
        $this->post = $post;
        $this->cookies = $cookies;
    }

    public static function capture(): self
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $parsedPath = (string) (parse_url($rawUri, PHP_URL_PATH) ?: '/');
        $decodedPath = rawurldecode($parsedPath);

        $basePath = Config::basePath();
        if ($basePath !== '' && ($decodedPath === $basePath || str_starts_with($decodedPath, $basePath . '/'))) {
            $decodedPath = substr($decodedPath, strlen($basePath)) ?: '/';
        }

        return new self(
            $method,
            $decodedPath,
            $_GET,
            $_POST,
            $_COOKIE
        );
    }

    public static function normalizePath(string $path): string
    {
        $clean = '/' . ltrim($path, '/');
        if ($clean !== '/' && str_ends_with($clean, '/')) {
            $clean = rtrim($clean, '/');
        }
        return $clean;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        $json = $this->json();
        if (is_array($json) && array_key_exists($key, $json)) {
            return $json[$key];
        }
        return $this->query[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function json(): ?array
    {
        if ($this->jsonParsed) {
            return $this->jsonBody;
        }

        $this->jsonParsed = true;
        $contentType = strtolower((string) $this->header('Content-Type', ''));
        if (!str_contains($contentType, 'application/json')) {
            return null;
        }

        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        $this->jsonBody = is_array($decoded) ? $decoded : null;
        return $this->jsonBody;
    }

    public function cookie(string $name, ?string $default = null): ?string
    {
        return isset($this->cookies[$name]) ? (string) $this->cookies[$name] : $default;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$serverKey])) {
            return (string) $_SERVER[$serverKey];
        }
        if (strcasecmp($name, 'Content-Type') === 0 && isset($_SERVER['CONTENT_TYPE'])) {
            return (string) $_SERVER['CONTENT_TYPE'];
        }
        if (strcasecmp($name, 'Authorization') === 0 && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            return (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        return $default;
    }

    public function isAjax(): bool
    {
        return strcasecmp((string) $this->header('X-Requested-With', ''), 'XMLHttpRequest') === 0
            || str_starts_with($this->path, '/api/')
            || str_contains(strtolower((string) $this->header('Accept', '')), 'application/json');
    }

    public function isEmbed(): bool
    {
        if (!(bool) Config::get('list.embed.allow_iframe', false)) {
            return false;
        }
        $param = (string) Config::get('list.embed.query_param', 'embed');
        return (string) $this->query($param, '') === '1';
    }

    public function csrfFromRequest(): ?string
    {
        $headerToken = $this->header('X-CSRF-Token');
        if ($headerToken !== null && $headerToken !== '') {
            return $headerToken;
        }
        $key = (string) Config::get('security.csrf_token_key', '_csrf_token');
        $bodyToken = $this->input($key);
        return is_string($bodyToken) ? $bodyToken : null;
    }
}
