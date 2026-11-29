<?php
/** @var \App\Core\View $this */
$this->extend('front/layout');

$cards = function (array $films, $caption = true): string {
    $html = '';
    foreach ($films as $film) {
        $html .= $this->insert('front/partials/film-card', ['film' => $film, 'caption' => $caption]);
    }
    return $html;
};
$genreIcons = [
    'Action' => 'activity', 'Animation' => 'play', 'Aventure' => 'map-pin', 'Biopic' => 'user', 'Comédie' => 'heart',
    'Documentaire' => 'video', 'Drame' => 'film', 'Fantastique' => 'star', 'Historique' => 'award', 'Horreur' => 'alert-triangle',
    'Musical' => 'volume', 'Policier' => 'shield', 'Romance' => 'heart', 'Science-fiction' => 'globe', 'Thriller' => 'eye',
];
$tournage = array_values(array_filter($upcoming, fn ($f) => $f['statut'] === 'en_tournage'));
$sorties = array_values(array_filter($upcoming, fn ($f) => $f['date_sortie'] && $f['date_sortie'] >= date('Y-m-d')));
usort($sorties, fn ($a, $b) => strcmp($a['date_sortie'], $b['date_sortie']));
$mini = fn (array $f) => $this->insert('front/partials/art', ['seed' => $f['titre'], 'image' => $f['affiche'], 'kicker' => null, 'title' => null, 'foot' => null, 'class' => '']);
?>

