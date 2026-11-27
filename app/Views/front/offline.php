<?php
/** @var \App\Core\View $this */
$this->extend('front/layout');
?>
<?php $this->start('title') ?>Hors ligne<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><?= crumbs(['Hors ligne' => null]) ?><?php $this->stop() ?>
<div>
    <div class="empty">
        <?= icon('wifi-off') ?>
        <h3>Connexion indisponible</h3>
        <p>Les pages déjà consultées restent accessibles. Réessayez dès que le réseau revient.</p>
        <a href="<?= e(url('/')) ?>" class="btn btn-light btn-sm"><?= icon('refresh') ?> Réessayer</a>
    </div>
</div>
