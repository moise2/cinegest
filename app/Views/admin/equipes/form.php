<?php
/** @var \App\Core\View $this @var ?array $item */
use App\Support\Form;

$this->extend('admin/layout');
$editing = $item !== null;
?>
<?php $this->start('title') ?><?= $editing ? "Modifier l'équipe" : 'Nouvelle équipe technique' ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/equipes')) ?>">Équipes techniques</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?><a href="<?= e(url('/admin/equipes')) ?>" class="btn btn-light"><?= icon('arrow-left') ?> Retour</a><?php $this->stop() ?>

<form method="post" action="<?= e(url($editing ? '/admin/equipes/' . $item['id'] : '/admin/equipes')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if ($editing): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="card" style="max-width:820px">
        <div class="card-header"><h2 class="card-title">Équipe</h2></div>
        <div class="card-body form-grid">
            <?= Form::input('nom_equipe', "Nom de l'équipe", $item['nom_equipe'] ?? null, 'text', ['required' => true, 'placeholder' => 'Ex. Équipe image A']) ?>
            <?= Form::select('departement', 'Département', array_combine($departements, $departements), $item['departement'] ?? null, ['required' => true, 'placeholder' => '— Choisir —']) ?>
            <?= Form::textarea('description', 'Description / missions', $item['description'] ?? null, ['col' => 'full']) ?>
        </div>
        <div class="form-actions">
            <a href="<?= e(url('/admin/equipes')) ?>" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= $editing ? 'Enregistrer' : "Créer l'équipe" ?></button>
        </div>
    </div>
</form>
