<?php
/**
 * Vitrine en carrousel 3D : la carte centrale est mise en avant, les voisines s'estompent.
 * @var string $title
 * @var ?string $more
 * @var array  $films
 */
use App\Support\Lists;

$films = array_values($films);
$start = (int) floor((count($films) - 1) / 2);
?>
<section class="showcase reveal" data-showcase data-start="<?= $start ?>">
    <div class="rail-head">
        <h2><?= e($title) ?></h2>
        <div class="rail-nav">
            <?php if (!empty($more)): ?><a class="link" href="<?= e(url($more)) ?>">Tout afficher <?= icon('chevron-right') ?></a><?php endif ?>
            <button class="rail-btn" type="button" aria-label="Film précédent" data-sc-prev><?= icon('chevron-left') ?></button>
            <button class="rail-btn" type="button" aria-label="Film suivant" data-sc-next><?= icon('chevron-right') ?></button>
        </div>
    </div>

    <div class="sc-stage" aria-roledescription="carrousel">
        <?php foreach ($films as $i => $f): $year = $f['date_sortie'] ? date('Y', strtotime($f['date_sortie'])) : ''; ?>
            <a class="sc-card" href="<?= e(url('/films/' . $f['slug'])) ?>" data-sc-card aria-label="<?= e($f['titre']) ?>">
                <?= $this->insert('front/partials/art', ['seed' => $f['titre'], 'image' => $f['affiche'], 'kicker' => $f['genre'], 'title' => $f['titre'], 'foot' => $year, 'class' => '']) ?>
                <span class="sc-panel">
                    <span class="sc-stats">
                        <span><?= icon('video') ?> <?= (int) $f['nb_scenes'] ?> scènes</span>
                        <?php if ($f['duree']): ?><span><?= icon('clock') ?> <?= e(duration((int) $f['duree'])) ?></span><?php endif ?>
                    </span>
                    <span class="sc-pill"><?= e(Lists::label(Lists::FILM_STATUTS, $f['statut'])) ?></span>
                </span>
            </a>
        <?php endforeach ?>
    </div>

    <div class="sc-infos">
        <?php foreach ($films as $i => $f): $year = $f['date_sortie'] ? date('Y', strtotime($f['date_sortie'])) : ''; ?>
            <div class="sc-info" data-sc-info>
                <div class="sc-info-main">
                    <span class="sc-badge"><?= e($f['genre']) ?></span>
                    <h3><?= e($f['titre']) ?></h3>
                    <div class="sc-meta">
                        <span class="status is-<?= e(Lists::FILM_STATUTS[$f['statut']]['color'] ?? 'secondary') ?>"><?= e(Lists::label(Lists::FILM_STATUTS, $f['statut'])) ?></span>
                        <?php if ($year): ?><span class="dot-sep"></span><span>Sortie <?= e($f['date_sortie'] >= date('Y-m-d') ? 'prévue le ' . date_fr($f['date_sortie']) : $year) ?></span><?php endif ?>
                        <span class="dot-sep"></span><span><?= (int) $f['nb_acteurs'] ?> acteurs</span>
                    </div>
                    <?php if ($f['synopsis']): ?><p><?= e($f['synopsis']) ?></p><?php endif ?>
                </div>
                <a class="btn btn-red" href="<?= e(url('/films/' . $f['slug'])) ?>"><?= icon('play-fill') ?> Voir la fiche</a>
            </div>
        <?php endforeach ?>
    </div>
</section>
