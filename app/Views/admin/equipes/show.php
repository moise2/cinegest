<?php
/** @var \App\Core\View $this @var array $item */
use App\Support\Lists;

$this->extend('admin/layout');
$eq = $item;
?>
<?php $this->start('title') ?><?= e($eq['nom_equipe']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/equipes')) ?>">Équipes techniques</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('techniciens.create')): ?><a href="<?= e(url('/admin/techniciens/create')) ?>" class="btn btn-secondary-light"><?= icon('plus') ?> Ajouter un technicien</a><?php endif ?>
    <?php if (can('equipes.edit')): ?><a href="<?= e(url('/admin/equipes/' . $eq['id'] . '/edit')) ?>" class="btn btn-primary"><?= icon('edit') ?> Modifier</a><?php endif ?>
<?php $this->stop() ?>

<div class="grid grid-kpi mb-3">
    <div class="card kpi"><span class="avatar avatar-lg avatar-icon solid"><?= icon('layers') ?></span><div class="kpi-body"><div class="kpi-label">Département</div><div class="kpi-value fs-15"><?= e($eq['departement']) ?></div></div></div>
    <div class="card kpi"><span class="avatar avatar-lg avatar-icon solid secondary"><?= icon('users') ?></span><div class="kpi-body"><div class="kpi-label">Techniciens</div><div class="kpi-value"><?= count($techniciens) ?></div></div></div>
    <div class="card kpi"><span class="avatar avatar-lg avatar-icon solid success"><?= icon('film') ?></span><div class="kpi-body"><div class="kpi-label">Films</div><div class="kpi-value"><?= count($films) ?></div></div></div>
    <div class="card kpi"><span class="avatar avatar-lg avatar-icon solid warning"><?= icon('calendar') ?></span><div class="kpi-body"><div class="kpi-label">Créée le</div><div class="kpi-value fs-15"><?= e(date_fr($eq['created_at'])) ?></div></div></div>
</div>

<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Membres de l'équipe</h2></div>
            <?php if ($techniciens): ?>
                <ul class="list">
                    <?php foreach ($techniciens as $t): ?>
                        <li class="list-item">
                            <?= $this->insert('admin/partials/avatar', ['person' => $t, 'class' => 'avatar-sm avatar-rounded']) ?>
                            <div><a class="link fw-semibold" style="color:var(--text)" href="<?= e(url('/admin/techniciens/' . $t['id'])) ?>"><?= e($t['nom_complet']) ?></a><div class="text-muted fs-12"><?= e($t['specialite'] ?: '—') ?></div></div>
                            <span class="meta"><?= e($t['telephone'] ?? '') ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php else: ?>
                <?= $this->insert('admin/partials/empty', ['icon' => 'users', 'title' => 'Aucun membre', 'text' => "Aucun technicien n'est rattaché à cette équipe.", 'action' => null]) ?>
            <?php endif ?>
        </div>
        <?php if ($eq['description']): ?>
            <div class="card"><div class="card-header"><h2 class="card-title">Missions</h2></div><div class="card-body text-soft"><?= nl2br(e($eq['description'])) ?></div></div>
        <?php endif ?>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Films (travailler sur)</h2></div>
            <?php if ($films): ?>
                <ul class="list">
                    <?php foreach ($films as $f): ?>
                        <li class="list-item">
                            <?= $this->insert('admin/partials/poster', ['film' => $f]) ?>
                            <div><a class="link fw-semibold" style="color:var(--text)" href="<?= e(url('/admin/films/' . $f['id'] . '?tab=equipes')) ?>"><?= e($f['titre']) ?></a><div class="text-muted fs-12"><?= e($f['genre']) ?></div></div>
                            <span class="meta"><?= Lists::badge(Lists::FILM_STATUTS, $f['statut']) ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php else: ?>
                <div class="card-body text-muted fs-12">Affectez cette équipe depuis la fiche d'un film (onglet « Équipes »).</div>
            <?php endif ?>
        </div>
    </div>
</div>
