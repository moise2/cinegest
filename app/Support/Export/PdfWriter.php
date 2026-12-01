<?php

declare(strict_types=1);

namespace App\Support\Export;

use App\Support\Guide;

/**
 * Génère un guide au format PDF sans bibliothèque externe.
 * Police Poppins incorporée, page de garde pleine page, sommaire cliquable, signets, en-têtes et pieds de page.
 */
final class PdfWriter
{
    private const W = 595.28;
    private const H = 841.89;
    private const L = 56.7;
    private const R = 56.7;
    private const TOP = 92;
    private const BOTTOM = 772;

    private const NAVY = [16, 21, 34];
    private const DEEP = [15, 20, 36];
    private const INK = [51, 58, 74];
    private const MUTED = [107, 115, 133];
    private const BLUE = [52, 97, 232];
    private const RED = [229, 72, 77];
    private const LINE = [226, 230, 238];

    /** @var TrueType[] */
    private array $fonts = [];
    /** @var array<int, array{s: string, kind: string, chapter: string, links: array}> */
    private array $pages = [];
    private int $cur = -1;
    private float $y = 0;
    private array $images = [];      // fichier => [nom, largeur, hauteur]
    private array $alphas = [];
    private array $chapterPages = []; // index chapitre => index page
    private array $outline = [];      // [titre, index page]
    private string $chapterTitle = '';

    public function __construct(private GuideDocument $doc)
    {
        $dir = BASE_PATH . '/resources/fonts/';
        $this->fonts = ['F1' => new TrueType($dir . 'Poppins-Regular.ttf'), 'F2' => new TrueType($dir . 'Poppins-SemiBold.ttf')];
    }

    public function render(): string
    {
        $this->cover();

        // Sommaire : pages réservées, remplies une fois la pagination connue
        $tocFirst = count($this->pages);
        $perFirst = 10;
        $perNext = 17;
        $n = count($this->doc->sections);
        $tocPages = 1 + (int) max(0, ceil(($n - $perFirst) / $perNext));
        for ($i = 0; $i < $tocPages; $i++) {
            $this->newPage('toc', 'Sommaire');
        }
        $this->outline[] = ['Sommaire', $tocFirst];

        if ($this->doc->matrix) {
            $this->rights();
        }
        foreach ($this->doc->sections as $i => $s) {
            $this->chapter($i + 1, $s);
        }
        $this->closing();

        $this->toc($tocFirst, $perFirst, $perNext);
        $this->decorate();
        return $this->assemble();
    }

    // ==================================================================
    //  Page de garde
    // ==================================================================

    private function cover(): void
    {
        $this->newPage('cover', '');
        $d = $this->doc;
        $this->rect(0, 0, self::W, self::H, self::DEEP);

        // Halos discrets
        $this->circle(self::W + 30, 130, 250, self::RED, .14);
        $this->circle(self::W - 60, 70, 110, self::RED, .10);
        $this->circle(-80, self::H - 210, 290, self::BLUE, .26);
        $this->circle(110, self::H - 90, 150, self::BLUE, .14);

        // Pellicule en haut et en bas
        $this->filmStrip(0);
        $this->filmStrip(self::H - 27);

        // Logo
        $this->logo(self::L, 62, 1.0);
        $this->text(self::L + 34, 79, 'Cinégest', 'F2', 15, [255, 255, 255], -0.2);
        $this->text(self::L + 34 + $this->width('Cinégest', 'F2', 15, -0.2), 79, '.', 'F2', 15, self::RED);
        $this->text(self::L + 112, 78, 'PRODUCTION SUITE', 'F1', 6.5, [142, 155, 191], 1.6);
        $ver = 'VERSION ' . Guide::VERSION;
        $this->text(self::W - self::R - $this->width($ver, 'F2', 6.5, 1.6), 78, $ver, 'F2', 6.5, [142, 155, 191], 1.6);

        // Titre
        $y = 196;
        $this->rect(self::L, $y - 3.2, 22, 1.2, [255, 138, 142]);
        $this->text(self::L + 30, $y, 'GUIDE D\'UTILISATION', 'F2', 7.5, [255, 138, 142], 1.9);
        $y += 46;
        foreach ($this->wrapPlain($d->title, 'F2', 38, 440, -0.6) as $line) {
            $this->text(self::L, $y, $line, 'F2', 38, [255, 255, 255], -0.6);
            $y += 44;
        }
        $y -= 10;
        $this->text(self::L, $y + 8, $d->subtitle, 'F1', 14, [175, 192, 255]);
        $y += 30;
        $this->rect(self::L, $y, 40, 2, self::RED);
        $y += 24;
        foreach ($this->wrapPlain($d->description, 'F1', 10, 330) as $line) {
            $this->text(self::L, $y, $line, 'F1', 10, [201, 206, 219]);
            $y += 16.5;
        }

        // Capture inclinée
        $file = $d->cover;
        if (is_file(GuideDocument::imagePath($file))) {
            [$iw, $ih] = $this->registerImage($file);
            $w = 336;
            $h = $w * $ih / $iw;
            $x = self::W - $w - 50;
            $top = max($y + 26, 452);
            $this->rotated($x, $top + $h, 4.0, function () use ($w, $h, $file): void {
                $this->rectAbs(10, -14, $w + 8, $h + 8, [0, 0, 0], .35);
                $this->rectAbs(-4, -4, $w + 8, $h + 8, [255, 255, 255]);
                $this->out(sprintf('q %.2F 0 0 %.2F 0 0 cm /%s Do Q', $w, $h, $this->images[$file][0]));
            });
        }

        // Clap de tournage
        $this->slate(self::L, 712, self::W - self::L - self::R, [
            ['PRODUCTION', 'Cinégest'], ['GUIDE', $d->title],
            ['DESTINATAIRES', $d->audience()], ['ÉDITION', ucfirst($d->date()) . '  ·  ' . count($d->sections) . ' chapitres'],
        ]);
    }

