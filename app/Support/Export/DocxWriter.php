<?php

declare(strict_types=1);

namespace App\Support\Export;

use App\Support\Guide;

/**
 * Génère un guide au format Word (.docx, Office Open XML) sans bibliothèque externe :
 * page de garde pleine page, sommaire cliquable, tableau des droits, chapitres illustrés.
 */
final class DocxWriter
{
    private const NAVY = '101522';
    private const INK = '333A4A';
    private const MUTED = '6B7385';
    private const BLUE = '3461E8';
    private const RED = 'E5484D';
    private const LINE = 'E2E6EE';
    private const FONT = 'Calibri';

    private const PAGE_W = 11906;   // A4, en twips
    private const PAGE_H = 16838;
    private const MARGIN = 1134;    // 2 cm
    private const CONTENT_W = 9638; // PAGE_W - 2 marges

    private array $images = [];     // fichier => [rId, chemin dans l'archive, largeur, hauteur]
    private int $docPr = 1;
    private int $bookmark = 1;
    private int $figure = 0;

    public function __construct(private GuideDocument $doc)
    {
    }

    public function render(): string
    {
        $body = $this->cover() . $this->toc() . $this->rights();
        foreach ($this->doc->sections as $i => $s) {
            $body .= $this->chapter($i + 1, $s);
        }
        $body .= $this->closing();
        $body .= '<w:sectPr>' . '<w:headerReference w:type="default" r:id="rIdHeader"/><w:footerReference w:type="default" r:id="rIdFooter"/>'
            . '<w:pgSz w:w="' . self::PAGE_W . '" w:h="' . self::PAGE_H . '"/>'
            . '<w:pgMar w:top="1531" w:right="' . self::MARGIN . '" w:bottom="1247" w:left="' . self::MARGIN . '" w:header="624" w:footer="567" w:gutter="0"/>'
            . '<w:pgNumType w:start="2"/></w:sectPr>';

        $zip = new Zip();
        $zip->add('[Content_Types].xml', $this->contentTypes());
        $zip->add('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/></Relationships>');
        $zip->add('docProps/core.xml', $this->core());
        $zip->add('docProps/app.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Application>Cinégest</Application><Company>Cinégest</Company></Properties>');
        // Ordre imposé par le schéma : tblBorders avant tblLayout
        $body = (string) preg_replace('#<w:tblLayout w:type="fixed"/>(<w:tblBorders>.*?</w:tblBorders>)#', '$1<w:tblLayout w:type="fixed"/>', $body);
        $zip->add('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"'
            . ' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
            . ' xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><w:body>' . $body . '</w:body></w:document>');
        $zip->add('word/styles.xml', $this->styles());
        $zip->add('word/settings.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:settings xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:updateFields w:val="true"/><w:defaultTabStop w:val="708"/><w:characterSpacingControl w:val="doNotCompress"/><w:compat><w:compatSetting w:name="compatibilityMode" w:uri="http://schemas.microsoft.com/office/word" w:val="15"/></w:compat></w:settings>');
        $zip->add('word/header1.xml', $this->header());
        $zip->add('word/footer1.xml', $this->footer());
        $zip->add('word/_rels/document.xml.rels', $this->documentRels());
        foreach ($this->images as $file => $img) {
            $zip->add('word/' . $img[1], (string) file_get_contents(GuideDocument::imagePath($file)), false);
        }
        return $zip->output();
    }

    // ------------------------------------------------------------------
    //  Pages
    // ------------------------------------------------------------------

