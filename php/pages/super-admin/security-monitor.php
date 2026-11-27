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
            <div class="stat-card"><p class="stat-label">Successful log-ins</p><p class="stat-value" data-stat="login_success">-</p></div>
            <div class="stat-card"><p class="stat-label">Failed log-ins</p><p class="stat-value" data-stat="login_failed">-</p></div>
            <div class="stat-card"><p class="stat-label">Accounts locked now</p><p class="stat-value" data-stat="locked_accounts">-</p></div>
            <div class="stat-card"><p class="stat-label">IPs blocked now</p><p class="stat-value" data-stat="blocked_ips">-</p></div>
            <div class="stat-card"><p class="stat-label">OTPs sent / failed</p><p class="stat-value" data-stat="otp">-</p></div>
            <div class="stat-card"><p class="stat-label">Alert emails sent</p><p class="stat-value" data-stat="alert_emails">-</p></div>
        </section>

        <section class="card panel">
            <h2 class="panel-title">Failed log-ins per hour (last 24 h)</h2>
            <div class="chart-box">
                <canvas id="hourly-chart" role="img" aria-label="Bar chart of failed log-ins for each of the last 24 hours"></canvas>
            </div>
            <p class="panel-note" id="chart-note"></p>
        </section>

        <div class="panel-row">
            <section class="card panel">
                <h2 class="panel-title">Top 5 IPs (24 h)</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th scope="col">IP</th><th scope="col">Failures</th><th scope="col">Blocked</th></tr></thead>
                        <tbody id="top-ips-body"><tr><td class="table-empty" colspan="3">Loading...</td></tr></tbody>
                    </table>
                </div>
            </section>
            <section class="card panel">
                <h2 class="panel-title">Flags (monitoring script)</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th scope="col">Severity</th><th scope="col">Pattern</th><th scope="col">Target</th></tr></thead>
                        <tbody id="flags-body"><tr><td class="table-empty" colspan="3">Loading...</td></tr></tbody>
                    </table>
                </div>
            </section>
        </div>

        <section class="card panel">
            <h2 class="panel-title">Recent events (latest 50)</h2>
            <div class="filters">
                <div class="field">
                    <span class="filter-label" id="date-label">Date range</span>
                    <div class="date-pair" role="group" aria-labelledby="date-label">
                        <input class="input" type="date" id="filter-from" name="from" aria-label="From date">
                        <input class="input" type="date" id="filter-to" name="to" aria-label="To date">
                    </div>
                    <p class="field-error" id="error-from"></p>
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
                    <input class="input" type="text" id="filter-username" name="username" maxlength="100" autocomplete="off">
                    <p class="field-error" id="error-username"></p>
                </div>
                <div class="field">
                    <label for="filter-ip">IP</label>
                    <input class="input" type="text" id="filter-ip" name="ip" maxlength="45" autocomplete="off">
                    <p class="field-error" id="error-ip"></p>
                </div>
            </div>
            <p class="filter-actions"><button class="btn btn-outline btn-sm" type="button" id="filter-clear">Clear filters</button></p>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th scope="col">Time</th><th scope="col">Event</th><th scope="col">Username</th><th scope="col">IP</th></tr></thead>
                    <tbody id="events-body"><tr><td class="table-empty" colspan="4">Loading...</td></tr></tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
