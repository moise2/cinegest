<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $items */
$this->extend('admin/layout');
$superRole = (string) config('security.super_role');
?>
<?php $this->start('title') ?>Rôles &amp; permissions<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Administration</li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('roles.create')): ?><a href="<?= e(url('/admin/roles/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Nouveau rôle</a><?php endif ?>
<?php $this->stop() ?>

<div class="alert alert-info"><?= icon('info') ?><div>Chaque rôle regroupe des <strong>permissions</strong> (consulter, créer, modifier, supprimer) par module. Chaque utilisateur a un rôle et en reçoit les permissions. Le rôle <strong>Super administrateur</strong> dispose de tous les droits.</div></div>

<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(280px,1fr))">
    <?php foreach ($items->items as $r): ?>
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-center gap-2 mb-2">
                    <span class="avatar avatar-icon <?= e($r['color']) ?>"><?= icon($r['slug'] === $superRole ? 'award' : 'shield') ?></span>
                    <div style="min-width:0">
                        <h3 class="fs-15 mb-0"><?= e($r['name']) ?></h3>
                        <span class="text-muted fs-11"><?= e($r['slug']) ?><?= (int) $r['is_system'] ? ' · système' : '' ?></span>
                    </div>
                </div>
                <p class="text-muted fs-12" style="min-height:2.4em"><?= e($r['description'] ?: '—') ?></p>
                <div class="d-flex gap-2 mb-2">
                    <span class="badge badge-secondary"><?= icon('users') ?> <?= (int) $r['nb_users'] ?> utilisateur(s)</span>
                    <span class="badge badge-<?= e($r['color']) ?>"><?= icon('key') ?> <?= $r['slug'] === $superRole ? 'Tous les droits' : (int) $r['nb_permissions'] . ' permission(s)' ?></span>
                </div>
            </div>
            <div class="card-footer d-flex justify-between align-center">
                <a href="<?= e(url('/admin/roles/' . $r['id'])) ?>" class="btn btn-sm btn-light"><?= icon('eye') ?> Détails</a>
                <?php if ($r['slug'] !== $superRole || \App\Core\Auth::isSuperAdmin()): ?>
                    <?= $this->insert('admin/partials/actions', ['row' => $r, 'base' => '/admin/roles', 'perm' => 'roles', 'name' => $r['name']]) ?>
                <?php endif ?>
            </div>
        </div>
    <?php endforeach ?>
</div>
<div class="mt-3"><?= $items->links() ?></div>
