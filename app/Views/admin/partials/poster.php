<?php /** @var array $film */ ?>
<span class="poster-thumb" style="--h:<?= hue($film['titre'] ?? $film['film_titre'] ?? '') ?>">
    <?php if (!empty($film['affiche'])): ?><img src="<?= e(url($film['affiche'])) ?>" alt="" loading="lazy"><?php else: ?><?= icon('clapper') ?><?php endif ?>
</span>
