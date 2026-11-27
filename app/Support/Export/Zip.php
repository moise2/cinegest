<?php

declare(strict_types=1);

namespace App\Support\Export;

/**
 * Écriture d'une archive ZIP en mémoire, sans dépendre de l'extension « zip ».
 * Les fichiers texte sont compressés (deflate), les images déjà compressées sont stockées telles quelles.
 */
final class Zip
{
    /** @var array<int, array{name: string, crc: int, size: int, csize: int, method: int, offset: int}> */
    private array $entries = [];
    private string $data = '';

    public function add(string $name, string $content, bool $compress = true): void
    {
        $crc = crc32($content);
        $method = 0;
        $stored = $content;
        if ($compress && function_exists('gzdeflate')) {
            $deflated = gzdeflate($content, 6);
            if ($deflated !== false && strlen($deflated) < strlen($content)) {
                $stored = $deflated;
                $method = 8;
            }
        }
        [$time, $date] = self::dosTime();
        $offset = strlen($this->data);
        $this->data .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, $method, $time, $date, $crc, strlen($stored), strlen($content), strlen($name), 0)
            . $name . $stored;
        $this->entries[] = ['name' => $name, 'crc' => $crc, 'size' => strlen($content), 'csize' => strlen($stored), 'method' => $method, 'offset' => $offset, 'time' => $time, 'date' => $date];
    }

    public function output(): string
    {
        $central = '';
        foreach ($this->entries as $e) {
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, $e['method'], $e['time'], $e['date'], $e['crc'], $e['csize'], $e['size'], strlen($e['name']), 0, 0, 0, 0, 0, $e['offset'])
                . $e['name'];
        }
        $end = pack('VvvvvVVv', 0x06054b50, 0, 0, count($this->entries), count($this->entries), strlen($central), strlen($this->data), 0);
        return $this->data . $central . $end;
    }

    /** @return array{0: int, 1: int} */
    private static function dosTime(): array
    {
        $t = getdate();
        return [
            ($t['hours'] << 11) | ($t['minutes'] << 5) | intdiv($t['seconds'], 2),
            (($t['year'] - 1980) << 9) | ($t['mon'] << 5) | $t['mday'],
        ];
    }
}
