<?php
// navy design panel on the left of Register and Log-in
// the page sets $panel_heading, $panel_text and $panel_cards (a list of [icon, title, text])

require_once ROOT_PATH . '/php/templates/icons.php';
?>
    <aside class="split-panel">
        <img class="panel-watermark" src="/images/logo.svg" alt="" width="360" height="442" aria-hidden="true">
        <div class="panel-top">
            <a class="panel-brand" href="/">
                <img src="/images/logo.svg" alt="" width="21" height="34">
                <span>ElecVote</span>
            </a>
            <a class="panel-back" href="/"><?= ui_icon('arrow-left', 16) ?><span>Back to Home</span></a>
        </div>
        <div class="panel-copy">
            <h2><?= e($panel_heading) ?></h2>
            <p class="panel-lead"><?= e($panel_text) ?></p>
        </div>
        <ul class="panel-cards">
<?php foreach ($panel_cards as [$card_icon, $card_title, $card_text]): ?>
            <li class="panel-card">
                <span class="panel-card-icon"><?= ui_icon($card_icon, 20) ?></span>
                <span class="panel-card-text">
                    <strong><?= e($card_title) ?></strong>
                    <span><?= e($card_text) ?></span>
                </span>
            </li>
<?php endforeach; ?>
        </ul>
    </aside>