    /** Bande de pellicule perforée sur toute la largeur. */
    private function filmStrip(float $y): void
    {
        $this->rect(0, $y, self::W, 27, [10, 14, 26]);
        for ($x = 9; $x < self::W; $x += 20) {
            $this->rect($x, $y + 9, 11, 9, [37, 45, 72]);
        }
    }

    /** Clap : barre rayée puis grille d'informations. */
    private function slate(float $x, float $y, float $w, array $cells): void
    {
        $this->rect($x, $y, $w, 20, [255, 255, 255]);
        for ($sx = $x - 20; $sx < $x + $w; $sx += 34) {
            $pts = [[max($x, $sx), $y + 20], [min($x + $w, $sx + 17), $y + 20], [min($x + $w, $sx + 31), $y], [max($x, $sx + 14), $y]];
            if ($pts[1][0] > $pts[0][0] || $pts[2][0] > $pts[3][0]) {
                $this->poly($pts, self::DEEP);
            }
        }
        $rowH = 30;
        $colW = $w / 2;
        $top = $y + 20;
        $this->strokeRect($x, $top, $w, 2 * $rowH, [255, 255, 255], 0.8);
        $this->rect($x + $colW, $top, 0.8, 2 * $rowH, [255, 255, 255]);
        $this->rect($x, $top + $rowH, $w, 0.8, [255, 255, 255]);
        foreach ($cells as $i => [$k, $v]) {
            $cx = $x + ($i % 2) * $colW + 10;
            $cy = $top + intdiv($i, 2) * $rowH;
            $this->text($cx, $cy + 11, $k, 'F2', 5.8, [142, 155, 191], 1.3);
            $this->text($cx, $cy + 23.5, $this->fit($v, 'F1', 9, $colW - 20), 'F1', 9, [255, 255, 255]);
        }
    }

    private function fit(string $text, string $font, float $size, float $max): string
    {
        while ($text !== '' && $this->width($text, $font, $size) > $max) {
            $text = rtrim(mb_substr($text, 0, -2)) . '…';
        }
        return $text;
    }

    /** Carton titre bleu nuit en haut de page (sommaire, droits, chapitres). */
    private function titleCard(string $kicker, string $title, string $lead, string $big = ''): float
    {
        $h = 206;
        $this->rect(0, 0, self::W, $h, self::DEEP);
        $this->clip(0, 0, self::W, $h, function (): void {
            $this->circle(self::W + 10, 40, 170, self::RED, .13);
            $this->circle(-40, 210, 150, self::BLUE, .22);
        });
        if ($big !== '') {
            $this->text(self::W - self::R - $this->width($big, 'F2', 120, -4), 172, $big, 'F2', 120, [30, 38, 66], -4);
        }
        $this->filmStrip($h);
        $this->text(self::L, 46, 'CINÉGEST', 'F2', 6.8, [255, 255, 255], 1.6);
        $this->text(self::L + $this->width('CINÉGEST', 'F2', 6.8, 1.6), 46, '.', 'F2', 6.8, self::RED);
        $right = $this->doc->title;
        $this->text(self::W - self::R - $this->width($right, 'F1', 7), 46, $right, 'F1', 7, [142, 155, 191]);
        $this->rect(self::L, 54, self::W - self::L - self::R, 0.5, [40, 48, 78]);

        $y = 98;
        $this->rect(self::L, $y - 3, 18, 1.2, [255, 138, 142]);
        $this->text(self::L + 26, $y, $kicker, 'F2', 7.5, [255, 138, 142], 1.9);
        $y += 36;
        $lines = $this->wrapPlain($title, 'F2', 26, 390, -0.4);
        foreach ($lines as $line) {
            $this->text(self::L, $y, $line, 'F2', 26, [255, 255, 255], -0.4);
            $y += 31;
        }
        if ($lead !== '') {
            $this->text(self::L, $y - 6, $this->fit($lead, 'F1', 11, 400), 'F1', 11, [175, 192, 255]);
        }
        $this->pages[$this->cur]['card'] = true;
        return $h + 27 + 30;
    }

    private function clip(float $x, float $y, float $w, float $h, callable $draw): void
    {
        $this->out(sprintf('q %.2F %.2F %.2F %.2F re W n', $x, self::H - $y - $h, $w, $h));
        $draw();
        $this->out('Q');
    }

    /** Clap de cinéma (logo) dessiné en vectoriel. */
    private function logo(float $x, float $y, float $s): void
    {
        $this->rect($x, $y + 7 * $s, 26 * $s, 18 * $s, [47, 91, 231]);
        $this->rect($x, $y, 26 * $s, 6 * $s, [255, 255, 255]);
        for ($i = 0; $i < 4; $i++) {
            $px = $x + (1 + $i * 6.5) * $s;
            $this->poly([[$px, $y + 6 * $s], [$px + 3 * $s, $y + 6 * $s], [$px + 6 * $s, $y], [$px + 3 * $s, $y]], self::RED);
        }
        $this->poly([[$x + 10 * $s, $y + 11 * $s], [$x + 10 * $s, $y + 21 * $s], [$x + 18 * $s, $y + 16 * $s]], [255, 255, 255]);
    }

    // ==================================================================
    //  Sommaire, droits, chapitres
    // ==================================================================

