<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $lieux */
use App\Support\Lists;

$this->extend('front/layout');
?>
<?php $this->start('title') ?>Lieux de tournage<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><?= crumbs(['Lieux de tournage' => null]) ?><?php $this->stop() ?>

<div>
    <div class="page-head">
        <div>
            <h1>Lieux de tournage</h1>
            <p><?= number($lieux->total) ?> lieu<?= $lieux->total > 1 ? 'x' : '' ?> · studios, décors naturels et sites où nos films ont été tournés</p>
        </div>
    </div>
    <form method="get" action="<?= e(url('/lieux')) ?>" class="filterbar">
        <div class="field-search ms-chips" id="lieux-types">
            <?= icon('search') ?>
            <input type="search" name="q" class="ms-input" value="<?= e($q) ?>" placeholder="Rechercher un lieu, une ville, un pays…" aria-label="Rechercher un lieu">
        </div>
        <div class="filterbar-end">
            <?= $this->insert('front/partials/multiselect', [
                'name' => 'types[]', 'label' => 'Types de lieux', 'chips' => 'lieux-types', 'search' => 'Rechercher un type de lieu…',
                'options' => array_map(static fn ($k, $l) => ['value' => $k, 'label' => $l, 'icon' => 'map-pin'], array_keys(Lists::TYPE_LIEUX), Lists::TYPE_LIEUX),
                'selected' => $types ?? [],
            ]) ?>
            <button type="submit" class="btn btn-sm"><?= icon('search') ?> Rechercher</button>
            <?php if ($q !== '' || !empty($types)): ?><a class="reset" href="<?= e(url('/lieux')) ?>" title="Réinitialiser les filtres"><?= icon('refresh') ?><span>Réinitialiser</span></a><?php endif ?>
        </div>
    </form>
    <div class="pills pills-row">
        <a class="pill <?= empty($types) ? 'active' : '' ?>" href="<?= e(url('/lieux' . ($q !== '' ? '?q=' . urlencode($q) : ''))) ?>">Tous</a>
        <?php foreach (Lists::TYPE_LIEUX as $key => $label): ?>
            <a class="pill <?= $type === $key ? 'active' : '' ?>" href="<?= e(url('/lieux?' . http_build_query(array_filter(['type' => $key, 'q' => $q])))) ?>"><?= e($label) ?></a>
        <?php endforeach ?>
    </div>

    <?php if ($lieux->isEmpty()): ?>
        <div class="empty"><?= icon('map-pin') ?><h3>Aucun lieu trouvé</h3><p>Essayez une autre ville ou un autre type de lieu.</p></div>
    <?php else: ?>
        <div class="grid-places">
            <?php foreach ($lieux->items as $lieu): ?><?= $this->insert('front/partials/lieu-card', ['lieu' => $lieu]) ?><?php endforeach ?>
        </div>
        <?= $lieux->links() ?>
    <?php endif ?>
</div>
