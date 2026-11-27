<?php
/** @var \App\Core\View $this @var ?array $item */
use App\Support\Form;
use App\Support\Lists;

$this->extend('admin/layout');
$editing = $item !== null;
$selected = array_map('intval', (array) old('permission_ids', $selected ?? []));
$isSuper = $editing && $item['slug'] === config('security.super_role');
$colorNames = ['primary' => 'Violet', 'secondary' => 'Cyan', 'success' => 'Vert', 'info' => 'Bleu', 'warning' => 'Orange', 'danger' => 'Rouge'];
?>
<?php $this->start('title') ?><?= $editing ? 'Modifier le rôle' : 'Nouveau rôle' ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/roles')) ?>">Rôles &amp; permissions</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?><a href="<?= e(url('/admin/roles')) ?>" class="btn btn-light"><?= icon('arrow-left') ?> Retour</a><?php $this->stop() ?>

<form method="post" action="<?= e(url($editing ? '/admin/roles/' . $item['id'] : '/admin/roles')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if ($editing): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Rôle</h2></div>
        <div class="card-body form-grid cols-3">
            <?= Form::input('name', 'Nom du rôle', $item['name'] ?? null, 'text', ['required' => true, 'placeholder' => 'Ex. Directeur de casting']) ?>
            <?= Form::select('color', 'Couleur du badge', array_intersect_key($colorNames, array_flip($colors)), $item['color'] ?? 'primary', ['required' => true]) ?>
            <?= Form::input('description', 'Description', $item['description'] ?? null, 'text', ['placeholder' => 'Responsabilités de ce rôle']) ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Matrice des permissions</h2>
            <?php if (!$isSuper): ?><button type="button" class="btn btn-sm btn-primary-light" data-check-all><?= icon('check') ?> Tout cocher / décocher</button><?php endif ?>
        </div>
        <?php if ($isSuper): ?>
            <div class="card-body"><div class="alert alert-warning mb-0"><?= icon('award') ?><div>Le rôle Super administrateur possède automatiquement <strong>toutes</strong> les permissions, présentes et futures.</div></div></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table perm-table">
                    <thead>
                    <tr>
                        <th>Module</th>
                        <?php foreach (Lists::ACTIONS as $action => $label): ?>
                            <th><button type="button" class="btn btn-sm btn-light" data-check-col="<?= e($action) ?>" title="Cocher la colonne"><?= e($label) ?></button></th>
                        <?php endforeach ?>
                        <th>Ligne</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($matrix as $module => $perms): ?>
                        <tr>
                            <td><strong><?= e(Lists::MODULES[$module] ?? $module) ?></strong><div class="text-muted fs-11"><?= e($module) ?>.*</div></td>
                            <?php foreach (array_keys(Lists::ACTIONS) as $action): ?>
                                <td>
                                    <?php if (isset($perms[$action])): $p = $perms[$action]; ?>
                                        <label class="check" title="<?= e($p['slug']) ?>">
                                            <input type="checkbox" name="permission_ids[]" value="<?= (int) $p['id'] ?>" data-action="<?= e($action) ?>" <?= in_array((int) $p['id'], $selected, true) ? 'checked' : '' ?>>
                                        </label>
                                    <?php else: ?><span class="text-muted">—</span><?php endif ?>
                                </td>
                            <?php endforeach ?>
                            <td><button type="button" class="btn btn-icon btn-sm btn-light" data-check-row title="Cocher la ligne"><?= icon('check') ?></button></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
        <div class="form-actions">
            <a href="<?= e(url('/admin/roles')) ?>" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= $editing ? 'Enregistrer' : 'Créer le rôle' ?></button>
        </div>
    </div>
</form>