    private function toc(int $first, int $perFirst, int $perNext): void
    {
        $sections = $this->doc->sections;
        $idx = 0;
        $page = $first;
        while ($idx < count($sections) || $page === $first) {
            $this->cur = $page;
            $y = self::TOP;
            if ($page === $first) {
                $y = $this->pageTitle('TABLE DES MATIÈRES', 'Sommaire', 'art/banner-toc', 'Ce guide comporte ' . count($sections) . ' chapitres. Cliquez sur un titre pour l\'atteindre directement. Chaque chapitre suit le même déroulé : présentation, pas à pas, captures d\'écran, conseils et points d\'attention.');
                $y += 8;
                $limit = $perFirst;
            } else {
                $y += 6;
                $limit = $perNext;
            }
            for ($k = 0; $k < $limit && $idx < count($sections); $k++, $idx++) {
                $s = $sections[$idx];
                $num = $idx + 1;
                $target = $this->chapterPages[$num] ?? $page;
                $h = 38;
                $this->rect(self::L, $y, 28, 28, $num % 2 ? self::NAVY : self::BLUE);
                $label = sprintf('%02d', $num);
                $this->text(self::L + 14 - $this->width($label, 'F2', 10.5) / 2, $y + 18, $label, 'F2', 10.5, [255, 255, 255]);
                $title = Guide::plain($s['title']);
                $this->text(self::L + 42, $y + 11, $title, 'F2', 11.5, self::NAVY);
                $this->text(self::L + 42, $y + 25, Guide::plain($s['lead'] ?? ''), 'F1', 8.2, self::MUTED);
                $pn = (string) ($target + 1);
                $pw = $this->width($pn, 'F2', 11);
                $right = self::W - self::R;
                $this->text($right - $pw, $y + 11, $pn, 'F2', 11, self::BLUE);
                // Points de conduite
                $from = self::L + 42 + $this->width($title, 'F2', 11.5) + 8;
                for ($dx = $from; $dx < $right - $pw - 8; $dx += 4) {
                    $this->rect($dx, $y + 9.5, 0.9, 0.9, [196, 202, 214]);
                }
                $this->rect(self::L + 42, $y + $h - 3, $right - self::L - 42, 0.5, self::LINE);
                $this->pages[$page]['links'][] = [self::L, $y - 2, $right, $y + $h - 2, $target];
                $y += $h + 4;
            }
            if ($idx >= count($sections)) {
                break;
            }
            $page++;
        }
    }

    private function rights(): void
    {
        $this->newPage('content', 'Vos droits');
        $this->outline[] = ['Ce que ' . ($this->doc->kind === 'admin' ? 'vous pouvez' : 'ce profil peut') . ' faire', $this->cur];
        $this->y = $this->pageTitle('VOS DROITS', 'Ce que ' . ($this->doc->kind === 'admin' ? 'vous pouvez' : 'ce profil peut') . ' faire', 'art/banner-rights', 'Le tableau ci-dessous résume les actions autorisées module par module. Les boutons correspondants n\'apparaissent dans l\'interface que si le droit est accordé ; toute action non autorisée est de toute façon refusée par le serveur.');
        $rows = [];
        foreach ($this->doc->matrix as $module => $r) {
            $rows[] = [$module, $r['view'], $r['create'], $r['edit'], $r['delete']];
        }
        if ($this->doc->super) {
            $rows[] = ['Journal & historique des utilisateurs', true, false, false, false];
        }
        $cw = self::W - self::L - self::R;
        $cols = [$cw - 4 * 74, 74, 74, 74, 74];
        $y = $this->y + 6;
        $this->rect(self::L, $y, $cw, 24, self::NAVY);
        $x = self::L;
        foreach (['MODULE', 'CONSULTER', 'CRÉER', 'MODIFIER', 'SUPPRIMER'] as $i => $h) {
            $tx = $i ? $x + ($cols[$i] - $this->width($h, 'F2', 6.8, 0.8)) / 2 : $x + 10;
            $this->text($tx, $y + 15.5, $h, 'F2', 6.8, [255, 255, 255], 0.8);
            $x += $cols[$i];
        }
        $y += 24;
        foreach ($rows as $k => $row) {
            if ($k % 2) {
                $this->rect(self::L, $y, $cw, 28, [247, 248, 251]);
            }
            $x = self::L;
            foreach ($row as $i => $v) {
                if ($i === 0) {
                    $this->text($x + 10, $y + 17.5, (string) $v, 'F2', 9, self::NAVY);
                } elseif ($v) {
                    $cx = $x + $cols[$i] / 2;
                    $this->circle($cx, $y + 14, 7.5, [38, 191, 148], .16);
                    $this->stroke([[$cx - 3.2, $y + 14.2], [$cx - 0.9, $y + 16.6], [$cx + 3.4, $y + 11.6]], [26, 158, 120], 1.3);
                } else {
                    $this->rect($x + $cols[$i] / 2 - 4, $y + 14, 8, 0.8, [195, 201, 212]);
                }
                $x += $cols[$i];
            }
            $this->rect(self::L, $y + 28, $cw, 0.5, self::LINE);
            $y += 28;
        }
    }

