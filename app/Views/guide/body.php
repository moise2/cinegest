<?php
/**
 * Corps d'un guide (partagé entre l'espace pro et l'espace membre).
 * @var array $sections  sections du guide (voir App\Support\Guide)
 * @var bool  $super     profil super administrateur (choix des captures)
 */
use App\Support\Guide;

$super ??= false;
$permLabel = static function (?string $perm): string {
    if ($perm === null) {
        return 'Tous les profils';
    }
    if ($perm === 'super') {
        return 'Super administrateur uniquement';
    }
    $mods = ['films' => 'Films', 'scenes' => 'Scènes', 'lieux' => 'Lieux', 'acteurs' => 'Acteurs', 'techniciens' => 'Techniciens',
        'equipes' => 'Équipes', 'contrats' => 'Contrats', 'users' => 'Utilisateurs', 'roles' => 'Rôles'];
    $names = array_map(static fn ($p) => $mods[strstr($p, '.', true)] ?? $p, explode('|', $perm));
    return 'Accès : ' . implode(' / ', array_unique($names));
};
$n = 0;
?>
<link rel="stylesheet" href="<?= e(asset('css/guide.css')) ?>">
<div class="gd">
    <aside class="gd-toc" aria-label="Sommaire du guide">
        <div class="gd-toc-in">
            <strong class="gd-toc-title">Sommaire</strong>
            <ol>
                <?php $k = 0; foreach ($sections as $key => $s): $k++; ?>
                    <li><a href="#g-<?= e($key) ?>"><span class="gd-toc-n"><?= $k ?></span><?= e($s['title']) ?></a></li>
                <?php endforeach ?>
            </ol>
        </div>
    </aside>

    <div class="gd-body">
        <?php foreach ($sections as $key => $s): $n++; ?>
            <section class="gd-sec" id="g-<?= e($key) ?>">
                <header class="gd-sec-head">
                    <span class="gd-sec-ico"><?= icon($s['icon']) ?></span>
                    <div>
                        <span class="gd-sec-n">Chapitre <?= sprintf('%02d', $n) ?></span>
                        <h2><?= e($s['title']) ?></h2>
                    </div>
                    <span class="gd-perm"><?= e(str_starts_with((string) $key, 'm-') ? 'Tous les membres' : $permLabel($s['perm'] ?? null)) ?></span>
                </header>

                <?php if (!empty($s['intro'])): ?><p class="gd-intro"><?= Guide::md($s['intro']) ?></p><?php endif ?>

                <?php if (!empty($s['steps'])): ?>
                    <ol class="gd-steps">
                        <?php foreach ($s['steps'] as $step): ?><li><?= Guide::md($step) ?></li><?php endforeach ?>
                    </ol>
                <?php endif ?>

                <?php
                $shots = array_values(array_filter($s['shots'] ?? [], static fn ($shot) =>
                    !isset($shot[2]) || ($shot[2] === 'super' && $super) || ($shot[2] === 'other' && !$super)));
                ?>
                <?php if ($shots): ?>
                    <div class="gd-shots<?= count($shots) > 1 ? ' is-multi' : '' ?>">
                        <?php foreach ($shots as [$file, $caption]): $src = asset('img/guide/' . $file . '.jpg'); ?>
                            <?php $isCode = str_starts_with($file, 'code-'); ?>
                            <figure class="gd-shot<?= $isCode ? ' is-code' : '' ?>">
                                <a href="<?= e($src) ?>" data-zoom target="_blank" rel="noopener" aria-label="Agrandir : <?= e($caption) ?>">
                                    <?php if (!$isCode): ?><span class="gd-shot-bar" aria-hidden="true"><i></i><i></i><i></i><span>cinegest</span></span><?php endif ?>
                                    <img src="<?= e($src) ?>" alt="<?= e($caption) ?>" loading="lazy" decoding="async">
                                </a>
                                <figcaption><?= e($caption) ?></figcaption>
                            </figure>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>

                <?php foreach ($s['tips'] ?? [] as $tip): ?>
                    <div class="gd-callout is-tip"><?= icon('info') ?><p><?= Guide::md($tip) ?></p></div>
                <?php endforeach ?>
                <?php foreach ($s['warn'] ?? [] as $warn): ?>
                    <div class="gd-callout is-warn"><?= icon('alert-triangle') ?><p><?= Guide::md($warn) ?></p></div>
                <?php endforeach ?>

                <?php if (!empty($s['faq'])): ?>
                    <div class="gd-faq">
                        <?php foreach ($s['faq'] as $q => $a): ?>
                            <details><summary><?= e($q) ?></summary><p><?= Guide::md($a) ?></p></details>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            </section>
        <?php endforeach ?>
    </div>
</div>

<div class="gd-lightbox" data-lightbox hidden><button type="button" aria-label="Fermer">×</button><img alt=""></div>
<script nonce="<?= e(nonce()) ?>">
(() => {
    document.querySelectorAll('[data-print-guide]').forEach((b) => b.addEventListener('click', () => window.print()));
    const box = document.querySelector('[data-lightbox]');
    if (!box) return;
    const img = box.querySelector('img');
    document.querySelectorAll('[data-zoom]').forEach((a) => a.addEventListener('click', (e) => {
        e.preventDefault();
        img.src = a.getAttribute('href');
        img.alt = a.getAttribute('aria-label') || '';
        box.hidden = false;
        requestAnimationFrame(() => box.classList.add('is-open'));
    }));
    const close = () => { box.classList.remove('is-open'); setTimeout(() => { box.hidden = true; }, 200); };
    box.addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !box.hidden) close(); });
    // Sommaire : surligne la section en cours de lecture
    const links = [...document.querySelectorAll('.gd-toc a')];
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => entries.forEach((en) => {
            if (!en.isIntersecting) return;
            links.forEach((l) => l.classList.toggle('is-active', l.getAttribute('href') === '#' + en.target.id));
        }), { rootMargin: '-30% 0px -60% 0px' });
        document.querySelectorAll('.gd-sec').forEach((s) => io.observe(s));
    }
})();
</script>
