<?php
/** @var \App\Core\View $this @var array $item */
use App\Support\Lists;

$this->extend('admin/layout');
$f = $item;
$canEdit = can('films.edit');
?>
<?php $this->start('title') ?><?= e($f['titre']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/films')) ?>">Films</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if ((int) $f['is_published']): ?><a href="<?= e(url('/films/' . $f['slug'])) ?>" target="_blank" rel="noopener" class="btn btn-light"><?= icon('external') ?> Voir sur le site</a><?php endif ?>
    <?php if ($canEdit): ?><a href="<?= e(url('/admin/films/' . $f['id'] . '/edit')) ?>" class="btn btn-primary"><?= icon('edit') ?> Modifier</a><?php endif ?>
<?php $this->stop() ?>

<div class="row">
    <div class="col-xl-4">
        <div class="card">
            <div class="card-body" style="display:flex;gap:1rem;align-items:flex-start">
                <span class="poster-thumb" style="--h:<?= hue($f['titre']) ?>;width:6rem;border-radius:.6rem">
                    <?php if ($f['affiche']): ?><img src="<?= e(url($f['affiche'])) ?>" alt=""><?php else: ?><?= icon('clapper') ?><?php endif ?>
                </span>
                <div style="min-width:0">
                    <h3 class="fs-15 mb-1"><?= e($f['titre']) ?></h3>
                    <div class="d-flex gap-1 flex-wrap mb-2">
                        <span class="badge badge-secondary"><?= e($f['genre']) ?></span>
                        <?= Lists::badge(Lists::FILM_STATUTS, $f['statut']) ?>
                        <?= (int) $f['is_published'] ? '<span class="badge badge-success">Publié</span>' : '<span class="badge badge-secondary">Masqué</span>' ?>
                        <?= (int) $f['is_featured'] ? '<span class="badge badge-warning">★ À la une</span>' : '' ?>
                    </div>
                    <p class="text-muted fs-12 mb-0"><?= e(str_limit($f['synopsis'], 160)) ?></p>
                </div>
            </div>
            <div class="card-body" style="border-top:1px solid var(--border-2)">
                <dl class="kv mb-0">
                    <dt><?= icon('clock') ?>Durée</dt><dd><?= e(duration($f['duree'] ? (int) $f['duree'] : null)) ?></dd>
                    <dt><?= icon('wallet') ?>Budget</dt><dd><?= e(money($f['budget'])) ?></dd>
                    <dt><?= icon('star') ?>Note du public</dt><dd><?= !empty($f['note_moyenne']) ? e(number_format((float) $f['note_moyenne'], 1, ',', ' ')) . ' / 5 · ' . (int) $f['nb_notes'] . ' avis' : ($f['statut'] === 'sorti' ? 'Aucun avis' : 'Ouvre à la sortie') ?></dd>
                    <dt><?= icon('calendar') ?>Début tournage</dt><dd><?= e(date_fr($f['date_debut_tournage'])) ?></dd>
                    <dt><?= icon('calendar') ?>Sortie</dt><dd><?= e(date_fr($f['date_sortie'])) ?></dd>
                    <dt><?= icon('video') ?>Scènes</dt><dd><?= count($scenes) ?></dd>
                    <dt><?= icon('star') ?>Casting</dt><dd><?= count($casting) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card">
            <div class="tabs" data-tabs role="tablist">
                <?php if (($f['type_production'] ?? 'film') === 'serie'): ?><button class="tab" type="button" data-tab="saisons"><?= icon('layers') ?> Saisons <span class="count"><?= count($saisons) ?></span></button><?php endif ?>
                <button class="tab" type="button" data-tab="casting"><?= icon('star') ?> Casting <span class="count"><?= count($casting) ?></span></button>
                <button class="tab" type="button" data-tab="scenes"><?= icon('video') ?> Scènes <span class="count"><?= count($scenes) ?></span></button>
                <button class="tab" type="button" data-tab="equipes"><?= icon('layers') ?> Équipes <span class="count"><?= count($equipes) ?></span></button>
                <?php if (can('contrats.view')): ?><button class="tab" type="button" data-tab="contrats"><?= icon('file-text') ?> Contrats <span class="count"><?= count($contrats) ?></span></button><?php endif ?>
            </div>

            <?php if (($f['type_production'] ?? 'film') === 'serie'):
                $nextSaison = $saisons ? max(array_column($saisons, 'numero')) + 1 : 1; ?>
            <!-- Saisons et épisodes -->
            <div class="tab-pane" data-pane="saisons">
                <?php if ($canEdit): ?>
                    <details class="card-body" style="border-bottom:1px solid var(--border-2)" <?= $saisons ? '' : 'open' ?>>
                        <summary class="fw-600" style="cursor:pointer"><?= icon('plus') ?> Ajouter une saison</summary>
                        <form method="post" action="<?= e(url('/admin/films/' . $f['id'] . '/saisons')) ?>" class="form-grid cols-3" style="margin-top:1rem;align-items:end">
                            <?= csrf_field() ?>
                            <?= \App\Support\Form::input('numero', 'Numéro', $nextSaison, 'number', ['required' => true, 'min' => 1]) ?>
                            <?= \App\Support\Form::input('titre', 'Titre (facultatif)', null, 'text', ['placeholder' => 'Ex. : L\'héritage']) ?>
                            <?= \App\Support\Form::input('annee', 'Année', date('Y'), 'number', ['min' => 1950, 'max' => 2100]) ?>
                            <?= \App\Support\Form::textarea('synopsis', 'Résumé de la saison', null, ['rows' => 2, 'col' => 'full']) ?>
                            <div><button class="btn btn-primary" type="submit"><?= icon('plus') ?> Ajouter la saison</button></div>
                        </form>
                    </details>
                    <?php if ($saisons): ?>
                        <details class="card-body" style="border-bottom:1px solid var(--border-2)">
                            <summary class="fw-600" style="cursor:pointer"><?= icon('plus') ?> Ajouter un épisode</summary>
                            <form method="post" action="<?= e(url('/admin/films/' . $f['id'] . '/episodes')) ?>" class="form-grid cols-3" style="margin-top:1rem;align-items:end">
                                <?= csrf_field() ?>
                                <?php $opts = []; foreach ($saisons as $sa) { $opts[$sa['id']] = 'Saison ' . $sa['numero'] . ($sa['titre'] ? ' — ' . $sa['titre'] : ''); } ?>
                                <?= \App\Support\Form::select('saison_id', 'Saison', $opts, end($saisons)['id'], ['required' => true]) ?>
                                <?= \App\Support\Form::input('numero', 'Numéro de l\'épisode', count(end($saisons)['episodes']) + 1, 'number', ['required' => true, 'min' => 1]) ?>
                                <?= \App\Support\Form::input('titre', 'Titre', null, 'text', ['required' => true]) ?>
                                <?= \App\Support\Form::input('duree', 'Durée (minutes)', null, 'number', ['min' => 1]) ?>
                                <?= \App\Support\Form::input('date_diffusion', 'Date de diffusion', null, 'date') ?>
                                <?= \App\Support\Form::input('realisateur', 'Réalisation', null, 'text') ?>
                                <?= \App\Support\Form::select('statut', 'Statut', Lists::options(Lists::EPISODE_STATUTS), 'en_ecriture') ?>
                                <?= \App\Support\Form::textarea('resume', 'Résumé de l\'épisode', null, ['rows' => 3, 'col' => 'full']) ?>
                                <?php if ($casting): ?>
                                    <div class="form-group" style="grid-column:1/-1">
                                        <label class="form-label">Personnages présents</label>
                                        <div style="display:flex;flex-wrap:wrap;gap:.4rem 1.2rem">
                                            <?php foreach ($casting as $a): ?>
                                                <label style="display:inline-flex;align-items:center;gap:.4rem;font-size:.85rem"><input type="checkbox" name="acteurs[]" value="<?= (int) $a['id'] ?>"> <?= e($a['nom_personnage']) ?> <span class="text-muted">(<?= e($a['prenoms'] . ' ' . $a['nom']) ?>)</span></label>
                                            <?php endforeach ?>
                                        </div>
                                    </div>
                                <?php endif ?>
                                <div><button class="btn btn-primary" type="submit"><?= icon('plus') ?> Ajouter l'épisode</button></div>
                            </form>
                        </details>
                    <?php endif ?>
                <?php endif ?>
                <?php if ($saisons): ?>
                    <?php foreach ($saisons as $sa): ?>
                        <div class="card-body" style="border-bottom:1px solid var(--border-2);padding-bottom:.5rem">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem">
                                <div><strong>Saison <?= (int) $sa['numero'] ?><?= $sa['titre'] ? ' — ' . e($sa['titre']) : '' ?></strong> <span class="text-muted fs-12"><?= $sa['annee'] ? (int) $sa['annee'] . ' · ' : '' ?><?= count($sa['episodes']) ?> épisode<?= count($sa['episodes']) > 1 ? 's' : '' ?></span></div>
                                <?php if ($canEdit): ?>
                                    <form method="post" action="<?= e(url('/admin/films/' . $f['id'] . '/saisons/' . $sa['id'])) ?>" data-confirm="Supprimer la saison <?= (int) $sa['numero'] ?> et tous ses épisodes ?">
                                        <?= csrf_field() ?><?= method_field('DELETE') ?>
                                        <button class="btn btn-sm btn-danger-light"><?= icon('trash') ?> Supprimer la saison</button>
                                    </form>
                                <?php endif ?>
                            </div>
                        </div>
                        <?php if ($sa['episodes']): ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead><tr><th>N°</th><th>Épisode</th><th>Diffusion</th><th>Statut</th><th>Personnages</th><?php if ($canEdit): ?><th></th><?php endif ?></tr></thead>
                                    <tbody>
                                    <?php foreach ($sa['episodes'] as $ep): ?>
                                        <tr>
                                            <td><strong>É<?= (int) $ep['numero'] ?></strong></td>
                                            <td><strong><?= e($ep['titre']) ?></strong><?php if ($ep['resume']): ?><span class="d-block text-muted fs-12" style="max-width:360px;white-space:normal"><?= e(str_limit($ep['resume'], 110)) ?></span><?php endif ?></td>
                                            <td class="nowrap fs-12"><?= e(date_fr($ep['date_diffusion'])) ?></td>
                                            <td><?= Lists::badge(Lists::EPISODE_STATUTS, $ep['statut']) ?></td>
                                            <td class="fs-12"><?= e(implode(', ', array_map(static fn ($p) => $p['nom_personnage'] ?: $p['prenoms'], $ep['acteurs']))) ?></td>
                                            <?php if ($canEdit): ?>
                                                <td class="text-end">
                                                    <form method="post" action="<?= e(url('/admin/films/' . $f['id'] . '/episodes/' . $ep['id'])) ?>" data-confirm="Supprimer l'épisode « <?= e($ep['titre']) ?> » ?">
                                                        <?= csrf_field() ?><?= method_field('DELETE') ?>
                                                        <button class="btn btn-icon btn-sm btn-danger-light" title="Supprimer"><?= icon('x') ?></button>
                                                    </form>
                                                </td>
                                            <?php endif ?>
                                        </tr>
                                    <?php endforeach ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif ?>
                    <?php endforeach ?>
                <?php else: ?>
                    <?= $this->insert('admin/partials/empty', ['icon' => 'layers', 'title' => 'Aucune saison', 'text' => 'Ajoutez la première saison de cette série.', 'action' => null]) ?>
                <?php endif ?>
            </div>
            <?php endif ?>

            <!-- Casting (association « jouer ») -->
            <div class="tab-pane" data-pane="casting">
                <?php if ($canEdit): ?>
                    <form method="post" action="<?= e(url('/admin/films/' . $f['id'] . '/casting')) ?>" class="card-body form-grid cols-3" style="border-bottom:1px solid var(--border-2);align-items:end">
                        <?= csrf_field() ?>
                        <?= \App\Support\Form::select('acteur_id', 'Acteur', $acteurs, null, ['placeholder' => '— Choisir un acteur —', 'required' => true]) ?>
                        <?= \App\Support\Form::input('nom_personnage', 'Personnage', null, 'text', ['placeholder' => 'Nom du personnage', 'required' => true]) ?>
                        <?= \App\Support\Form::input('description_personnage', 'Description du personnage', null, 'text', ['placeholder' => 'Qui est-il, que veut-il ? (facultatif)', 'col' => 'full']) ?>
                        <div class="form-group" style="display:flex;gap:.5rem;align-items:flex-end">
                            <div style="flex:1"><?= \App\Support\Form::select('type_role', 'Type de rôle', Lists::options(Lists::TYPE_ROLES), 'secondaire') ?></div>
                            <button class="btn btn-primary" type="submit" title="Ajouter au casting" style="min-height:2.45rem"><?= icon('plus') ?></button>
                        </div>
                    </form>
                <?php endif ?>
                <?php if ($casting): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Acteur</th><th>Personnage</th><th>Rôle</th><?php if ($canEdit): ?><th class="text-end">Action</th><?php endif ?></tr></thead>
                            <tbody>
                            <?php foreach ($casting as $a): ?>
                                <tr>
                                    <td><div class="user-cell"><?= $this->insert('admin/partials/avatar', ['person' => $a, 'class' => 'avatar-sm avatar-rounded']) ?>
                                        <div><a class="link" href="<?= e(url('/admin/acteurs/' . $a['id'])) ?>"><?= e($a['prenoms'] . ' ' . $a['nom']) ?></a><span><?= e($a['nationalite'] ?? '') ?></span></div></div></td>
                                    <td><strong><?= e($a['nom_personnage']) ?></strong><?php if (!empty($a['description_personnage'])): ?><span class="d-block text-muted fs-12" style="max-width:340px;white-space:normal"><?= e(str_limit($a['description_personnage'], 110)) ?></span><?php endif ?></td>
                                    <td><?= Lists::badge(Lists::TYPE_ROLES, $a['type_role']) ?></td>
                                    <?php if ($canEdit): ?>
                                        <td class="text-end">
                                            <form method="post" action="<?= e(url('/admin/films/' . $f['id'] . '/casting/' . $a['id'])) ?>" data-confirm="Retirer <?= e($a['prenoms'] . ' ' . $a['nom']) ?> du casting ? Ses apparitions dans les scènes seront aussi retirées.">
                                                <?= csrf_field() ?><?= method_field('DELETE') ?>
                                                <button class="btn btn-icon btn-sm btn-danger-light" title="Retirer"><?= icon('x') ?></button>
                                            </form>
                                        </td>
                                    <?php endif ?>
                                </tr>
                            <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <?= $this->insert('admin/partials/empty', ['icon' => 'star', 'title' => 'Casting vide', 'text' => 'Ajoutez les acteurs et leurs personnages ci-dessus.', 'action' => null]) ?>
                <?php endif ?>
            </div>

            <!-- Scènes (association « composer ») -->
            <div class="tab-pane" data-pane="scenes">
                <?php if (can('scenes.create')): ?>
                    <div class="card-body" style="border-bottom:1px solid var(--border-2)">
                        <a href="<?= e(url('/admin/scenes/create?film=' . $f['id'])) ?>" class="btn btn-primary-light btn-sm"><?= icon('plus') ?> Ajouter une scène</a>
                    </div>
                <?php endif ?>
                <?php if ($scenes): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>N°</th><th>Intitulé</th><th>Lieu</th><th>Date</th><th>Durée</th><th>Acteurs</th><th>Statut</th></tr></thead>
                            <tbody>
                            <?php foreach ($scenes as $s): ?>
                                <tr>
                                    <td><span class="badge badge-primary"><?= (int) $s['numero'] ?></span></td>
                                    <td><a class="link" href="<?= e(url('/admin/scenes/' . $s['id'])) ?>"><?= e($s['intitule']) ?></a></td>
                                    <td><?= e($s['nom_lieu']) ?> <span class="text-muted fs-12">(<?= e($s['ville']) ?>)</span></td>
                                    <td class="nowrap"><?= e(date_fr($s['date_tournage'], true, true)) ?></td>
                                    <td><?= e(duration($s['duree_prevue'] ? (int) $s['duree_prevue'] : null)) ?></td>
                                    <td><?= (int) $s['nb_acteurs'] ?></td>
                                    <td><?= Lists::badge(Lists::SCENE_STATUTS, $s['statut']) ?></td>
                                </tr>
                            <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <?= $this->insert('admin/partials/empty', ['icon' => 'video', 'title' => 'Aucune scène', 'text' => 'Découpez le film en scènes pour planifier le tournage.', 'action' => null]) ?>
                <?php endif ?>
            </div>

            <!-- Équipes (association « travailler_sur ») -->
            <div class="tab-pane" data-pane="equipes">
                <?php if ($canEdit): ?>
                    <form method="post" action="<?= e(url('/admin/films/' . $f['id'] . '/equipes')) ?>" class="card-body d-flex gap-2 align-center flex-wrap" style="border-bottom:1px solid var(--border-2)">
                        <?= csrf_field() ?>
                        <select name="equipe_id" class="form-select" style="max-width:340px" required aria-label="Équipe">
                            <option value="">— Affecter une équipe —</option>
                            <?php foreach ($allEquipes as $id => $label): ?><option value="<?= (int) $id ?>"><?= e($label) ?></option><?php endforeach ?>
                        </select>
                        <button class="btn btn-primary" type="submit"><?= icon('plus') ?> Affecter</button>
                    </form>
                <?php endif ?>
                <?php if ($equipes): ?>
                    <ul class="list">
                        <?php foreach ($equipes as $eq): ?>
                            <li class="list-item">
                                <span class="avatar avatar-icon secondary"><?= icon('layers') ?></span>
                                <div><a class="link fw-semibold" style="color:var(--text)" href="<?= e(url('/admin/equipes/' . $eq['id'])) ?>"><?= e($eq['nom_equipe']) ?></a>
                                    <div class="text-muted fs-12"><?= e($eq['departement']) ?> · <?= (int) $eq['nb_techniciens'] ?> technicien(s)</div></div>
                                <?php if ($canEdit): ?>
                                    <form class="ms-auto" method="post" action="<?= e(url('/admin/films/' . $f['id'] . '/equipes/' . $eq['id'])) ?>" data-confirm="Retirer l'équipe « <?= e($eq['nom_equipe']) ?> » de ce film ?">
                                        <?= csrf_field() ?><?= method_field('DELETE') ?>
                                        <button class="btn btn-icon btn-sm btn-danger-light" title="Retirer"><?= icon('x') ?></button>
                                    </form>
                                <?php endif ?>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php else: ?>
                    <?= $this->insert('admin/partials/empty', ['icon' => 'layers', 'title' => 'Aucune équipe', 'text' => 'Affectez les équipes techniques qui travaillent sur ce film.', 'action' => null]) ?>
                <?php endif ?>
            </div>

            <?php if (can('contrats.view')): ?>
            <div class="tab-pane" data-pane="contrats">
                <?php if (can('contrats.create')): ?>
                    <div class="card-body" style="border-bottom:1px solid var(--border-2)">
                        <a href="<?= e(url('/admin/contrats/create?film=' . $f['id'])) ?>" class="btn btn-primary-light btn-sm"><?= icon('plus') ?> Nouveau contrat</a>
                    </div>
                <?php endif ?>
                <?php if ($contrats): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Référence</th><th>Signataire</th><th>Type</th><th>Période</th><th class="text-end">Rémunération</th><th>Statut</th></tr></thead>
                            <tbody>
                            <?php foreach ($contrats as $c): ?>
                                <tr>
                                    <td><a class="link" href="<?= e(url('/admin/contrats/' . $c['id'])) ?>"><?= e($c['reference']) ?></a></td>
                                    <td><?= e($c['signataire_nom']) ?> <span class="badge badge-secondary"><?= e($c['signataire_type']) ?></span></td>
                                    <td><?= e(Lists::label(Lists::CONTRAT_TYPES, $c['type_contrat'])) ?></td>
                                    <td class="nowrap fs-12"><?= e(date_fr($c['date_debut'], true, true)) ?> → <?= e(date_fr($c['date_fin'], true, true)) ?></td>
                                    <td class="text-end nowrap"><strong><?= e(money($c['remuneration'])) ?></strong></td>
                                    <td><?= Lists::badge(Lists::CONTRAT_STATUTS, $c['statut']) ?></td>
                                </tr>
                            <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <?= $this->insert('admin/partials/empty', ['icon' => 'file-text', 'title' => 'Aucun contrat', 'text' => 'Aucun contrat n\'est encore rattaché à ce film.', 'action' => null]) ?>
                <?php endif ?>
            </div>
            <?php endif ?>
        </div>
    </div>
</div>
