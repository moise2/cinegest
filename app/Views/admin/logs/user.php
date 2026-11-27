<?php
/**
 * Historique d'un utilisateur (super administrateur uniquement).
 * @var \App\Core\View $this @var array $account @var array $roles @var \App\Core\Paginator $items
 * @var array $actions @var array $byAction @var int $total @var array $span @var array $periods
 * @var string $action @var string $period @var string $q
 */
$this->extend('admin/layout');
$a = $account;
?>
<?php $this->start('title') ?>Historique — <?= e($a['name']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/users')) ?>">Utilisateurs</a></li><li><a href="<?= e(url('/admin/logs')) ?>">Journal d'activité</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <a href="<?= e(url('/admin/users/' . $a['id'] . '/edit')) ?>" class="btn btn-light"><?= icon('edit') ?> Fiche utilisateur</a>
<?php $this->stop() ?>

<div class="row">
    <!-- Synthèse -->
    <div class="col-xl-4">
        <div class="card hist-user">
            <div class="card-body">
                <div class="d-flex align-center gap-2">
                    <?= $this->insert('admin/partials/avatar', ['person' => $a, 'class' => 'avatar-lg avatar-rounded']) ?>
                    <div style="min-width:0">
                        <strong class="fs-15"><?= e($a['name']) ?></strong>
                        <div class="text-muted fs-12"><?= e($a['email']) ?></div>
                        <div class="mt-1"><?php foreach ($roles as $r): ?><span class="badge badge-<?= e($r['color']) ?>"><?= e($r['name']) ?></span> <?php endforeach ?></div>
                    </div>
                </div>
                <ul class="hist-facts">
                    <li><span>Statut</span><b><?= (int) $a['is_active'] ? 'Actif' : 'Désactivé' ?></b></li>
                    <li><span>Double authentification</span><b><?= (int) $a['two_factor_enabled'] ? 'Activée' : 'Inactive' ?></b></li>
                    <li><span>Dernière connexion</span><b><?= $a['last_login_at'] ? e(date_fr($a['last_login_at'], true, true)) : 'Jamais' ?></b></li>
                    <li><span>Dernière adresse IP</span><b><code><?= e($a['last_login_ip'] ?? '—') ?></code></b></li>
                    <li><span>Première activité</span><b><?= !empty($span['first_at']) ? e(date_fr($span['first_at'], true)) : '—' ?></b></li>
                    <li><span>Dernière activité</span><b><?= !empty($span['last_at']) ? e(time_ago($span['last_at'])) : '—' ?></b></li>
                    <li><span>Adresses IP utilisées</span><b><?= (int) ($span['ips'] ?? 0) ?></b></li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Répartition des actions <span class="badge badge-primary badge-pill"><?= number($total) ?></span></h2></div>
            <div class="card-body">
                <?php foreach ($actions as $key => $meta): $n = $byAction[$key] ?? 0; $pct = $total ? round($n / $total * 100) : 0; ?>
                    <a class="hist-bar<?= $action === $key ? ' is-active' : '' ?>" href="<?= e(url('/admin/users/' . $a['id'] . '/historique?' . http_build_query(array_filter(['action' => $key, 'periode' => $period])))) ?>">
                        <span class="hist-bar-label"><span class="badge badge-<?= e($meta['color']) ?>"><?= icon($meta['icon']) ?></span><?= e($meta['label']) ?></span>
                        <span class="hist-bar-n"><?= number($n) ?></span>
                        <span class="hist-bar-track"><span style="width:<?= $pct ?>%" class="bg-<?= e($meta['color']) ?>"></span></span>
                    </a>
                <?php endforeach ?>
            </div>
        </div>
    </div>

    <!-- Chronologie -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Historique des actions <span class="badge badge-primary badge-pill"><?= number($items->total) ?></span></h2></div>
            <form method="get" class="table-toolbar" role="search">
                <div class="search"><?= icon('search') ?><input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Rechercher dans les actions, une IP…" aria-label="Rechercher"></div>
                <select name="action" class="form-select" data-autosubmit aria-label="Action">
                    <option value="">Toutes les actions</option>
                    <?php foreach ($actions as $key => $meta): ?><option value="<?= e($key) ?>" <?= $action === $key ? 'selected' : '' ?>><?= e($meta['label']) ?></option><?php endforeach ?>
                </select>
                <select name="periode" class="form-select" data-autosubmit aria-label="Période">
                    <option value="">Toute la période</option>
                    <?php foreach ($periods as $key => $label): ?><option value="<?= e($key) ?>" <?= $period === (string) $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?>
                </select>
                <button type="submit" class="btn btn-primary-light"><?= icon('filter') ?> Filtrer</button>
                <?php if ($q !== '' || $action !== '' || $period !== ''): ?><a href="<?= e(url('/admin/users/' . $a['id'] . '/historique')) ?>" class="btn btn-light"><?= icon('x') ?> Effacer</a><?php endif ?>
            </form>

            <?php if ($items->isEmpty()): ?>
                <?= $this->insert('admin/partials/empty', ['icon' => 'activity', 'title' => 'Aucune action', 'text' => 'Aucune action enregistrée pour ces critères.', 'action' => null]) ?>
            <?php else: ?>
                <ol class="hist-timeline">
                    <?php $day = null; foreach ($items->items as $log): $m = $actions[$log['action']] ?? ['label' => $log['action'], 'color' => 'secondary', 'icon' => 'info']; $d = substr($log['created_at'], 0, 10); ?>
                        <?php if ($d !== $day): $day = $d; ?><li class="hist-day"><?= e(date_fr($d)) ?></li><?php endif ?>
                        <li class="hist-item">
                            <span class="hist-dot bg-<?= e($m['color']) ?>"><?= icon($m['icon']) ?></span>
                            <div class="hist-body">
                                <div class="hist-line"><span class="badge badge-<?= e($m['color']) ?>"><?= e($m['label']) ?></span><span class="hist-time"><?= e(date('H:i:s', strtotime($log['created_at']))) ?></span></div>
                                <p><?= e($log['description']) ?></p>
                                <div class="hist-meta">
                                    <?php if ($log['ip']): ?><span><?= icon('globe') ?> <?= e($log['ip']) ?></span><?php endif ?>
                                    <?php if (!empty($log['user_agent'])): ?><span title="<?= e($log['user_agent']) ?>"><?= icon('smartphone') ?> <?= e(str_limit((string) $log['user_agent'], 60)) ?></span><?php endif ?>
                                    <?php if ($log['subject_type']): ?><span><?= icon('layers') ?> <?= e($log['subject_type']) ?><?= $log['subject_id'] ? ' #' . (int) $log['subject_id'] : '' ?></span><?php endif ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ol>
                <?= $this->insert('admin/partials/table-foot', ['items' => $items]) ?>
            <?php endif ?>
        </div>
    </div>
</div>
