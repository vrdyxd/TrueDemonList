<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly string $body,
        public readonly int $status = 200,
        public readonly array $headers = []
    ) {
    }

    /**
     * @param array<string, string> $headers
     */
    public static function html(string $html, int $status = 200, array $headers = []): self
    {
        return new self($html, $status, array_merge([
            'Content-Type' => 'text/html; charset=UTF-8',
        ], $headers));
    }

    /**
     * @param array<string, mixed>|list<mixed> $data
     * @param array<string, string> $headers
     */
    public static function json(array $data, int $status = 200, array $headers = []): self
    {
        $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return new self(
            is_string($encoded) ? $encoded : '{}',
            $status,
            array_merge(['Content-Type' => 'application/json; charset=UTF-8'], $headers)
        );
    }

    /**
     * @param array<string, string> $headers
     */
    public static function text(string $text, int $status = 200, array $headers = []): self
    {
        return new self($text, $status, array_merge([
            'Content-Type' => 'text/plain; charset=UTF-8',
        ], $headers));
    }

    /**
     * @param array<string, string> $headers
     */
    public static function xml(string $xml, int $status = 200, array $headers = []): self
    {
        return new self($xml, $status, array_merge([
            'Content-Type' => 'application/xml; charset=UTF-8',
        ], $headers));
    }

    public static function download(string $content, string $filename, string $mime = 'application/octet-stream'): self
    {
        $safe = preg_replace('/[^a-zA-Z0-9._\-]/', '_', $filename) ?: 'export.dat';
        return new self($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="' . $safe . '"',
        ]);
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self('', $status, ['Location' => $location]);
    }

    public function send(): void
    {
        Security::sendSecurityHeaders();
        if (!headers_sent()) {
            $csp = (string) Config::get('security.csp', '');
            if ($csp === '') {
                $csp = "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' https: data: blob:; media-src 'self' https: blob:; frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com; connect-src 'self' https:;";
            }
            header('Content-Security-Policy: ' . $csp);
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }
        echo $this->body;
    }
}