<div class="home">
    <div class="home-main">
        <?php if ($featured): ?>
            <section class="hero" data-hero aria-roledescription="carrousel" aria-label="À la une">
                <?php foreach ($featured as $i => $film): ?>
                    <?= $this->insert('front/partials/hero-slide', ['film' => $film, 'active' => $i === 0, 'kicker' => 'À la une', 'detail' => false, 'index' => $i]) ?>
                <?php endforeach ?>
                <?php if (count($featured) > 1): ?>
                    <div class="hero-pager" data-hero-pager>
                        <?php foreach ($featured as $i => $film): ?>
                            <button type="button" class="<?= $i === 0 ? 'is-active' : '' ?>" aria-label="Afficher <?= e($film['titre']) ?>">
                                <span class="thumb"><?= $this->insert('front/partials/art', ['seed' => $film['titre'], 'image' => $film['affiche'], 'kicker' => null, 'title' => null, 'foot' => null, 'class' => '']) ?></span>
                            </button>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            </section>
        <?php endif ?>

        <?php if ($genres): ?>
            <!-- Barre des catégories : sélection multiple dans un menu déroulant avec recherche -->
            <form class="catbar reveal" action="<?= e(url('/films')) ?>" method="get" data-catbar aria-label="Catégories">
                <div class="catbar-band">
                    <span class="catbar-label"><?= icon('grid') ?><span>Catégories</span></span>
                    <div class="ms-chips catbar-chips" id="home-genres" aria-live="polite">
                        <input type="search" name="q" class="ms-input" placeholder="Rechercher un film, ou choisissez une ou plusieurs catégories…" aria-label="Rechercher un film" autocomplete="off">
                    </div>
                    <?= $this->insert('front/partials/multiselect', [
                        'name' => 'genres[]', 'label' => 'Choisir', 'chips' => 'home-genres', 'search' => 'Rechercher une catégorie…',
                        'options' => array_map(static fn ($g) => ['value' => $g['genre'], 'label' => $g['genre'], 'count' => (int) $g['total'], 'icon' => $genreIcons[$g['genre']] ?? 'film'], $genres),
                        'selected' => [],
                    ]) ?>
                    <button type="submit" class="btn btn-red catbar-go" data-catbar-go>Voir les films <?= icon('chevron-right') ?></button>
                </div>
            </form>
        <?php endif ?>

        <?php if ($affiche): ?>
            <section class="affiche reveal" aria-labelledby="affiche-title">
                <div class="rail-head"><h2 id="affiche-title">À l'affiche</h2></div>
                <div class="affiche-grid" style="--max:<?= max(1, (int) ceil(count($affiche) / 2)) ?>"><?= $cards($affiche) ?></div>
                <div class="affiche-more">
                    <a class="btn fan-btn-dark" href="<?= e(url('/films?statut=sorti')) ?>">Voir plus <?= icon('chevron-right') ?></a>
                    <small><?= (int) $afficheTotal ?> film<?= $afficheTotal > 1 ? 's' : '' ?> à l'affiche</small>
                </div>
            </section>
        <?php endif ?>

        <section class="pulse reveal" aria-labelledby="pulse-title">
            <div class="pulse-head">
                <span class="gb-kicker">Le point sur les productions</span>
                <h2 id="pulse-title">Où en sont <em>nos films</em> ?</h2>
            </div>

            <div class="pulse-board">
                <div class="pulse-col pulse-stats">
                    <?php foreach ([
                        ['films', 'Films au catalogue', 'film-strip', 'blue'],
                        ['scenes', 'Scènes tournées', 'film-slate', 'red'],
                        ['acteurs', 'Acteurs', 'users-three', 'blue'],
                        ['lieux', 'Lieux de tournage', 'map-pin', 'red'],
                    ] as [$key, $label, $ico, $tone]): ?>
                        <div class="pulse-stat">
                            <span class="pulse-ico is-<?= $tone ?>"><?= ph_icon($ico) ?></span>
                            <strong data-count="<?= (int) $stats[$key] ?>"><?= number($stats[$key]) ?></strong>
                            <span><?= e($label) ?></span>
                        </div>
                    <?php endforeach ?>
                </div>

                <div class="pulse-col">
                    <div class="pulse-col-head">
                        <h3><span class="live-dot"></span>En tournage <small><?= count($tournage) ?></small></h3>
                        <a class="pulse-more" href="<?= e(url('/films?statut=en_tournage')) ?>" aria-label="Tous les tournages"><?= ph_icon('arrow-up-right') ?></a>
                    </div>
                    <?php foreach (array_slice($tournage, 0, 3) as $f): ?>
                        <a class="pulse-film" href="<?= e(url('/films/' . $f['slug'])) ?>">
                            <?= $mini($f) ?>
                            <span class="pulse-film-txt">
                                <strong><?= e($f['titre']) ?></strong>
                                <small><?= e($f['genre']) ?> · <?= (int) $f['nb_scenes'] ?> scènes</small>
                            </span>
                            <span class="pulse-go"><?= icon('chevron-right') ?></span>
                        </a>
                    <?php endforeach ?>
                    <?php if (!$tournage): ?><p class="muted">Aucun tournage en cours.</p><?php endif ?>
                </div>

                <div class="pulse-col">
                    <div class="pulse-col-head">
                        <h3>Prochaines sorties</h3>
                        <a class="pulse-more" href="<?= e(url('/films?statut=post_production')) ?>" aria-label="Toutes les sorties"><?= ph_icon('arrow-up-right') ?></a>
                    </div>
                    <ol class="pulse-timeline">
                        <?php foreach (array_slice($sorties, 0, 3) as $f): $t = strtotime($f['date_sortie']); ?>
                            <li>
                                <a href="<?= e(url('/films/' . $f['slug'])) ?>">
                                    <span class="pulse-date"><b><?= e(date('d', $t)) ?></b><?= e(MOIS_COURTS_FR[(int) date('n', $t)]) ?> <?= e(date('Y', $t)) ?></span>
                                    <strong><?= e($f['titre']) ?></strong>
                                    <small><?= e($f['genre']) ?></small>
                                </a>
                            </li>
                        <?php endforeach ?>
                    </ol>
                    <?php if (!$sorties): ?><p class="muted">Aucune sortie programmée.</p><?php endif ?>
                </div>
            </div>
        </section>

        <?php if ($upcoming): ?>
            <?= $this->insert('front/partials/prod-fan', ['more' => '/films?statut=en_tournage', 'films' => $upcoming]) ?>
        <?php endif ?>

        <?php if ($genreRows): ?>
            <?= $this->insert('front/partials/genre-board', ['rows' => $genreRows]) ?>
        <?php endif ?>

        <?php if ($acteurs): ?>
            <?php
            $people = '';
            foreach ($acteurs as $a) {
                $people .= '<a href="' . e(url('/acteurs/' . $a['id'])) . '" class="person">'
                    . $this->insert('front/partials/avatar', ['person' => $a, 'size' => ''])
                    . '<strong>' . e($a['prenoms'] . ' ' . $a['nom']) . '</strong>'
                    . '<small>' . (int) $a['nb_films'] . ' film' . ($a['nb_films'] > 1 ? 's' : '') . '</small></a>';
            }
            ?>
            <?= $this->insert('front/partials/rail', ['title' => 'Distribution', 'more' => '/acteurs', 'items' => $people, 'kind' => 'people', 'count' => count($acteurs)]) ?>
        <?php endif ?>

        <?php if ($lieux): ?>
            <?php
            $places = '';
            foreach ($lieux as $lieu) {
                $places .= $this->insert('front/partials/lieu-card', ['lieu' => $lieu]);
            }
            ?>
            <?= $this->insert('front/partials/rail', ['title' => 'Lieux de tournage', 'more' => '/lieux', 'items' => $places, 'kind' => 'places', 'count' => count($lieux)]) ?>
        <?php endif ?>
    </div>

</div>
