<?php
/**
 * Guides d'utilisation de l'espace pro, adaptés au profil.
 * @var \App\Core\View $this @var array $sections @var array $matrix @var string $label @var string $description
 * @var bool $member @var bool $super @var string $profile @var bool $isSuper @var array $roles
 */
use App\Support\Guide;

$this->extend('admin/layout');
$shotsCount = 0;
foreach ($sections as $s) {
    $shotsCount += count(Guide::shots($s, $super));
}
$check = '<span class="gd-yes">' . icon('check') . '</span>';
$no = '<span class="gd-no">—</span>';
$q = $profile === 'mine' ? '' : 'profil=' . urlencode($profile) . '&';
$dl = static fn (string $f) => url('/admin/guide/telecharger?' . $q . 'format=' . $f);
if ($member) {
    [$kicker, $title] = ['Guide de l\'utilisateur', 'Le site Cinégest et l\'espace membre'];
} elseif ($isSuper && $profile === 'mine') {
    [$kicker, $title] = ['Guide de l\'administrateur', 'Manuel complet de l\'espace pro'];
} else {
    [$kicker, $title] = ['Guide de l\'espace pro', ($profile === 'mine' ? 'Votre guide' : 'Guide du profil') . ' — ' . $label];
}
?>
<?php $this->start('title') ?>Guide d'utilisation<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Compte</li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <a class="btn btn-light" href="<?= e($dl('docx')) ?>"><?= icon('file-text') ?> Word</a>
    <a class="btn btn-primary" href="<?= e($dl('pdf')) ?>"><?= icon('download') ?> PDF</a>
<?php $this->stop() ?>

<?php if ($isSuper): ?>
    <nav class="gd-switch" aria-label="Choisir le guide">
        <a href="<?= e(url('/admin/guide')) ?>" class="<?= $profile === 'mine' ? 'is-active' : '' ?>">
            <span class="gd-switch-ico"><?= icon('shield') ?></span>
            <span><strong>Guide de l'administrateur</strong><small>Manuel complet de l'espace pro</small></span>
        </a>
        <a href="<?= e(url('/admin/guide?profil=membre')) ?>" class="<?= $member ? 'is-active' : '' ?>">
            <span class="gd-switch-ico is-red"><?= icon('user') ?></span>
            <span><strong>Guide de l'utilisateur</strong><small>Le site et l'espace membre</small></span>
        </a>
    </nav>
<?php endif ?>

<div class="gd-hero">
    <div class="gd-hero-text">
        <span class="gd-kicker"><?= e($kicker) ?></span>
        <h2><?= e($title) ?></h2>
        <?php if (!$member && $description !== ''): ?><p><?= e($description) ?></p><?php elseif ($member): ?><p>Découvrir le site, rechercher des films, suivre les productions et gérer son compte et ses favoris.</p><?php endif ?>
        <div class="gd-hero-stats">
            <span><b><?= count($sections) ?></b> chapitres</span>
            <span><b><?= $shotsCount ?></b> captures d'écran</span>
            <span>Pour : <b><?= $member ? 'les membres du site' : e($label) ?></b></span>
        </div>
        <div class="gd-hero-dl">
            <a href="<?= e($dl('pdf')) ?>" class="gd-dl"><?= icon('download') ?><span><strong>Télécharger en PDF</strong><small>Mise en page imprimable, signets</small></span></a>
            <a href="<?= e($dl('docx')) ?>" class="gd-dl is-ghost"><?= icon('file-text') ?><span><strong>Télécharger en Word</strong><small>Document modifiable (.docx)</small></span></a>
        </div>
    </div>
    <div class="gd-hero-art" aria-hidden="true"><?= logo_mark() ?></div>
</div>

<?php if ($isSuper): ?>
    <nav class="gd-profiles" aria-label="Aperçu du guide d'un profil">
        <span>Aperçu du guide d'un profil :</span>
        <?php foreach ($roles as $r): ?>
            <a href="<?= e(url('/admin/guide?profil=' . urlencode($r['slug']))) ?>" class="<?= $profile === $r['slug'] ? 'is-active' : '' ?>"><?= e($r['name']) ?></a>
        <?php endforeach ?>
    </nav>
<?php endif ?>

<?php if ($matrix): ?>
    <div class="card gd-matrix">
        <div class="card-header"><h2 class="card-title">Ce que <?= $profile === 'mine' ? 'vous pouvez' : 'ce profil peut' ?> faire</h2></div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Module</th><th class="text-center">Consulter</th><th class="text-center">Créer</th><th class="text-center">Modifier</th><th class="text-center">Supprimer</th></tr></thead>
                <tbody>
                <?php foreach ($matrix as $module => $row): ?>
                    <tr><td><strong><?= e($module) ?></strong></td>
                        <?php foreach (['view', 'create', 'edit', 'delete'] as $act): ?><td class="text-center"><?= $row[$act] ? $check : $no ?></td><?php endforeach ?>
                    </tr>
                <?php endforeach ?>
                <?php if ($super): ?><tr><td><strong>Journal &amp; historique des utilisateurs</strong></td><td class="text-center"><?= $check ?></td><td class="text-center"><?= $no ?></td><td class="text-center"><?= $no ?></td><td class="text-center"><?= $no ?></td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif ?>

<?= $this->insert('guide/body', ['sections' => $sections, 'super' => $super]) ?>
