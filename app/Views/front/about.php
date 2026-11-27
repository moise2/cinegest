<?php
/** @var \App\Core\View $this @var array $lieux @var array $films @var array $stats */
use App\Support\Lists;

$this->extend('front/layout');

// Visuel d'un lieu : photo automatique (Wikimédia) chargée en arrière-plan sous le dégradé
$photo = fn (array $l, bool $withTitle = false) => $this->insert('front/partials/art', [
    'seed' => $l['nom_lieu'] . $l['ville'], 'image' => $l['photo'] ?? null,
    'kicker' => $withTitle ? Lists::label(Lists::TYPE_LIEUX, $l['type_lieu']) : null,
    'title' => $withTitle ? $l['nom_lieu'] : null, 'foot' => null, 'class' => '',
    'visual' => url('/lieux/' . $l['id'] . '/visuel'),
]);
$l = array_values($lieux);
?>
<?php $this->start('title') ?>À propos<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><?= crumbs(['À propos' => null]) ?><?php $this->stop() ?>
<?php $this->start('description') ?><?= e('À propos de ' . config('app.name') . ' : la vitrine de nos productions cinématographiques, de l\'idée jusqu\'à l\'écran.') ?><?php $this->stop() ?>

<div class="ab">
    <!-- En-tête -->
    <section class="ab-hero reveal">
        <div class="ab-hero-text">
            <span class="gb-kicker">À propos de Cinégest</span>
            <h1>Les coulisses de nos films, <em>de l'idée à l'écran</em>.</h1>
            <p>Cinégest est la vitrine de notre maison de production. Le site rassemble l'ensemble de nos films et ouvre les portes de leur fabrication : histoires, distributions, scènes et lieux de tournage.</p>
            <div class="ab-actions">
                <a class="btn fan-btn-dark" href="<?= e(url('/films')) ?>"><?= icon('film') ?> Explorer le catalogue</a>
                <a class="fan-btn-ghost" href="<?= e(url('/lieux')) ?>">Nos lieux de tournage</a>
            </div>
        </div>
        <?php if (count($l) >= 3): ?>
            <div class="ab-collage" aria-hidden="true">
                <figure class="ab-frame f1"><?= $photo($l[0]) ?><figcaption><?= icon('map-pin') ?><?= e($l[0]['nom_lieu']) ?></figcaption></figure>
                <figure class="ab-frame f2"><?= $photo($l[1]) ?><figcaption><?= icon('map-pin') ?><?= e($l[1]['nom_lieu']) ?></figcaption></figure>
                <figure class="ab-frame f3"><?= $photo($l[2]) ?><figcaption><?= icon('map-pin') ?><?= e($l[2]['nom_lieu']) ?></figcaption></figure>
                <span class="ab-chip c1"><b><?= number($stats['films']) ?></b> films</span>
                <span class="ab-chip c2"><b><?= number($stats['lieux']) ?></b> lieux de tournage</span>
            </div>
        <?php endif ?>
    </section>

    <!-- Chiffres -->
    <section class="ab-stats reveal" aria-label="Chiffres clés">
        <?php foreach ([['films', 'Films au catalogue', 'film-strip', 'blue'], ['scenes', 'Scènes tournées', 'film-slate', 'red'], ['acteurs', 'Acteurs et actrices', 'users-three', 'blue'], ['lieux', 'Lieux de tournage', 'map-pin', 'red']] as [$k, $label, $ico, $tone]): ?>
            <div class="ab-stat">
                <span class="pulse-ico is-<?= $tone ?>"><?= ph_icon($ico) ?></span>
                <strong data-count="<?= (int) $stats[$k] ?>"><?= number($stats[$k]) ?></strong>
                <span><?= e($label) ?></span>
            </div>
        <?php endforeach ?>
    </section>

    <!-- Mission -->
    <section class="ab-mission reveal">
        <?php if (isset($l[3])): ?>
            <figure class="ab-mission-img"><?= $photo($l[3], true) ?></figure>
        <?php endif ?>
        <div class="ab-mission-text">
            <span class="gb-kicker">Notre démarche</span>
            <h2>Raconter nos films, <em>au-delà de l'affiche</em>.</h2>
            <p>Le site rassemble l'ensemble de nos productions : celles déjà sorties en salle, celles dont le tournage est en cours et celles qui se préparent. Pour chaque film, vous découvrez son synopsis, son genre, sa durée, sa date de sortie, l'équipe d'acteurs qui l'incarne et les personnages qu'ils jouent.</p>
            <p>Cinégest ouvre aussi les coulisses : le découpage en scènes, l'avancement de chaque tournage, les studios, villes et décors naturels où les images ont été captées. Spectateurs curieux, partenaires, distributeurs ou journalistes, chacun peut suivre la vie d'un film, de l'idée jusqu'à l'écran.</p>
            <ul class="ab-checks">
                <li><?= icon('check') ?> Des fiches complètes pour chaque film</li>
                <li><?= icon('check') ?> Le suivi des tournages en temps réel</li>
                <li><?= icon('check') ?> La distribution et les lieux de chaque production</li>
            </ul>
        </div>
    </section>

    <!-- Ce que vous trouverez -->
    <section class="ab-block reveal">
        <div class="ab-head">
            <span class="gb-kicker">Ce que vous trouverez</span>
            <h2>Quatre façons de découvrir nos productions.</h2>
        </div>
        <div class="about-grid">
            <a class="about-item" href="<?= e(url('/films')) ?>"><span class="pulse-ico is-blue"><?= ph_icon('film-strip') ?></span><strong>Le catalogue</strong><span>Tous nos films, à filtrer par genre ou par statut : en préparation, en tournage, en post-production ou sortis.</span></a>
            <a class="about-item" href="<?= e(url('/films?statut=en_tournage')) ?>"><span class="pulse-ico is-red"><?= ph_icon('film-slate') ?></span><strong>Le suivi des tournages</strong><span>Où en est chaque production, combien de scènes sont tournées et quand sortent les prochains films.</span></a>
            <a class="about-item" href="<?= e(url('/acteurs')) ?>"><span class="pulse-ico is-blue"><?= ph_icon('users-three') ?></span><strong>La distribution</strong><span>Les acteurs et actrices, leurs rôles et la filmographie de chacun au sein de nos productions.</span></a>
            <a class="about-item" href="<?= e(url('/lieux')) ?>"><span class="pulse-ico is-red"><?= ph_icon('map-pin') ?></span><strong>Les lieux de tournage</strong><span>Studios, villes et décors naturels : explorez les endroits où nos histoires prennent vie.</span></a>
        </div>
    </section>

    <!-- Lieux en images -->
    <?php if (count($l) > 5): ?>
        <section class="ab-block reveal">
            <div class="ab-head ab-head-row">
                <div>
                    <span class="gb-kicker">En images</span>
                    <h2>Là où nos histoires prennent vie.</h2>
                </div>
                <a class="link" href="<?= e(url('/lieux')) ?>">Tous les lieux <?= icon('chevron-right') ?></a>
            </div>
            <div class="ab-gallery">
                <?php foreach (array_slice($l, 4, 5) as $i => $lieu): ?>
                    <a class="ab-shot s<?= $i ?>" href="<?= e(url('/lieux/' . $lieu['id'])) ?>">
                        <?= $photo($lieu) ?>
                        <span class="ab-shot-in"><strong><?= e($lieu['nom_lieu']) ?></strong><small><?= e($lieu['ville']) ?>, <?= e($lieu['pays']) ?></small></span>
                    </a>
                <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>

    <!-- Mode d'emploi -->
    <section class="ab-block reveal">
        <div class="ab-head">
            <span class="gb-kicker">Mode d'emploi</span>
            <h2>Trois étapes pour suivre un film.</h2>
        </div>
        <ol class="about-steps">
            <li><b>1</b><span><strong>Explorez</strong> le catalogue ou choisissez une ou plusieurs catégories depuis la page d'accueil.</span></li>
            <li><b>2</b><span><strong>Ouvrez</strong> la fiche d'un film pour voir son histoire, sa distribution, ses scènes et ses lieux.</span></li>
            <li><b>3</b><span><strong>Suivez</strong> les tournages en cours et les prochaines sorties grâce aux actualités (cloche en haut à droite).</span></li>
        </ol>
    </section>

    <!-- Nos dernières productions -->
    <?php if ($films): ?>
        <section class="ab-block reveal">
            <div class="ab-head ab-head-row">
                <div>
                    <span class="gb-kicker">À l'écran</span>
                    <h2>Nos dernières productions.</h2>
                </div>
                <a class="link" href="<?= e(url('/films')) ?>">Tout le catalogue <?= icon('chevron-right') ?></a>
            </div>
            <div class="ab-posters">
                <?php foreach ($films as $f): ?>
                    <a class="ab-poster" href="<?= e(url('/films/' . $f['slug'])) ?>"><?= $this->insert('front/partials/art', ['seed' => $f['titre'], 'image' => $f['affiche'], 'kicker' => $f['genre'], 'title' => $f['titre'], 'foot' => $f['date_sortie'] ? date('Y', strtotime($f['date_sortie'])) : '', 'class' => '']) ?></a>
                <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>

    <!-- Suivre nos films -->
    <section class="ab-pro reveal">
        <span class="pulse-ico is-red"><?= ph_icon('heart') ?></span>
        <div>
            <h2>Gardez vos films à portée de main</h2>
            <p>Avec un compte membre, enregistrez vos films et vos acteurs préférés, suivez l'avancement de leurs tournages et ne manquez aucune sortie.</p>
        </div>
        <a class="btn btn-red" href="<?= e(url('/films')) ?>"><?= icon('film') ?> Découvrir les films</a>
    </section>
</div>
