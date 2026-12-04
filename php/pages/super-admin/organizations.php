<?php
// Super Admin: organizations (FR-14, FR-15). One file for the list and for the create / edit form
//   /super-admin/organizations                  the list
//   /super-admin/organizations?form=new         create
//   /super-admin/organizations?form=edit&id=3   edit, with the Admins panel (assign and remove)
// the router already checked the role and the CSRF token of every POST

require_once ROOT_PATH . '/php/templates/form-fields.php';
require_once ROOT_PATH . '/php/core/pagination.php';
require_once ROOT_PATH . '/php/core/upload.php';
require_once ROOT_PATH . '/php/core/organizations.php';

$actor = current_user()['id_number'];
$base  = '/super-admin/organizations';

// after an action the list keeps its search and page
function org_page_back(string $base): string
{
    $params = [];
    $q = post_text('q');
    if ($q !== '') {
        $params['q'] = $q;
    }
    $page = post_text('page');
    if (ctype_digit($page) && (int) $page > 1) {
        $params['page'] = (int) $page;
    }
    return $base . ($params ? '?' . http_build_query($params) : '');
}

function org_page_chip(array $org): void
{
    echo '<span class="org-chip">';
    if (!empty($org['logo'])) {
        echo '<img src="/api/file?type=logo&amp;id=' . (int) $org['id'] . '" alt="" loading="lazy">';
    } else {
        // default logo: a building icon, as in the wireframe
        echo '<svg class="icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/></svg>';
    }
    echo '</span>';
}

$errors = [];
$values = [];

// ---------- actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_text('action');
    $post_id = ctype_digit(post_text('id')) ? (int) post_text('id') : 0;

    if ($action === 'status') {
        $org = org_find($post_id);
        if ($org === null) {
            flash_set('error', 'Organization not found.');
        } else {
            $new = org_set_status($actor, $org);
            flash_set('success', $new === 'active' ? 'Organization activated.' : 'Organization deactivated.');
        }
        redirect(org_page_back($base));
    }

    if ($action === 'assign' || $action === 'remove_admin') {
        $user_id = post_text('user_id');
        $problem = $action === 'assign'
            ? org_admin_assign($actor, $post_id, $user_id)
            : org_admin_remove($actor, $post_id, $user_id);
        if ($problem !== null) {
            flash_set('error', $problem);
        } else {
            flash_set('success', $action === 'assign' ? 'Admin assigned.' : 'Admin removed.');
        }
        redirect($base . '?form=edit&id=' . $post_id);
    }

    if ($action === 'save') {
        $existing = $post_id > 0 ? org_find($post_id) : null;
        if ($post_id > 0 && $existing === null) {
            flash_set('error', 'Organization not found.');
            redirect($base);
        }

        $values = ['name' => post_text('name'), 'description' => post_text('description')];
        $errors = org_validate($values['name'], $values['description'], $post_id);

        $logo = $_FILES['logo'] ?? null;
        $logo_sent = is_array($logo) && upload_was_sent($logo);
        if ($logo_sent) {
            $check = upload_check($logo, 'image', 'Logo');
            if ($check['error'] !== null) {
                $errors['logo'] = $check['error'];
            }
        }

        if (!$errors) {
            $new_logo = null;
            if ($logo_sent) {
                $saved = upload_save($logo, 'logos', 'image', 'Logo');
                if ($saved['error'] !== null) {
                    $errors['logo'] = $saved['error'];
                } else {
                    $new_logo = $saved['path'];
                }
            }
        }

        if (!$errors) {
            $description = $values['description'] !== '' ? $values['description'] : null;
            try {
                if ($post_id === 0) {
                    db_query('INSERT INTO organizations (name, description, logo) VALUES (?, ?, ?)', [$values['name'], $description, $new_logo]);
                    $new_id = (int) db()->lastInsertId();
                    flash_set('success', 'Organization created.');
                    redirect($base . '?form=edit&id=' . $new_id);
                }
                db_query('UPDATE organizations SET name = ?, description = ?, logo = ? WHERE id = ?', [$values['name'], $description, $new_logo ?? $existing['logo'], $post_id]);
                if ($new_logo !== null) {
                    upload_delete($existing['logo']);
                }
                flash_set('success', 'Organization saved.');
                redirect($base);
            } catch (PDOException $e) {
                // the file was saved before the row, so take it back
                upload_delete($new_logo);
                if ($e->getCode() === '23000') {
                    $errors['name'] = 'An organization with this name already exists.';
                } else {
                    log_error('Organization save failed: ' . $e->getMessage());
                    $errors['form'] = 'The organization could not be saved. Please try again.';
                }
            }
        }
    }
}

