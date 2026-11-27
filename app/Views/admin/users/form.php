<?php
/** @var \App\Core\View $this @var ?array $item */
use App\Support\Form;

$this->extend('admin/layout');
$editing = $item !== null;
$selectedRoles = array_map('intval', (array) old('role_ids', $selectedRoles ?? []));
?>
<?php $this->start('title') ?><?= $editing ? "Modifier l'utilisateur" : 'Nouvel utilisateur' ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><li><a href="<?= e(url('/admin/users')) ?>">Utilisateurs</a></li><?php $this->stop() ?>
<?php $this->start('actions') ?><a href="<?= e(url('/admin/users')) ?>" class="btn btn-light"><?= icon('arrow-left') ?> Retour</a><?php $this->stop() ?>

<form method="post" action="<?= e(url($editing ? '/admin/users/' . $item['id'] : '/admin/users')) ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <?php if ($editing): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Compte</h2></div>
                <div class="card-body form-grid">
                    <?= Form::input('name', 'Nom complet', $item['name'] ?? null, 'text', ['required' => true]) ?>
                    <?= Form::input('email', 'Adresse e-mail', $item['email'] ?? null, 'email', ['required' => true]) ?>
                    <?= Form::input('phone', 'Téléphone', $item['phone'] ?? null, 'tel') ?>
                    <?= Form::file('avatar', 'Photo de profil', $item['avatar'] ?? null) ?>
                    <div class="form-section"><?= $editing ? 'Changer le mot de passe (optionnel)' : 'Mot de passe' ?></div>
                    <?= Form::input('password', 'Mot de passe', null, 'password', ['required' => !$editing, 'help' => '8 caractères min., majuscule, minuscule et chiffre.', 'attrs' => ['autocomplete' => 'new-password']]) ?>
                    <?= Form::input('password_confirmation', 'Confirmation', null, 'password', ['required' => !$editing, 'attrs' => ['autocomplete' => 'new-password']]) ?>
                    <div class="full"><?= Form::toggle('is_active', 'Compte actif', (bool) ($item['is_active'] ?? true), "Un compte désactivé ne peut plus se connecter.") ?></div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Rôles attribués</h2></div>
                <div class="card-body">
                    <?php if (error('role_ids')): ?><div class="alert alert-danger"><?= icon('alert-triangle') ?><?= e(error('role_ids')) ?></div><?php endif ?>
                    <div style="display:grid;gap:.6rem">
                        <?php foreach ($roles as $r): ?>
                            <label class="check check-card" style="align-items:flex-start">
                                <input type="checkbox" name="role_ids[]" value="<?= (int) $r['id'] ?>" <?= in_array((int) $r['id'], $selectedRoles, true) ? 'checked' : '' ?> style="margin-top:.15rem">
                                <span><span class="badge badge-<?= e($r['color']) ?>"><?= e($r['name']) ?></span>
                                    <span class="text-muted fs-12" style="display:block;margin-top:.3rem"><?= e($r['description'] ?? '') ?></span></span>
                            </label>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
            <?php if ($editing): ?>
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Sécurité</h2></div>
                    <div class="card-body">
                        <dl class="kv mb-2">
                            <dt>Double authentification</dt><dd><?= (int) $item['two_factor_enabled'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Inactive</span>' ?></dd>
                            <dt>Dernière connexion</dt><dd><?= e(datetime_fr($item['last_login_at'])) ?></dd>
                            <dt>Créé le</dt><dd><?= e(date_fr($item['created_at'])) ?></dd>
                        </dl>
                    </div>
                </div>
            <?php endif ?>
        </div>
    </div>
    <div class="card mt-3">
        <div class="form-actions" style="border-top:0">
            <a href="<?= e(url('/admin/users')) ?>" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= $editing ? 'Enregistrer' : "Créer l'utilisateur" ?></button>
        </div>
    </div>
</form>

<?php if ($editing && (int) $item['two_factor_enabled']): ?>
    <form method="post" action="<?= e(url('/admin/users/' . $item['id'] . '/2fa/reset')) ?>" class="mt-3" data-confirm="Réinitialiser la double authentification de <?= e($item['name']) ?> ? L'utilisateur devra la reconfigurer.">
        <?= csrf_field() ?>
        <button class="btn btn-warning-light" type="submit"><?= icon('refresh') ?> Réinitialiser la 2FA de cet utilisateur</button>
    </form>
<?php endif ?>
