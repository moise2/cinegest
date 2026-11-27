<?php
/** @var \App\Core\View $this */
use App\Support\Lists;

$this->extend('front/layout');
$embed = video_embed($film['bande_annonce_url']);
?>
<?php $this->start('title') ?><?= e($film['titre']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><?= crumbs(['Films' => '/films', $film['genre'] => '/films?genre=' . urlencode($film['genre']), $film['titre'] => null]) ?><?php $this->stop() ?>
<?php $this->start('description') ?><?= e(str_limit($film['synopsis'], 155)) ?><?php $this->stop() ?>

<section class="hero is-compact">
    <?= $this->insert('front/partials/hero-slide', ['film' => $film, 'active' => true, 'kicker' => 'Film', 'detail' => true]) ?>
</section>

<div>
    <div class="detail">
        <div>
            <?php if ($embed): ?>
                <section id="bande-annonce" class="box reveal">
                    <h2 class="section-title">Bande-annonce</h2>
                    <div class="video"><iframe src="<?= e($embed) ?>" title="Bande-annonce : <?= e($film['titre']) ?>" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>
                </section>
            <?php endif ?>

            <section id="distribution" class="box reveal">
                <h2 class="section-title">Distribution</h2>
                <?php if ($casting): ?>
                    <div class="cast">
                        <?php foreach ($casting as $a): ?>
                            <a class="person" href="<?= e(url('/acteurs/' . $a['id'])) ?>">
                                <?= $this->insert('front/partials/avatar', ['person' => $a, 'size' => '']) ?>
                                <strong><?= e($a['prenoms'] . ' ' . $a['nom']) ?></strong>
                                <small><?= e($a['nom_personnage']) ?></small>
                                <?php if ($a['type_role'] === 'principal'): ?><span class="role">Rôle principal</span><?php endif ?>
                            </a>
                        <?php endforeach ?>
                    </div>
                <?php else: ?>
                    <p class="muted">La distribution n'a pas encore été annoncée.</p>
                <?php endif ?>
            </section>

            <?php if ($scenes): ?>
                <section class="box reveal">
                    <h2 class="section-title">Scènes <span class="muted" style="font-weight:500">· <?= count($scenes) ?></span></h2>
                    <div class="episodes">
                        <?php foreach ($scenes as $s): ?>
                            <div class="episode">
                                <span class="episode-n"><?= (int) $s['numero'] ?></span>
                                <?= $this->insert('front/partials/art', ['seed' => $s['nom_lieu'], 'image' => null, 'kicker' => $s['ville'], 'title' => null, 'foot' => null, 'class' => 'episode-thumb']) ?>
                                <div class="episode-top">
                                    <strong><?= e($s['intitule']) ?></strong>
                                    <span><?= e(duration($s['duree_prevue'] ? (int) $s['duree_prevue'] : null)) ?></span>
                                </div>
                                <p>
                                    <span><?= icon('map-pin') ?><?= e($s['nom_lieu']) ?>, <?= e($s['ville']) ?></span>
                                    <span class="status is-<?= e(Lists::SCENE_STATUTS[$s['statut']]['color'] ?? 'secondary') ?>"><?= e(Lists::label(Lists::SCENE_STATUTS, $s['statut'])) ?></span>
                                </p>
                            </div>
                        <?php endforeach ?>
                    </div>
                </section>
            <?php endif ?>
        </div>

        <aside id="a-propos" class="box reveal">
            <h2 class="section-title">À propos</h2>
            <ul class="aside-list">
                <li><span>Genre</span><a href="<?= e(url('/films?genre=' . urlencode($film['genre']))) ?>"><?= e($film['genre']) ?></a></li>
                <li><span>Sortie</span><?= e(date_fr($film['date_sortie'])) ?></li>
                <li><span>Début du tournage</span><?= e(date_fr($film['date_debut_tournage'])) ?></li>
                <li><span>Durée</span><?= e(duration($film['duree'] ? (int) $film['duree'] : null)) ?></li>
                <li><span>Budget</span><?= e(money($film['budget'], true)) ?></li>
                <?php if ($lieux): ?>
                    <li><span>Lieux de tournage</span>
                        <?php foreach ($lieux as $i => $l): ?><?= $i ? ', ' : '' ?><a href="<?= e(url('/lieux/' . $l['id'])) ?>"><?= e($l['nom_lieu']) ?></a><?php endforeach ?>
                    </li>
                <?php endif ?>
                <?php if ($equipes): ?>
                    <li><span>Équipes techniques</span><?= e(implode(', ', array_column($equipes, 'nom_equipe'))) ?></li>
                <?php endif ?>
            </ul>
        </aside>
    </div>
</div>

<?php if ($similar): ?>
    <div class="section">
        <?php
        $items = '';
        foreach ($similar as $s) {
            $items .= $this->insert('front/partials/film-card', ['film' => $s, 'caption' => false]);
        }
        ?>
        <?= $this->insert('front/partials/rail', ['title' => 'Dans le même genre', 'more' => '/films?genre=' . urlencode($film['genre']), 'items' => $items, 'kind' => 'films', 'count' => count($similar)]) ?>
    </div>
<?php endif ?>
