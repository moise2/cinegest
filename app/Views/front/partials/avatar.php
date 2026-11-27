<?php
/** @var array $person @var string $size */
$name = trim(($person['prenoms'] ?? '') . ' ' . ($person['nom'] ?? ($person['name'] ?? '')));
$photo = $person['photo'] ?? ($person['avatar'] ?? null);
?>
<span class="avatar <?= e($size ?? '') ?>" style="--h:<?= tone($name) ?>">
    <?php if ($photo): ?><img src="<?= e(url($photo)) ?>" alt="" loading="lazy" decoding="async"><?php else: ?><?= e(initials($name)) ?><?php endif ?>
</span>
