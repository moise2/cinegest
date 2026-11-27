<?php

declare(strict_types=1);

namespace App\Core;

/**
 * En-têtes de sécurité HTTP + nonce CSP par requête.
 */
final class Security
{
    private static ?string $nonce = null;

    public static function nonce(): string
    {
        return self::$nonce ??= base64_encode(random_bytes(16));
    }

    /** Vrai si le visiteur a choisi une langue étrangère et qu'aucune API de traduction n'est configurée. */
    public static function googleTranslateActive(): bool
    {
        $lang = (string) ($_COOKIE['cg-lang'] ?? 'fr');
        return $lang !== 'fr' && $lang !== '' && !\App\Support\Translator::enabled();
    }

    public static function headers(): array
    {
        $nonce = self::nonce();

        // Traducteur Google (mode sans clé d'API) : ses scripts ne sont autorisés que pour le visiteur
        // qui a choisi une autre langue que le français ; tous les autres gardent la politique stricte.
        $gt = self::googleTranslateActive();
        $gScript = $gt ? " 'unsafe-eval' 'sha256-R6kjt5FwTd5vAw94Q08NLDZsSaGTzg4NsdIfKtECSp0=' https://translate.google.com https://translate.googleapis.com https://translate-pa.googleapis.com https://www.gstatic.com" : '';
        $gStyle = $gt ? ' https://www.gstatic.com https://translate.googleapis.com' : '';
        $gConnect = $gt ? ' https://translate.googleapis.com https://translate-pa.googleapis.com' : '';
        // Le traducteur crée un cadre interne pointant sur la page elle-même : 'self' doit être autorisé
        $gFrame = $gt ? " 'self' https://translate.google.com" : '';

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' https://cdn.jsdelivr.net{$gScript}",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com{$gStyle}",
            "font-src 'self' https://fonts.gstatic.com data:",
            "img-src 'self' data: blob: https:",
            "connect-src 'self'{$gConnect}",
            "frame-src https://www.youtube-nocookie.com https://player.vimeo.com{$gFrame}",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
        ]);

        $headers = [
            'X-Frame-Options'         => 'SAMEORIGIN',
            'X-Content-Type-Options'  => 'nosniff',
            'Referrer-Policy'         => 'strict-origin-when-cross-origin',
            'Permissions-Policy'      => 'camera=(), microphone=(), geolocation=()',
            'Content-Security-Policy' => $csp,
        ];

        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        return $headers;
    }
}
