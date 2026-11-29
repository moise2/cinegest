<?php
/**
 * Espace personnel du site public.
 * @var \App\Core\View $this @var array $user @var array $roles @var bool $staff @var string $tab
 * @var array $films @var array $acteurs @var array $progress @var array $suggestions
 */
use App\Support\Lists;

$this->extend('front/layout');
$tabs = [
    'apercu'   => ['Accueil', 'home', null],
    'films'    => ['Mes films', 'film', count($films)],
    'acteurs'  => ['Mes acteurs', 'users', count($acteurs)],
    'profil'   => ['Mes informations', 'user', null],
    'securite' => ['Mot de passe', 'key', null],
    'guide'    => ['Aide', 'book', null],
];
$first = explode(' ', trim((string) $user['name']))[0];
$hour = (int) date('G');
$hello = $hour >= 18 || $hour < 5 ? 'Bonsoir' : 'Bonjour';
$today = strtotime(date('Y-m-d'));

// Mes films : à venir (sortie future) et en cours de fabrication
$upcoming = array_values(array_filter($films, static fn ($f) => $f['date_sortie'] && strtotime($f['date_sortie']) > $today));
usort($upcoming, static fn ($a, $b) => strcmp($a['date_sortie'], $b['date_sortie']));
$making = array_values(array_filter($films, static fn ($f) => in_array($f['statut'], ['en_tournage', 'post_production', 'en_preparation'], true)));

$summary = [];
if ($films) {
    $summary[] = count($films) . ' film' . (count($films) > 1 ? 's' : '');
}
if ($acteurs) {
    $summary[] = count($acteurs) . ' acteur' . (count($acteurs) > 1 ? 's' : '');
}
$plural = static fn (int $n, string $s) => $n . ' ' . $s . ($n > 1 ? 's' : '');
?>
<?php $this->start('title') ?>Mon espace<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><?= crumbs($tab === 'apercu' ? ['Mon espace' => null] : ['Mon espace' => '/mon-compte', $tabs[$tab][0] => null]) ?><?php $this->stop() ?>

