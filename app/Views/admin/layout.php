<?php
/** @var \App\Core\View $this */
use App\Core\Auth;

$user = auth();
$appName = (string) config('app.name');
$roles = Auth::roles();

$menu = [
    'Principal' => [
        ['/admin', 'Tableau de bord', 'grid', 'dashboard.view'],
    ],
    'Production' => [
        ['/admin/films', 'Films & séries', 'film', 'films.view'],
        ['/admin/scenes', 'Scènes', 'video', 'scenes.view'],
        ['/admin/lieux', 'Lieux de tournage', 'map-pin', 'lieux.view'],
    ],
    'Casting & équipes' => [
        ['/admin/acteurs', 'Acteurs', 'star', 'acteurs.view'],
        ['/admin/techniciens', 'Techniciens', 'users', 'techniciens.view'],
        ['/admin/equipes', 'Équipes techniques', 'layers', 'equipes.view'],
        ['/admin/contrats', 'Contrats', 'file-text', 'contrats.view'],
    ],
    'Administration' => [
        ['/admin/users', 'Utilisateurs', 'user', 'users.view'],
        ['/admin/roles', 'Rôles & permissions', 'shield', 'roles.view'],
        ['/admin/logs', "Journal d'activité", 'activity', 'logs.view'],
    ],
];
$notifications = \App\Models\Notification::latestFor((int) $user['id'], 7);
$unread = \App\Models\Notification::unreadCount((int) $user['id']);
$lastNotifId = $notifications ? (int) max(array_column($notifications, 'id')) : 0;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <?= session_tags() ?>
    <title><?= trim($this->section('title', 'Administration')) ?> · <?= e($appName) ?> Admin</title>
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
    <script nonce="<?= e(nonce()) ?>">try{var d=document.documentElement,t=localStorage.getItem('cg-theme');if(t)d.dataset.theme=t;if(localStorage.getItem('cg-sidebar')==='collapsed')d.dataset.sidebar='collapsed';}catch(e){}</script>
</head>
<body>

<!-- Sidebar -->
<aside class="app-sidebar" aria-label="Menu d'administration">
    <a href="<?= e(url('/admin')) ?>" class="sidebar-logo">
        <span class="logo-mark"><?= logo_mark() ?></span>
        <span><?= e($appName) ?><small>PRODUCTION SUITE</small></span>
    </a>
    <nav class="sidebar-menu">
        <?php foreach ($menu as $category => $items): ?>
            <?php $visible = array_filter($items, fn ($i) => $i[3] === 'logs.view' ? \App\Core\Auth::isSuperAdmin() : can($i[3])); ?>
            <?php if ($visible): ?>
                <div class="menu-category"><?= e($category) ?></div>
                <?php foreach ($visible as [$href, $label, $ico]): ?>
                    <a href="<?= e(url($href)) ?>" class="side-link <?= is_active($href) ? 'active' : '' ?>" title="<?= e($label) ?>">
                        <?= icon($ico) ?><span><?= e($label) ?></span>
                    </a>
                <?php endforeach ?>
            <?php endif ?>
        <?php endforeach ?>
        <div class="menu-category">Compte</div>
        <a href="<?= e(url('/admin/notifications')) ?>" class="side-link <?= is_active('/admin/notifications') ? 'active' : '' ?>" title="Notifications">
            <?= icon('bell') ?><span>Notifications</span>
            <?php if ($unread): ?><span class="side-badge" data-notif-side><?= $unread ?></span><?php endif ?>
        </a>
        <a href="<?= e(url('/admin/profil')) ?>" class="side-link <?= is_active('/admin/profil') ? 'active' : '' ?>" title="Mon profil">
            <?= icon('user') ?><span>Mon profil</span>
            <?php if (!(int) $user['two_factor_enabled']): ?><span class="side-badge">2FA</span><?php endif ?>
        </a>
        <a href="<?= e(url('/admin/guide')) ?>" class="side-link <?= is_active('/admin/guide') ? 'active' : '' ?>" title="Guide d'utilisation"><?= icon('book') ?><span>Guide d'utilisation</span></a>
        <a href="<?= e(url('/')) ?>" class="side-link" target="_blank" rel="noopener" title="Voir le site"><?= icon('external') ?><span>Voir le site public</span></a>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-card">
            <strong><?= (int) $user['two_factor_enabled'] ? 'Compte protégé' : 'Sécurisez votre compte' ?></strong>
            <p><?= (int) $user['two_factor_enabled'] ? 'La double authentification est active.' : 'Activez la double authentification en 1 minute.' ?></p>
            <a href="<?= e(url('/admin/profil?tab=securite')) ?>"><?= icon('shield-check') ?> Sécurité</a>
        </div>
    </div>
</aside>
<div class="sidebar-overlay"></div>

