<?php
// Admin dashboard: counts, pending applications, and the turnout of the open election (X.2.3)
require_once ROOT_PATH . '/php/core/membership.php';
require_once ROOT_PATH . '/php/core/voting.php';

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
$stylesheets = ['app', 'admin', 'vote', 'home'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'dashboard';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <section class="card welcome-card">
            <h1>Welcome back, <?= e($user['first_name']) ?></h1>
            <p>Review applications, run your elections, and follow turnout for <?= e($org['name']) ?>.</p>
        </section>
<?php if ($org['status'] !== 'active'): ?>
        <p class="org-notice">This organization is inactive. Voting is paused until the Super Admin activates it again.</p>
<?php endif; ?>

        <div class="home-cards home-cards-4">
            <a class="card home-card" href="/admin/elections">
                <span class="home-card-label">Elections</span>
                <strong class="home-card-value"><?= $elections_total ?></strong>
                <span class="home-card-detail"><?= $elections_open ?> open now</span>
            </a>
            <a class="card home-card" href="/admin/voters?tab=pending">
                <span class="home-card-label">Pending applications</span>
                <strong class="home-card-value"><?= $member_counts['pending'] ?></strong>
                <span class="home-card-detail">Waiting for review</span>
            </a>
            <a class="card home-card" href="/admin/voters?tab=approved">
                <span class="home-card-label">Approved members</span>
                <strong class="home-card-value"><?= $member_counts['approved'] ?></strong>
                <span class="home-card-detail">Can vote</span>
            </a>
            <div class="card home-card">
                <span class="home-card-label">Turnout, open election</span>
<?php if ($open !== null): ?>
                <strong class="home-card-value"><?= $percent ?>%</strong>
                <span class="home-card-detail"><?= $voted ?> of <?= $eligible ?> voted</span>
<?php else: ?>
                <strong class="home-card-value">-</strong>
                <span class="home-card-detail">No open election</span>
<?php endif; ?>
            </div>
        </div>

        <div class="home-split">
            <section class="card result-card">
                <h2 class="panel-title">Pending applications</h2>
                <div class="table-wrap">
                    <table class="list-table">
                        <thead><tr><th>Applicant</th><th>Member ID</th><th>Applied</th><th></th></tr></thead>
                        <tbody>
<?php if ($pending === []): ?>
                            <tr><td class="table-empty" colspan="4">No applications are waiting.</td></tr>
<?php endif; ?>
<?php foreach ($pending as $row): ?>
                            <tr>
                                <td><?= e($row['first_name'] . ' ' . $row['family_name']) ?></td>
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
                <h2 class="panel-title"><?= e($open['name']) ?></h2>
                <p><span class="badge badge-green">Open</span></p>
                <p class="mf-note">Turnout only. Tallies unlock after Close.</p>
                <progress class="turnout-bar" max="<?= max(1, $eligible) ?>" value="<?= $voted ?>" aria-label="Turnout"></progress>
                <p class="mf-note"><?= $voted ?> voted, <?= $eligible - $voted ?> not yet voted</p>
                <a class="btn btn-primary" href="/admin/results?election=<?= (int) $open['id'] ?>">View turnout</a>
<?php else: ?>
                <h2 class="panel-title">Open election</h2>
                <p class="mf-note">No election is open right now.</p>
                <a class="btn btn-outline" href="/admin/elections">Go to elections</a>
<?php endif; ?>
            </section>
        </div>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
