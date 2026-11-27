<?php
/** @var \App\Core\View $this @var array $item */
use App\Support\Lists;

$this->extend('admin/layout');
$t = $item;
?>
<?php $this->start('title') ?><?= e($t['nom_complet']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/techniciens')) ?>">Techniciens</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('contrats.create')): ?><a href="<?= e(url('/admin/contrats/create?technicien=' . $t['id'])) ?>" class="btn btn-secondary-light"><?= icon('file-text') ?> Nouveau contrat</a><?php endif ?>
    <?php if (can('techniciens.edit')): ?><a href="<?= e(url('/admin/techniciens/' . $t['id'] . '/edit')) ?>" class="btn btn-primary"><?= icon('edit') ?> Modifier</a><?php endif ?>
<?php $this->stop() ?>

<div class="row">
    <div class="col-lg-4">
        <div class="card">
            <div class="profile-cover"></div>
            <div class="profile-main">
                <?= $this->insert('admin/partials/avatar', ['person' => $t, 'class' => 'avatar-xl avatar-rounded']) ?>
                <h3 class="fs-18 mb-1"><?= e($t['nom_complet']) ?></h3>
                <p class="text-muted mb-2"><?= e($t['specialite'] ?: 'Technicien') ?></p>
                <span class="badge badge-secondary"><?= e($t['departement']) ?></span>
            </div>
            <div class="card-body" style="border-top:1px solid var(--border-2)">
                <dl class="kv mb-0">
                    <dt><?= icon('layers') ?>Équipe</dt><dd><a href="<?= e(url('/admin/equipes/' . $t['equipe_id'])) ?>"><?= e($t['nom_equipe']) ?></a></dd>
                    <dt><?= icon('phone') ?>Téléphone</dt><dd><?= e($t['telephone'] ?: '—') ?></dd>
                    <dt><?= icon('mail') ?>E-mail</dt><dd class="truncate"><?= e($t['email'] ?: '—') ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Contrats (engager)</h2></div>
            <?php if ($contrats): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Référence</th><th>Film</th><th>Type</th><th>Période</th><th class="text-end">Rémunération</th><th>Statut</th></tr></thead>
                        <tbody>
                        <?php foreach ($contrats as $c): ?>
                            <tr>
                                <td><a class="link" href="<?= e(url('/admin/contrats/' . $c['id'])) ?>"><?= e($c['reference']) ?></a></td>
                                <td><?= e($c['film_titre']) ?></td>
                                <td><?= e(Lists::label(Lists::CONTRAT_TYPES, $c['type_contrat'])) ?></td>
                                <td class="nowrap fs-12"><?= e(date_fr($c['date_debut'], true, true)) ?> → <?= e(date_fr($c['date_fin'], true, true)) ?></td>
                                <td class="text-end nowrap"><strong><?= e(money($c['remuneration'])) ?></strong></td>
                                <td><?= Lists::badge(Lists::CONTRAT_STATUTS, $c['statut']) ?></td>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <?= $this->insert('admin/partials/empty', ['icon' => 'file-text', 'title' => 'Aucun contrat', 'text' => "Ce technicien n'a encore aucun contrat.", 'action' => null]) ?>
            <?php endif ?>
        </div>
    </div>
</div>
