<?php
// Super Admin: Voters (FR-15). List with search, and Activate / Deactivate for the account.
// Verified Voter and Admin accounts are listed. A deactivated account cannot log in (BR-19)

require_once ROOT_PATH . '/php/core/pagination.php';
require_once ROOT_PATH . '/php/core/organizations.php';

$actor = current_user()['id_number'];
$base  = '/super-admin/voters';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_text('action') === 'account_status') {
    $target = db_one(
        "SELECT id_number, status FROM users WHERE id_number = ? AND email_verified = 1 AND role IN ('voter', 'admin')",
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
[$clause, $params] = list_search_clause($q, ["CONCAT(first_name, ' ', family_name)", 'id_number', 'username', 'email']);
$where = " WHERE email_verified = 1 AND role IN ('voter', 'admin')" . $clause;
$count = db_one('SELECT COUNT(*) AS total FROM users' . $where, $params);
$p = paginate((int) $count['total']);
$rows = db_all(
    'SELECT id_number, first_name, family_name, email, username, role, status, photo FROM users' . $where . '
     ORDER BY family_name, first_name LIMIT ' . (int) $p['per_page'] . ' OFFSET ' . (int) $p['offset'],
    $params
);

$page_title  = 'Voters';
$theme_class = 'theme-super-admin';
$stylesheets = ['app', 'super-admin'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'voters';

require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <h1 class="page-title">Voters</h1>
        <p class="page-note">Search by name, ID Number, username, or email. Deactivated accounts cannot log in.</p>

        <div class="toolbar">
            <?php render_search($base, $q, 'Search voters'); ?>
        </div>

        <section class="card list-card">
            <div class="table-wrap">
                <table class="list-table">
                    <thead><tr><th scope="col">ID Number</th><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Username</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                    <tbody>
<?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['id_number']) ?></td>
                            <td><div class="org-cell"><?= person_avatar($row['id_number'], $row['photo']) ?><span><?= e($row['first_name'] . ' ' . $row['family_name']) ?><?= $row['role'] === 'admin' ? ' <span class="badge badge-gray">Admin</span>' : '' ?></span></div></td>
                            <td><?= e($row['email']) ?></td>
                            <td><?= e($row['username']) ?></td>
                            <td><span class="badge <?= $row['status'] === 'active' ? 'badge-green' : 'badge-red' ?>"><?= $row['status'] === 'active' ? 'Active' : 'Inactive' ?></span></td>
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
                        <tr><td class="table-empty" colspan="6"><?= $q !== '' ? 'No voters match your search.' : 'No voters yet.' ?></td></tr>
<?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php render_pager($p, $base, $q !== '' ? ['q' => $q] : []); ?>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