    private function chapter(int $n, array $s): void
    {
        $this->chapterTitle = Guide::plain($s['title']);
        $this->newPage('content', $this->chapterTitle);
        $this->chapterPages[$n] = $this->cur;
        $this->outline[] = [sprintf('%02d. ', $n) . $this->chapterTitle, $this->cur];

        // Carton titre
        $big = sprintf('%02d', $n);
        $this->y = $this->titleCard('CHAPITRE ' . $big . '   ·   ' . mb_strtoupper($this->permLabel($s['perm'] ?? null)), $this->chapterTitle, Guide::plain($s['lead'] ?? ''), $big);

        if (!empty($s['intro'])) {
            $this->paragraph(Guide::runs($s['intro']), self::L, self::W - self::L - self::R, 10.2, 16.5, self::INK, true);
            $this->y += 8;
        }
        if (!empty($s['steps'])) {
            $this->h2('Pas à pas');
            foreach ($s['steps'] as $i => $step) {
                $lines = $this->wrap(Guide::runs($step), 9.8, self::W - self::L - self::R - 28);
                $this->need(min(count($lines), 3) * 15.5 + 4);
                $top = $this->y;
                $this->rect(self::L, $top + 1, 17, 17, $i % 2 ? self::BLUE : self::NAVY);
                $num = (string) ($i + 1);
                $this->text(self::L + 8.5 - $this->width($num, 'F2', 8.5) / 2, $top + 12.6, $num, 'F2', 8.5, [255, 255, 255]);
                $this->drawLines($lines, self::L + 28, self::W - self::L - self::R - 28, 9.8, 15.5, self::INK, false, 3);
                $this->y += 7;
            }
            $this->y += 4;
        }
        if (!empty($s['table'])) {
            $this->table($s['table']);
        }
        if (!empty($s['shots'])) {
            $this->h2('En images', $this->figureHeight($s['shots'][0][0]) + 40);
            foreach ($s['shots'] as $k => [$file, $caption]) {
                $this->figure($file, 'Figure ' . $n . '.' . ($k + 1), $caption);
            }
        }
        foreach ($s['tips'] ?? [] as $tip) {
            $this->callout('À SAVOIR', $tip, self::BLUE, [238, 242, 253]);
        }
        foreach ($s['warn'] ?? [] as $warn) {
            $this->callout('ATTENTION', $warn, self::RED, [253, 239, 240]);
        }
        if (!empty($s['faq'])) {
            foreach ($s['faq'] as $q => $a) {
                $ql = $this->wrap([[$q, true, false]], 10.5, self::W - self::L - self::R - 14);
                $al = $this->wrap(Guide::runs($a), 9.5, self::W - self::L - self::R - 14);
                $h = count($ql) * 16 + count($al) * 15 + 18;
                $this->need($h);
                $this->rect(self::L, $this->y + 2, 2.2, count($ql) * 16 + count($al) * 15 + 2, self::BLUE);
                $this->drawLines($ql, self::L + 14, self::W - self::L - self::R - 14, 10.5, 16, self::NAVY, false, 2);
                $this->y += 2;
                $this->drawLines($al, self::L + 14, self::W - self::L - self::R - 14, 9.5, 15, self::MUTED, false, 0);
                $this->y += 16;
            }
        }
    }

    private function closing(): void
    {
        $this->newPage('closing', $this->doc->title);
        $this->rect(0, 0, self::W, self::H, self::DEEP);
        $this->circle(-60, self::H - 160, 260, self::BLUE, .20);
        $this->circle(self::W - 40, 120, 160, self::RED, .12);
        $this->filmStrip(0);
        $this->filmStrip(self::H - 27);
        $cx = self::W / 2;
        $this->logo($cx - 26, 300, 2.0);
        $t = 'Cinégest';
        $w = $this->width($t, 'F2', 30, -0.4) + $this->width('.', 'F2', 30);
        $this->text($cx - $w / 2, 400, $t, 'F2', 30, [255, 255, 255], -0.4);
        $this->text($cx - $w / 2 + $this->width($t, 'F2', 30, -0.4), 400, '.', 'F2', 30, self::RED);
        $this->centered(428, 'Besoin d\'aide ? Contactez l\'administrateur de la plateforme.', 'F1', 10, [201, 206, 219]);
        $this->rect($cx - 20, 446, 40, 1.5, self::RED);
        $this->centered(470, $this->doc->title . ' — version ' . Guide::VERSION . ' — ' . $this->doc->date(), 'F1', 8, [142, 155, 191]);
    }

    // ==================================================================
    //  Blocs de contenu
    // ==================================================================

    private function pageTitle(string $kicker, string $title, string $banner, string $intro = ''): float
    {
        if ($intro === '') {
            $intro = $banner;
        }
        $y = $this->titleCard($kicker, $title, '');
        $this->y = $y;
        $this->paragraph([[$intro, false, false]], self::L, self::W - self::L - self::R - 40, 9.5, 15.5, self::MUTED);
        return $this->y + 14;
    }

    private function h2(string $text, float $keep = 60): void
    {
        $this->need($keep);
        $this->y += 8;
        $this->rect(self::L, $this->y, 3, 11, self::RED);
        $this->text(self::L + 11, $this->y + 9, mb_strtoupper($text), 'F2', 8, self::NAVY, 1.3);
        $this->y += 24;
    }

    private function table(array $t): void
    {
        $cw = self::W - self::L - self::R;
        $n = count($t['head']);
        $cols = match (true) {
            $n === 1 => [$cw],
            $n === 2 => [170, $cw - 170],
            default  => array_merge([150], array_fill(0, $n - 1, ($cw - 150) / ($n - 1))),
        };
        $this->need(26 + 2 * 26);
        $this->y += 4;
        $this->rect(self::L, $this->y, $cw, 22, self::NAVY);
        $x = self::L;
        foreach ($t['head'] as $i => $h) {
            $this->text($x + 10, $this->y + 14.2, mb_strtoupper($h), 'F2', 6.8, [255, 255, 255], 0.8);
            $x += $cols[$i];
        }
        $this->y += 22;
        foreach ($t['rows'] as $k => $row) {
            $cells = [];
            $hMax = 0;
            foreach ($row as $i => $v) {
                $first = $i === 0 && count($cols) > 1;
                $lines = $this->wrap($first ? [[$v, true, str_starts_with($v, 'php ')]] : Guide::runs($v), 8.8, $cols[$i] - 20);
                $cells[] = $lines;
                $hMax = max($hMax, count($lines) * 13.5);
            }
            $rowH = $hMax + 12;
            $this->need($rowH);
            if ($k % 2) {
                $this->rect(self::L, $this->y, $cw, $rowH, [247, 248, 251]);
            }
            $x = self::L;
            $top = $this->y;
            foreach ($cells as $i => $lines) {
                $this->y = $top + 3;
                $this->drawLines($lines, $x + 10, $cols[$i] - 20, 8.8, 13.5, $i === 0 && count($cols) > 1 ? self::NAVY : self::INK, false, 6);
                $x += $cols[$i];
            }
            $this->y = $top + $rowH;
            $this->rect(self::L, $this->y, $cw, 0.5, self::LINE);
        }
        $this->y += 16;
    }

