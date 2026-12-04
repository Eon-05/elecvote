<?php
// Admin elections: list with filters, new and edit (details only), Start, Close, Publish, Delete
// the edit page also holds the positions and candidates (8B-2b). Turnout and Tallies links come in 8B-3
require_once ROOT_PATH . '/php/core/membership.php';
require_once ROOT_PATH . '/php/core/elections.php';
require_once ROOT_PATH . '/php/core/candidates.php';
require_once ROOT_PATH . '/php/core/pagination.php';
require_once ROOT_PATH . '/php/templates/form-fields.php';
require_once ROOT_PATH . '/php/templates/admin-ui.php';

// the list address with its filters and page
function elections_url(array $filters, int $page = 1): string
{
    $query = array_filter($filters, static fn($v) => $v !== '');
    if ($page > 1) {
        $query['page'] = $page;
    }
    return '/admin/elections' . ($query ? '?' . http_build_query($query) : '');
}

// a real YYYY-MM-DD date or null
function elections_valid_date(string $text): ?DateTime
{
    $date = DateTime::createFromFormat('!Y-m-d', $text);
    $problems = DateTime::getLastErrors();
    $clean = $problems === false || ($problems['warning_count'] === 0 && $problems['error_count'] === 0);
    return ($date !== false && $clean) ? $date : null;
}

// "Nov 28" and the year too when it is not this year
function elections_day(string $stamp): string
{
    $time = strtotime($stamp);
    return date(date('Y', $time) === date('Y') ? 'M j' : 'M j, Y', $time);
}

function elections_get(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
}

// the edit page of a draft, with extra query values (position, candidate, rename)
function elections_edit_url(int $id, array $extra = []): string
{
    return '/admin/elections?' . http_build_query(['form' => 'edit', 'id' => $id] + $extra);
}

// the Details form values of a saved election
function elections_form_values(array $election): array
{
    return [
        'name'           => $election['name'],
        'description'    => (string) $election['description'],
        'start_at'       => date('Y-m-d\TH:i', strtotime($election['start_at'])),
        'end_at'         => date('Y-m-d\TH:i', strtotime($election['end_at'])),
        'limit_field_id' => $election['limit_field_id'] === null ? '' : (string) $election['limit_field_id'],
        'limit_value'    => (string) $election['limit_value'],
    ];
}

$user = current_user();
$ctx = admin_context($user);
$org_id = (int) $ctx['org']['id'];
$fields = org_fields_list($org_id);

