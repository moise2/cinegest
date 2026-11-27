<?php
/**
 * Section « Comédie & Drame » : texte à gauche, panneau unique à droite,
 * fond de voiles de soie animés et rubans en tube 3D.
 * @var array $rows  [genre => ['films' => [...], 'total' => int]]
 */


/* ---------- Tube 3D : dégradé, reflet et ombre ---------- */
$tube = function (string $id, string $class, string $viewBox, string $d, float $w, array $c) {
    [$light, $mid, $dark] = $c;
    [, , $vw, $vh] = array_map('floatval', explode(' ', $viewBox));
    return '<svg class="gb-tube ' . $class . '" viewBox="' . $viewBox . '" aria-hidden="true">'
        . '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="' . $vw . '" y2="' . $vh . '" gradientUnits="userSpaceOnUse">'
        . '<stop offset="0" stop-color="' . $mid . '"/><stop offset=".45" stop-color="' . $light . '"/><stop offset="1" stop-color="' . $mid . '"/></linearGradient>'
        . '<filter id="' . $id . 'b" x="-10%" y="-10%" width="120%" height="120%"><feGaussianBlur stdDeviation="' . round($w * .12, 2) . '"/></filter></defs>'
        . '<path class="t-shade" pathLength="1" d="' . $d . '" stroke="' . $dark . '" stroke-width="' . $w . '" transform="translate(' . round($w * .14, 2) . ' ' . round($w * .2, 2) . ')"/>'
        . '<path class="t-body" pathLength="1" d="' . $d . '" stroke="url(#' . $id . ')" stroke-width="' . $w . '"/>'
        . '<path class="t-light" pathLength="1" d="' . $d . '" stroke="#fff" stroke-width="' . round($w * .32, 2) . '" filter="url(#' . $id . 'b)" transform="translate(' . -round($w * .16, 2) . ' ' . -round($w * .22, 2) . ')"/>'
        . '</svg>';
};
// Bord supérieur « pinceau » : poils irréguliers générés de façon déterministe
mt_srand(7);
$brushEdge = 'M0 150';
for ($x = 0; $x <= 800; $x += 6) {
    $base = 150 - 60 * sin($x / 800 * M_PI) + 20 * sin($x / 90);
    $spike = mt_rand(0, 100) < 30 ? mt_rand(18, 70) : mt_rand(0, 14);
    $brushEdge .= ' L' . $x . ' ' . round($base - $spike, 1);
}
$brushEdge .= ' L800 520 L0 520 Z';
mt_srand();

$warm = ['#ffb199', '#ff6f61', '#e0393f'];
$cool = ['#a9bfff', '#5b7ff0', '#2f4fc4'];
?>
<section class="genre-board reveal" aria-label="Comédie et drame">
    <canvas class="gb-silk" data-silk aria-hidden="true"></canvas>

    <div class="gb-intro">
        <span class="gb-kicker">Comédie &amp; Drame</span>
        <h2><em>Rire</em> et <em>émotion</em>, nos deux grands genres</h2>
        <p>D'un côté, des comédies qui font sourire toute la famille ; de l'autre, des drames qui touchent au cœur. Retrouvez ici nos dernières productions dans ces deux genres.</p>
        <a class="btn btn-red" href="<?= e(url('/films')) ?>">Voir plus <?= icon('chevron-right') ?></a>
    </div>



    <div class="gb-stage">
        <?= $tube('tubeB', 'gb-tube-b', '0 0 300 200', 'M14 26 C 62 6, 92 58, 72 100 C 56 132, 18 116, 34 92 C 50 70, 98 82, 112 120 C 126 156, 96 172, 90 150 C 84 128, 132 112, 162 134 C 190 154, 178 180, 166 170 C 154 160, 202 138, 240 150 C 268 158, 282 174, 286 190', 17, $warm) ?>

        <!-- Icônes ancrées sur les bords du panneau -->
        <div class="gb-floats" data-floats aria-hidden="true">
            <span class="gb-float f-masks" data-depth="1.2">
                <span class="gb-badge is-red"><?= ph_icon('mask-happy') ?></span>
                <span class="gb-badge is-blue"><?= ph_icon('mask-sad') ?></span>
            </span>
            <span class="gb-float f-ticket" data-depth=".9"><span class="gb-badge is-blue"><?= ph_icon('ticket') ?></span></span>
            <span class="gb-float f-popcorn" data-depth="1.5"><span class="gb-badge is-red"><?= ph_icon('popcorn') ?></span></span>
        </div>

        <svg class="gb-brush" viewBox="0 0 800 520" preserveAspectRatio="none" aria-hidden="true">
            <defs>
                <linearGradient id="gbBrushFill" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#7d9bff"/>
                    <stop offset=".55" stop-color="#3461e8"/>
                    <stop offset="1" stop-color="#2546b8"/>
                </linearGradient>
                <filter id="gbBrushTex" x="-5%" y="-20%" width="110%" height="140%">
                    <feTurbulence type="fractalNoise" baseFrequency="0.11 0.006" numOctaves="2" seed="4" result="n"/>
                    <feDisplacementMap in="SourceGraphic" in2="n" scale="46" xChannelSelector="R" yChannelSelector="G" result="d"/>
                    <feTurbulence type="fractalNoise" baseFrequency="0.004 0.35" numOctaves="1" seed="9" result="s"/>
                    <feColorMatrix in="s" type="matrix" values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0 -1.1 1.45" result="sm"/>
                    <feComposite in="d" in2="sm" operator="in"/>
                </filter>
            </defs>
            <path d="<?= $brushEdge ?>" fill="url(#gbBrushFill)" filter="url(#gbBrushTex)"/>
        </svg>

        <?php
        // Comédies et drames réunis, sans distinction de genre
        $films = [];
        foreach ($rows as $row) {
            $films = array_merge($films, $row['films']);
        }
        $odd = count($films) % 2 === 1;
        ?>
        <div class="gb-panel">
            <div class="gb-tiles">
                <?php foreach ($films as $i => $f): $year = $f['date_sortie'] ? date('Y', strtotime($f['date_sortie'])) : ''; ?>
                    <a class="gb-tile<?= $odd && $i === count($films) - 1 ? ' is-wide' : '' ?>" href="<?= e(url('/films/' . $f['slug'])) ?>">
                        <?= $this->insert('front/partials/art', ['seed' => $f['titre'], 'image' => $f['affiche'], 'kicker' => null, 'title' => null, 'foot' => null, 'class' => '']) ?>
                        <span class="gb-tile-in">
                            <strong><?= e($f['titre']) ?></strong>
                            <?php if ($year): ?><small><?= e($year) ?></small><?php endif ?>
                        </span>
                    </a>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</section>
