<?php
/** @var \App\Core\View $this @var ?array $item */
use App\Support\Form;

$this->extend('admin/layout');
$editing = $item !== null;
?>
<?php $this->start('title') ?><?= $editing ? 'Modifier le technicien' : 'Nouveau technicien' ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/techniciens')) ?>">Techniciens</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?><a href="<?= e(url('/admin/techniciens')) ?>" class="btn btn-light"><?= icon('arrow-left') ?> Retour</a><?php $this->stop() ?>

<?php if (!$equipes): ?>
    <div class="alert alert-warning"><?= icon('alert-triangle') ?><div>Aucune équipe technique n'existe. <a href="<?= e(url('/admin/equipes/create')) ?>">Créez une équipe</a> : chaque technicien appartient à une équipe.</div></div>
<?php endif ?>

<form method="post" action="<?= e(url($editing ? '/admin/techniciens/' . $item['id'] : '/admin/techniciens')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if ($editing): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="card" style="max-width:900px">
        <div class="card-header"><h2 class="card-title">Fiche technicien</h2></div>
        <div class="card-body form-grid">
            <?= Form::input('nom', 'Nom', $item['nom'] ?? null, 'text', ['required' => true]) ?>
            <?= Form::input('prenoms', 'Prénoms', $item['prenoms'] ?? null, 'text', ['required' => true]) ?>
            <?= Form::select('equipe_id', 'Équipe technique', $equipes, $item['equipe_id'] ?? null, ['required' => true, 'placeholder' => '— Choisir une équipe —']) ?>
            <?= Form::input('specialite', 'Spécialité', $item['specialite'] ?? null, 'text', ['placeholder' => 'Ex. Chef opérateur, perchiste…']) ?>
            <div class="form-section">Coordonnées</div>
            <?= Form::input('telephone', 'Téléphone', $item['telephone'] ?? null, 'tel', ['placeholder' => '+225 07 00 00 00 00']) ?>
            <?= Form::input('email', 'E-mail', $item['email'] ?? null, 'email') ?>
        </div>
        <div class="form-actions">
            <a href="<?= e(url('/admin/techniciens')) ?>" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= $editing ? 'Enregistrer' : 'Créer le technicien' ?></button>
        </div>
    </div>
</form>
