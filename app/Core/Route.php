<?php

declare(strict_types=1);

namespace App\Core;

final class Route
{
    public array $middleware = [];
    private ?string $regex = null;

    public function __construct(
        public array $methods,
        public string $uri,
        public mixed $action,
    ) {
    }

    public function middleware(string ...$middleware): self
    {
        foreach ($middleware as $m) {
            $this->middleware[] = $m;
        }
        return $this;
    }

    /** {id} et {xxxId} n'acceptent que des chiffres ; les autres paramètres tout segment. */
    public function regex(): string
    {
        return $this->regex ??= '#^' . preg_replace_callback(
            '#\{(\w+)\}#',
            static fn (array $m) => ($m[1] === 'id' || str_ends_with($m[1], 'Id'))
                ? '(?P<' . $m[1] . '>\d+)'
                : '(?P<' . $m[1] . '>[^/]+)',
            $this->uri
        ) . '$#u';
    }
}
