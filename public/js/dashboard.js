// Super Admin Dashboard: loads the four counts and draws each card (loading, counts, empty, error with Try again)
// every text is written with textContent
(function () {
    'use strict';

    var page = document.getElementById('dashboard-page');
    if (!page) {
        return;
    }

    var cards = Array.prototype.slice.call(page.querySelectorAll('[data-card]'));

    // text of the detail line and of the empty state for each card
    var texts = {
        organizations:  { detail: function (d) { return d.active + ' active'; }, empty: 'No organizations yet' },
        admins:         { detail: function (d) { return d.active + ' active accounts'; }, empty: 'No Admins yet' },
        voters:         { detail: function (d) { return d.active + ' active accounts'; }, empty: 'No voters yet' },
        open_elections: { detail: function (d) { return d.in_period + ' within voting period'; }, empty: 'No open elections' }
    };

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    }

    // keeps the icon, replaces the rest of the card
    function body(card) {
        var old = card.querySelector('.sa-body');
        var fresh = el('div', 'sa-body');
        card.replaceChild(fresh, old);
        var arrow = card.querySelector('.sa-arrow');
        if (arrow) {
            card.removeChild(arrow);
        }
        return fresh;
    }

    function label(card, holder) {
        var p = el('p', 'sa-label');
        var link = card.getAttribute('data-link');
        if (link) {
            var a = el('a', 'sa-link', card.getAttribute('data-label'));
            a.href = link;
            p.appendChild(a);
        } else {
            p.textContent = card.getAttribute('data-label');
        }
        holder.appendChild(p);
    }

    function showLoading(card) {
        card.className = 'card sa-card is-loading';
        var holder = body(card);
        label(card, holder);
        holder.appendChild(el('span', 'sa-skel sa-skel-value'));
        holder.appendChild(el('span', 'sa-skel sa-skel-line'));
    }

    function showError() {
        return function (card) {
            card.className = 'card sa-card is-error';
            var holder = body(card);
            holder.appendChild(el('p', 'sa-label', card.getAttribute('data-label')));
            holder.appendChild(el('p', 'sa-error', 'The count could not be loaded.'));
            var retry = el('button', 'btn btn-outline btn-sm sa-retry', 'Try again');
            retry.type = 'button';
            retry.addEventListener('click', load);
            holder.appendChild(retry);
        };
    }

    function showCount(card, data) {
        var key = card.getAttribute('data-card');
        card.className = 'card sa-card';
        var holder = body(card);
        label(card, holder);
        holder.appendChild(el('p', 'sa-value', String(data.total)));
        holder.appendChild(el('p', 'sa-detail', data.total === 0 ? texts[key].empty : texts[key].detail(data)));
        if (card.getAttribute('data-link')) {
            var arrow = el('span', 'sa-arrow', '\u2192');
            arrow.setAttribute('aria-hidden', 'true');
            card.appendChild(arrow);
        }
    }

    function load() {
        cards.forEach(showLoading);

        fetch('/api/dashboard-stats', { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } })
            .then(function (response) {
                if (response.status === 401) {
                    window.location.href = '/login';
                    return null;
                }
                if (!response.ok) {
                    throw new Error('bad status');
                }
                return response.json();
            })
            .then(function (data) {
                if (data === null) {
                    return;
                }
                cards.forEach(function (card) {
                    var item = data[card.getAttribute('data-card')];
                    if (!item || item.error) {
                        showError()(card);
                    } else {
                        showCount(card, item);
                    }
                });
            })
            .catch(function () {
                cards.forEach(showError());
            });
    }

    load();
}());
