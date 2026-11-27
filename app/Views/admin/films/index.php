<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $items */
use App\Support\Lists;

$this->extend('admin/layout');
?>
<?php $this->start('title') ?>Films<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Production</li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('films.create')): ?><a href="<?= e(url('/admin/films/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Nouveau film</a><?php endif ?>
<?php $this->stop() ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Catalogue des films <span class="badge badge-primary badge-pill"><?= number($items->total) ?></span></h2>
    </div>
    <?= $this->insert('admin/partials/toolbar', [
        'placeholder' => 'Titre, genre, synopsis…',
        'selects' => [
            'genre'  => ['Tous les genres', array_combine($genres, $genres)],
            'statut' => ['Tous les statuts', Lists::options($statuts)],
        ],
    ]) ?>
    <?php if ($items->isEmpty()): ?>
        <?= $this->insert('admin/partials/empty', ['icon' => 'film', 'title' => 'Aucun film', 'text' => 'Commencez par ajouter votre première production.', 'action' => can('films.create') ? '/admin/films/create' : null, 'actionLabel' => 'Ajouter un film']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                <tr><th>Film</th><th>Statut</th><th>Durée</th><th>Sortie</th><th>Scènes</th><th>Casting</th><th class="text-end">Budget</th><th>Public</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($items->items as $f): ?>
                    <tr>
                        <td>
                            <div class="user-cell">
                                <?= $this->insert('admin/partials/poster', ['film' => $f]) ?>
                                <div><a class="link" href="<?= e(url('/admin/films/' . $f['id'])) ?>"><?= e($f['titre']) ?></a>
                                    <span><?= e($f['genre']) ?><?= (int) $f['is_featured'] ? ' · ★ À la une' : '' ?></span></div>
                            </div>
                        </td>
                        <td><?= Lists::badge(Lists::FILM_STATUTS, $f['statut']) ?></td>
                        <td class="nowrap"><?= e(duration($f['duree'] ? (int) $f['duree'] : null)) ?></td>
                        <td class="nowrap"><?= e(date_fr($f['date_sortie'], true, true)) ?></td>
                        <td><?= (int) $f['nb_scenes'] ?></td>
                        <td><?= (int) $f['nb_acteurs'] ?></td>
                        <td class="text-end nowrap"><strong><?= e(money($f['budget'], true)) ?></strong></td>
                        <td><?= (int) $f['is_published'] ? '<span class="badge badge-success">Publié</span>' : '<span class="badge badge-secondary">Masqué</span>' ?></td>
                        <td class="text-end"><?= $this->insert('admin/partials/actions', ['row' => $f, 'base' => '/admin/films', 'perm' => 'films', 'show' => true, 'name' => $f['titre']]) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= $this->insert('admin/partials/table-foot', ['items' => $items]) ?>
    <?php endif ?>
</div>
