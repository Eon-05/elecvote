<?php
// sidebar with the pages of the logged-in role (X.2.2 to X.2.4)
// the page sets $active_menu to the key of its own item

$sidebar_user = current_user();

$sidebar_menus = [
    'super_admin' => [
        'dashboard'        => ['Dashboard', '/super-admin/dashboard'],
        'security-monitor' => ['Security Monitor', '/super-admin/security-monitor'],
        'organizations'    => ['Organizations', '/super-admin/organizations'],
        'admins'           => ['Admins', '/super-admin/admins'],
        'voters'           => ['Voters', '/super-admin/voters'],
        'settings'         => ['Settings', '/super-admin/settings'],
    ],
    'admin' => [
        'dashboard' => ['Dashboard', '/admin/dashboard'],
        'elections' => ['Elections', '/admin/elections'],
        'voters'    => ['Voters', '/admin/voters'],
        'results'   => ['Results', '/admin/results'],
        'settings'  => ['Settings', '/admin/settings'],
    ],
    'voter' => [
        'home'          => ['Home', '/voter/home'],
        'organizations' => ['Organizations', '/voter/organizations'],
        'elections'     => ['Elections', '/voter/elections'],
        'results'       => ['Results', '/voter/results'],
        'settings'      => ['Settings', '/voter/settings'],
    ],
];
$sidebar_items = $sidebar_menus[$sidebar_user['role'] ?? ''] ?? [];
$active_menu = $active_menu ?? '';
?>
<input type="checkbox" id="sidebar-toggle" class="sidebar-toggle-input">
<label for="sidebar-toggle" class="sidebar-toggle-btn">
    <svg class="icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    <span>Menu</span>
</label>
<aside class="sidebar">
    <nav aria-label="Sidebar">
        <ul class="sidebar-menu">
<?php foreach ($sidebar_items as $key => [$label, $path]): ?>
            <li>
                <a class="sidebar-link<?= $key === $active_menu ? ' is-active' : '' ?>" href="<?= e($path) ?>"<?= $key === $active_menu ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            </li>
<?php endforeach; ?>
        </ul>
    </nav>
</aside>