    private function cover(): string
    {
        $d = $this->doc;
        $E = 12700;
        $bg = $this->anchor('art/cover-bg', 0, 0, (int) (595.28 * $E), (int) (841.89 * $E));

        // Capture inclinée (cadre blanc, ombre)
        $shot = '';
        $path = GuideDocument::imagePath($d->cover);
        if (is_file($path)) {
            [$iw, $ih] = getimagesize($path) ?: [1280, 880];
            $w = 336 * $E;
            $h = (int) ($w * $ih / $iw);
            $shot = $this->anchor($d->cover, (int) ((595.28 - 336 - 50) * $E), (int) (452 * $E), $w, $h, ['rot' => -4, 'front' => true, 'frame' => true]);
        }

        $out = '<w:p><w:pPr><w:spacing w:before="0" w:after="0"/></w:pPr>' . $bg . $shot
            . $this->r('Cinégest', ['b' => true, 'color' => 'FFFFFF', 'sz' => 30, 'spacing' => -10]) . $this->r('.', ['b' => true, 'color' => self::RED, 'sz' => 30])
            . $this->r('   PRODUCTION SUITE', ['color' => '8E9BBF', 'sz' => 13, 'spacing' => 40]) . '</w:p>'
            . $this->p($this->r('GUIDE D\'UTILISATION', ['b' => true, 'color' => 'FF8A8E', 'sz' => 15, 'spacing' => 60]), ['before' => 2200, 'after' => 160])
            . $this->p($this->r($d->title, ['b' => true, 'color' => 'FFFFFF', 'sz' => 76, 'spacing' => -20]), ['after' => 140, 'line' => 228, 'right' => 2000])
            . $this->p($this->r($d->subtitle, ['color' => 'AFC0FF', 'sz' => 28]), ['after' => 220])
            . '<w:p><w:pPr><w:pBdr><w:bottom w:val="single" w:sz="18" w:space="1" w:color="' . self::RED . '"/></w:pBdr><w:spacing w:after="260"/><w:ind w:right="8800"/></w:pPr></w:p>'
            . $this->p($this->r($d->description, ['color' => 'C9CEDB', 'sz' => 20]), ['after' => 0, 'line' => 320, 'right' => 3000]);

        // Clap (tableau flottant positionné sur la page)
        $cells = [['PRODUCTION', 'Cinégest'], ['GUIDE', $d->title], ['DESTINATAIRES', $d->audience()], ['ÉDITION', ucfirst($d->date()) . '  ·  ' . count($d->sections) . ' chapitres']];
        $half = intdiv(self::CONTENT_W, 2);
        $b = '<w:tcBorders><w:top w:val="single" w:sz="6" w:color="FFFFFF"/><w:left w:val="single" w:sz="6" w:color="FFFFFF"/><w:bottom w:val="single" w:sz="6" w:color="FFFFFF"/><w:right w:val="single" w:sz="6" w:color="FFFFFF"/></w:tcBorders>';
        $rows = '<w:tr><w:trPr><w:trHeight w:val="400" w:hRule="exact"/></w:trPr><w:tc><w:tcPr><w:tcW w:w="' . self::CONTENT_W . '" w:type="dxa"/><w:gridSpan w:val="2"/><w:tcMar><w:left w:w="0" w:type="dxa"/><w:right w:w="0" w:type="dxa"/></w:tcMar></w:tcPr>'
            . '<w:p><w:pPr><w:spacing w:before="0" w:after="0"/></w:pPr>' . $this->image('art/slate-bar', self::CONTENT_W, ['plain' => true]) . '</w:p></w:tc></w:tr>';
        foreach (array_chunk($cells, 2) as $pair) {
            $rows .= '<w:tr><w:trPr><w:trHeight w:val="600" w:hRule="exact"/></w:trPr>';
            foreach ($pair as [$k, $v]) {
                $rows .= '<w:tc><w:tcPr><w:tcW w:w="' . $half . '" w:type="dxa"/>' . $b . '<w:vAlign w:val="center"/></w:tcPr>'
                    . $this->p($this->r($k, ['b' => true, 'color' => '8E9BBF', 'sz' => 11, 'spacing' => 30]), ['after' => 20])
                    . $this->p($this->r($v, ['color' => 'FFFFFF', 'sz' => 18]), ['after' => 0]) . '</w:tc>';
            }
            $rows .= '</w:tr>';
        }
        $out .= '<w:tbl><w:tblPr><w:tblpPr w:leftFromText="0" w:rightFromText="0" w:vertAnchor="page" w:horzAnchor="page" w:tblpX="' . self::MARGIN . '" w:tblpY="14240"/>'
            . '<w:tblW w:w="' . self::CONTENT_W . '" w:type="dxa"/><w:tblLayout w:type="fixed"/><w:tblBorders>' . $this->noBorders() . '</w:tblBorders>'
            . '<w:tblCellMar><w:top w:w="0" w:type="dxa"/><w:left w:w="200" w:type="dxa"/><w:bottom w:w="0" w:type="dxa"/><w:right w:w="120" w:type="dxa"/></w:tblCellMar></w:tblPr>'
            . '<w:tblGrid><w:gridCol w:w="' . $half . '"/><w:gridCol w:w="' . (self::CONTENT_W - $half) . '"/></w:tblGrid>' . $rows . '</w:tbl>';

        return $out . '<w:p><w:pPr><w:spacing w:before="0" w:after="0" w:line="20" w:lineRule="exact"/><w:rPr><w:sz w:val="2"/></w:rPr>'
            . '<w:sectPr><w:pgSz w:w="' . self::PAGE_W . '" w:h="' . self::PAGE_H . '"/><w:pgMar w:top="1250" w:right="' . self::MARGIN . '" w:bottom="0" w:left="' . self::MARGIN . '" w:header="0" w:footer="0" w:gutter="0"/></w:sectPr></w:pPr></w:p>';
    }

    /** Carton titre bleu nuit en haut de page (sommaire, droits, chapitres). */
    private function card(string $kicker, string $title, string $lead, bool $pageBreak, string $bookmark = ''): string
    {
        $E = 12700;
        $bg = $this->anchor('art/card-bg', 0, 0, (int) (595.28 * $E), (int) (233 * $E));
        $bm = $bmEnd = '';
        if ($bookmark !== '') {
            $id = $this->bookmark++;
            $bm = '<w:bookmarkStart w:id="' . $id . '" w:name="' . $bookmark . '"/>';
            $bmEnd = '<w:bookmarkEnd w:id="' . $id . '"/>';
        }
        $lines = max(1, (int) ceil(mb_strlen($title) / 30));
        // Hauteur occupée : en-tête de page 76 pt ; carton titre jusqu'à 263 pt
        $used = 180 + 200 + $lines * 620 + ($lead !== '' ? 380 : 0);
        $spacer = max(200, 5260 - 1531 - $used);
        return '<w:p><w:pPr>' . ($pageBreak ? '<w:pageBreakBefore/>' : '') . '<w:spacing w:before="180" w:after="0" w:line="200" w:lineRule="exact"/></w:pPr>' . $bm . $bg . $bmEnd
            . $this->r($kicker, ['b' => true, 'color' => 'FF8A8E', 'sz' => 15, 'spacing' => 60]) . '</w:p>'
            . '<w:p><w:pPr><w:pStyle w:val="Heading1"/><w:spacing w:before="200" w:after="0" w:line="620" w:lineRule="exact"/><w:ind w:right="2600"/></w:pPr>'
            . $this->r($title, ['color' => 'FFFFFF']) . '</w:p>'
            . ($lead !== '' ? $this->p($this->r($lead, ['color' => 'AFC0FF', 'sz' => 22]), ['before' => 80, 'after' => 0, 'line' => 300]) : '')
            . '<w:p><w:pPr><w:spacing w:before="0" w:after="0" w:line="' . $spacer . '" w:lineRule="exact"/></w:pPr></w:p>';
    }

