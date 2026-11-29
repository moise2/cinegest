<?php

/**
 * Portraits illustrés des acteurs (SVG en aplats, style éditorial « sans visage »), propres à chaque acteur.
 * Ne remplace pas une photo déjà téléversée. Usage : php bin/portraits.php [--force]
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/bootstrap.php';
restore_error_handler();

use App\Core\Database;

$force = in_array('--force', $argv, true);
$dir = BASE_PATH . '/public/uploads/acteurs';
@mkdir($dir, 0775, true);

$backgrounds = [['#f3d9c4', '#e9b996'], ['#d8e2f4', '#a9bde6'], ['#e4dcf2', '#c2b1e3'], ['#d5ece3', '#9fd3bf'], ['#f6e3b4', '#ecc56d'], ['#f4d3d6', '#e7a2a9'], ['#dfe7e9', '#b7c7cc']];
$skins = ['#5b3a29', '#6f4430', '#7d4f36', '#8a5a3c', '#9b6744', '#a8754f', '#4a2e21', '#c08a62'];
$hairColors = ['#16110e', '#241913', '#2e2019', '#1b1b1f'];
$clothes = ['#1f2a44', '#8c2436', '#2f5d50', '#3461e8', '#e5484d', '#3b3355', '#c8792c', '#101522', '#5a6b7c', '#7a5cf0'];
$styles = ['short', 'afro', 'locs', 'shaved', 'twists', 'top', 'wrap'];

function pick(array $list, int $seed, int $salt): mixed
{
    return $list[abs(crc32($seed . '-' . $salt)) % count($list)];
}

function portrait(int $seed, array $bgs, array $skins, array $hairs, array $clothes, array $styles): string
{
    [$bg1, $bg2] = pick($bgs, $seed, 1);
    $skin = pick($skins, $seed, 2);
    $hair = pick($hairs, $seed, 3);
    $cloth = pick($clothes, $seed, 4);
    $style = pick($styles, $seed, 5);
    $collar = pick(['crew', 'open', 'turtle'], $seed, 6);
    $shade = 'rgba(0,0,0,.14)';

    $h = '';
    switch ($style) {
        case 'afro':
            $h = '<circle cx="100" cy="74" r="50" fill="' . $hair . '"/>';
            break;
        case 'locs':
            $h = '<path d="M52 82c0-34 21-52 48-52s48 18 48 52v62h-14V96H66v48H52z" fill="' . $hair . '"/>'
                . '<path d="M62 100v52M74 104v50M126 104v50M138 100v52" stroke="' . $hair . '" stroke-width="9" stroke-linecap="round"/>';
            break;
        case 'twists':
            $h = '<path d="M58 78c0-30 18-46 42-46s42 16 42 46v8H58z" fill="' . $hair . '"/>';
            for ($i = 0; $i < 7; $i++) {
                $h .= '<circle cx="' . (62 + $i * 13) . '" cy="' . (44 + ($i % 2) * 6) . '" r="9" fill="' . $hair . '"/>';
            }
            break;
        case 'top':
            $h = '<path d="M62 74c0-26 16-44 38-44s38 18 38 44v6H62z" fill="' . $hair . '"/><ellipse cx="100" cy="30" rx="20" ry="16" fill="' . $hair . '"/>';
            break;
        case 'wrap':
            $wrap = pick(['#e5484d', '#e8a317', '#2f5d50', '#3461e8', '#8c2436'], $seed, 7);
            $h = '<path d="M56 78c0-34 20-54 44-54s44 20 44 54c0 4-2 6-6 6H62c-4 0-6-2-6-6z" fill="' . $wrap . '"/>'
                . '<path d="M100 24c18 6 34 2 40-10 6 14-4 30-22 32" fill="' . $wrap . '"/>'
                . '<path d="M62 62c24-10 52-10 76 0" stroke="rgba(255,255,255,.35)" stroke-width="3" fill="none"/>';
            break;
        case 'shaved':
            $h = '<path d="M64 80c0-26 16-42 36-42s36 16 36 42" fill="' . $hair . '" opacity=".55"/>';
            break;
        default:
            $h = '<path d="M60 80c0-30 18-48 40-48s40 18 40 48v4h-6c-2-16-14-26-34-26s-32 10-34 26h-6z" fill="' . $hair . '"/>';
    }
    $neck = $collar === 'turtle'
        ? '<rect x="84" y="118" width="32" height="34" rx="10" fill="' . $cloth . '"/>'
        : '<rect x="86" y="116" width="28" height="30" fill="' . $skin . '"/><rect x="86" y="116" width="28" height="12" fill="' . $shade . '"/>';
    $neckline = match ($collar) {
        'open'  => '<path d="M84 150l16 22 16-22" fill="' . $skin . '"/><path d="M80 148l20 28 20-28" fill="none" stroke="rgba(255,255,255,.25)" stroke-width="3"/>',
        'crew'  => '<path d="M82 150c6 10 30 10 36 0" fill="none" stroke="rgba(255,255,255,.22)" stroke-width="4"/>',
        default => '',
    };

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" role="img" aria-label="Portrait illustré">'
        . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $bg1 . '"/><stop offset="1" stop-color="' . $bg2 . '"/></linearGradient></defs>'
        . '<rect width="200" height="200" fill="url(#g)"/>'
        . '<circle cx="164" cy="38" r="54" fill="#fff" opacity=".18"/>'
        . ($style === 'afro' || $style === 'locs' ? $h : '')
        . $neck
        . '<path d="M30 200c4-36 30-58 70-58s66 22 70 58z" fill="' . $cloth . '"/>'
        . $neckline
        . '<ellipse cx="60" cy="88" rx="7" ry="10" fill="' . $skin . '"/><ellipse cx="140" cy="88" rx="7" ry="10" fill="' . $skin . '"/>'
        . '<ellipse cx="100" cy="84" rx="38" ry="44" fill="' . $skin . '"/>'
        . '<path d="M100 40c-21 0-38 19-38 44 0 12 4 23 11 31-4-8-5-18-3-28 4-22 16-36 30-36z" fill="rgba(255,255,255,.08)"/>'
        . '<path d="M138 84c0 25-17 44-38 44 14-6 24-24 24-44 0-14-4-26-12-34 15 6 26 20 26 34z" fill="' . $shade . '"/>'
        . ($style !== 'afro' && $style !== 'locs' ? $h : '')
        . '</svg>';
}

$n = 0;
foreach (Database::select('SELECT id, photo FROM acteurs ORDER BY id') as $a) {
    if (!$force && !empty($a['photo']) && !str_contains((string) $a['photo'], 'portrait-')) {
        continue; // une vraie photo a été téléversée
    }
    $path = 'uploads/acteurs/portrait-' . $a['id'] . '.svg';
    file_put_contents(BASE_PATH . '/public/' . $path, portrait((int) $a['id'] * 7919, $backgrounds, $skins, $hairColors, $clothes, $styles));
    Database::execute('UPDATE acteurs SET photo = ? WHERE id = ?', [$path, (int) $a['id']]);
    $n++;
}
echo "OK  $n portrait(s) illustré(s).\n";
