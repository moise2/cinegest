<?php
/** @var \App\Core\View $this @var ?array $item */
use App\Support\Form;
use App\Support\Lists;

$this->extend('admin/layout');
$editing = $item !== null;
$preset = $preset ?? [];
$type = (string) old('signataire_type', $editing ? ($item['acteur_id'] ? 'acteur' : 'technicien') : ($preset['signataire_type'] ?? 'acteur'));
?>
<?php $this->start('title') ?><?= $editing ? 'Modifier le contrat ' . e($item['reference']) : 'Nouveau contrat' ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/contrats')) ?>">Contrats</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?><a href="<?= e(url('/admin/contrats')) ?>" class="btn btn-light"><?= icon('arrow-left') ?> Retour</a><?php $this->stop() ?>

<form method="post" action="<?= e(url($editing ? '/admin/contrats/' . $item['id'] : '/admin/contrats')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if ($editing): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Parties au contrat</h2></div>
                <div class="card-body form-grid">
                    <?= Form::select('film_id', 'Film concerné', $films, $item['film_id'] ?? ($preset['film_id'] ?? null), ['required' => true, 'placeholder' => '— Choisir un film —', 'col' => 'full']) ?>

                    <div class="form-group full" data-signataire>
                        <span class="form-label">Signataire <span class="req">*</span></span>
                        <div class="d-flex gap-2 flex-wrap">
                            <label class="check check-card"><input type="radio" name="signataire_type" value="acteur" <?= $type === 'acteur' ? 'checked' : '' ?>> <?= icon('star') ?> Un acteur (signer)</label>
                            <label class="check check-card"><input type="radio" name="signataire_type" value="technicien" <?= $type === 'technicien' ? 'checked' : '' ?>> <?= icon('sliders') ?> Un technicien (engager)</label>
                        </div>
                    </div>
                    <div class="full" data-signataire-pane="acteur">
                        <?= Form::select('acteur_id', 'Acteur', $acteurs, $item['acteur_id'] ?? ($preset['acteur_id'] ?? null), ['placeholder' => '— Choisir un acteur —']) ?>
                    </div>
                    <div class="full" data-signataire-pane="technicien" hidden>
                        <?= Form::select('technicien_id', 'Technicien', $techniciens, $item['technicien_id'] ?? ($preset['technicien_id'] ?? null), ['placeholder' => '— Choisir un technicien —']) ?>
                    </div>

                    <div class="form-section">Conditions</div>
                    <?= Form::select('type_contrat', 'Type de contrat', $types, $item['type_contrat'] ?? null, ['required' => true, 'placeholder' => '— Choisir —']) ?>
                    <?= Form::input('remuneration', 'Rémunération (' . config('app.currency') . ')', isset($item['remuneration']) ? (int) $item['remuneration'] : null, 'text', ['attrs' => ['inputmode' => 'decimal'], 'placeholder' => 'Ex. 1 500 000']) ?>
                    <?= Form::input('date_debut', 'Date de début', $item['date_debut'] ?? null, 'date', ['required' => true]) ?>
                    <?= Form::input('date_fin', 'Date de fin', $item['date_fin'] ?? null, 'date', ['help' => 'La durée en jours est calculée automatiquement.']) ?>
                    <?= Form::textarea('notes', 'Clauses particulières / notes', $item['notes'] ?? null, ['col' => 'full']) ?>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Statut</h2></div>
                <div class="card-body">
                    <?= Form::select('statut', 'Statut du contrat', Lists::options($statuts), $item['statut'] ?? 'brouillon', ['required' => true]) ?>
                    <?php if ($editing): ?>
                        <dl class="kv mt-3 mb-0">
                            <dt>Référence</dt><dd><?= e($item['reference']) ?></dd>
                            <dt>Durée</dt><dd><?= $item['duree_jours'] ? (int) $item['duree_jours'] . ' jours' : '—' ?></dd>
                        </dl>
                    <?php else: ?>
                        <p class="form-help mt-2">La référence (CTR-<?= date('Y') ?>-XXXX) sera générée automatiquement.</p>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>
    <div class="card mt-3">
        <div class="form-actions" style="border-top:0">
            <a href="<?= e(url('/admin/contrats')) ?>" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= $editing ? 'Enregistrer' : 'Créer le contrat' ?></button>
        </div>
    </div>
</form>
