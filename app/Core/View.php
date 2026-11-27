<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

/**
 * Moteur de gabarits PHP natif avec héritage de layout et sections.
 *
 *   <?php $this->extend('admin/layout') ?>
 *   <?php $this->start('title') ?>Films<?php $this->stop() ?>
 *   ... contenu principal ...
 */
final class View
{
    private ?string $layout = null;
    private array $sections = [];
    private array $stack = [];

    private function __construct(private array $data)
    {
    }

    public static function make(string $view, array $data = []): string
    {
        return (new self($data))->render($view);
    }

    public static function exists(string $view): bool
    {
        return is_file(self::path($view));
    }

    private static function path(string $view): string
    {
        return BASE_PATH . '/app/Views/' . str_replace('.', '/', $view) . '.php';
    }

    private function render(string $view): string
    {
        $content = $this->renderFile($view, $this->data);
        while ($this->layout !== null) {
            $layout = $this->layout;
            $this->layout = null;
            $this->sections['content'] ??= $content;
            $content = $this->renderFile($layout, $this->data);
        }
        return $content;
    }

    private function renderFile(string $view, array $data): string
    {
        $file = self::path($view);
        if (!is_file($file)) {
            throw new RuntimeException("Vue introuvable : {$view}");
        }
        $level = ob_get_level();
        ob_start();
        try {
            (function (string $__file, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__file;
            })->call($this, $file, $data);
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public function extend(string $layout): void
    {
        $this->layout = $layout;
    }

    public function start(string $name): void
    {
        $this->stack[] = $name;
        ob_start();
    }

    public function stop(): void
    {
        $name = array_pop($this->stack);
        if ($name === null) {
            throw new RuntimeException('stop() appelé sans start().');
        }
        $this->sections[$name] = (string) ob_get_clean();
    }

    public function section(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    public function has(string $name): bool
    {
        return isset($this->sections[$name]) && trim($this->sections[$name]) !== '';
    }

    /** Inclut un fragment avec les données courantes + données additionnelles. */
    public function insert(string $view, array $data = []): string
    {
        return $this->renderFile($view, array_merge($this->data, $data));
    }
}
