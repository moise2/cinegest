<?php
/** @var \App\Core\View $this @var ?array $item */
use App\Support\Form;

$this->extend('admin/layout');
$editing = $item !== null;
?>
<?php $this->start('title') ?><?= $editing ? "Modifier l'acteur" : 'Nouvel acteur' ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/acteurs')) ?>">Acteurs</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?><a href="<?= e(url('/admin/acteurs')) ?>" class="btn btn-light"><?= icon('arrow-left') ?> Retour</a><?php $this->stop() ?>

<form method="post" action="<?= e(url($editing ? '/admin/acteurs/' . $item['id'] : '/admin/acteurs')) ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <?php if ($editing): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Identité</h2></div>
                <div class="card-body form-grid">
                    <?= Form::input('nom', 'Nom', $item['nom'] ?? null, 'text', ['required' => true]) ?>
                    <?= Form::input('prenoms', 'Prénoms', $item['prenoms'] ?? null, 'text', ['required' => true]) ?>
                    <?= Form::input('date_naissance', 'Date de naissance', $item['date_naissance'] ?? null, 'date') ?>
                    <?= Form::input('nationalite', 'Nationalité', $item['nationalite'] ?? null, 'text', ['attrs' => ['list' => 'nationalites'], 'placeholder' => 'Ex. Ivoirienne']) ?>
                    <?= Form::textarea('biographie', 'Biographie', $item['biographie'] ?? null, ['col' => 'full', 'rows' => 6]) ?>
                    <datalist id="nationalites"><?php foreach ($nationalites as $n): ?><option value="<?= e($n) ?>"><?php endforeach ?></datalist>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Photo</h2></div>
                <div class="card-body">
                    <?= Form::file('photo', '', $item['photo'] ?? null) ?>
                    <?php if (!empty($item['photo'])): ?><label class="check mt-2"><input type="checkbox" name="remove_photo" value="1"> Supprimer la photo</label><?php endif ?>
                </div>
            </div>
        </div>
    </div>
    <div class="card mt-3">
        <div class="form-actions" style="border-top:0">
            <a href="<?= e(url('/admin/acteurs')) ?>" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= $editing ? 'Enregistrer' : "Créer l'acteur" ?></button>
        </div>
    </div>
</form>
