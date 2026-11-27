<?php
/** @var \App\Core\View $this */
$this->extend('auth/layout');
?>
<?php $this->start('title') ?>Vérification en deux étapes<?php $this->stop() ?>

<?php if (!$recovery): ?>
    <h1>Vérification en deux étapes</h1>
    <p>Saisissez le code à 6 chiffres affiché dans votre application d'authentification.</p>

    <form method="post" action="<?= e(url('/connexion/2fa')) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="code">Code de vérification</label>
            <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code"
                   class="input input-code<?= error('code') ? ' is-invalid' : '' ?>" placeholder="······" data-otp required autofocus>
            <?php if (error('code')): ?><div class="invalid"><?= icon('alert-triangle') ?><?= e(error('code')) ?></div><?php endif ?>
        </div>
        <button type="submit" class="lg-submit">Vérifier</button>
    </form>

    <div class="auth-links">
        <a href="<?= e(url('/connexion')) ?>">Annuler</a>
        <a href="<?= e(url('/connexion/2fa?mode=recovery')) ?>">Utiliser un code de secours</a>
    </div>
<?php else: ?>
    <h1>Code de secours</h1>
    <p>Saisissez l'un des codes fournis lors de l'activation. Chaque code ne sert qu'une fois.</p>

    <form method="post" action="<?= e(url('/connexion/2fa')) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="recovery_code">Code de secours</label>
            <input id="recovery_code" type="text" name="recovery_code" class="input<?= error('recovery_code') ? ' is-invalid' : '' ?>" placeholder="XXXXX-XXXXX" autocomplete="off" required autofocus>
            <?php if (error('recovery_code')): ?><div class="invalid"><?= icon('alert-triangle') ?><?= e(error('recovery_code')) ?></div><?php endif ?>
        </div>
        <button type="submit" class="lg-submit">Valider le code</button>
    </form>

    <div class="auth-links">
        <a href="<?= e(url('/connexion/2fa')) ?>">Utiliser l'application</a>
    </div>
<?php endif ?>

<div class="auth-note">
    <?= icon('clock') ?>
    <span>Le code change toutes les 30 secondes. L'heure du téléphone doit être réglée automatiquement.</span>
</div>
