<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $items */
use App\Support\Lists;

$this->extend('admin/layout');
?>
<?php $this->start('title') ?>Lieux de tournage<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Production</li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('lieux.create')): ?><a href="<?= e(url('/admin/lieux/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Nouveau lieu</a><?php endif ?>
<?php $this->stop() ?>

<div class="card">
    <div class="card-header"><h2 class="card-title">Repérages &amp; décors <span class="badge badge-primary badge-pill"><?= number($items->total) ?></span></h2></div>
    <?= $this->insert('admin/partials/toolbar', [
        'placeholder' => 'Nom, ville, pays, adresse…',
        'selects' => ['type' => ['Tous les types', $types], 'ville' => ['Toutes les villes', array_combine($villes, $villes)]],
    ]) ?>
    <?php if ($items->isEmpty()): ?>
        <?= $this->insert('admin/partials/empty', ['icon' => 'map-pin', 'title' => 'Aucun lieu', 'text' => 'Enregistrez vos lieux de tournage pour y planifier des scènes.', 'action' => can('lieux.create') ? '/admin/lieux/create' : null, 'actionLabel' => 'Ajouter un lieu']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Lieu</th><th>Type</th><th>Ville</th><th>Pays</th><th>Scènes</th><th>Films</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items->items as $l): ?>
                    <tr>
                        <td>
                            <div class="user-cell">
                                <span class="avatar avatar-sm" style="--h:<?= hue($l['nom_lieu']) ?>">
                                    <?php if ($l['image']): ?><img src="<?= e(url($l['image'])) ?>" alt=""><?php else: ?><?= icon('map-pin') ?><?php endif ?>
                                </span>
                                <div><strong><?= e($l['nom_lieu']) ?></strong><span><?= e($l['adresse'] ?: '—') ?></span></div>
                            </div>
                        </td>
                        <td><span class="badge badge-info"><?= e(Lists::label(Lists::TYPE_LIEUX, $l['type_lieu'])) ?></span></td>
                        <td><?= e($l['ville']) ?></td>
                        <td><?= e($l['pays']) ?></td>
                        <td><a href="<?= e(url('/admin/scenes?lieu=' . $l['id'])) ?>"><?= (int) $l['nb_scenes'] ?></a></td>
                        <td><?= (int) $l['nb_films'] ?></td>
                        <td class="text-end">
                            <div class="actions">
                                <a href="<?= e(url('/lieux/' . $l['id'])) ?>" target="_blank" rel="noopener" class="btn btn-icon btn-sm btn-info-light" title="Voir sur le site"><?= icon('external') ?></a>
                                <?= $this->insert('admin/partials/actions', ['row' => $l, 'base' => '/admin/lieux', 'perm' => 'lieux', 'name' => $l['nom_lieu']]) ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= $this->insert('admin/partials/table-foot', ['items' => $items]) ?>
    <?php endif ?>
</div>
