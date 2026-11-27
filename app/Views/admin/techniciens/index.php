<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $items */
$this->extend('admin/layout');
?>
<?php $this->start('title') ?>Techniciens<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Casting &amp; équipes</li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('techniciens.create')): ?><a href="<?= e(url('/admin/techniciens/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Nouveau technicien</a><?php endif ?>
<?php $this->stop() ?>

<div class="card">
    <div class="card-header"><h2 class="card-title">Personnel technique <span class="badge badge-primary badge-pill"><?= number($items->total) ?></span></h2></div>
    <?= $this->insert('admin/partials/toolbar', [
        'placeholder' => 'Nom, spécialité, équipe…',
        'selects' => ['equipe' => ['Toutes les équipes', $equipes]],
    ]) ?>
    <?php if ($items->isEmpty()): ?>
        <?= $this->insert('admin/partials/empty', ['icon' => 'users', 'title' => 'Aucun technicien', 'text' => 'Ajoutez les membres de vos équipes techniques.', 'action' => can('techniciens.create') ? '/admin/techniciens/create' : null, 'actionLabel' => 'Ajouter un technicien']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Technicien</th><th>Spécialité</th><th>Équipe</th><th>Contact</th><th>Contrats</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items->items as $t): ?>
                    <tr>
                        <td><div class="user-cell"><?= $this->insert('admin/partials/avatar', ['person' => $t, 'class' => 'avatar-rounded']) ?>
                            <div><a class="link" href="<?= e(url('/admin/techniciens/' . $t['id'])) ?>"><?= e($t['nom_complet']) ?></a><span><?= e($t['email'] ?? '') ?></span></div></div></td>
                        <td><?= e($t['specialite'] ?: '—') ?></td>
                        <td><a href="<?= e(url('/admin/equipes/' . $t['equipe_id'])) ?>"><?= e($t['nom_equipe']) ?></a><div class="text-muted fs-11"><?= e($t['departement']) ?></div></td>
                        <td class="nowrap"><?= e($t['telephone'] ?: '—') ?></td>
                        <td><span class="badge badge-secondary"><?= (int) $t['nb_contrats'] ?></span></td>
                        <td class="text-end"><?= $this->insert('admin/partials/actions', ['row' => $t, 'base' => '/admin/techniciens', 'perm' => 'techniciens', 'show' => true, 'name' => $t['nom_complet']]) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= $this->insert('admin/partials/table-foot', ['items' => $items]) ?>
    <?php endif ?>
</div>
