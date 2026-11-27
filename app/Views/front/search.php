<?php
/** @var \App\Core\View $this */
$this->extend('front/layout');
?>
<?php $this->start('title') ?>Recherche<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><?= crumbs(['Recherche' => null]) ?><?php $this->stop() ?>

<div>
    <?php $selectedGenres ??= []; ?>
    <form method="get" action="<?= e(url('/recherche')) ?>" role="search" class="sbar">
        <div class="sbar-field ms-chips" id="search-genres">
            <?= icon('search') ?>
            <input type="search" name="q" class="ms-input" value="<?= e($q) ?>" placeholder="Titre, acteur, lieu…" aria-label="Recherche" autofocus autocomplete="off">
        </div>
        <?= $this->insert('front/partials/multiselect', [
            'name' => 'genres[]', 'label' => 'Catégories', 'chips' => 'search-genres', 'search' => 'Rechercher une catégorie…', 'apply' => '',
            'options' => genre_options(), 'selected' => $selectedGenres,
        ]) ?>
        <button type="submit" class="btn fan-btn-dark sbar-go"><?= icon('search') ?> Rechercher</button>
    </form>

    <?php if ($q === '' && $selectedGenres === []): ?>
        <h2 class="section-title">Parcourir par genre</h2>
        <div class="pills" style="flex-wrap:wrap;margin:0;padding:0">
            <?php foreach ($genres as $g): ?>
                <a class="pill" href="<?= e(url('/films?genre=' . urlencode($g['genre']))) ?>"><?= e($g['genre']) ?> <small><?= (int) $g['total'] ?></small></a>
            <?php endforeach ?>
        </div>
    <?php elseif ($total === 0): ?>
        <div class="empty">
            <?= icon('search') ?>
            <h3>Aucun résultat<?= $q !== '' ? ' pour « ' . e($q) . ' »' : '' ?><?= $selectedGenres ? ' dans ' . e(implode(', ', $selectedGenres)) : '' ?></h3>
            <p><?= $q !== '' && mb_strlen($q) < 2 ? 'Saisissez au moins deux caractères.' : 'Vérifiez l\'orthographe, essayez un terme plus court ou retirez une catégorie.' ?></p>
        </div>
    <?php else: ?>
        <p class="count" style="margin:-16px 0 32px"><?= number($total) ?> résultat<?= $total > 1 ? 's' : '' ?></p>
        <?php if ($results['films']): ?>
            <section style="margin-bottom:48px">
                <h2 class="section-title">Films</h2>
                <div class="grid">
                    <?php foreach ($results['films'] as $film): ?><?= $this->insert('front/partials/film-card', ['film' => $film, 'caption' => true]) ?><?php endforeach ?>
                </div>
            </section>
        <?php endif ?>
        <?php if ($results['acteurs']): ?>
            <section style="margin-bottom:48px">
                <h2 class="section-title">Acteurs</h2>
                <div class="grid-people">
                    <?php foreach ($results['acteurs'] as $a): ?>
                        <a href="<?= e(url('/acteurs/' . $a['id'])) ?>" class="person">
                            <?= $this->insert('front/partials/avatar', ['person' => $a, 'size' => '']) ?>
                            <strong><?= e($a['nom_complet']) ?></strong>
                            <small><?= (int) $a['nb_films'] ?> film(s)</small>
                        </a>
                    <?php endforeach ?>
                </div>
            </section>
        <?php endif ?>
        <?php if ($results['lieux']): ?>
            <section>
                <h2 class="section-title">Lieux de tournage</h2>
                <div class="grid-places">
                    <?php foreach ($results['lieux'] as $lieu): ?><?= $this->insert('front/partials/lieu-card', ['lieu' => $lieu]) ?><?php endforeach ?>
                </div>
            </section>
        <?php endif ?>
    <?php endif ?>
</div>
