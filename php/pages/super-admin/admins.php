<?php
// Super Admin: Admins (FR-15). One row per Admin, with search and Activate / Deactivate for the account.
// Assigning and removing Admins is done on the organization page (X.2.2)

require_once ROOT_PATH . '/php/core/pagination.php';
require_once ROOT_PATH . '/php/core/organizations.php';

$actor = current_user()['id_number'];
$base  = '/super-admin/admins';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_text('action') === 'account_status') {
    $target = db_one(
        "SELECT id_number, status FROM users WHERE id_number = ? AND email_verified = 1 AND role = 'admin'",
        [post_text('user_id')]
    );
    if ($target === null || $target['id_number'] === $actor) {
        flash_set('error', 'That account could not be found.');
    } else {
        $new = $target['status'] === 'active' ? 'inactive' : 'active';
        db_query('UPDATE users SET status = ? WHERE id_number = ?', [$new, $target['id_number']]);
        log_event('ACCOUNT_STATUS_CHANGED', null, $actor, 'user: ' . $target['id_number'] . ' now ' . $new);
        flash_set('success', $new === 'active' ? 'Account activated.' : 'Account deactivated.');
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
[$clause, $params] = list_search_clause($q, [
    "CONCAT(u.first_name, ' ', u.family_name)",
    'u.email',
    "(SELECT GROUP_CONCAT(v.organization_name SEPARATOR ' ') FROM v_org_admins v WHERE v.user_id = u.id_number)",
]);
$where = " WHERE u.email_verified = 1 AND u.role = 'admin'" . $clause;
$count = db_one('SELECT COUNT(*) AS total FROM users u' . $where, $params);
$p = paginate((int) $count['total']);
$rows = db_all(
    'SELECT u.id_number, u.first_name, u.family_name, u.email, u.status, u.photo,
            (SELECT MIN(v.assigned_at) FROM v_org_admins v WHERE v.user_id = u.id_number) AS assigned_at
     FROM users u' . $where . '
     ORDER BY u.family_name, u.first_name LIMIT ' . (int) $p['per_page'] . ' OFFSET ' . (int) $p['offset'],
    $params
);

// the organizations of the Admins on this page
$orgs_of = [];
if ($rows) {
    $ids = array_column($rows, 'id_number');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    foreach (db_all('SELECT user_id, organization_name FROM v_org_admins WHERE user_id IN (' . $marks . ') ORDER BY assigned_at ASC, organization_name', $ids) as $o) {
        $orgs_of[$o['user_id']][] = $o['organization_name'];
    }
}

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
        <p class="page-note">One row per Admin. Assign and remove Admins from the organization page.</p>

        <div class="toolbar">
            <?php render_search($base, $q, 'Search admins'); ?>
        </div>

        <section class="card list-card">
            <div class="table-wrap">
                <table class="list-table">
                    <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Organization</th><th scope="col">Account</th><th scope="col">Assigned</th><th scope="col">Action</th></tr></thead>
                    <tbody>
<?php foreach ($rows as $row): ?>
<?php $own = $orgs_of[$row['id_number']] ?? []; ?>
                        <tr>
                            <td><div class="org-cell"><?= person_avatar($row['id_number'], $row['photo']) ?><span><?= e($row['first_name'] . ' ' . $row['family_name']) ?></span></div></td>
                            <td><?= e($row['email']) ?></td>
                            <td>
<?php if (count($own) > 1): ?>
                                <select class="input org-select" aria-label="Organizations of <?= e($row['first_name'] . ' ' . $row['family_name']) ?>">
<?php foreach ($own as $org_name): ?>
                                    <option><?= e($org_name) ?></option>
<?php endforeach; ?>
                                </select>
<?php elseif ($own): ?>
                                <?= e($own[0]) ?>
<?php else: ?>
                                <span class="cell-note">Not assigned</span>
<?php endif; ?>
                            </td>
                            <td><span class="badge <?= $row['status'] === 'active' ? 'badge-green' : 'badge-red' ?>"><?= $row['status'] === 'active' ? 'Active' : 'Inactive' ?></span></td>
                            <td><?= $row['assigned_at'] !== null ? e(date('Y-m-d', strtotime($row['assigned_at']))) : '-' ?></td>
                            <td>
                                <form method="post" action="<?= e($base) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="account_status">
                                    <input type="hidden" name="user_id" value="<?= e($row['id_number']) ?>">
                                    <input type="hidden" name="q" value="<?= e($q) ?>">
                                    <input type="hidden" name="page" value="<?= (int) $p['page'] ?>">
<?php if ($row['status'] === 'active'): ?>
                                    <button class="btn-chip" type="submit" data-confirm-title="Deactivate this account?" data-confirm-text="This person can no longer log in until the account is activated again. Nothing is deleted." data-confirm-button="Deactivate" data-confirm-danger>Deactivate</button>
<?php else: ?>
                                    <button class="btn-chip" type="submit">Activate</button>
<?php endif; ?>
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
