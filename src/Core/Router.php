<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Router
{
    /**
     * @var list<array{
     *     methods: list<string>,
     *     pattern: string,
     *     regex: string,
     *     params: list<string>,
     *     handler: callable|array{0: class-string, 1: string},
     *     name: string|null
     * }>
     */
    private array $routes = [];

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<string, string> $where
     */
    public function get(string $pattern, callable|array $handler, array $where = [], ?string $name = null): self
    {
        return $this->add(['GET', 'HEAD'], $pattern, $handler, $where, $name);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<string, string> $where
     */
    public function post(string $pattern, callable|array $handler, array $where = [], ?string $name = null): self
    {
        return $this->add(['POST'], $pattern, $handler, $where, $name);
    }

    /**
     * @param list<string> $methods
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<string, string> $where
     */
    public function add(array $methods, string $pattern, callable|array $handler, array $where = [], ?string $name = null): self
    {
        $normalized = Request::normalizePath($pattern);
        $params = [];

        $regexBody = preg_replace_callback(
            '/:([a-zA-Z_][a-zA-Z0-9_]*)/',
            static function (array $matches) use (&$params, $where): string {
                $paramName = $matches[1];
                $params[] = $paramName;
                $constraint = $where[$paramName] ?? '[^/]+';
                return '(?P<' . $paramName . '>' . $constraint . ')';
            },
            $normalized
        );

        $this->routes[] = [
            'methods' => array_map('strtoupper', $methods),
            'pattern' => $normalized,
            'regex' => '#^' . $regexBody . '$#u',
            'params' => $params,
            'handler' => $handler,
            'name' => $name,
        ];

        return $this;
    }

    /**
     * @return list<array{methods: list<string>, pattern: string, name: string|null}>
     */
    public function listRoutes(): array
    {
        return array_map(
            static fn (array $r): array => [
                'methods' => $r['methods'],
                'pattern' => $r['pattern'],
                'name' => $r['name'],
            ],
            $this->routes
        );
    }

    public function dispatch(Request $request): Response
    {
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $request->path, $matches) !== 1) {
                continue;
            }

            if (!in_array($request->method, $route['methods'], true)) {
                $allowedMethods = array_unique(array_merge($allowedMethods, $route['methods']));
                continue;
            }

            $params = [];
            foreach ($route['params'] as $paramName) {
                if (isset($matches[$paramName])) {
                    $params[$paramName] = $matches[$paramName];
                }
            }

            return $this->invokeHandler($route['handler'], $request, $params);
        }

        if ($allowedMethods !== []) {
            return $this->errorResponse($request, 405, 'Method Not Allowed', [
                'Allow' => implode(', ', $allowedMethods),
            ]);
        }

        return $this->errorResponse($request, 404, __('errors.not_found_title'));
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<string, string> $params
     */
    private function invokeHandler(callable|array $handler, Request $request, array $params): Response
    {
        try {
            if (is_array($handler) && count($handler) === 2 && is_string($handler[0])) {
                $class = $handler[0];
                $method = $handler[1];
                $instance = new $class();
                $result = $instance->$method($request, $params);
            } else {
                $result = $handler($request, $params);
            }

            if ($result instanceof Response) {
                return $result;
            }

            if (is_array($result)) {
                return Response::json($result);
            }

            return Response::html((string) $result);
        } catch (Throwable $e) {
            $logDir = Config::rootPath('storage/logs');
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0775, true);
            }
            @file_put_contents(
                $logDir . '/error.log',
                sprintf(
                    "[%s] %s %s — %s: %s in %s:%d\n",
                    date('Y-m-d H:i:s'),
                    $request->method,
                    $request->path,
                    get_class($e),
                    $e->getMessage(),
                    $e->getFile(),
                    $e->getLine()
                ),
                FILE_APPEND
            );

            $debug = (bool) Config::get('app.debug', false) || is_local_host();
            $detail = $debug
                ? get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine()
                : __('errors.server_error_message');
            return $this->errorResponse($request, 500, $detail);
        }
    }

    /**
     * @param array<string, string> $headers
     */
    private function errorResponse(Request $request, int $status, string $message, array $headers = []): Response
    {
        if ($request->isAjax()) {
            return Response::json([
                'ok' => false,
                'status' => $status,
                'error' => $message,
            ], $status, $headers);
        }

        $html = View::render('pages/error', [
            'pageTitle' => (string) $status . ' — ' . $message,
            'statusCode' => $status,
            'errorMessage' => $message,
            'requestPath' => $request->path,
        ], 'layouts/main', $request);

        return Response::html($html, $status, $headers);
    }
}
