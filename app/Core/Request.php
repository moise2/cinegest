<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private static string $basePath = '';
    private array $routeParams = [];

    public function __construct(
        public string $method,
        public string $path,
        private array $query,
        private array $body,
        private array $files,
        private array $server,
    ) {
    }

    public static function capture(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper((string) $_POST['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $override;
            }
        }

        $uriPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        self::$basePath = self::detectBasePath($uriPath);
        $path = substr($uriPath, strlen(self::$basePath)) ?: '/';
        $path = '/' . trim($path, '/');

        return new self($method, $path, $_GET, $_POST, $_FILES, $_SERVER);
    }

    /** Gère l'installation dans un sous-dossier (ex: http://localhost/cinegest/public). */
    private static function detectBasePath(string $uriPath): string
    {
        $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $script = rtrim($script, '/');
        if ($script === '' || $script === '.') {
            return '';
        }
        if (str_starts_with($uriPath, $script)) {
            return $script;
        }
        if (str_ends_with($script, '/public')) {
            $parent = substr($script, 0, -7);
            if ($parent === '' || str_starts_with($uriPath, $parent)) {
                return $parent;
            }
        }
        return '';
    }

    public static function basePath(): string
    {
        return self::$basePath;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return self::shape($this->body[$key] ?? $this->query[$key] ?? $default, $default);
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return self::shape($this->query[$key] ?? $default, $default);
    }

    /**
     * Protège contre les paramètres malformés (ex. ?q[]=x ou ?genres[a][b]=1) :
     * un tableau reçu là où l'on attend une valeur simple est ignoré (valeur par défaut),
     * et une liste ne conserve que des valeurs simples.
     */
    private static function shape(mixed $value, mixed $default): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if ($default !== null && !is_array($default)) {
            return $default;
        }
        return array_values(array_filter($value, static fn ($v) => is_scalar($v)));
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function only(string ...$keys): array
    {
        $all = $this->all();
        return array_intersect_key($all, array_flip($keys));
    }

    public function except(array $keys): array
    {
        return array_diff_key($this->all(), array_flip($keys));
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->body) || array_key_exists($key, $this->query);
    }

    public function boolean(string $key): bool
    {
        return filter_var($this->input($key, false), FILTER_VALIDATE_BOOLEAN);
    }

    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        return is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $file : null;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return mb_substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($this->server[$key]) ? (string) $this->server[$key] : null;
    }

    public function isGet(): bool
    {
        return $this->method === 'GET' || $this->method === 'HEAD';
    }

    public function wantsJson(): bool
    {
        return str_contains((string) $this->header('Accept'), 'application/json')
            || $this->header('X-Requested-With') === 'XMLHttpRequest';
    }

    public function fullUrl(): string
    {
        return (string) ($this->server['REQUEST_URI'] ?? '/');
    }

    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function route(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }
}
