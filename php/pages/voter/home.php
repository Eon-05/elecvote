<?php
// Voter home: my organizations, open elections, and notifications (X.2.4)
require_once ROOT_PATH . '/php/core/voting.php';

$user = current_user();
$uid = $user['id_number'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (post_text('action') === 'mark_read') {
        db_query('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$uid]);
        flash_set('success', 'Notifications marked as read.');
    }
    redirect('/voter/home');
}

$orgs = db_all(
    "SELECT o.id, o.name, o.status AS org_status, m.status
     FROM memberships m JOIN organizations o ON o.id = m.organization_id
     WHERE m.user_id = ? AND m.status IN ('pending', 'approved', 'rejected')
     ORDER BY m.applied_at DESC, m.id DESC LIMIT 5",
    [$uid]
);

$open = db_all(
    'SELECT e.id, e.name, e.start_at, e.end_at, o.name AS org_name, o.status AS org_status, vp.receipt_ref '
    . voting_list_from() . " WHERE e.status = 'open' AND " . voting_limit_sql() . ' ORDER BY e.end_at ASC, e.id DESC LIMIT 5',
    [$uid, $uid]
);

$notes = db_all('SELECT id, message, link, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5', [$uid]);
$unread = (int) (db_one('SELECT COUNT(*) AS n FROM notifications WHERE user_id = ? AND is_read = 0', [$uid])['n'] ?? 0);

$status_badge = ['approved' => 'badge-green', 'pending' => 'badge-yellow', 'rejected' => 'badge-red'];

$page_title  = 'Home';
$theme_class = 'theme-voter';
$stylesheets = ['app', 'voter', 'vote', 'home'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'home';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <section class="card welcome-card">
            <h1>Welcome, <?= e($user['first_name']) ?></h1>
            <p>Join your organizations, then vote in their open elections.</p>
        </section>

        <div class="home-cards home-cards-3">
            <section class="card result-card">
                <h2 class="panel-title">My organizations</h2>
<?php if ($orgs === []): ?>
                <p class="mf-note">You have not applied to an organization yet.</p>
<?php endif; ?>
                <ul class="home-list">
<?php foreach ($orgs as $row): ?>
                    <li>
                        <span class="home-list-text"><?= e($row['name']) ?><?= $row['org_status'] !== 'active' ? ' <small class="muted-text">(inactive)</small>' : '' ?></span>
                        <span class="badge <?= e($status_badge[$row['status']] ?? 'badge-gray') ?>"><?= e(ucfirst($row['status'])) ?></span>
                    </li>
<?php endforeach; ?>
                </ul>
                <a class="btn btn-outline" href="/voter/organizations">Browse organizations</a>
            </section>

            <section class="card result-card">
                <h2 class="panel-title">Open elections</h2>
<?php if ($open === []): ?>
                <p class="mf-note">No open elections right now.</p>
<?php endif; ?>
                <ul class="home-list">
<?php foreach ($open as $row): ?>
                    <li>
                        <span class="home-list-text"><strong><?= e($row['name']) ?></strong><small class="muted-text"><?= e($row['org_name']) ?></small></span>
<?php if ($row['receipt_ref'] !== null): ?>
                        <span class="badge badge-green">Voted</span>
<?php elseif ($row['org_status'] !== 'active'): ?>
                        <span class="badge badge-yellow">Paused</span>
<?php elseif (strtotime($row['start_at']) > time()): ?>
                        <span class="muted-text">Opens <?= e(date('M j', strtotime($row['start_at']))) ?></span>
<?php elseif (strtotime($row['end_at']) < time()): ?>
                        <span class="muted-text">Ended</span>
<?php else: ?>
                        <a class="btn btn-primary btn-sm" href="/voter/ballot?election=<?= (int) $row['id'] ?>">Vote now</a>
<?php endif; ?>
                    </li>
<?php endforeach; ?>
                </ul>
                <a class="btn btn-outline" href="/voter/elections">All elections</a>
            </section>

            <section class="card result-card">
                <h2 class="panel-title">Notifications</h2>
<?php if ($notes === []): ?>
                <p class="mf-note">No notifications yet.</p>
<?php endif; ?>
                <ul class="home-list">
<?php foreach ($notes as $note): ?>
<?php $link = (string) $note['link']; $safe = ($link !== '' && $link[0] === '/' && !str_starts_with($link, '//')); ?>
                    <li class="<?= (int) $note['is_read'] === 0 ? 'is-unread' : '' ?>">
                        <span class="home-list-text">
<?php if ($safe): ?>
                            <a href="<?= e($link) ?>"><?= e($note['message']) ?></a>
<?php else: ?>
                            <?= e($note['message']) ?>
<?php endif; ?>
                            <small class="muted-text"><?= e(date('M j, g:i A', strtotime($note['created_at']))) ?></small>
                        </span>
                    </li>
<?php endforeach; ?>
                </ul>
<?php if ($unread > 0): ?>
                <form method="post" action="/voter/home">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_read">
                    <button class="btn btn-outline" type="submit">Mark all as read</button>
                </form>
<?php endif; ?>
            </section>
        </div>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
