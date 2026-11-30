<?php
// Voter ballot: Instructions, Ballot, Review, Done (FR-29, FR-30, BR-13, BR-14)
// the choices travel between steps in the form only. Nothing is saved until Confirm vote
require_once ROOT_PATH . '/php/core/voting.php';
require_once ROOT_PATH . '/php/core/organizations.php';

$user = current_user();
$uid = $user['id_number'];

$raw_id = $_GET['election'] ?? post_text('election_id');
$eid = (is_string($raw_id) && ctype_digit($raw_id)) ? (int) $raw_id : 0;
$election = voting_find($uid, $eid);
if ($election === null) {
    show_error_page(404, 'Election not found', 'This election does not exist, or you cannot vote in it.');
}
$self = '/voter/ballot?election=' . $eid;
$positions = voting_ballot($eid);
$voted = $election['receipt_ref'] !== null;
$block = voting_block_reason($election);

$step = 'instructions';
$choices = [];
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if ($voted) {
        redirect($self);
    }
    $action = post_text('action');
    [$choices, $missing] = voting_parse_choices($positions, $_POST['choice'] ?? []);
    if ($action === 'review' || $action === 'edit') {
        if ($block !== null) {
            flash_set('error', $block);
            redirect($self);
        }
        $step = 'ballot';
        if ($action === 'review') {
            if ($missing !== []) {
                $error = 'Choose one candidate for every position. Still missing: ' . implode(', ', $missing) . '.';
            } else {
                $step = 'review';
            }
        }
    } elseif ($action === 'confirm') {
        $problem = voting_cast($uid, $eid, $_POST['choice'] ?? []);
        if ($problem !== null) {
            flash_set('error', $problem);
        }
        redirect($self);
    } else {
        redirect($self);
    }
} elseif (!$voted && $block === null && ($_GET['step'] ?? '') === 'ballot') {
    $step = 'ballot';
}
if ($voted) {
    $step = 'done';
}

$step_names = ['instructions' => 'Instructions', 'ballot' => 'Ballot', 'review' => 'Review', 'done' => 'Done'];
$step_keys = array_keys($step_names);
$step_now = array_search($step, $step_keys, true);