// ---------- what to show ----------
$form = $_GET['form'] ?? '';
$org_id = (isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id'])) ? (int) $_GET['id'] : 0;
$mode = $form === 'new' ? 'new' : ($form === 'edit' ? 'edit' : 'list');
$org = null;

if ($mode === 'edit') {
    $org = org_find($org_id);
    if ($org === null) {
        flash_set('error', 'Organization not found.');
        redirect($base);
    }
    if (!$values) {
        $values = ['name' => $org['name'], 'description' => (string) $org['description']];
    }
}

$page_title  = $mode === 'list' ? 'Organizations' : ($mode === 'new' ? 'Create organization' : 'Edit organization');
$theme_class = 'theme-super-admin';
$stylesheets = ['app', 'super-admin'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'organizations';

if ($mode === 'list') {
    $q = list_search_text();
    [$clause, $params] = list_search_clause($q, ['o.name']);
    $count = db_one('SELECT COUNT(*) AS total FROM organizations o WHERE 1 = 1' . $clause, $params);
    $p = paginate((int) $count['total']);
    // LIMIT and OFFSET are whole numbers made by paginate(), so they are safe to write in
    $rows = db_all(
        'SELECT o.id, o.name, o.logo, o.status,
                (SELECT COUNT(*) FROM organization_admins oa WHERE oa.organization_id = o.id) AS admins,
                (SELECT COUNT(*) FROM memberships m WHERE m.organization_id = o.id AND m.status = \'approved\') AS members
         FROM organizations o WHERE 1 = 1' . $clause . '
         ORDER BY o.name LIMIT ' . (int) $p['per_page'] . ' OFFSET ' . (int) $p['offset'],
        $params
    );
}

if ($mode === 'edit') {
    $admins = db_all(
        'SELECT user_id, first_name, family_name, email, (SELECT photo FROM users WHERE id_number = user_id) AS photo FROM v_org_admins WHERE organization_id = ? ORDER BY family_name, first_name',
        [$org['id']]
    );

    // search a verified user to assign (at least 2 characters)
    $u = $_GET['u'] ?? '';
    $u = is_string($u) ? mb_substr(trim($u), 0, 100, 'UTF-8') : '';
    $candidates = [];
    if (mb_strlen($u, 'UTF-8') >= 2) {
        $like = list_like($u);
        $candidates = db_all(
            "SELECT u.id_number, u.first_name, u.family_name, u.role, u.photo
             FROM users u
             WHERE u.email_verified = 1 AND u.status = 'active' AND u.role IN ('voter', 'admin')
               AND u.id_number NOT IN (SELECT user_id FROM organization_admins WHERE organization_id = ?)
               AND (u.first_name LIKE ? ESCAPE '!' OR u.family_name LIKE ? ESCAPE '!' OR CONCAT(u.first_name, ' ', u.family_name) LIKE ? ESCAPE '!'
                    OR u.username LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR u.id_number LIKE ? ESCAPE '!')
             ORDER BY u.family_name, u.first_name LIMIT 5",
            [$org['id'], $like, $like, $like, $like, $like, $like]
        );
    }
}

require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
<?php if ($mode === 'list'): ?>
        <h1 class="page-title">Organizations</h1>
        <p class="page-note">List with search. Create opens the form; Deactivate asks for confirmation.</p>

        <div class="toolbar">
            <?php render_search($base, $q, 'Search organizations'); ?>
            <a class="btn btn-primary btn-sm" href="<?= e($base) ?>?form=new">+ Create organization</a>
        </div>

        <section class="card list-card">
            <div class="table-wrap">
                <table class="list-table">
                    <thead><tr><th scope="col">Organization</th><th scope="col">Admins</th><th scope="col">Members</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
<?php foreach ($rows as $row): ?>
                        <tr>
                            <td><div class="org-cell"><?php org_page_chip($row); ?><span><?= e($row['name']) ?></span></div></td>
                            <td><?= (int) $row['admins'] ?></td>
                            <td><?= (int) $row['members'] ?></td>
                            <td><span class="badge <?= $row['status'] === 'active' ? 'badge-green' : 'badge-red' ?>"><?= $row['status'] === 'active' ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn-chip" href="<?= e($base) ?>?form=edit&amp;id=<?= (int) $row['id'] ?>">Edit</a>
                                    <a class="btn-chip" href="<?= e($base) ?>?form=edit&amp;id=<?= (int) $row['id'] ?>#admins">Admins</a>
                                    <form method="post" action="<?= e($base) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <input type="hidden" name="q" value="<?= e($q) ?>">
                                        <input type="hidden" name="page" value="<?= (int) $p['page'] ?>">
<?php if ($row['status'] === 'active'): ?>
                                        <button class="btn-chip" type="submit" data-confirm-title="Deactivate organization?" data-confirm-text="Voting is paused and members see an inactive notice. Nothing is deleted." data-confirm-button="Deactivate" data-confirm-danger>Deactivate</button>
<?php else: ?>
                                        <button class="btn-chip" type="submit">Activate</button>
<?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
<?php endforeach; ?>
<?php if (!$rows): ?>
                        <tr><td class="table-empty" colspan="5"><?= $q !== '' ? 'No organizations match your search.' : 'No organizations yet.' ?></td></tr>
<?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php render_pager($p, $base, $q !== '' ? ['q' => $q] : []); ?>

<?php else: ?>
        <h1 class="page-title"><?= $mode === 'new' ? 'Create organization' : 'Edit organization' ?></h1>
        <p class="page-note"><?= $mode === 'new' ? 'Assigned Admins appear only after the organization is saved.' : 'Change the details, and assign or remove the Admins of this organization.' ?></p>

        <div class="org-layout">
            <section class="card panel">
                <h2 class="panel-title">Organization details</h2>
                <form method="post" action="<?= e($base . ($mode === 'new' ? '?form=new' : '?form=edit&id=' . (int) $org['id'])) ?>" enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= $mode === 'new' ? 0 : (int) $org['id'] ?>">
<?php if (!empty($errors['form'])): ?>
                    <div class="form-alert" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>
                    <?php render_input('name', 'Name', $values, $errors, ['maxlength' => 100, 'placeholder' => 'Organization name', 'autocomplete' => 'off']); ?>
                    <?php render_textarea('description', 'Description', $values, $errors, ['no_marker' => true, 'maxlength' => 1000, 'placeholder' => 'Short description']); ?>
<?php if ($mode === 'edit' && !empty($org['logo'])): ?>
                    <div class="org-cell current-logo"><?php org_page_chip($org); ?><span class="field-hint">Current logo. It stays unless you choose a new image.</span></div>
<?php endif; ?>
                    <?php render_upload('logo', 'Logo', $errors, ['kind' => 'image', 'optional' => true, 'label_text' => 'Logo']); ?>
<?php if ($mode === 'edit'): ?>
                    <div class="field">
                        <span class="filter-label">Status</span>
                        <span class="badge <?= $org['status'] === 'active' ? 'badge-green' : 'badge-red' ?>"><?= $org['status'] === 'active' ? 'Active' : 'Inactive' ?></span>
                        <p class="field-hint">Activate or deactivate from the organization list.</p>
                    </div>
<?php endif; ?>
                    <div class="form-buttons">
                        <button class="btn btn-primary btn-sm" type="submit"><?= $mode === 'new' ? 'Create organization' : 'Save changes' ?></button>
                        <a class="btn btn-outline btn-sm" href="<?= e($base) ?>">Cancel</a>
                    </div>
                </form>
            </section>

<?php if ($mode === 'edit'): ?>
            <section class="card panel" id="admins">
                <h2 class="panel-title">Admins of this organization</h2>
<?php foreach ($admins as $admin): ?>
                <div class="person-row">
                    <?= person_avatar($admin['user_id'], $admin['photo']) ?>
                    <span class="person-text"><strong><?= e($admin['first_name'] . ' ' . $admin['family_name']) ?></strong><small><?= e($admin['email']) ?></small></span>
                    <form method="post" action="<?= e($base) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove_admin">
                        <input type="hidden" name="id" value="<?= (int) $org['id'] ?>">
                        <input type="hidden" name="user_id" value="<?= e($admin['user_id']) ?>">
                        <button class="btn-chip btn-chip-danger" type="submit" data-confirm-title="Remove this Admin?" data-confirm-text="They lose access to this organization. If it is their last one, they become a Voter again." data-confirm-button="Remove" data-confirm-danger>Remove</button>
                    </form>
                </div>
<?php endforeach; ?>
<?php if (!$admins): ?>
                <p class="panel-note">No Admins yet.</p>
<?php endif; ?>

                <h3 class="panel-subtitle">Assign an Admin</h3>
                <form class="search-form assign-search" method="get" action="<?= e($base) ?>" role="search">
                    <input type="hidden" name="form" value="edit">
                    <input type="hidden" name="id" value="<?= (int) $org['id'] ?>">
                    <label class="sr-only" for="assign-search">Search a verified user</label>
                    <input class="input search-input" type="search" id="assign-search" name="u" value="<?= e($u) ?>" placeholder="Search a verified user by name, username, or email" maxlength="100" autocomplete="off" data-autosubmit>
                </form>
<?php foreach ($candidates as $person): ?>
                <div class="person-row">
                    <?= person_avatar($person['id_number'], $person['photo']) ?>
                    <span class="person-text"><strong><?= e($person['first_name'] . ' ' . $person['family_name']) ?></strong><small><?= $person['role'] === 'admin' ? 'Admin of another organization' : 'Verified voter' ?> &middot; <?= e($person['id_number']) ?></small></span>
                    <form method="post" action="<?= e($base) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="assign">
                        <input type="hidden" name="id" value="<?= (int) $org['id'] ?>">
                        <input type="hidden" name="user_id" value="<?= e($person['id_number']) ?>">
                        <button class="btn btn-primary btn-sm" type="submit">Assign</button>
                    </form>
                </div>
<?php endforeach; ?>
<?php if ($u !== '' && !$candidates): ?>
                <p class="panel-note"><?= mb_strlen($u, 'UTF-8') < 2 ? 'Type at least 2 characters.' : 'No verified user matches your search.' ?></p>
<?php endif; ?>
                <p class="panel-note">Only verified, active users can be assigned. They become an Admin of this organization.</p>
            </section>
<?php endif; ?>
        </div>
<?php endif; ?>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
