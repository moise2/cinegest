<?php
/**
 * Diapositive du bandeau.
 * @var array  $film
 * @var bool   $active
 * @var string $kicker
 * @var bool   $detail  true sur la fiche du film
 */
use App\Support\Lists;

$year = $film['date_sortie'] ? date('Y', strtotime($film['date_sortie'])) : null;
$embed = video_embed($film['bande_annonce_url'] ?? null);
$statusColor = Lists::FILM_STATUTS[$film['statut']]['color'] ?? 'secondary';
// Taille du titre adaptée à sa longueur
$len = mb_strlen($film['titre']);
$sizeClass = $len > 30 ? ' is-xlong' : ($len > 18 ? ' is-long' : '');
// Carrousel d'accueil : une diapositive sur deux dans les rouges (rouge cinéma, écarlate, bordeaux)
$hue = tone($film['titre']);
if (isset($index) && $index % 2 === 0) {
    $hue = [356, 6, 342][intdiv((int) $index, 2) % 3];
}
$isRed = $hue >= 330 || $hue <= 15;
?>
<div class="hero-slide<?= !empty($active) ? ' is-active' : '' ?><?= $isRed ? ' is-red' : '' ?>" data-slide>
    <div class="hero-bg art<?= $film['affiche'] ? ' has-img' : '' ?>" style="--h:<?= $hue ?>">
        <?php if ($film['affiche']): ?><img src="<?= e(url($film['affiche'])) ?>" alt="" <?= !empty($active) ? 'fetchpriority="high"' : 'loading="lazy"' ?>><span class="art-tint"></span><?php endif ?>
    </div>
    <div class="hero-beam"></div>
    <div class="hero-mark<?= $sizeClass ?>" aria-hidden="true"><?= e($film['titre']) ?></div>
    <div class="hero-shade"></div>

    <div class="hero-content">
        <div class="hero-kicker">
            <span class="chip-glass chip-red"><?= e($kicker) ?></span>
            <span class="chip-glass"><?= e($film['genre']) ?></span>
            <?php if ((int) ($film['nb_acteurs'] ?? 0) > 0): ?><span class="chip-glass"><?= icon('users') ?> <?= (int) $film['nb_acteurs'] ?> acteurs</span><?php endif ?>
        </div>
        <?php if (!empty($detail)): ?>
            <h1 class="hero-title<?= $sizeClass ?>"><?= e($film['titre']) ?></h1>
        <?php else: ?>
            <h2 class="hero-title<?= $sizeClass ?>"><?= e($film['titre']) ?></h2>
        <?php endif ?>
        <div class="hero-meta">
            <?php if ($year): ?><span><?= icon('calendar') ?> <?= e($year) ?></span><?php endif ?>
            <?php if ($film['duree']): ?><span class="dot-sep"></span><span><?= icon('clock') ?> <?= e(duration((int) $film['duree'])) ?></span><?php endif ?>
            <span class="dot-sep"></span><span class="status is-<?= e($statusColor) ?>"><?= e(Lists::label(Lists::FILM_STATUTS, $film['statut'])) ?></span>
        </div>
        <?php if ($film['synopsis']): ?><p class="hero-text"><?= e(str_limit(strtok((string) $film['synopsis'], "\n"), 210)) ?></p><?php endif ?>
        <div class="hero-actions">
            <?php if (!empty($detail)): ?>
                <a href="#apercu" class="btn btn-red" data-teaser-open><?= icon('play-fill') ?> Voir l'aperçu</a>
                <?php if ($embed): ?><a href="#bande-annonce" class="btn btn-glass"><?= icon('video') ?> Bande-annonce</a><?php endif ?>
                <a href="#distribution" class="btn btn-glass"><?= icon('users') ?> Distribution</a>
                <?= $this->insert('front/partials/fav-button', ['type' => 'film', 'id' => (int) $film['id'], 'class' => 'btn btn-glass']) ?>
            <?php else: ?>
                <a href="<?= e(url('/films/' . $film['slug'])) ?>" class="btn btn-red"><?= icon('play-fill') ?> Découvrir</a>
                <a href="<?= e(url('/films/' . $film['slug'] . '#a-propos')) ?>" class="btn btn-glass"><?= icon('info') ?> Plus d'infos</a>
            <?php endif ?>
        </div>
    </div>

    <div class="hero-poster" aria-hidden="true">
        <?= $this->insert('front/partials/art', [
            'seed' => $film['titre'], 'image' => $film['affiche'], 'kicker' => $film['genre'],
            'title' => $film['titre'], 'foot' => $year, 'class' => '',
        ]) ?>
    </div>
</div>
