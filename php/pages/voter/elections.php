<?php
// Voter elections: open and closed elections of the organizations the voter belongs to (FR-28)
require_once ROOT_PATH . '/php/core/voting.php';
require_once ROOT_PATH . '/php/core/pagination.php';

const VOTER_TABS = ['open' => 'Open', 'closed' => 'Closed'];

function voter_elections_url(string $tab, string $from, string $to, int $page = 1): string
{
    $query = array_filter(['tab' => $tab, 'from' => $from, 'to' => $to], static fn($v) => $v !== '');
    if ($page > 1) {
        $query['page'] = $page;
    }
    return '/voter/elections?' . http_build_query($query);
}

function voter_valid_date(string $text): ?DateTime
{
    $date = DateTime::createFromFormat('!Y-m-d', $text);
    $problems = DateTime::getLastErrors();
    $clean = $problems === false || ($problems['warning_count'] === 0 && $problems['error_count'] === 0);
    return ($date !== false && $clean) ? $date : null;
}

function voter_day(string $stamp): string
{
    $time = strtotime($stamp);
    return date(date('Y', $time) === date('Y') ? 'M j' : 'M j, Y', $time);
}

$user = current_user();
$uid = $user['id_number'];

$tab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'open';
if (!isset(VOTER_TABS[$tab])) {
    $tab = 'open';
}
$from_text = is_string($_GET['from'] ?? null) ? trim($_GET['from']) : '';
$to_text = is_string($_GET['to'] ?? null) ? trim($_GET['to']) : '';
$from = $from_text !== '' ? voter_valid_date($from_text) : null;
$to = $to_text !== '' ? voter_valid_date($to_text) : null;
$filter_errors = [];
if ($from_text !== '' && $from === null) {
    $filter_errors['from'] = 'Start date must be a real date, like 2026-11-25.';
}
if ($to_text !== '' && $to === null) {
    $filter_errors['to'] = 'End date must be a real date, like 2026-11-25.';
}
if ($from !== null && $to !== null && $to < $from) {
    $filter_errors['to'] = 'End date cannot be earlier than the start date.';
}
if ($filter_errors !== []) {
    $from = $to = null;
}

$where = ' WHERE e.status = ? AND ' . voting_limit_sql();
$args = [$uid, $uid, $tab];
if ($from !== null) {
    $where .= ' AND e.end_at >= ?';
    $args[] = $from->format('Y-m-d') . ' 00:00:00';
}
if ($to !== null) {
    $where .= ' AND e.start_at <= ?';
    $args[] = $to->format('Y-m-d') . ' 23:59:59';
}

$total = (int) (db_one('SELECT COUNT(*) AS n ' . voting_list_from() . $where, $args)['n'] ?? 0);
$p = paginate($total);
$rows = db_all(
    'SELECT e.id, e.name, e.start_at, e.end_at, e.status, e.results_published, o.name AS org_name, o.status AS org_status, vp.receipt_ref '
    . voting_list_from() . $where . ' ORDER BY e.start_at DESC, e.id DESC LIMIT ' . (int) $p['per_page'] . ' OFFSET ' . (int) $p['offset'],
    $args
);
$filtering = $from_text !== '' || $to_text !== '';

$page_title  = 'Elections';
$theme_class = 'theme-voter';
$stylesheets = ['app', 'voter', 'vote'];
$scripts     = ['elections'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'elections';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <h1 class="page-title">Elections</h1>
        <p class="page-note">Vote in the open elections of your organizations, and see the closed ones.</p>

        <div class="toolbar">
            <form class="filters-bar" method="get" action="/voter/elections" data-filter-form>
                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                <div class="field">
                    <label for="from">From</label>
                    <input class="input<?= isset($filter_errors['from']) ? ' is-invalid' : '' ?>" type="date" id="from" name="from" value="<?= e($from_text) ?>">
                    <p class="field-error" id="error-from"><?= e($filter_errors['from'] ?? '') ?></p>
                </div>
                <div class="field">
                    <label for="to">To</label>
                    <input class="input<?= isset($filter_errors['to']) ? ' is-invalid' : '' ?>" type="date" id="to" name="to" value="<?= e($to_text) ?>">
                    <p class="field-error" id="error-to"><?= e($filter_errors['to'] ?? '') ?></p>
                </div>
<?php if ($filtering): ?>
                <a class="btn btn-outline filters-clear" href="<?= e(voter_elections_url($tab, '', '')) ?>">Clear filters</a>
<?php endif; ?>
                <noscript><button class="btn btn-outline filters-clear" type="submit">Apply</button></noscript>
            </form>
        </div>

        <section class="card list-card">
            <nav class="tabs" aria-label="Election status">
<?php foreach (VOTER_TABS as $key => $label): ?>
                <a class="tab<?= $key === $tab ? ' is-active' : '' ?>" href="<?= e(voter_elections_url($key, $from_text, $to_text)) ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
            </nav>
            <div class="table-wrap">
                <table class="list-table">
                    <thead>
                        <tr><th>Election</th><th>Organization</th><th>Period</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
<?php if ($rows === []): ?>
                        <tr><td class="table-empty" colspan="5"><?= $filtering ? 'No elections match your dates.' : 'No ' . e($tab) . ' elections yet.' ?></td></tr>
<?php endif; ?>
<?php foreach ($rows as $row): ?>
<?php
$inactive = $row['org_status'] !== 'active';
$voted = $row['receipt_ref'] !== null;
?>
                        <tr>
                            <td><strong class="cell-title"><?= e($row['name']) ?></strong></td>
                            <td><?= e($row['org_name']) ?></td>
                            <td><?= e(voter_day($row['start_at'])) ?> to <?= e(voter_day($row['end_at'])) ?></td>
                            <td>
<?php if ($row['status'] === 'closed'): ?>
                                <span class="badge badge-red">Closed</span>
<?php elseif ($inactive): ?>
                                <span class="badge badge-yellow">Paused</span>
<?php else: ?>
                                <span class="badge badge-green">Open</span>
<?php endif; ?>
                            </td>
                            <td>
<?php if ($voted): ?>
                                <span class="badge badge-green">Voted</span> <small class="receipt-small"><?= e($row['receipt_ref']) ?></small>
<?php elseif ($row['status'] === 'open' && $inactive): ?>
                                <span class="muted-text">Organization inactive</span>
<?php elseif ($row['status'] === 'open' && strtotime($row['start_at']) > time()): ?>
                                <span class="muted-text">Opens <?= e(voter_day($row['start_at'])) ?></span>
<?php elseif ($row['status'] === 'open' && strtotime($row['end_at']) < time()): ?>
                                <span class="muted-text">Voting period ended</span>
<?php elseif ($row['status'] === 'open'): ?>
                                <a class="btn btn-primary btn-sm" href="/voter/ballot?election=<?= (int) $row['id'] ?>">Vote now</a>
<?php endif; ?>
<?php if ($row['status'] === 'closed'): ?>
<?php if ((int) $row['results_published'] === 1): ?>
                                <a class="btn-chip" href="/voter/results?election=<?= (int) $row['id'] ?>">View results</a>
<?php else: ?>
                                <span class="muted-text">Results not published</span>
<?php endif; ?>
<?php endif; ?>
                            </td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
<?php render_pager($p, '/voter/elections', array_filter(['tab' => $tab, 'from' => $from_text, 'to' => $to_text], static fn($v) => $v !== '')); ?>
        </section>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
