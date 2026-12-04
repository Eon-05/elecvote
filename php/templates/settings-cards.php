<?php
// the Profile card and the Change password card, shared by the three Settings pages
// the page sets $profile_row (profile_load) and $profile_state (profile_handle_post) before including this file
require_once ROOT_PATH . '/php/templates/form-fields.php';
require_once ROOT_PATH . '/php/templates/voter-icons.php';

$sc_initials = mb_strtoupper(mb_substr($profile_row['first_name'], 0, 1, 'UTF-8') . mb_substr($profile_row['family_name'], 0, 1, 'UTF-8'), 'UTF-8');
$sc_contact = profile_contact($profile_row);
$sc_pw_errors = $profile_state['pw_errors'];
// the Super Admin page follows its own wireframe: more profile rows, a shorter hint, and plain-text Show password
$sc_role = $profile_user_role ?? (current_user()['role'] ?? '');
$sc_super = $sc_role === 'super_admin';
$sc_voter = $sc_role === 'voter';
// the Admin page follows the Admin wireframe: icon titles, an Upload photo button, new row order and placeholders
$sc_admin = $sc_role === 'admin';
if ($sc_admin) {
    require_once ROOT_PATH . '/php/templates/admin-ui.php';
}
$sc_strength = $sc_super
    ? '<div class="strength-row"><div class="strength-meter" id="strength" data-level=""></div></div><p class="field-hint strength-text" id="strength-label"></p><p class="field-hint">8 to 64 characters. You cannot reuse your last 3 passwords.</p>'
    : ($sc_admin
        ? '<div class="strength-row"><div class="strength-meter" id="strength" data-level=""></div><p class="field-hint" id="strength-label" data-prefix="Strength: "></p></div>'
        : '<div class="strength-meter" id="strength" data-level=""></div><p class="field-hint" id="strength-label"></p>');
?>

<?php if ($sc_voter): ?>
<?php // Voter wireframe: icon headings, photo buttons beside the avatar, six detail rows, lock icons in the password fields ?>
<section class="card settings-card settings-voter">
    <div class="card-head">
        <span class="card-head-icon"><?= vicon('user', 20) ?></span>
        <h2>Profile</h2>
    </div>
    <div class="profile-top">
        <span class="profile-avatar">
<?php if (!empty($profile_row['photo'])): ?>
            <img src="/api/file?type=photo&amp;id=<?= e($profile_row['id_number']) ?>&amp;v=<?= e(substr(md5($profile_row['photo']), 0, 8)) ?>" alt="">
<?php else: ?>
            <?= vicon('user', 30) ?>
<?php endif; ?>
        </span>
        <form class="photo-form" method="post" action="<?= e(request_path()) ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_photo">
            <input class="file-input" type="file" id="photo" name="photo"
                accept=".jpg,.jpeg,.png,.webp,image/png,image/jpeg,image/webp"
                data-max="<?= UPLOAD_MAX_BYTES ?>" data-types="image/png,image/jpeg,image/webp"
                data-message="<?= e(upload_error_text('image', 'Photo')) ?>"
                data-file-text="photo-name">
            <label class="btn btn-outline btn-sm" for="photo">Upload photo</label>
            <button class="btn btn-primary btn-sm" type="submit">Save photo</button>
            <span class="photo-name" id="photo-name"></span>
            <p class="field-error" id="error-photo"><?= e($profile_state['photo_error'] ?? '') ?></p>
        </form>
    </div>
    <dl class="profile-details">
        <div><dt>Name</dt><dd><?= e(profile_full_name($profile_row)) ?></dd></div>
        <div><dt>ID Number</dt><dd><?= e($profile_row['id_number']) ?></dd></div>
        <div><dt>Username</dt><dd><?= e($profile_row['username']) ?></dd></div>
        <div><dt>Email Address</dt><dd><?= e($profile_row['email']) ?></dd></div>
        <div><dt>Contact Number</dt><dd><?= $sc_contact !== '' ? e($sc_contact) : 'Not provided' ?></dd></div>
        <div><dt>Role</dt><dd>Voter</dd></div>
    </dl>
</section>

<section class="card settings-card settings-voter">
    <div class="card-head">
        <span class="card-head-icon"><?= vicon('lock', 20) ?></span>
        <h2>Change password</h2>
    </div>
    <form id="change-form" method="post" action="<?= e(request_path()) ?>" data-username="<?= e($profile_row['username']) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
<?php foreach ([['current_password', 'Current password', 'Enter current password', 'current-password'], ['password', 'New password', 'Enter new password', 'new-password'], ['password2', 'Re-enter new password', 'Re-enter', 'new-password']] as [$vname, $vlabel, $vplace, $vauto]): ?>
<?php $verr = $sc_pw_errors[$vname] ?? ''; ?>
        <div class="field">
            <label for="<?= e($vname) ?>"><?= e($vlabel) ?> <span class="required" aria-hidden="true">*</span></label>
            <div class="input-icon">
                <?= vicon('lock', 18) ?>
                <input class="input<?= $verr !== '' ? ' is-invalid' : '' ?>" type="password" id="<?= e($vname) ?>" name="<?= e($vname) ?>" placeholder="<?= e($vplace) ?>" autocomplete="<?= e($vauto) ?>" maxlength="72"<?= $verr !== '' ? ' aria-invalid="true"' : '' ?>>
            </div>
<?php if ($vname === 'password'): ?>
            <div class="strength-meter" id="strength" data-level=""></div>
            <p class="field-hint" id="strength-label"></p>
<?php endif; ?>
            <p class="field-error" id="error-<?= e($vname) ?>"><?= e($verr) ?></p>
        </div>
