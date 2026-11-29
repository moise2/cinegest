<?php
/**
 * Aperçu (teaser) d'une production, généré à partir de sa fiche.
 * @var array $film @var array $teaser @var array $rating
 */
$photos = $teaser['photos'] ?: [['src' => null, 'lieu' => '']];
$photo = static fn (int $i) => $photos[$i % count($photos)];
$hue = tone($film['titre']);
$shots = [];
$shots[] = ['kind' => 'open', 'photo' => null];
$shots[] = ['kind' => 'hook', 'photo' => $photo(0)];
if ($teaser['cast']) {
    $shots[] = ['kind' => 'cast', 'photo' => $photo(1)];
}
foreach ($teaser['scenes'] as $k => $sc) {
    $shots[] = ['kind' => 'scene', 'photo' => $photo(2 + $k), 'scene' => $sc];
}
$shots[] = ['kind' => 'title', 'photo' => $photo(0)];
?>
<div class="tz" data-teaser style="--h:<?= $hue ?>" aria-roledescription="aperçu vidéo" aria-label="Aperçu de <?= e($film['titre']) ?>">
    <div class="tz-stage">
        <?php foreach ($shots as $i => $s): ?>
            <div class="tz-shot tz-<?= $s['kind'] ?><?= $i === count($shots) - 1 ? ' is-on' : '' ?>" data-shot>
                <?php if (!empty($s['photo']['src'])): ?>
                    <img class="tz-photo" src="<?= e($s['photo']['src']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer">
                <?php else: ?>
                    <span class="tz-photo tz-tint" aria-hidden="true"></span>
                <?php endif ?>
                <span class="tz-shade" aria-hidden="true"></span>
                <div class="tz-copy">
                    <?php if ($s['kind'] === 'open'): ?>
                        <span class="tz-small">Cinégest présente</span>
                        <span class="tz-line"><?= e($teaser['type']) ?> · <?= e($film['genre']) ?></span>
                    <?php elseif ($s['kind'] === 'hook'): ?>
                        <p class="tz-quote"><?= e($teaser['accroche']) ?></p>
                    <?php elseif ($s['kind'] === 'cast'): ?>
                        <span class="tz-small">Avec</span>
                        <ul class="tz-cast">
                            <?php foreach ($teaser['cast'] as $a): ?>
                                <li><strong><?= e($a['prenoms'] . ' ' . mb_convert_case(mb_strtolower($a['nom']), MB_CASE_TITLE)) ?></strong><span><?= e($a['nom_personnage']) ?></span></li>
                            <?php endforeach ?>
                        </ul>
                    <?php elseif ($s['kind'] === 'scene'): ?>
                        <span class="tz-small"><?= e($teaser['label'] ?? 'Scène') ?> <?= e((string) $s['scene']['numero']) ?></span>
                        <p class="tz-scene"><?= e($s['scene']['intitule']) ?></p>
                        <?php if (!empty($s['scene']['description'])): ?><p class="tz-desc"><?= e(str_limit($s['scene']['description'], 120)) ?></p><?php endif ?>
                    <?php else: ?>
                        <span class="tz-small"><?= e($teaser['type']) ?> · <?= e($film['genre']) ?></span>
                        <span class="tz-title"><?= e($film['titre']) ?></span>
                        <span class="tz-final"><?= e($teaser['final']) ?></span>
                        <?php if (!empty($rating['avg'])): ?><span class="tz-rate"><?= stars((float) $rating['avg']) ?> <?= e(number_format((float) $rating['avg'], 1, ',', ' ')) ?></span><?php endif ?>
                    <?php endif ?>
                </div>
                <?php if (!empty($s['photo']['lieu'])): ?><span class="tz-place"><?= icon('map-pin') ?><?= e($s['photo']['lieu']) ?></span><?php endif ?>
            </div>
        <?php endforeach ?>
        <span class="tz-bar tz-bar-top" aria-hidden="true"></span>
        <span class="tz-bar tz-bar-bottom" aria-hidden="true"></span>
        <button type="button" class="tz-play" data-teaser-start aria-label="Lancer l'aperçu"><?= icon('play-fill') ?><span>Voir l'aperçu</span></button>
    </div>
    <div class="tz-controls">
        <button type="button" class="tz-btn" data-teaser-toggle aria-label="Lecture"><?= icon('play-fill') ?></button>
        <div class="tz-progress" aria-hidden="true"><?php foreach ($shots as $s): ?><i><b></b></i><?php endforeach ?></div>
        <button type="button" class="tz-btn" data-teaser-restart aria-label="Recommencer"><?= icon('refresh') ?></button>
    </div>
