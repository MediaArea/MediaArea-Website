// Theme of the site: the one of the system, or the light or the dark one when the visitor chose it with the buttons
// of the footer. The choice is kept in the browser and is the data-theme attribute of the root element, which
// colors.css reads; a script at the top of the page sets it before the page is drawn.
(function () {
    'use strict';

    var root = document.documentElement;

    function current() {
        var theme = root.getAttribute('data-theme');

        return 'light' === theme || 'dark' === theme ? theme : 'auto';
    }

    function apply(theme) {
        if ('light' === theme || 'dark' === theme) {
            root.setAttribute('data-theme', theme);
        } else {
            root.removeAttribute('data-theme');
        }

        var buttons = document.querySelectorAll('[data-theme-choice]');
        for (var i = 0; i < buttons.length; i++) {
            buttons[i].setAttribute('aria-pressed', buttons[i].getAttribute('data-theme-choice') === current() ? 'true' : 'false');
        }
    }

    function store(theme) {
        try {
            if ('auto' === theme) {
                localStorage.removeItem('theme');
            } else {
                localStorage.setItem('theme', theme);
            }
        } catch (error) {
            // No storage: the choice is for this page only
        }
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('[data-theme-choice]') : null;
        if (button) {
            apply(button.getAttribute('data-theme-choice'));
            store(current());
        }
    });

    // The choice made in another tab or window
    window.addEventListener('storage', function (event) {
        if ('theme' === event.key) {
            apply(event.newValue);
        }
    });

    function show() {
        var choices = document.querySelectorAll('.theme-choice');
        for (var i = 0; i < choices.length; i++) {
            choices[i].hidden = false;
        }
        apply(current());
    }

    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', show);
    } else {
        show();
    }
})();
