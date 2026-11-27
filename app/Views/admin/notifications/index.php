<?php
/** @var \App\Core\View $this @var \App\Core\Paginator $items */
$this->extend('admin/layout');
$link = static fn (array $over) => url('/admin/notifications') . '?' . http_build_query(array_filter(array_merge(['filtre' => $filter !== 'toutes' ? $filter : '', 'type' => $type], $over)));
?>
<?php $this->start('title') ?>Notifications<?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li>Compte</li><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <form method="post" action="<?= e(url('/admin/notifications/read-all')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-primary"<?= $unread ? '' : ' disabled' ?>><?= icon('check') ?> Tout marquer comme lu</button>
    </form>
    <form method="post" action="<?= e(url('/admin/notifications/clear')) ?>" data-confirm="Supprimer définitivement toutes les notifications déjà lues ?">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-light"><?= icon('trash') ?> Supprimer les lues</button>
    </form>
<?php $this->stop() ?>

<div class="row">
    <div class="col-lg-3">
        <div class="card">
            <div class="card-body" style="padding:.6rem">
                <a class="notif-filter <?= $filter !== 'non-lues' && $type === '' ? 'active' : '' ?>" href="<?= e(url('/admin/notifications')) ?>"><?= icon('bell') ?> Toutes</a>
                <a class="notif-filter <?= $filter === 'non-lues' ? 'active' : '' ?>" href="<?= e($link(['filtre' => 'non-lues', 'type' => ''])) ?>"><?= icon('info') ?> Non lues <?php if ($unread): ?><span class="badge badge-danger badge-pill ms-auto"><?= $unread ?></span><?php endif ?></a>
                <div class="menu-category" style="color:var(--muted);padding:1rem .75rem .4rem">Catégories</div>
                <?php foreach ($types as $key => $t): ?>
                    <a class="notif-filter <?= $type === $key ? 'active' : '' ?>" href="<?= e($link(['type' => $key])) ?>"><span class="avatar avatar-xs avatar-rounded avatar-icon <?= e($t['color']) ?>"><?= icon($t['icon']) ?></span> <?= e($t['label']) ?></a>
                <?php endforeach ?>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title"><?= $filter === 'non-lues' ? 'Notifications non lues' : 'Toutes les notifications' ?><?= $type !== '' ? ' · ' . e($types[$type]['label']) : '' ?></h2>
                <span class="text-muted fs-12"><?= number($items->total) ?> notification(s)</span>
            </div>
            <?php if ($items->isEmpty()): ?>
                <?= $this->insert('admin/partials/empty', ['icon' => 'bell', 'title' => 'Rien à signaler', 'text' => $filter === 'non-lues' ? 'Vous avez tout lu. Les nouvelles notifications apparaîtront ici.' : 'Vous n\'avez reçu aucune notification pour le moment.', 'action' => null]) ?>
            <?php else: ?>
                <div class="notif-page">
                    <?php $day = null; foreach ($items->items as $n):
                        $d = date('Y-m-d', strtotime($n['created_at']));
                        $label = $d === date('Y-m-d') ? "Aujourd'hui" : ($d === date('Y-m-d', strtotime('-1 day')) ? 'Hier' : date_fr($d));
                        if ($label !== $day): $day = $label; ?>
                            <div class="notif-day"><?= e($label) ?></div>
                        <?php endif ?>
                        <a class="notif-row<?= $n['read_at'] ? '' : ' unread' ?>" href="<?= e(url('/admin/notifications/' . $n['id'])) ?>">
                            <span class="avatar avatar-rounded avatar-icon <?= e($n['color']) ?>"><?= icon($n['icon']) ?></span>
                            <span class="notif-text">
                                <strong><?= e($n['title']) ?></strong>
                                <?php if ($n['body']): ?><span><?= e($n['body']) ?></span><?php endif ?>
                            </span>
                            <span class="notif-meta">
                                <small><?= e(date('H:i', strtotime($n['created_at']))) ?></small>
                                <small><?= e($types[$n['type']]['label'] ?? '') ?></small>
                            </span>
                        </a>
                    <?php endforeach ?>
                </div>
                <?= $this->insert('admin/partials/table-foot', ['items' => $items]) ?>
            <?php endif ?>
        </div>
    </div>
</div>