    private function figure(string $file, string $label, string $caption): void
    {
        if (!is_file(GuideDocument::imagePath($file))) {
            return;
        }
        [$iw, $ih] = $this->registerImage($file);
        $cw = self::W - self::L - self::R;
        $w = $cw;
        // Les captures de code ont déjà leur fenêtre d'éditeur : pas de barre de navigateur, et plus de hauteur pour rester lisibles.
        $code = str_starts_with($file, 'code-');
        $bar = $code ? 0 : 14;
        $h = $w * $ih / $iw;
        $maxH = $code ? 420 : 262;
        if ($h > $maxH) {
            $h = $maxH;
            $w = $h * $iw / $ih;
        }
        $this->need($h + $bar + 34);
        $x = self::L + ($cw - $w) / 2;
        $y = $this->y;
        // Ombre, barre de navigateur, capture
        if (!$code) {
            $this->rect($x + 3, $y + 6, $w, $h + $bar, [16, 21, 34], .07);
            $this->rect($x, $y, $w, $bar, [238, 240, 245]);
            foreach ([[255, 97, 89], [255, 189, 46], [40, 201, 65]] as $i => $c) {
                $this->circle($x + 8 + $i * 7.5, $y + $bar / 2, 2.3, $c);
            }
            $this->rect($x + 34, $y + 3.5, 62, 7, [255, 255, 255]);
            $this->text($x + 39, $y + 9, 'cinegest', 'F1', 5, [134, 146, 166]);
        }
        $this->image($file, $x, $y + $bar, $w, $h);
        if (!$code) {
            $this->strokeRect($x, $y, $w, $h + $bar, [213, 218, 229], 0.6);
        }
        $this->y = $y + $bar + $h + 17;
        $tw = $this->width($label . '   ', 'F2', 7.5) + $this->width($caption, 'F1', 7.5);
        $cx = self::L + ($cw - $tw) / 2;
        $this->text($cx, $this->y, $label, 'F2', 7.5, self::BLUE);
        $this->text($cx + $this->width($label . '   ', 'F2', 7.5), $this->y, $caption, 'F1', 7.5, self::MUTED);
        $this->y += 20;
    }

    private function figureHeight(string $file): float
    {
        [$iw, $ih] = $this->registerImage($file);
        $code = str_starts_with($file, 'code-');
        return min($code ? 420 : 262, (self::W - self::L - self::R) * $ih / $iw) + ($code ? 0 : 14) + 34;
    }

    private function callout(string $label, string $text, array $color, array $fill): void
    {
        $cw = self::W - self::L - self::R;
        $lines = $this->wrap(Guide::runs($text), 9.4, $cw - 32);
        $h = 18 + count($lines) * 14.5 + 12;
        $this->need($h + 8);
        $top = $this->y;
        $this->rect(self::L, $top, $cw, $h, $fill);
        $this->rect(self::L, $top, 2.6, $h, $color);
        $this->text(self::L + 16, $top + 15, $label, 'F2', 6.5, $color, 1.6);
        $this->y = $top + 20;
        $this->drawLines($lines, self::L + 16, $cw - 32, 9.4, 14.5, self::INK, false, 3);
        $this->y = $top + $h + 8;
    }

    // ==================================================================
    //  Texte
    // ==================================================================

    /** @param array<int, array{0: string, 1: bool, 2: bool}> $runs */
    private function paragraph(array $runs, float $x, float $w, float $size, float $leading, array $color, bool $justify = false): void
    {
        $this->drawLines($this->wrap($runs, $size, $w), $x, $w, $size, $leading, $color, $justify, 0);
    }

    /** Découpe des segments (texte, gras, code) en lignes. */
    private function wrap(array $runs, float $size, float $maxW): array
    {
        $words = [];
        foreach ($runs as [$text, $bold, $code]) {
            foreach (preg_split('/(?<= )/u', $text) as $tok) {
                if ($tok !== '') {
                    $words[] = [$tok, $bold ? 'F2' : 'F1', $code];
                }
            }
        }
        $lines = [];
        $line = [];
        $lw = 0;
        foreach ($words as $wd) {
            $ww = $this->width(rtrim($wd[0]), $wd[1], $size);
            if ($line && $lw + $ww > $maxW) {
                $lines[] = $line;
                $line = [];
                $lw = 0;
                $wd[0] = ltrim($wd[0]);
            }
            $line[] = $wd;
            $lw += $this->width($wd[0], $wd[1], $size);
        }
        if ($line) {
            $lines[] = $line;
        }
        return $lines;
    }

