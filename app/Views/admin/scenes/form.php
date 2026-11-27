<?php
/** @var \App\Core\View $this @var ?array $item */
use App\Support\Form;
use App\Support\Lists;

$this->extend('admin/layout');
$editing = $item !== null;
$preset = $preset ?? [];
?>
<?php $this->start('title') ?><?= $editing ? 'Modifier la scène' : 'Nouvelle scène' ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/scenes')) ?>">Scènes</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?><a href="<?= e(url('/admin/scenes')) ?>" class="btn btn-light"><?= icon('arrow-left') ?> Retour</a><?php $this->stop() ?>

<?php if (!$lieux): ?>
    <div class="alert alert-warning"><?= icon('alert-triangle') ?><div>Aucun lieu de tournage n'est enregistré. <a href="<?= e(url('/admin/lieux/create')) ?>">Créez d'abord un lieu</a> : chaque scène se déroule dans un lieu.</div></div>
<?php endif ?>

<form method="post" action="<?= e(url($editing ? '/admin/scenes/' . $item['id'] : '/admin/scenes')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if ($editing): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Description de la scène</h2></div>
        <div class="card-body form-grid cols-3">
            <?= Form::select('film_id', 'Film', $films, $item['film_id'] ?? ($preset['film_id'] ?? null), ['required' => true, 'placeholder' => '— Choisir un film —']) ?>
            <?= Form::input('numero', 'Numéro de scène', $item['numero'] ?? ($preset['numero'] ?? null), 'number', ['required' => true, 'attrs' => ['min' => 1]]) ?>
            <?= Form::select('statut', 'Statut', Lists::options($statuts), $item['statut'] ?? 'a_tourner', ['required' => true]) ?>
            <?= Form::input('intitule', 'Intitulé', $item['intitule'] ?? null, 'text', ['required' => true, 'col' => 'full', 'placeholder' => 'Ex. Course-poursuite sur le pont HKB']) ?>
            <?= Form::textarea('description', 'Description / notes de mise en scène', $item['description'] ?? null, ['col' => 'full']) ?>
            <div class="form-section">Tournage</div>
            <?= Form::select('lieu_tournage_id', 'Lieu de tournage', $lieux, $item['lieu_tournage_id'] ?? null, ['required' => true, 'placeholder' => '— Choisir un lieu —']) ?>
            <?= Form::input('date_tournage', 'Date de tournage', $item['date_tournage'] ?? null, 'date') ?>
            <?= Form::input('duree_prevue', 'Durée prévue (minutes)', $item['duree_prevue'] ?? null, 'number', ['attrs' => ['min' => 1, 'max' => 600]]) ?>
        </div>
        <div class="form-actions">
            <a href="<?= e(url('/admin/scenes')) ?>" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= $editing ? 'Enregistrer' : 'Créer la scène' ?></button>
        </div>
    </div>
</form>
