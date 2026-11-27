<?php
/**
 * Menu déroulant à choix multiples, avec recherche intégrée.
 * Les éléments cochés s'affichent en pastilles dans la zone désignée par $chips (id d'un conteneur .ms-chips).
 *
 * @var string $name         nom du champ envoyé (ex. « genres[] »)
 * @var string $label        libellé du bouton (ex. « Catégories »)
 * @var array  $options      [['value' => …, 'label' => …, 'count' => ?int, 'icon' => ?string], …]
 * @var array  $selected     valeurs déjà cochées
 * @var string $chips        id du conteneur des pastilles
 * @var ?string $search      texte d'aide du champ de recherche
 * @var ?string $apply       libellé du bouton de validation (null = pas de bouton, ex. dans une barre qui a déjà le sien)
 */
$selected = array_map('strval', $selected ?? []);
$search ??= 'Rechercher…';
$apply ??= 'Appliquer';
?>
<div class="catbar-dd ms" data-ms data-ms-chips="<?= e($chips) ?>">
    <button type="button" class="catbar-toggle" data-ms-toggle aria-haspopup="listbox" aria-expanded="false">
        <?= e($label) ?> <span class="catbar-count" data-ms-count hidden>0</span><?= icon('chevron-down') ?>
    </button>
    <div class="catbar-pop" role="dialog" aria-label="<?= e($label) ?>">
        <label class="catbar-search">
            <?= icon('search') ?>
            <input type="search" placeholder="<?= e($search) ?>" data-ms-search autocomplete="off" aria-label="<?= e($search) ?>">
        </label>
        <div class="catbar-list" role="listbox" aria-multiselectable="true">
            <?php foreach ($options as $o): $v = (string) $o['value']; ?>
                <label class="catbar-opt" data-name="<?= e($o['label']) ?>">
                    <input type="checkbox" name="<?= e($name) ?>" value="<?= e($v) ?>" data-label="<?= e($o['label']) ?>" data-total="<?= (int) ($o['count'] ?? 0) ?>" <?= in_array($v, $selected, true) ? 'checked' : '' ?>>
                    <span class="catbar-box"><?= icon('check') ?></span>
                    <?php if (!empty($o['icon'])): ?><span class="catbar-ico"><?= icon($o['icon']) ?></span><?php endif ?>
                    <span class="catbar-name"><?= e($o['label']) ?></span>
                    <?php if (isset($o['count'])): ?><small><?= (int) $o['count'] ?></small><?php endif ?>
                </label>
            <?php endforeach ?>
            <p class="catbar-none" data-ms-none hidden>Aucun élément ne correspond.</p>
        </div>
        <div class="catbar-foot">
            <button type="button" class="fan-btn-ghost" data-ms-clear>Effacer</button>
            <?php if ($apply !== ''): ?><button type="submit" class="btn fan-btn-dark"><?= e($apply) ?></button><?php endif ?>
        </div>
    </div>
</div>