    private function drawLines(array $lines, float $x, float $w, float $size, float $leading, array $color, bool $justify, float $offset): void
    {
        $count = count($lines);
        foreach ($lines as $li => $line) {
            $this->need($leading);
            $baseline = $this->y + $offset + $size;
            // Regroupe les mots consécutifs de même style
            $segs = [];
            foreach ($line as [$t, $f, $code]) {
                $k = count($segs) - 1;
                if ($k >= 0 && $segs[$k][1] === $f && $segs[$k][2] === $code) {
                    $segs[$k][0] .= $t;
                } else {
                    $segs[] = [$t, $f, $code];
                }
            }
            $last = count($segs) - 1;
            $segs[$last][0] = rtrim($segs[$last][0]);
            $tw = 0;
            $spaces = 0;
            foreach ($segs as [$t, $f]) {
                $tw += $this->width($t, $f, $size);
                $spaces += substr_count($t, ' ');
            }
            $ws = ($justify && $li < $count - 1 && $spaces > 0 && $w - $tw < $w * .25) ? ($w - $tw) / $spaces : 0;
            $cx = $x;
            foreach ($segs as [$t, $f, $code]) {
                $col = $code ? [180, 35, 42] : ($f === 'F2' ? self::NAVY : $color);
                if ($code) {
                    $cwid = $this->width($t, $f, $size);
                    $this->rect($cx - 1.5, $baseline - $size * .82, $cwid + 3, $size * 1.12, [241, 243, 248]);
                }
                $this->text($cx, $baseline, $t, $f, $size, $col, 0, $ws);
                $cx += $this->width($t, $f, $size) + $ws * substr_count($t, ' ');
            }
            $this->y += $leading;
        }
    }

    private function wrapPlain(string $text, string $font, float $size, float $maxW, float $tc = 0): array
    {
        $lines = [];
        $cur = '';
        foreach (explode(' ', $text) as $word) {
            $try = $cur === '' ? $word : $cur . ' ' . $word;
            if ($cur !== '' && $this->width($try, $font, $size, $tc) > $maxW) {
                $lines[] = $cur;
                $cur = $word;
            } else {
                $cur = $try;
            }
        }
        if ($cur !== '') {
            $lines[] = $cur;
        }
        return $lines;
    }

    private function width(string $text, string $font, float $size, float $tc = 0): float
    {
        $bytes = self::enc($text);
        $w = 0;
        $widths = $this->fonts[$font]->widths;
        $len = strlen($bytes);
        for ($i = 0; $i < $len; $i++) {
            $w += $widths[ord($bytes[$i])] ?? 500;
        }
        return $w * $size / 1000 + $tc * $len;
    }

    private function centered(float $y, string $text, string $font, float $size, array $color): void
    {
        $this->text((self::W - $this->width($text, $font, $size)) / 2, $y, $text, $font, $size, $color);
    }

    // ==================================================================
    //  Primitives graphiques (coordonnées depuis le haut de la page)
    // ==================================================================

    private function text(float $x, float $y, string $text, string $font, float $size, array $color, float $tc = 0, float $tw = 0): void
    {
        if ($text === '') {
            return;
        }
        $this->out(sprintf('BT %s /%s %.2F Tf %.2F Tc %.2F Tw 1 0 0 1 %.2F %.2F Tm (%s) Tj ET',
            self::rgb($color, 'rg'), $font, $size, $tc, $tw, $x, self::H - $y, self::esc(self::enc($text))));
    }

    private function rect(float $x, float $y, float $w, float $h, array $color, float $alpha = 1): void
    {
        if ($w <= 0 || $h <= 0) {
            return;
        }
        $gs = $alpha < 1 ? '/' . $this->alpha($alpha) . ' gs ' : '';
        $this->out(sprintf('q %s%s %.2F %.2F %.2F %.2F re f Q', $gs, self::rgb($color, 'rg'), $x, self::H - $y - $h, $w, $h));
    }

    /** Rectangle en coordonnées locales (après transformation), origine en bas à gauche. */
    private function rectAbs(float $x, float $y, float $w, float $h, array $color, float $alpha = 1): void
    {
        $gs = $alpha < 1 ? '/' . $this->alpha($alpha) . ' gs ' : '';
        $this->out(sprintf('q %s%s %.2F %.2F %.2F %.2F re f Q', $gs, self::rgb($color, 'rg'), $x, $y, $w, $h));
    }

    private function strokeRect(float $x, float $y, float $w, float $h, array $color, float $lw): void
    {
        $this->out(sprintf('q %s %.2F w %.2F %.2F %.2F %.2F re S Q', self::rgb($color, 'RG'), $lw, $x, self::H - $y - $h, $w, $h));
    }

    private function circle(float $cx, float $cy, float $r, array $color, float $alpha = 1): void
    {
        $k = 0.5523 * $r;
        $y = self::H - $cy;
        $gs = $alpha < 1 ? '/' . $this->alpha($alpha) . ' gs ' : '';
        $this->out(sprintf('q %s%s %.2F %.2F m %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c f Q',
            $gs, self::rgb($color, 'rg'),
            $cx + $r, $y,
            $cx + $r, $y + $k, $cx + $k, $y + $r, $cx, $y + $r,
            $cx - $k, $y + $r, $cx - $r, $y + $k, $cx - $r, $y,
            $cx - $r, $y - $k, $cx - $k, $y - $r, $cx, $y - $r,
            $cx + $k, $y - $r, $cx + $r, $y - $k, $cx + $r, $y));
    }

    private function poly(array $pts, array $color): void
    {
        $path = '';
        foreach ($pts as $i => [$x, $y]) {
            $path .= sprintf('%.2F %.2F %s ', $x, self::H - $y, $i ? 'l' : 'm');
        }
        $this->out('q ' . self::rgb($color, 'rg') . ' ' . $path . 'h f Q');
    }

    private function stroke(array $pts, array $color, float $lw): void
    {
        $path = '';
        foreach ($pts as $i => [$x, $y]) {
            $path .= sprintf('%.2F %.2F %s ', $x, self::H - $y, $i ? 'l' : 'm');
        }
        $this->out(sprintf('q %s %.2F w 1 J 1 j %sS Q', self::rgb($color, 'RG'), $lw, $path));
    }

