<?php
/**
 * Contrat imprimable (format A4). Ouvert dans un nouvel onglet ; « Imprimer » permet aussi l'enregistrement en PDF.
 * @var array $c contrat @var array $party signataire @var array $film @var ?array $role @var bool $autoprint
 */
use App\Support\Lists;

$app = (string) config('app.name');
$isActor = !empty($c['acteur_id']);
$type = Lists::label(Lists::CONTRAT_TYPES, $c['type_contrat']);
$quality = $isActor
    ? 'artiste-interprète' . ($role ? ' dans le rôle de « ' . $role['nom_personnage'] . ' » (' . mb_strtolower(Lists::label(Lists::TYPE_ROLES, $role['type_role'])) . ')' : '')
    : 'technicien' . (!empty($party['specialite']) ? ' (' . $party['specialite'] . ')' : '') . (!empty($party['nom_equipe']) ? ', au sein de l\'équipe « ' . $party['nom_equipe'] . ' »' : '');
$fullName = trim(($party['prenoms'] ?? '') . ' ' . mb_strtoupper((string) ($party['nom'] ?? '')));
$article = 0;
$art = static function () use (&$article): string { return 'Article ' . (++$article); };
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Contrat <?= e($c['reference']) ?> — <?= e($fullName) ?></title>
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap">
    <style>
        @page { size: A4; margin: 16mm 16mm 18mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9ecf2; color: #101522; font: 10.5pt/1.6 'Poppins', system-ui, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .toolbar { position: sticky; top: 0; z-index: 5; display: flex; justify-content: center; gap: 10px; padding: 12px; background: #0f1424; }
        .toolbar button, .toolbar a { display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; border: 0; background: #3461e8; color: #fff; font: 500 13px 'Poppins', sans-serif; text-decoration: none; cursor: pointer; }
        .toolbar a { background: transparent; box-shadow: inset 0 0 0 1px rgba(255,255,255,.3); }
        .sheet { width: 210mm; min-height: 297mm; margin: 24px auto; padding: 18mm 18mm 20mm; background: #fff; box-shadow: 0 20px 60px -20px rgba(16,28,52,.35); }
        header { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; padding-bottom: 14px; border-bottom: 3px solid #101522; }
        .brand { display: flex; align-items: center; gap: 10px; }
        .brand svg { width: 42px; height: 42px; }
        .brand strong { display: block; font-size: 15pt; letter-spacing: -.02em; }
        .brand small { color: #5b6475; font-size: 8.5pt; }
        .ref { text-align: right; font-size: 9pt; color: #5b6475; }
        .ref b { display: block; color: #101522; font-size: 12pt; }
        .status { display: inline-block; margin-top: 4px; padding: 2px 8px; background: #eef2ff; color: #3461e8; font-weight: 600; font-size: 8pt; text-transform: uppercase; letter-spacing: .06em; }
        h1 { margin: 22px 0 4px; font-size: 16pt; text-align: center; letter-spacing: -.01em; }
        .subtitle { margin: 0 0 20px; text-align: center; color: #5b6475; font-size: 9.5pt; }
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px; }
        .party { padding: 12px 14px; border: 1px solid #dfe3ec; }
        .party .label { font-size: 7.5pt; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; color: #e5484d; }
        .party strong { display: block; margin: 4px 0 2px; font-size: 11pt; }
        .party p { margin: 0; font-size: 9pt; color: #3b4456; }
        .between { margin: 0 0 14px; font-size: 9.5pt; color: #3b4456; }
        h2 { margin: 16px 0 6px; font-size: 10.5pt; text-transform: uppercase; letter-spacing: .06em; }
        h2 span { color: #3461e8; }
        p { margin: 0 0 6px; text-align: justify; }
        .money { display: flex; justify-content: space-between; align-items: center; margin: 8px 0; padding: 10px 14px; background: #f4f6fb; border-left: 3px solid #3461e8; }
        .money b { font-size: 13pt; }
        table.facts { width: 100%; border-collapse: collapse; margin: 6px 0 4px; font-size: 9.5pt; }
        table.facts td { padding: 6px 8px; border: 1px solid #dfe3ec; }
        table.facts td:first-child { width: 38%; background: #f8f9fc; color: #5b6475; }
        .notes { padding: 10px 14px; border: 1px dashed #c8cfdc; font-size: 9.5pt; white-space: pre-line; }
        .sign { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 26px; page-break-inside: avoid; }
        .sign div { padding-top: 8px; border-top: 1px solid #101522; font-size: 9pt; }
        .sign .box { height: 70px; }
        .place { margin-top: 24px; font-size: 9.5pt; }
        footer { margin-top: 24px; padding-top: 8px; border-top: 1px solid #dfe3ec; display: flex; justify-content: space-between; font-size: 7.5pt; color: #8692a6; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <button type="button" data-print>🖨 Imprimer / Enregistrer en PDF</button>
    <a href="<?= e(url('/admin/contrats/' . $c['id'])) ?>">← Retour au contrat</a>
</div>

<article class="sheet">
    <header>
        <div class="brand"><?= logo_mark() ?><div><strong><?= e($app) ?></strong><small>Société de production cinématographique</small></div></div>
        <div class="ref">Référence<b><?= e($c['reference']) ?></b>Établi le <?= e(date_fr(date('Y-m-d'))) ?><br><span class="status"><?= e(Lists::label(Lists::CONTRAT_STATUTS, $c['statut'])) ?></span></div>
    </header>

    <h1>Contrat d'engagement — <?= e($type) ?></h1>
    <p class="subtitle">Production : « <?= e($film['titre']) ?> »<?= $film['genre'] ? ' · ' . e($film['genre']) : '' ?></p>

    <p class="between">Entre les soussignés :</p>
    <div class="parties">
        <div class="party">
            <span class="label">Le producteur</span>
            <strong><?= e($app) ?></strong>
            <p>Société de production, ci-après dénommée « le Producteur », représentée par son responsable de production dûment habilité.</p>
        </div>
        <div class="party">
            <span class="label"><?= $isActor ? "L'artiste" : 'Le technicien' ?></span>
            <strong><?= e($fullName) ?></strong>
            <p>
                <?php if (!empty($party['nationalite'])): ?>Nationalité : <?= e($party['nationalite']) ?><br><?php endif ?>
                <?php if (!empty($party['date_naissance'])): ?>Né(e) le <?= e(date_fr($party['date_naissance'])) ?><br><?php endif ?>
                <?php if (!empty($party['telephone'])): ?>Tél. : <?= e($party['telephone']) ?><br><?php endif ?>
                <?php if (!empty($party['email'])): ?>E-mail : <?= e($party['email']) ?><br><?php endif ?>
                ci-après dénommé(e) « <?= $isActor ? "l'Artiste" : 'le Technicien' ?> ».
            </p>
        </div>
    </div>
    <p class="between">Il a été convenu et arrêté ce qui suit :</p>

    <h2><span><?= $art() ?></span> — Objet</h2>
    <p>Le présent contrat a pour objet l'engagement de <?= e($fullName) ?> en qualité de <?= e($quality) ?>, pour les besoins de la production du film « <?= e($film['titre']) ?> »<?= $film['duree'] ? ', d\'une durée prévue de ' . e(duration((int) $film['duree'])) : '' ?>.</p>

    <h2><span><?= $art() ?></span> — Nature et durée de l'engagement</h2>
    <table class="facts">
        <tr><td>Type de contrat</td><td><?= e($type) ?></td></tr>
        <tr><td>Date de début</td><td><?= e(date_fr($c['date_debut'])) ?></td></tr>
        <tr><td>Date de fin</td><td><?= $c['date_fin'] ? e(date_fr($c['date_fin'])) : 'Jusqu\'à la fin des prestations prévues' ?></td></tr>
        <tr><td>Durée</td><td><?= $c['duree_jours'] ? (int) $c['duree_jours'] . ' jours' : 'Indéterminée' ?></td></tr>
    </table>
    <p>Les dates de tournage pourront être ajustées d'un commun accord en fonction du plan de travail de la production.</p>

    <h2><span><?= $art() ?></span> — Rémunération</h2>
    <div class="money"><span>Rémunération brute totale</span><b><?= e(money($c['remuneration'])) ?></b></div>
    <p>Cette rémunération est versée selon les modalités en vigueur au sein de la production, après service fait et sur présentation des justificatifs requis. Les frais de déplacement et de séjour liés au tournage sont pris en charge par le Producteur.</p>

    <h2><span><?= $art() ?></span> — Obligations des parties</h2>
    <p><?= $isActor ? "L'Artiste" : 'Le Technicien' ?> s'engage à se tenir à la disposition de la production aux dates convenues, à respecter le plan de travail, les consignes de sécurité et la confidentialité du projet. Le Producteur s'engage à fournir des conditions de travail conformes à la réglementation et à assurer le personnel engagé pendant la durée du tournage.</p>

    <?php if ($isActor): ?>
        <h2><span><?= $art() ?></span> — Droits à l'image et exploitation</h2>
        <p>L'Artiste autorise le Producteur à fixer, reproduire et exploiter son image et sa voix dans le cadre du film et de sa promotion (bandes-annonces, affiches, extraits), sur tous supports, pour la durée d'exploitation de l'œuvre.</p>
    <?php else: ?>
        <h2><span><?= $art() ?></span> — Confidentialité</h2>
        <p>Le Technicien s'interdit de divulguer toute information relative au scénario, aux décors, au matériel et à l'organisation de la production, pendant et après la durée du présent contrat.</p>
    <?php endif ?>

    <h2><span><?= $art() ?></span> — Résiliation</h2>
    <p>En cas de manquement grave de l'une des parties à ses obligations, le contrat pourra être résilié de plein droit après mise en demeure restée sans effet pendant huit jours. Les cas de force majeure suspendent l'exécution du contrat.</p>

    <?php if (!empty($c['notes'])): ?>
        <h2><span><?= $art() ?></span> — Clauses particulières</h2>
        <div class="notes"><?= e($c['notes']) ?></div>
    <?php endif ?>

    <p class="place">Fait en deux exemplaires originaux, à ______________________, le ______________________.</p>
    <div class="sign">
        <div><strong>Pour le Producteur</strong><br>Nom, qualité, signature et cachet<div class="box"></div></div>
        <div><strong><?= $isActor ? "L'Artiste" : 'Le Technicien' ?></strong> — <?= e($fullName) ?><br>Précédé de la mention « Lu et approuvé »<div class="box"></div></div>
    </div>

    <footer><span><?= e($app) ?> · Contrat <?= e($c['reference']) ?></span><span>Document généré le <?= e(date_fr(date('Y-m-d'))) ?></span></footer>
</article>

<script nonce="<?= e(nonce()) ?>">
    document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));
    <?php if ($autoprint): ?>window.addEventListener('load', () => setTimeout(() => window.print(), 400));<?php endif ?>
</script>
</body>
</html>