$filters = ['q' => list_search_text(), 'from' => elections_get('from'), 'to' => elections_get('to'), 'status' => elections_get('status')];
if (!isset(ELECTION_STATUSES[$filters['status']])) {
    $filters['status'] = '';
}
$empty_form = ['name' => '', 'description' => '', 'start_at' => '', 'end_at' => '', 'limit_field_id' => '', 'limit_value' => ''];
$values = $empty_form;
$errors = [];
$edit_id = 0;
$show_form = false;
// candidate side form and position rename (edit page only)
$cand_values = ['cand_name' => '', 'cand_biography' => '', 'cand_platform' => '', 'cand_achievements' => ''];
$cand_errors = [];
$cand_position = 0;
$cand_id = 0;
$cand_has_photo = false;
$rename_id = 0;
$add_position_open = false;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = post_text('action');
    $id = (int) post_text('election_id');
    $back = [];
    foreach (['q', 'from', 'to', 'status'] as $key) {
        $back[$key] = mb_substr(post_text('b_' . $key), 0, 100);
    }
    $back_url = elections_url($back, max(1, (int) post_text('b_page')));

    if ($action === 'save') {
        $values = [];
        foreach (array_keys($empty_form) as $key) {
            $values[$key] = post_text($key);
        }
        $existing = $id > 0 ? election_find($org_id, $id) : null;
        if ($id > 0 && ($existing === null || $existing['status'] !== 'draft')) {
            flash_set('error', 'Only a draft election can be edited.');
            redirect($back_url);
        }
        [$errors, $clean] = election_validate($values, $fields);
        if ($errors === []) {
            $new_id = null;
            $problem = election_save($org_id, $user['id_number'], $id, $clean, $new_id);
            if ($problem === null) {
                // a new draft opens its edit page, so positions and candidates can be added
                if ($id === 0 && $new_id !== null) {
                    flash_set('success', 'Draft saved. Now add the positions and candidates.');
                    redirect(elections_edit_url($new_id));
                }
                flash_set('success', 'Draft saved.');
                redirect($back_url);
            }
            $errors['form'] = $problem;
        }
        $show_form = true;
        $edit_id = $id;
    } elseif (in_array($action, ['add_position', 'rename_position', 'remove_position', 'save_candidate', 'remove_candidate'], true)) {
        $problem = election_draft_check($org_id, $id);
        if ($problem !== null) {
            flash_set('error', $problem);
            redirect('/admin/elections');
        }
        $position_id = (int) post_text('position_id');
        $candidate_id = (int) post_text('candidate_id');
        $done = '';

        if ($action === 'save_candidate') {
            $cand_values = [];
            foreach (['cand_name', 'cand_biography', 'cand_platform', 'cand_achievements'] as $key) {
                $cand_values[$key] = post_text($key);
            }
            $cand_in = [
                'name'         => $cand_values['cand_name'],
                'biography'    => $cand_values['cand_biography'],
                'platform'     => $cand_values['cand_platform'],
                'achievements' => $cand_values['cand_achievements'],
            ];
            $photo = isset($_FILES['cand_photo']) && is_array($_FILES['cand_photo']) ? $_FILES['cand_photo'] : null;
            $cand_errors = candidate_validate($cand_in, $photo);
            if ($cand_errors === []) {
                $problem = candidate_save($id, $position_id, $candidate_id, $cand_in, $photo);
                if ($problem === null) {
                    flash_set('success', 'Candidate saved.');
                    redirect(elections_edit_url($id));
                }
                $cand_errors['form'] = $problem;
            }
            // show the page again with the errors. The Details form is filled from the database
            $existing = election_find($org_id, $id);
            $values = elections_form_values($existing);
            $edit_id = $id;
            $cand_position = $position_id;
            $cand_id = $candidate_id;
            $found = $candidate_id > 0 ? candidate_find($id, $candidate_id) : null;
            if ($found !== null) {
                $cand_position = (int) $found['position_id'];
                $cand_has_photo = $found['photo'] !== null;
            }
            $show_form = true;
        } else {
            if ($action === 'add_position') {
                $problem = position_add($id, post_text('position_name'));
                $done = 'Position added.';
            } elseif ($action === 'rename_position') {
                $problem = position_rename($id, $position_id, post_text('position_name'));
                $done = 'Position renamed.';
            } elseif ($action === 'remove_position') {
                $problem = position_remove($id, $position_id);
                $done = 'Position removed.';
            } else {
                $problem = candidate_remove($id, $candidate_id);
                $done = 'Candidate removed.';
            }
            flash_set($problem === null ? 'success' : 'error', $problem ?? $done);
            redirect(elections_edit_url($id));
        }
    } else {
        $problem = 'That action is not available.';
        $done = '';
        if ($action === 'start') {
            $problem = election_start($user['id_number'], $org_id, $id);
            $done = 'Election started.';
        } elseif ($action === 'close') {
            $problem = election_close($user['id_number'], $org_id, $id);
            $done = 'Election closed.';
        } elseif ($action === 'publish') {
            $problem = election_publish($user['id_number'], $org_id, $id);
            $done = 'Results published.';
        } elseif ($action === 'delete') {
            $problem = election_delete($user['id_number'], $org_id, $id);
            $done = 'Draft deleted.';
        }
        flash_set($problem === null ? 'success' : 'error', $problem ?? $done);
        redirect($back_url);
    }
} elseif (($_GET['form'] ?? '') === 'new') {
    $show_form = true;
} elseif (($_GET['form'] ?? '') === 'edit') {
    $edit_id = (int) ($_GET['id'] ?? 0);
    $existing = $edit_id > 0 ? election_find($org_id, $edit_id) : null;
    if ($existing === null || $existing['status'] !== 'draft') {
        flash_set('error', 'Only a draft election can be edited.');
        redirect('/admin/elections');
    }
    $values = elections_form_values($existing);
    $rename_id = (int) ($_GET['rename'] ?? 0);
    $add_position_open = isset($_GET['add_position']);
    $cand_id = (int) ($_GET['candidate'] ?? 0);
    $cand_position = (int) ($_GET['position'] ?? 0);
    if ($cand_id > 0) {
        $found = candidate_find($edit_id, $cand_id);
        if ($found !== null) {
            $cand_position = (int) $found['position_id'];
            $cand_has_photo = $found['photo'] !== null;
            $cand_values = [
                'cand_name'         => $found['name'],
                'cand_biography'    => (string) $found['biography'],
                'cand_platform'     => (string) $found['platform'],
                'cand_achievements' => (string) $found['achievements'],
            ];
        } else {
            $cand_id = 0;
            $cand_position = 0;
        }
    } elseif ($cand_position > 0 && position_find($edit_id, $cand_position) === null) {
        $cand_position = 0;
    }
    $show_form = true;
}