    /** Image ancrée sur la page, derrière le texte (coordonnées et tailles en EMU). */
    private function anchor(string $file, int $x, int $y, int $cx, int $cy, array $o = []): string
    {
        $path = GuideDocument::imagePath($file);
        if (!is_file($path)) {
            return '';
        }
        $rid = $this->register($file, $path);
        $id = $this->docPr++;
        return '<w:r><w:drawing><wp:anchor distT="0" distB="0" distL="0" distR="0" simplePos="0" relativeHeight="' . (100 + $id) . '" behindDoc="' . (empty($o['front']) ? '1' : '0') . '" locked="1" layoutInCell="0" allowOverlap="1">'
            . '<wp:simplePos x="0" y="0"/><wp:positionH relativeFrom="page"><wp:posOffset>' . $x . '</wp:posOffset></wp:positionH>'
            . '<wp:positionV relativeFrom="page"><wp:posOffset>' . $y . '</wp:posOffset></wp:positionV>'
            . '<wp:extent cx="' . $cx . '" cy="' . $cy . '"/><wp:effectExtent l="0" t="0" r="0" b="0"/><wp:wrapNone/>'
            . '<wp:docPr id="' . $id . '" name="Illustration ' . $id . '"/><wp:cNvGraphicFramePr/>'
            . '<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic>'
            . '<pic:nvPicPr><pic:cNvPr id="' . $id . '" name="' . self::x(basename($file)) . '.jpg"/><pic:cNvPicPr/></pic:nvPicPr>'
            . '<pic:blipFill><a:blip r:embed="' . $rid . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            . '<pic:spPr><a:xfrm' . (!empty($o['rot']) ? ' rot="' . (int) (($o['rot'] < 0 ? 360 + $o['rot'] : $o['rot']) * 60000) . '"' : '') . '><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom>'
            . (!empty($o['frame']) ? '<a:ln w="50800"><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill></a:ln><a:effectLst><a:outerShdw blurRad="190500" dist="127000" dir="3600000" algn="tl" rotWithShape="0"><a:srgbClr val="000000"><a:alpha val="45000"/></a:srgbClr></a:outerShdw></a:effectLst>' : '') . '</pic:spPr>'
            . '</pic:pic></a:graphicData></a:graphic></wp:anchor></w:drawing></w:r>';
    }

    private function register(string $file, string $path): string
    {
        if (!isset($this->images[$file])) {
            $size = getimagesize($path) ?: [1280, 800];
            $this->images[$file] = ['rIdImg' . count($this->images), 'media/' . basename($file) . '.jpg', $size[0], $size[1]];
        }
        return $this->images[$file][0];
    }

    /** Bandeau illustré pleine largeur (sans cadre). */
    private function banner(string $file, bool $pageBreak, string $bookmark = ''): string
    {
        $img = $this->image($file, self::CONTENT_W, ['plain' => true]);
        $bm = '';
        $bmEnd = '';
        if ($bookmark !== '') {
            $id = $this->bookmark++;
            $bm = '<w:bookmarkStart w:id="' . $id . '" w:name="' . $bookmark . '"/>';
            $bmEnd = '<w:bookmarkEnd w:id="' . $id . '"/>';
        }
        return '<w:p><w:pPr>' . ($pageBreak ? '<w:pageBreakBefore/>' : '') . '<w:spacing w:before="0" w:after="360"/></w:pPr>' . $bm . $img . $bmEnd . '</w:p>';
    }

