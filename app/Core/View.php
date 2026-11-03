<?php

declare(strict_types=1);

namespace Joseph\Core;

/**
 * Plain-PHP template rendering with output buffering. No template engine.
 */
final class View
{
    public function __construct(private string $viewsDir)
    {
    }

    public function render(string $view, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = $this->renderFile($view, $data);

        if ($layout === null) {
            return $content;
        }

        $data['content'] = $content;
        return $this->renderFile($layout, $data);
    }

    public function partial(string $view, array $data = []): string
    {
        return $this->renderFile($view, $data);
    }

    private function renderFile(string $view, array $data): string
    {
        $path = $this->viewsDir . '/' . $view . '.php';
        if (!is_file($path)) {
            throw new \RuntimeException("View not found: {$view}");
        }

        $view_renderer = $this; // exposed to templates as $view_renderer->partial(...)
        extract($data, EXTR_SKIP);

        ob_start();
        require $path;
        return (string) ob_get_clean();
    }
}