// ---------- list data ----------
$rows = [];
$p = null;
$filter_errors = [];
if (!$show_form) {
    $from = $filters['from'] !== '' ? elections_valid_date($filters['from']) : null;
    $to = $filters['to'] !== '' ? elections_valid_date($filters['to']) : null;
    if ($filters['from'] !== '' && $from === null) {
        $filter_errors['from'] = 'Start date must be a real date, like 2026-11-25.';
    }
    if ($filters['to'] !== '' && $to === null) {
        $filter_errors['to'] = 'End date must be a real date, like 2026-11-25.';
    }
    if ($from !== null && $to !== null && $to < $from) {
        $filter_errors['to'] = 'End date cannot be earlier than the start date.';
    }
    if ($filter_errors !== []) {
        $from = $to = null;
    }

    [$clause, $params] = list_search_clause($filters['q'], ['name']);
    $where = 'WHERE organization_id = ?' . $clause;
    $args = array_merge([$org_id], $params);
    if ($filters['status'] !== '') {
        $where .= ' AND status = ?';
        $args[] = $filters['status'];
    }
    // an election is listed when its period overlaps the chosen dates
    if ($from !== null) {
        $where .= ' AND end_at >= ?';
        $args[] = $from->format('Y-m-d') . ' 00:00:00';
    }
    if ($to !== null) {
        $where .= ' AND start_at <= ?';
        $args[] = $to->format('Y-m-d') . ' 23:59:59';
    }

    $total = (int) (db_one('SELECT COUNT(*) AS n FROM elections ' . $where, $args)['n'] ?? 0);
    $p = paginate($total);
    $rows = db_all(
        'SELECT id, name, description, start_at, end_at, status, results_published FROM elections ' . $where
        . ' ORDER BY start_at DESC, id DESC LIMIT ' . (int) $p['per_page'] . ' OFFSET ' . (int) $p['offset'],
        $args
    );
}
$positions = ($show_form && $edit_id > 0) ? election_positions($edit_id) : [];
$filtering = $filters['q'] !== '' || $filters['from'] !== '' || $filters['to'] !== '' || $filters['status'] !== '';

$candidate_position_name = '';
$rename_position = null;
foreach ($positions as $position) {
    if ((int) $position['id'] === $cand_position) {
        $candidate_position_name = $position['name'];
    }
    if ((int) $position['id'] === $rename_id) {
        $rename_position = $position;
    }
}
$edit_back = $edit_id > 0 ? elections_edit_url($edit_id) : '/admin/elections';

