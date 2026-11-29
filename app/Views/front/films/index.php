<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $films */
use App\Support\Lists;

$this->extend('front/layout');
$kind = $kind ?? 'film';
$base = $kind === 'serie' ? '/series' : '/films';
$label = $kind === 'serie' ? 'Séries' : 'Films';
$multi = $selectedGenres ?? [];
$heading = $multi ? implode(' · ', $multi) : ($genre !== '' ? $genre : $label);
$query = static fn (array $over) => url($base) . '?' . http_build_query(array_filter(array_merge(['q' => $q, 'genre' => $genre, 'genres' => implode(',', $multi), 'statut' => $statut, 'tri' => $sort !== 'recent' ? $sort : ''], $over)));
?>
<?php $this->start('title') ?><?= e($heading) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><?= crumbs($heading === $label ? [$label => null] : [$label => $base, $heading => null]) ?><?php $this->stop() ?>

<div>
    <div class="page-head">
        <div>
            <h1><?= e($heading) ?></h1>
            <p><?= number($films->total) ?> <?= $kind === 'serie' ? 'série' : 'titre' ?><?= $films->total > 1 ? 's' : '' ?><?= $statut !== '' ? ' · ' . e(Lists::label(Lists::FILM_STATUTS, $statut)) : ' au catalogue' ?></p>
        </div>
    </div>

    <form method="get" action="<?= e(url($base)) ?>" class="filterbar">
        <div class="field-search ms-chips" id="films-genres">
            <?= icon('search') ?>
            <input type="search" name="q" class="ms-input" value="<?= e($q) ?>" placeholder="Rechercher un titre, un mot du synopsis…" aria-label="Rechercher un titre">
        </div>
        <div class="filterbar-end">
            <?= $this->insert('front/partials/multiselect', [
                'name' => 'genres[]', 'label' => 'Catégories', 'chips' => 'films-genres', 'search' => 'Rechercher une catégorie…',
                'options' => genre_options(), 'selected' => $multi ?: ($genre !== '' ? [$genre] : []),
            ]) ?>
            <select name="tri" class="select" data-autosubmit aria-label="Trier par">
                <?php foreach (['recent' => 'Plus récents', 'titre' => 'Titre A–Z', 'budget' => 'Budget', 'duree' => 'Durée'] as $k => $l): ?>
                    <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $l ?></option>
                <?php endforeach ?>
            </select>
            <?php if ($statut !== ''): ?><input type="hidden" name="statut" value="<?= e($statut) ?>"><?php endif ?>
            <?php if ($q !== '' || $genre !== '' || $multi || $statut !== ''): ?>
                <a class="reset" href="<?= e(url($base)) ?>" title="Réinitialiser les filtres"><?= icon('refresh') ?><span>Réinitialiser</span></a>
            <?php endif ?>
        </div>
    </form>

    <div class="pills pills-row">
        <a class="pill <?= $statut === '' ? 'active' : '' ?>" href="<?= e($query(['statut' => ''])) ?>">Tous</a>
        <?php foreach (Lists::FILM_STATUTS as $key => $s): if ($key === 'annule') continue; ?>
            <a class="pill <?= $statut === $key ? 'active' : '' ?>" href="<?= e($query(['statut' => $key])) ?>"><?= e($s['label']) ?></a>
        <?php endforeach ?>
    </div>

    <?php if ($films->isEmpty()): ?>
        <div class="empty">
            <?= icon('film') ?>
            <h3>Aucun titre ne correspond</h3>
            <p>Modifiez la recherche ou retirez un filtre.</p>
            <a href="<?= e(url($base)) ?>" class="btn btn-light btn-sm"><?= $kind === 'serie' ? 'Voir toutes les séries' : 'Voir tous les films' ?></a>
        </div>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($films->items as $film): ?><?= $this->insert('front/partials/film-card', ['film' => $film, 'caption' => true]) ?><?php endforeach ?>
        </div>
        <?= $films->links() ?>
    <?php endif ?>
</div>
