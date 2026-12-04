<?php
// organization card on the Admin pages (X.2.3): logo, name, and the Switch organization list (FR-37)
// the page sets $ctx (from admin_context) before including this file
// $card_flat = true prints it without a card of its own, for use inside another card (Settings)
require_once ROOT_PATH . '/php/templates/admin-ui.php';

$card_org  = $ctx['org'];
$card_orgs = $ctx['orgs'];
$card_flat = $card_flat ?? false;
?>
<<?= $card_flat ? 'div class="org-card org-card-flat"' : 'section class="card org-card"' ?>>
    <div class="org-card-top">
        <div class="org-card-id">
            <span class="org-chip org-chip-lg">
<?php if (!empty($card_org['logo'])): ?>
                <img src="/api/file?type=logo&amp;id=<?= (int) $card_org['id'] ?>" alt="">
<?php else: ?>
                <?= e(org_initials($card_org['name'])) ?>
<?php endif; ?>
            </span>
            <div class="org-card-text">
                <strong class="org-card-name"><?= e($card_org['name']) ?></strong>
                <span class="org-card-note">Organization you are managing</span>
            </div>
        </div>
        <form class="org-switch" method="post" action="<?= e(request_path()) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="switch_org">
            <label class="sr-only" for="switch-org">Switch organization</label>
            <span class="ad-select">
                <select class="input" id="switch-org" name="organization_id" data-switch-submit>
                    <option value="" selected disabled hidden>Switch organization</option>
<?php foreach ($card_orgs as $option): ?>
                    <option value="<?= (int) $option['id'] ?>"><?= e($option['name']) ?></option>
<?php endforeach; ?>
                </select>
                <?= admin_icon('chevron-down', 18) ?>
            </span>
            <noscript><button class="btn btn-outline btn-sm" type="submit">Switch</button></noscript>
        </form>
    </div>
<?php if ($card_org['status'] !== 'active'): ?>
    <p class="org-notice">This organization is inactive. Voting is paused until the Super Admin activates it again.</p>
<?php endif; ?>
</<?= $card_flat ? 'div' : 'section' ?>>