$page_title  = 'Elections';
$theme_class = 'theme-admin';
$stylesheets = ['app', 'admin'];
$scripts     = ['dialogs', 'elections', 'scroll-keep'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'elections';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
<?php require ROOT_PATH . '/php/templates/org-card.php'; ?>
<?php if ($show_form): ?>
        <div class="ad-page-head">
            <div>
                <h1 class="page-title"><?= $edit_id > 0 ? 'Edit election' : 'New election' ?></h1>
                <p class="page-note">Set up the details, then add positions and candidates. It stays a Draft until you start it.</p>
            </div>
            <div class="ad-head-actions">
                <span class="badge badge-yellow">Draft</span>
                <a class="btn btn-outline" href="/admin/elections">Cancel</a>
                <button class="btn btn-primary" type="submit" form="election-form">Save draft</button>
            </div>
        </div>

        <form id="election-form" class="election-form" method="post" action="/admin/elections" data-once novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="election_id" value="<?= (int) $edit_id ?>">
<?php if (!empty($errors['form'])): ?>
            <p class="form-alert" role="alert"><?= e($errors['form']) ?></p>
<?php endif; ?>
            <section class="card settings-card election-card">
                <h2 class="panel-title ad-title"><?= admin_tile('file-text') ?>Details</h2>
<?php
admin_field('name', 'Election name', $values['name'], $errors['name'] ?? '', ['required' => true, 'maxlength' => 150, 'placeholder' => 'e.g. Student Council 2026']);
admin_textarea('description', 'Description', $values['description'], $errors['description'] ?? '', ['rows' => 3, 'maxlength' => 1000, 'placeholder' => 'What this election is for']);
?>
                <div class="form-row-2">
<?php
admin_field('start_at', 'Start date and time', str_replace('T', ' ', $values['start_at']), $errors['start_at'] ?? '', ['required' => true, 'picker' => 'datetime-local', 'maxlength' => 16, 'placeholder' => 'YYYY-MM-DD 08:00']);
admin_field('end_at', 'End date and time', str_replace('T', ' ', $values['end_at']), $errors['end_at'] ?? '', ['required' => true, 'picker' => 'datetime-local', 'maxlength' => 16, 'placeholder' => 'YYYY-MM-DD 17:00']);
?>
                </div>
                <div class="form-row-2">
                    <div class="field">
                        <label for="limit_field_id">Limit to Member Field <span class="optional">optional</span></label>
                        <span class="ad-select is-plain">
                            <select class="input<?= !empty($errors['limit_field_id']) ? ' is-invalid' : '' ?>" id="limit_field_id" name="limit_field_id" data-limit-field aria-describedby="error-limit_field_id">
                                <option value="">None</option>
<?php foreach ($fields as $field): ?>
                                <option value="<?= (int) $field['id'] ?>"<?= (string) $field['id'] === $values['limit_field_id'] ? ' selected' : '' ?>><?= e($field['field_name']) ?></option>
<?php endforeach; ?>
                            </select>
                            <?= admin_icon('chevron-down', 18) ?>
                        </span>
<?php if ($fields === []): ?>
                        <p class="field-hint">This organization has no Member Fields yet. Add them in Settings to limit an election.</p>
<?php endif; ?>
                        <p class="field-error" id="error-limit_field_id"><?= e($errors['limit_field_id'] ?? '') ?></p>
                    </div>
                    <div class="field">
                        <label for="limit_value">Value</label>
                        <span class="ad-select is-plain">
                            <select class="input<?= !empty($errors['limit_value']) ? ' is-invalid' : '' ?>" id="limit_value" name="limit_value" data-limit-value aria-describedby="error-limit_value">
                                <option value="">Choose a value</option>
<?php foreach ($fields as $field): ?>
<?php foreach ($field['values'] as $value): ?>
                                <option value="<?= e($value) ?>" data-field="<?= (int) $field['id'] ?>"<?= ((string) $field['id'] === $values['limit_field_id'] && $value === $values['limit_value']) ? ' selected' : '' ?>><?= e($value) ?></option>
<?php endforeach; ?>
<?php endforeach; ?>
                            </select>
                            <?= admin_icon('chevron-down', 18) ?>
                        </span>
                        <p class="field-error" id="error-limit_value"><?= e($errors['limit_value'] ?? '') ?></p>
                    </div>
                </div>
            </section>
        </form>

        <section class="card settings-card election-card">
            <h2 class="panel-title ad-title"><?= admin_tile('users') ?>Positions and candidates</h2>
<?php if ($edit_id === 0): ?>
            <p class="ad-muted">Save the draft first. Then you can add the positions and their candidates.</p>
<?php else: ?>
<?php if ($positions === []): ?>
            <p class="ad-muted">No positions yet. Add the first one below. Every position needs at least one candidate before the election can start.</p>
<?php endif; ?>
<?php foreach ($positions as $index => $position): ?>
<?php $pid = (int) $position['id']; ?>
            <div class="position-block">
                <div class="position-head">
                    <h3 class="position-title"><?= $index + 1 ?>. <?= e($position['name']) ?></h3>
                    <div class="row-actions">
                        <a class="btn-chip" href="<?= e(elections_edit_url($edit_id, ['rename' => $pid])) ?>">Rename</a>
                        <form method="post" action="/admin/elections">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove_position">
                            <input type="hidden" name="election_id" value="<?= (int) $edit_id ?>">
                            <input type="hidden" name="position_id" value="<?= $pid ?>">
                            <button class="btn-chip btn-chip-danger" type="submit"
                                data-confirm-title="Remove this position?"
                                data-confirm-text="<?= e($position['name']) ?> and all of its candidates will be removed."
                                data-confirm-button="Remove" data-confirm-danger="yes">Remove</button>
                        </form>
                    </div>
                </div>
<?php foreach ($position['candidates'] as $candidate): ?>
                <div class="cand-row">
                    <span class="ad-avatar ad-avatar-lg">
<?php if ($candidate['photo'] !== null): ?>
                        <img src="/api/file?type=candidate&amp;id=<?= (int) $candidate['id'] ?>" alt="">
<?php else: ?>
                        <?= admin_icon('user', 20) ?>
<?php endif; ?>
                    </span>
                    <span class="cand-text">
                        <strong class="cell-title"><?= e($candidate['name']) ?></strong>
<?php if ($candidate['biography'] !== null && $candidate['biography'] !== ''): ?>
                        <span class="cell-sub"><?= e(mb_strimwidth($candidate['biography'], 0, 70, '...', 'UTF-8')) ?></span>
<?php endif; ?>
                    </span>
                    <div class="row-actions">
                        <a class="btn-chip" href="<?= e(elections_edit_url($edit_id, ['candidate' => (int) $candidate['id']])) ?>">Edit</a>
                        <form method="post" action="/admin/elections">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove_candidate">
                            <input type="hidden" name="election_id" value="<?= (int) $edit_id ?>">
                            <input type="hidden" name="candidate_id" value="<?= (int) $candidate['id'] ?>">
                            <button class="btn-chip btn-chip-danger" type="submit"
                                data-confirm-title="Remove this candidate?"
                                data-confirm-text="<?= e($candidate['name']) ?> will be removed from <?= e($position['name']) ?>."
                                data-confirm-button="Remove" data-confirm-danger="yes">Remove</button>
                        </form>
                    </div>
                </div>
<?php endforeach; ?>
                <a class="ad-add" href="<?= e(elections_edit_url($edit_id, ['position' => $pid])) ?>">+ Add candidate</a>
            </div>
<?php endforeach; ?>
            <a class="ad-add" href="<?= e(elections_edit_url($edit_id, ['add_position' => 1])) ?>">+ Add position</a>
<?php endif; ?>
        </section>
<?php else: ?>
        <div class="ad-page-head">
            <div>
                <h1 class="page-title">Elections</h1>
                <p class="page-note">Create, run, and close the elections of your organization.</p>
            </div>
            <div class="ad-head-actions">
                <a class="btn btn-primary" href="/admin/elections?form=new">+ New election</a>
            </div>
        </div>

        <section class="card list-card">
            <form class="ad-filters" method="get" action="/admin/elections" data-filter-form>
<?php
admin_field('q', 'Search', $filters['q'], '', ['type' => 'search', 'icon' => 'search', 'placeholder' => 'Election name', 'maxlength' => 100]);
admin_field('from', 'From', $filters['from'], $filter_errors['from'] ?? '', ['picker' => 'date', 'placeholder' => 'YYYY-MM-DD', 'maxlength' => 10]);
admin_field('to', 'To', $filters['to'], $filter_errors['to'] ?? '', ['picker' => 'date', 'placeholder' => 'YYYY-MM-DD', 'maxlength' => 10]);
?>
                <div class="field">
                    <label for="status">Status</label>
                    <span class="ad-select is-plain">
                        <select class="input" id="status" name="status">
                            <option value="">All</option>
<?php foreach (ELECTION_STATUSES as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
                        </select>
                        <?= admin_icon('chevron-down', 18) ?>
                    </span>
                </div>
                <a class="btn btn-outline ad-clear" href="/admin/elections">Clear filters</a>
                <noscript><button class="btn btn-outline ad-clear" type="submit">Apply</button></noscript>
            </form>

            <div class="table-wrap">
                <table class="list-table">
                    <thead>
                        <tr><th>Election</th><th>Period</th><th>Status</th><th>Results</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
<?php if ($rows === []): ?>
                        <tr><td class="table-empty" colspan="5"><?= $filtering ? 'No elections match your filters.' : 'No elections yet. Click New election to create one.' ?></td></tr>
<?php endif; ?>
<?php foreach ($rows as $row): ?>
<?php
$eid = (int) $row['id'];
$status = $row['status'];
$published = (int) $row['results_published'] === 1;
$hidden = '<input type="hidden" name="election_id" value="' . $eid . '">';
foreach (['q', 'from', 'to', 'status'] as $key) {
    $hidden .= '<input type="hidden" name="b_' . $key . '" value="' . e($filters[$key]) . '">';
}
$hidden .= '<input type="hidden" name="b_page" value="' . (int) $p['page'] . '">';
?>
                        <tr>
                            <td>
                                <strong class="cell-title"><?= e($row['name']) ?></strong>
<?php if ($row['description'] !== null && $row['description'] !== ''): ?>
                                <span class="cell-sub"><?= e(mb_strimwidth($row['description'], 0, 80, '...', 'UTF-8')) ?></span>
<?php endif; ?>
                            </td>
                            <td class="ad-nowrap"><?= e(elections_day($row['start_at'])) ?> to <?= e(elections_day($row['end_at'])) ?></td>
                            <td><span class="badge <?= e(election_badge($status)) ?>"><?= e(ELECTION_STATUSES[$status] ?? $status) ?></span></td>
                            <td><?= $published ? '<span class="badge badge-green">Published</span>' : '<span class="ad-muted">Hidden</span>' ?></td>
                            <td>
                                <div class="row-actions">
<?php if ($status === 'draft'): ?>
                                    <form method="post" action="/admin/elections" data-once>
                                        <?= csrf_field() ?><input type="hidden" name="action" value="start"><?= $hidden ?>
                                        <button class="btn btn-primary btn-sm" type="submit"
                                            data-confirm-title="Start this election?"
                                            data-confirm-text="Voting opens for approved members once the start date is reached. A started election can no longer be edited."
                                            data-confirm-button="Start">Start</button>
                                    </form>
                                    <a class="btn-chip" href="/admin/elections?form=edit&amp;id=<?= $eid ?>">Edit</a>
                                    <form method="post" action="/admin/elections">
                                        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><?= $hidden ?>
                                        <button class="btn-chip btn-chip-danger" type="submit"
                                            data-confirm-title="Delete this draft?"
                                            data-confirm-text="The election, its positions, and its candidates will be removed."
                                            data-confirm-button="Delete" data-confirm-danger="yes">Delete</button>
                                    </form>
<?php elseif ($status === 'open'): ?>
                                    <form method="post" action="/admin/elections">
                                        <?= csrf_field() ?><input type="hidden" name="action" value="close"><?= $hidden ?>
                                        <button class="btn btn-primary btn-sm" type="submit"
                                            data-confirm-title="Close this election?"
                                            data-confirm-text="Voting ends now and cannot be reopened. You will be able to see the tallies."
                                            data-confirm-button="Close">Close</button>
                                    </form>
                                    <a class="btn-chip" href="/admin/results?election=<?= $eid ?>">Turnout</a>
<?php else: ?>
<?php if (!$published): ?>
                                    <form method="post" action="/admin/elections">
                                        <?= csrf_field() ?><input type="hidden" name="action" value="publish"><?= $hidden ?>
                                        <button class="btn btn-primary btn-sm" type="submit"
                                            data-confirm-title="Publish the results?"
                                            data-confirm-text="Voters of this organization will be able to see the results. This cannot be undone."
                                            data-confirm-button="Publish">Publish</button>
                                    </form>
<?php endif; ?>
                                    <a class="btn-chip" href="/admin/results?election=<?= $eid ?>">Tallies</a>
<?php endif; ?>
                                </div>
                            </td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
<?php admin_pager($p, '/admin/elections', array_filter($filters, static fn($v) => $v !== '')); ?>
        </section>
<?php endif; ?>
    </main>
</div>

<?php if ($show_form && $edit_id > 0 && $candidate_position_name !== ''): ?>
<dialog class="dialog ad-dialog" data-autoopen data-close-href="<?= e($edit_back) ?>" aria-labelledby="candidate-title" open>
    <div class="dialog-body">
        <div class="dialog-head">
            <?= admin_tile('user') ?>
            <h2 id="candidate-title">Candidate</h2>
            <a class="dialog-x" href="<?= e($edit_back) ?>" aria-label="Close"><?= admin_icon('x', 20) ?></a>
        </div>
<?php if (!empty($cand_errors['form'])): ?>
        <p class="form-alert" role="alert"><?= e($cand_errors['form']) ?></p>
<?php endif; ?>
        <form method="post" action="/admin/elections" enctype="multipart/form-data" data-once novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_candidate">
            <input type="hidden" name="election_id" value="<?= (int) $edit_id ?>">
            <input type="hidden" name="position_id" value="<?= (int) $cand_position ?>">
            <input type="hidden" name="candidate_id" value="<?= (int) $cand_id ?>">
<?php
admin_field('cand_name', 'Name', $cand_values['cand_name'], $cand_errors['cand_name'] ?? '', ['required' => true, 'maxlength' => 100, 'placeholder' => 'Full name']);
render_upload('cand_photo', 'Photo', $cand_errors, ['kind' => 'image', 'no_marker' => true, 'label_text' => 'Photo', 'title' => 'Choose image. JPG, PNG, up to 2 MB', 'hint' => '']);
if ($cand_has_photo) {
    echo '<p class="field-hint">A photo is saved. Choose a new one to replace it.</p>';
}
admin_textarea('cand_biography', 'Biography', $cand_values['cand_biography'], $cand_errors['cand_biography'] ?? '', ['rows' => 3, 'maxlength' => CANDIDATE_TEXT_MAX, 'placeholder' => 'Short biography']);
admin_textarea('cand_platform', 'Platform and advocacy', $cand_values['cand_platform'], $cand_errors['cand_platform'] ?? '', ['rows' => 3, 'maxlength' => CANDIDATE_TEXT_MAX, 'placeholder' => 'What the candidate stands for']);
admin_textarea('cand_achievements', 'Achievements or qualifications', $cand_values['cand_achievements'], $cand_errors['cand_achievements'] ?? '', ['rows' => 3, 'maxlength' => CANDIDATE_TEXT_MAX, 'placeholder' => 'List achievements']);
?>
            <button class="btn btn-primary btn-block" type="submit">Save candidate</button>
        </form>
    </div>
</dialog>
<?php elseif ($show_form && $edit_id > 0 && $rename_position !== null): ?>
<dialog class="dialog ad-dialog ad-dialog-small" data-autoopen data-close-href="<?= e($edit_back) ?>" aria-labelledby="position-title" open>
    <div class="dialog-body">
        <div class="dialog-head">
            <?= admin_tile('users') ?>
            <h2 id="position-title">Rename position</h2>
            <a class="dialog-x" href="<?= e($edit_back) ?>" aria-label="Close"><?= admin_icon('x', 20) ?></a>
        </div>
        <form method="post" action="/admin/elections" data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="rename_position">
            <input type="hidden" name="election_id" value="<?= (int) $edit_id ?>">
            <input type="hidden" name="position_id" value="<?= (int) $rename_position['id'] ?>">
<?php admin_field('position_name', 'Position name', (string) $rename_position['name'], '', ['required' => true, 'maxlength' => 100, 'placeholder' => 'e.g. President']); ?>
            <button class="btn btn-primary btn-block" type="submit">Save position</button>
        </form>
    </div>
</dialog>
<?php elseif ($show_form && $edit_id > 0 && $add_position_open): ?>
<dialog class="dialog ad-dialog ad-dialog-small" data-autoopen data-close-href="<?= e($edit_back) ?>" aria-labelledby="position-title" open>
    <div class="dialog-body">
        <div class="dialog-head">
            <?= admin_tile('users') ?>
            <h2 id="position-title">Add position</h2>
            <a class="dialog-x" href="<?= e($edit_back) ?>" aria-label="Close"><?= admin_icon('x', 20) ?></a>
        </div>
        <form method="post" action="/admin/elections" data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_position">
            <input type="hidden" name="election_id" value="<?= (int) $edit_id ?>">
<?php admin_field('position_name', 'Position name', '', '', ['required' => true, 'maxlength' => 100, 'placeholder' => 'e.g. President']); ?>
            <button class="btn btn-primary btn-block" type="submit">Save position</button>
        </form>
    </div>
</dialog>
<?php endif; ?>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
