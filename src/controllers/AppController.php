<?php

declare(strict_types=1);

namespace App\Controllers;

abstract class AppController
{
    protected function isGet(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET';
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }

    /**
     * Returns a submitted POST value, or the default when it was not posted.
     */
    protected function input(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }

    /**
     * @param string[] $keys
     *
     * @return array<string,string>
     */
    protected function inputs(array $keys): array
    {
        $values = [];

        foreach ($keys as $key) {
            $values[$key] = $this->input($key);
        }

        return $values;
    }

    protected function redirect(string $path): never
    {
        header('Location: '.$path);

        exit;
    }

    /**
     * @param array<string,mixed> $variables
     */
    protected function render(string $template, array $variables = []): void
    {
        $viewPath = dirname(__DIR__, 1).'/views/'.$template.'.html.php';
        $layoutPath = dirname(__DIR__, 1).'/views/layout.html.php';

        if (!is_file($viewPath)) {
            throw new \RuntimeException('View not found: '.$template);
        }

        extract($variables, EXTR_SKIP);

        $pageTitle = $pageTitle ?? '';
        $pageTitle .= ('' === $pageTitle ? '' : ' - ').'Play it by Eye';

        $cssPath = '/css/'.$template.'.css';
        $extraCss = $extraCss ?? [];
        if (is_file($_SERVER['DOCUMENT_ROOT'].$cssPath)) {
            $extraCss[] = $cssPath;
        }
        $jsPath = '/js/'.$template.'.js';
        $extraJs = $extraJs ?? [];
        if (is_file($_SERVER['DOCUMENT_ROOT'].$jsPath)) {
            $extraJs[] = $jsPath;
        }

        ob_start(); // capture the view

        require $viewPath;
        $content = ob_get_clean();

        if (file_exists($layoutPath)) {
            require $layoutPath;
        } else {
            // fallback if layout doesn't exist
            echo $content;
        }
    }
}
