<?php

declare(strict_types=1);

namespace App\Core;

final class Paginator
{
    public function __construct(
        public array $items,
        public int $total,
        public int $perPage,
        public int $page,
    ) {
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : ($this->page - 1) * $this->perPage + 1;
    }

    public function to(): int
    {
        return min($this->total, $this->page * $this->perPage);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function url(int $page): string
    {
        $query = array_merge($_GET, ['page' => $page]);
        $request = App::instance()->request();
        return url($request?->path ?? '/') . '?' . http_build_query($query);
    }

    /** Numéros de page avec ellipses : 1 … 4 5 [6] 7 8 … 20 */
    public function window(int $around = 1): array
    {
        $last = $this->lastPage();
        $pages = [];
        for ($i = 1; $i <= $last; $i++) {
            if ($i === 1 || $i === $last || abs($i - $this->page) <= $around) {
                $pages[] = $i;
            } elseif (end($pages) !== '…') {
                $pages[] = '…';
            }
        }
        return $pages;
    }

    public function links(): string
    {
        if ($this->lastPage() <= 1) {
            return '';
        }

        $html = '<nav class="pagination" aria-label="Pagination">';
        $html .= $this->page > 1
            ? '<a class="page-link" href="' . e($this->url($this->page - 1)) . '" aria-label="Précédent">' . icon('chevron-left') . '</a>'
            : '<span class="page-link disabled">' . icon('chevron-left') . '</span>';

        foreach ($this->window() as $p) {
            if ($p === '…') {
                $html .= '<span class="page-link dots">…</span>';
            } elseif ($p === $this->page) {
                $html .= '<span class="page-link active" aria-current="page">' . $p . '</span>';
            } else {
                $html .= '<a class="page-link" href="' . e($this->url((int) $p)) . '">' . $p . '</a>';
            }
        }

        $html .= $this->page < $this->lastPage()
            ? '<a class="page-link" href="' . e($this->url($this->page + 1)) . '" aria-label="Suivant">' . icon('chevron-right') . '</a>'
            : '<span class="page-link disabled">' . icon('chevron-right') . '</span>';

        return $html . '</nav>';
    }
}
