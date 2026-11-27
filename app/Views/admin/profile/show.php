<?php
/** @var \App\Core\View $this @var array $user */
use App\Support\Form;

$this->extend('admin/layout');
$twoFa = (int) $user['two_factor_enabled'] === 1;
?>
<?php $this->start('title') ?>Mon profil<?php $this->stop() ?>

<div class="row">
    <div class="col-lg-4">
        <div class="card">
            <div class="profile-cover"></div>
            <div class="profile-main">
                <?= $this->insert('admin/partials/avatar', ['person' => $user, 'class' => 'avatar-xl avatar-rounded']) ?>
                <h3 class="fs-18 mb-1"><?= e($user['name']) ?></h3>
                <p class="text-muted mb-2"><?= e($user['email']) ?></p>
                <div class="d-flex gap-1 flex-wrap" style="justify-content:center">
                    <?php foreach ($roles as $r): ?><span class="badge badge-<?= e($r['color']) ?>"><?= e($r['name']) ?></span><?php endforeach ?>
                </div>
            </div>
            <div class="card-body" style="border-top:1px solid var(--border-2)">
                <dl class="kv mb-0">
                    <dt><?= icon('shield') ?>2FA</dt><dd><?= $twoFa ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>' ?></dd>
                    <dt><?= icon('log-in') ?>Dernière connexion</dt><dd><?= e(datetime_fr($user['last_login_at'])) ?></dd>
                    <dt><?= icon('globe') ?>Adresse IP</dt><dd><?= e($user['last_login_ip'] ?? '—') ?></dd>
                    <dt><?= icon('calendar') ?>Membre depuis</dt><dd><?= e(date_fr($user['created_at'])) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="tabs" data-tabs role="tablist">
                <button class="tab" type="button" data-tab="infos"><?= icon('user') ?> Informations</button>
                <button class="tab" type="button" data-tab="securite"><?= icon('shield-check') ?> Sécurité &amp; 2FA</button>
                <?php if (\App\Core\Auth::isSuperAdmin()): ?><button class="tab" type="button" data-tab="activite"><?= icon('activity') ?> Mon activité</button><?php endif ?>
            </div>

            <!-- Informations -->
            <div class="tab-pane" data-pane="infos">
                <form method="post" action="<?= e(url('/admin/profil')) ?>" enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>
                    <div class="card-body form-grid">
                        <?= Form::input('name', 'Nom complet', $user['name'], 'text', ['required' => true]) ?>
                        <?= Form::input('email', 'Adresse e-mail', $user['email'], 'email', ['required' => true]) ?>
                        <?= Form::input('phone', 'Téléphone', $user['phone'], 'tel') ?>
                        <?= Form::file('avatar', 'Photo de profil', $user['avatar']) ?>
                    </div>
                    <div class="form-actions"><button class="btn btn-primary" type="submit"><?= icon('check') ?> Enregistrer</button></div>
                </form>
            </div>

            <!-- Sécurité -->
            <div class="tab-pane" data-pane="securite">
                <div class="card-body">
                    <h4 class="fs-15 d-flex align-center gap-2"><?= icon('smartphone') ?> Double authentification (TOTP)</h4>

                    <?php if ($recoveryCodes): ?>
                        <div class="alert alert-warning"><?= icon('alert-triangle') ?><div><strong>Conservez ces codes de secours en lieu sûr.</strong> Ils ne seront plus affichés. Chacun permet une connexion si vous perdez votre téléphone.</div></div>
                        <div class="codes mb-2" id="recovery-codes"><?php foreach ($recoveryCodes as $code): ?><span><?= e($code) ?></span><?php endforeach ?></div>
                        <button type="button" class="btn btn-sm btn-light mb-3" data-copy="<?= e(implode("\n", $recoveryCodes)) ?>"><?= icon('copy') ?> Copier les codes</button>
                    <?php endif ?>

                    <?php if ($twoFa): ?>
                        <div class="alert alert-success"><?= icon('shield-check') ?><div>La double authentification est <strong>active</strong> depuis le <?= e(date_fr($user['two_factor_confirmed_at'])) ?>. Il vous reste <strong><?= (int) $recoveryLeft ?></strong> code(s) de secours.</div></div>
                        <div class="row">
                            <form method="post" action="<?= e(url('/admin/profil/2fa/recovery')) ?>" class="col-md-6">
                                <?= csrf_field() ?>
                                <label class="form-label" for="pwd-rec">Régénérer les codes de secours</label>
                                <div class="d-flex gap-1">
                                    <input id="pwd-rec" type="password" name="password" class="form-control" placeholder="Mot de passe" required autocomplete="current-password">
                                    <button class="btn btn-primary-light" type="submit"><?= icon('refresh') ?></button>
                                </div>
                            </form>
                            <?php if (!config('security.force_2fa')): ?>
                                <form method="post" action="<?= e(url('/admin/profil/2fa/disable')) ?>" class="col-md-6" data-confirm="Désactiver la double authentification ? Votre compte sera moins protégé.">
                                    <?= csrf_field() ?>
                                    <label class="form-label" for="pwd-dis">Désactiver la 2FA</label>
                                    <div class="d-flex gap-1">
                                        <input id="pwd-dis" type="password" name="password" class="form-control" placeholder="Mot de passe" required autocomplete="current-password">
                                        <button class="btn btn-danger-light" type="submit"><?= icon('x') ?></button>
                                    </div>
                                </form>
                            <?php endif ?>
                        </div>
                        <?php if (error('confirm_password')): ?><div class="invalid-feedback"><?= e(error('confirm_password')) ?></div><?php endif ?>

                    <?php elseif ($setupSecret): ?>
                        <div class="row">
                            <div class="col-md-6">
                                <ol class="steps">
                                    <li><span>Installez une application d'authentification : <strong>Google Authenticator</strong>, <strong>Microsoft Authenticator</strong>, <strong>Authy</strong>…</span></li>
                                    <li><span>Scannez le QR code ou saisissez la clé manuellement.</span></li>
                                    <li><span>Entrez le code à 6 chiffres généré pour confirmer.</span></li>
                                </ol>
                                <form method="post" action="<?= e(url('/admin/profil/2fa/confirm')) ?>" class="mt-3">
                                    <?= csrf_field() ?>
                                    <label class="form-label" for="otp">Code de vérification</label>
                                    <div class="d-flex gap-1">
                                        <input id="otp" type="text" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" data-otp class="form-control<?= error('code') ? ' is-invalid' : '' ?>" placeholder="123456" style="letter-spacing:.3em;font-weight:600" required autofocus>
                                        <button class="btn btn-primary" type="submit"><?= icon('check') ?> Activer</button>
                                    </div>
                                    <?php if (error('code')): ?><div class="invalid-feedback"><?= e(error('code')) ?></div><?php endif ?>
                                </form>
                                <form method="post" action="<?= e(url('/admin/profil/2fa/cancel')) ?>" class="mt-2">
                                    <?= csrf_field() ?><button class="btn btn-sm btn-light" type="submit">Annuler</button>
                                </form>
                            </div>
                            <div class="col-md-6 text-center">
                                <div class="qr-box" data-qr="<?= e($otpauth) ?>"><span class="text-muted fs-12">Chargement du QR code…</span></div>
                                <div class="mt-2 text-muted fs-12">Clé de configuration manuelle :</div>
                                <div class="secret mt-1"><?= e(trim(chunk_split($setupSecret, 4, ' '))) ?></div>
                                <button type="button" class="btn btn-sm btn-light mt-2" data-copy="<?= e($setupSecret) ?>"><?= icon('copy') ?> Copier la clé</button>
                            </div>
                        </div>

                    <?php else: ?>
                        <div class="alert alert-warning"><?= icon('alert-triangle') ?><div>Votre compte n'est protégé que par un mot de passe. Activez la double authentification : un code temporaire vous sera demandé à chaque connexion.</div></div>
                        <form method="post" action="<?= e(url('/admin/profil/2fa/enable')) ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-primary" type="submit"><?= icon('shield-check') ?> Configurer la double authentification</button>
                        </form>
                    <?php endif ?>
                </div>

                <div class="card-body" style="border-top:1px solid var(--border-2)">
                    <h4 class="fs-15 d-flex align-center gap-2"><?= icon('lock') ?> Changer le mot de passe</h4>
                    <form method="post" action="<?= e(url('/admin/profil/password')) ?>" class="form-grid" novalidate>
                        <?= csrf_field() ?>
                        <input type="email" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden aria-hidden="true" tabindex="-1">
                        <div class="full"><?= Form::input('current_password', 'Mot de passe actuel', null, 'password', ['required' => true, 'attrs' => ['autocomplete' => 'current-password']]) ?></div>
                        <?= Form::input('password', 'Nouveau mot de passe', null, 'password', ['required' => true, 'help' => '8 caractères min., majuscule, minuscule et chiffre.', 'attrs' => ['autocomplete' => 'new-password']]) ?>
                        <?= Form::input('password_confirmation', 'Confirmation', null, 'password', ['required' => true, 'attrs' => ['autocomplete' => 'new-password']]) ?>
                        <div class="full"><button class="btn btn-primary" type="submit"><?= icon('key') ?> Mettre à jour le mot de passe</button></div>
                    </form>
                </div>
            </div>

            <!-- Activité -->
            <?php if (\App\Core\Auth::isSuperAdmin()): ?>
            <div class="tab-pane" data-pane="activite">
                <div class="card-body" style="padding-left:0;padding-right:0">
                    <?php if ($logs): ?>
                        <ul class="timeline">
                            <?php foreach ($logs as $log): $a = \App\Models\ActivityLog::ACTIONS[$log['action']] ?? ['color' => 'primary', 'icon' => 'info']; ?>
                                <li>
                                    <span class="avatar avatar-icon <?= e($a['color']) ?>"><?= icon($a['icon']) ?></span>
                                    <div><p><?= e($log['description']) ?></p><small><?= e(datetime_fr($log['created_at'])) ?> · IP <?= e($log['ip'] ?? '—') ?></small></div>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted text-center">Aucune activité récente.</p>
                    <?php endif ?>
                </div>
            </div>
            <?php endif ?>
        </div>
    </div>
</div>

<?php if ($setupSecret): ?>
    <?php $this->start('scripts') ?>
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js" integrity="sha384-lQXOAyZwHXE55JFyrOMB7nY2Wv+m5ZWNtJcHrd1rceRQXAYNLak8ukN5TjBTcIwz" crossorigin="anonymous" defer></script>
    <?php $this->stop() ?>
<?php endif ?>
