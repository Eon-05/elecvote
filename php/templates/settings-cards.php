<?php
// the Profile card and the Change password card, shared by the three Settings pages
// the page sets $profile_row (profile_load) and $profile_state (profile_handle_post) before including this file
require_once ROOT_PATH . '/php/templates/form-fields.php';

$sc_initials = mb_strtoupper(mb_substr($profile_row['first_name'], 0, 1, 'UTF-8') . mb_substr($profile_row['family_name'], 0, 1, 'UTF-8'), 'UTF-8');
$sc_contact = profile_contact($profile_row);
$sc_pw_errors = $profile_state['pw_errors'];
$sc_strength = '<div class="strength-meter" id="strength" data-level=""></div><p class="field-hint" id="strength-label"></p>';
?>
<section class="card settings-card">
    <h2 class="panel-title">Profile</h2>
    <div class="profile-top">
        <span class="profile-avatar">
<?php if (!empty($profile_row['photo'])): ?>
            <img src="/api/file?type=photo&amp;id=<?= e($profile_row['id_number']) ?>&amp;v=<?= e(substr(md5($profile_row['photo']), 0, 8)) ?>" alt="">
<?php else: ?>
            <?= e($sc_initials) ?>
<?php endif; ?>
        </span>
        <form class="profile-photo-form" method="post" action="<?= e(request_path()) ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_photo">
<?php render_upload('photo', 'Photo', ['photo' => $profile_state['photo_error']], ['kind' => 'image', 'no_marker' => true, 'label_text' => 'Photo', 'title' => 'Choose a photo']); ?>
            <button class="btn btn-outline btn-sm" type="submit">Save photo</button>
        </form>
    </div>
    <dl class="profile-details">
        <div><dt>ID Number</dt><dd><?= e($profile_row['id_number']) ?></dd></div>
        <div><dt>Name</dt><dd><?= e(profile_full_name($profile_row)) ?></dd></div>
        <div><dt>Email</dt><dd><?= e($profile_row['email']) ?></dd></div>
        <div><dt>Contact number</dt><dd><?= $sc_contact !== '' ? e($sc_contact) : 'Not provided' ?></dd></div>
    </dl>
</section>

<section class="card settings-card">
    <h2 class="panel-title">Change password</h2>
    <form id="change-form" method="post" action="<?= e(request_path()) ?>" data-username="<?= e($profile_row['username']) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
<?php
render_input('current_password', 'Current password', [], $sc_pw_errors, ['type' => 'password', 'autocomplete' => 'current-password', 'maxlength' => 72]);
render_input('password', 'New password', [], $sc_pw_errors, [
    'type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 72,
    'hint' => '8 to 64 characters, with at least 3 of: lowercase letters, uppercase letters, numbers, and symbols.',
    'after' => $sc_strength,
]);
render_input('password2', 'Re-enter new password', [], $sc_pw_errors, ['type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 72]);
?>
        <label class="check"><input type="checkbox" id="show-password"> Show passwords</label>
        <button class="btn btn-primary btn-block" id="change-submit" type="submit">Change password</button>
    </form>
</section>
