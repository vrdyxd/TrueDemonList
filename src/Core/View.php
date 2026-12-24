<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    /**
     * Render a PHP template inside an optional layout shell.
     *
     * @param array<string, mixed> $data
     */
    public static function render(
        string $template,
        array $data = [],
        ?string $layout = 'layouts/main',
        ?Request $request = null
    ): string {
        $content = self::renderPartial($template, $data);

        if ($layout === null) {
            return $content;
        }

        $layoutData = array_merge([
            'pageTitle' => (string) Config::get('list.name', 'True DemonList'),
            'pageDescription' => (string) Config::get('list.tagline', ''),
            'activeNav' => '',
            'isEmbed' => $request?->isEmbed() ?? false,
            'content' => $content,
        ], $data);
        $layoutData['content'] = $content;

        return self::renderPartial($layout, $layoutData);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function renderPartial(string $template, array $data = []): string
    {
        $safe = ltrim(str_replace(['..', '\\'], ['', '/'], $template), '/');
        $path = Config::rootPath('views/' . $safe . '.php');
        if (!is_file($path)) {
            throw new RuntimeException('View not found: ' . $safe);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $path;
        return (string) ob_get_clean();
    }
}
