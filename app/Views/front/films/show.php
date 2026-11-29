<?php
/**
 * Fiche complète d'un film : histoire, thèmes, distribution détaillée, scènes, générique technique.
 * @var \App\Core\View $this @var array $film @var array $casting @var array $scenes @var array $lieux
 * @var array $equipes @var array $sceneActors @var array $crew @var array $similar
 */
use App\Support\Lists;

$this->extend('front/layout');
$embed = video_embed($film['bande_annonce_url']);
$paragraphs = array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', (string) $film['synopsis']))));
$themes = array_values(array_filter(array_map('trim', explode(',', (string) ($film['themes'] ?? '')))));

// Distribution regroupée par type de rôle
$groups = ['principal' => 'Rôles principaux', 'secondaire' => 'Seconds rôles', 'voix' => 'Voix', 'cameo' => 'Apparitions', 'figuration' => 'Figuration'];
$byType = [];
foreach ($casting as $a) {
    $byType[$a['type_role']][] = $a;
}

// Avancement du tournage
$total = count($scenes);
$faites = count(array_filter($scenes, static fn ($s) => in_array($s['statut'], ['tournee', 'montee'], true)));
$pct = $total ? (int) round($faites / $total * 100) : 0;
$plural = static fn (int $n, string $s) => $n . ' ' . $s . ($n > 1 ? 's' : '');
$saisons = $saisons ?? [];
$isSerie = ($film['type_production'] ?? 'film') === 'serie';
$nbEpisodes = array_sum(array_map(static fn ($sa) => count($sa['episodes']), $saisons));
$section = $isSerie ? ['Séries' => '/series'] : ['Films' => '/films'];
?>
<?php $this->start('title') ?><?= e($film['titre']) ?><?php $this->stop() ?>
<?php $this->start('breadcrumb') ?><?= crumbs($section + [$film['genre'] => ($isSerie ? '/series' : '/films') . '?genre=' . urlencode($film['genre']), $film['titre'] => null]) ?><?php $this->stop() ?>
<?php $this->start('description') ?><?= e(str_limit($film['synopsis'], 155)) ?><?php $this->stop() ?>

<section class="hero is-compact">
    <?= $this->insert('front/partials/hero-slide', ['film' => $film, 'active' => true, 'kicker' => Lists::label(Lists::TYPE_PRODUCTIONS, $film['type_production'] ?? 'film'), 'detail' => true]) ?>
</section>

<nav class="fd-nav" aria-label="Sections de la fiche">
    <a href="#apercu">Aperçu</a>
    <a href="#histoire">L'histoire</a>
    <a href="#avis">Note du public<?php if (!empty($rating['avg'])): ?> <small><?= e(number_format($rating['avg'], 1, ',', ' ')) ?></small><?php endif ?></a>
    <?php if ($saisons): ?><a href="#saisons">Saisons et épisodes <small><?= $nbEpisodes ?></small></a><?php endif ?>
    <?php if ($embed): ?><a href="#bande-annonce">Bande-annonce</a><?php endif ?>
    <a href="#distribution">Distribution <small><?= count($casting) ?></small></a>
    <?php if ($scenes): ?><a href="#scenes">Scènes <small><?= $total ?></small></a><?php endif ?>
    <?php if ($crew): ?><a href="#equipe">Équipe technique</a><?php endif ?>
</nav>