<?php endforeach; ?>
        <div class="form-actions-row">
            <label class="check"><input type="checkbox" id="show-password"> Show password</label>
            <button class="btn btn-primary" id="change-submit" type="submit">Change password</button>
        </div>
    </form>
</section>
<?php return; ?>
<?php endif; ?>

<section class="card settings-card">
    <h2 class="panel-title<?= $sc_admin ? ' ad-title' : '' ?>"><?= $sc_admin ? admin_tile('user') : ($sc_super ? '<span class="title-icon"><svg class="icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg></span>' : '') ?>Profile</h2>
    <div class="profile-top">
        <span class="profile-avatar">
<?php if (!empty($profile_row['photo'])): ?>
            <img src="/api/file?type=photo&amp;id=<?= e($profile_row['id_number']) ?>&amp;v=<?= e(substr(md5($profile_row['photo']), 0, 8)) ?>" alt="">
<?php elseif ($sc_super): ?>
            <svg class="icon" viewBox="0 0 24 24" width="44" height="44" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
<?php else: ?>
            <?= e($sc_initials) ?>
<?php endif; ?>
        </span>
        <form class="profile-photo-form" method="post" action="<?= e(request_path()) ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_photo">
<?php if ($sc_super) {
                render_upload('photo', 'Photo', ['photo' => $profile_state['photo_error']], ['kind' => 'image', 'no_marker' => true, 'label_text' => 'Photo', 'title' => 'Upload photo', 'hint' => '']);
            } elseif ($sc_admin) {
                render_upload('photo', 'Photo', ['photo' => $profile_state['photo_error']], ['kind' => 'image', 'no_marker' => true, 'label_text' => 'Photo', 'title' => 'Upload photo', 'hint' => '']);
            } else {
                render_upload('photo', 'Photo', ['photo' => $profile_state['photo_error']], ['kind' => 'image', 'no_marker' => true, 'label_text' => 'Photo', 'title' => 'Upload photo', 'hint' => '']);
            } ?>
            <button class="btn <?= $sc_admin ? 'btn-primary' : 'btn-outline btn-sm' ?>" type="submit">Save photo</button>
        </form>
    </div>
    <dl class="profile-details">
<?php if ($sc_super): ?>
        <div><dt>Name</dt><dd><?= e(profile_full_name($profile_row)) ?></dd></div>
        <div><dt>ID Number</dt><dd><?= e($profile_row['id_number']) ?></dd></div>
        <div><dt>Username</dt><dd><?= e($profile_row['username']) ?></dd></div>
        <div><dt>Email</dt><dd><?= e($profile_row['email']) ?></dd></div>
        <div><dt>Contact Number</dt><dd><?= $sc_contact !== '' ? e($sc_contact) : 'Not provided' ?></dd></div>
        <div><dt>Role</dt><dd>Super Admin</dd></div>
<?php elseif ($sc_admin): ?>
        <div><dt>Name</dt><dd><?= e(profile_full_name($profile_row)) ?></dd></div>
        <div><dt>ID Number</dt><dd><?= e($profile_row['id_number']) ?></dd></div>
        <div><dt>Username</dt><dd><?= e($profile_row['username']) ?></dd></div>
        <div><dt>Email Address</dt><dd><?= e($profile_row['email']) ?></dd></div>
        <div><dt>Contact Number</dt><dd><?= $sc_contact !== '' ? e($sc_contact) : 'Not provided' ?></dd></div>
        <div><dt>Role</dt><dd>Admin</dd></div>
<?php else: ?>
        <div><dt>ID Number</dt><dd><?= e($profile_row['id_number']) ?></dd></div>
        <div><dt>Name</dt><dd><?= e(profile_full_name($profile_row)) ?></dd></div>
        <div><dt>Email</dt><dd><?= e($profile_row['email']) ?></dd></div>
        <div><dt>Contact number</dt><dd><?= $sc_contact !== '' ? e($sc_contact) : 'Not provided' ?></dd></div>
<?php endif; ?>
    </dl>
</section>

<section class="card settings-card">
    <h2 class="panel-title<?= $sc_admin ? ' ad-title' : '' ?>"><?= $sc_admin ? admin_tile('lock') : ($sc_super ? '<span class="title-icon"><svg class="icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>' : '') ?>Change password</h2>
    <form id="change-form"<?= $sc_super ? ' class="change-form-fill"' : '' ?> method="post" action="<?= e(request_path()) ?>" data-username="<?= e($profile_row['username']) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
<?php
render_input('current_password', 'Current password', [], $sc_pw_errors, ['type' => 'password', 'autocomplete' => 'current-password', 'maxlength' => 72, 'placeholder' => $sc_super ? 'Current password' : ($sc_admin ? 'Enter current password' : null)]);
render_input('password', 'New password', [], $sc_pw_errors, [
    'type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 72, 'placeholder' => $sc_super ? 'New password' : ($sc_admin ? 'Enter new password' : null),
    'hint' => $sc_super ? null : ($sc_admin ? null : '8 to 64 characters, with at least 3 of: lowercase letters, uppercase letters, numbers, and symbols.'),
    'after' => $sc_strength,
]);
render_input('password2', 'Re-enter new password', [], $sc_pw_errors, ['type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 72, 'placeholder' => $sc_super ? 'Re-enter new password' : ($sc_admin ? 'Re-enter' : null)]);
?>
        <?php if ($sc_super || $sc_admin): ?>
        <div class="form-actions-row">
            <label class="check"><input type="checkbox" id="show-password"> Show password</label>
            <button class="btn btn-primary" id="change-submit" type="submit">Change password</button>
        </div>
<?php else: ?>
        <label class="check"><input type="checkbox" id="show-password"> Show passwords</label>
        <button class="btn btn-primary btn-block" id="change-submit" type="submit">Change password</button>
<?php endif; ?>
    </form>
</section>
