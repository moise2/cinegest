<?php
/** @var \App\Core\View $this */
$appName = (string) config('app.name');
// Les sections sont déjà échappées par les vues.
$pageTitle = $this->has('title') ? trim($this->section('title')) . ' — ' . e($appName) : e($appName) . ' — Films, acteurs et lieux de tournage';
$description = $this->has('description')
    ? trim($this->section('description'))
    : e($appName . ' présente toutes ses productions cinématographiques : films sortis, en tournage et à venir, avec leur distribution, leurs scènes et leurs lieux de tournage.');

$path = current_path();
$statut = (string) (request()?->query('statut', '') ?? '');
$menu = [
    ['/', 'Accueil', 'home', $path === '/'],
    ['/films', 'Films', 'film', $path === '/films' && $statut === '' || str_starts_with($path, '/films/')],
    ['/series', 'Séries', 'layers', is_active('/series')],
    ['/acteurs', 'Acteurs', 'users', is_active('/acteurs')],
    ['/lieux', 'Lieux de tournage', 'map-pin', is_active('/lieux')],
    ['/a-propos', 'À propos', 'info', is_active('/a-propos')],
];
$discover = [
    ['/films?statut=en_tournage', 'En tournage', 'video', $path === '/films' && $statut === 'en_tournage'],
    ['/films?statut=post_production', 'Post-production', 'layers', $path === '/films' && $statut === 'post_production'],
    ['/films?statut=en_preparation', 'Prochainement', 'calendar', $path === '/films' && $statut === 'en_preparation'],
];
// Équipe → back-office ; membre (Lecteur) → espace personnel du site public
$isStaff = auth() && \App\Core\Auth::isStaff();
$proUrl = url(!auth() ? '/connexion' : ($isStaff ? (can('dashboard.view') ? '/admin' : '/admin/profil') : '/mon-compte'));
$proLabel = 'Espace pro'; // chacun est dirigé vers son contenu selon son profil
$news = \App\Models\Film::news(7);
$brand = '<span class="brand-mark">' . logo_mark() . '</span><span class="notranslate" translate="no">Cinégest<i>.</i></span>';
?>
<!doctype html>
<html lang="fr" data-sw="<?= e(url('sw.js')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= $pageTitle ?></title>
    <meta name="description" content="<?= $description ?>">
    <meta name="theme-color" content="#f2f5fa">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <?= session_tags() ?>
    <meta property="og:title" content="<?= $pageTitle ?>">
    <meta property="og:description" content="<?= $description ?>">
    <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
    <link rel="apple-touch-icon" href="<?= e(asset('img/icon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body id="top">
<a href="#contenu" class="skip">Aller au contenu</a>
<div class="progress" data-progress aria-hidden="true"></div>

<aside class="side" id="menu" aria-label="Navigation">
    <button class="side-close" type="button" data-drawer-close aria-label="Fermer le menu"><span></span><span></span></button>
    <a href="<?= e(url('/')) ?>" class="brand" aria-label="<?= e($appName) ?>, accueil"><?= $brand ?></a>

    <div class="side-title">Menu</div>
    <?php foreach ($menu as [$href, $label, $ico, $active]): ?>
        <a href="<?= e(url($href)) ?>" class="side-link <?= $active ? 'active' : '' ?>"><?= icon($ico) ?><?= e($label) ?></a>
    <?php endforeach ?>

    <div class="side-title">Découvrir</div>
    <?php foreach ($discover as [$href, $label, $ico, $active]): ?>
        <a href="<?= e(url($href)) ?>" class="side-link <?= $active ? 'active' : '' ?>"><?= icon($ico) ?><?= e($label) ?></a>
    <?php endforeach ?>

    <div class="side-card" style="margin-top:28px">
        <div class="side-card-ico"><?= icon('heart') ?></div>
        <strong><?= \App\Core\Auth::check() ? 'Mon espace' : 'Votre liste de films' ?></strong>
        <p><?= \App\Core\Auth::check() ? 'Vos films et acteurs favoris, leurs tournages et leurs sorties.' : 'Enregistrez vos films et acteurs préférés pour suivre leur actualité.' ?></p>
        <a href="<?= e(\App\Core\Auth::check() ? (\App\Core\Auth::isStaff() ? url('/admin') : url('/mon-compte')) : url('/connexion')) ?>" class="btn btn-sm btn-block"><?= \App\Core\Auth::check() ? (\App\Core\Auth::isStaff() ? 'Espace pro' : 'Mon compte') : 'Se connecter' ?></a>
    </div>