</div>
<p class="tz-note">Aperçu composé à partir de la fiche de la production<?= $teaser['photos'] ? ' et des photos de ses lieux de tournage (Wikimedia Commons)' : '' ?>.</p>

<script nonce="<?= e(nonce()) ?>">
(() => {
    const root = document.querySelector('[data-teaser]');
    if (!root) return;
    const shots = [...root.querySelectorAll('[data-shot]')];
    const bars = [...root.querySelectorAll('.tz-progress b')];
    const toggle = root.querySelector('[data-teaser-toggle]');
    const start = root.querySelector('[data-teaser-start]');
    const DUR = 3800;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const icon = (name) => `<svg class="icon" aria-hidden="true"><use href="${toggle.querySelector('use')?.getAttribute('href').replace(/#.*/, '')}#i-${name}"></use></svg>`;
    let index = shots.length - 1, playing = false, elapsed = 0, last = 0, raf = 0;
    const show = (i) => {
        shots.forEach((s, k) => s.classList.toggle('is-on', k === i));
        bars.forEach((b, k) => { b.style.width = k < i ? '100%' : '0%'; });
        index = i;
        elapsed = 0;
    };
    const setPlaying = (p) => {
        playing = p;
        root.classList.toggle('is-playing', p);
        toggle.innerHTML = icon(p ? 'pause' : 'play-fill');
        toggle.setAttribute('aria-label', p ? 'Pause' : 'Lecture');
        clearInterval(raf);
        if (p) { last = performance.now(); raf = setInterval(tick, 80); }
    };
    const tick = () => {
        const now = performance.now();
        if (!playing) return;
        elapsed += now - last;
        last = now;
        bars[index].style.width = Math.min(100, elapsed / DUR * 100) + '%';
        if (elapsed >= DUR) {
            if (index === shots.length - 1) { setPlaying(false); root.classList.add('is-ended'); return; }
            show(index + 1);
        }
    };
    const play = () => {
        root.classList.add('is-started');
        root.classList.remove('is-ended');
        if (index === shots.length - 1 && !root.classList.contains('was-started')) show(0);
        root.classList.add('was-started');
        if (reduced) { show(Math.min(index + 1, shots.length - 1)); return; }
        setPlaying(true);
    };
    start.addEventListener('click', play);
    toggle.addEventListener('click', () => (playing ? setPlaying(false) : (index === shots.length - 1 && root.classList.contains('is-ended') ? (show(0), play()) : play())));
    root.querySelector('[data-teaser-restart]').addEventListener('click', () => { show(0); root.classList.add('is-started', 'was-started'); root.classList.remove('is-ended'); if (!reduced) setPlaying(true); });
    root.querySelector('.tz-stage').addEventListener('click', (e) => { if (root.classList.contains('was-started') && !e.target.closest('button')) (playing ? setPlaying(false) : play()); });
    document.querySelectorAll('[data-teaser-open]').forEach((a) => a.addEventListener('click', () => setTimeout(() => { if (!playing) { show(0); root.classList.add('was-started'); play(); } }, 350)));
    toggle.innerHTML = icon('play-fill');
})();
</script>
