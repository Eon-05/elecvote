<?php
// helpers shared by the Admin pages: icons, avatars, form fields, pager, and the tally bars
// the pages load this file with require_once. It needs e() and db_all() from the core

if (!function_exists('admin_icon')) {
    // stroke icons, 24x24
    function admin_icon(string $name, int $size = 20): string
    {
        static $paths = [
            'ballot'         => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/><path d="m9.5 8 1.5 1.5L14.5 6"/>',
            'clipboard'      => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
            'users'          => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'user'           => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'chart'          => '<line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/>',
            'arrow-right'    => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
            'chevron-down'   => '<polyline points="6 9 12 15 18 9"/>',
            'chevron-left'   => '<polyline points="15 18 9 12 15 6"/>',
            'chevron-right'  => '<polyline points="9 18 15 12 9 6"/>',
            'search'         => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
            'calendar'       => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
            'file-text'      => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>',
            'lock'           => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
            'x'              => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        ];
        return '<svg class="icon" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" aria-hidden="true" focusable="false">'
            . ($paths[$name] ?? '') . '</svg>';
    }
}

if (!function_exists('admin_tile')) {
    // the small rounded square with an icon, in front of card titles and numbers
    function admin_tile(string $icon, int $size = 20): string
    {
        return '<span class="ad-tile" aria-hidden="true">' . admin_icon($icon, $size) . '</span>';
    }
}

