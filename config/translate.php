<?php

/**
 * Traduction automatique du site public.
 *
 * Fournisseurs officiels pris en charge (clé d'API à indiquer dans .env) :
 *  - deepl          : DeepL API (offre gratuite jusqu'à 500 000 caractères/mois — clé se terminant par « :fx »)
 *  - google         : Google Cloud Translation (v2)
 *  - libretranslate : instance LibreTranslate (auto-hébergée ou publique)
 * Sans fournisseur configuré, le sélecteur de langue n'est pas affiché.
 */
return [
    'provider' => strtolower((string) env('TRANSLATE_PROVIDER', '')),
    'key'      => (string) env('TRANSLATE_KEY', ''),
    'url'      => (string) env('TRANSLATE_URL', ''), // LibreTranslate uniquement
];
