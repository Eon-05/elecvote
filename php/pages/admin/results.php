<?php
// Admin results: turnout while open or closed, tallies after Close, and Publish (FR-31, FR-32, BR-16)
// the Admin never sees who voted for whom: tallies come from the tally view, turnout from the participation list
require_once ROOT_PATH . '/php/core/membership.php';
require_once ROOT_PATH . '/php/core/voting.php';
require_once ROOT_PATH . '/php/core/pagination.php';

$user = current_user();
$ctx = admin_context($user);
$org_id = (int) $ctx['org']['id'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $id = (int) post_text('election_id');
    if (post_text('action') === 'publish') {
        $problem = election_publish($user['id_number'], $org_id, $id);
        flash_set($problem === null ? 'success' : 'error', $problem ?? 'Results published.');
    } else {
        flash_set('error', 'That action is not available.');
    }
    redirect('/admin/results?election=' . $id);
}

// Draft elections have nothing to show yet
$list = db_all(
    "SELECT id, name, status, results_published FROM elections WHERE organization_id = ? AND status IN ('open', 'closed') ORDER BY start_at DESC, id DESC",
    [$org_id]
);
$election = null;
$raw_id = $_GET['election'] ?? '';
$wanted = (is_string($raw_id) && ctype_digit($raw_id)) ? (int) $raw_id : 0;
foreach ($list as $row) {
    if ((int) $row['id'] === $wanted) {
        $election = election_find($org_id, $wanted);
    }
}
if ($election === null && $list !== []) {
    $election = election_find($org_id, (int) $list[0]['id']);
}

$tally = [];
$counts = ['total' => 0, 'voted' => 0];
$rows = [];
$p = null;
$q = list_search_text();
if ($election !== null) {
    $eid = (int) $election['id'];
    if ($election['status'] === 'closed') {
        $tally = voting_tally($eid);
    }
    [$limit_sql, $limit_args] = voting_turnout_limit($election);
    $counts_row = db_one(
        "SELECT COUNT(*) AS total, COALESCE(SUM(t.vote_status = 'voted'), 0) AS voted FROM v_voter_turnout t WHERE t.election_id = ?" . $limit_sql,
        array_merge([$eid], $limit_args)
    );
    $counts = ['total' => (int) ($counts_row['total'] ?? 0), 'voted' => (int) ($counts_row['voted'] ?? 0)];

    [$clause, $params] = list_search_clause($q, ["CONCAT_WS(' ', t.first_name, t.family_name)", 't.member_id']);
    $where = ' FROM v_voter_turnout t WHERE t.election_id = ?' . $limit_sql . $clause;
    $args = array_merge([$eid], $limit_args, $params);
    $total = (int) (db_one('SELECT COUNT(*) AS n' . $where, $args)['n'] ?? 0);
    $p = paginate($total);
    $rows = db_all(
        'SELECT t.first_name, t.family_name, t.member_id, t.vote_status' . $where
        . ' ORDER BY t.family_name, t.first_name, t.user_id LIMIT ' . (int) $p['per_page'] . ' OFFSET ' . (int) $p['offset'],
        $args
    );
}
$percent = $counts['total'] > 0 ? (int) round($counts['voted'] * 100 / $counts['total']) : 0;

$page_title  = 'Results';
$theme_class = 'theme-admin';
$stylesheets = ['app', 'admin', 'vote'];
$scripts     = ['dialogs'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'results';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
<?php
$card_title = 'Results';
$card_note  = 'Follow turnout while an election is open. Tallies show after it is closed.';
require ROOT_PATH . '/php/templates/org-card.php';
?>
<?php if ($election === null): ?>
        <section class="card list-card"><p class="table-empty">No started elections yet. Results appear here once an election is open.</p></section>
<?php else: ?>
        <div class="toolbar">
            <form class="results-pick" method="get" action="/admin/results">
                <label class="sr-only" for="pick-election">Election</label>
                <select class="input" id="pick-election" name="election" data-switch-submit>
<?php foreach ($list as $row): ?>
                    <option value="<?= (int) $row['id'] ?>"<?= (int) $row['id'] === (int) $election['id'] ? ' selected' : '' ?>><?= e($row['name']) ?></option>
<?php endforeach; ?>
                </select>
                <noscript><button class="btn btn-outline btn-sm" type="submit">Show</button></noscript>
            </form>
            <span class="badge <?= e(election_badge($election['status'])) ?>"><?= e(ELECTION_STATUSES[$election['status']]) ?></span>
<?php if ((int) $election['results_published'] === 1): ?>
            <span class="badge badge-green">Published</span>
<?php elseif ($election['status'] === 'closed'): ?>
            <form method="post" action="/admin/results">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="publish">
                <input type="hidden" name="election_id" value="<?= (int) $election['id'] ?>">
                <button class="btn btn-primary" type="submit"
                    data-confirm-title="Publish the results?"
                    data-confirm-text="Voters of this organization will be able to see the results. This cannot be undone."
                    data-confirm-button="Publish">Publish results</button>
            </form>
<?php endif; ?>
        </div>

        <div class="results-grid">
            <section class="card result-card">
                <h2 class="panel-title">Tallies</h2>
<?php if ($election['status'] === 'closed'): ?>
<?php render_tally($tally, false); ?>
                <p class="mf-note">No voter is linked to a choice.</p>
<?php else: ?>
                <p class="lock-note">Tallies unlock after the election is closed.</p>
<?php endif; ?>
            </section>

            <section class="card result-card">
                <h2 class="panel-title">Turnout</h2>
                <progress class="turnout-bar" max="<?= max(1, $counts['total']) ?>" value="<?= $counts['voted'] ?>" aria-label="Turnout"></progress>
                <p class="mf-note"><?= $counts['voted'] ?> voted, <?= $counts['total'] - $counts['voted'] ?> not yet voted (<?= $percent ?>%)</p>
                <form class="search-form results-search" method="get" action="/admin/results" role="search">
                    <input type="hidden" name="election" value="<?= (int) $election['id'] ?>">
                    <label class="sr-only" for="list-search">Search member</label>
                    <input class="input search-input" type="search" id="list-search" name="q" value="<?= e($q) ?>" placeholder="Search member" maxlength="100" autocomplete="off" data-autosubmit>
                </form>
                <div class="table-wrap">
                    <table class="list-table">
                        <thead><tr><th>Name</th><th>Member ID</th><th>Status</th></tr></thead>
                        <tbody>
<?php if ($rows === []): ?>
                            <tr><td class="table-empty" colspan="3"><?= $q !== '' ? 'No members match your search.' : 'No eligible members yet.' ?></td></tr>
<?php endif; ?>
<?php foreach ($rows as $row): ?>
                            <tr>
                                <td><?= e($row['first_name'] . ' ' . $row['family_name']) ?></td>
                                <td><?= e($row['member_id']) ?></td>
                                <td><span class="badge <?= $row['vote_status'] === 'voted' ? 'badge-green' : 'badge-gray' ?>"><?= $row['vote_status'] === 'voted' ? 'Voted' : 'Not voted' ?></span></td>
                            </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
<?php render_pager($p, '/admin/results', array_filter(['election' => (string) (int) $election['id'], 'q' => $q], static fn($v) => $v !== '')); ?>
            </section>
        </div>
<?php endif; ?>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
