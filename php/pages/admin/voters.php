<?php
// Admin voters: pending, approved, and rejected members of the organization being managed
require_once ROOT_PATH . '/php/core/membership.php';
require_once ROOT_PATH . '/php/core/pagination.php';
require_once ROOT_PATH . '/php/templates/admin-ui.php';

const VOTERS_TABS = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];

// link back to the same tab, search, and page
function voters_url(string $tab, string $q, int $page): string
{
    $query = ['tab' => $tab];
    if ($q !== '') {
        $query['q'] = $q;
    }
    if ($page > 1) {
        $query['page'] = $page;
    }
    return '/admin/voters?' . http_build_query($query);
}

$user = current_user();
$ctx = admin_context($user);
$org_id = (int) $ctx['org']['id'];

$tab = (string) ($_GET['tab'] ?? 'pending');
if (!isset(VOTERS_TABS[$tab])) {
    $tab = 'pending';
}
$q = list_search_text();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = post_text('action');
    $membership_id = (int) post_text('membership_id');

    $problem = 'That action is not available.';
    $done = '';
    if ($action === 'approve' || $action === 'reject') {
        $problem = member_decide($user['id_number'], $org_id, $membership_id, $action === 'approve' ? 'approved' : 'rejected');
        $done = $action === 'approve' ? 'Application approved.' : 'Application rejected.';
    } elseif ($action === 'remove') {
        $problem = member_remove($user['id_number'], $org_id, $membership_id);
        $done = 'Member removed.';
    }
    flash_set($problem === null ? 'success' : 'error', $problem ?? $done);

    $back_tab = post_text('tab');
    $back_q = mb_substr(post_text('q'), 0, 100);
    redirect(voters_url(isset(VOTERS_TABS[$back_tab]) ? $back_tab : 'pending', $back_q, (int) post_text('page')));
}

$fields = org_fields_list($org_id);

$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
foreach (db_all(
    "SELECT status, COUNT(*) AS n FROM memberships
     WHERE organization_id = ? AND status IN ('pending', 'approved', 'rejected') GROUP BY status",
    [$org_id]
) as $row) {
    $counts[$row['status']] = (int) $row['n'];
}

[$clause, $params] = list_search_clause($q, ["CONCAT_WS(' ', first_name, middle_name, family_name)", 'member_id', 'user_id']);
$base = 'FROM v_member_applications WHERE organization_id = ? AND status = ?' . $clause;
$args = array_merge([$org_id, $tab], $params);

$total = (int) (db_one('SELECT COUNT(*) AS n ' . $base, $args)['n'] ?? 0);
$p = paginate($total);
$order = $tab === 'pending' ? 'applied_at ASC, membership_id ASC' : 'COALESCE(decided_at, applied_at) DESC, membership_id DESC';
$rows = db_all(
    'SELECT membership_id, user_id, first_name, family_name, member_id, applied_at, decided_at ' . $base
    . ' ORDER BY ' . $order . ' LIMIT ' . (int) $p['per_page'] . ' OFFSET ' . (int) $p['offset'],
    $args
);

$photos = admin_photos(array_column($rows, 'user_id'));

// field answers and file counts for the rows on this page
$answers = [];
$file_counts = [];
if ($rows !== []) {
    $ids = array_map(static fn($r) => (int) $r['membership_id'], $rows);
    $marks = implode(',', array_fill(0, count($ids), '?'));

    foreach (db_all("SELECT membership_id, field_id, value FROM membership_values WHERE membership_id IN ($marks)", $ids) as $row) {
        $answers[(int) $row['membership_id']][(int) $row['field_id']] = $row['value'];
    }
    foreach (db_all("SELECT id, identification_file FROM memberships WHERE id IN ($marks)", $ids) as $row) {
        $file_counts[(int) $row['id']] = $row['identification_file'] !== null ? 1 : 0;
    }
    foreach (db_all("SELECT membership_id, COUNT(*) AS n FROM membership_documents WHERE membership_id IN ($marks) GROUP BY membership_id", $ids) as $row) {
        $file_counts[(int) $row['membership_id']] = ($file_counts[(int) $row['membership_id']] ?? 0) + (int) $row['n'];
    }
}

// the files window, opened from View files
$files_view = null;
$files_id = (int) ($_GET['files'] ?? 0);
if ($files_id > 0) {
    $owner = db_one(
        'SELECT m.id, m.identification_file, u.first_name, u.family_name
         FROM memberships m JOIN users u ON u.id_number = m.user_id
         WHERE m.id = ? AND m.organization_id = ?',
        [$files_id, $org_id]
    );
    if ($owner !== null) {
        $files_view = [
            'owner' => $owner,
            'docs'  => db_all('SELECT id, original_name FROM membership_documents WHERE membership_id = ? ORDER BY id', [$files_id]),
        ];
    }
}

$list_url = voters_url($tab, $q, $p['page']);
$column_count = 5 + count($fields);

