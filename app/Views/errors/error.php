<?php
/**
 * Page d'erreur unique (400, 401, 403, 404, 405, 419, 429, 500, 503…), adaptée à chaque code.
 * @var int $status @var string $label @var string $title @var string $message @var string $icon
 * @var ?string $ref @var bool $isAdmin @var string $path @var ?\Throwable $debug
 */
$appName = (string) config('app.name');
$home = url($isAdmin ? '/admin' : '/');
$back = previous_url();
$logged = (bool) auth();
$digits = str_split((string) $status);

// Boutons selon la situation
$actions = [];
switch ($status) {
    case 401:
        $actions[] = ['Se connecter', url('/connexion'), 'log-in', 'dark'];
        $actions[] = ["Retour à l'accueil", url('/'), null, 'ghost'];
        break;
    case 403:
        $actions[] = [$isAdmin ? 'Tableau de bord' : "Retour à l'accueil", $home, 'home', 'dark'];
        $actions[] = $logged ? ['Page précédente', $back, null, 'ghost'] : ['Se connecter', url('/connexion'), null, 'ghost'];
        break;
    case 419:
        $actions[] = ['Recharger la page', $back, 'refresh', 'dark'];
        $actions[] = [$isAdmin ? 'Tableau de bord' : "Retour à l'accueil", $home, null, 'ghost'];
        break;
    case 429:
        $actions[] = ['Page précédente', $back, null, 'dark'];
        $actions[] = ["Retour à l'accueil", url('/'), null, 'ghost'];
        break;
    case 500:
        $actions[] = ['Réessayer', url($path), 'refresh', 'dark'];
        $actions[] = [$isAdmin ? 'Tableau de bord' : "Retour à l'accueil", $home, null, 'ghost'];
        break;
    case 503:
        $actions[] = ['Réessayer', url($path), 'refresh', 'dark'];
        $actions[] = ['Espace pro', url('/connexion'), null, 'ghost'];
        break;
    default:
        $actions[] = [$isAdmin ? 'Tableau de bord' : "Retour à l'accueil", $home, 'home', 'dark'];
        $actions[] = ['Page précédente', $back, null, 'ghost'];
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#f2f3f6">
    <title><?= (int) $status ?> · <?= e($label) ?> — <?= e($appName) ?></title>
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="err-body is-<?= (int) $status ?>">
<header class="err-top">
    <a class="brand" href="<?= e(url('/')) ?>"><span class="brand-mark"><?= logo_mark() ?></span><span class="notranslate" translate="no">Cinégest<i>.</i></span></a>
    <?php if ($status !== 503): ?>
        <a class="err-top-link" href="<?= e(url($logged ? '/admin' : '/connexion')) ?>"><?= e($logged ? 'Mon espace' : 'Espace pro') ?></a>
    <?php endif ?>
</header>

<main class="err-main">
    <span class="err-badge" aria-hidden="true"><?= ph_icon($icon) ?></span>
    <p class="err-kicker">Erreur <?= (int) $status ?> · <?= e($label) ?></p>

    <div class="err-code" aria-hidden="true">
        <?php foreach ($digits as $i => $d): ?><span style="--i:<?= $i ?>"><?= e($d) ?></span><?php endforeach ?>
    </div>

    <h1><?= e($title) ?></h1>
    <p class="err-msg"><?= e($message) ?></p>

    <?php if ($status === 404 && !$isAdmin): ?>
        <form class="err-search" action="<?= e(url('/recherche')) ?>" method="get" role="search">
            <?= icon('search') ?>
            <input type="search" name="q" placeholder="Rechercher un film, un acteur, un lieu…" aria-label="Rechercher" autocomplete="off">
            <button type="submit">Rechercher</button>
        </form>
        <nav class="err-links" aria-label="Suggestions">
            <a href="<?= e(url('/films')) ?>"><?= icon('film') ?> Films</a>
            <a href="<?= e(url('/films?statut=en_tournage')) ?>"><?= icon('video') ?> En tournage</a>
            <a href="<?= e(url('/acteurs')) ?>"><?= icon('users') ?> Acteurs</a>
            <a href="<?= e(url('/lieux')) ?>"><?= icon('map-pin') ?> Lieux de tournage</a>
        </nav>
    <?php endif ?>

    <?php if ($status === 503): ?>
        <div class="err-progress" aria-hidden="true"><span></span></div>
    <?php endif ?>

    <div class="err-actions">
        <?php foreach ($actions as [$text, $href, $ico, $style]): ?>
            <a class="<?= $style === 'dark' ? 'btn fan-btn-dark' : 'fan-btn-ghost' ?>" href="<?= e($href) ?>"><?= $ico ? icon($ico) . ' ' : '' ?><?= e($text) ?></a>
        <?php endforeach ?>
    </div>

    <?php if ($ref): ?>
        <p class="err-ref">Référence de l'incident : <code><?= e($ref) ?></code> — communiquez-la au support si le problème persiste.</p>
    <?php endif ?>

    <?php if ($debug): ?>
        <details class="err-debug" open>
            <summary><?= e($debug::class) ?> — mode débogage</summary>
            <pre><strong><?= e($debug->getMessage()) ?></strong>

<?= e($debug->getFile()) ?>:<?= (int) $debug->getLine() ?>

<?= e($debug->getTraceAsString()) ?></pre>
        </details>
    <?php endif ?>
</main>

<footer class="err-foot">© <?= date('Y') ?> <?= e($appName) ?></footer>
</body>
</html>
