<?php /** @var \App\Core\Paginator $items */ ?>
<?php if ($items->total > 0): ?>
<div class="table-foot">
    <span>Affichage de <strong><?= $items->from() ?></strong> à <strong><?= $items->to() ?></strong> sur <strong><?= number($items->total) ?></strong> entrée(s)</span>
    <?= $items->links() ?>
</div>
<?php endif ?>
