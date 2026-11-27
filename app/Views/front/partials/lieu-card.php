<?php
/** @var array $lieu */
use App\Support\Lists;

$n = (int) ($lieu['nb_scenes'] ?? 0);
?>
<a href="<?= e(url('/lieux/' . $lieu['id'])) ?>" class="place">
    <?= $this->insert('front/partials/art', [
        'seed' => $lieu['nom_lieu'] . $lieu['ville'], 'image' => $lieu['image'] ?? null,
        'kicker' => Lists::label(Lists::TYPE_LIEUX, $lieu['type_lieu']), 'title' => $lieu['nom_lieu'], 'foot' => null, 'class' => '',
        'visual' => url('/lieux/' . $lieu['id'] . '/visuel'),
    ]) ?>
    <span class="place-meta">
        <span><?= icon('map-pin') ?><?= e($lieu['ville']) ?>, <?= e($lieu['pays']) ?></span>
        <span><?= $n ?> scène<?= $n > 1 ? 's' : '' ?></span>
    </span>
</a>
