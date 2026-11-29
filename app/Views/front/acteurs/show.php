<?php
/** @var \App\Core\View $this */
use App\Support\Lists;

$this->extend('front/layout');
$age = age($acteur['date_naissance']);
$principaux = count(array_filter($films, fn ($f) => $f['type_role'] === 'principal'));
?>
<?php $this->start('title') ?><?= e($acteur['prenoms'] . ' ' . $acteur['nom']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><?= crumbs(['Acteurs' => '/acteurs', $acteur['prenoms'] . ' ' . $acteur['nom'] => null]) ?><?php $this->stop() ?>

<div>

    <header class="box profile reveal">
        <?= $this->insert('front/partials/avatar', ['person' => $acteur, 'size' => 'avatar-xl']) ?>
        <div>
            <h1><?= e($acteur['prenoms']) ?> <?= e($acteur['nom']) ?></h1>
            <div class="profile-meta">
                <?php if ($acteur['nationalite']): ?><span><?= e($acteur['nationalite']) ?></span><?php endif ?>
                <?php if ($age): ?><span class="dot-sep"></span><span><?= $age ?> ans</span><?php endif ?>
                <span class="dot-sep"></span><span><?= count($films) ?> film<?= count($films) > 1 ? 's' : '' ?></span>
                <?php if ($principaux): ?><span class="dot-sep"></span><span><?= $principaux ?> rôle<?= $principaux > 1 ? 's' : '' ?> principal<?= $principaux > 1 ? 'aux' : '' ?></span><?php endif ?>
            </div>
            <?php if ($acteur['biographie']): ?><p class="lead" style="margin-top:18px"><?= nl2br(e($acteur['biographie'])) ?></p><?php endif ?>
            <?php if (str_contains((string) $acteur['photo'], '/visage-')): ?><p class="img-credit" style="border:0;padding:0;margin-top:10px">Portrait de synthèse généré par IA : personne fictive, usage de démonstration.</p><?php endif ?>
            <div style="margin-top:18px"><?= $this->insert('front/partials/fav-button', ['type' => 'acteur', 'id' => (int) $acteur['id'], 'class' => 'btn btn-light']) ?></div>
        </div>
    </header>

    <section class="section reveal">
        <h2 class="section-title">Filmographie</h2>
        <?php if ($films): ?>
            <div class="grid">
                <?php foreach ($films as $f): ?>
                    <?= $this->insert('front/partials/film-card', ['film' => $f, 'caption' => $f['nom_personnage'] . ' · ' . Lists::label(Lists::TYPE_ROLES, $f['type_role'])]) ?>
                <?php endforeach ?>
            </div>
        <?php else: ?>
            <p class="muted">Aucun film publié pour le moment.</p>
        <?php endif ?>
    </section>
</div>
