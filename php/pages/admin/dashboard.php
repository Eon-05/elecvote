<?php
// Admin dashboard: counts, pending applications, and the turnout of the open election (X.2.3)
require_once ROOT_PATH . '/php/core/membership.php';
require_once ROOT_PATH . '/php/core/voting.php';
require_once ROOT_PATH . '/php/templates/admin-ui.php';

$user = current_user();
$ctx = admin_context($user);
$org = $ctx['org'];
$org_id = (int) $org['id'];

$el = db_one("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'open'), 0) AS open_now FROM elections WHERE organization_id = ?", [$org_id]);
$elections_total = (int) ($el['total'] ?? 0);
$elections_open = (int) ($el['open_now'] ?? 0);

$member_counts = ['pending' => 0, 'approved' => 0];
foreach (db_all(
    "SELECT status, COUNT(*) AS n FROM memberships WHERE organization_id = ? AND status IN ('pending', 'approved') GROUP BY status",
    [$org_id]
) as $row) {
    $member_counts[$row['status']] = (int) $row['n'];
}

$pending = db_all(
    "SELECT user_id, first_name, family_name, member_id, applied_at FROM v_member_applications
     WHERE organization_id = ? AND status = 'pending' ORDER BY applied_at ASC, membership_id ASC LIMIT 5",
    [$org_id]
);
$photos = admin_photos(array_column($pending, 'user_id'));

// the newest open election, with its turnout among the members who may vote in it
$open = db_one(
    "SELECT id, name, organization_id, limit_field_id, limit_value FROM elections
     WHERE organization_id = ? AND status = 'open' ORDER BY start_at DESC, id DESC LIMIT 1",
    [$org_id]
);
$voted = 0;
$eligible = 0;
if ($open !== null) {
    [$limit_sql, $limit_args] = voting_turnout_limit($open);
    $row = db_one(
        "SELECT COUNT(*) AS total, COALESCE(SUM(t.vote_status = 'voted'), 0) AS voted FROM v_voter_turnout t WHERE t.election_id = ?" . $limit_sql,
        array_merge([(int) $open['id']], $limit_args)
    );
    $eligible = (int) ($row['total'] ?? 0);
    $voted = (int) ($row['voted'] ?? 0);
}
$percent = $eligible > 0 ? (int) round($voted * 100 / $eligible) : 0;

$page_title  = 'Dashboard';
$theme_class = 'theme-admin';
$stylesheets = ['app', 'admin'];
$scripts     = ['dialogs', 'scroll-keep'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'dashboard';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <section class="card welcome-card">
            <h1>Welcome back, <?= current_user()['first_name'] ?>!</h1>
            <p><strong>Administrator</strong></p>
            <p>Manage your organization, oversee members, coordinate elections, and ensure secure and transparent voting.</p>
        </section>

<?php require ROOT_PATH . '/php/templates/org-card.php'; ?>

        <div class="ad-stats">
            <a class="card ad-stat" href="/admin/elections">
                <?= admin_tile('ballot', 22) ?>
                <span class="ad-stat-text">
                    <span class="ad-stat-label">Elections</span>
                    <strong class="ad-stat-value"><?= $elections_total ?></strong>
                    <span class="ad-stat-detail"><?= $elections_open ?> open now</span>
                </span>
                <?= admin_icon('arrow-right', 18) ?>
            </a>
            <a class="card ad-stat" href="/admin/voters?tab=pending">
                <?= admin_tile('clipboard', 22) ?>
                <span class="ad-stat-text">
                    <span class="ad-stat-label">Pending applications</span>
                    <strong class="ad-stat-value"><?= $member_counts['pending'] ?></strong>
                    <span class="ad-stat-detail">Waiting for review</span>
                </span>
                <?= admin_icon('arrow-right', 18) ?>
            </a>
            <a class="card ad-stat" href="/admin/voters?tab=approved">
                <?= admin_tile('users', 22) ?>
                <span class="ad-stat-text">
                    <span class="ad-stat-label">Approved members</span>
                    <strong class="ad-stat-value"><?= $member_counts['approved'] ?></strong>
                    <span class="ad-stat-detail">Can vote</span>
                </span>
                <?= admin_icon('arrow-right', 18) ?>
            </a>
            <div class="card ad-stat">
                <?= admin_tile('chart', 22) ?>
                <span class="ad-stat-text">
                    <span class="ad-stat-label">Turnout, open election</span>
<?php if ($open !== null): ?>
                    <strong class="ad-stat-value"><?= $percent ?>%</strong>
                    <span class="ad-stat-detail"><?= $voted ?> of <?= $eligible ?> voted</span>
<?php else: ?>
                    <strong class="ad-stat-value">-</strong>
                    <span class="ad-stat-detail">No open election</span>
<?php endif; ?>
                </span>
            </div>
        </div>

        <div class="ad-split">
            <section class="card result-card">
                <h2 class="panel-title ad-title"><?= admin_tile('clipboard') ?>Pending applications</h2>
                <div class="table-wrap">
                    <table class="list-table">
                        <thead><tr><th>Applicant</th><th>Member ID</th><th>Applied</th><th><span class="sr-only">Review</span></th></tr></thead>
                        <tbody>
<?php if ($pending === []): ?>
                            <tr><td class="table-empty" colspan="4">No applications are waiting.</td></tr>
<?php endif; ?>
<?php foreach ($pending as $row): ?>
                            <tr>
                                <td><span class="ad-person"><?= admin_avatar($row['user_id'], $photos[$row['user_id']] ?? null) ?><?= e($row['first_name'] . ' ' . $row['family_name']) ?></span></td>
                                <td><?= e($row['member_id']) ?></td>
                                <td><?= e(date('M j', strtotime($row['applied_at']))) ?></td>
                                <td><a class="btn-chip" href="/admin/voters?<?= e(http_build_query(['tab' => 'pending', 'q' => $row['user_id']])) ?>">Review</a></td>
                            </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card result-card">
<?php if ($open !== null): ?>
                <h2 class="panel-title ad-title"><?= admin_tile('ballot') ?><?= e($open['name']) ?></h2>
                <p class="ad-line"><span class="badge badge-green">Open</span></p>
                <p class="ad-line ad-muted">Turnout only. Tallies unlock after Close.</p>
                <progress class="turnout-bar" max="<?= max(1, $eligible) ?>" value="<?= $voted ?>" aria-label="Turnout"></progress>
                <p class="ad-line ad-muted"><?= $voted ?> voted, <?= $eligible - $voted ?> not yet voted</p>
                <a class="btn btn-primary" href="/admin/results?election=<?= (int) $open['id'] ?>">View turnout</a>
<?php else: ?>
                <h2 class="panel-title ad-title"><?= admin_tile('ballot') ?>Open election</h2>
                <p class="ad-line ad-muted">No election is open right now.</p>
                <a class="btn btn-outline" href="/admin/elections">Go to elections</a>
<?php endif; ?>
            </section>
        </div>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
