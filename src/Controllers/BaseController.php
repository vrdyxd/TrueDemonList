<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\View;

abstract class BaseController
{
    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $template, Request $request, array $data = [], int $status = 200): Response
    {
        $html = View::render($template, $data, 'layouts/main', $request);
        return Response::html($html, $status);
    }

    /**
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $status = 200): Response
    {
        return Response::json($payload, $status);
    }

    protected function requireCsrf(Request $request): ?Response
    {
        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            return $this->json([
                'ok' => false,
                'error' => 'Invalid or missing CSRF token.',
            ], 403);
        }
        return null;
    }
}