    /** Exécute un dessin dans un repère tourné, d'origine (x, y) (coin inférieur gauche, depuis le haut). */
    private function rotated(float $x, float $y, float $deg, callable $draw): void
    {
        $a = deg2rad($deg);
        $this->out(sprintf('q %.5F %.5F %.5F %.5F %.2F %.2F cm', cos($a), sin($a), -sin($a), cos($a), $x, self::H - $y));
        $draw();
        $this->out('Q');
    }

    private function image(string $file, float $x, float $y, float $w, float $h): void
    {
        $this->registerImage($file);
        $this->out(sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q', $w, $h, $x, self::H - $y - $h, $this->images[$file][0]));
    }

    private function registerImage(string $file): array
    {
        if (!isset($this->images[$file])) {
            $size = getimagesize(GuideDocument::imagePath($file)) ?: [1280, 800];
            $this->images[$file] = ['Im' . (count($this->images) + 1), $size[0], $size[1], ($size['channels'] ?? 3) === 1 ? 'DeviceGray' : 'DeviceRGB'];
        }
        return [$this->images[$file][1], $this->images[$file][2]];
    }

    private function alpha(float $a): string
    {
        $key = 'A' . (int) round($a * 100);
        $this->alphas[$key] = $a;
        return $key;
    }

    private function out(string $s): void
    {
        $this->pages[$this->cur]['s'] .= $s . "\n";
    }

    // ==================================================================
    //  Pagination
    // ==================================================================

    private function newPage(string $kind, string $chapter): void
    {
        $this->pages[] = ['s' => '', 'kind' => $kind, 'chapter' => $chapter, 'links' => []];
        $this->cur = count($this->pages) - 1;
        $this->y = self::TOP;
    }

    private function need(float $h): void
    {
        if ($this->y + $h > self::BOTTOM) {
            $this->newPage('content', $this->chapterTitle);
            $this->y = self::TOP + 4;
        }
    }

    /** En-têtes et pieds de page, une fois le nombre de pages connu. */
    private function decorate(): void
    {
        $total = count($this->pages);
        foreach ($this->pages as $i => $p) {
            if ($p['kind'] === 'cover') {
                continue;
            }
            $this->cur = $i;
            if ($p['kind'] === 'closing') {
                continue;
            }
            if (empty($p['card'])) {
            $this->text(self::L, 46, 'CINÉGEST', 'F2', 6.8, self::NAVY, 1.6);
            $this->text(self::L + $this->width('CINÉGEST', 'F2', 6.8, 1.6), 46, '.', 'F2', 6.8, self::RED);
            $right = $p['chapter'] !== '' ? $p['chapter'] : $this->doc->title;
            $this->text(self::W - self::R - $this->width($right, 'F1', 7), 46, $right, 'F1', 7, self::MUTED);
            $this->rect(self::L, 54, self::W - self::L - self::R, 0.5, self::LINE);
            }
            $foot = $this->doc->title . '  ·  ' . $this->doc->date();
            $this->text(self::L, 808, $foot, 'F1', 6.8, [160, 167, 182]);
            $num = sprintf('%02d', $i + 1);
            $tot = ' / ' . sprintf('%02d', $total);
            $nw = $this->width($num, 'F2', 8);
            $tw = $this->width($tot, 'F1', 7);
            $this->rect(self::W - self::R - $nw - $tw - 10, 803.2, 4, 4, self::RED);
            $this->text(self::W - self::R - $nw - $tw, 808, $num, 'F2', 8, self::NAVY);
            $this->text(self::W - self::R - $tw, 808, $tot, 'F1', 7, [160, 167, 182]);
        }
    }

    // ==================================================================
    //  Assemblage du fichier PDF
    // ==================================================================

    private function assemble(): string
    {
        $objs = [];
        $add = static function (string $body) use (&$objs): int {
            $objs[] = $body;
            return count($objs);
        };
        $stream = static fn (string $dict, string $data): string => '<<' . $dict . ' /Length ' . strlen($data) . '>>' . "\nstream\n" . $data . "\nendstream";

        $catalog = $add('');
        $pagesId = $add('');

        // Polices
        $fontRefs = [];
        $names = ['F1' => 'Poppins-Regular', 'F2' => 'Poppins-SemiBold'];
        foreach ($this->fonts as $key => $tt) {
            $file = gzcompress($tt->data, 6);
            $ff = $add($stream('/Filter /FlateDecode /Length1 ' . strlen($tt->data), $file));
            $fd = $add(sprintf('<</Type /FontDescriptor /FontName /%s /Flags 32 /FontBBox [%d %d %d %d] /ItalicAngle %.2F /Ascent %d /Descent %d /CapHeight %d /StemV %d /FontFile2 %d 0 R>>',
                $names[$key], $tt->bbox[0], $tt->bbox[1], $tt->bbox[2], $tt->bbox[3], $tt->italicAngle, $tt->ascent, $tt->descent, $tt->capHeight, $key === 'F2' ? 120 : 80, $ff));
            $widths = implode(' ', array_slice($tt->widths, 32, 224));
            $fontRefs[$key] = $add(sprintf('<</Type /Font /Subtype /TrueType /BaseFont /%s /FirstChar 32 /LastChar 255 /Widths [%s] /Encoding /WinAnsiEncoding /FontDescriptor %d 0 R>>', $names[$key], $widths, $fd));
        }

        // Images
        $imgRefs = [];
        foreach ($this->images as $file => [$name, $w, $h, $cs]) {
            $data = (string) file_get_contents(GuideDocument::imagePath($file));
            $imgRefs[$name] = $add($stream(sprintf('/Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /%s /BitsPerComponent 8 /Filter /DCTDecode', $w, $h, $cs), $data));
        }

        $res = '/Font <<' . implode(' ', array_map(static fn ($k, $v) => "/$k $v 0 R", array_keys($fontRefs), $fontRefs)) . '>>';
        if ($imgRefs) {
            $res .= ' /XObject <<' . implode(' ', array_map(static fn ($k, $v) => "/$k $v 0 R", array_keys($imgRefs), $imgRefs)) . '>>';
        }
        if ($this->alphas) {
            $res .= ' /ExtGState <<' . implode(' ', array_map(static fn ($k, $a) => sprintf('/%s <</ca %.2F /CA %.2F>>', $k, $a, $a), array_keys($this->alphas), $this->alphas)) . '>>';
        }
        $resId = $add('<<' . $res . '>>');

        // Pages (identifiants réservés pour les liens internes)
        $pageIds = [];
        $base = count($objs);
        foreach ($this->pages as $i => $p) {
            $pageIds[$i] = $base + 1 + $i * 2;
        }
        $annotsBodies = [];
        foreach ($this->pages as $i => $p) {
            $objs[] = ''; // page
            $content = gzcompress($p['s'], 6);
            $objs[] = $stream('/Filter /FlateDecode', $content);
        }
        foreach ($this->pages as $i => $p) {
            $annots = [];
            foreach ($p['links'] as [$x1, $y1, $x2, $y2, $target]) {
                $annots[] = $add(sprintf('<</Type /Annot /Subtype /Link /Rect [%.2F %.2F %.2F %.2F] /Border [0 0 0] /Dest [%d 0 R /XYZ 0 %.2F 0]>>',
                    $x1, self::H - $y2, $x2, self::H - $y1, $pageIds[$target], self::H));
            }
            $objs[$pageIds[$i] - 1] = sprintf('<</Type /Page /Parent %d 0 R /MediaBox [0 0 %.2F %.2F] /Resources %d 0 R /Contents %d 0 R%s>>',
                $pagesId, self::W, self::H, $resId, $pageIds[$i] + 1, $annots ? ' /Annots [' . implode(' ', array_map(static fn ($a) => "$a 0 R", $annots)) . ']' : '');
        }
        $objs[$pagesId - 1] = sprintf('<</Type /Pages /Kids [%s] /Count %d>>', implode(' ', array_map(static fn ($id) => "$id 0 R", $pageIds)), count($pageIds));

        // Signets
        $outlineId = $add('');
        $itemIds = [];
        foreach ($this->outline as $k => $_) {
            $itemIds[$k] = $add('');
        }
        foreach ($this->outline as $k => [$title, $page]) {
            $objs[$itemIds[$k] - 1] = sprintf('<</Title %s /Parent %d 0 R%s%s /Dest [%d 0 R /XYZ 0 %.2F 0]>>',
                self::utf16($title), $outlineId,
                $k > 0 ? ' /Prev ' . $itemIds[$k - 1] . ' 0 R' : '',
                isset($itemIds[$k + 1]) ? ' /Next ' . $itemIds[$k + 1] . ' 0 R' : '',
                $pageIds[$page], self::H);
        }
        $objs[$outlineId - 1] = $itemIds
            ? sprintf('<</Type /Outlines /First %d 0 R /Last %d 0 R /Count %d>>', reset($itemIds), end($itemIds), count($itemIds))
            : '<</Type /Outlines /Count 0>>';

        $objs[$catalog - 1] = sprintf('<</Type /Catalog /Pages %d 0 R /Outlines %d 0 R /PageMode /UseOutlines /Lang (fr-FR)>>', $pagesId, $outlineId);
        $info = $add(sprintf('<</Title %s /Subject %s /Author (Cinegest) /Creator (Cinegest) /Producer (Cinegest) /CreationDate (D:%s)>>',
            self::utf16($this->doc->title . ' — Cinégest'), self::utf16($this->doc->subtitle), date('YmdHis')));

        $pdf = "%PDF-1.5\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objs as $i => $body) {
            $offsets[$i] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }
        $pdf .= "trailer\n<</Size " . (count($objs) + 1) . " /Root $catalog 0 R /Info $info 0 R>>\nstartxref\n$xref\n%%EOF\n";
        return $pdf;
    }