    private function toc(): string
    {
        $out = $this->card('TABLE DES MATIÈRES', 'Sommaire', '', false)
            . $this->p($this->r('Ce guide comporte ' . count($this->doc->sections) . ' chapitres. Cliquez sur un titre pour l\'atteindre directement ; chaque chapitre suit le même déroulé : présentation, pas à pas, captures d\'écran, conseils et points d\'attention.', ['color' => self::MUTED, 'sz' => 21]), ['after' => 360, 'line' => 300]);

        $rows = '';
        $page = 3 + ($this->doc->matrix ? 1 : 0);
        foreach ($this->doc->sections as $i => $s) {
            $n = $i + 1;
            $anchor = 'chapitre' . $n;
            $badgeFill = $n % 2 ? self::NAVY : self::BLUE;
            $rows .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                . '<w:tc><w:tcPr><w:tcW w:w="820" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="' . $badgeFill . '"/><w:vAlign w:val="center"/></w:tcPr>'
                . $this->p($this->r(sprintf('%02d', $n), ['b' => true, 'color' => 'FFFFFF', 'sz' => 26]), ['align' => 'center', 'after' => 0]) . '</w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="7718" w:type="dxa"/><w:tcBorders><w:bottom w:val="single" w:sz="4" w:color="' . self::LINE . '"/></w:tcBorders><w:vAlign w:val="center"/></w:tcPr>'
                . $this->p('<w:hyperlink w:anchor="' . $anchor . '" w:history="1">' . $this->r(Guide::plain($s['title']), ['b' => true, 'color' => self::NAVY, 'sz' => 24]) . '</w:hyperlink>', ['after' => 20])
                . $this->p($this->r(Guide::plain($s['lead'] ?? ''), ['color' => self::MUTED, 'sz' => 18]), ['after' => 0]) . '</w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="1100" w:type="dxa"/><w:tcBorders><w:bottom w:val="single" w:sz="4" w:color="' . self::LINE . '"/></w:tcBorders><w:vAlign w:val="center"/></w:tcPr>'
                . $this->p($this->pageRef($anchor, (string) $page), ['align' => 'right', 'after' => 0]) . '</w:tc></w:tr>';
            $page += 1 + (int) ceil(count($s['shots']) / 2);
        }
        return $out . '<w:tbl><w:tblPr><w:tblW w:w="' . self::CONTENT_W . '" w:type="dxa"/><w:tblLayout w:type="fixed"/><w:tblBorders>' . $this->noBorders() . '</w:tblBorders>'
            . '<w:tblCellMar><w:top w:w="118" w:type="dxa"/><w:left w:w="220" w:type="dxa"/><w:bottom w:w="118" w:type="dxa"/><w:right w:w="120" w:type="dxa"/></w:tblCellMar></w:tblPr>'
            . '<w:tblGrid><w:gridCol w:w="820"/><w:gridCol w:w="7718"/><w:gridCol w:w="1100"/></w:tblGrid>' . $rows . '</w:tbl>';
    }

    private function rights(): string
    {
        if (!$this->doc->matrix) {
            return '';
        }
        $head = ['Module', 'Consulter', 'Créer', 'Modifier', 'Supprimer'];
        $rows = [];
        foreach ($this->doc->matrix as $module => $r) {
            $rows[] = [$module, $r['view'], $r['create'], $r['edit'], $r['delete']];
        }
        if ($this->doc->super) {
            $rows[] = ['Journal & historique des utilisateurs', true, false, false, false];
        }
        $widths = [3638, 1500, 1500, 1500, 1500];
        $xml = '<w:tr><w:trPr><w:tblHeader/></w:trPr>';
        foreach ($head as $i => $h) {
            $xml .= $this->cell($widths[$i], $this->p($this->r(mb_strtoupper($h), ['b' => true, 'color' => 'FFFFFF', 'sz' => 16, 'spacing' => 20]), ['align' => $i ? 'center' : 'left', 'after' => 0]), self::NAVY);
        }
        $xml .= '</w:tr>';
        foreach ($rows as $k => $row) {
            $xml .= '<w:tr>';
            foreach ($row as $i => $v) {
                $content = $i === 0
                    ? $this->r((string) $v, ['b' => true, 'color' => self::NAVY, 'sz' => 20])
                    : ($v ? $this->r('✓', ['b' => true, 'color' => '1A9E78', 'sz' => 24, 'font' => 'Segoe UI Symbol']) : $this->r('—', ['color' => 'C3C9D4', 'sz' => 20]));
                $xml .= $this->cell($widths[$i], $this->p($content, ['align' => $i ? 'center' : 'left', 'after' => 0]), $k % 2 ? 'F7F8FB' : 'FFFFFF');
            }
            $xml .= '</w:tr>';
        }
        return $this->card('VOS DROITS', 'Ce que ' . ($this->doc->kind === 'admin' ? 'vous pouvez' : 'ce profil peut') . ' faire', '', true)
            . $this->p($this->r('Le tableau ci-dessous résume les actions autorisées module par module. Les boutons correspondants n\'apparaissent dans l\'interface que si le droit est accordé ; toute action non autorisée est de toute façon refusée par le serveur.', ['color' => self::MUTED, 'sz' => 21]), ['after' => 300, 'line' => 300])
            . $this->table($widths, $xml, true);
    }

