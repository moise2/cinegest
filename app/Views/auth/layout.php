<?php
/** @var \App\Core\View $this */
$appName = (string) config('app.name');
$mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

// Feuille de service : prochaine scène de chaque film, et photo du premier décor
$planning = [];
$photo = null;
$credit = '';
try {
    $planning = \App\Core\Database::select(
        "SELECT f.titre, s.numero, s.intitule, s.date_tournage, l.id AS lieu_id, l.nom_lieu, l.ville
           FROM scenes s
           JOIN films f ON f.id = s.film_id
           JOIN lieux_tournage l ON l.id = s.lieu_tournage_id
          WHERE s.statut = 'a_tourner' AND s.date_tournage >= CURDATE()
            AND s.date_tournage = (SELECT MIN(s2.date_tournage) FROM scenes s2
                                    WHERE s2.film_id = s.film_id AND s2.statut = 'a_tourner' AND s2.date_tournage >= CURDATE())
          GROUP BY f.id
          ORDER BY s.date_tournage
          LIMIT 4"
    );
    $lieux = \App\Core\Database::select('SELECT * FROM lieux_tournage ORDER BY id');
    if ($planning) {
        usort($lieux, static fn ($a, $b) => ((int) $b['id'] === (int) $planning[0]['lieu_id']) <=> ((int) $a['id'] === (int) $planning[0]['lieu_id']));
    }
    foreach ($lieux as $lieu) {
        $src = !empty($lieu['image']) ? url($lieu['image']) : \App\Support\PlaceImage::cached($lieu);
        if ($src) {
            $photo = $src;
            $credit = $lieu['nom_lieu'] . ', ' . $lieu['ville'];
            break;
        }
    }
} catch (\Throwable) {
    $planning = [];
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0f1424">
    <title><?= trim($this->section('title', 'Connexion')) ?> — <?= e($appName) ?></title>
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="pro-body">
<div class="lg">
    <aside class="lg-side">
        <?php if ($photo): ?><img class="lg-photo" src="<?= e($photo) ?>" alt="" referrerpolicy="no-referrer"><?php endif ?>
        <div class="lg-side-in">
            <a href="<?= e(url('/')) ?>" class="brand lg-brand"><span class="brand-mark"><?= logo_mark() ?></span><span class="notranslate" translate="no">Cinégest<i>.</i></span></a>

            <?php if ($planning): ?>
                <section class="lg-sheet" aria-label="Prochains tournages">
                    <header>
                        <h2>Prochains tournages</h2>
                        <span>Feuille de service · <?= e(date('d') . ' ' . $mois[(int) date('n') - 1] . ' ' . date('Y')) ?></span>
                    </header>
                    <ol>
                        <?php foreach ($planning as $p): $t = strtotime((string) $p['date_tournage']); ?>
                            <li>
                                <time datetime="<?= e($p['date_tournage']) ?>"><b><?= date('d', $t) ?></b><span><?= e($mois[(int) date('n', $t) - 1]) ?></span></time>
                                <div>
                                    <strong><?= e($p['titre']) ?></strong>
                                    <span>Scène <?= (int) $p['numero'] ?> — <?= e($p['intitule']) ?></span>
                                </div>
                                <small><?= e($p['nom_lieu']) ?><br><?= e($p['ville']) ?></small>
                            </li>
                        <?php endforeach ?>
                    </ol>
                </section>
            <?php endif ?>

            <p class="lg-foot">
                <span>© <?= date('Y') ?> <span class="notranslate" translate="no"><?= e($appName) ?></span></span>
                <?php if ($credit !== ''): ?><span>Décor : <?= e($credit) ?></span><?php endif ?>
            </p>
        </div>
    </aside>

    <main class="lg-main">
        <a class="lg-back" href="<?= e(url('/')) ?>"><?= icon('arrow-left') ?> Retour au site</a>
        <div class="lg-form">
            <?php $generic = 'Veuillez corriger les erreurs signalées dans le formulaire.'; ?>
            <?php foreach (array_filter(['success' => flash('success'), 'error' => flash('error'), 'warning' => flash('warning')], static fn ($m) => $m && $m !== $generic) as $type => $message): ?>
                <p class="lg-alert is-<?= $type ?>" role="status"><?= e($message) ?></p>
            <?php endforeach ?>
            <?= $this->section('content') ?>
        </div>
        <p class="lg-legal">Accès réservé. Toute connexion est enregistrée.</p>
    </main>
</div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
