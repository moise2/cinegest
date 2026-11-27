<?php
/**
 * Bouton « favori » (film ou acteur). Visiteur non connecté : invitation à se connecter.
 * @var string $type   film | acteur
 * @var int    $id
 * @var ?string $class classes supplémentaires du bouton
 */
$on = auth() && \App\Models\Favori::has((int) auth()['id'], $type, (int) $id);
$class = $class ?? 'btn btn-glass';
?>
<?php if (auth()): ?>
    <form method="post" action="<?= e(url('/favoris')) ?>" class="fav-form" data-fav>
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <button type="submit" class="<?= e($class) ?> fav-btn<?= $on ? ' is-on' : '' ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>">
            <span class="fav-ico"><?= icon($on ? 'heart-fill' : 'heart') ?></span><span data-fav-label><?= $on ? 'Dans mes favoris' : 'Ajouter aux favoris' ?></span>
        </button>
    </form>
<?php else: ?>
    <a class="<?= e($class) ?> fav-btn" href="<?= e(url('/connexion')) ?>" title="Connectez-vous pour enregistrer vos favoris"><span class="fav-ico"><?= icon('heart') ?></span><span>Ajouter aux favoris</span></a>
<?php endif ?>
