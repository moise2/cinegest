<?php
/**
 * Boutons d'action d'une ligne de tableau.
 * @var string $base  URL de base de la ressource
 * @var array  $row
 * @var string $perm  préfixe de permission
 * @var bool   $show  afficher le bouton « voir »
 * @var string $name  libellé pour la confirmation
 */
$id = (int) $row['id'];
?>
<div class="actions">
    <?php if (!empty($show)): ?>
        <a href="<?= e(url("$base/$id")) ?>" class="btn btn-icon btn-sm btn-info-light" title="Voir"><?= icon('eye') ?></a>
    <?php endif ?>
    <?php if (can("$perm.edit")): ?>
        <a href="<?= e(url("$base/$id/edit")) ?>" class="btn btn-icon btn-sm btn-primary-light" title="Modifier"><?= icon('edit') ?></a>
    <?php endif ?>
    <?php if (can("$perm.delete")): ?>
        <form method="post" action="<?= e(url("$base/$id")) ?>" data-confirm="Supprimer définitivement « <?= e($name ?? '#' . $id) ?> » ? Cette action est irréversible.">
            <?= csrf_field() ?><?= method_field('DELETE') ?>
            <button type="submit" class="btn btn-icon btn-sm btn-danger-light" title="Supprimer"><?= icon('trash') ?></button>
        </form>
    <?php endif ?>
</div>