<div class="me">
    <!-- Accueil personnalisé -->
    <header class="me-hero">
        <div class="me-hero-id">
            <?= $this->insert('front/partials/avatar', ['person' => $user, 'size' => 'me-avatar']) ?>
            <div>
                <h1><?= e($hello) ?>, <?= e($first) ?>.</h1>
                <p>
                    <?php if ($summary): ?>
                        Vous suivez <?= e(implode(' et ', $summary)) ?>.
                        <?php if ($upcoming): ?>Prochaine sortie : <strong><?= e($upcoming[0]['titre']) ?></strong>, le <?= e(date_fr($upcoming[0]['date_sortie'])) ?>.<?php endif ?>
                    <?php else: ?>
                        Bienvenue dans votre espace. Ajoutez vos films et vos acteurs préférés pour les retrouver ici.
                    <?php endif ?>
                </p>
            </div>
        </div>
        <?php if ($films): ?>
            <div class="me-hero-posters" aria-hidden="true">
                <?php foreach (array_slice($films, 0, 3) as $i => $f): ?>
                    <?= $this->insert('front/partials/art', ['seed' => $f['titre'], 'image' => $f['affiche'], 'title' => '', 'class' => 'me-mini me-mini-' . $i]) ?>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <div class="me-hero-tools">
            <?php if ($staff): ?><a href="<?= e(url('/admin')) ?>"><?= icon('grid') ?> Espace pro</a><?php endif ?>
            <form method="post" action="<?= e(url('/deconnexion')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('log-out') ?> Se déconnecter</button></form>
        </div>
    </header>

    <!-- Rubriques -->
    <nav class="me-tabs" aria-label="Rubriques du compte">
        <?php foreach ($tabs as $key => [$label, $ico, $count]): ?>
            <a href="<?= e(url('/mon-compte?onglet=' . $key)) ?>" class="<?= $tab === $key ? 'is-active' : '' ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>>
                <?= icon($ico) ?><span><?= e($label) ?></span><?php if ($count): ?><small><?= (int) $count ?></small><?php endif ?>
            </a>
        <?php endforeach ?>
    </nav>

    <?php if ($tab === 'apercu'): ?>
        <?php if (!$films && !$acteurs): ?>
            <section class="me-start">
                <h2>Pour bien commencer</h2>
                <ol>
                    <li><b>1</b><div><strong>Parcourez le catalogue</strong><span>Films sortis, en tournage ou à venir.</span></div><a href="<?= e(url('/films')) ?>">Voir les films</a></li>
                    <li><b>2</b><div><strong>Ajoutez vos favoris</strong><span>Sur une fiche, cliquez sur « Ajouter aux favoris ».</span></div><a href="<?= e(url('/acteurs')) ?>">Voir les acteurs</a></li>
                    <li><b>3</b><div><strong>Suivez leur actualité</strong><span>Sorties et tournages s'affichent ici, rien que pour vous.</span></div></li>
                </ol>
            </section>
        <?php endif ?>

        <?php if ($upcoming || $making): ?>
            <div class="me-duo">
                <?php if ($upcoming): ?>
                    <section class="me-card">
                        <h2>Bientôt en salle</h2>
                        <ul class="me-list">
                            <?php foreach (array_slice($upcoming, 0, 4) as $f): $days = (int) round((strtotime($f['date_sortie']) - $today) / 86400); ?>
                                <li>
                                    <a href="<?= e(url('/films/' . $f['slug'])) ?>">
                                        <?= $this->insert('front/partials/art', ['seed' => $f['titre'], 'image' => $f['affiche'], 'title' => '', 'class' => 'me-thumb']) ?>
                                        <span class="me-list-txt"><strong><?= e($f['titre']) ?></strong><small><?= e(date_fr($f['date_sortie'])) ?></small></span>
                                        <span class="me-count"><b><?= $days ?></b>jour<?= $days > 1 ? 's' : '' ?></span>
                                    </a>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    </section>
                <?php endif ?>
                <?php if ($making): ?>
                    <section class="me-card">
                        <h2>En cours de fabrication</h2>
                        <ul class="me-list">
                            <?php foreach (array_slice($making, 0, 4) as $f):
                                [$done, $total] = $progress[(int) $f['id']] ?? [0, 0];
                                $pct = $total ? (int) round($done / $total * 100) : 0; ?>
                                <li>
                                    <a href="<?= e(url('/films/' . $f['slug'])) ?>">
                                        <?= $this->insert('front/partials/art', ['seed' => $f['titre'], 'image' => $f['affiche'], 'title' => '', 'class' => 'me-thumb']) ?>
                                        <span class="me-list-txt">
                                            <strong><?= e($f['titre']) ?></strong>
                                            <small><?= e(Lists::label(Lists::FILM_STATUTS, $f['statut'])) ?><?= $total ? ' · ' . $plural($done, 'scène') . ' sur ' . $total : '' ?></small>
                                            <span class="me-bar" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><i style="width:<?= $pct ?>%"></i></span>
                                        </span>
                                        <span class="me-pct"><?= $pct ?> %</span>
                                    </a>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    </section>
                <?php endif ?>
            </div>
        <?php endif ?>

        <?php if ($films): ?>
            <section class="me-block">
                <div class="me-block-head"><h2>Ma liste</h2><a href="<?= e(url('/mon-compte?onglet=films')) ?>">Tout voir<?= icon('chevron-right') ?></a></div>
                <div class="grid"><?php foreach (array_slice($films, 0, 5) as $f): ?><?= $this->insert('front/partials/film-card', ['film' => $f, 'caption' => true]) ?><?php endforeach ?></div>
            </section>
        <?php endif ?>

        <?php if ($acteurs): ?>
            <section class="me-block">
                <div class="me-block-head"><h2>Mes acteurs</h2><a href="<?= e(url('/mon-compte?onglet=acteurs')) ?>">Tout voir<?= icon('chevron-right') ?></a></div>
                <div class="me-people">
                    <?php foreach (array_slice($acteurs, 0, 8) as $a): ?>
                        <a href="<?= e(url('/acteurs/' . $a['id'])) ?>"><?= $this->insert('front/partials/avatar', ['person' => $a, 'size' => '']) ?><strong><?= e($a['prenoms'] . ' ' . $a['nom']) ?></strong><small><?= $plural((int) $a['nb_films'], 'film') ?></small></a>
                    <?php endforeach ?>
                </div>
            </section>
        <?php endif ?>

        <?php if ($suggestions): ?>
            <section class="me-block">
                <div class="me-block-head"><h2><?= $films ? 'Vous aimerez aussi' : 'À découvrir' ?></h2><a href="<?= e(url('/films')) ?>">Tout le catalogue<?= icon('chevron-right') ?></a></div>
                <div class="grid"><?php foreach ($suggestions as $f): ?><?= $this->insert('front/partials/film-card', ['film' => $f, 'caption' => true]) ?><?php endforeach ?></div>
            </section>
        <?php endif ?>

    <?php elseif ($tab === 'films'): ?>
        <section class="me-block">
            <div class="me-block-head"><h2>Mes films <small><?= count($films) ?></small></h2><a href="<?= e(url('/films')) ?>">Ajouter des films<?= icon('chevron-right') ?></a></div>
            <?php if ($films): ?>
                <div class="grid">
                    <?php foreach ($films as $f): ?>
                        <div class="acc-item">
                            <?= $this->insert('front/partials/film-card', ['film' => $f, 'caption' => true]) ?>
                            <?= $this->insert('front/partials/fav-button', ['type' => 'film', 'id' => (int) $f['id'], 'class' => 'acc-remove']) ?>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php else: ?>
                <div class="me-empty"><?= ph_icon('film-strip') ?><h3>Votre liste est vide</h3><p>Sur la fiche d'un film, cliquez sur « Ajouter aux favoris » : il apparaîtra ici.</p><a class="me-btn" href="<?= e(url('/films')) ?>">Parcourir les films</a></div>
            <?php endif ?>
        </section>

    <?php elseif ($tab === 'acteurs'): ?>
        <section class="me-block">
            <div class="me-block-head"><h2>Mes acteurs <small><?= count($acteurs) ?></small></h2><a href="<?= e(url('/acteurs')) ?>">Découvrir d'autres acteurs<?= icon('chevron-right') ?></a></div>
            <?php if ($acteurs): ?>
                <div class="grid-people">
                    <?php foreach ($acteurs as $a): ?>
                        <div class="acc-item">
                            <a href="<?= e(url('/acteurs/' . $a['id'])) ?>" class="person">
                                <?= $this->insert('front/partials/avatar', ['person' => $a, 'size' => '']) ?>
                                <strong><?= e($a['prenoms'] . ' ' . $a['nom']) ?></strong>
                                <small><?= $plural((int) $a['nb_films'], 'film') ?></small>
                            </a>
                            <?= $this->insert('front/partials/fav-button', ['type' => 'acteur', 'id' => (int) $a['id'], 'class' => 'acc-remove']) ?>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php else: ?>
                <div class="me-empty"><?= ph_icon('users-three') ?><h3>Aucun acteur pour l'instant</h3><p>Ouvrez la fiche d'un acteur et ajoutez-le à vos favoris pour suivre ses films.</p><a class="me-btn" href="<?= e(url('/acteurs')) ?>">Découvrir les acteurs</a></div>
            <?php endif ?>
        </section>

    <?php elseif ($tab === 'profil'): ?>
        <section class="me-panel">
            <aside>
                <?= $this->insert('front/partials/avatar', ['person' => $user, 'size' => 'me-avatar is-lg']) ?>
                <strong><?= e($user['name']) ?></strong>
                <span><?= e($user['email']) ?></span>
                <small>Membre depuis <?= e(date_fr(substr((string) $user['created_at'], 0, 10))) ?></small>
            </aside>
            <form method="post" action="<?= e(url('/mon-compte')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <h2>Mes informations</h2>
                <p class="me-sub">Elles ne sont visibles que par vous et l'équipe Cinégest.</p>
                <div class="me-fields">
                    <div class="field"><label for="name">Nom complet</label><input id="name" name="name" class="input<?= error('name') ? ' is-invalid' : '' ?>" value="<?= e(old('name', $user['name'])) ?>" required><?php if (error('name')): ?><div class="invalid"><?= e(error('name')) ?></div><?php endif ?></div>
                    <div class="field"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" class="input<?= error('email') ? ' is-invalid' : '' ?>" value="<?= e(old('email', $user['email'])) ?>" required><?php if (error('email')): ?><div class="invalid"><?= e(error('email')) ?></div><?php endif ?></div>
                    <div class="field"><label for="phone">Téléphone <em>facultatif</em></label><input id="phone" name="phone" class="input" value="<?= e(old('phone', $user['phone'] ?? '')) ?>"></div>
                    <div class="field"><label for="avatar">Photo de profil <em>facultatif</em></label><input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="input acc-file"><small class="me-note">JPG, PNG ou WEBP, 2 Mo au plus.</small><?php if (error('avatar')): ?><div class="invalid"><?= e(error('avatar')) ?></div><?php endif ?></div>
                </div>
                <button type="submit" class="me-btn">Enregistrer</button>
            </form>
        </section>

    <?php elseif ($tab === 'guide'): ?>
        <section class="acc-guide">
            <div class="me-block-head"><h2>Aide</h2><div class="acc-guide-dl"><a href="<?= e(url('/mon-compte/guide/telecharger?format=docx')) ?>"><?= icon('file-text') ?> Word</a><a class="is-primary" href="<?= e(url('/mon-compte/guide/telecharger?format=pdf')) ?>"><?= icon('download') ?> PDF</a></div></div>
            <?= $this->insert('guide/body', ['sections' => \App\Support\Guide::member(), 'super' => false]) ?>
        </section>

    <?php else: ?>
        <section class="me-panel">
            <aside class="is-tips">
                <strong>Un bon mot de passe</strong>
                <ul>
                    <li>au moins 8 caractères ;</li>
                    <li>une majuscule, une minuscule et un chiffre ;</li>
                    <li>différent de celui de vos autres comptes.</li>
                </ul>
                <small>Pensez à vous déconnecter si vous utilisez un ordinateur partagé.</small>
            </aside>
            <form method="post" action="<?= e(url('/mon-compte/mot-de-passe')) ?>">
                <?= csrf_field() ?>
                <input type="email" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden aria-hidden="true" tabindex="-1">
                <h2>Changer de mot de passe</h2>
                <p class="me-sub">Vous resterez connecté après la modification.</p>
                <div class="me-fields is-single">
                    <div class="field"><label for="current_password">Mot de passe actuel</label><input id="current_password" type="password" name="current_password" class="input<?= error('current_password') ? ' is-invalid' : '' ?>" autocomplete="current-password" required><?php if (error('current_password')): ?><div class="invalid"><?= e(error('current_password')) ?></div><?php endif ?></div>
                    <div class="field"><label for="password">Nouveau mot de passe</label><input id="password" type="password" name="password" class="input<?= error('password') ? ' is-invalid' : '' ?>" autocomplete="new-password" required data-strength><span class="me-strength" aria-live="polite"><i></i><i></i><i></i><i></i><b></b></span><?php if (error('password')): ?><div class="invalid"><?= e(error('password')) ?></div><?php endif ?></div>
                    <div class="field"><label for="password_confirmation">Confirmation</label><input id="password_confirmation" type="password" name="password_confirmation" class="input" autocomplete="new-password" required></div>
                </div>
                <button type="submit" class="me-btn">Mettre à jour</button>
                <?php if ($staff): ?><p class="me-note">La double authentification se règle depuis l'<a href="<?= e(url('/admin/profil?tab=securite')) ?>">espace pro</a>.</p><?php endif ?>
            </form>
        </section>
        <script nonce="<?= e(nonce()) ?>">
        (() => {
            const input = document.querySelector('[data-strength]');
            const meter = input && input.parentElement.querySelector('.me-strength');
            if (!meter) return;
            const words = ['Trop court', 'Faible', 'Correct', 'Solide', 'Excellent'];
            input.addEventListener('input', () => {
                const v = input.value;
                let s = 0;
                if (v.length >= 8) s++;
                if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
                if (/\d/.test(v)) s++;
                if (v.length >= 12 || /[^A-Za-z0-9]/.test(v)) s++;
                if (v.length < 8) s = Math.min(s, 1);
                meter.dataset.level = v ? s : '';
                meter.querySelector('b').textContent = v ? words[s] : '';
            });
        })();
        </script>
    <?php endif ?>
</div>
