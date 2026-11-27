<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Traduction automatique des textes du site (français → langue choisie) au moyen d'une API
 * officielle : DeepL, Google Cloud Translation ou LibreTranslate (voir config/translate.php).
 * Chaque texte traduit est mis en cache sur le serveur (storage/cache/i18n) : une phrase
 * n'est traduite qu'une seule fois, puis servie instantanément à tous les visiteurs.
 */
final class Translator
{
    public const LANGS = ['en' => 'English', 'es' => 'Español', 'pt' => 'Português', 'de' => 'Deutsch', 'it' => 'Italiano', 'ar' => 'العربية', 'zh-CN' => '中文'];

    /** Codes de langue attendus par DeepL. */
    private const DEEPL = ['en' => 'EN-GB', 'es' => 'ES', 'pt' => 'PT-PT', 'de' => 'DE', 'it' => 'IT', 'ar' => 'AR', 'zh-CN' => 'ZH'];

    public static function enabled(): bool
    {
        $provider = (string) config('translate.provider', '');
        return match ($provider) {
            'deepl', 'google' => (string) config('translate.key', '') !== '',
            'libretranslate'  => (string) config('translate.url', '') !== '',
            default           => false,
        };
    }

    /**
     * @param string[] $texts
     * @return array{0: string[], 1: bool} traductions dans le même ordre, et indicateur de réussite complète
     */
    public static function translate(array $texts, string $lang): array
    {
        if (!isset(self::LANGS[$lang]) || !self::enabled()) {
            return [$texts, false];
        }
        $dir = BASE_PATH . '/storage/cache/i18n/' . $lang;
        $out = [];
        $missing = [];
        foreach ($texts as $i => $text) {
            $file = $dir . '/' . md5($text) . '.txt';
            if (is_file($file)) {
                $out[$i] = (string) file_get_contents($file);
            } else {
                $missing[$i] = $text;
            }
        }

        $ok = true;
        foreach (array_chunk($missing, 40, true) as $batch) {
            $result = self::fetch(array_values($batch), $lang);
            if ($result === null || count($result) !== count($batch)) {
                $ok = false;
                foreach ($batch as $i => $text) {
                    $out[$i] = $text; // service indisponible : on laisse le texte d'origine
                }
                continue;
            }
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            foreach (array_keys($batch) as $k => $i) {
                $out[$i] = $result[$k];
                @file_put_contents($dir . '/' . md5($batch[$i]) . '.txt', $result[$k], LOCK_EX);
            }
        }

        ksort($out);
        return [array_values($out), $ok];
    }

    /** @return string[]|null */
    private static function fetch(array $texts, string $lang): ?array
    {
        $key = (string) config('translate.key', '');
        switch ((string) config('translate.provider', '')) {
            case 'deepl':
                $host = str_ends_with($key, ':fx') ? 'https://api-free.deepl.com' : 'https://api.deepl.com';
                $body = http_build_query(['source_lang' => 'FR', 'target_lang' => self::DEEPL[$lang], 'tag_handling' => 'html']);
                foreach ($texts as $t) {
                    $body .= '&text=' . rawurlencode($t);
                }
                $data = self::post($host . '/v2/translate', $body, ['Authorization: DeepL-Auth-Key ' . $key]);
                $list = array_column($data['translations'] ?? [], 'text');
                break;

            case 'google':
                $body = http_build_query(['source' => 'fr', 'target' => $lang, 'format' => 'html']);
                foreach ($texts as $t) {
                    $body .= '&q=' . rawurlencode($t);
                }
                $data = self::post('https://translation.googleapis.com/language/translate/v2?key=' . rawurlencode($key), $body);
                $list = array_column($data['data']['translations'] ?? [], 'translatedText');
                break;

            case 'libretranslate':
                $payload = json_encode(['q' => $texts, 'source' => 'fr', 'target' => $lang === 'zh-CN' ? 'zh' : $lang, 'format' => 'html', 'api_key' => $key]);
                $data = self::post(rtrim((string) config('translate.url'), '/') . '/translate', (string) $payload, ['Content-Type: application/json']);
                $list = $data['translatedText'] ?? [];
                $list = is_array($list) ? $list : [$list];
                break;

            default:
                return null;
        }

        if ($list === [] || $list === null) {
            return null;
        }
        return array_map(static fn ($s) => html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $list);
    }

    private static function post(string $url, string $body, array $headers = []): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 15,
        ]);
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($raw === false || $code < 200 || $code >= 300) {
            return null;
        }
        $data = json_decode((string) $raw, true);
        return is_array($data) ? $data : null;
    }
}
