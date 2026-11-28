<?php
// organization card at the top of the Admin pages (X.2.3): logo, name, switcher, then the page name and its note
// the page sets $ctx (from admin_context), $card_title and $card_note before including this file
$card_org  = $ctx['org'];
$card_orgs = $ctx['orgs'];
?>
<section class="card org-card">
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
<?php if (count($card_orgs) > 1): ?>
        <form class="org-switch" method="post" action="<?= e(request_path()) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="switch_org">
            <label class="org-switch-label" for="switch-org">Switch organization</label>
            <select class="input" id="switch-org" name="organization_id" data-switch-submit>
<?php foreach ($card_orgs as $option): ?>
                <option value="<?= (int) $option['id'] ?>"<?= (int) $option['id'] === (int) $card_org['id'] ? ' selected' : '' ?>><?= e($option['name']) ?></option>
<?php endforeach; ?>
            </select>
            <noscript><button class="btn btn-outline btn-sm" type="submit">Switch</button></noscript>
        </form>
<?php endif; ?>
    </div>
<?php if ($card_org['status'] !== 'active'): ?>
    <p class="org-notice">This organization is inactive. Voting is paused until the Super Admin activates it again.</p>
<?php endif; ?>
    <div class="org-card-page">
        <h1 class="page-title"><?= e($card_title) ?></h1>
        <p class="page-note"><?= e($card_note) ?></p>
    </div>
</section>
