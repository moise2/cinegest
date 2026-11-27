<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $acteurs */
$this->extend('front/layout');
?>
<?php $this->start('title') ?>Acteurs<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><?= crumbs(['Acteurs' => null]) ?><?php $this->stop() ?>

<div>
    <div class="page-head">
        <div>
            <h1>Acteurs</h1>
            <p><?= number($acteurs->total) ?> acteur<?= $acteurs->total > 1 ? 's' : '' ?><?= $nationalite !== '' ? ' · ' . e($nationalite) : ' au casting de nos productions' ?></p>
        </div>
    </div>
    <form method="get" action="<?= e(url('/acteurs')) ?>" class="filterbar">
        <div class="field-search ms-chips" id="acteurs-nat">
            <?= icon('search') ?>
            <input type="search" name="q" class="ms-input" value="<?= e($q) ?>" placeholder="Rechercher un acteur par nom ou prénom…" aria-label="Rechercher un acteur">
        </div>
        <div class="filterbar-end">
            <?= $this->insert('front/partials/multiselect', [
                'name' => 'nat[]', 'label' => 'Nationalités', 'chips' => 'acteurs-nat', 'search' => 'Rechercher une nationalité…',
                'options' => array_map(static fn ($n) => ['value' => $n, 'label' => $n, 'icon' => 'globe'], $nationalites),
                'selected' => $selected ?? [],
            ]) ?>
            <?php if ($q !== '' || $nationalite !== ''): ?><a class="reset" href="<?= e(url('/acteurs')) ?>" title="Réinitialiser les filtres"><?= icon('refresh') ?><span>Réinitialiser</span></a><?php endif ?>
        </div>
    </form>

    <?php if ($acteurs->isEmpty()): ?>
        <div class="empty"><?= icon('users') ?><h3>Aucun acteur trouvé</h3><p>Essayez une autre orthographe.</p></div>
    <?php else: ?>
        <div class="grid-people">
            <?php foreach ($acteurs->items as $a): ?>
                <a href="<?= e(url('/acteurs/' . $a['id'])) ?>" class="person">
                    <?= $this->insert('front/partials/avatar', ['person' => $a, 'size' => '']) ?>
                    <strong><?= e($a['prenoms'] . ' ' . $a['nom']) ?></strong>
                    <small><?= (int) $a['nb_films'] ?> film<?= $a['nb_films'] > 1 ? 's' : '' ?><?= $a['nationalite'] ? ' · ' . e($a['nationalite']) : '' ?></small>
                </a>
            <?php endforeach ?>
        </div>
        <?= $acteurs->links() ?>
    <?php endif ?>
</div>
