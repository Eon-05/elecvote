<?php
// voting and results (FR-28 to FR-32, SR-17 to SR-20, BR-11 to BR-17)
// the ballot is secret: nothing here joins votes to a user. voter_participation says who voted, votes says what was chosen

require_once __DIR__ . '/elections.php';

// the part of a query that keeps only elections the voter is approved for and eligible in (BR-6, BR-12)
// m is the membership, e the election
function voting_limit_sql(): string
{
    return '(e.limit_field_id IS NULL OR EXISTS (
        SELECT 1 FROM membership_values mv
        WHERE mv.membership_id = m.id AND mv.field_id = e.limit_field_id AND mv.value = e.limit_value))';
}

// FROM and JOINs for the voter's election lists. Parameters, in order: user id (membership), user id (participation)
function voting_list_from(): string
{
    return "FROM elections e
        JOIN organizations o ON o.id = e.organization_id
        JOIN memberships m ON m.organization_id = e.organization_id AND m.user_id = ? AND m.status = 'approved'
        LEFT JOIN voter_participation vp ON vp.election_id = e.id AND vp.user_id = ?";
}

// one open or closed election this voter belongs to and may see, with the receipt when already voted. Else null
function voting_find(string $user_id, int $election_id): ?array
{
    return db_one(
        'SELECT e.id, e.organization_id, e.name, e.description, e.start_at, e.end_at, e.status, e.results_published,
                o.name AS org_name, o.logo AS org_logo, o.status AS org_status, vp.receipt_ref, vp.voted_at '
        . voting_list_from()
        . " WHERE e.id = ? AND e.status IN ('open', 'closed') AND " . voting_limit_sql(),
        [$user_id, $user_id, $election_id]
    );
}

// why voting is not possible now (SR-20), or null when it is
function voting_block_reason(array $election): ?string
{
    if ($election['org_status'] !== 'active') {
        return 'This organization is inactive, so voting is paused.';
    }
    if ($election['status'] !== 'open') {
        return 'This election is not open.';
    }
    if (strtotime($election['start_at']) > time()) {
        return 'Voting has not started yet. It opens on ' . date('M j, Y g:i A', strtotime($election['start_at'])) . '.';
    }
    if (strtotime($election['end_at']) < time()) {
        return 'The voting period has ended.';
    }
    return null;
}

// positions with their candidates, read from the ballot view
function voting_ballot(int $election_id): array
{
    $rows = db_all(
        'SELECT position_id, position_name, candidate_id, candidate_name, photo, biography, platform, achievements
         FROM v_ballot WHERE election_id = ? ORDER BY sort_order, position_id, candidate_id',
        [$election_id]
    );
    $positions = [];
    foreach ($rows as $row) {
        $pid = (int) $row['position_id'];
        if (!isset($positions[$pid])) {
            $positions[$pid] = ['id' => $pid, 'name' => $row['position_name'], 'candidates' => []];
        }
        $positions[$pid]['candidates'][] = [
            'id'           => (int) $row['candidate_id'],
            'name'         => $row['candidate_name'],
            'photo'        => $row['photo'],
            'biography'    => $row['biography'],
            'platform'     => $row['platform'],
            'achievements' => $row['achievements'],
        ];
    }
    return array_values($positions);
}

// exactly one candidate of each position (BR-13). Returns [choices position id => candidate id, names of positions with no valid choice]
function voting_parse_choices(array $positions, $raw): array
{
    $raw = is_array($raw) ? $raw : [];
    $choices = [];
    $missing = [];
    foreach ($positions as $position) {
        $sent = $raw[$position['id']] ?? '';
        $valid = false;
        if (is_string($sent) && ctype_digit($sent)) {
            foreach ($position['candidates'] as $candidate) {
                if ($candidate['id'] === (int) $sent) {
                    $choices[$position['id']] = $candidate['id'];
                    $valid = true;
                }
            }
        }
        if (!$valid) {
            $missing[] = $position['name'];
        }
    }
    return [$choices, $missing];
}

function voting_new_receipt(): string
{
    return 'EV-' . strtoupper(substr(bin2hex(random_bytes(8)), 0, 10));
}

