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
// Une affiche générée porte les noms des acteurs en tête : le statut passe sous l'affiche
$isPoster = str_contains((string) ($film['affiche'] ?? ''), '/affiches/');
?>
<a href="<?= e(\App\Models\Film::production($film)) ?>" class="card" aria-label="<?= e($film['titre']) ?>">
    <?= $this->insert('front/partials/art', [
        'seed' => $film['titre'], 'image' => $film['affiche'], 'kicker' => $film['genre'],
        'title' => $film['titre'], 'foot' => $year, 'class' => '',
    ]) ?>
    <?php if ($flag && !$isPoster): ?><span class="card-flag <?= $flag[1] ?>"><?= e($flag[0]) ?></span><?php endif ?>
    <span class="card-info" aria-hidden="true">
        <small><?php if ($film['duree']): ?><?= icon('clock') ?><?= e(duration((int) $film['duree'])) ?><?php else: ?><?= e($film['genre']) ?><?php endif ?></small>
        <span class="round"><?= icon('play-fill') ?></span>
    </span>
    <?php if ($caption !== false): ?>
        <span class="card-caption">
            <strong><?= e($film['titre']) ?></strong>
            <?php if ($flag && $isPoster): ?><em class="card-state <?= $flag[1] ?>"><?= e($flag[0]) ?></em><?php endif ?>
            <small><?= e($caption === true ? trim((($film['type_production'] ?? 'film') === 'serie' ? 'Série · ' : '') . $film['genre'] . ($year ? ' · ' . $year : '')) : $caption) ?><?php if (!empty($film['note_moyenne'])): ?> <span class="card-rate" title="Note du public : <?= e(number_format((float) $film['note_moyenne'], 1, ',', ' ')) ?> sur 5 (<?= (int) $film['nb_notes'] ?> avis)">★ <?= e(number_format((float) $film['note_moyenne'], 1, ',', ' ')) ?></span><?php endif ?></small>
        </span>
    <?php endif ?>
</a>
