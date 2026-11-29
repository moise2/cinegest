<?php
/** @var \App\Core\View $this @var ?array $item */
use App\Support\Form;
use App\Support\Lists;

$this->extend('admin/layout');
$editing = $item !== null;
?>
<?php $this->start('title') ?><?= $editing ? 'Modifier le film' : 'Nouveau film' ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/films')) ?>">Films</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <a href="<?= e(url($editing ? '/admin/films/' . $item['id'] : '/admin/films')) ?>" class="btn btn-light"><?= icon('arrow-left') ?> Retour</a>
<?php $this->stop() ?>

<form method="post" action="<?= e(url($editing ? '/admin/films/' . $item['id'] : '/admin/films')) ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <?php if ($editing): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Informations générales</h2></div>
                <div class="card-body form-grid">
                    <?= Form::input('titre', 'Titre du film', $item['titre'] ?? null, 'text', ['required' => true, 'col' => 'full', 'placeholder' => 'Ex. Les Lumières d\'Abidjan']) ?>
                    <?= Form::select('genre', 'Genre', array_combine($genres, $genres), $item['genre'] ?? null, ['required' => true, 'placeholder' => '— Choisir —']) ?>
                    <?= Form::select('type_production', 'Type de production', Lists::options(Lists::TYPE_PRODUCTIONS), $item['type_production'] ?? 'film', ['required' => true]) ?>
                    <?= Form::select('statut', 'Statut de production', Lists::options($statuts), $item['statut'] ?? 'en_preparation', ['required' => true]) ?>
                    <?= Form::textarea('synopsis', 'Synopsis', $item['synopsis'] ?? null, ['rows' => 8, 'col' => 'full', 'placeholder' => 'De quoi parle le film ? Séparez les paragraphes par une ligne vide.']) ?>
                    <?= Form::input('themes', 'Thèmes', $item['themes'] ?? null, 'text', ['col' => 'full', 'placeholder' => 'Ex. : Famille, retour aux sources, humour (séparés par des virgules)']) ?>
                    <div class="form-section">Production</div>
                    <?= Form::input('duree', 'Durée (minutes)', $item['duree'] ?? null, 'number', ['attrs' => ['min' => 1, 'max' => 1000]]) ?>
                    <?= Form::input('budget', 'Budget (' . config('app.currency') . ')', isset($item['budget']) ? (int) $item['budget'] : null, 'text', ['attrs' => ['inputmode' => 'decimal'], 'placeholder' => 'Ex. 250 000 000']) ?>
                    <?= Form::input('date_debut_tournage', 'Début du tournage', $item['date_debut_tournage'] ?? null, 'date') ?>
                    <?= Form::input('date_sortie', 'Date de sortie', $item['date_sortie'] ?? null, 'date') ?>
                    <?= Form::input('bande_annonce_url', 'Bande-annonce (YouTube / Vimeo)', $item['bande_annonce_url'] ?? null, 'url', ['col' => 'full', 'placeholder' => 'https://www.youtube.com/watch?v=…']) ?>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Affiche</h2></div>
                <div class="card-body">
                    <?= Form::file('affiche', '', $item['affiche'] ?? null) ?>
                    <?php if (!empty($item['affiche'])): ?>
                        <label class="check mt-2"><input type="checkbox" name="remove_affiche" value="1"> Supprimer l'affiche actuelle</label>
                    <?php endif ?>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title">Visibilité</h2></div>
                <div class="card-body" style="display:grid;gap:1rem">
                    <?= Form::toggle('is_published', 'Publié sur le site', (bool) ($item['is_published'] ?? true), 'Visible par le public.') ?>
                    <?= Form::toggle('is_featured', 'Mettre à la une', (bool) ($item['is_featured'] ?? false), 'Affiché dans le carrousel d\'accueil.') ?>
                </div>
            </div>
        </div>
    </div>
    <div class="card mt-3">
        <div class="form-actions" style="border-top:0">
            <a href="<?= e(url('/admin/films')) ?>" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= $editing ? 'Enregistrer les modifications' : 'Créer le film' ?></button>
        </div>
    </div>
</form>