// saves the votes and the participation row in one transaction (SR-18). Returns an error message or null
// the unique key on (election, user) stops a second vote (SR-19). cast_at keeps only the day, so it cannot be matched
// with voted_at. VOTE_CAST is logged without the choices
function voting_cast(string $user_id, int $election_id, $raw_choices): ?string
{
    $election = voting_find($user_id, $election_id);
    if ($election === null) {
        return 'You cannot vote in this election.';
    }
    if ($election['receipt_ref'] !== null) {
        return 'You have already voted in this election.';
    }
    $block = voting_block_reason($election);
    if ($block !== null) {
        return $block;
    }
    [$choices, $missing] = voting_parse_choices(voting_ballot($election_id), $raw_choices);
    if ($missing !== [] || $choices === []) {
        return 'Choose one candidate for every position before confirming.';
    }

    $pdo = db();
    for ($try = 0; $try < 3; $try++) {
        $receipt = voting_new_receipt();
        try {
            $pdo->beginTransaction();
            db_query('INSERT INTO voter_participation (election_id, user_id, receipt_ref) VALUES (?, ?, ?)', [$election_id, $user_id, $receipt]);
            foreach ($choices as $position_id => $candidate_id) {
                db_query(
                    "INSERT INTO votes (election_id, position_id, candidate_id, cast_at) VALUES (?, ?, ?, DATE_FORMAT(NOW(), '%Y-%m-%d 00:00:00'))",
                    [$election_id, $position_id, $candidate_id]
                );
            }
            $pdo->commit();
            log_event('VOTE_CAST', null, $user_id, 'election: ' . $election_id);
            return null;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = $e->getMessage();
            if ($e->getCode() === '23000' && str_contains($message, 'uq_receipt')) {
                continue; // the random code was taken, try another one
            }
            if ($e->getCode() === '23000') {
                return 'You have already voted in this election.';
            }
            log_error('Casting a vote failed: ' . $message);
            return 'Your vote could not be saved. Please try again.';
        }
    }
    return 'Your vote could not be saved. Please try again.';
}

// tallies of a closed election: positions with candidates and total_votes, most votes first
function voting_tally(int $election_id): array
{
    $rows = db_all(
        'SELECT t.position_id, t.position_name, t.candidate_id, t.candidate_name, t.total_votes
         FROM v_vote_tally t JOIN positions p ON p.id = t.position_id
         WHERE t.election_id = ?
         ORDER BY p.sort_order, p.id, t.total_votes DESC, t.candidate_id',
        [$election_id]
    );
    $positions = [];
    foreach ($rows as $row) {
        $pid = (int) $row['position_id'];
        if (!isset($positions[$pid])) {
            $positions[$pid] = ['name' => $row['position_name'], 'candidates' => []];
        }
        $positions[$pid]['candidates'][] = ['name' => $row['candidate_name'], 'votes' => (int) $row['total_votes']];
    }
    return array_values($positions);
}

// the turnout rows only count members who may vote in this election (the Member Field limit, BR-12)
// returns [sql to add after WHERE t.election_id = ?, params]
function voting_turnout_limit(array $election): array
{
    if ($election['limit_field_id'] === null) {
        return ['', []];
    }
    return [
        " AND EXISTS (SELECT 1 FROM memberships m JOIN membership_values mv ON mv.membership_id = m.id
            WHERE m.user_id = t.user_id AND m.organization_id = ? AND m.status = 'approved' AND mv.field_id = ? AND mv.value = ?)",
        [(int) $election['organization_id'], (int) $election['limit_field_id'], $election['limit_value']],
    ];
}

// prints the bars of a tally. $show_percent adds the percent of the votes of that position
function render_tally(array $positions, bool $show_percent): void
{
    foreach ($positions as $position) {
        $total = 0;
        foreach ($position['candidates'] as $candidate) {
            $total += $candidate['votes'];
        }
        echo '<h3 class="tally-position">' . e($position['name']) . '</h3>';
        foreach ($position['candidates'] as $candidate) {
            $percent = $total > 0 ? round($candidate['votes'] * 100 / $total, 1) : 0;
            echo '<div class="tally-row"><span class="tally-name">' . e($candidate['name']) . '</span>';
            echo '<progress max="' . max(1, $total) . '" value="' . $candidate['votes'] . '" aria-label="' . e($candidate['name']) . '"></progress>';
            echo '<span class="tally-votes">' . $candidate['votes'] . ($show_percent ? ' <small>(' . $percent . '%)</small>' : '') . '</span></div>';
        }
    }
}