<!-- Header -->
<header class="app-header">
    <button class="header-btn" type="button" data-sidebar-toggle aria-label="Afficher / masquer le menu"><?= icon('menu-alt') ?></button>
    <?php if (can('films.view')): ?>
        <form class="header-search" method="get" action="<?= e(url('/admin/films')) ?>" role="search">
            <?= icon('search') ?>
            <input type="search" name="q" placeholder="Rechercher un film…" aria-label="Rechercher un film" value="<?= e(is_active('/admin/films') ? (string) request()?->query('q', '') : '') ?>">
        </form>
    <?php endif ?>
    <div class="header-right">
        <button class="header-btn" type="button" data-theme-toggle aria-label="Changer de thème">
            <?= icon('moon', 'theme-light-icon') ?><?= icon('sun', 'theme-dark-icon') ?>
        </button>
        <button class="header-btn" type="button" data-fullscreen aria-label="Plein écran"><?= icon('maximize') ?></button>

        <div class="dropdown" data-dropdown data-notif
             data-poll="<?= e(url('/admin/notifications/poll')) ?>" data-last="<?= $lastNotifId ?>">
            <button class="header-btn" type="button" data-dropdown-toggle aria-label="Notifications (<?= $unread ?> non lues)">
                <?= icon('bell') ?>
                <span class="notif-count" data-notif-count<?= $unread ? '' : ' hidden' ?>><?= $unread > 99 ? '99+' : $unread ?></span>
            </button>
            <div class="dropdown-menu notif-menu">
                <div class="notif-head">
                    <div><strong>Notifications</strong><span class="text-muted fs-12" data-notif-summary><?= $unread ? $unread . ' non lue' . ($unread > 1 ? 's' : '') : 'Tout est lu' ?></span></div>
                    <form method="post" action="<?= e(url('/admin/notifications/read-all')) ?>" data-notif-readall>
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-primary-light"<?= $unread ? '' : ' disabled' ?>><?= icon('check') ?> Tout lire</button>
                    </form>
                </div>
                <div class="notif-list" data-notif-list>
                    <?php foreach ($notifications as $n): ?>
                        <a class="notif-item<?= $n['read_at'] ? '' : ' unread' ?>" href="<?= e(url('/admin/notifications/' . $n['id'])) ?>">
                            <span class="avatar avatar-sm avatar-rounded avatar-icon <?= e($n['color']) ?>"><?= icon($n['icon']) ?></span>
                            <span class="notif-text"><strong><?= e($n['title']) ?></strong><?php if ($n['body']): ?><span><?= e($n['body']) ?></span><?php endif ?><small><?= e(time_ago($n['created_at'])) ?></small></span>
                        </a>
                    <?php endforeach ?>
                    <?php if (!$notifications): ?>
                        <div class="notif-empty"><?= icon('bell') ?><p>Aucune notification pour le moment.</p></div>
                    <?php endif ?>
                </div>
                <a class="notif-foot" href="<?= e(url('/admin/notifications')) ?>">Voir toutes les notifications <?= icon('arrow-right') ?></a>
            </div>
        </div>

        <div class="dropdown" data-dropdown>
            <button class="header-profile" type="button" data-dropdown-toggle aria-label="Menu du profil">
                <?= $this->insert('admin/partials/avatar', ['person' => $user, 'class' => 'avatar-sm avatar-rounded']) ?>
                <span class="who"><strong><?= e($user['name']) ?></strong><span><?= e($roles[0]['name'] ?? 'Utilisateur') ?></span></span>
            </button>
            <div class="dropdown-menu">
                <div class="dropdown-header">
                    <strong class="truncate" style="display:block"><?= e($user['name']) ?></strong>
                    <span class="text-muted fs-12"><?= e($user['email']) ?></span>
                </div>
                <a class="dropdown-item" href="<?= e(url('/admin/profil')) ?>"><?= icon('user') ?> Mon profil</a>
                <a class="dropdown-item" href="<?= e(url('/admin/notifications')) ?>"><?= icon('bell') ?> Notifications<?php if ($unread): ?><span class="badge badge-danger badge-pill ms-auto"><?= $unread ?></span><?php endif ?></a>
                <a class="dropdown-item" href="<?= e(url('/admin/profil?tab=securite')) ?>"><?= icon('shield-check') ?> Sécurité &amp; 2FA</a>
                <a class="dropdown-item" href="<?= e(url('/admin/guide')) ?>"><?= icon('book') ?> Guide d'utilisation</a>
                <a class="dropdown-item" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Voir le site</a>
                <div class="dropdown-divider"></div>
                <form method="post" action="<?= e(url('/deconnexion')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="dropdown-item" style="color:var(--danger)"><?= icon('log-out') ?> Se déconnecter</button>
                </form>
            </div>
        </div>
    </div>
</header>

<!-- Notifications flash -->
<?php $flashes = array_filter(['success' => flash('success'), 'danger' => flash('error'), 'warning' => flash('warning')]); ?>
<?php if ($flashes): ?>
    <div class="toast-stack" role="status">
        <?php foreach ($flashes as $type => $message): ?>
            <div class="toast">
                <span class="avatar avatar-icon solid <?= $type ?>"><?= icon($type === 'success' ? 'check' : 'alert-triangle') ?></span>
                <span><?= e($message) ?></span>
                <button type="button" aria-label="Fermer"><?= icon('x') ?></button>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>

<!-- Contenu -->
<main class="main-content">
    <div class="content">
        <div class="page-header">
            <div>
                <h1><?= trim($this->section('title', 'Administration')) ?></h1>
                <ol class="breadcrumb">
                    <li><a href="<?= e(url('/admin')) ?>">Accueil</a></li>
                    <?= $this->section('breadcrumb') ?>
                    <li><?= trim($this->section('title', '')) ?></li>
                </ol>
            </div>
            <?php if ($this->has('actions')): ?><div class="page-actions"><?= $this->section('actions') ?></div><?php endif ?>
        </div>

        <?= $this->section('content') ?>
    </div>
    <footer class="app-footer">
        © <?= date('Y') ?> <strong><?= e($appName) ?></strong> — Plateforme de gestion de production cinématographique · v<?= e(config('app.version')) ?>
    </footer>
</main>

<!-- Modal de confirmation -->
<div class="modal" id="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
    <div class="modal-dialog">
        <span class="avatar avatar-icon danger"><?= icon('trash') ?></span>
        <h4 id="confirm-title">Confirmer l'action</h4>
        <p data-confirm-text>Êtes-vous sûr ?</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-light" data-confirm-cancel>Annuler</button>
            <button type="button" class="btn btn-danger" data-confirm-ok>Oui, confirmer</button>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