</aside>
<div class="drawer-backdrop" data-drawer-close></div>

<div class="app">
    <header class="topbar" data-header>
        <button class="burger" type="button" data-drawer-open aria-label="Ouvrir le menu" aria-controls="menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
        <a href="<?= e(url('/')) ?>" class="brand"><?= $brand ?></a>
        <nav class="topnav" aria-label="Navigation principale">
            <?php foreach ($menu as [$href, $label, , $active]): ?>
                <a href="<?= e(url($href)) ?>" class="<?= $active ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach ?>
        </nav>
        <!-- Recherche : un bandeau s'ouvre sous l'en-tête au clic sur la loupe -->
        <form class="tsearch" action="<?= e(url('/recherche')) ?>" method="get" role="search" data-tsearch aria-hidden="true">
            <div class="tsearch-in">
                <div class="tsearch-field ms-chips" id="ts-genres">
                    <?= icon('search') ?>
                    <input type="search" name="q" class="ms-input" placeholder="Rechercher un film, un acteur, un lieu…" value="<?= e(is_active('/recherche') ? (string) request()?->query('q', '') : '') ?>" aria-label="Rechercher" autocomplete="off" tabindex="-1">
                </div>
                <?= $this->insert('front/partials/multiselect', [
                    'name' => 'genres[]', 'label' => 'Catégories', 'chips' => 'ts-genres', 'search' => 'Rechercher une catégorie…', 'apply' => '',
                    'options' => genre_options(),
                    'selected' => is_active('/recherche') ? (array) (request()?->query('genres', []) ?: []) : [],
                ]) ?>
                <button type="submit" class="tsearch-go" tabindex="-1">Rechercher</button>
                <button type="button" class="tsearch-close" data-tsearch-close aria-label="Fermer la recherche" tabindex="-1"><?= icon('x') ?></button>
            </div>
            <p class="tsearch-hint"><kbd>Entrée</kbd> pour lancer la recherche · <kbd>Échap</kbd> pour fermer</p>
        </form>
        <div class="top-end">
            <button class="icon-btn tsearch-btn" type="button" data-tsearch-toggle aria-label="Rechercher" aria-expanded="false"><?= icon('search') ?></button>
            <div class="lang notranslate" data-lang data-lang-mode="<?= \App\Support\Translator::enabled() ? 'api' : 'google' ?>" data-lang-url="<?= e(url('/traduction')) ?>" translate="no">
                <button class="icon-btn lang-btn" type="button" data-lang-toggle aria-label="Langue du site" aria-haspopup="true" aria-expanded="false">
                    <?= icon('globe') ?><span data-lang-current>FR</span>
                </button>
                <div class="lang-pop" role="menu" aria-label="Choisir la langue">
                    <div class="lang-head"><strong>Langue</strong><small>Traduction automatique</small></div>
                    <?php foreach (['fr' => 'Français'] + \App\Support\Translator::LANGS as $code => $label): ?>
                        <button type="button" role="menuitemradio" class="lang-item" data-lang-set="<?= e($code) ?>">
                            <span class="lang-code"><?= e(strtoupper(substr($code, 0, 2))) ?></span><span><?= e($label) ?></span><?= icon('check') ?>
                        </button>
                    <?php endforeach ?>
                    <p class="lang-note">Traduction automatique : le texte des pages est traduit à la volée et peut comporter des imprécisions.</p>
                </div>
            </div>
            <div class="notif" data-news>
                <button class="icon-btn" type="button" data-news-toggle aria-label="Actualités" aria-expanded="false">
                    <?= icon('bell') ?><span class="badge-dot" data-news-count <?= $news ? '' : 'hidden' ?>><?= count($news) > 9 ? '9+' : count($news) ?></span>
                </button>
                <div class="notif-pop" role="dialog" aria-label="Actualités">
                    <div class="notif-head">
                        <div><strong>Actualités</strong><small data-news-summary><?= $news ? count($news) . ' nouveauté' . (count($news) > 1 ? 's' : '') . ' à découvrir' : 'Vous êtes à jour' ?></small></div>
                        <?php if ($news): ?><button type="button" class="btn btn-xs btn-light" data-news-read data-endpoint="<?= e(url('/actualites/vu')) ?>">Tout lu</button><?php endif ?>
                    </div>
                    <div class="notif-list">
                        <?php foreach ($news as $n): ?>
                            <a class="notif-item unread" href="<?= e($n['url']) ?>" data-key="<?= e($n['key']) ?>">
                                <?= $this->insert('front/partials/art', ['seed' => $n['film']['titre'], 'image' => $n['film']['affiche'], 'kicker' => null, 'title' => null, 'foot' => null, 'class' => '']) ?>
                                <span><span class="kind"><?= e($n['kind']) ?></span><strong><?= e($n['title']) ?></strong><span class="text"><?= e($n['text']) ?></span></span>
                            </a>
                        <?php endforeach ?>
                        <p class="muted notif-empty" style="padding:16px;text-align:center" <?= $news ? 'hidden' : '' ?>>Vous avez tout vu. Les prochaines nouveautés apparaîtront ici.</p>
                    </div>
                    <a class="notif-foot" href="<?= e(url('/films')) ?>">Voir tout le catalogue</a>
                </div>
            </div>
            <?php if ($me = auth()): $first = explode(' ', trim((string) $me['name']))[0]; ?>
                <div class="acct" data-acct>
                    <button type="button" class="acct-btn" data-acct-toggle aria-haspopup="true" aria-expanded="false" aria-label="Mon espace">
                        <?= $this->insert('front/partials/avatar', ['person' => $me, 'size' => 'acct-avatar']) ?>
                        <span class="acct-name"><?= e($first) ?></span><?= icon('chevron-down') ?>
                    </button>
                    <div class="acct-pop" role="menu" aria-label="Mon espace">
                        <div class="acct-head">
                            <?= $this->insert('front/partials/avatar', ['person' => $me, 'size' => 'acct-avatar is-lg']) ?>
                            <div><strong><?= e($me['name']) ?></strong><small><?= e($me['email']) ?></small></div>
                        </div>
                        <a role="menuitem" href="<?= e(url('/mon-compte')) ?>"><?= icon('home') ?><span>Mon espace<small>Mes films, mes acteurs, mes informations</small></span></a>
                        <a role="menuitem" href="<?= e(url('/mon-compte?onglet=films')) ?>"><?= icon('film') ?><span>Mes films</span></a>
                        <a role="menuitem" href="<?= e(url('/mon-compte?onglet=acteurs')) ?>"><?= icon('users') ?><span>Mes acteurs</span></a>
                        <?php if ($isStaff): ?><a role="menuitem" class="is-pro" href="<?= e($proUrl) ?>"><?= icon('grid') ?><span>Espace pro<small>Gestion des productions</small></span></a><?php endif ?>
                        <form method="post" action="<?= e(url('/deconnexion')) ?>"><?= csrf_field() ?><button type="submit" role="menuitem"><?= icon('log-out') ?><span>Se déconnecter</span></button></form>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= e(url('/connexion')) ?>" class="btn btn-sm pro-btn"><?= icon('log-in') ?> Espace pro</a>
                <a href="<?= e(url('/connexion')) ?>" class="icon-btn login-ico" aria-label="Se connecter"><?= icon('user') ?></a>
            <?php endif ?>
        </div>
    </header>

    <?php $flashes = array_filter(['success' => flash('success'), 'error' => flash('error'), 'warning' => flash('warning')]); ?>
    <?php if ($flashes): ?>
        <div class="toasts" role="status">
            <?php foreach ($flashes as $type => $message): ?>
                <div class="toast <?= $type ?>"><?= icon($type === 'success' ? 'check-circle' : 'alert-triangle') ?><span><?= e($message) ?></span><button type="button" aria-label="Fermer"><?= icon('x') ?></button></div>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <main class="content" id="contenu">
        <?php if ($this->has('breadcrumb')): ?>
            <nav class="crumbs" aria-label="Fil d'Ariane"><ol><li><a href="<?= e(url('/')) ?>"><?= icon('home') ?><span>Accueil</span></a></li><?= $this->section('breadcrumb') ?></ol></nav>
        <?php endif ?>
        <?= $this->section('content') ?>

        <?php $footGenres = array_slice(\App\Models\Film::genres(), 0, 5); ?>
        <footer class="site-foot" aria-label="Pied de page">
            <div class="sf-cta">
                <div>
                    <h2>Ne manquez aucune sortie.</h2>
                    <p>Suivez nos tournages en cours et découvrez les prochains films avant tout le monde.</p>
                </div>
                <div class="sf-cta-actions">
                    <a class="btn btn-red" href="<?= e(url('/films?statut=en_tournage')) ?>"><?= icon('video') ?> Voir les tournages</a>
                    <a class="sf-ghost" href="<?= e(url('/films')) ?>">Tout le catalogue <?= icon('chevron-right') ?></a>
                </div>
            </div>

            <div class="sf-main">
                <div class="sf-brand">
                    <a class="brand" href="<?= e(url('/')) ?>"><?= $brand ?></a>
                    <p>La vitrine de nos productions : films, distributions, scènes et lieux de tournage, de l'idée jusqu'à l'écran.</p>
                </div>

                <nav class="sf-col" aria-label="Découvrir">
                    <h3>Découvrir</h3>
                    <ul><?php foreach ($menu as [$href, $label]): ?><li><a href="<?= e(url($href)) ?>"><?= e($label) ?></a></li><?php endforeach ?></ul>
                </nav>
                <nav class="sf-col" aria-label="Genres">
                    <h3>Genres</h3>
                    <ul>
                        <?php foreach ($footGenres as $g): ?><li><a href="<?= e(url('/films?genre=' . urlencode($g['genre']))) ?>"><?= e($g['genre']) ?></a></li><?php endforeach ?>
                    </ul>
                </nav>
                <nav class="sf-col" aria-label="Production">
                    <h3>Production</h3>
                    <ul><?php foreach ($discover as [$href, $label]): ?><li><a href="<?= e(url($href)) ?>"><?= e($label) ?></a></li><?php endforeach ?></ul>
                </nav>
                <nav class="sf-col" aria-label="Professionnels">
                    <h3>Professionnels</h3>
                    <ul>
                        <li><a href="<?= e($proUrl) ?>"><?= e($proLabel) ?></a></li>
                        <li><a href="<?= e(url('/recherche')) ?>">Rechercher</a></li>
                    </ul>
                </nav>
            </div>

            <div class="sf-bottom">
                <p>© <?= date('Y') ?> <span class="notranslate" translate="no"><?= e($appName) ?></span>. Tous droits réservés.</p>
                <a class="sf-top" href="#top">Retour en haut</a>
            </div>
        </footer>
    </main>
</div>

<nav class="tabbar" aria-label="Navigation">
    <a href="<?= e(url('/')) ?>" class="<?= $path === '/' ? 'active' : '' ?>"><?= icon('home') ?>Accueil</a>
    <a href="<?= e(url('/films')) ?>" class="<?= is_active('/films') ? 'active' : '' ?>"><?= icon('film') ?>Films</a>
    <a href="<?= e(url('/recherche')) ?>" class="<?= is_active('/recherche') ? 'active' : '' ?>"><?= icon('search') ?>Chercher</a>
    <a href="<?= e(url('/acteurs')) ?>" class="<?= is_active('/acteurs') ? 'active' : '' ?>"><?= icon('users') ?>Acteurs</a>
    <a href="<?= e(url('/lieux')) ?>" class="<?= is_active('/lieux') ? 'active' : '' ?>"><?= icon('map-pin') ?>Lieux</a>
</nav>

<div id="gt-host" hidden></div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
