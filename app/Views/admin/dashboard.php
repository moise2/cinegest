<?php
/** @var \App\Core\View $this */
use App\Support\Lists;

$this->extend('admin/layout');
$user = auth();
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Bonjour' : ($hour < 18 ? 'Bon après-midi' : 'Bonsoir');
?>
<?php $this->start('title') ?>Tableau de bord<?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('films.create')): ?><a href="<?= e(url('/admin/films/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Nouveau film</a><?php endif ?>
    <?php if (can('contrats.create')): ?><a href="<?= e(url('/admin/contrats/create')) ?>" class="btn btn-secondary-light"><?= icon('file-text') ?> Nouveau contrat</a><?php endif ?>
<?php $this->stop() ?>

<?php
// Espace adapté au profil : rôle(s) de l'utilisateur et actions rapides autorisées par ses permissions
$myRoles = \App\Core\Auth::roles();
$roleInfo = $myRoles ? \App\Core\Database::first('SELECT name, description FROM roles WHERE id = ?', [(int) $myRoles[0]['id']]) : null;
$quick = array_filter([
    ['films.create', '/admin/films/create', 'film', 'Nouveau film'],
    ['scenes.create', '/admin/scenes/create', 'video', 'Planifier une scène'],
    ['lieux.create', '/admin/lieux/create', 'map-pin', 'Ajouter un lieu'],
    ['acteurs.create', '/admin/acteurs/create', 'star', 'Ajouter un acteur'],
    ['techniciens.create', '/admin/techniciens/create', 'users', 'Ajouter un technicien'],
    ['contrats.create', '/admin/contrats/create', 'file-text', 'Rédiger un contrat'],
    ['users.view', '/admin/users', 'shield', 'Gérer les utilisateurs'],
    ['roles.view', '/admin/roles', 'key', 'Rôles & permissions'],
], static fn ($a) => can($a[0]));
?>
<div class="card role-space mb-3">
    <div class="card-body">
        <div class="role-space-id">
            <span class="role-space-ico"><?= icon('briefcase') ?></span>
            <div>
                <div class="role-space-kicker">Votre espace</div>
                <h2><?= e($greeting) ?>, <?= e(explode(' ', (string) $user['name'])[0]) ?></h2>
                <p>
                    <?php foreach ($myRoles as $r): ?><span class="badge bg-primary-transparent"><?= e($r['name']) ?></span><?php endforeach ?>
                    <?php if ($roleInfo && $roleInfo['description']): ?><span class="text-muted fs-13"><?= e($roleInfo['description']) ?></span><?php endif ?>
                </p>
            </div>
        </div>
        <?php if ($quick): ?>
            <div class="role-space-actions">
                <?php foreach ($quick as [, $href, $ico, $label]): ?>
                    <a href="<?= e(url($href)) ?>" class="role-action"><?= icon($ico) ?><span><?= e($label) ?></span></a>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</div>

