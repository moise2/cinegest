<?php

declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

final class ErrorHandler
{
    /** Fichier dont la présence active le mode maintenance (php bin/console down / up). */
    public const MAINTENANCE_FILE = '/storage/framework/down';

    /**
     * Catalogue des erreurs : surtitre, titre, message, icône Phosphor.
     * Le ton reprend l'univers du cinéma sans nuire à la clarté.
     */
    private const PAGES = [
        400 => ['Requête invalide', 'Prise ratée', "La demande envoyée n'a pas pu être comprise. Vérifiez l'adresse ou les informations saisies, puis réessayez.", 'warning-circle'],
        401 => ['Connexion requise', "Accès réservé à l'équipe", 'Cette page est réservée aux membres connectés. Identifiez-vous pour continuer.', 'sign-in'],
        403 => ['Accès refusé', 'Plateau fermé au public', "Vous n'avez pas les autorisations nécessaires pour accéder à cette page. Si vous pensez qu'il s'agit d'une erreur, contactez un administrateur.", 'lock-key'],
        404 => ['Page introuvable', 'Cette scène a été coupée au montage', "La page que vous cherchez n'existe pas, a été déplacée ou n'est plus publiée.", 'compass'],
        405 => ['Méthode non autorisée', 'Mauvaise entrée en scène', "Cette action n'est pas autorisée à cette adresse.", 'prohibit'],
        419 => ['Session expirée', 'Le clap de fin a sonné', "Par sécurité, votre formulaire a expiré après un long moment d'inactivité. Rechargez la page puis recommencez.", 'clock-counter-clockwise'],
        429 => ['Trop de tentatives', 'Pause entre deux prises', 'Vous avez effectué trop de tentatives en peu de temps. Patientez quelques minutes avant de réessayer.', 'hourglass-medium'],
        500 => ['Erreur interne', 'Incident technique sur le plateau', "Une erreur inattendue s'est produite de notre côté. Elle a été enregistrée et sera corrigée rapidement.", 'lightning'],
        503 => ['Maintenance en cours', 'Changement de décor', "Le site fait l'objet d'une courte maintenance pour vous offrir une meilleure expérience. Revenez dans quelques instants.", 'wrench'],
    ];

    private static bool $debug = false;

    public static function register(bool $debug): void
    {
        self::$debug = $debug;
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        // Filet de sécurité : erreurs fatales (mémoire, temps d'exécution…) qui échappent aux exceptions
        register_shutdown_function(static function (): void {
            $err = error_get_last();
            if ($err === null || !in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                return;
            }
            $e = new ErrorException($err['message'], 0, $err['type'], $err['file'], $err['line']);
            $ref = self::log($e);
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=utf-8');
            }
            echo self::fallback(500, self::PAGES[500][1], self::PAGES[500][2], $ref, self::$debug ? $e : null);
        });
    }

    /** Journalise l'erreur et renvoie sa référence courte (à communiquer au support). */
    public static function log(Throwable $e): string
    {
        $ref = strtoupper(bin2hex(random_bytes(4)));
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] [ref %s] %s: %s in %s:%d\n%s\n\n",
            date('Y-m-d H:i:s'),
            $ref,
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );
        @file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
        return $ref;
    }

    public static function isDown(): bool
    {
        return is_file(BASE_PATH . self::MAINTENANCE_FILE);
    }

    public static function render(int $status, string $message = '', ?Throwable $e = null, ?Request $request = null, ?string $ref = null): Response
    {
        [$label, $title, $default, $icon] = self::PAGES[$status]
            ?? ['Erreur', 'Une erreur est survenue', 'Une erreur est survenue. Réessayez dans un instant.', 'warning-circle'];
        $message = $message !== '' ? $message : $default;

        if ($request?->wantsJson()) {
            return Response::json(array_filter(['message' => $message, 'reference' => $ref]), $status);
        }

        $debug = (bool) Config::get('app.debug', false) && $e !== null;
        $isAdmin = $request !== null && str_starts_with($request->path, '/admin');

        try {
            $html = View::make('errors/error', [
                'status'  => $status,
                'label'   => $label,
                'title'   => $title,
                'message' => $message,
                'icon'    => $icon,
                'ref'     => $ref,
                'isAdmin' => $isAdmin,
                'path'    => $request?->path ?? '/',
                'debug'   => $debug ? $e : null,
            ]);
        } catch (Throwable) {
            $html = self::fallback($status, $title, $message, $ref, $debug ? $e : null);
        }

        $response = new Response($html, $status);
        if ($status === 503 || $status === 429) {
            $response = $response->withHeader('Retry-After', '300');
        }
        return $response;
    }

    /** Page minimale autonome (sans vue ni base de données), utilisée en dernier recours. */
    private static function fallback(int $status, string $title, string $message, ?string $ref, ?Throwable $e): string
    {
        $h = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        return '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="robots" content="noindex"><title>' . $status . ' · ' . $h($title) . '</title>'
            . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:Poppins,system-ui,sans-serif;background:#f4f6fb;color:#101522;text-align:center;padding:24px}'
            . 'b{display:block;font-size:clamp(5rem,18vw,9rem);font-weight:700;letter-spacing:-.06em;line-height:1;background:linear-gradient(110deg,#e5484d,#3461e8);-webkit-background-clip:text;background-clip:text;color:transparent}'
            . 'h1{font-size:1.5rem;margin:.4em 0}p{color:#5b6475;max-width:460px;margin:0 auto 1.4em;line-height:1.6}'
            . 'a{display:inline-block;padding:.8em 1.4em;border-radius:12px;background:#101522;color:#fff;text-decoration:none}small{display:block;margin-top:1.4em;color:#8692a6}'
            . 'pre{text-align:left;max-width:900px;margin:2em auto 0;white-space:pre-wrap;font-size:.75rem;background:#fff;padding:16px;border-radius:12px}</style></head>'
            . '<body><main><b>' . $status . '</b><h1>' . $h($title) . '</h1><p>' . $h($message) . '</p><a href="">Réessayer</a>'
            . ($ref ? '<small>Référence : ' . $h($ref) . '</small>' : '')
            . ($e ? '<pre>' . $h((string) $e) . '</pre>' : '')
            . '</main></body></html>';
    }
}
