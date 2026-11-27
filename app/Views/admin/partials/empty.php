<?php /** @var string $icon @var string $title @var string $text @var ?string $action @var ?string $actionLabel */ ?>
<div class="empty-state">
    <span class="avatar avatar-icon"><?= icon($icon ?? 'info') ?></span>
    <h4><?= e($title ?? 'Aucun résultat') ?></h4>
    <p><?= e($text ?? 'Aucun élément ne correspond à votre recherche.') ?></p>
    <?php if (!empty($action)): ?>
        <a href="<?= e(url($action)) ?>" class="btn btn-primary"><?= icon('plus') ?> <?= e($actionLabel ?? 'Ajouter') ?></a>
    <?php endif ?>
</div>
