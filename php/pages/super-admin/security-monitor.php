<?php
// Security Monitor (FR-34). Read-only. The data comes from /api/monitor-data and js/monitor.js fills the page
// the router already lets only the Super Admin open this page (BR-23)

$page_title  = 'Security Monitor';
$theme_class = 'theme-super-admin';
$stylesheets = ['app', 'super-admin'];
$scripts     = ['chart.min', 'monitor'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'security-monitor';

require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main" id="monitor-page" aria-busy="true">
        <h1 class="page-title">Security Monitor</h1>
        <p class="page-note" id="monitor-updated">Loading the latest data...</p>
        <div class="form-alert" id="monitor-error" role="alert" hidden></div>
        <noscript><p class="form-alert">JavaScript must be turned on to see the Security Monitor.</p></noscript>

        <section class="stat-grid" aria-label="Today">
            <div class="stat-card"><p class="stat-label">Successful log-ins</p><div class="stat-row"><p class="stat-value" data-stat="login_success">-</p><svg class="icon stat-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg></div></div>
            <div class="stat-card"><p class="stat-label">Failed log-ins</p><div class="stat-row"><p class="stat-value" data-stat="login_failed">-</p><svg class="icon stat-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg></div></div>
            <div class="stat-card"><p class="stat-label">Accounts locked now</p><div class="stat-row"><p class="stat-value" data-stat="locked_accounts">-</p><svg class="icon stat-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></div></div>
            <div class="stat-card"><p class="stat-label">IPs blocked now</p><div class="stat-row"><p class="stat-value" data-stat="blocked_ips">-</p><svg class="icon stat-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/></svg></div></div>
            <div class="stat-card"><p class="stat-label">OTPs sent / failed</p><div class="stat-row"><p class="stat-value" data-stat="otp">-</p><svg class="icon stat-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/></svg></div></div>
            <div class="stat-card"><p class="stat-label">Alert emails sent</p><div class="stat-row"><p class="stat-value" data-stat="alert_emails">-</p><svg class="icon stat-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg></div></div>
        </section>

        <section class="card panel">
            <h2 class="panel-title">Failed log-ins per hour, last 24 hours</h2>
            <div class="chart-box">
                <canvas id="hourly-chart" role="img" aria-label="Bar chart of failed log-ins for each of the last 24 hours"></canvas>
            </div>
            <p class="panel-note" id="chart-note"></p>
        </section>

        <div class="panel-row">
            <section class="card panel">
                <h2 class="panel-title">Top 5 IPs by failures</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th scope="col">IP address</th><th scope="col">Failures</th><th scope="col">Blocked</th></tr></thead>
                        <tbody id="top-ips-body"><tr><td class="table-empty" colspan="3">Loading...</td></tr></tbody>
                    </table>
                </div>
            </section>
            <section class="card panel">
                <h2 class="panel-title">Flags, last 7 days</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th scope="col">Severity</th><th scope="col">Pattern</th><th scope="col">Target</th></tr></thead>
                        <tbody id="flags-body"><tr><td class="table-empty" colspan="3">Loading...</td></tr></tbody>
                    </table>
                </div>
            </section>
        </div>

        <section class="card panel">
            <h2 class="panel-title">Latest 50 events</h2>
            <div class="filters">
                <div class="field">
                    <label for="filter-from">From</label>
                    <div class="date-field"><svg class="icon date-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg><input class="input" type="date" id="filter-from" name="from" autocomplete="off"></div>
                    <p class="field-error" id="error-from"></p>
                </div>
                <div class="field">
                    <label for="filter-to">To</label>
                    <div class="date-field"><svg class="icon date-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg><input class="input" type="date" id="filter-to" name="to" autocomplete="off"></div>
                    <p class="field-error" id="error-to"></p>
                </div>
                <div class="field">
                    <label for="filter-event">Event type</label>
                    <select class="input" id="filter-event" name="event">
                        <option value="">All events</option>
<?php foreach (LOG_EVENTS as $event_name): ?>
                        <option value="<?= e($event_name) ?>"><?= e($event_name) ?></option>
<?php endforeach; ?>
                    </select>
                    <p class="field-error" id="error-event"></p>
                </div>
                <div class="field">
                    <label for="filter-username">Username</label>
                    <input class="input" type="text" id="filter-username" name="username" placeholder="Contains" maxlength="100" autocomplete="off">
                    <p class="field-error" id="error-username"></p>
                </div>
                <div class="field">
                    <label for="filter-ip">IP address</label>
                    <input class="input" type="text" id="filter-ip" name="ip" placeholder="Starts with" maxlength="45" autocomplete="off">
                    <p class="field-error" id="error-ip"></p>
                </div>
                <div class="field filter-clear-cell">
                    <button class="btn btn-outline btn-sm" type="button" id="filter-clear">Clear filters</button>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th scope="col">Time</th><th scope="col">Event</th><th scope="col">Username</th><th scope="col">IP address</th></tr></thead>
                    <tbody id="events-body"><tr><td class="table-empty" colspan="4">Loading...</td></tr></tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
