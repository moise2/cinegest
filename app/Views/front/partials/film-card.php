<?php
/** @var array $film */
$year = $film['date_sortie'] ? date('Y', strtotime($film['date_sortie'])) : '';
$flag = match ($film['statut']) {
    'en_tournage' => ['En tournage', 'hot'],
    'post_production' => ['Post-production', ''],
    'en_preparation' => ['Prochainement', ''],
    default => null,
};
$caption = $caption ?? true;
?>
<a href="<?= e(url('/films/' . $film['slug'])) ?>" class="card" aria-label="<?= e($film['titre']) ?>">
    <?= $this->insert('front/partials/art', [
        'seed' => $film['titre'], 'image' => $film['affiche'], 'kicker' => $film['genre'],
        'title' => $film['titre'], 'foot' => $year, 'class' => '',
    ]) ?>
    <?php if ($flag): ?><span class="card-flag <?= $flag[1] ?>"><?= e($flag[0]) ?></span><?php endif ?>
    <span class="card-info" aria-hidden="true">
        <small><?php if ($film['duree']): ?><?= icon('clock') ?><?= e(duration((int) $film['duree'])) ?><?php else: ?><?= e($film['genre']) ?><?php endif ?></small>
        <span class="round"><?= icon('play-fill') ?></span>
    </span>
    <?php if ($caption !== false): ?>
        <span class="card-caption">
            <strong><?= e($film['titre']) ?></strong>
            <small><?= e($caption === true ? trim($film['genre'] . ($year ? ' · ' . $year : '')) : $caption) ?></small>
        </span>
    <?php endif ?>
</a>
