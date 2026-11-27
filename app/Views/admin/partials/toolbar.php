<?php
/**
 * Barre de recherche + filtres d'une liste.
 * @var string $placeholder
 * @var array  $selects  [name => [label, options(value => text)]]
 */
$q = (string) (request()?->query('q', '') ?? '');
$selects ??= [];
$hasFilter = $q !== '';
foreach ($selects as $name => $_) {
    if ((string) request()?->query($name, '') !== '') {
        $hasFilter = true;
    }
}
?>
<form method="get" class="table-toolbar" role="search">
    <div class="search">
        <?= icon('search') ?>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="<?= e($placeholder ?? 'Rechercher…') ?>" aria-label="Rechercher">
    </div>
    <?php foreach ($selects as $name => [$label, $options]): $current = (string) request()?->query($name, ''); ?>
        <select name="<?= e($name) ?>" class="form-select" data-autosubmit aria-label="<?= e($label) ?>">
            <option value=""><?= e($label) ?></option>
            <?php foreach ($options as $value => $text): ?>
                <option value="<?= e($value) ?>" <?= (string) $value === $current ? 'selected' : '' ?>><?= e($text) ?></option>
            <?php endforeach ?>
        </select>
    <?php endforeach ?>
    <button type="submit" class="btn btn-primary-light"><?= icon('filter') ?> Filtrer</button>
    <?php if ($hasFilter): ?>
        <a href="<?= e(url(current_path())) ?>" class="btn btn-light"><?= icon('x') ?> Effacer</a>
    <?php endif ?>
</form>
