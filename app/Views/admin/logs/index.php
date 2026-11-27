<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $items */
$this->extend('admin/layout');
?>
<?php $this->start('title') ?>Journal d'activité<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Administration</li><?php $this->stop() ?>

<div class="card">
    <div class="card-header"><h2 class="card-title">Traçabilité des actions <span class="badge badge-primary badge-pill"><?= number($items->total) ?></span></h2></div>
    <?= $this->insert('admin/partials/toolbar', [
        'placeholder' => 'Description, utilisateur, IP…',
        'selects' => [
            'action' => ['Toutes les actions', array_map(fn ($a) => $a['label'], $actions)],
            'user'   => ['Tous les utilisateurs', $users],
        ],
    ]) ?>
    <?php if ($items->isEmpty()): ?>
        <?= $this->insert('admin/partials/empty', ['icon' => 'activity', 'title' => 'Journal vide', 'text' => 'Aucune action enregistrée pour ces critères.', 'action' => null]) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Date</th><th>Action</th><th>Description</th><th>Utilisateur</th><th>Adresse IP</th></tr></thead>
                <tbody>
                <?php foreach ($items->items as $log): $a = $actions[$log['action']] ?? ['label' => $log['action'], 'color' => 'secondary', 'icon' => 'info']; ?>
                    <tr>
                        <td class="nowrap"><strong><?= e(date_fr($log['created_at'], true, true)) ?></strong><div class="text-muted fs-11"><?= e(date('H:i:s', strtotime($log['created_at']))) ?></div></td>
                        <td><span class="badge badge-<?= e($a['color']) ?>"><?= icon($a['icon']) ?> <?= e($a['label']) ?></span></td>
                        <td style="min-width:240px"><?= e($log['description']) ?></td>
                        <td>
                            <?php if ($log['user_name']): ?>
                                <a class="user-cell" href="<?= e(url('/admin/users/' . $log['user_id'] . '/historique')) ?>" title="Voir l'historique de <?= e($log['user_name']) ?>"><?= $this->insert('admin/partials/avatar', ['person' => ['name' => $log['user_name'], 'avatar' => $log['user_avatar']], 'class' => 'avatar-xs avatar-rounded']) ?><span style="font-size:.78rem;color:var(--primary)"><?= e($log['user_name']) ?></span></a>
                            <?php else: ?><span class="text-muted">Anonyme</span><?php endif ?>
                        </td>
                        <td class="nowrap"><code class="fs-12"><?= e($log['ip'] ?? '—') ?></code></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= $this->insert('admin/partials/table-foot', ['items' => $items]) ?>
    <?php endif ?>
</div>