    private function chapter(int $n, array $s): string
    {
        $anchor = 'chapitre' . $n;
        $out = $this->card('CHAPITRE ' . sprintf('%02d', $n) . '   ·   ' . mb_strtoupper($this->permLabel($s['perm'] ?? null)), Guide::plain($s['title']), Guide::plain($s['lead'] ?? ''), true, $anchor);

        if (!empty($s['intro'])) {
            $out .= $this->p($this->md($s['intro'], 22), ['after' => 240, 'line' => 312, 'align' => 'both']);
        }
        if (!empty($s['steps'])) {
            $out .= $this->h2('Pas à pas') . $this->steps($s['steps']);
        }
        if (!empty($s['table'])) {
            $out .= $this->dataTable($s['table']);
        }
        if (!empty($s['shots'])) {
            $out .= $this->h2('En images');
            foreach ($s['shots'] as [$file, $caption]) {
                $this->figure++;
                $out .= $this->p($this->image($file, self::CONTENT_W - 300), ['align' => 'center', 'after' => 100, 'keepNext' => true])
                    . $this->p($this->r('Figure ' . $n . '.' . $this->figure . '  ', ['b' => true, 'color' => self::BLUE, 'sz' => 17]) . $this->r($caption, ['i' => true, 'color' => self::MUTED, 'sz' => 17]), ['align' => 'center', 'after' => 320]);
            }
            $this->figure = 0;
        }
        foreach ($s['tips'] ?? [] as $tip) {
            $out .= $this->callout('À SAVOIR', $tip, self::BLUE, 'EEF2FD');
        }
        foreach ($s['warn'] ?? [] as $warn) {
            $out .= $this->callout('ATTENTION', $warn, self::RED, 'FDEFF0');
        }
        if (!empty($s['faq'])) {
            foreach ($s['faq'] as $q => $a) {
                $out .= '<w:p><w:pPr><w:keepNext/><w:pBdr><w:left w:val="single" w:sz="18" w:space="8" w:color="' . self::BLUE . '"/></w:pBdr><w:spacing w:before="240" w:after="60"/><w:ind w:left="200"/></w:pPr>'
                    . $this->r($q, ['b' => true, 'color' => self::NAVY, 'sz' => 23]) . '</w:p>'
                    . $this->p($this->md($a, 21, self::MUTED), ['after' => 120, 'line' => 300, 'left' => 380]);
            }
        }
        return $out;
    }

    private function closing(): string
    {
        $E = 12700;
        $bg = $this->anchor('art/closing-bg', 0, 0, (int) (595.28 * $E), (int) (841.89 * $E));
        return '<w:p><w:pPr><w:pageBreakBefore/><w:spacing w:before="5200" w:after="120"/><w:jc w:val="center"/></w:pPr>' . $bg
            . $this->r('Cinégest', ['b' => true, 'color' => 'FFFFFF', 'sz' => 60]) . $this->r('.', ['b' => true, 'color' => self::RED, 'sz' => 60]) . '</w:p>'
            . $this->p($this->r('Besoin d\'aide ? Contactez l\'administrateur de la plateforme.', ['color' => 'C9CEDB', 'sz' => 21]), ['align' => 'center', 'after' => 200])
            . $this->p($this->r($this->doc->title . ' — version ' . Guide::VERSION . ' — ' . $this->doc->date(), ['color' => '8E9BBF', 'sz' => 17]), ['align' => 'center', 'after' => 0]);
    }

    // ------------------------------------------------------------------
    //  Blocs
    // ------------------------------------------------------------------

    private function steps(array $steps): string
    {
        $rows = '';
        $text = self::CONTENT_W - 420;
        foreach ($steps as $i => $step) {
            $fill = $i % 2 ? self::BLUE : self::NAVY;
            $badge = '<w:p><w:pPr><w:shd w:val="clear" w:color="auto" w:fill="' . $fill . '"/><w:spacing w:before="0" w:after="0" w:line="300" w:lineRule="auto"/><w:jc w:val="center"/></w:pPr>'
                . $this->r((string) ($i + 1), ['b' => true, 'color' => 'FFFFFF', 'sz' => 19]) . '</w:p>';
            $rows .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                . '<w:tc><w:tcPr><w:tcW w:w="300" w:type="dxa"/><w:tcMar><w:left w:w="0" w:type="dxa"/><w:right w:w="0" w:type="dxa"/></w:tcMar></w:tcPr>' . $badge . '</w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="120" w:type="dxa"/></w:tcPr><w:p/></w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $text . '" w:type="dxa"/></w:tcPr>' . $this->p($this->md($step, 21), ['after' => 0, 'line' => 300]) . '</w:tc></w:tr>'
                . '<w:tr><w:trPr><w:trHeight w:val="120" w:hRule="exact"/></w:trPr><w:tc><w:tcPr><w:tcW w:w="300" w:type="dxa"/></w:tcPr><w:p/></w:tc><w:tc><w:tcPr><w:tcW w:w="120" w:type="dxa"/></w:tcPr><w:p/></w:tc><w:tc><w:tcPr><w:tcW w:w="' . $text . '" w:type="dxa"/></w:tcPr><w:p/></w:tc></w:tr>';
        }
        return '<w:tbl><w:tblPr><w:tblW w:w="' . self::CONTENT_W . '" w:type="dxa"/><w:tblLayout w:type="fixed"/><w:tblBorders>' . $this->noBorders() . '</w:tblBorders>'
            . '<w:tblCellMar><w:top w:w="0" w:type="dxa"/><w:left w:w="0" w:type="dxa"/><w:bottom w:w="0" w:type="dxa"/><w:right w:w="60" w:type="dxa"/></w:tblCellMar></w:tblPr>'
            . '<w:tblGrid><w:gridCol w:w="300"/><w:gridCol w:w="120"/><w:gridCol w:w="' . $text . '"/></w:tblGrid>' . $rows . '</w:tbl>' . $this->p('', ['after' => 120]);
    }

