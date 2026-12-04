<?php
// Voter organizations: browse, apply, cancel a pending application, and leave
require_once ROOT_PATH . '/php/core/membership.php';
require_once ROOT_PATH . '/php/core/pagination.php';
require_once ROOT_PATH . '/php/templates/form-fields.php';
require_once ROOT_PATH . '/php/templates/voter-icons.php';

// link back to the list with the same search and page
function orgs_url(string $q, int $page): string
{
    $query = [];
    if ($q !== '') {
        $query['q'] = $q;
    }
    if ($page > 1) {
        $query['page'] = $page;
    }
    return '/voter/organizations' . ($query === [] ? '' : '?' . http_build_query($query));
}

// label for a membership status (the color and icon come from voter_badge)
function orgs_badge(string $status): array
{
    return match ($status) {
        'approved'  => ['approved', 'Approved'],
        'pending'   => ['pending', 'Pending'],
        'rejected'  => ['rejected', 'Rejected'],
        'removed'   => ['removed', 'Removed'],
        'left'      => ['left', 'Left'],
        'cancelled' => ['cancelled', 'Cancelled'],
        default     => ['left', ucfirst($status)],
    };
}

$user = current_user();
$user_id = $user['id_number'];
$q = list_search_text();

$apply_org = null;
$errors = [];
$values = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = post_text('action');
    $org_id = (int) post_text('organization_id');
    $back = orgs_url(mb_substr(post_text('q'), 0, 100), (int) post_text('page'));

    if ($action === 'apply') {
        $apply_org = member_apply_org($org_id);
        if ($apply_org === null || $apply_org['status'] !== 'active') {
            flash_set('error', 'This organization is not accepting applications.');
            redirect($back);
        }

        $values['member_id'] = post_text('member_id');
        foreach ($apply_org['fields'] as $field) {
            $values['field_' . $field['id']] = post_text('field_' . $field['id']);
        }
        $id_file = $_FILES['identification_file'] ?? null;
        $docs = member_files_from('documents');

        $errors = member_apply_errors($apply_org, $values['member_id'], $values, $id_file, $docs);
        if ($errors === []) {
            $problem = member_apply($user, $apply_org, $values['member_id'], $values, $id_file, $docs);
            if ($problem === null) {
                flash_set('success', 'Application submitted.');
                redirect($back);
            }
            $errors['form'] = $problem;
        } else {
            $errors['form'] = 'Please fix the errors below. Choose your files again.';
        }
    } elseif ($action === 'cancel') {
        $ok = member_set_status($user_id, $org_id, 'pending', 'cancelled');
        flash_set($ok ? 'success' : 'error', $ok ? 'Application cancelled.' : 'Only a pending application can be cancelled.');
        redirect($back);
    } elseif ($action === 'leave') {
        $ok = member_set_status($user_id, $org_id, 'approved', 'left');
        flash_set($ok ? 'success' : 'error', $ok ? 'You left the organization.' : 'You are not a member of that organization.');
        redirect($back);
    } else {
        flash_set('error', 'That action is not available.');
        redirect($back);
    }
}

// Apply opens the form window for one organization (only when applying makes sense)
if ($apply_org === null && (int) ($_GET['apply'] ?? 0) > 0) {
    $candidate = member_apply_org((int) $_GET['apply']);
    $mine = $candidate === null ? null : db_one(
        'SELECT status FROM memberships WHERE user_id = ? AND organization_id = ?',
        [$user_id, $candidate['id']]
    );
    if ($candidate !== null && $candidate['status'] === 'active'
        && ($mine === null || !in_array($mine['status'], ['pending', 'approved'], true))) {
        $apply_org = $candidate;
    }
}

// empty starting values for the form fields (a failed try keeps what was typed)
if ($apply_org !== null) {
    $values += ['member_id' => ''];
    foreach ($apply_org['fields'] as $field) {
        $values += ['field_' . $field['id'] => ''];
    }
}

[$clause, $params] = list_search_clause($q, ['o.name']);
$total = (int) (db_one('SELECT COUNT(*) AS n FROM organizations o WHERE 1 = 1' . $clause, $params)['n'] ?? 0);
$p = paginate($total);
$orgs = db_all(
    'SELECT o.id, o.name, o.logo, o.status AS org_status, m.status AS membership_status
     FROM organizations o
     LEFT JOIN memberships m ON m.organization_id = o.id AND m.user_id = ?
     WHERE 1 = 1' . $clause . '
     ORDER BY o.name
     LIMIT ' . (int) $p['per_page'] . ' OFFSET ' . (int) $p['offset'],
    array_merge([$user_id], $params)
);
$list_url = orgs_url($q, $p['page']);

