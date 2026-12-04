<?php
// Voter results: closed elections of the voter's organizations. Tallies show only after Publish (FR-32, BR-17)
require_once ROOT_PATH . '/php/core/voting.php';
require_once ROOT_PATH . '/php/core/organizations.php';
require_once ROOT_PATH . '/php/templates/voter-icons.php';

$user = current_user();
$uid = $user['id_number'];

$list = db_all(
    'SELECT e.id, e.name, e.start_at, e.end_at, e.results_published, o.id AS org_id, o.logo AS org_logo, o.name AS org_name '
    . voting_list_from() . " WHERE e.status = 'closed' AND " . voting_limit_sql() . ' ORDER BY e.end_at DESC, e.id DESC',
    [$uid, $uid]
);

// the open row: the one asked for, or the newest published one when nothing was asked
$open_id = 0;
if (isset($_GET['election'])) {
    $raw_id = $_GET['election'];
    $open_id = (is_string($raw_id) && ctype_digit($raw_id)) ? (int) $raw_id : 0;
} else {
    foreach ($list as $row) {
        if ((int) $row['results_published'] === 1) {
            $open_id = (int) $row['id'];
            break;
        }
    }
}
$tally = [];
$votes_cast = 0;
foreach ($list as $row) {
    if ((int) $row['id'] === $open_id && (int) $row['results_published'] === 1) {
        $tally = voting_tally($open_id);
        $votes_cast = (int) (db_one('SELECT COUNT(*) AS n FROM voter_participation WHERE election_id = ?', [$open_id])['n'] ?? 0);
        break;
    }
}

$page_title  = 'Results';
$theme_class = 'theme-voter';
$stylesheets = ['app', 'voter', 'vote'];
$scripts     = ['voter'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'results';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <h1 class="page-title">Results</h1>
        <p class="page-note">Tap an election to see its results. Only published results can be opened.</p>

<?php if ($list === []): ?>
        <section class="card list-card">
            <p class="table-empty">No closed elections yet.</p>
        </section>
<?php endif; ?>
<?php foreach ($list as $row): ?>
<?php
$published = (int) $row['results_published'] === 1;
$is_open = $published && (int) $row['id'] === $open_id;
$closed_on = date(date('Y', strtotime($row['end_at'])) === date('Y') ? 'M j' : 'M j, Y', strtotime($row['end_at']));
?>
        <section class="card res-item">
<?php if ($published): ?>
            <a class="res-head" href="/voter/results?election=<?= $is_open ? 0 : (int) $row['id'] ?>" aria-expanded="<?= $is_open ? 'true' : 'false' ?>">
<?php else: ?>
            <div class="res-head">
<?php endif; ?>
                <span class="org-chip">
<?php if (!empty($row['org_logo'])): ?>
                    <img src="/api/file?type=logo&amp;id=<?= (int) $row['org_id'] ?>" alt="">
<?php else: ?>
                    <?= e(org_initials($row['org_name'])) ?>
<?php endif; ?>
                </span>
                <span class="res-title">
                    <strong><?= e($row['name']) ?></strong>
                    <small><?= e($row['org_name']) ?> &middot; Closed <?= e($closed_on) ?></small>
                </span>
<?php if ($published): ?>
                <?= voter_badge('published', 'Published') ?>
                <span class="res-chevron"><?= vicon($is_open ? 'up' : 'down', 20) ?></span>
            </a>
<?php else: ?>
                <?= voter_badge('notpub', 'Not published') ?>
                <span class="res-chevron res-lock"><?= vicon('lock', 20) ?></span>
            </div>
<?php endif; ?>
<?php if ($is_open): ?>
            <div class="res-body">
<?php foreach ($tally as $position): ?>
<?php
$total = 0;
foreach ($position['candidates'] as $candidate) {
    $total += (int) $candidate['votes'];
}
?>
                <h3 class="res-position"><?= e($position['name']) ?></h3>
<?php foreach ($position['candidates'] as $candidate): ?>
<?php
$votes = (int) $candidate['votes'];
$percent = $total > 0 ? $votes / $total * 100 : 0;
?>
                <div class="res-row">
                    <span class="res-avatar"><?= vicon('user', 14) ?></span>
                    <span class="res-name"><?= e($candidate['name']) ?></span>
                    <progress class="res-bar" max="100" value="<?= e(round($percent, 1)) ?>"></progress>
                    <strong class="res-votes"><?= $votes ?> vote<?= $votes === 1 ? '' : 's' ?> (<?= (int) round($percent) ?>%)</strong>
                </div>
<?php endforeach; ?>
<?php endforeach; ?>
                <p class="res-foot"><?= $votes_cast ?> vote<?= $votes_cast === 1 ? '' : 's' ?> cast. Published by the Admin.</p>
            </div>
<?php endif; ?>
        </section>
<?php endforeach; ?>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
