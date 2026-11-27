<?php
/**
 * Rangée défilante.
 * @var string  $title
 * @var ?string $more    lien « Tout afficher »
 * @var string  $items   HTML des éléments
 * @var ?string $kind    type d'éléments : films, people, places (nombre par ligne)
 */
?>
<section class="rail reveal" data-rail>
    <div class="rail-head">
        <h2><?= e($title) ?></h2>
        <div class="rail-nav">
            <?php if (!empty($more)): ?><a class="link" href="<?= e(url($more)) ?>">Tout afficher <?= icon('chevron-right') ?></a><?php endif ?>
            <button class="rail-btn" type="button" aria-label="Précédent" data-rail-prev><?= icon('chevron-left') ?></button>
            <button class="rail-btn" type="button" aria-label="Suivant" data-rail-next><?= icon('chevron-right') ?></button>
        </div>
    </div>
    <div class="rail-track rail-<?= e($kind ?? 'films') ?>" style="--count:<?= max(1, (int) ($count ?? 99)) ?>"><?= $items ?></div>
</section>
