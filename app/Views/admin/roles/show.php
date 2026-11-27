<?php
/** @var \App\Core\View $this @var array $item */
use App\Support\Lists;

$this->extend('admin/layout');
$isSuper = $item['slug'] === config('security.super_role');
?>
<?php $this->start('title') ?><?= e($item['name']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/roles')) ?>">Rôles &amp; permissions</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('roles.edit') && (!$isSuper || \App\Core\Auth::isSuperAdmin())): ?><a href="<?= e(url('/admin/roles/' . $item['id'] . '/edit')) ?>" class="btn btn-primary"><?= icon('edit') ?> Modifier</a><?php endif ?>
<?php $this->stop() ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Permissions accordées</h2><span class="badge badge-<?= e($item['color']) ?>"><?= e($item['name']) ?></span></div>
            <div class="table-responsive">
                <table class="table perm-table">
                    <thead><tr><th>Module</th><?php foreach (Lists::ACTIONS as $label): ?><th><?= e($label) ?></th><?php endforeach ?></tr></thead>
                    <tbody>
                    <?php foreach ($matrix as $module => $perms): ?>
                        <tr>
                            <td><strong><?= e(Lists::MODULES[$module] ?? $module) ?></strong></td>
                            <?php foreach (array_keys(Lists::ACTIONS) as $action): ?>
                                <td>
                                    <?php if (!isset($perms[$action])): ?><span class="text-muted">—</span>
                                    <?php elseif ($isSuper || in_array((int) $perms[$action]['id'], $selected, true)): ?><span class="text-success"><?= icon('check-circle') ?></span>
                                    <?php else: ?><span class="text-muted"><?= icon('x') ?></span><?php endif ?>
                                </td>
                            <?php endforeach ?>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Utilisateurs (<?= count($users) ?>)</h2></div>
            <ul class="list">
                <?php foreach ($users as $u): ?>
                    <li class="list-item">
                        <?= $this->insert('admin/partials/avatar', ['person' => $u, 'class' => 'avatar-sm avatar-rounded']) ?>
                        <div style="min-width:0"><strong style="font-size:.78rem"><?= e($u['name']) ?></strong><div class="text-muted fs-11 truncate"><?= e($u['email']) ?></div></div>
                        <span class="meta"><span class="dot-status <?= (int) $u['is_active'] ? '' : 'off' ?>"></span></span>
                    </li>
                <?php endforeach ?>
                <?php if (!$users): ?><li class="list-item text-muted">Aucun utilisateur.</li><?php endif ?>
            </ul>
        </div>
    </div>
</div>
