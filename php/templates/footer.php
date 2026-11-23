<?php
// bottom of every page: footer and the scripts the page asked for
// pages set $scripts (file names inside js/, without .js) before including this file

// a database problem must not stop the error page from showing
try {
    $footer_user = current_user();
} catch (Throwable $e) {
    $footer_user = null;
}
?>
<footer class="site-footer">
    <p>&copy; <?= e(date('Y')) ?> <?= e(config('owner_name', 'ElecVote')) ?>. All rights reserved.</p>
</footer>
<?php foreach ($scripts ?? [] as $script): ?>
<script src="<?= e(asset('/js/' . $script . '.js')) ?>" defer></script>
<?php endforeach; ?>
<?php if ($footer_user !== null): ?>
<script src="<?= e(asset('/js/idle-timeout.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