$page_title  = 'Organizations';
$theme_class = 'theme-voter';
$stylesheets = ['app', 'voter'];
$scripts     = ['dialogs', 'voter'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'organizations';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <h1 class="page-title">Organizations</h1>
        <p class="page-note">Apply to an organization, cancel a pending application, or leave.</p>

        <div class="toolbar toolbar-wide">
            <form class="search-form" method="get" action="/voter/organizations" role="search">
                <label class="sr-only" for="list-search">Search organizations</label>
                <span class="search-icon"><?= vicon('search', 18) ?></span>
                <input class="input search-input" type="text" id="list-search" name="q" value="<?= e($q) ?>" placeholder="Search organizations" maxlength="100" autocomplete="off" data-autosubmit>
            </form>
        </div>

        <section class="card list-card">
<?php if ($orgs === []): ?>
            <p class="table-empty"><?= $q !== '' ? 'No organizations match your search.' : 'There are no organizations yet.' ?></p>
<?php else: ?>
            <ul class="org-rows">
<?php foreach ($orgs as $org): ?>
<?php
    $status = $org['membership_status'];
    $is_active = $org['org_status'] === 'active';
?>
                <li class="org-row">
                    <span class="org-chip">
<?php if (!empty($org['logo'])): ?>
                        <img src="/api/file?type=logo&amp;id=<?= (int) $org['id'] ?>" alt="">
<?php else: ?>
                        <?= e(org_initials($org['name'])) ?>
<?php endif; ?>
                    </span>
                    <span class="org-row-text">
                        <strong class="org-row-name"><?= e($org['name']) ?></strong>
                        <span class="org-row-sub"><?= $is_active ? 'Active' : 'Inactive, voting paused' ?></span>
                    </span>
                    <span class="org-row-actions">
<?php if ($status !== null): ?>
<?php [$badge_kind, $badge_label] = orgs_badge($status); ?>
                        <?= voter_badge($badge_kind, $badge_label) ?>
<?php endif; ?>
<?php if ($status === 'approved' || $status === 'pending'): ?>
                        <form method="post" action="/voter/organizations">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="<?= $status === 'approved' ? 'leave' : 'cancel' ?>">
                            <input type="hidden" name="organization_id" value="<?= (int) $org['id'] ?>">
                            <input type="hidden" name="q" value="<?= e($q) ?>">
                            <input type="hidden" name="page" value="<?= (int) $p['page'] ?>">
<?php if ($status === 'approved'): ?>
                            <button class="btn btn-outline btn-sm" type="submit"
                                data-confirm-title="Leave this organization?"
                                data-confirm-text="You will not be able to vote in <?= e($org['name']) ?> until you apply again and are approved. Your past votes and receipts stay."
                                data-confirm-button="Leave"
                                data-confirm-danger="yes">Leave</button>
<?php else: ?>
                            <button class="btn btn-outline btn-sm" type="submit"
                                data-confirm-title="Cancel this application?"
                                data-confirm-text="Your application to <?= e($org['name']) ?> will be withdrawn. You can apply again later."
                                data-confirm-button="Cancel application"
                                data-confirm-danger="yes">Cancel application</button>
<?php endif; ?>
                        </form>
<?php elseif (!$is_active): ?>
                        <?= voter_badge('unavailable', 'Unavailable') ?>
<?php else: ?>
                        <a class="btn btn-primary btn-sm" href="<?= e($list_url . (str_contains($list_url, '?') ? '&' : '?') . 'apply=' . (int) $org['id']) ?>"><?= $status === 'rejected' ? 'Apply again' : 'Apply' ?></a>
<?php endif; ?>
                    </span>
                </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
        </section>
<?php render_pager($p, '/voter/organizations', $q !== '' ? ['q' => $q] : []); ?>
    </main>
</div>

<?php if ($apply_org !== null): ?>
<dialog class="dialog" data-autoopen data-close-href="<?= e($list_url) ?>" aria-labelledby="apply-title" open>
    <form class="dialog-body" method="post" action="/voter/organizations" enctype="multipart/form-data" data-once>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="apply">
        <input type="hidden" name="organization_id" value="<?= (int) $apply_org['id'] ?>">
        <input type="hidden" name="q" value="<?= e($q) ?>">
        <input type="hidden" name="page" value="<?= (int) $p['page'] ?>">

        <div class="dialog-head">
            <span class="org-chip">
<?php if (!empty($apply_org['logo'])): ?>
                <img src="/api/file?type=logo&amp;id=<?= (int) $apply_org['id'] ?>" alt="">
<?php else: ?>
                <?= e(org_initials($apply_org['name'])) ?>
<?php endif; ?>
            </span>
            <h2 id="apply-title">Apply to <?= e($apply_org['name']) ?></h2>
            <a class="dialog-x" href="<?= e($list_url) ?>" aria-label="Close"><?= vicon('x', 18) ?></a>
        </div>

        <p class="dialog-note"><?= trim((string) $apply_org['registration_instructions']) !== '' ? nl2br(e($apply_org['registration_instructions'])) : 'Fill in the form to apply.' ?></p>
<?php if (isset($errors['form'])): ?>
        <div class="form-alert" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

        <div class="field">
            <label for="member_id">Member ID <span class="required" aria-hidden="true">*</span></label>
            <div class="input-icon">
                <?= vicon('idcard', 18) ?>
                <input class="input<?= isset($errors['member_id']) ? ' is-invalid' : '' ?>" type="text" id="member_id" name="member_id" value="<?= e($values['member_id']) ?>" placeholder="Your ID in the organization" maxlength="30"<?= isset($errors['member_id']) ? ' aria-invalid="true"' : '' ?>>
            </div>
            <p class="field-error" id="error-member_id"><?= e($errors['member_id'] ?? '') ?></p>
        </div>
<?php foreach ($apply_org['fields'] as $field): ?>
<?php $fname = 'field_' . $field['id']; ?>
        <div class="field">
            <label for="<?= e($fname) ?>"><?= e($field['field_name']) ?> <span class="required" aria-hidden="true">*</span></label>
            <div class="input-icon input-icon-select">
                <?= vicon('list', 18) ?>
                <select class="input<?= isset($errors[$fname]) ? ' is-invalid' : '' ?>" id="<?= e($fname) ?>" name="<?= e($fname) ?>"<?= isset($errors[$fname]) ? ' aria-invalid="true"' : '' ?>>
                    <option value="" disabled hidden<?= $values[$fname] === '' ? ' selected' : '' ?>>Choose a value</option>
<?php foreach ($field['values'] as $value): ?>
                    <option value="<?= e($value) ?>"<?= $values[$fname] === $value ? ' selected' : '' ?>><?= e($value) ?></option>
<?php endforeach; ?>
                </select>
                <?= vicon('down', 18) ?>
            </div>
            <p class="field-error" id="error-<?= e($fname) ?>"><?= e($errors[$fname] ?? '') ?></p>
        </div>
<?php endforeach; ?>

        <div class="field">
            <label for="identification_file">Identification file <span class="required" aria-hidden="true">*</span></label>
            <input class="file-input" type="file" id="identification_file" name="identification_file"
                accept=".jpg,.jpeg,.png,.webp,.pdf,image/png,image/jpeg,image/webp,application/pdf"
                data-max="<?= UPLOAD_MAX_BYTES ?>" data-types="image/png,image/jpeg,image/webp,application/pdf"
                data-message="<?= e(upload_error_text('image_or_pdf', 'Identification file')) ?>"
                data-file-text="file-text-identification_file">
            <label class="file-drop" for="identification_file">
                <?= vicon('upload', 18) ?>
                <span class="file-drop-text" id="file-text-identification_file">Choose a file. Images or PDF, up to 2 MB.</span>
            </label>
            <p class="field-error" id="error-identification_file"><?= e($errors['identification_file'] ?? '') ?></p>
        </div>

<?php if ((int) $apply_org['require_documents'] === 1): ?>
        <div class="field">
            <label for="documents">Supporting documents <span class="required" aria-hidden="true">*</span></label>
            <input class="file-input" type="file" id="documents" name="documents[]" multiple
                accept=".jpg,.jpeg,.png,.webp,.pdf,image/png,image/jpeg,image/webp,application/pdf"
                data-max="<?= UPLOAD_MAX_BYTES ?>" data-types="image/png,image/jpeg,image/webp,application/pdf"
                data-message="<?= e(upload_error_text('image_or_pdf', 'Supporting document')) ?>"
                data-count="<?= MEMBER_DOCS_MAX ?>" data-count-message="You can upload up to <?= MEMBER_DOCS_MAX ?> supporting documents."
                data-file-text="file-text-documents">
            <label class="file-drop" for="documents">
                <?= vicon('paperclip', 18) ?>
                <span class="file-drop-text" id="file-text-documents">Choose files. Required by this organization.</span>
            </label>
            <p class="field-error" id="error-documents"><?= e($errors['documents'] ?? '') ?></p>
        </div>
<?php endif; ?>

        <div class="dialog-actions">
            <a class="btn btn-outline" href="<?= e($list_url) ?>">Cancel</a>
            <button class="btn btn-primary" type="submit">Submit application</button>
        </div>
    </form>
</dialog>
<?php endif; ?>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
