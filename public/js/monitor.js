// Security Monitor: loads /api/monitor-data now and every 60 seconds, then fills the page.
// text is always set with textContent, so nothing from the log can run as HTML
(function () {
    'use strict';

    const REFRESH_MS = 60000;
    const FILTER_DELAY_MS = 400;
    const filterNames = ['from', 'to', 'event', 'username', 'ip'];

    const page = document.getElementById('monitor-page');
    if (!page) {
        return;
    }

    const updatedText = document.getElementById('monitor-updated');
    const errorBox = document.getElementById('monitor-error');
    const chartCanvas = document.getElementById('hourly-chart');
    const chartNote = document.getElementById('chart-note');
    const topIpsBody = document.getElementById('top-ips-body');
    const flagsBody = document.getElementById('flags-body');
    const eventsBody = document.getElementById('events-body');
    const clearButton = document.getElementById('filter-clear');

    let chart = null;
    let requestCount = 0;
    let refreshTimer = null;
    let filterTimer = null;
    let stale = false;

    function inputFor(name) {
        return document.getElementById('filter-' + name);
    }

    function makeElement(tag, text, className) {
        const node = document.createElement(tag);
        if (text !== null && text !== undefined) {
            node.textContent = text;
        }
        if (className) {
            node.className = className;
        }
        return node;
    }

    function clearNode(node) {
        while (node.firstChild) {
            node.removeChild(node.firstChild);
        }
    }

    function emptyRow(body, columns, message) {
        clearNode(body);
        const row = document.createElement('tr');
        const cell = makeElement('td', message, 'table-empty');
        cell.colSpan = columns;
        row.appendChild(cell);
        body.appendChild(row);
    }

    function badge(text, colorClass) {
        return makeElement('span', text, 'badge ' + colorClass);
    }

    // ---- filters ----

    function currentQuery() {
        const params = new URLSearchParams();
        filterNames.forEach(function (name) {
            const value = inputFor(name).value.trim();
            if (value !== '') {
                params.set(name, value);
            }
        });
        return params.toString();
    }

    function showFieldErrors(errors) {
        filterNames.forEach(function (name) {
            const message = errors && errors[name] ? errors[name] : '';
            document.getElementById('error-' + name).textContent = message;
            const input = inputFor(name);
            input.classList.toggle('is-invalid', message !== '');
            if (message !== '') {
                input.setAttribute('aria-invalid', 'true');
            } else {
                input.removeAttribute('aria-invalid');
            }
        });
    }

    function showError(message) {
        errorBox.textContent = message;
        errorBox.hidden = message === '';
    }

    // ---- drawing ----

    function renderSummary(summary) {
        document.querySelectorAll('[data-stat]').forEach(function (node) {
            const key = node.getAttribute('data-stat');
            if (key === 'otp') {
                node.textContent = summary.otp_sent.toLocaleString() + ' / ' + summary.otp_failed.toLocaleString();
            } else {
                node.textContent = Number(summary[key]).toLocaleString();
            }
        });
    }

    function renderChart(hourly) {
        if (typeof Chart === 'undefined') {
            chartNote.textContent = 'The chart could not be loaded. Check that js/chart.min.js is the Chart.js UMD build.';
            return;
        }

        if (chart === null) {
            const styles = getComputedStyle(document.body);
            const accent = styles.getPropertyValue('--accent').trim() || '#3B82F6';
            const muted = styles.getPropertyValue('--muted').trim() || '#475569';
            // lavender to blue bars (wireframe), drawn once the chart area is known
            const barGradient = function (context) {
                const area = context.chart.chartArea;
                if (!area) {
                    return accent;
                }
                const gradient = context.chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
                gradient.addColorStop(0, '#A5B4FC');
                gradient.addColorStop(1, '#6677DD');
                return gradient;
            };
            chart = new Chart(chartCanvas, {
                type: 'bar',
                // the page is drawn with CSS zoom, so the pointer position is rescaled to the canvas size (hover and tooltips)
                plugins: [{
                    id: 'zoomFix',
                    beforeEvent: function (c, args) {
                        const e = args.event;
                        const n = e.native;
                        if (!n || n.clientX === undefined) {
                            return;
                        }
                        const r = c.canvas.getBoundingClientRect();
                        if (!r.width || !r.height) {
                            return;
                        }
                        e.x = (n.clientX - r.left) * (c.width / r.width);
                        e.y = (n.clientY - r.top) * (c.height / r.height);
                    }
                }],
                data: {
                    labels: hourly.labels,
                    datasets: [{ label: 'Failed log-ins', data: hourly.counts, backgroundColor: barGradient, borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: false, maxBarThickness: 32 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    categoryPercentage: 1,
                    barPercentage: 0.66,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, border: { color: '#263858' }, ticks: { display: false } },
                        y: { beginAtZero: true, grid: { display: false }, border: { display: false }, ticks: { display: false, precision: 0 } }
                    }
                }
            });
        } else {
            chart.data.labels = hourly.labels;
            chart.data.datasets[0].data = hourly.counts;
            chart.update();
        }

        chartNote.textContent = hourly.total === 0
            ? 'No failed log-ins in the last 24 hours.'
            : hourly.total.toLocaleString() + ' failed log-in(s) in the last 24 hours.';
    }

    function renderTopIps(list) {
        if (list.length === 0) {
            emptyRow(topIpsBody, 3, 'No failed log-ins in the last 24 hours.');
            return;
        }
        clearNode(topIpsBody);
        list.forEach(function (item) {
            const row = document.createElement('tr');
            row.appendChild(makeElement('td', item.ip));
            row.appendChild(makeElement('td', String(item.failures)));
            const blocked = document.createElement('td');
            blocked.appendChild(item.blocked ? badge('Yes', 'badge-red') : badge('No', 'badge-green'));
            row.appendChild(blocked);
            topIpsBody.appendChild(row);
        });
    }

    function renderFlags(list) {
        if (list.length === 0) {
            emptyRow(flagsBody, 3, 'No flags in the last 7 days. Run scripts/monitor.php to scan.');
            return;
        }
        clearNode(flagsBody);
        list.forEach(function (item) {
            const row = document.createElement('tr');
            const severity = document.createElement('td');
            severity.appendChild(item.severity === 'high' ? badge('HIGH', 'badge-red') : badge('MED', 'badge-yellow'));
            row.appendChild(severity);
            row.appendChild(makeElement('td', item.pattern));
            const target = makeElement('td', item.target);
            target.appendChild(makeElement('span', item.note, 'cell-note'));
            row.appendChild(target);
            flagsBody.appendChild(row);
        });
    }

    function renderEvents(list) {
        if (list.length === 0) {
            emptyRow(eventsBody, 4, 'No events match these filters.');
            return;
        }
        clearNode(eventsBody);
        list.forEach(function (item) {
            const row = document.createElement('tr');
            row.appendChild(makeElement('td', item.time));
            row.appendChild(makeElement('td', item.event, 'event-name'));
            row.appendChild(makeElement('td', item.username === '' ? '-' : item.username));
            row.appendChild(makeElement('td', item.ip));
            eventsBody.appendChild(row);
        });
    }

    // ---- loading ----

    function scheduleRefresh() {
        clearTimeout(refreshTimer);
        refreshTimer = setTimeout(function () {
            if (document.hidden) {
                // nobody is looking, load again when the tab comes back
                stale = true;
                scheduleRefresh();
                return;
            }
            loadData();
        }, REFRESH_MS);
    }

    async function loadData() {
        const myRequest = ++requestCount;
        page.setAttribute('aria-busy', 'true');

        try {
            const query = currentQuery();
            const response = await fetch('/api/monitor-data' + (query ? '?' + query : ''), {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store'
            });

            // a newer request was sent while this one was waiting
            if (myRequest !== requestCount) {
                return;
            }

            if (response.status === 401) {
                window.location.href = '/login';
                return;
            }

            const data = await response.json();

            if (response.status === 422) {
                showFieldErrors(data.errors || {});
                showError('');
                return;
            }
            if (!response.ok) {
                throw new Error(data.error || 'bad response');
            }

            showFieldErrors({});
            showError('');
            renderSummary(data.summary);
            renderChart(data.hourly);
            renderTopIps(data.top_ips);
            renderFlags(data.flags);
            renderEvents(data.events);
            updatedText.textContent = 'Updated ' + data.generated_at + ' (Philippine time). Refreshes every 60 seconds. Read-only.';
        } catch (problem) {
            if (myRequest === requestCount) {
                showError('The latest data could not be loaded. Trying again in 60 seconds.');
            }
        } finally {
            if (myRequest === requestCount) {
                page.setAttribute('aria-busy', 'false');
                scheduleRefresh();
            }
        }
    }

    function filterChanged() {
        clearTimeout(filterTimer);
        filterTimer = setTimeout(loadData, FILTER_DELAY_MS);
    }

    filterNames.forEach(function (name) {
        const input = inputFor(name);
        input.addEventListener(input.tagName === 'INPUT' && input.type === 'text' ? 'input' : 'change', filterChanged);
    });

    clearButton.addEventListener('click', function () {
        filterNames.forEach(function (name) {
            inputFor(name).value = '';
        });
        loadData();
    });

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && stale) {
            stale = false;
            loadData();
        }
    });

    loadData();
})();