<div class="detail">
    <div class="fd-main">
        <section id="apercu" class="box reveal">
            <h2 class="section-title">Aperçu</h2>
            <?= $this->insert('front/partials/teaser', ['film' => $film, 'teaser' => $teaser, 'rating' => $rating ?? []]) ?>
        </section>

        <section id="histoire" class="box reveal">
            <h2 class="section-title">L'histoire</h2>
            <div class="fd-story">
                <?php foreach ($paragraphs ?: [''] as $p): ?><p><?= e($p) ?></p><?php endforeach ?>
            </div>
            <?php if ($themes): ?>
                <div class="fd-themes"><span>Thèmes</span><?php foreach ($themes as $t): ?><em><?= e($t) ?></em><?php endforeach ?></div>
            <?php endif ?>
        </section>

        <?php if ($saisons): ?>
            <section id="saisons" class="box reveal">
                <h2 class="section-title">Saisons et épisodes <span class="muted" style="font-weight:500">· <?= $plural(count($saisons), 'saison') ?>, <?= $plural($nbEpisodes, 'épisode') ?></span></h2>
                <?php if (count($saisons) > 1): ?>
                    <div class="fd-seasons" role="tablist" aria-label="Saisons">
                        <?php foreach ($saisons as $i => $sa): ?>
                            <button type="button" role="tab" aria-selected="<?= $i === count($saisons) - 1 ? 'true' : 'false' ?>" data-season="<?= (int) $sa['numero'] ?>">Saison <?= (int) $sa['numero'] ?></button>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
                <?php foreach ($saisons as $i => $sa): ?>
                    <div class="fd-season" data-season-pane="<?= (int) $sa['numero'] ?>" <?= count($saisons) > 1 && $i !== count($saisons) - 1 ? 'hidden' : '' ?>>
                        <div class="fd-season-head">
                            <strong>Saison <?= (int) $sa['numero'] ?><?= $sa['titre'] ? ' · ' . e($sa['titre']) : '' ?></strong>
                            <span><?= $sa['annee'] ? (int) $sa['annee'] . ' · ' : '' ?><?= $plural(count($sa['episodes']), 'épisode') ?></span>
                        </div>
                        <?php if ($sa['synopsis']): ?><p class="fd-season-syn"><?= e($sa['synopsis']) ?></p><?php endif ?>
                        <ol class="fd-episodes">
                            <?php foreach ($sa['episodes'] as $ep): ?>
                                <li>
                                    <span class="fd-ep-n">É<?= (int) $ep['numero'] ?></span>
                                    <div class="fd-scene-body">
                                        <div class="fd-scene-top">
                                            <strong><?= e($ep['titre']) ?></strong>
                                            <span class="status is-<?= e(Lists::EPISODE_STATUTS[$ep['statut']]['color'] ?? 'secondary') ?>"><?= e(Lists::label(Lists::EPISODE_STATUTS, $ep['statut'])) ?></span>
                                        </div>
                                        <?php if ($ep['resume']): ?><p class="fd-scene-desc"><?= e($ep['resume']) ?></p><?php endif ?>
                                        <p class="fd-scene-meta">
                                            <?php if ($ep['date_diffusion']): ?><span><?= icon('calendar') ?>Diffusion : <?= e(date_fr($ep['date_diffusion'])) ?></span><?php endif ?>
                                            <?php if ($ep['duree']): ?><span><?= icon('clock') ?><?= e(duration((int) $ep['duree'])) ?></span><?php endif ?>
                                            <?php if ($ep['realisateur']): ?><span><?= icon('video') ?>Réalisation : <?= e($ep['realisateur']) ?></span><?php endif ?>
                                        </p>
                                        <?php if ($ep['acteurs']): ?>
                                            <p class="fd-scene-people"><span>Dans l'épisode :</span>
                                                <?php foreach ($ep['acteurs'] as $k => $p): ?><?= $k ? ', ' : '' ?><a href="<?= e(url('/acteurs/' . $p['id'])) ?>"><?= e($p['nom_personnage'] ?: $p['prenoms'] . ' ' . $p['nom']) ?></a><?php endforeach ?>
                                            </p>
                                        <?php endif ?>
                                    </div>
                                </li>
                            <?php endforeach ?>
                        </ol>
                    </div>
                <?php endforeach ?>
            </section>
            <?php if (count($saisons) > 1): ?>
                <script nonce="<?= e(nonce()) ?>">
                document.querySelectorAll('[data-season]').forEach((b) => b.addEventListener('click', () => {
                    document.querySelectorAll('[data-season]').forEach((x) => x.setAttribute('aria-selected', String(x === b)));
                    document.querySelectorAll('[data-season-pane]').forEach((p) => { p.hidden = p.dataset.seasonPane !== b.dataset.season; });
                }));
                </script>
            <?php endif ?>
        <?php endif ?>
        <?php if ($embed): ?>
            <section id="bande-annonce" class="box reveal">
                <h2 class="section-title">Bande-annonce</h2>
                <div class="video"><iframe src="<?= e($embed) ?>" title="Bande-annonce : <?= e($film['titre']) ?>" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>
            </section>
        <?php endif ?>

        <section id="distribution" class="box reveal">
            <h2 class="section-title">Distribution</h2>
            <?php if ($casting): ?>
                <?php foreach ($groups as $type => $label): if (empty($byType[$type])) continue; ?>
                    <h3 class="fd-group"><?= e($label) ?></h3>
                    <ul class="fd-cast">
                        <?php foreach ($byType[$type] as $a): ?>
                            <li>
                                <a href="<?= e(url('/acteurs/' . $a['id'])) ?>" class="fd-cast-photo" aria-label="<?= e($a['prenoms'] . ' ' . $a['nom']) ?>"><?= $this->insert('front/partials/avatar', ['person' => $a, 'size' => '']) ?></a>
                                <div>
                                    <p class="fd-cast-role"><strong><?= e($a['nom_personnage']) ?></strong></p>
                                    <p class="fd-cast-actor">joué par <a href="<?= e(url('/acteurs/' . $a['id'])) ?>"><?= e($a['prenoms'] . ' ' . $a['nom']) ?></a><?php if (!empty($a['nationalite'])): ?> · <?= e($a['nationalite']) ?><?php endif ?></p>
                                    <?php if (!empty($a['description_personnage'])): ?><p class="fd-cast-desc"><?= e($a['description_personnage']) ?></p><?php endif ?>
                                    <?php if ((int) ($a['nb_scenes'] ?? 0) > 0): ?><span class="fd-chip">Apparaît dans <?= $plural((int) $a['nb_scenes'], 'scène') ?></span><?php endif ?>
                                </div>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php endforeach ?>
            <?php else: ?>
                <p class="muted">La distribution n'a pas encore été annoncée.</p>
            <?php endif ?>
        </section>

        <?php if ($scenes): ?>
            <section id="scenes" class="box reveal">
                <h2 class="section-title">Scènes <span class="muted" style="font-weight:500">· <?= $total ?></span></h2>
                <ol class="fd-scenes">
                    <?php foreach ($scenes as $s): $people = $sceneActors[(int) $s['id']] ?? []; ?>
                        <li>
                            <span class="fd-scene-n"><?= (int) $s['numero'] ?></span>
                            <div class="fd-scene-body">
                                <div class="fd-scene-top">
                                    <strong><?= e($s['intitule']) ?></strong>
                                    <span class="status is-<?= e(Lists::SCENE_STATUTS[$s['statut']]['color'] ?? 'secondary') ?>"><?= e(Lists::label(Lists::SCENE_STATUTS, $s['statut'])) ?></span>
                                </div>
                                <?php if (!empty($s['description'])): ?><p class="fd-scene-desc"><?= e($s['description']) ?></p><?php endif ?>
                                <p class="fd-scene-meta">
                                    <span><?= icon('map-pin') ?><?= e($s['nom_lieu']) ?>, <?= e($s['ville']) ?></span>
                                    <?php if ($s['date_tournage']): ?><span><?= icon('calendar') ?>Tournage : <?= e(date_fr($s['date_tournage'])) ?></span><?php endif ?>
                                    <?php if ($s['duree_prevue']): ?><span><?= icon('clock') ?><?= e(duration((int) $s['duree_prevue'])) ?> à l'écran</span><?php endif ?>
                                </p>
                                <?php if ($people): ?>
                                    <p class="fd-scene-people"><span>Dans la scène :</span>
                                        <?php foreach ($people as $i => $p): ?><?= $i ? ', ' : '' ?><a href="<?= e(url('/acteurs/' . $p['id'])) ?>"><?= e($p['nom_personnage'] ?: $p['prenoms'] . ' ' . $p['nom']) ?></a><?php endforeach ?>
                                    </p>
                                <?php endif ?>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ol>
            </section>
        <?php endif ?>

        <?php if ($crew): ?>
            <section id="equipe" class="box reveal">
                <h2 class="section-title">Équipe technique</h2>
                <div class="fd-crew">
                    <?php foreach ($crew as $team): ?>
                        <div class="fd-team">
                            <span class="fd-team-dept"><?= e($team['departement']) ?></span>
                            <strong><?= e($team['nom_equipe']) ?></strong>
                            <?php if ($team['membres']): ?>
                                <ul>
                                    <?php foreach ($team['membres'] as $m): ?>
                                        <li><span><?= e($m['prenoms'] . ' ' . $m['nom']) ?></span><?php if ($m['specialite']): ?><small><?= e($m['specialite']) ?></small><?php endif ?></li>
                                    <?php endforeach ?>
                                </ul>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                </div>
            </section>
        <?php endif ?>
    </div>

    <aside id="a-propos" class="box reveal">
        <?php $rating = $rating ?? ['avg' => null, 'count' => 0, 'dist' => []]; $released = $film['statut'] === 'sorti'; ?>
        <section id="avis" class="fd-rating" data-rating>
            <h2 class="section-title">Note du public</h2>
            <?php if ($released): ?>
                <div class="fd-rating-sum">
                    <strong data-rating-avg><?= $rating['avg'] !== null ? e(number_format($rating['avg'], 1, ',', ' ')) : '–' ?></strong>
                    <div>
                        <span data-rating-stars><?= stars($rating['avg']) ?></span>
                        <small data-rating-count><?= $rating['count'] ? $rating['count'] . ' avis' : 'Soyez le premier à noter' ?></small>
                    </div>
                </div>
                <ul class="fd-rating-dist" data-rating-dist>
                    <?php foreach ([5, 4, 3, 2, 1] as $k): $n = $rating['dist'][$k] ?? 0; $w = $rating['count'] ? round($n / $rating['count'] * 100) : 0; ?>
                        <li data-k="<?= $k ?>"><span><?= $k ?> ★</span><i><b style="width:<?= $w ?>%"></b></i><em><?= $n ?></em></li>
                    <?php endforeach ?>
                </ul>
                <?php if (auth()): ?>
                    <div class="rate" data-rate data-endpoint="<?= e(url('/films/' . $film['id'] . '/note')) ?>" data-mine="<?= (int) ($myRating ?? 0) ?>">
                        <span class="rate-title">Votre note</span>
                        <div class="rate-stars" role="radiogroup" aria-label="Votre note sur 5">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <button type="button" role="radio" data-v="<?= $i ?>" aria-label="<?= $i ?> étoile<?= $i > 1 ? 's' : '' ?>" aria-checked="<?= (int) ($myRating ?? 0) === $i ? 'true' : 'false' ?>"><?= star_svg() ?></button>
                            <?php endfor ?>
                        </div>
                        <p class="rate-msg" data-rate-msg aria-live="polite"><?= $myRating ? 'Vous avez donné ' . $myRating . ' sur 5.' : 'Cliquez sur une étoile pour noter.' ?></p>
                        <button type="button" class="rate-clear" data-rate-clear <?= $myRating ? '' : 'hidden' ?>>Retirer ma note</button>
                    </div>
                <?php else: ?>
                    <p class="rate-login"><a href="<?= e(url('/connexion')) ?>">Connectez-vous</a> pour donner votre note.</p>
                <?php endif ?>
            <?php else: ?>
                <p class="rate-login">Les notes du public ouvriront à la <?= $isSerie ? 'première diffusion' : 'sortie' ?><?= $film['date_sortie'] ? ', le ' . e(date_fr($film['date_sortie'])) : '' ?>.</p>
            <?php endif ?>
        </section>
        <h2 class="section-title">En bref</h2>
        <ul class="aside-list">
            <li><span>Type</span><?= e(Lists::label(Lists::TYPE_PRODUCTIONS, $film['type_production'] ?? 'film')) ?></li>
            <li><span>Statut</span><?= e(Lists::label(Lists::FILM_STATUTS, $film['statut'])) ?></li>
            <?php if ($saisons): ?><li><span>Saisons</span><?= $plural(count($saisons), 'saison') ?> · <?= $plural($nbEpisodes, 'épisode') ?></li><?php endif ?>
            <li><span>Genre</span><a href="<?= e(url('/films?genre=' . urlencode($film['genre']))) ?>"><?= e($film['genre']) ?></a></li>
            <li><span><?= $isSerie ? 'Première diffusion' : 'Sortie' ?></span><?= e(date_fr($film['date_sortie'])) ?></li>
            <li><span>Début du tournage</span><?= e(date_fr($film['date_debut_tournage'])) ?></li>
            <li><span><?= $isSerie ? "Durée d'un épisode" : 'Durée' ?></span><?= e(duration($film['duree'] ? (int) $film['duree'] : null)) ?></li>
            <li><span>Budget</span><?= e(money($film['budget'], true)) ?></li>
            <li><span>Distribution</span><?= $plural(count($casting), 'acteur') ?></li>
            <?php if ($total): ?>
                <li><span>Tournage</span><?= $faites ?> scène<?= $faites > 1 ? 's' : '' ?> sur <?= $total ?>
                    <span class="fd-progress" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><i style="width:<?= $pct ?>%"></i></span>
                </li>
            <?php endif ?>
            <?php if ($lieux): ?>
                <li><span>Lieux de tournage</span>
                    <?php foreach ($lieux as $i => $l): ?><?= $i ? ', ' : '' ?><a href="<?= e(url('/lieux/' . $l['id'])) ?>"><?= e($l['nom_lieu']) ?></a><?php endforeach ?>
                </li>
            <?php endif ?>
        </ul>
        <?php if (!empty($film['affiche_credit'])): ?><p class="img-credit">Affiche Cinégest · <?= e($film['affiche_credit']) ?></p><?php endif ?>
    </aside>
