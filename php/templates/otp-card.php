<?php
// card body shared by the three code pages (register, log-in, reset)
// the page sets $otp_path, $otp_title, $otp_email (masked), $otp_instruction, $code_word, $otp_button, $otp_error and $resend

require_once ROOT_PATH . '/php/templates/icons.php';
require ROOT_PATH . '/php/templates/card-brand.php';
?>
        <span class="card-icon"><?= ui_icon('mail', 22) ?></span>
        <h1><?= e($otp_title) ?></h1>
        <p class="card-intro">We sent <?= e($code_word) ?> 6-digit verification code to <strong><?= e($otp_email) ?></strong>. <?= e($otp_instruction) ?></p>

        <form method="post" action="<?= e($otp_path) ?>" id="otp-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify">
            <div class="field">
                <label class="sr-only" for="otp">Verification code</label>
                <input class="input otp-input<?= $otp_error !== '' ? ' is-invalid' : '' ?>" type="text" id="otp" name="otp" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" aria-describedby="error-otp">
                <p class="field-error" id="error-otp"><?= e($otp_error) ?></p>
            </div>
            <p class="otp-hint">Your verification code expires in 5 minutes. Do not share your code with anyone.</p>
            <p class="otp-notice"><?= ui_icon('lock', 18) ?><span>Never share your verification code with anyone.</span></p>
            <button class="btn btn-primary btn-block" type="submit" id="otp-submit"><?= e($otp_button) ?></button>
        </form>

        <form method="post" action="<?= e($otp_path) ?>" class="resend-form" id="resend-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="resend">
            <p class="field-hint">Did not get the code? Check your spam folder, then resend.</p>
            <button class="resend-link" type="submit" id="resend-button" data-wait="<?= (int) $resend['wait'] ?>" data-locked="<?= $resend['limit_reached'] ? 'yes' : 'no' ?>"<?= $resend['limit_reached'] ? ' disabled' : '' ?>>Resend Code</button>
<?php if ($resend['limit_reached']): ?>
            <p class="field-hint">You have used all 3 resends. Try again in 15 minutes.</p>
<?php endif; ?>
        </form>