$page_title  = 'Vote';
$theme_class = 'theme-voter';
$stylesheets = ['app', 'voter', 'vote'];
$scripts     = ['ballot'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'elections';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <section class="card vote-head">
            <span class="org-chip org-chip-lg">
<?php if (!empty($election['org_logo'])): ?>
                <img src="/api/file?type=logo&amp;id=<?= (int) $election['organization_id'] ?>" alt="">
<?php else: ?>
                <?= e(org_initials($election['org_name'])) ?>
<?php endif; ?>
            </span>
            <div class="vote-head-text">
                <h1 class="page-title"><?= e($election['name']) ?></h1>
                <p class="page-note"><?= e($election['org_name']) ?></p>
            </div>
<?php if ($election['status'] === 'closed'): ?>
            <span class="badge badge-red">Closed</span>
<?php elseif ($election['org_status'] !== 'active'): ?>
            <span class="badge badge-yellow">Paused</span>
<?php else: ?>
            <span class="badge badge-green">Open</span>
<?php endif; ?>
        </section>

        <ol class="steps" aria-label="Voting steps">
<?php foreach ($step_keys as $index => $key): ?>
            <li class="step-pill<?= $index === $step_now ? ' is-current' : ($index < $step_now ? ' is-done' : '') ?>"<?= $index === $step_now ? ' aria-current="step"' : '' ?>><?= $index + 1 ?>. <?= e($step_names[$key]) ?></li>
<?php endforeach; ?>
        </ol>

<?php if ($step === 'instructions'): ?>
        <section class="card vote-card">
            <h2 class="panel-title">How voting works</h2>
            <ul class="vote-list">
                <li>Choose one candidate for each position.</li>
                <li>You review your choices before you confirm.</li>
                <li>A confirmed vote cannot be changed, and you can vote only once.</li>
                <li>Your vote is secret. The system records that you voted, never who you voted for.</li>
            </ul>
            <p class="mf-note">Voting period: <?= e(date('M j, Y g:i A', strtotime($election['start_at']))) ?> to <?= e(date('M j, Y g:i A', strtotime($election['end_at']))) ?>.</p>
<?php if ($election['description'] !== null && $election['description'] !== ''): ?>
            <p class="mf-note"><?= e($election['description']) ?></p>
<?php endif; ?>
<?php if ($block !== null): ?>
            <p class="org-notice"><?= e($block) ?></p>
            <a class="btn btn-outline" href="/voter/elections">Back to elections</a>
<?php else: ?>
            <a class="btn btn-primary" href="<?= e($self . '&step=ballot') ?>">Start voting</a>
<?php endif; ?>
        </section>

<?php elseif ($step === 'ballot'): ?>
        <form method="post" action="/voter/ballot" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="review">
            <input type="hidden" name="election_id" value="<?= $eid ?>">
<?php if ($error !== ''): ?>
            <p class="form-alert" role="alert"><?= e($error) ?></p>
<?php endif; ?>
<?php foreach ($positions as $position): ?>
            <fieldset class="card vote-card ballot-position">
                <legend class="panel-title"><?= e($position['name']) ?></legend>
                <div class="vote-grid">
<?php foreach ($position['candidates'] as $candidate): ?>
<?php $rid = 'c' . $candidate['id']; ?>
                    <div class="vote-cand">
                        <input class="vote-radio" type="radio" id="<?= $rid ?>" name="choice[<?= (int) $position['id'] ?>]" value="<?= (int) $candidate['id'] ?>"<?= (($choices[$position['id']] ?? 0) === $candidate['id']) ? ' checked' : '' ?>>
                        <label class="vote-cand-body" for="<?= $rid ?>">
                            <span class="cand-thumb">
<?php if ($candidate['photo'] !== null): ?>
                                <img src="/api/file?type=candidate&amp;id=<?= (int) $candidate['id'] ?>" alt="">
<?php else: ?>
                                <?= e(org_initials($candidate['name'])) ?>
<?php endif; ?>
                            </span>
                            <strong><?= e($candidate['name']) ?></strong>
<?php if ($candidate['biography'] !== null && $candidate['biography'] !== ''): ?>
                            <span class="cell-sub"><?= e(mb_strimwidth($candidate['biography'], 0, 70, '...', 'UTF-8')) ?></span>
<?php endif; ?>
                        </label>
                        <button class="btn-chip" type="button" data-dialog-open="cand-<?= (int) $candidate['id'] ?>">Tap for details</button>
                    </div>
<?php endforeach; ?>
                </div>
            </fieldset>
<?php endforeach; ?>
            <p class="vote-count" id="vote-count" data-total="<?= count($positions) ?>"><?= count($choices) ?> of <?= count($positions) ?> positions selected</p>
            <div class="vote-actions">
                <a class="btn btn-outline" href="/voter/elections">Cancel</a>
                <button class="btn btn-primary" type="submit">Review my choices</button>
            </div>
        </form>

<?php foreach ($positions as $position): ?>
<?php foreach ($position['candidates'] as $candidate): ?>
        <dialog class="dialog" id="cand-<?= (int) $candidate['id'] ?>" aria-labelledby="cand-title-<?= (int) $candidate['id'] ?>">
            <div class="dialog-body">
                <div class="dialog-head">
                    <h2 id="cand-title-<?= (int) $candidate['id'] ?>"><?= e($candidate['name']) ?></h2>
                    <button class="dialog-x" type="button" data-dialog-close aria-label="Close">&times;</button>
                </div>
                <p class="mf-note">Running for <strong><?= e($position['name']) ?></strong></p>
<?php if ($candidate['photo'] !== null): ?>
                <img class="cand-photo-large" src="/api/file?type=candidate&amp;id=<?= (int) $candidate['id'] ?>" alt="">
<?php endif; ?>
<?php foreach (['biography' => 'Biography', 'platform' => 'Platform and advocacy', 'achievements' => 'Achievements and qualifications'] as $key => $label): ?>
<?php if ($candidate[$key] !== null && $candidate[$key] !== ''): ?>
                <h3 class="cand-detail-title"><?= e($label) ?></h3>
                <p class="cand-detail-text"><?= nl2br(e($candidate[$key])) ?></p>
<?php endif; ?>
<?php endforeach; ?>
                <div class="dialog-actions">
                    <button class="btn btn-outline" type="button" data-dialog-close>Close</button>
                    <button class="btn btn-primary" type="button" data-select-radio="c<?= (int) $candidate['id'] ?>">Select candidate</button>
                </div>
            </div>
        </dialog>
<?php endforeach; ?>
<?php endforeach; ?>

<?php elseif ($step === 'review'): ?>
        <form method="post" action="/voter/ballot">
            <?= csrf_field() ?>
            <input type="hidden" name="election_id" value="<?= $eid ?>">
            <section class="card vote-card">
                <h2 class="panel-title">Review your choices</h2>
<?php foreach ($positions as $position): ?>
<?php
$picked = '';
foreach ($position['candidates'] as $candidate) {
    if (($choices[$position['id']] ?? 0) === $candidate['id']) {
        $picked = $candidate['name'];
    }
}
?>
                <input type="hidden" name="choice[<?= (int) $position['id'] ?>]" value="<?= (int) ($choices[$position['id']] ?? 0) ?>">
                <div class="review-row">
                    <span class="review-position"><?= e($position['name']) ?></span>
                    <strong><?= e($picked) ?></strong>
                </div>
<?php endforeach; ?>
                <p class="org-notice">A confirmed vote cannot be changed.</p>
                <div class="vote-actions">
                    <button class="btn btn-outline" type="submit" name="action" value="edit">Back to ballot</button>
                    <button class="btn btn-primary" type="submit" name="action" value="confirm"
                        data-confirm-title="Confirm your vote?"
                        data-confirm-text="Your vote will be recorded and cannot be changed."
                        data-confirm-button="Confirm vote">Confirm vote</button>
                </div>
            </section>
        </form>

<?php else: ?>
        <section class="card vote-card vote-done">
            <h2 class="panel-title">Your vote has been recorded</h2>
            <p class="mf-note">Keep this receipt reference. It does not show your choices.</p>
            <p class="receipt-box"><?= e($election['receipt_ref']) ?></p>
            <a class="btn btn-primary" href="/voter/elections">Back to elections</a>
        </section>
<?php endif; ?>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
