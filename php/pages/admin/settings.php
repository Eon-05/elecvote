<?php
// Admin settings: profile, change password (FR-21, FR-22), and the organization registration form
require_once ROOT_PATH . '/php/core/membership.php';
require_once ROOT_PATH . '/php/core/profile.php';
require_once ROOT_PATH . '/php/templates/form-fields.php';
require_once ROOT_PATH . '/php/templates/admin-ui.php';

$user = current_user();
$ctx = admin_context($user);
$org_id = (int) $ctx['org']['id'];

// the photo and password forms (success redirects back here)
$profile_state = profile_handle_post($user);
$profile_row = profile_load($user['id_number']);

$existing = org_fields_list($org_id);
$locks = org_field_locks($org_id);
$settings = db_one('SELECT registration_instructions, require_documents FROM organizations WHERE id = ?', [$org_id]);

$errors = [];
$instructions = (string) ($settings['registration_instructions'] ?? '');
$require_docs = (int) ($settings['require_documents'] ?? 0) === 1;

$slots = [];
foreach ($existing as $i => $field) {
    $slots[] = ['index' => $i, 'id' => (int) $field['id'], 'name' => $field['field_name'], 'text' => implode("\n", $field['values'])];
}
while (count($slots) < MEMBER_FIELD_MAX) {
    $slots[] = ['index' => count($slots), 'id' => 0, 'name' => '', 'text' => ''];
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && post_text('action') === 'save_form') {
    $instructions = post_text('instructions');
    $require_docs = isset($_POST['require_documents']);
    $slots = org_form_slots();

    [$errors, $clean, $removed] = org_form_validate($instructions, $slots, $existing, $locks);
    if ($errors === []) {
        $problem = org_form_save($org_id, $instructions, $require_docs, $clean, $removed);
        if ($problem === null) {
            flash_set('success', 'Registration form saved.');
            redirect('/admin/settings');
        }
        $errors['form'] = $problem;
    }
}

// a slot shows when it has something in it or an error. The rest wait behind the Add button
$visible_count = 0;
foreach ($slots as $slot) {
    $shown = $slot['name'] !== '' || $slot['text'] !== ''
        || isset($errors['field_name_' . $slot['index']]) || isset($errors['field_values_' . $slot['index']]);
    if ($shown) {
        $visible_count++;
    }
}
$left = MEMBER_FIELD_MAX - $visible_count;

$page_title  = 'Settings';
$theme_class = 'theme-admin';
$stylesheets = ['app', 'admin'];
$scripts     = ['dialogs', 'member-fields', 'change-password', 'scroll-keep'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'settings';
// placeholders of the three Member Field names (wireframe)
$field_examples = ['Year Level', 'Department', 'Section'];
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <div class="ad-page-head ad-page-head-first">
            <div>
                <h1 class="page-title">Settings</h1>
                <p class="page-note">Your profile, password, and the organization registration form.</p>
            </div>
        </div>

        <div class="settings-grid">
            <div class="settings-col">
<?php require ROOT_PATH . '/php/templates/settings-cards.php'; ?>
            </div>
            <div class="settings-col">
                <section class="card settings-card">
                    <h2 class="panel-title ad-title"><?= admin_tile('file-text') ?>Organization registration form</h2>
<?php
$card_flat = true;
require ROOT_PATH . '/php/templates/org-card.php';
?>
                    <div class="ad-rule" role="separator"></div>
<?php if (isset($errors['form'])): ?>
                    <div class="form-alert" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>
                    <form method="post" action="/admin/settings" data-once>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save_form">

<?php admin_textarea('instructions', 'Instructions for applicants', $instructions, $errors['instructions'] ?? '', [
    'rows' => 4, 'maxlength' => 1000, 'placeholder' => 'Enter your member ID and choose your group.',
]); ?>

                        <label class="switch-row">
                            <input class="switch-input" type="checkbox" name="require_documents" value="1"<?= $require_docs ? ' checked' : '' ?>>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span>Supporting documents are required</span>
                        </label>

                        <div class="mf-list" id="mf-list">
<?php foreach ($slots as $slot): ?>
<?php
    $i = $slot['index'];
    $shown = $slot['name'] !== '' || $slot['text'] !== ''
        || isset($errors['field_name_' . $i]) || isset($errors['field_values_' . $i]);
    $locked = $slot['id'] > 0 && isset($locks[$slot['id']]);
?>
                            <div class="mf-slot" data-slot role="group" aria-labelledby="mf-title-<?= $i ?>"<?= $shown ? '' : ' hidden' ?>>
                                <strong class="mf-title" id="mf-title-<?= $i ?>">Member Field <?= $i + 1 ?></strong>
                                <input type="hidden" name="field_id[]" value="<?= (int) $slot['id'] ?>">
                                <div class="field">
                                    <label class="sr-only" for="field_name_<?= $i ?>">Member Field <?= $i + 1 ?> name</label>
                                    <input class="input<?= isset($errors['field_name_' . $i]) ? ' is-invalid' : '' ?>" type="text" id="field_name_<?= $i ?>" name="field_name[]" value="<?= e($slot['name']) ?>" maxlength="50" placeholder="<?= e($field_examples[$i] ?? 'Field name') ?>">
                                    <p class="field-error" id="error-field_name_<?= $i ?>"><?= e($errors['field_name_' . $i] ?? '') ?></p>
                                </div>
                                <div class="mf-chips" data-chips hidden></div>
                                <div class="field mf-values-field">
                                    <label for="field_values_<?= $i ?>">Values <span class="required" aria-hidden="true">*</span></label>
                                    <textarea class="input<?= isset($errors['field_values_' . $i]) ? ' is-invalid' : '' ?>" id="field_values_<?= $i ?>" name="field_values[]" rows="4" placeholder="1st Year&#10;2nd Year&#10;3rd Year"><?= e($slot['text']) ?></textarea>
                                    <p class="field-hint">One value per line, 2 to 20 values.</p>
                                    <p class="field-error" id="error-field_values_<?= $i ?>"><?= e($errors['field_values_' . $i] ?? '') ?></p>
                                </div>
                                <button class="link-button mf-edit" type="button" data-edit-values hidden>Edit values</button>
<?php if ($locked): ?>
                                <p class="mf-lock">Locked while an open election uses it</p>
<?php else: ?>
                                <button class="btn-chip btn-chip-danger mf-remove" type="button" data-remove-field>Remove field</button>
<?php endif; ?>
                            </div>
<?php endforeach; ?>
                        </div>

                        <button class="ad-add" type="button" id="add-field"<?= $left <= 0 ? ' hidden' : '' ?>>+ Add Member Field (<span id="fields-left"><?= $left ?></span> of <?= MEMBER_FIELD_MAX ?> left)</button>

                        <button class="btn btn-primary btn-block" type="submit">Save form</button>
                    </form>
                </section>
            </div>
        </div>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
