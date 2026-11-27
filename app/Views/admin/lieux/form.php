<?php
/** @var \App\Core\View $this @var ?array $item */
use App\Support\Form;

$this->extend('admin/layout');
$editing = $item !== null;
?>
<?php $this->start('title') ?><?= $editing ? 'Modifier le lieu' : 'Nouveau lieu de tournage' ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/lieux')) ?>">Lieux de tournage</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?><a href="<?= e(url('/admin/lieux')) ?>" class="btn btn-light"><?= icon('arrow-left') ?> Retour</a><?php $this->stop() ?>

<form method="post" action="<?= e(url($editing ? '/admin/lieux/' . $item['id'] : '/admin/lieux')) ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <?php if ($editing): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Informations du lieu</h2></div>
                <div class="card-body form-grid">
                    <?= Form::input('nom_lieu', 'Nom du lieu', $item['nom_lieu'] ?? null, 'text', ['required' => true, 'col' => 'full', 'placeholder' => 'Ex. Plage d\'Assinie']) ?>
                    <?= Form::select('type_lieu', 'Type de lieu', $types, $item['type_lieu'] ?? null, ['required' => true, 'placeholder' => '— Choisir —']) ?>
                    <?= Form::input('adresse', 'Adresse', $item['adresse'] ?? null, 'text', ['placeholder' => 'Rue, quartier…']) ?>
                    <?= Form::input('ville', 'Ville', $item['ville'] ?? null, 'text', ['required' => true, 'attrs' => ['list' => 'villes']]) ?>
                    <?= Form::input('pays', 'Pays', $item['pays'] ?? "Côte d'Ivoire", 'text', ['required' => true]) ?>
                    <?= Form::textarea('description', 'Description, accès, contraintes de tournage', $item['description'] ?? null, ['col' => 'full', 'rows' => 5]) ?>
                    <datalist id="villes"><?php foreach ($villes as $v): ?><option value="<?= e($v) ?>"><?php endforeach ?></datalist>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Photo du lieu</h2></div>
                <div class="card-body">
                    <?= Form::file('image', '', $item['image'] ?? null) ?>
                    <?php if (!empty($item['image'])): ?><label class="check mt-2"><input type="checkbox" name="remove_image" value="1"> Supprimer la photo</label><?php endif ?>
                </div>
            </div>
        </div>
    </div>
    <div class="card mt-3">
        <div class="form-actions" style="border-top:0">
            <a href="<?= e(url('/admin/lieux')) ?>" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= $editing ? 'Enregistrer' : 'Créer le lieu' ?></button>
        </div>
    </div>
</form>
