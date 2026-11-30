<?php
// Voter results: closed elections of the voter's organizations. Tallies show only after Publish (FR-32, BR-17)
require_once ROOT_PATH . '/php/core/voting.php';

$user = current_user();
$uid = $user['id_number'];

$list = db_all(
    'SELECT e.id, e.name, e.start_at, e.end_at, e.results_published, o.name AS org_name '
    . voting_list_from() . " WHERE e.status = 'closed' AND " . voting_limit_sql() . ' ORDER BY e.end_at DESC, e.id DESC',
    [$uid, $uid]
);

$chosen = null;
$raw_id = $_GET['election'] ?? '';
if (is_string($raw_id) && ctype_digit($raw_id)) {
    $found = voting_find($uid, (int) $raw_id);
    if ($found !== null && $found['status'] === 'closed') {
        $chosen = $found;
    }
}
$tally = [];
$votes_cast = 0;
if ($chosen !== null && (int) $chosen['results_published'] === 1) {
    $tally = voting_tally((int) $chosen['id']);
    $votes_cast = (int) (db_one('SELECT COUNT(*) AS n FROM voter_participation WHERE election_id = ?', [(int) $chosen['id']])['n'] ?? 0);
}

$page_title  = 'Results';
$theme_class = 'theme-voter';
$stylesheets = ['app', 'voter', 'vote'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'results';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <h1 class="page-title">Results</h1>
        <p class="page-note">Results of closed elections appear here after the Admin publishes them.</p>

<?php if ($chosen !== null && (int) $chosen['results_published'] === 1): ?>
        <section class="card result-card">
            <h2 class="panel-title"><?= e($chosen['name']) ?></h2>
            <p class="mf-note"><?= e($chosen['org_name']) ?>. <?= $votes_cast ?> vote<?= $votes_cast === 1 ? '' : 's' ?> cast.</p>
<?php render_tally($tally, true); ?>
        </section>
<?php endif; ?>

        <section class="card list-card">
            <div class="table-wrap">
                <table class="list-table">
                    <thead>
                        <tr><th>Election</th><th>Organization</th><th>Ended</th><th>Results</th></tr>
                    </thead>
                    <tbody>
<?php if ($list === []): ?>
                        <tr><td class="table-empty" colspan="4">No closed elections yet.</td></tr>
<?php endif; ?>
<?php foreach ($list as $row): ?>
                        <tr>
                            <td><strong class="cell-title"><?= e($row['name']) ?></strong></td>
                            <td><?= e($row['org_name']) ?></td>
                            <td><?= e(date('M j, Y', strtotime($row['end_at']))) ?></td>
                            <td>
<?php if ((int) $row['results_published'] === 1): ?>
                                <a class="btn-chip" href="/voter/results?election=<?= (int) $row['id'] ?>">View results</a>
<?php else: ?>
                                <span class="muted-text">Not published</span>
<?php endif; ?>
                            </td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
