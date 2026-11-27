<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $items */
$this->extend('admin/layout');
?>
<?php $this->start('title') ?>Utilisateurs<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Administration</li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('users.create')): ?><a href="<?= e(url('/admin/users/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Nouvel utilisateur</a><?php endif ?>
<?php $this->stop() ?>

<div class="card">
    <div class="card-header"><h2 class="card-title">Comptes du back-office <span class="badge badge-primary badge-pill"><?= number($items->total) ?></span></h2></div>
    <?= $this->insert('admin/partials/toolbar', [
        'placeholder' => 'Nom, e-mail, téléphone…',
        'selects' => ['actif' => ['Tous les états', ['1' => 'Actifs', '0' => 'Désactivés']]],
    ]) ?>
    <?php if ($items->isEmpty()): ?>
        <?= $this->insert('admin/partials/empty', ['icon' => 'user', 'title' => 'Aucun utilisateur', 'text' => 'Aucun compte ne correspond à votre recherche.', 'action' => null]) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Utilisateur</th><th>Rôles</th><th>2FA</th><th>Dernière connexion</th><th>État</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items->items as $u): $names = $u['roles_list'] ? explode(', ', $u['roles_list']) : []; $colors = $u['roles_colors'] ? explode(',', $u['roles_colors']) : []; ?>
                    <tr>
                        <td><div class="user-cell"><?= $this->insert('admin/partials/avatar', ['person' => $u, 'class' => 'avatar-rounded']) ?>
                            <div><strong><?= e($u['name']) ?><?= (int) $u['id'] === (int) auth()['id'] ? ' <span class="badge badge-info">Vous</span>' : '' ?></strong><span><?= e($u['email']) ?></span></div></div></td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <?php foreach ($names as $i => $n): ?><span class="badge badge-<?= e($colors[$i] ?? 'primary') ?>"><?= e($n) ?></span><?php endforeach ?>
                                <?php if (!$names): ?><span class="text-muted fs-12">Aucun rôle</span><?php endif ?>
                            </div>
                        </td>
                        <td><?= (int) $u['two_factor_enabled'] ? '<span class="badge badge-success">' . icon('shield-check') . ' Active</span>' : '<span class="badge badge-secondary">Inactive</span>' ?></td>
                        <td class="nowrap"><?= $u['last_login_at'] ? e(time_ago($u['last_login_at'])) . '<div class="text-muted fs-11">' . e($u['last_login_ip'] ?? '') . '</div>' : '<span class="text-muted">Jamais</span>' ?></td>
                        <td class="nowrap"><span class="dot-status <?= (int) $u['is_active'] ? '' : 'off' ?>"></span><?= (int) $u['is_active'] ? 'Actif' : 'Désactivé' ?></td>
                        <td class="text-end">
                            <div class="d-flex justify-end gap-1">
                                <?php if (\App\Core\Auth::isSuperAdmin()): ?>
                                    <a href="<?= e(url('/admin/users/' . $u['id'] . '/historique')) ?>" class="btn btn-icon btn-sm btn-warning-light" title="Historique de <?= e($u['name']) ?>"><?= icon('activity') ?></a>
                                <?php endif ?>
                                <?= $this->insert('admin/partials/actions', ['row' => $u, 'base' => '/admin/users', 'perm' => 'users', 'name' => $u['name']]) ?>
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
