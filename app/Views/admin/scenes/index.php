<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $items */
use App\Support\Lists;

$this->extend('admin/layout');
?>
<?php $this->start('title') ?>Scènes<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Production</li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('scenes.create')): ?><a href="<?= e(url('/admin/scenes/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Nouvelle scène</a><?php endif ?>
<?php $this->stop() ?>

<div class="card">
    <div class="card-header"><h2 class="card-title">Découpage des scènes <span class="badge badge-primary badge-pill"><?= number($items->total) ?></span></h2></div>
    <?= $this->insert('admin/partials/toolbar', [
        'placeholder' => 'Intitulé, film, lieu…',
        'selects' => [
            'film'   => ['Tous les films', $films],
            'lieu'   => ['Tous les lieux', $lieux],
            'statut' => ['Tous les statuts', Lists::options($statuts)],
        ],
    ]) ?>
    <?php if ($items->isEmpty()): ?>
        <?= $this->insert('admin/partials/empty', ['icon' => 'video', 'title' => 'Aucune scène', 'text' => 'Aucune scène ne correspond à ces critères.', 'action' => can('scenes.create') ? '/admin/scenes/create' : null, 'actionLabel' => 'Ajouter une scène']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>N°</th><th>Scène</th><th>Film</th><th>Lieu de tournage</th><th>Date</th><th>Durée</th><th>Acteurs</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items->items as $s): ?>
                    <tr>
                        <td><span class="badge badge-primary"><?= (int) $s['numero'] ?></span></td>
                        <td><a class="link" href="<?= e(url('/admin/scenes/' . $s['id'])) ?>"><?= e($s['intitule']) ?></a></td>
                        <td><a href="<?= e(url('/admin/films/' . $s['film_id'] . '?tab=scenes')) ?>"><?= e($s['film_titre']) ?></a></td>
                        <td><?= e($s['nom_lieu']) ?> <span class="text-muted fs-12">· <?= e($s['ville']) ?></span></td>
                        <td class="nowrap"><?= e(date_fr($s['date_tournage'], true, true)) ?></td>
                        <td class="nowrap"><?= e(duration($s['duree_prevue'] ? (int) $s['duree_prevue'] : null)) ?></td>
                        <td><?= (int) $s['nb_acteurs'] ?></td>
                        <td><?= Lists::badge(Lists::SCENE_STATUTS, $s['statut']) ?></td>
                        <td class="text-end"><?= $this->insert('admin/partials/actions', ['row' => $s, 'base' => '/admin/scenes', 'perm' => 'scenes', 'show' => true, 'name' => $s['intitule']]) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= $this->insert('admin/partials/table-foot', ['items' => $items]) ?>
    <?php endif ?>
</div>