    // ==================================================================
    //  Utilitaires
    // ==================================================================

    private function permLabel(?string $perm): string
    {
        if ($perm === null) {
            return $this->doc->kind === 'member' ? 'Tous les membres' : 'Tous les profils';
        }
        return $perm === 'super' ? 'Super administrateur' : 'Selon les droits du profil';
    }

    /** UTF-8 → Windows-1252 (caractères absents remplacés). */
    private static function enc(string $text): string
    {
        static $cache = [];
        if (isset($cache[$text])) {
            return $cache[$text];
        }
        $t = strtr($text, ['→' => '›', '←' => '‹', "\u{202F}" => ' ', "\u{2009}" => ' ', '✓' => 'v', '≡' => '=']);
        $out = @mb_convert_encoding($t, 'Windows-1252', 'UTF-8');
        return $cache[$text] = is_string($out) ? $out : $t;
    }

    private static function esc(string $s): string
    {
        return strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '\\r', "\n" => ' ']);
    }

    private static function utf16(string $s): string
    {
        $u = mb_convert_encoding($s, 'UTF-16BE', 'UTF-8');
        return '<FEFF' . strtoupper(bin2hex($u)) . '>';
    }

    private static function rgb(array $c, string $op): string
    {
        return sprintf('%.3F %.3F %.3F %s', $c[0] / 255, $c[1] / 255, $c[2] / 255, $op);
    }
}