    private function dataTable(array $t): string
    {
        $cols = count($t['head']);
        $widths = $cols === 1 ? [self::CONTENT_W] : array_merge([3000], array_fill(0, $cols - 1, intdiv(self::CONTENT_W - 3000, $cols - 1)));
        $xml = '<w:tr><w:trPr><w:tblHeader/></w:trPr>';
        foreach ($t['head'] as $i => $h) {
            $xml .= $this->cell($widths[$i], $this->p($this->r(mb_strtoupper($h), ['b' => true, 'color' => 'FFFFFF', 'sz' => 16, 'spacing' => 20]), ['after' => 0]), self::NAVY);
        }
        $xml .= '</w:tr>';
        foreach ($t['rows'] as $k => $row) {
            $xml .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>';
            foreach ($row as $i => $v) {
                $first = $i === 0 && $cols > 1;
                $xml .= $this->cell($widths[$i], $this->p($first ? $this->r($v, ['b' => true, 'color' => self::NAVY, 'sz' => 20, 'font' => str_starts_with($v, 'php ') ? 'Consolas' : self::FONT]) : $this->md($v, 20), ['after' => 0, 'line' => 276]), $k % 2 ? 'F7F8FB' : 'FFFFFF');
            }
            $xml .= '</w:tr>';
        }
        return $this->p('', ['after' => 60]) . $this->table($widths, $xml, true) . $this->p('', ['after' => 120]);
    }

    private function callout(string $label, string $text, string $color, string $fill): string
    {
        $content = $this->p($this->r($label, ['b' => true, 'color' => $color, 'sz' => 15, 'spacing' => 50]), ['after' => 40])
            . $this->p($this->md($text, 21), ['after' => 0, 'line' => 300]);
        return '<w:tbl><w:tblPr><w:tblW w:w="' . self::CONTENT_W . '" w:type="dxa"/><w:tblLayout w:type="fixed"/>'
            . '<w:tblBorders><w:top w:val="nil"/><w:bottom w:val="nil"/><w:right w:val="nil"/><w:insideH w:val="nil"/><w:insideV w:val="nil"/><w:left w:val="single" w:sz="24" w:color="' . $color . '"/></w:tblBorders>'
            . '<w:tblCellMar><w:top w:w="150" w:type="dxa"/><w:left w:w="260" w:type="dxa"/><w:bottom w:w="150" w:type="dxa"/><w:right w:w="260" w:type="dxa"/></w:tblCellMar></w:tblPr>'
            . '<w:tblGrid><w:gridCol w:w="' . self::CONTENT_W . '"/></w:tblGrid><w:tr><w:trPr><w:cantSplit/></w:trPr><w:tc><w:tcPr><w:tcW w:w="' . self::CONTENT_W . '" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="' . $fill . '"/></w:tcPr>'
            . $content . '</w:tc></w:tr></w:tbl>' . $this->p('', ['after' => 80, 'line' => 200]);
    }

    private function table(array $widths, string $rows, bool $borders): string
    {
        $b = $borders
            ? '<w:top w:val="single" w:sz="4" w:color="' . self::LINE . '"/><w:bottom w:val="single" w:sz="4" w:color="' . self::LINE . '"/><w:left w:val="nil"/><w:right w:val="nil"/><w:insideH w:val="single" w:sz="4" w:color="' . self::LINE . '"/><w:insideV w:val="nil"/>'
            : $this->noBorders();
        return '<w:tbl><w:tblPr><w:tblW w:w="' . array_sum($widths) . '" w:type="dxa"/><w:tblLayout w:type="fixed"/><w:tblBorders>' . $b . '</w:tblBorders>'
            . '<w:tblCellMar><w:top w:w="110" w:type="dxa"/><w:left w:w="160" w:type="dxa"/><w:bottom w:w="110" w:type="dxa"/><w:right w:w="160" w:type="dxa"/></w:tblCellMar></w:tblPr><w:tblGrid>'
            . implode('', array_map(static fn ($w) => '<w:gridCol w:w="' . $w . '"/>', $widths)) . '</w:tblGrid>' . $rows . '</w:tbl>';
    }

    private function cell(int $width, string $content, string $fill): string
    {
        return '<w:tc><w:tcPr><w:tcW w:w="' . $width . '" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="' . $fill . '"/><w:vAlign w:val="center"/></w:tcPr>' . $content . '</w:tc>';
    }

    private function kicker(string $text, bool $pageBreak = true): string
    {
        return '<w:p><w:pPr>' . ($pageBreak ? '<w:pageBreakBefore/>' : '') . '<w:spacing w:before="0" w:after="60"/></w:pPr>' . $this->r($text, ['b' => true, 'color' => self::RED, 'sz' => 17, 'spacing' => 60]) . '</w:p>';
    }

    private function h2(string $text): string
    {
        return '<w:p><w:pPr><w:pStyle w:val="Heading2"/></w:pPr>' . $this->r(mb_strtoupper($text)) . '</w:p>';
    }

