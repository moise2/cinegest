<?php
/** @var \App\Core\View $this @var array $item */
use App\Support\Lists;

$this->extend('admin/layout');
$a = $item;
?>
<?php $this->start('title') ?><?= e($a['prenoms'] . ' ' . $a['nom']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/acteurs')) ?>">Acteurs</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <a href="<?= e(url('/acteurs/' . $a['id'])) ?>" target="_blank" rel="noopener" class="btn btn-light"><?= icon('external') ?> Fiche publique</a>
    <?php if (can('contrats.create')): ?><a href="<?= e(url('/admin/contrats/create?acteur=' . $a['id'])) ?>" class="btn btn-secondary-light"><?= icon('file-text') ?> Nouveau contrat</a><?php endif ?>
    <?php if (can('acteurs.edit')): ?><a href="<?= e(url('/admin/acteurs/' . $a['id'] . '/edit')) ?>" class="btn btn-primary"><?= icon('edit') ?> Modifier</a><?php endif ?>
<?php $this->stop() ?>

<div class="row">
    <div class="col-lg-4">
        <div class="card">
            <div class="profile-cover"></div>
            <div class="profile-main">
                <?= $this->insert('admin/partials/avatar', ['person' => $a, 'class' => 'avatar-xl avatar-rounded']) ?>
                <h3 class="fs-18 mb-1"><?= e($a['prenoms'] . ' ' . $a['nom']) ?></h3>
                <p class="text-muted mb-2"><?= e($a['nationalite'] ?: 'Nationalité non renseignée') ?></p>
                <span class="badge badge-primary"><?= count($films) ?> film(s)</span>
            </div>
            <div class="card-body" style="border-top:1px solid var(--border-2)">
                <dl class="kv mb-0">
                    <dt><?= icon('calendar') ?>Naissance</dt><dd><?= e(date_fr($a['date_naissance'])) ?></dd>
                    <dt><?= icon('user') ?>Âge</dt><dd><?= ($age = age($a['date_naissance'])) !== null ? $age . ' ans' : '—' ?></dd>
                    <dt><?= icon('clock') ?>Ajouté</dt><dd><?= e(date_fr($a['created_at'])) ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <?php if ($a['biographie']): ?>
            <div class="card">
                <div class="card-header"><h2 class="card-title">Biographie</h2></div>
                <div class="card-body text-soft"><?= nl2br(e($a['biographie'])) ?></div>
            </div>
        <?php endif ?>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Filmographie</h2></div>
            <?php if ($films): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Film</th><th>Personnage</th><th>Rôle</th><th>Sortie</th><th>Statut</th></tr></thead>
                        <tbody>
                        <?php foreach ($films as $f): ?>
                            <tr>
                                <td><div class="user-cell"><?= $this->insert('admin/partials/poster', ['film' => $f]) ?><a class="link" href="<?= e(url('/admin/films/' . $f['id'] . '?tab=casting')) ?>"><?= e($f['titre']) ?></a></div></td>
                                <td><strong><?= e($f['nom_personnage']) ?></strong></td>
                                <td><?= Lists::badge(Lists::TYPE_ROLES, $f['type_role']) ?></td>
                                <td class="nowrap"><?= e(date_fr($f['date_sortie'], true, true)) ?></td>
                                <td><?= Lists::badge(Lists::FILM_STATUTS, $f['statut']) ?></td>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <?= $this->insert('admin/partials/empty', ['icon' => 'film', 'title' => 'Aucun rôle', 'text' => "Cet acteur n'est encore inscrit au casting d'aucun film.", 'action' => null]) ?>
            <?php endif ?>
        </div>
    </div>
</div>
