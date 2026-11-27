<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Middleware\StaffMiddleware;
use App\Middleware\SuperAdminMiddleware;
use Closure;

final class Router
{
    /** @var Route[] */
    private array $routes = [];
    private array $groups = [];

    private const ALIASES = [
        'auth'  => AuthMiddleware::class,
        'guest' => GuestMiddleware::class,
        'can'   => PermissionMiddleware::class,
        'csrf'  => CsrfMiddleware::class,
        'staff' => StaffMiddleware::class,
        'super' => SuperAdminMiddleware::class,
    ];

    /** Middlewares appliqués à toutes les routes. */
    private array $global = ['csrf'];

    public function get(string $uri, mixed $action): Route
    {
        return $this->add(['GET', 'HEAD'], $uri, $action);
    }

    public function post(string $uri, mixed $action): Route
    {
        return $this->add(['POST'], $uri, $action);
    }

    public function put(string $uri, mixed $action): Route
    {
        return $this->add(['PUT', 'PATCH'], $uri, $action);
    }

    public function delete(string $uri, mixed $action): Route
    {
        return $this->add(['DELETE'], $uri, $action);
    }

    public function add(array $methods, string $uri, mixed $action): Route
    {
        $prefix = '';
        $middleware = [];
        foreach ($this->groups as $group) {
            $prefix .= '/' . trim($group['prefix'] ?? '', '/');
            foreach ($group['middleware'] ?? [] as $m) {
                $middleware[] = $m;
            }
        }
        $full = '/' . trim(preg_replace('#/+#', '/', $prefix . '/' . trim($uri, '/')), '/');

        $route = new Route($methods, $full, $action);
        $route->middleware(...$middleware);
        $this->routes[] = $route;
        return $route;
    }

    public function group(array $attributes, callable $callback): void
    {
        $this->groups[] = $attributes;
        $callback($this);
        array_pop($this->groups);
    }

    /** Déclare les 7 routes CRUD d'une ressource protégées par permissions « {perm}.{action} ». */
    public function resource(string $uri, string $controller, string $permission): void
    {
        $uri = rtrim($uri, '/');
        $this->get($uri, [$controller, 'index'])->middleware("can:$permission.view");
        $this->get("$uri/create", [$controller, 'create'])->middleware("can:$permission.create");
        $this->post($uri, [$controller, 'store'])->middleware("can:$permission.create");
        $this->get("$uri/{id}", [$controller, 'show'])->middleware("can:$permission.view");
        $this->get("$uri/{id}/edit", [$controller, 'edit'])->middleware("can:$permission.edit");
        $this->put("$uri/{id}", [$controller, 'update'])->middleware("can:$permission.edit");
        $this->delete("$uri/{id}", [$controller, 'destroy'])->middleware("can:$permission.delete");
    }

    /** Vrai si une page (méthode GET) existe à cette adresse. */
    public function hasGet(string $path): bool
    {
        foreach ($this->routes as $route) {
            if (in_array('GET', $route->methods, true) && preg_match($route->regex(), $path)) {
                return true;
            }
        }
        return false;
    }

    public function dispatch(Request $request): Response
    {
        $methodNotAllowed = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route->regex(), $request->path, $matches)) {
                continue;
            }
            if (!in_array($request->method, $route->methods, true)) {
                $methodNotAllowed = true;
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = ($key === 'id' || str_ends_with($key, 'Id')) ? (int) $value : $value;
                }
            }
            $request->setRouteParams($params);

            return $this->runPipeline(
                array_merge($this->global, $route->middleware),
                $request,
                fn (Request $req): Response => $this->callAction($route->action, $req, $params)
            );
        }

        throw new HttpException($methodNotAllowed ? 405 : 404);
    }

    private function runPipeline(array $middleware, Request $request, Closure $core): Response
    {
        $next = $core;
        foreach (array_reverse($middleware) as $definition) {
            [$name, $args] = array_pad(explode(':', $definition, 2), 2, null);
            $class = self::ALIASES[$name] ?? $name;
            $arguments = $args !== null ? explode(',', $args) : [];
            $next = static fn (Request $req): Response => (new $class())->handle($req, $next, ...$arguments);
        }
        return $next($request);
    }

    private function callAction(mixed $action, Request $request, array $params): Response
    {
        if ($action instanceof Closure) {
            $result = $action($request, ...array_values($params));
        } else {
            [$class, $method] = $action;
            $result = (new $class())->{$method}($request, ...array_values($params));
        }
        return $result instanceof Response ? $result : new Response((string) $result);
    }
}