    private function pageRef(string $anchor, string $cached): string
    {
        $o = ['b' => true, 'color' => self::BLUE, 'sz' => 22];
        return $this->fld('begin', $o) . '<w:r>' . $this->rPr($o) . '<w:instrText xml:space="preserve"> PAGEREF ' . $anchor . ' \h </w:instrText></w:r>'
            . $this->fld('separate', $o) . $this->r($cached, $o) . $this->fld('end', $o);
    }

    private function fld(string $type, array $o = []): string
    {
        return '<w:r>' . $this->rPr($o) . '<w:fldChar w:fldCharType="' . $type . '"/></w:r>';
    }

    // ------------------------------------------------------------------
    //  Briques XML
    // ------------------------------------------------------------------

    private function p(string $runs, array $o = []): string
    {
        $ppr = '';
        if (!empty($o['keepNext'])) {
            $ppr .= '<w:keepNext/>';
        }
        $ppr .= '<w:spacing w:before="' . ($o['before'] ?? 0) . '" w:after="' . ($o['after'] ?? 120) . '"' . (isset($o['line']) ? ' w:line="' . $o['line'] . '" w:lineRule="auto"' : '') . '/>';
        if (isset($o['left']) || isset($o['right'])) {
            $ppr .= '<w:ind w:left="' . ($o['left'] ?? 0) . '" w:right="' . ($o['right'] ?? 0) . '"/>';
        }
        if (isset($o['align'])) {
            $ppr .= '<w:jc w:val="' . $o['align'] . '"/>';
        }
        return '<w:p><w:pPr>' . $ppr . '</w:pPr>' . $runs . '</w:p>';
    }

    private function r(string $text, array $o = []): string
    {
        return '<w:r>' . $this->rPr($o) . '<w:t xml:space="preserve">' . self::x($text) . '</w:t></w:r>';
    }

    private function rPr(array $o): string
    {
        if (!$o) {
            return '';
        }
        $x = '';
        if (isset($o['font'])) {
            $x .= '<w:rFonts w:ascii="' . $o['font'] . '" w:hAnsi="' . $o['font'] . '" w:cs="' . $o['font'] . '"/>';
        }
        $x .= !empty($o['b']) ? '<w:b/>' : '';
        $x .= !empty($o['i']) ? '<w:i/>' : '';
        $x .= isset($o['color']) ? '<w:color w:val="' . $o['color'] . '"/>' : '';
        $x .= isset($o['spacing']) ? '<w:spacing w:val="' . $o['spacing'] . '"/>' : '';
        $x .= isset($o['sz']) ? '<w:sz w:val="' . $o['sz'] . '"/><w:szCs w:val="' . $o['sz'] . '"/>' : '';
        $x .= isset($o['shd']) ? '<w:shd w:val="clear" w:color="auto" w:fill="' . $o['shd'] . '"/>' : '';
        return '<w:rPr>' . $x . '</w:rPr>';
    }

    /** Texte avec **gras** et `code`. */
    private function md(string $text, int $sz, string $color = self::INK): string
    {
        $out = '';
        foreach (Guide::runs($text) as [$t, $bold, $code]) {
            $out .= $code
                ? $this->r($t, ['font' => 'Consolas', 'color' => 'B4232A', 'sz' => $sz - 2, 'shd' => 'F1F3F8'])
                : $this->r($t, ['b' => $bold, 'color' => $bold ? self::NAVY : $color, 'sz' => $sz]);
        }
        return $out;
    }

    private function image(string $file, int $widthTwips, array $o = []): string
    {
        $path = GuideDocument::imagePath($file);
        if (!is_file($path)) {
            return '';
        }
        $this->register($file, $path);
        [$rid, , $w, $h] = $this->images[$file];
        $cx = (int) round($widthTwips / 1440 * 914400);
        $cy = (int) round($cx * $h / $w);
        $id = $this->docPr++;
        $border = $o['border'] ?? 'D5DAE5';
        $bw = $o['borderW'] ?? 9525;
        return '<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0"><wp:extent cx="' . $cx . '" cy="' . $cy . '"/>'
            . '<wp:effectExtent l="38100" t="19050" r="38100" b="95250"/><wp:docPr id="' . $id . '" name="Capture ' . $id . '" descr="' . self::x($file) . '"/>'
            . '<wp:cNvGraphicFramePr><a:graphicFrameLocks noChangeAspect="1"/></wp:cNvGraphicFramePr><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:pic><pic:nvPicPr><pic:cNvPr id="' . $id . '" name="' . self::x($file) . '.jpg"/><pic:cNvPicPr/></pic:nvPicPr>'
            . '<pic:blipFill><a:blip r:embed="' . $rid . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom>'
            . (!empty($o['plain']) ? '</pic:spPr>' : '<a:ln w="' . $bw . '"><a:solidFill><a:srgbClr val="' . $border . '"/></a:solidFill></a:ln>'
            . '<a:effectLst><a:outerShdw blurRad="152400" dist="50800" dir="5400000" algn="t" rotWithShape="0"><a:srgbClr val="101522"><a:alpha val="20000"/></a:srgbClr></a:outerShdw></a:effectLst></pic:spPr>')
            . '</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>';
    }

    private function noBorders(): string
    {
        return '<w:top w:val="nil"/><w:left w:val="nil"/><w:bottom w:val="nil"/><w:right w:val="nil"/><w:insideH w:val="nil"/><w:insideV w:val="nil"/>';
    }

