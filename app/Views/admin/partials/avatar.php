<?php
/** @var array $person @var string $class */
$name = trim((string) ($person['name'] ?? (($person['prenoms'] ?? '') . ' ' . ($person['nom'] ?? ''))));
$photo = $person['avatar'] ?? ($person['photo'] ?? null);
?>
<span class="avatar <?= e($class ?? '') ?>" style="--h:<?= hue($name) ?>">
    <?php if ($photo): ?><img src="<?= e(url($photo)) ?>" alt="" loading="lazy"><?php else: ?><?= e(initials($name)) ?><?php endif ?>
</span>
