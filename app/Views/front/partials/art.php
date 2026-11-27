<?php
/**
 * Affiche d'une carte : dégradé de couleur + (optionnel) image téléversée qui se fond dans la couleur.
 * @var string  $seed    texte servant à calculer la teinte
 * @var ?string $image   chemin d'une image téléversée
 * @var ?string $kicker  surtitre (genre, type de lieu…)
 * @var ?string $title   titre principal
 * @var ?string $foot    mention de bas (année, ville…)
 * @var ?string $class   classes supplémentaires
 * @var ?string $visual  adresse d'un visuel automatique (lieux), chargé en arrière-plan
 */
$hasImage = !empty($image);
$visualAttr = !$hasImage && !empty($visual) ? ' data-visual="' . e($visual) . '"' : '';
?>
<div class="art<?= $hasImage ? ' has-img' : '' ?> <?= e($class ?? '') ?>" style="--h:<?= tone($seed) ?>"<?= $visualAttr ?>>
    <?php if ($hasImage): ?>
        <img src="<?= e(url($image)) ?>" alt="" loading="lazy" decoding="async">
        <span class="art-tint" aria-hidden="true"></span>
    <?php endif ?>
    <?php if (!empty($title)): ?>
        <div class="art-in">
            <span class="art-kicker"><?= e($kicker ?? '') ?></span>
            <div>
                <div class="art-title"><?= e($title) ?></div>
                <?php if (!empty($foot)): ?><div class="art-foot"><?= e($foot) ?></div><?php endif ?>
            </div>
        </div>
    <?php endif ?>
</div>