    private function permLabel(?string $perm): string
    {
        if ($perm === null) {
            return $this->doc->kind === 'member' ? 'Tous les membres' : 'Tous les profils';
        }
        if ($perm === 'super') {
            return 'Super administrateur';
        }
        return 'Selon les droits du profil';
    }

    private static function x(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    // ------------------------------------------------------------------
    //  Parties du paquet
    // ------------------------------------------------------------------

    private function header(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:hdr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:p><w:pPr><w:pBdr><w:bottom w:val="single" w:sz="4" w:space="6" w:color="' . self::LINE . '"/></w:pBdr><w:tabs><w:tab w:val="right" w:pos="' . self::CONTENT_W . '"/></w:tabs><w:spacing w:after="0"/></w:pPr>'
            . $this->r('CINÉGEST', ['b' => true, 'color' => self::NAVY, 'sz' => 15, 'spacing' => 50]) . $this->r('.', ['b' => true, 'color' => self::RED, 'sz' => 15])
            . '<w:r><w:tab/></w:r>' . $this->r($this->doc->title, ['color' => self::MUTED, 'sz' => 15]) . '</w:p></w:hdr>';
    }

    private function footer(): string
    {
        $o = ['b' => true, 'color' => self::BLUE, 'sz' => 17];
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:p><w:pPr><w:tabs><w:tab w:val="right" w:pos="' . self::CONTENT_W . '"/></w:tabs><w:spacing w:after="0"/></w:pPr>'
            . $this->r($this->doc->subtitle . '  ·  ' . $this->doc->date(), ['color' => 'A0A7B6', 'sz' => 15])
            . '<w:r><w:tab/></w:r>' . $this->fld('begin', $o) . '<w:r>' . $this->rPr($o) . '<w:instrText xml:space="preserve"> PAGE </w:instrText></w:r>' . $this->fld('separate', $o) . $this->r('2', $o) . $this->fld('end', $o)
            . '</w:p></w:ftr>';
    }

    private function documentRels(): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '<Relationship Id="rIdSettings" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings" Target="settings.xml"/>'
            . '<Relationship Id="rIdHeader" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header1.xml"/>'
            . '<Relationship Id="rIdFooter" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>';
        foreach ($this->images as $img) {
            $x .= '<Relationship Id="' . $img[0] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="' . $img[1] . '"/>';
        }
        return $x . '</Relationships>';
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="jpg" ContentType="image/jpeg"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '<Override PartName="/word/settings.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/>'
            . '<Override PartName="/word/header1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/>'
            . '<Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/></Types>';
    }

    private function core(): string
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:title>' . self::x($this->doc->title . ' — Cinégest') . '</dc:title><dc:subject>' . self::x($this->doc->subtitle) . '</dc:subject><dc:creator>Cinégest</dc:creator><dc:language>fr-FR</dc:language>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:created><dcterms:modified xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:modified></cp:coreProperties>';
    }

    private function styles(): string
    {
        $f = self::FONT;
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="' . $f . '" w:hAnsi="' . $f . '" w:eastAsia="' . $f . '" w:cs="' . $f . '"/><w:color w:val="' . self::INK . '"/><w:sz w:val="21"/><w:szCs w:val="21"/><w:lang w:val="fr-FR"/></w:rPr></w:rPrDefault>'
            . '<w:pPrDefault><w:pPr><w:spacing w:after="120" w:line="288" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/><w:basedOn w:val="Normal"/><w:qFormat/><w:pPr><w:spacing w:before="0" w:after="200" w:line="240" w:lineRule="auto"/></w:pPr><w:rPr><w:b/><w:color w:val="' . self::NAVY . '"/><w:spacing w:val="-10"/><w:sz w:val="60"/><w:szCs w:val="60"/></w:rPr></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:pPr><w:keepNext/><w:spacing w:before="0" w:after="100" w:line="240" w:lineRule="auto"/><w:outlineLvl w:val="0"/></w:pPr><w:rPr><w:b/><w:color w:val="' . self::NAVY . '"/><w:spacing w:val="-10"/><w:sz w:val="52"/><w:szCs w:val="52"/></w:rPr></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Heading2"><w:name w:val="heading 2"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:pPr><w:keepNext/><w:pBdr><w:left w:val="single" w:sz="24" w:space="8" w:color="' . self::RED . '"/></w:pBdr><w:spacing w:before="320" w:after="160"/><w:ind w:left="170"/><w:outlineLvl w:val="1"/></w:pPr><w:rPr><w:b/><w:caps/><w:color w:val="' . self::NAVY . '"/><w:spacing w:val="30"/><w:sz w:val="20"/><w:szCs w:val="20"/></w:rPr></w:style>'
            . '<w:style w:type="table" w:default="1" w:styleId="TableNormal"><w:name w:val="Normal Table"/><w:tblPr><w:tblInd w:w="0" w:type="dxa"/><w:tblCellMar><w:top w:w="0" w:type="dxa"/><w:left w:w="108" w:type="dxa"/><w:bottom w:w="0" w:type="dxa"/><w:right w:w="108" w:type="dxa"/></w:tblCellMar></w:tblPr></w:style>'
            . '</w:styles>';
    }
}
