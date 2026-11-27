<?php
// lists: search box, pages of 10 rows and the Prev / Next links (NFR-9)
// a list page reads ?q= and ?page= from the address, counts the rows, then asks for one page

const LIST_PER_PAGE = 10;

function list_search_text(): string
{
    $q = $_GET['q'] ?? '';
    return is_string($q) ? mb_substr(trim($q), 0, 100, 'UTF-8') : '';
}

// the text for a LIKE search. Use it with: LIKE ? ESCAPE '!'
function list_like(string $text): string
{
    return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text) . '%';
}

// page numbers and the LIMIT / OFFSET for one page. A page that is too high or too low is moved into range
function paginate(int $total, int $per_page = LIST_PER_PAGE): array
{
    $pages = max(1, (int) ceil($total / $per_page));
    $page = $_GET['page'] ?? '1';
    $page = (is_string($page) && ctype_digit($page)) ? (int) $page : 1;
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * $per_page;

    return [
        'total'    => $total,
        'per_page' => $per_page,
        'pages'    => $pages,
        'page'     => $page,
        'offset'   => $offset,
        'from'     => $total === 0 ? 0 : $offset + 1,
        'to'       => min($offset + $per_page, $total),
    ];
}

// page numbers to show: all of them when few, otherwise the first, the last and the ones around the current page
function pager_numbers(int $page, int $pages): array
{
    if ($pages <= 7) {
        return range(1, $pages);
    }
    $numbers = [1];
    $start = max(2, $page - 1);
    $end = min($pages - 1, $page + 1);
    if ($start > 2) {
        $numbers[] = 0; // gap
    }
    for ($n = $start; $n <= $end; $n++) {
        $numbers[] = $n;
    }
    if ($end < $pages - 1) {
        $numbers[] = 0;
    }
    $numbers[] = $pages;
    return $numbers;
}

// the search box. It is a GET form, so the address keeps the search. js/ui.js sends it a moment after typing stops
function render_search(string $path, string $q, string $label, array $keep = []): void
{
    echo '<form class="search-form" method="get" action="' . e($path) . '" role="search">';
    foreach ($keep as $name => $value) {
        echo '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }
    echo '<label class="sr-only" for="list-search">' . e($label) . '</label>';
    echo '<input class="input search-input" type="search" id="list-search" name="q" value="' . e($q) . '"';
    echo ' placeholder="' . e($label) . '" maxlength="100" autocomplete="off" data-autosubmit>';
    echo '</form>';
}

// "Showing 1 to 5 of 12" and the page links. Prints nothing when there are no rows
function render_pager(array $p, string $path, array $query = []): void
{
    if ($p['total'] === 0) {
        return;
    }
    $link = static function (int $n) use ($path, $query): string {
        $params = $query;
        if ($n > 1) {
            $params['page'] = $n;
        }
        return $path . ($params ? '?' . http_build_query($params) : '');
    };

    echo '<div class="pager-row">';
    echo '<p class="pager-info">Showing ' . $p['from'] . ' to ' . $p['to'] . ' of ' . $p['total'] . '</p>';
    if ($p['pages'] > 1) {
        echo '<nav class="pager" aria-label="Pagination">';
        if ($p['page'] > 1) {
            echo '<a href="' . e($link($p['page'] - 1)) . '" rel="prev">Prev</a>';
        } else {
            echo '<span class="is-disabled" aria-disabled="true">Prev</span>';
        }
        foreach (pager_numbers($p['page'], $p['pages']) as $n) {
            if ($n === 0) {
                echo '<span class="pager-gap" aria-hidden="true">&hellip;</span>';
            } elseif ($n === $p['page']) {
                echo '<span class="is-current" aria-current="page">' . $n . '</span>';
            } else {
                echo '<a href="' . e($link($n)) . '" aria-label="Page ' . $n . '">' . $n . '</a>';
            }
        }
        if ($p['page'] < $p['pages']) {
            echo '<a href="' . e($link($p['page'] + 1)) . '" rel="next">Next</a>';
        } else {
            echo '<span class="is-disabled" aria-disabled="true">Next</span>';
        }
        echo '</nav>';
    }
    echo '</div>';
}

// " AND (col LIKE ? OR col LIKE ?)" for a search text. Returns [sql, params]. An empty search gives ['', []]
// the column names are written in the code, never taken from the request
function list_search_clause(string $q, array $columns): array
{
    if ($q === '') {
        return ['', []];
    }
    $parts = array_map(static fn (string $column): string => $column . " LIKE ? ESCAPE '!'", $columns);
    return [' AND (' . implode(' OR ', $parts) . ')', array_fill(0, count($columns), list_like($q))];
}