</div>

<?php if ($similar): ?>
    <div class="section">
        <?php
        $items = '';
        foreach ($similar as $s) {
            $items .= $this->insert('front/partials/film-card', ['film' => $s, 'caption' => false]);
        }
        ?>
        <?= $this->insert('front/partials/rail', ['title' => 'Dans le même genre', 'more' => '/films?genre=' . urlencode($film['genre']), 'items' => $items, 'kind' => 'films', 'count' => count($similar)]) ?>
    </div>
<?php endif ?>

<script nonce="<?= e(nonce()) ?>">
(() => {
    const box = document.querySelector('[data-rate]');
    if (!box) return;
    const stars = [...box.querySelectorAll('[data-v]')];
    const msg = box.querySelector('[data-rate-msg]');
    const clear = box.querySelector('[data-rate-clear]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let mine = parseInt(box.dataset.mine, 10) || 0;
    const paint = (n) => stars.forEach((s, i) => s.classList.toggle('on', i < n));
    const fmt = (v) => String(v).replace('.', ',');
    const starsHtml = (avg) => {
        const one = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.8l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 16.8l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>'.repeat(5);
        const pct = avg ? Math.min(100, avg / 5 * 100) : 0;
        return `<span class="stars" role="img" aria-label="${avg ? fmt(avg) + ' sur 5' : 'Pas encore noté'}"><span class="stars-bg">${one}</span><span class="stars-fg" style="width:${pct}%">${one}</span></span>`;
    };
    const update = (d) => {
        document.querySelector('[data-rating-avg]').textContent = d.avg ? fmt(d.avg) : '–';
        document.querySelector('[data-rating-stars]').innerHTML = starsHtml(d.avg);
        document.querySelector('[data-rating-count]').textContent = d.count ? `${d.count} avis` : 'Soyez le premier à noter';
        document.querySelectorAll('[data-rating-dist] li').forEach((li) => {
            const n = d.dist[li.dataset.k] || 0;
            li.querySelector('b').style.width = (d.count ? Math.round(n / d.count * 100) : 0) + '%';
            li.querySelector('em').textContent = n;
        });
    };
    const send = async (note) => {
        const body = new FormData();
        body.append('_token', token);
        body.append('note', String(note));
        box.classList.add('is-busy');
        try {
            const res = await fetch(box.dataset.endpoint, { method: 'POST', body, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (res.status === 401) { window.location.href = box.dataset.endpoint.replace(/\/films\/.*$/, '/connexion'); return; }
            if (!res.ok) throw new Error();
            const d = await res.json();
            mine = d.mine || 0;
            stars.forEach((s, i) => s.setAttribute('aria-checked', String(i + 1 === mine)));
            paint(mine);
            msg.textContent = mine ? `Merci ! Vous avez donné ${mine} sur 5.` : 'Votre note a été retirée.';
            clear.hidden = !mine;
            update(d);
        } catch (e) {
            msg.textContent = "La note n'a pas pu être enregistrée. Réessayez.";
        } finally {
            box.classList.remove('is-busy');
        }
    };
    paint(mine);
    stars.forEach((s, i) => {
        s.addEventListener('mouseenter', () => paint(i + 1));
        s.addEventListener('focus', () => paint(i + 1));
        s.addEventListener('click', () => send(i + 1));
    });
    box.querySelector('.rate-stars').addEventListener('mouseleave', () => paint(mine));
    clear.addEventListener('click', () => send(0));
})();
</script>
