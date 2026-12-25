/**
 * Theme buttons (.js-theme-btn): on the /settings page and in the quick settings window.
 * The theme is applied at once, saved in the background and put back if saving fails.
 * The status text goes into every .js-settings-status element.
 */
(function () {
    'use strict';

    var root = document.documentElement;
    var statusTimer = null;

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function systemTheme() {
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    }

    function currentPref() {
        return root.getAttribute('data-theme-pref') || root.getAttribute('data-theme') || 'dark';
    }

    function mark(pref) {
        document.querySelectorAll('.js-theme-btn').forEach(function (btn) {
            var active = btn.getAttribute('data-theme') === pref;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    function applyPref(pref) {
        root.setAttribute('data-theme-pref', pref);
        root.setAttribute('data-theme', pref === 'auto' ? systemTheme() : pref);
        mark(pref);
    }

    function say(text, clearAfter) {
        document.querySelectorAll('.js-settings-status').forEach(function (el) {
            el.textContent = text;
        });
        clearTimeout(statusTimer);
        if (clearAfter) {
            statusTimer = setTimeout(function () {
                document.querySelectorAll('.js-settings-status').forEach(function (el) {
                    el.textContent = '';
                });
            }, clearAfter);
        }
    }

    // Capture phase: works even if another handler calls stopPropagation()
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.js-theme-btn') : null;
        if (!btn) {
            return;
        }

        var pref = btn.getAttribute('data-theme');
        var previous = currentPref();
        if (pref === previous) {
            return;
        }

        applyPref(pref);
        say('Saving...');

        fetch('/settings', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: 'act=settings_save&ajax=1&theme=' + encodeURIComponent(pref) +
                  '&csrf=' + encodeURIComponent(csrfToken())
        })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (!data || !data.ok) {
                    throw new Error('not saved');
                }
                say('Saved', 2000);
            })
            .catch(function () {
                applyPref(previous); // not saved: go back so the page matches the database
                say('Could not save the theme', 4000);
            });
    }, true);

    document.addEventListener('DOMContentLoaded', function () {
        mark(currentPref());

        // The Settings box on the profile page is created when SETTINGS is clicked: mark its buttons too
        new MutationObserver(function () {
            mark(currentPref());
        }).observe(document.body, { childList: true, subtree: true });
    });
})();
