<?php
// small icons and status badges used by the Voter pages (stroke icons, 24x24)
if (!function_exists('vicon')) {
    function vicon(string $name, int $size = 20): string
    {
        static $paths = [
            'check'     => '<polyline points="20 6 9 17 4 12"/>',
            'clock'     => '<circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/>',
            'x'         => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
            'ban'       => '<circle cx="12" cy="12" r="9"/><line x1="8" y1="12" x2="16" y2="12"/>',
            'search'    => '<circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
            'idcard'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.5 1.7-2 3-2s2.5.5 3 2"/><line x1="14" y1="10" x2="18" y2="10"/><line x1="14" y1="14" x2="18" y2="14"/>',
            'cap'       => '<path d="m22 9-10-5L2 9l10 5z"/><path d="M6 11v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/>',
            'down'      => '<polyline points="6 9 12 15 18 9"/>',
            'up'        => '<polyline points="18 15 12 9 6 15"/>',
            'upload'    => '<path d="M12 16V4"/><polyline points="7 9 12 4 17 9"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
            'paperclip' => '<path d="m21 11-9.2 9.2a5.5 5.5 0 0 1-7.8-7.8l9.2-9.2a3.7 3.7 0 0 1 5.2 5.2l-9.2 9.2a1.8 1.8 0 0 1-2.6-2.6l8.5-8.5"/>',
            'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
            'building'  => '<path d="M5 21V4a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v17"/><path d="M8 7h4M8 11h4M8 15h4"/><path d="M15 10h3a1 1 0 0 1 1 1v10"/><path d="M16.8 13.5h.01M16.8 17h.01"/><path d="M3 21h18"/>',
            'bell'      => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
            'ballot'    => '<path d="M7.5 12V4.5a1 1 0 0 1 1-1h7a1 1 0 0 1 1 1V12"/><path d="m10 8 1.7 1.7L15 6.3"/><path d="M4.5 12.5h15a1 1 0 0 1 1 1V19a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 19v-5.5a1 1 0 0 1 1-1z"/><path d="M7 16.5h10"/>',
            'list'      => '<path d="M8 6h12M8 12h12M8 18h12"/><path d="M4 6h.01M4 12h.01M4 18h.01"/>',
            'lock'      => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
            'done'      => '<circle cx="12" cy="12" r="10"/><polyline points="7.5 12.5 10.8 15.7 16.5 9"/>',
        ];
        return '<svg class="icon" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
    }
}

// a status badge: kind => [color class, icon]
if (!function_exists('voter_badge')) {
    function voter_badge(string $kind, string $label): string
    {
        $kinds = [
            'approved'    => ['badge-green', 'check'],
            'pending'     => ['badge-yellow', 'clock'],
            'rejected'    => ['badge-red', 'x'],
            'removed'     => ['badge-red', 'x'],
            'left'        => ['badge-gray', 'ban'],
            'cancelled'   => ['badge-gray', 'ban'],
            'unavailable' => ['badge-gray', 'ban'],
            'voted'       => ['badge-green', 'check'],
            'published'   => ['badge-green', 'check'],
            'notpub'      => ['badge-gray', ''],
            'open'        => ['badge-green', 'dot'],
            'closed'      => ['badge-red', 'dot'],
            'paused'      => ['badge-gray', 'pause'],
        ];
        [$class, $icon] = $kinds[$kind] ?? ['badge-gray', ''];
        $mark = '';
        if ($icon === 'dot') {
            $mark = '<span class="badge-dot" aria-hidden="true"></span>';
        } elseif ($icon === 'pause') {
            $mark = '<span class="badge-pause" aria-hidden="true"></span>';
        } elseif ($icon !== '') {
            $mark = vicon($icon, 14);
        }
        return '<span class="badge ' . $class . '">' . $mark . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
    }
}
