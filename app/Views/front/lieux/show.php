<?php
/** @var \App\Core\View $this */
use App\Support\Lists;

$this->extend('front/layout');
$adresse = trim(($lieu['adresse'] ? $lieu['adresse'] . ', ' : '') . $lieu['ville'] . ', ' . $lieu['pays']);
?>
<?php $this->start('title') ?><?= e($lieu['nom_lieu']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><?= crumbs(['Lieux de tournage' => '/lieux', $lieu['nom_lieu'] => null]) ?><?php $this->stop() ?>

<section class="hero is-compact" >
    <div class="hero-slide is-active">
        <div class="hero-bg art<?= $lieu['image'] ? ' has-img' : '' ?>" style="--h:<?= tone($lieu['nom_lieu'] . $lieu['ville']) ?>">
            <?php if ($lieu['image']): ?><img src="<?= e(url($lieu['image'])) ?>" alt=""><span class="art-tint"></span><?php endif ?>
        </div>
        <div class="hero-beam"></div>
        <div class="hero-mark" aria-hidden="true"><?= e($lieu['ville']) ?></div>
        <div class="hero-shade"></div>
        <?php if (!empty($lieu['image_credit'])): ?><p class="hero-credit"><?= e($lieu['image_credit']) ?></p><?php endif ?>
        <div class="hero-content">
            <div class="hero-kicker"><span class="chip-glass chip-red">Lieu de tournage</span><span class="chip-glass"><?= e(Lists::label(Lists::TYPE_LIEUX, $lieu['type_lieu'])) ?></span></div>
            <h1 class="hero-title<?= mb_strlen($lieu['nom_lieu']) > 30 ? ' is-xlong' : (mb_strlen($lieu['nom_lieu']) > 18 ? ' is-long' : '') ?>"><?= e($lieu['nom_lieu']) ?></h1>
            <div class="hero-meta">
                <span><?= icon('map-pin') ?> <?= e($adresse) ?></span>
                <span class="dot-sep"></span><span><?= (int) $lieu['nb_scenes'] ?> scène(s)</span>
                <span class="dot-sep"></span><span><?= (int) $lieu['nb_films'] ?> film(s)</span>
            </div>
        </div>
    </div>
</section>

<div>
    <div class="detail">
        <div>
            <?php if ($lieu['description']): ?><p class="box lead reveal" style="max-width:none"><?= nl2br(e($lieu['description'])) ?></p><?php endif ?>
            <section class="box reveal">
                <h2 class="section-title">Tourné ici</h2>
                <?php if ($films): ?>
                    <?php foreach ($films as $f): ?>
                        <a class="film-line" href="<?= e(url('/films/' . $f['slug'])) ?>">
                            <?= $this->insert('front/partials/art', ['seed' => $f['titre'], 'image' => $f['affiche'], 'kicker' => null, 'title' => null, 'foot' => null, 'class' => '']) ?>
                            <div>
                                <strong><?= e($f['titre']) ?></strong>
                                <small><?= e($f['genre']) ?> · scènes <?= e(implode(', ', array_map(fn ($s) => (int) $s['numero'], $f['scenes']))) ?></small>
                            </div>
                            <?= icon('chevron-right') ?>
                        </a>
                    <?php endforeach ?>
                <?php else: ?>
                    <p class="muted">Aucune scène publiée sur ce lieu pour le moment.</p>
                <?php endif ?>
            </section>
        </div>
        <aside class="box reveal">
            <h2 class="section-title">Informations</h2>
            <ul class="aside-list">
                <li><span>Adresse</span><?= e($lieu['adresse'] ?: '—') ?></li>
                <li><span>Ville</span><?= e($lieu['ville']) ?></li>
                <li><span>Pays</span><?= e($lieu['pays']) ?></li>
                <li><span>Type</span><?= e(Lists::label(Lists::TYPE_LIEUX, $lieu['type_lieu'])) ?></li>
            </ul>
            <a href="<?= e(url('/lieux')) ?>" class="link" style="margin-top:20px"><?= icon('arrow-left') ?> Tous les lieux</a>
        </aside>
    </div>
</div>
