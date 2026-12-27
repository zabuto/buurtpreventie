// What a member chose on Weergave: light or dark, and the size of the text. Only the device keeps it. It runs before the
// first paint, so a page never shows in the other colours or size first, and it is ES5 like the notice for old browsers.
(function () {
    'use strict';

    var root = document.documentElement;
    var SETTINGS = {
        'color-scheme': { attribute: 'data-scheme', choices: ['light', 'dark'] },
        'text-size': { attribute: 'data-text-size', choices: ['large', 'extra-large'] }
    };

    function keyOf(name) {
        return 'buurtpreventie.' + name;
    }

    /** Anything but a choice of its own leaves the setting to the phone. */
    function show(name, value) {
        var setting = SETTINGS[name];
        if (setting.choices.indexOf(value) === -1) {
            root.removeAttribute(setting.attribute);
        } else {
            root.setAttribute(setting.attribute, value);
        }
    }

    // The text size of an iPhone reaches a page through its own font alone, which gives 17 pixels where the design has
    // 18. Safari on a Mac knows that font too, with a much smaller size, so only iOS counts.
    function followPhone() {
        if (!window.CSS || !window.CSS.supports('-webkit-touch-callout', 'none')) {
            return;
        }
        root.classList.add('reads-phone-text');
        var size = parseFloat(window.getComputedStyle(root).fontSize);
        root.classList.remove('reads-phone-text');
        root.style.setProperty('--phone-size', size * 18 / 17 + 'px');
    }

    window.appearance = {
        /** The choice for 'color-scheme' or 'text-size', or 'phone'. */
        chosen: function (name) {
            return root.getAttribute(SETTINGS[name].attribute) || 'phone';
        },
        choose: function (name, value) {
            show(name, value);
            try {
                if (value === 'phone') {
                    window.localStorage.removeItem(keyOf(name));
                } else {
                    window.localStorage.setItem(keyOf(name), value);
                }
            } catch (error) {
                // The choice holds for as long as the page stays open.
            }
        }
    };

    Object.keys(SETTINGS).forEach(function (name) {
        try {
            show(name, window.localStorage.getItem(keyOf(name)));
        } catch (error) {
            // A browser that refuses storage follows the phone.
        }
    });

    // The text size of the phone may change while the app is in the background.
    followPhone();
    window.addEventListener('pageshow', followPhone);
    document.addEventListener('visibilitychange', followPhone);
}());
