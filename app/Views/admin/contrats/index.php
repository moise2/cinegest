<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $items */
use App\Support\Lists;

$this->extend('admin/layout');
?>
<?php $this->start('title') ?>Contrats<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Casting &amp; équipes</li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('contrats.create')): ?><a href="<?= e(url('/admin/contrats/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Nouveau contrat</a><?php endif ?>
<?php $this->stop() ?>

<div class="card">
    <div class="card-header"><h2 class="card-title">Contrats <span class="badge badge-primary badge-pill"><?= number($items->total) ?></span></h2></div>
    <?= $this->insert('admin/partials/toolbar', [
        'placeholder' => 'Référence, film, signataire…',
        'selects' => [
            'film'   => ['Tous les films', $films],
            'type'   => ['Tous les types', $types],
            'statut' => ['Tous les statuts', Lists::options($statuts)],
        ],
    ]) ?>
    <?php if ($items->isEmpty()): ?>
        <?= $this->insert('admin/partials/empty', ['icon' => 'file-text', 'title' => 'Aucun contrat', 'text' => 'Établissez les contrats de vos acteurs et techniciens.', 'action' => can('contrats.create') ? '/admin/contrats/create' : null, 'actionLabel' => 'Nouveau contrat']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Référence</th><th>Signataire</th><th>Film</th><th>Type</th><th>Période</th><th class="text-end">Rémunération</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items->items as $c): ?>
                    <tr>
                        <td><a class="link" href="<?= e(url('/admin/contrats/' . $c['id'])) ?>"><?= e($c['reference']) ?></a></td>
                        <td>
                            <div class="user-cell">
                                <span class="avatar avatar-sm avatar-rounded avatar-icon <?= $c['signataire_type'] === 'acteur' ? '' : 'secondary' ?>"><?= icon($c['signataire_type'] === 'acteur' ? 'star' : 'sliders') ?></span>
                                <div><strong><?= e($c['signataire_nom']) ?></strong><span><?= $c['signataire_type'] === 'acteur' ? 'Acteur' : 'Technicien' ?></span></div>
                            </div>
                        </td>
                        <td><?= e($c['film_titre']) ?></td>
                        <td class="nowrap"><?= e(Lists::label(Lists::CONTRAT_TYPES, $c['type_contrat'])) ?></td>
                        <td class="nowrap fs-12"><?= e(date_fr($c['date_debut'], true, true)) ?> → <?= e(date_fr($c['date_fin'], true, true)) ?><?php if ($c['duree_jours']): ?><div class="text-muted fs-11"><?= (int) $c['duree_jours'] ?> jours</div><?php endif ?></td>
                        <td class="text-end nowrap"><strong><?= e(money($c['remuneration'])) ?></strong></td>
                        <td><?= Lists::badge(Lists::CONTRAT_STATUTS, $c['statut']) ?></td>
                        <td class="text-end"><?= $this->insert('admin/partials/actions', ['row' => $c, 'base' => '/admin/contrats', 'perm' => 'contrats', 'show' => true, 'name' => $c['reference']]) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= $this->insert('admin/partials/table-foot', ['items' => $items]) ?>
    <?php endif ?>
</div>
