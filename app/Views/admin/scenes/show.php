<?php
/** @var \App\Core\View $this @var array $item */
use App\Support\Lists;

$this->extend('admin/layout');
$s = $item;
?>
<?php $this->start('title') ?>Scène <?= (int) $s['numero'] ?> — <?= e($s['intitule']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/scenes')) ?>">Scènes</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <a href="<?= e(url('/admin/films/' . $s['film_id'] . '?tab=scenes')) ?>" class="btn btn-light"><?= icon('film') ?> Voir le film</a>
    <?php if (can('scenes.edit')): ?><a href="<?= e(url('/admin/scenes/' . $s['id'] . '/edit')) ?>" class="btn btn-primary"><?= icon('edit') ?> Modifier</a><?php endif ?>
<?php $this->stop() ?>

<div class="row">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Détails</h2><?= Lists::badge(Lists::SCENE_STATUTS, $s['statut']) ?></div>
            <div class="card-body">
                <dl class="kv">
                    <dt><?= icon('film') ?>Film</dt><dd><?= e($s['film_titre']) ?></dd>
                    <dt><?= icon('map-pin') ?>Lieu</dt><dd><?= e($s['nom_lieu']) ?>, <?= e($s['ville']) ?></dd>
                    <dt><?= icon('calendar') ?>Date</dt><dd><?= e(date_fr($s['date_tournage'])) ?></dd>
                    <dt><?= icon('clock') ?>Durée prévue</dt><dd><?= e(duration($s['duree_prevue'] ? (int) $s['duree_prevue'] : null)) ?></dd>
                </dl>
                <?php if ($s['description']): ?>
                    <hr style="border:0;border-top:1px dashed var(--border-2);margin:1.1rem 0">
                    <p class="text-soft mb-0"><?= nl2br(e($s['description'])) ?></p>
                <?php endif ?>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Acteurs dans la scène <span class="badge badge-primary badge-pill"><?= count($acteurs) ?></span></h2></div>
            <?php if (can('scenes.edit')): ?>
                <?php if ($casting): ?>
                    <form method="post" action="<?= e(url('/admin/scenes/' . $s['id'] . '/acteurs')) ?>">
                        <?= csrf_field() ?>
                        <div class="card-body">
                            <p class="text-muted fs-12">Sélectionnez les acteurs du casting de « <?= e($s['film_titre']) ?> » qui apparaissent dans cette scène.</p>
                            <div class="check-grid">
                                <?php foreach ($casting as $a): ?>
                                    <label class="check check-card">
                                        <input type="checkbox" name="acteur_ids[]" value="<?= (int) $a['id'] ?>" <?= in_array((int) $a['id'], $selected, true) ? 'checked' : '' ?>>
                                        <?= $this->insert('admin/partials/avatar', ['person' => $a, 'class' => 'avatar-xs avatar-rounded']) ?>
                                        <span><strong style="display:block;font-size:.78rem"><?= e($a['prenoms'] . ' ' . $a['nom']) ?></strong><span class="text-muted fs-11"><?= e($a['nom_personnage']) ?></span></span>
                                    </label>
                                <?php endforeach ?>
                            </div>
                        </div>
                        <div class="form-actions"><button class="btn btn-primary" type="submit"><?= icon('check') ?> Enregistrer la distribution</button></div>
                    </form>
                <?php else: ?>
                    <?= $this->insert('admin/partials/empty', ['icon' => 'star', 'title' => 'Casting vide', 'text' => "Ajoutez d'abord des acteurs au casting du film.", 'action' => '/admin/films/' . $s['film_id'] . '?tab=casting', 'actionLabel' => 'Gérer le casting']) ?>
                <?php endif ?>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($acteurs as $a): ?>
                        <li class="list-item"><?= $this->insert('admin/partials/avatar', ['person' => $a, 'class' => 'avatar-sm avatar-rounded']) ?>
                            <div><strong><?= e($a['nom_complet']) ?></strong><div class="text-muted fs-12"><?= e($a['nom_personnage'] ?? '') ?></div></div></li>
                    <?php endforeach ?>
                    <?php if (!$acteurs): ?><li class="list-item text-muted">Aucun acteur assigné.</li><?php endif ?>
                </ul>
            <?php endif ?>
        </div>
    </div>
</div>
