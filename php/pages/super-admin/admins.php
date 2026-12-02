<?php
// Super Admin: Admins (FR-15). One row per Admin and organization, with search and Remove.
// Assigning is done on the organization page (X.2.2)

require_once ROOT_PATH . '/php/core/pagination.php';
require_once ROOT_PATH . '/php/core/organizations.php';

$actor = current_user()['id_number'];
$base  = '/super-admin/admins';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_text('action') === 'remove_admin') {
    $org_id = ctype_digit(post_text('org_id')) ? (int) post_text('org_id') : 0;
    $problem = org_admin_remove($actor, $org_id, post_text('user_id'));
    if ($problem !== null) {
        flash_set('error', $problem);
    } else {
        flash_set('success', 'Admin removed.');
    }
    $params = [];
    if (post_text('q') !== '') {
        $params['q'] = post_text('q');
    }
    if (ctype_digit(post_text('page')) && (int) post_text('page') > 1) {
        $params['page'] = (int) post_text('page');
    }
    redirect($base . ($params ? '?' . http_build_query($params) : ''));
}

$q = list_search_text();
[$clause, $params] = list_search_clause($q, ["CONCAT(first_name, ' ', family_name)", 'email', 'organization_name']);
$count = db_one('SELECT COUNT(*) AS total FROM v_org_admins WHERE 1 = 1' . $clause, $params);
$p = paginate((int) $count['total']);
$rows = db_all(
    'SELECT organization_id, organization_name, user_id, first_name, family_name, email, user_status, assigned_at,
            (SELECT photo FROM users WHERE id_number = user_id) AS photo
     FROM v_org_admins WHERE 1 = 1' . $clause . '
     ORDER BY family_name, first_name, organization_name LIMIT ' . (int) $p['per_page'] . ' OFFSET ' . (int) $p['offset'],
    $params
);

$page_title  = 'Admins';
$theme_class = 'theme-super-admin';
$stylesheets = ['app', 'super-admin'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'admins';

require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <h1 class="page-title">Admins</h1>
        <p class="page-note">One row per Admin and organization. Assign and remove Admins from the organization page.</p>

        <div class="toolbar">
            <?php render_search($base, $q, 'Search admins'); ?>
        </div>

        <section class="card list-card">
            <div class="table-wrap">
                <table class="list-table">
                    <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Organization</th><th scope="col">Account</th><th scope="col">Assigned</th><th scope="col">Action</th></tr></thead>
                    <tbody>
<?php foreach ($rows as $row): ?>
                        <tr>
                            <td><div class="org-cell"><?= person_avatar($row['user_id'], $row['photo']) ?><span><?= e($row['first_name'] . ' ' . $row['family_name']) ?></span></div></td>
                            <td><?= e($row['email']) ?></td>
                            <td><?= e($row['organization_name']) ?></td>
                            <td><span class="badge <?= $row['user_status'] === 'active' ? 'badge-green' : 'badge-red' ?>"><?= $row['user_status'] === 'active' ? 'Active' : 'Inactive' ?></span></td>
                            <td><?= e(date('Y-m-d', strtotime($row['assigned_at']))) ?></td>
                            <td>
                                <form method="post" action="<?= e($base) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove_admin">
                                    <input type="hidden" name="org_id" value="<?= (int) $row['organization_id'] ?>">
                                    <input type="hidden" name="user_id" value="<?= e($row['user_id']) ?>">
                                    <input type="hidden" name="q" value="<?= e($q) ?>">
                                    <input type="hidden" name="page" value="<?= (int) $p['page'] ?>">
                                    <button class="btn-chip btn-chip-danger" type="submit" data-confirm-title="Remove this Admin?" data-confirm-text="They lose access to this organization. If it is their last one, they become a Voter again." data-confirm-button="Remove" data-confirm-danger>Remove</button>
                                </form>
                            </td>
                        </tr>
<?php endforeach; ?>
<?php if (!$rows): ?>
                        <tr><td class="table-empty" colspan="6"><?= $q !== '' ? 'No Admins match your search.' : 'No Admins yet. Assign one from an organization page.' ?></td></tr>
<?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php render_pager($p, $base, $q !== '' ? ['q' => $q] : []); ?>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
