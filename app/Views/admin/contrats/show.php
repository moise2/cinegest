<?php
/** @var \App\Core\View $this @var array $item */
use App\Support\Lists;

$this->extend('admin/layout');
$c = $item;
$link = $c['acteur_id'] ? '/admin/acteurs/' . $c['acteur_id'] : '/admin/techniciens/' . $c['technicien_id'];
?>
<?php $this->start('title') ?>Contrat <?= e($c['reference']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/contrats')) ?>">Contrats</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <a href="<?= e(url('/admin/contrats/' . $c['id'] . '/imprimer')) ?>" target="_blank" rel="noopener" class="btn btn-light"><?= icon('printer') ?> Imprimer le contrat</a>
    <?php if (can('contrats.edit')): ?><a href="<?= e(url('/admin/contrats/' . $c['id'] . '/edit')) ?>" class="btn btn-primary"><?= icon('edit') ?> Modifier</a><?php endif ?>
<?php $this->stop() ?>

<div class="card" style="max-width:900px;margin:0 auto">
    <div class="card-body" style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem;border-bottom:1px solid var(--border-2)">
        <div class="d-flex align-center gap-2">
            <span class="logo-mark"><?= icon('clapper') ?></span>
            <div><strong class="fs-15"><?= e(config('app.name')) ?></strong><div class="text-muted fs-12">Contrat de collaboration artistique &amp; technique</div></div>
        </div>
        <div class="text-end">
            <div class="fs-18 fw-bold"><?= e($c['reference']) ?></div>
            <?= Lists::badge(Lists::CONTRAT_STATUTS, $c['statut']) ?>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="text-muted fs-11 fw-semibold mb-1">PRODUCTION</div>
                <h4 class="fs-15"><?= e($c['film_titre']) ?></h4>
                <a href="<?= e(url('/admin/films/' . $c['film_id'] . '?tab=contrats')) ?>" class="fs-12 no-print">Voir le film →</a>
            </div>
            <div class="col-md-6">
                <div class="text-muted fs-11 fw-semibold mb-1"><?= $c['signataire_type'] === 'acteur' ? 'ACTEUR SIGNATAIRE' : 'TECHNICIEN ENGAGÉ' ?></div>
                <h4 class="fs-15"><?= e($c['signataire_nom']) ?></h4>
                <a href="<?= e(url($link)) ?>" class="fs-12 no-print">Voir la fiche →</a>
            </div>
        </div>
        <hr style="border:0;border-top:1px dashed var(--border-2);margin:1.4rem 0">
        <div class="grid grid-kpi">
            <div><div class="text-muted fs-12">Type de contrat</div><div class="fw-semibold"><?= e(Lists::label(Lists::CONTRAT_TYPES, $c['type_contrat'])) ?></div></div>
            <div><div class="text-muted fs-12">Début</div><div class="fw-semibold"><?= e(date_fr($c['date_debut'])) ?></div></div>
            <div><div class="text-muted fs-12">Fin</div><div class="fw-semibold"><?= e(date_fr($c['date_fin'])) ?></div></div>
            <div><div class="text-muted fs-12">Durée</div><div class="fw-semibold"><?= $c['duree_jours'] ? (int) $c['duree_jours'] . ' jours' : 'Indéterminée' ?></div></div>
        </div>
        <div class="card mt-3" style="background:var(--card-2);box-shadow:none">
            <div class="card-body d-flex justify-between align-center flex-wrap gap-2">
                <span class="text-muted">Rémunération brute totale</span>
                <span class="fs-22 fw-bold text-primary"><?= e(money($c['remuneration'])) ?></span>
            </div>
        </div>
        <?php if ($c['notes']): ?>
            <div class="mt-3">
                <div class="text-muted fs-11 fw-semibold mb-1">CLAUSES PARTICULIÈRES</div>
                <p class="text-soft"><?= nl2br(e($c['notes'])) ?></p>
            </div>
        <?php endif ?>
        <div class="row mt-3" style="margin-top:2.5rem">
            <div class="col-md-6 text-center"><div style="border-top:1px solid var(--border-2);padding-top:.5rem" class="text-muted fs-12">Pour la production</div></div>
            <div class="col-md-6 text-center"><div style="border-top:1px solid var(--border-2);padding-top:.5rem" class="text-muted fs-12">Le signataire</div></div>
        </div>
    </div>
    <div class="card-footer text-muted fs-11 d-flex justify-between flex-wrap gap-1">
        <span>Créé le <?= e(datetime_fr($c['created_at'])) ?></span>
        <span>Dernière modification : <?= e(datetime_fr($c['updated_at'])) ?></span>
    </div>
</div>
