<?php
/**
 * « En production » : affiches disposées en éventail sous un grand titre centré.
 * @var array  $films
 * @var string $more
 */
use App\Support\Lists;

$films = array_slice(array_values($films), 0, 7);
$n = count($films);
$mid = ($n - 1) / 2;
// Étiquettes en bulle sur deux affiches (statut réel du film)
$tagged = $n >= 3 ? [1 => 'blue', $n - 2 => 'red'] : [0 => 'blue'];
?>
<section class="prod-fan reveal" aria-labelledby="prod-fan-title">
    <h2 id="prod-fan-title">Des films en train<br>de prendre vie.</h2>

    <div class="fan" style="--n:<?= $n ?>">
        <?php foreach ($films as $i => $f): $d = $i - $mid; $year = $f['date_sortie'] ? date('Y', strtotime($f['date_sortie'])) : ''; ?>
            <a class="fan-card" href="<?= e(url('/films/' . $f['slug'])) ?>" style="--d:<?= $d ?>;--ad:<?= abs($d) ?>;--z:<?= 10 - (int) ceil(abs($d)) ?>" aria-label="<?= e($f['titre']) ?>">
                <?= $this->insert('front/partials/art', ['seed' => $f['titre'], 'image' => $f['affiche'], 'kicker' => $f['genre'], 'title' => $f['titre'], 'foot' => $year, 'class' => '']) ?>
                <?php if (isset($tagged[$i])): ?>
                    <span class="fan-tag is-<?= $tagged[$i] ?>"><?= e(Lists::label(Lists::FILM_STATUTS, $f['statut'])) ?></span>
                <?php endif ?>
            </a>
        <?php endforeach ?>
    </div>

    <p class="fan-lead">Suivez nos productions du premier clap à la sortie en salle : tournages en cours, post-production et prochaines sorties.</p>
    <div class="fan-actions">
        <a class="btn fan-btn-dark" href="<?= e(url($more)) ?>">Voir les tournages</a>
        <a class="fan-btn-ghost" href="<?= e(url('/films?statut=post_production')) ?>">Prochaines sorties</a>
    </div>
</section>
