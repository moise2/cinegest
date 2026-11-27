<?php
/** @var \App\Core\View $this */
$this->extend('auth/layout');
?>
<?php $this->start('title') ?>Connexion<?php $this->stop() ?>

<h1>Connexion</h1>
<p class="lg-lead">Espace de l'équipe de production et des membres du site.</p>

<form method="post" action="<?= e(url('/connexion')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="lg-field">
        <label for="email">Adresse e-mail</label>
        <input id="email" type="email" name="email" value="<?= e(old('email')) ?>" class="input<?= error('email') ? ' is-invalid' : '' ?>" autocomplete="username" required autofocus>
        <?php if (error('email')): ?><div class="invalid"><?= e(error('email')) ?></div><?php endif ?>
    </div>
    <div class="lg-field">
        <label for="password">Mot de passe</label>
        <div class="input-wrap">
            <input id="password" type="password" name="password" class="input<?= error('password') ? ' is-invalid' : '' ?>" autocomplete="current-password" required>
            <button type="button" class="toggle-pass" data-toggle-password aria-label="Afficher le mot de passe"><?= icon('eye') ?></button>
        </div>
        <?php if (error('password')): ?><div class="invalid"><?= e(error('password')) ?></div><?php endif ?>
    </div>
    <button type="submit" class="lg-submit">Se connecter</button>
</form>

<p class="lg-help">Mot de passe oublié ? Adressez-vous à l'administrateur de la plateforme.</p>
