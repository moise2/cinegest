<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $items */
$this->extend('admin/layout');
$colors = ['', 'secondary', 'success', 'warning', 'info', 'danger'];
?>
<?php $this->start('title') ?>Équipes techniques<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Casting &amp; équipes</li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('equipes.create')): ?><a href="<?= e(url('/admin/equipes/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Nouvelle équipe</a><?php endif ?>
<?php $this->stop() ?>

<div class="card">
    <div class="card-header"><h2 class="card-title">Équipes <span class="badge badge-primary badge-pill"><?= number($items->total) ?></span></h2></div>
    <?= $this->insert('admin/partials/toolbar', [
        'placeholder' => "Nom de l'équipe, département…",
        'selects' => ['departement' => ['Tous les départements', array_combine($departements, $departements)]],
    ]) ?>
    <?php if ($items->isEmpty()): ?>
        <?= $this->insert('admin/partials/empty', ['icon' => 'layers', 'title' => 'Aucune équipe', 'text' => 'Créez des équipes (image, son, décors…) puis rattachez-y les techniciens.', 'action' => can('equipes.create') ? '/admin/equipes/create' : null, 'actionLabel' => 'Créer une équipe']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Équipe</th><th>Département</th><th>Techniciens</th><th>Films</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items->items as $eq): ?>
                    <tr>
                        <td>
                            <div class="user-cell">
                                <span class="avatar avatar-sm avatar-icon <?= $colors[crc32($eq['departement']) % count($colors)] ?>"><?= icon('layers') ?></span>
                                <div><a class="link" href="<?= e(url('/admin/equipes/' . $eq['id'])) ?>"><?= e($eq['nom_equipe']) ?></a><span><?= e(str_limit($eq['description'], 60)) ?></span></div>
                            </div>
                        </td>
                        <td><span class="badge badge-secondary"><?= e($eq['departement']) ?></span></td>
                        <td><a href="<?= e(url('/admin/techniciens?equipe=' . $eq['id'])) ?>"><?= (int) $eq['nb_techniciens'] ?></a></td>
                        <td><?= (int) $eq['nb_films'] ?></td>
                        <td class="text-end"><?= $this->insert('admin/partials/actions', ['row' => $eq, 'base' => '/admin/equipes', 'perm' => 'equipes', 'show' => true, 'name' => $eq['nom_equipe']]) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= $this->insert('admin/partials/table-foot', ['items' => $items]) ?>
    <?php endif ?>
</div>
