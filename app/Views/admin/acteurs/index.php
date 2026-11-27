<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $items */
$this->extend('admin/layout');
?>
<?php $this->start('title') ?>Acteurs<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Casting &amp; équipes</li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('acteurs.create')): ?><a href="<?= e(url('/admin/acteurs/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Nouvel acteur</a><?php endif ?>
<?php $this->stop() ?>

<div class="card">
    <div class="card-header"><h2 class="card-title">Fichier des acteurs <span class="badge badge-primary badge-pill"><?= number($items->total) ?></span></h2></div>
    <?= $this->insert('admin/partials/toolbar', [
        'placeholder' => 'Nom, prénoms, nationalité…',
        'selects' => ['nationalite' => ['Toutes nationalités', array_combine($nationalites, $nationalites)]],
    ]) ?>
    <?php if ($items->isEmpty()): ?>
        <?= $this->insert('admin/partials/empty', ['icon' => 'star', 'title' => 'Aucun acteur', 'text' => 'Ajoutez des acteurs pour constituer vos castings.', 'action' => can('acteurs.create') ? '/admin/acteurs/create' : null, 'actionLabel' => 'Ajouter un acteur']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Acteur</th><th>Nationalité</th><th>Naissance</th><th>Âge</th><th>Films</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items->items as $a): ?>
                    <tr>
                        <td>
                            <div class="user-cell">
                                <?= $this->insert('admin/partials/avatar', ['person' => $a, 'class' => 'avatar-rounded']) ?>
                                <div><a class="link" href="<?= e(url('/admin/acteurs/' . $a['id'])) ?>"><?= e($a['prenoms'] . ' ' . $a['nom']) ?></a><span>#<?= (int) $a['id'] ?></span></div>
                            </div>
                        </td>
                        <td><?= e($a['nationalite'] ?: '—') ?></td>
                        <td class="nowrap"><?= e(date_fr($a['date_naissance'], true, true)) ?></td>
                        <td><?= ($age = age($a['date_naissance'])) !== null ? $age . ' ans' : '—' ?></td>
                        <td><span class="badge badge-secondary"><?= (int) $a['nb_films'] ?> film(s)</span></td>
                        <td class="text-end"><?= $this->insert('admin/partials/actions', ['row' => $a, 'base' => '/admin/acteurs', 'perm' => 'acteurs', 'show' => true, 'name' => $a['prenoms'] . ' ' . $a['nom']]) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= $this->insert('admin/partials/table-foot', ['items' => $items]) ?>
    <?php endif ?>
</div>
