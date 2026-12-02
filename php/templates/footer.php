<?php
// bottom of every page: footer and the scripts the page asked for
// pages set $scripts (file names inside js/, without .js) before including this file
// a page with its own footer (landing) sets $show_footer = false
// role pages (body class has-sidebar) also get the confirm modal and js/ui.js (toasts, confirm, search, upload)

// a database problem must not stop the error page from showing
try {
    $footer_user = current_user();
} catch (Throwable $e) {
    $footer_user = null;
}
$show_footer = $show_footer ?? true;
$footer_ui = $footer_user !== null && str_contains($body_class ?? '', 'has-sidebar');
?>
<?php if ($show_footer): ?>
<footer class="site-footer">
    <p>&copy; <?= e(date('Y')) ?> <?= e(config('owner_name', 'ElecVote')) ?>. All rights reserved.</p>
</footer>
<?php endif; ?>
<?php if ($footer_ui): ?>
<div class="modal confirm-modal" id="confirm-modal" hidden>
    <div class="modal-backdrop" data-confirm-close></div>
    <div class="confirm-dialog" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-text">
        <h2 id="confirm-title"></h2>
        <p id="confirm-text"></p>
        <div class="confirm-actions">
            <button class="btn btn-outline btn-sm" type="button" id="confirm-cancel">Cancel</button>
            <button class="btn btn-sm btn-primary" type="button" id="confirm-ok">Confirm</button>
        </div>
    </div>
</div>
<?php endif; ?>
<?php foreach ($scripts ?? [] as $script): ?>
<script src="<?= e(asset('/js/' . $script . '.js')) ?>" defer></script>
<?php endforeach; ?>
<?php if ($footer_ui): ?>
<script src="<?= e(asset('/js/ui.js')) ?>" defer></script>
<?php else: ?>
<script src="<?= e(asset('/js/toast.js')) ?>" defer></script>
<?php endif; ?>
<?php if ($footer_user !== null): ?>
<script src="<?= e(asset('/js/idle-timeout.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