if (!function_exists('admin_photos')) {
    // id_number => stored photo path, for the people on a page (one query)
    function admin_photos(array $id_numbers): array
    {
        $ids = array_values(array_unique(array_filter(array_map('strval', $id_numbers))));
        if ($ids === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $photos = [];
        foreach (db_all("SELECT id_number, photo FROM users WHERE photo IS NOT NULL AND id_number IN ($marks)", $ids) as $row) {
            $photos[(string) $row['id_number']] = (string) $row['photo'];
        }
        return $photos;
    }
}

if (!function_exists('admin_avatar')) {
    // round avatar: the photo when there is one, else a person icon
    function admin_avatar(?string $id_number, ?string $photo, string $class = ''): string
    {
        $inner = admin_icon('user', 18);
        if ($id_number !== null && $photo !== null && $photo !== '') {
            $inner = '<img src="/api/file?type=photo&amp;id=' . e($id_number) . '&amp;v=' . e(substr(md5($photo), 0, 8)) . '" alt="">';
        }
        return '<span class="ad-avatar' . ($class !== '' ? ' ' . e($class) : '') . '">' . $inner . '</span>';
    }
}

if (!function_exists('admin_field')) {
    // one labelled text input. opts: type, required, optional, placeholder, maxlength, icon, picker ('date' or 'datetime-local'), hint
    function admin_field(string $name, string $label, string $value, string $error, array $o = []): void
    {
        $type = (string) ($o['type'] ?? 'text');
        $picker = (string) ($o['picker'] ?? '');
        $icon = (string) ($o['icon'] ?? '');
        $mark = !empty($o['required'])
            ? ' <span class="required" aria-hidden="true">*</span>'
            : (!empty($o['optional']) ? ' <span class="optional">optional</span>' : '');
        $wrap = ($icon !== '' || $picker !== '') ? ' ad-input has-icon' : ' ad-input';
        ?>
<div class="field">
    <label for="<?= e($name) ?>"><?= e($label) ?><?= $mark ?></label>
    <div class="<?= trim($wrap) ?>"<?= $picker !== '' ? ' data-picker="' . e($picker) . '"' : '' ?>>
<?php if ($picker !== ''): ?>
        <button class="ad-input-icon ad-input-button" type="button" data-picker-open tabindex="-1" aria-label="Choose from the calendar"><?= admin_icon('calendar', 18) ?></button>
        <input class="ad-picker-native" type="<?= e($picker) ?>" tabindex="-1" aria-hidden="true" data-picker-native>
<?php elseif ($icon !== ''): ?>
        <span class="ad-input-icon"><?= admin_icon($icon, 18) ?></span>
<?php endif; ?>
        <input class="input<?= $error !== '' ? ' is-invalid' : '' ?>" type="<?= e($type) ?>" id="<?= e($name) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>"<?= isset($o['maxlength']) ? ' maxlength="' . (int) $o['maxlength'] . '"' : '' ?><?= isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '' ?> autocomplete="off"<?= $picker !== '' ? ' data-picker-text' : '' ?> aria-describedby="error-<?= e($name) ?>">
    </div>
<?php if (!empty($o['hint'])): ?>
    <p class="field-hint"><?= e($o['hint']) ?></p>
<?php endif; ?>
    <p class="field-error" id="error-<?= e($name) ?>"><?= e($error) ?></p>
</div>
<?php
    }
}

if (!function_exists('admin_textarea')) {
    // one labelled textarea. opts: required, optional, placeholder, rows, maxlength
    function admin_textarea(string $name, string $label, string $value, string $error, array $o = []): void
    {
        $mark = !empty($o['required'])
            ? ' <span class="required" aria-hidden="true">*</span>'
            : (!empty($o['optional']) ? ' <span class="optional">optional</span>' : '');
        ?>
<div class="field">
    <label for="<?= e($name) ?>"><?= e($label) ?><?= $mark ?></label>
    <textarea class="input<?= $error !== '' ? ' is-invalid' : '' ?>" id="<?= e($name) ?>" name="<?= e($name) ?>" rows="<?= (int) ($o['rows'] ?? 3) ?>"<?= isset($o['maxlength']) ? ' maxlength="' . (int) $o['maxlength'] . '"' : '' ?><?= isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '' ?> aria-describedby="error-<?= e($name) ?>"><?= e($value) ?></textarea>
    <p class="field-error" id="error-<?= e($name) ?>"><?= e($error) ?></p>
</div>
<?php
    }
}

if (!function_exists('admin_page_numbers')) {
    // page numbers to show, 0 is a gap
    function admin_page_numbers(int $page, int $pages): array
    {
        if ($pages <= 7) {
            return range(1, $pages);
        }
        $keep = array_unique([1, $pages, $page - 1, $page, $page + 1]);
        $keep = array_values(array_filter($keep, static fn($n) => $n >= 1 && $n <= $pages));
        sort($keep);
        $out = [];
        $before = 0;
        foreach ($keep as $n) {
            if ($before > 0 && $n - $before > 1) {
                $out[] = 0;
            }
            $out[] = $n;
            $before = $n;
        }
        return $out;
    }
}

if (!function_exists('admin_pager')) {
    // arrows and page numbers on the right. $p comes from paginate(). Prints nothing for one page
    function admin_pager(array $p, string $path, array $query = []): void
    {
        $pages = (int) $p['pages'];
        $page = (int) $p['page'];
        if ($pages <= 1) {
            return;
        }
        $url = static function (int $n) use ($path, $query): string {
            $q = $query;
            if ($n > 1) {
                $q['page'] = $n;
            }
            return $path . ($q !== [] ? '?' . http_build_query($q) : '');
        };
        echo '<nav class="ad-pager" aria-label="Pages">';
        if ($page > 1) {
            echo '<a class="ad-page" href="' . e($url($page - 1)) . '" aria-label="Previous page">' . admin_icon('chevron-left', 16) . '</a>';
        } else {
            echo '<span class="ad-page is-disabled" aria-hidden="true">' . admin_icon('chevron-left', 16) . '</span>';
        }
        foreach (admin_page_numbers($page, $pages) as $n) {
            if ($n === 0) {
                echo '<span class="ad-page-gap" aria-hidden="true">&hellip;</span>';
            } elseif ($n === $page) {
                echo '<span class="ad-page is-current" aria-current="page">' . $n . '</span>';
            } else {
                echo '<a class="ad-page" href="' . e($url($n)) . '" aria-label="Page ' . $n . '">' . $n . '</a>';
            }
        }
        if ($page < $pages) {
            echo '<a class="ad-page" href="' . e($url($page + 1)) . '" aria-label="Next page">' . admin_icon('chevron-right', 16) . '</a>';
        } else {
            echo '<span class="ad-page is-disabled" aria-hidden="true">' . admin_icon('chevron-right', 16) . '</span>';
        }
        echo '</nav>';
    }
}

if (!function_exists('admin_tally')) {
    // tallies as rows with a bar. $positions comes from voting_tally(): name and candidates (name, votes)
    // a bar shows the share of the votes cast for that position
    function admin_tally(array $positions): void
    {
        foreach ($positions as $position) {
            $total = 0;
            foreach ($position['candidates'] as $candidate) {
                $total += (int) $candidate['votes'];
            }
            echo '<h3 class="ad-tally-position">' . e($position['name']) . '</h3>';
            foreach ($position['candidates'] as $candidate) {
                echo '<div class="ad-tally-row">'
                    . admin_avatar(null, null)
                    . '<span class="ad-tally-name">' . e($candidate['name']) . '</span>'
                    . '<progress max="' . max(1, $total) . '" value="' . (int) $candidate['votes'] . '" aria-label="Votes for ' . e($candidate['name']) . '"></progress>'
                    . '<strong class="ad-tally-votes">' . (int) $candidate['votes'] . '</strong>'
                    . '</div>';
            }
        }
    }
}
