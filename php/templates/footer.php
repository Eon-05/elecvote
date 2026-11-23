<?php
// bottom of every page: footer and the scripts the page asked for
// pages set $scripts (file names inside js/, without .js) before including this file
?>
<footer class="site-footer">
    <p>&copy; <?= e(date('Y')) ?> <?= e(config('owner_name', 'ElecVote')) ?>. All rights reserved.</p>
</footer>
<?php foreach ($scripts ?? [] as $script): ?>
<script src="<?= e(asset('/js/' . $script . '.js')) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
