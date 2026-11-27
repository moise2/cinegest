<?php

declare(strict_types=1);

namespace App\Support\Export;

use RuntimeException;

/**
 * Lecture minimale d'une police TrueType : métriques et chasses des caractères Windows-1252,
 * pour l'incorporer dans un PDF (police simple, encodage WinAnsi).
 */
final class TrueType
{
    public readonly string $data;
    public int $unitsPerEm = 1000;
    public array $bbox = [0, 0, 0, 0];
    public int $ascent = 0;
    public int $descent = 0;
    public int $capHeight = 0;
    public float $italicAngle = 0;
    /** @var array<int, int> chasse (en millièmes) par code 0–255 */
    public array $widths = [];

    private array $tables = [];

    public function __construct(string $file)
    {
        $data = @file_get_contents($file);
        if ($data === false) {
            throw new RuntimeException('Police introuvable : ' . $file);
        }
        $this->data = $data;
        $num = $this->u16(4);
        for ($i = 0; $i < $num; $i++) {
            $p = 12 + 16 * $i;
            $this->tables[substr($data, $p, 4)] = [$this->u32($p + 8), $this->u32($p + 12)];
        }
        $this->parse();
    }

    private function parse(): void
    {
        [$head] = $this->tables['head'];
        $this->unitsPerEm = $this->u16($head + 18);
        $k = 1000 / $this->unitsPerEm;
        $this->bbox = array_map(fn ($o) => (int) round($this->i16($head + $o) * $k), [36, 38, 40, 42]);

        [$hhea] = $this->tables['hhea'];
        $this->ascent = (int) round($this->i16($hhea + 4) * $k);
        $this->descent = (int) round($this->i16($hhea + 6) * $k);
        $numH = $this->u16($hhea + 34);

        if (isset($this->tables['OS/2'])) {
            [$os2] = $this->tables['OS/2'];
            $this->capHeight = $this->u16($os2) >= 2 ? (int) round($this->i16($os2 + 88) * $k) : (int) round($this->ascent * .7);
        }
        if (isset($this->tables['post'])) {
            [$post] = $this->tables['post'];
            $this->italicAngle = $this->i16($post + 4) + $this->u16($post + 6) / 65536;
        }

        [$hmtx] = $this->tables['hmtx'];
        $advance = function (int $gid) use ($hmtx, $numH): int {
            $g = min($gid, $numH - 1);
            return $this->u16($hmtx + 4 * $g);
        };

        $map = $this->cmap();
        for ($code = 0; $code < 256; $code++) {
            $uni = self::cp1252ToUnicode($code);
            $gid = $uni !== null ? ($map($uni)) : 0;
            $this->widths[$code] = (int) round($advance($gid) * $k);
        }
    }

    /** Fonction unicode → identifiant de glyphe (sous-table Windows Unicode, format 4). */
    private function cmap(): callable
    {
        [$cmap] = $this->tables['cmap'];
        $n = $this->u16($cmap + 2);
        $sub = null;
        for ($i = 0; $i < $n; $i++) {
            $p = $cmap + 4 + 8 * $i;
            if ($this->u16($p) === 3 && $this->u16($p + 2) === 1) {
                $sub = $cmap + $this->u32($p + 4);
            }
        }
        if ($sub === null || $this->u16($sub) !== 4) {
            return static fn (int $u): int => 0;
        }
        $segX2 = $this->u16($sub + 6);
        $ends = $sub + 14;
        $starts = $ends + $segX2 + 2;
        $deltas = $starts + $segX2;
        $ranges = $deltas + $segX2;
        return function (int $u) use ($segX2, $ends, $starts, $deltas, $ranges): int {
            for ($i = 0; $i < $segX2; $i += 2) {
                if ($this->u16($ends + $i) < $u) {
                    continue;
                }
                $start = $this->u16($starts + $i);
                if ($start > $u) {
                    return 0;
                }
                $delta = $this->i16($deltas + $i);
                $ro = $this->u16($ranges + $i);
                if ($ro === 0) {
                    return ($u + $delta) & 0xFFFF;
                }
                $g = $this->u16($ranges + $i + $ro + 2 * ($u - $start));
                return $g === 0 ? 0 : (($g + $delta) & 0xFFFF);
            }
            return 0;
        };
    }

    public static function cp1252ToUnicode(int $code): ?int
    {
        if ($code < 32) {
            return null;
        }
        $utf8 = @mb_convert_encoding(chr($code), 'UTF-8', 'Windows-1252');
        if ($utf8 === '' || $utf8 === '?' && $code !== 63) {
            return null;
        }
        return mb_ord($utf8, 'UTF-8') ?: null;
    }

    private function u16(int $p): int
    {
        return unpack('n', $this->data, $p)[1];
    }

    private function i16(int $p): int
    {
        $v = $this->u16($p);
        return $v >= 0x8000 ? $v - 0x10000 : $v;
    }

    private function u32(int $p): int
    {
        return unpack('N', $this->data, $p)[1];
    }
}