$page_title  = 'Voters';
$theme_class = 'theme-admin';
$stylesheets = ['app', 'admin'];
$scripts     = ['dialogs', 'scroll-keep'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'voters';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
<?php require ROOT_PATH . '/php/templates/org-card.php'; ?>
        <div class="ad-page-head">
            <div>
                <h1 class="page-title">Voters</h1>
                <p class="page-note">Review applications and manage the approved members of your organization.</p>
            </div>
            <form class="ad-search" method="get" action="/admin/voters" role="search">
                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                <label class="sr-only" for="list-search">Search name or Member ID</label>
                <span class="ad-input has-icon">
                    <span class="ad-input-icon"><?= admin_icon('search', 18) ?></span>
                    <input class="input" type="search" id="list-search" name="q" value="<?= e($q) ?>" placeholder="Search name or Member ID" maxlength="100" autocomplete="off" data-autosubmit>
                </span>
            </form>
        </div>

        <section class="card list-card">
            <nav class="tabs" aria-label="Application status">
<?php foreach (VOTERS_TABS as $key => $label): ?>
                <a class="tab<?= $key === $tab ? ' is-active' : '' ?>" href="<?= e(voters_url($key, $q, 1)) ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>><?= e($label) ?> (<?= $counts[$key] ?>)</a>
<?php endforeach; ?>
            </nav>
            <div class="table-wrap">
                <table class="list-table">
                    <thead>
                        <tr>
                            <th>ID Number</th>
                            <th>Name</th>
                            <th>Member ID</th>
<?php foreach ($fields as $field): ?>
                            <th><?= e($field['field_name']) ?></th>
<?php endforeach; ?>
<?php if ($tab === 'pending'): ?>
                            <th>Files</th>
                            <th>Actions</th>
<?php elseif ($tab === 'approved'): ?>
                            <th>Status</th>
                            <th><span class="sr-only">Actions</span></th>
<?php else: ?>
                            <th>Status</th>
                            <th>Decided</th>
<?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
<?php if ($rows === []): ?>
                        <tr><td class="table-empty" colspan="<?= $column_count ?>"><?= $q !== '' ? 'No members match your search.' : 'No ' . e($tab) . ' members yet.' ?></td></tr>
<?php endif; ?>
<?php foreach ($rows as $row): ?>
<?php $mid = (int) $row['membership_id']; ?>
                        <tr>
                            <td><?= e($row['user_id']) ?></td>
                            <td><span class="ad-person"><?= admin_avatar($row['user_id'], $photos[$row['user_id']] ?? null) ?><?= e($row['first_name'] . ' ' . $row['family_name']) ?></span></td>
                            <td><?= e($row['member_id']) ?></td>
<?php foreach ($fields as $field): ?>
                            <td><?= e($answers[$mid][(int) $field['id']] ?? '-') ?></td>
<?php endforeach; ?>
<?php if ($tab === 'pending'): ?>
                            <td>
<?php if (($file_counts[$mid] ?? 0) > 0): ?>
                                <a class="btn-chip" href="<?= e(voters_url($tab, $q, $p['page']) . '&files=' . $mid) ?>">View <?= (int) $file_counts[$mid] ?> file<?= $file_counts[$mid] === 1 ? '' : 's' ?></a>
<?php else: ?>
                                <span class="ad-muted">No files</span>
<?php endif; ?>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <form method="post" action="/admin/voters">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="membership_id" value="<?= $mid ?>">
                                        <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                        <input type="hidden" name="q" value="<?= e($q) ?>">
                                        <input type="hidden" name="page" value="<?= (int) $p['page'] ?>">
                                        <button class="btn btn-primary btn-sm" type="submit">Approve</button>
                                    </form>
                                    <form method="post" action="/admin/voters">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="membership_id" value="<?= $mid ?>">
                                        <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                        <input type="hidden" name="q" value="<?= e($q) ?>">
                                        <input type="hidden" name="page" value="<?= (int) $p['page'] ?>">
                                        <button class="btn-chip btn-chip-danger" type="submit">Reject</button>
                                    </form>
                                </div>
                            </td>
<?php elseif ($tab === 'approved'): ?>
                            <td><span class="badge badge-green">Approved</span></td>
                            <td>
                                <form method="post" action="/admin/voters">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="membership_id" value="<?= $mid ?>">
                                        <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                        <input type="hidden" name="q" value="<?= e($q) ?>">
                                        <input type="hidden" name="page" value="<?= (int) $p['page'] ?>">
                                        <button class="btn-chip btn-chip-danger" type="submit"
                                        data-confirm-title="Remove this member?"
                                        data-confirm-text="<?= e($row['first_name'] . ' ' . $row['family_name']) ?> will no longer be able to vote in this organization. Past votes and receipts stay."
                                        data-confirm-button="Remove"
                                        data-confirm-danger="yes">Remove</button>
                                    </form>
                            </td>
<?php else: ?>
                            <td><span class="badge badge-red">Rejected</span></td>
                            <td><?= e($row['decided_at'] !== null ? date('M j', strtotime($row['decided_at'])) : '-') ?></td>
<?php endif; ?>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
<?php admin_pager($p, '/admin/voters', array_filter(['tab' => $tab, 'q' => $q], static fn($v) => $v !== '')); ?>
        </section>
    </main>
</div>

<?php if ($files_view !== null): ?>
<dialog class="dialog ad-dialog" data-autoopen data-close-href="<?= e($list_url) ?>" aria-labelledby="files-title" open>
    <div class="dialog-body">
        <div class="dialog-head">
            <?= admin_tile('file-text') ?>
            <h2 id="files-title">Files of <?= e($files_view['owner']['first_name'] . ' ' . $files_view['owner']['family_name']) ?></h2>
            <a class="dialog-x" href="<?= e($list_url) ?>" aria-label="Close"><?= admin_icon('x', 20) ?></a>
        </div>
        <ul class="file-list">
<?php if ($files_view['owner']['identification_file'] !== null): ?>
            <li><a href="/api/file?type=identification&amp;id=<?= (int) $files_view['owner']['id'] ?>" target="_blank" rel="noopener">Identification file</a></li>
<?php endif; ?>
<?php foreach ($files_view['docs'] as $doc): ?>
            <li><a href="/api/file?type=document&amp;id=<?= (int) $doc['id'] ?>" target="_blank" rel="noopener"><?= e($doc['original_name']) ?></a></li>
<?php endforeach; ?>
        </ul>
        <div class="dialog-actions">
            <a class="btn btn-outline" href="<?= e($list_url) ?>">Close</a>
        </div>
    </div>
</dialog>
<?php endif; ?>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
