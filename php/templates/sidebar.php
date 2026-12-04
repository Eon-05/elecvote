<?php
// sidebar with the pages of the logged-in role (X.2.2 to X.2.4)
// the page sets $active_menu to the key of its own item
// it opens the .shell row, so the page closes it: <div class="shell"> sidebar, main, </div>
// the box #sidenav-state is ticked when the sidebar is collapsed (wide window) or opened (narrow window)

$sidebar_user = current_user();

// icon paths (24x24, stroke only)
$sidebar_icons = [
    'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
    'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
    'building' => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/>',
    'shield'   => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
    'users'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
    'gear'     => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
    'sliders'  => '<line x1="21" y1="4" x2="14" y2="4"/><line x1="10" y1="4" x2="3" y2="4"/><line x1="21" y1="12" x2="12" y2="12"/><line x1="8" y1="12" x2="3" y2="12"/><line x1="21" y1="20" x2="16" y2="20"/><line x1="12" y1="20" x2="3" y2="20"/><line x1="14" y1="2" x2="14" y2="6"/><line x1="8" y1="10" x2="8" y2="14"/><line x1="16" y1="18" x2="16" y2="22"/>',
    'inbox'    => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/><path d="m9.5 8 1.5 1.5L14.5 6"/>',
    'ballot'   => '<path d="m9 12 2 2 4-4"/><path d="M5 7c0-1.1.9-2 2-2h10a2 2 0 0 1 2 2v12H5V7Z"/><path d="M22 19H2"/>',
    'chart'    => '<line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/>',
    'home'     => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
    'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
    'chevron'  => '<polyline points="15 18 9 12 15 6"/>',
    'v-home'   => '<path d="M4 11 12 4l8 7v8.5a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19.5z"/><path d="M9.5 21v-6h5v6"/>',
    'v-org'    => '<path d="M5 21V4a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v17"/><path d="M8 7h4M8 11h4M8 15h4"/><path d="M15 10h3a1 1 0 0 1 1 1v10"/><path d="M16.8 13.5h.01M16.8 17h.01"/><path d="M3 21h18"/>',
    'v-ballot' => '<path d="M7.5 12V4.5a1 1 0 0 1 1-1h7a1 1 0 0 1 1 1V12"/><path d="m10 8 1.7 1.7L15 6.3"/><path d="M4.5 12.5h15a1 1 0 0 1 1 1V19a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 19v-5.5a1 1 0 0 1 1-1z"/><path d="M7 16.5h10"/>',
    'v-chart'  => '<path d="M4 4v16h16"/><path d="M8.5 20v-5M12.5 20V9M16.5 20v-7"/>',
];

// key => [label, path, icon]
$sidebar_menus = [
    'super_admin' => [
        'dashboard'        => ['Dashboard', '/super-admin/dashboard', 'grid'],
        'security-monitor' => ['Security Monitor', '/super-admin/security-monitor', 'activity'],
        'organizations'    => ['Organizations', '/super-admin/organizations', 'building'],
        'admins'           => ['Admins', '/super-admin/admins', 'shield'],
        'voters'           => ['Voters', '/super-admin/voters', 'users'],
        'settings'         => ['Settings', '/super-admin/settings', 'gear'],
    ],
    'admin' => [
        'dashboard' => ['Dashboard', '/admin/dashboard', 'grid'],
        'elections' => ['Elections', '/admin/elections', 'v-ballot'],
        'voters'    => ['Voters', '/admin/voters', 'users'],
        'results'   => ['Results', '/admin/results', 'v-chart'],
        'settings'  => ['Settings', '/admin/settings', 'gear'],
    ],
        'voter' => [
        'home'          => ['Home', '/voter/home', 'v-home'],
        'organizations' => ['Organizations', '/voter/organizations', 'v-org'],
        'elections'     => ['Elections', '/voter/elections', 'v-ballot'],
        'results'       => ['Results', '/voter/results', 'v-chart'],
        'settings'      => ['Settings', '/voter/settings', 'gear'],
    ],

];
$sidebar_role  = $sidebar_user['role'] ?? '';
$sidebar_items = $sidebar_menus[$sidebar_role] ?? [];
$active_menu   = $active_menu ?? '';

if (!function_exists('sidebar_icon')) {
function sidebar_icon(array $icons, string $name): void
{
    echo '<svg class="icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">' . ($icons[$name] ?? '') . '</svg>';
}
}
?>
<input type="checkbox" id="sidenav-state" class="sidenav-state" aria-label="Collapse or expand the sidebar">
<aside class="sidenav" aria-label="Sidebar">
    <nav>
        <ul class="sidenav-menu">
<?php foreach ($sidebar_items as $key => [$label, $path, $icon]): ?>
            <li>
                <a class="sidenav-link<?= $key === $active_menu ? ' is-active' : '' ?>" href="<?= e($path) ?>" title="<?= e($label) ?>"<?= $key === $active_menu ? ' aria-current="page"' : '' ?>>
                    <?php sidebar_icon($sidebar_icons, $icon); ?>
                    <span class="sidenav-label"><?= e($label) ?></span>
                </a>
            </li>
<?php endforeach; ?>
        </ul>
<?php if ($sidebar_items !== []): ?>
        <?php // Log-out sits under the menu for every role ?>
        <div class="sidenav-divider"></div>
        <form class="sidenav-form" method="post" action="/logout">
            <?= csrf_field() ?>
            <button class="sidenav-link" type="submit" title="Log-out">
                <?php sidebar_icon($sidebar_icons, 'logout'); ?>
                <span class="sidenav-label">Log-out</span>
            </button>
        </form>
<?php endif; ?>
    </nav>
    <label for="sidenav-state" class="sidenav-toggle" title="Collapse or expand the sidebar">
        <?php sidebar_icon($sidebar_icons, 'chevron'); ?>
    </label>
</aside>
