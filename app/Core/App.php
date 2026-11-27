<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use Throwable;

final class App
{
    private static ?App $instance = null;
    public Router $router;
    private ?Request $request = null;

    public function __construct()
    {
        self::$instance = $this;
        $this->router = new Router();
    }

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    public function request(): ?Request
    {
        return $this->request;
    }

    public function handle(Request $request): Response
    {
        $this->request = $request;

        // Mode maintenance : le site public affiche la page 503, l'équipe garde l'accès au back-office
        if (ErrorHandler::isDown() && !preg_match('#^/(admin|connexion|deconnexion)(/|$)#', $request->path)) {
            return ErrorHandler::render(503, '', null, $request);
        }

        try {
            $router = $this->router;
            require BASE_PATH . '/routes/web.php';
            require BASE_PATH . '/routes/admin.php';
            return $router->dispatch($request);
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return Response::json(['message' => 'Données invalides.', 'errors' => $e->errors], 422);
            }
            Session::flash('_errors', $e->errors);
            Session::flash('_old', $e->old);
            Session::flash('error', 'Veuillez corriger les erreurs signalées dans le formulaire.');
            // Sans page d'origine (navigateur qui masque le « Referer »), on revient au formulaire concerné
            return Response::redirect(previous_url($this->formFallback(rtrim($request->path, '/'))));
        } catch (HttpException $e) {
            return ErrorHandler::render($e->status, $e->getMessage(), null, $request);
        } catch (Throwable $e) {
            $ref = ErrorHandler::log($e);
            return ErrorHandler::render(500, '', $e, $request, $ref);
        }
    }

    /**
     * Page à rouvrir après un formulaire refusé, quand le navigateur n'indique pas la page d'origine :
     * le formulaire d'édition / de création correspondant, sinon la page existante la plus proche.
     */
    private function formFallback(string $path): string
    {
        $candidates = [];
        if (preg_match('#/\d+$#', $path)) {
            $candidates[] = $path . '/edit';
        }
        $candidates[] = $path . '/create';
        for ($p = $path; $p !== ''; $p = (string) substr($p, 0, (int) strrpos($p, '/'))) {
            $candidates[] = $p;
        }
        foreach ($candidates as $candidate) {
            if ($candidate !== '' && $this->router->hasGet($candidate)) {
                return $candidate;
            }
        }
        return '/';
    }

    public function run(): void
    {
        Session::start();
        $this->handle(Request::capture())->send();
    }
}