<div class="row">
    <!-- Colonne principale -->
    <div class="col-xl-9">
        <div class="grid grid-kpi mb-3">
            <?php foreach ([
                ['Films', $kpis['films'], 'film', '', '/admin/films', $kpis['films_tournage'] . ' en tournage', 'films.view'],
                ['Acteurs', $kpis['acteurs'], 'star', 'secondary', '/admin/acteurs', 'au casting', 'acteurs.view'],
                ['Techniciens', $kpis['techniciens'], 'users', 'success', '/admin/techniciens', $kpis['equipes'] . ' équipes', 'techniciens.view'],
                ['Contrats actifs', $kpis['contrats_actifs'], 'file-text', 'warning', '/admin/contrats', 'sur ' . $kpis['contrats'], 'contrats.view'],
            ] as [$label, $value, $ico, $color, $link, $hint, $perm]): ?>
                <div class="card kpi">
                    <span class="avatar avatar-lg avatar-icon solid <?= $color ?>"><?= icon($ico) ?></span>
                    <div class="kpi-body">
                        <div class="kpi-label"><?= e($label) ?></div>
                        <div class="kpi-value"><?= number($value) ?></div>
                        <div class="kpi-foot">
                            <?php if (can($perm)): ?><a href="<?= e(url($link)) ?>">Voir tout <?= icon('arrow-right') ?></a><?php else: ?><span></span><?php endif ?>
                            <span class="text-muted"><?= e($hint) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Contrats signés — 12 derniers mois</h2>
                        <span class="badge badge-primary">Acteurs &amp; techniciens</span>
                    </div>
                    <div class="card-body"><div id="chart-contrats" class="chart"></div></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Films par genre</h2></div>
                    <div class="card-body"><div id="chart-genres" class="chart-sm"></div></div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Budgets de production</h2><span class="text-muted fs-12">Top 7</span></div>
                    <div class="card-body"><div id="chart-budgets" class="chart"></div></div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Avancement des productions</h2></div>
                    <div class="card-body"><div id="chart-statuts" class="chart-sm"></div></div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Derniers films</h2>
                        <?php if (can('films.view')): ?><a href="<?= e(url('/admin/films')) ?>" class="btn btn-sm btn-light">Tous les films <?= icon('arrow-right') ?></a><?php endif ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Film</th><th>Statut</th><th>Tournage</th><th>Sortie</th><th>Casting</th><th class="text-end">Budget</th></tr></thead>
                            <tbody>
                            <?php foreach ($recentFilms as $f): ?>
                                <tr>
                                    <td>
                                        <div class="user-cell">
                                            <?= $this->insert('admin/partials/poster', ['film' => $f]) ?>
                                            <div><a class="link" href="<?= e(url('/admin/films/' . $f['id'])) ?>"><?= e($f['titre']) ?></a><span><?= e($f['genre']) ?></span></div>
                                        </div>
                                    </td>
                                    <td><?= Lists::badge(Lists::FILM_STATUTS, $f['statut']) ?></td>
                                    <td class="nowrap"><?= e(date_fr($f['date_debut_tournage'], true, true)) ?></td>
                                    <td class="nowrap"><?= e(date_fr($f['date_sortie'], true, true)) ?></td>
                                    <td><?= (int) $f['nb_acteurs'] ?> acteur(s)</td>
                                    <td class="text-end"><strong><?= e(money($f['budget'], true)) ?></strong></td>
                                </tr>
                            <?php endforeach ?>
                            <?php if (!$recentFilms): ?><tr><td colspan="6" class="text-center text-muted">Aucun film pour le moment.</td></tr><?php endif ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Colonne latérale -->
    <div class="col-xl-3">
        <div class="card target-card mb-3">
            <div class="card-body">
                <div class="radial" style="--p:<?= (int) $progress ?>"><span><?= (int) $progress ?>%</span></div>
                <div>
                    <h4><?= e($greeting) ?>, <?= e(explode(' ', $user['name'])[0]) ?> !</h4>
                    <p><?= (int) $kpis['scenes'] - (int) $kpis['scenes_a_tourner'] ?> scènes tournées sur <?= (int) $kpis['scenes'] ?>. <?= (int) $kpis['scenes_a_tourner'] ?> restent à tourner.</p>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title">Finances</h2></div>
            <div class="card-body">
                <div class="d-flex align-center gap-2 mb-3">
                    <span class="avatar avatar-icon"><?= icon('wallet') ?></span>
                    <div><div class="text-muted fs-12">Budget total engagé</div><div class="fw-bold fs-15"><?= e(money($kpis['budget_total'], true)) ?></div></div>
                </div>
                <div class="d-flex align-center gap-2">
                    <span class="avatar avatar-icon success"><?= icon('trending-up') ?></span>
                    <div><div class="text-muted fs-12">Masse salariale (contrats actifs)</div><div class="fw-bold fs-15"><?= e(money($masse, true)) ?></div></div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title">Prochains tournages</h2></div>
            <?php if ($upcomingScenes): ?>
                <ul class="list">
                    <?php foreach ($upcomingScenes as $s): ?>
                        <li class="list-item">
                            <span class="avatar avatar-sm avatar-icon warning"><?= icon('video') ?></span>
                            <div style="min-width:0">
                                <strong class="truncate" style="display:block;font-size:.78rem"><?= e($s['film_titre']) ?></strong>
                                <span class="text-muted fs-11">Sc. <?= (int) $s['numero'] ?> · <?= e($s['nom_lieu']) ?></span>
                            </div>
                            <span class="meta nowrap"><?= e(date_fr($s['date_tournage'], false, true)) ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php else: ?>
                <div class="card-body text-muted fs-12">Aucun tournage planifié.</div>
            <?php endif ?>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title">Acteurs les plus castés</h2></div>
            <ul class="list">
                <?php foreach ($topActeurs as $a): ?>
                    <li class="list-item">
                        <?= $this->insert('admin/partials/avatar', ['person' => $a, 'class' => 'avatar-sm avatar-rounded']) ?>
                        <div style="min-width:0"><strong style="font-size:.78rem"><?= e($a['prenoms'] . ' ' . $a['nom']) ?></strong><div class="text-muted fs-11"><?= e($a['nationalite'] ?? '') ?></div></div>
                        <span class="meta"><span class="badge badge-secondary"><?= (int) $a['nb_films'] ?> films</span></span>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>

        <?php if ($activity): ?>
            <div class="card">
                <div class="card-header"><h2 class="card-title">Activité</h2><a href="<?= e(url('/admin/logs')) ?>" class="fs-12">Tout voir</a></div>
                <div class="card-body" style="padding-left:0;padding-right:0">
                    <ul class="timeline">
                        <?php foreach ($activity as $log): $a = \App\Models\ActivityLog::ACTIONS[$log['action']] ?? ['color' => 'primary', 'icon' => 'info']; ?>
                            <li>
                                <span class="avatar avatar-icon <?= e($a['color']) ?>"><?= icon($a['icon']) ?></span>
                                <div style="min-width:0"><p><?= e($log['description']) ?></p><small><?= e($log['user_name'] ?? 'Système') ?> · <?= e(time_ago($log['created_at'])) ?></small></div>
                            </li>
                        <?php endforeach ?>
                    </ul>
                </div>
            </div>
        <?php endif ?>
    </div>
</div>

<?php $this->start('scripts') ?>
<script type="application/json" id="dashboard-data"><?= json_encode($charts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js" integrity="sha384-KNaFJ+EK516RuHsoycvreec5pD7BkTKJEkjMrVSQWu9KGTl7En4dhIDv7t1DFJ+g" crossorigin="anonymous" defer></script>
<?php $this->stop() ?>
