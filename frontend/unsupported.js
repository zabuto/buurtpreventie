// For a browser too old for the app, which is why this file is ES5 and stands alone. Every browser runs it, after
// syntax-check.js. When that file did not arrive, load-failure.js has told so, and nothing is known about the browser.
(function () {
    'use strict';

    if (window.readsTheApp || !document.getElementById('load-failure').hidden) {
        return;
    }

    function getJson(address, done) {
        var request = new XMLHttpRequest();
        request.onload = function () {
            var answer = null;
            if (request.status === 200) {
                answer = JSON.parse(request.responseText);
            }
            done(answer);
        };
        request.onerror = function () {
            done(null);
        };
        request.open('GET', address);
        request.send();
    }

    function add(parent, tag, text, className) {
        var element = document.createElement(tag);
        if (text) {
            element.appendChild(document.createTextNode(text));
        }
        if (className) {
            element.className = className;
        }
        parent.appendChild(element);

        return element;
    }

    function copy(text) {
        var field = add(document.body, 'textarea', text, 'visually-hidden');
        field.setAttribute('readonly', '');
        field.select();
        field.setSelectionRange(0, text.length);
        var copied = document.execCommand('copy');
        document.body.removeChild(field);

        return copied;
    }

    function show(config, texts) {
        var address = location.host + location.pathname;
        var page = document.createElement('div');
        page.className = 'signed-out';

        var brand = add(page, 'header', '', 'brand-block');
        add(brand, 'span', texts['app.name'], 'brand-kind');
        if (config) {
            add(brand, 'span', config.associationShortName, 'brand-name');
        }

        var main = add(page, 'main', '', 'screen');
        add(main, 'h1', texts['unsupported.title']);
        add(main, 'p', texts['unsupported.intro']);
        var card = add(main, 'section', '', 'card card-plain');
        add(card, 'h2', texts['unsupported.what_to_do']);
        var list = add(card, 'ul', '');
        var update = add(list, 'li', texts['unsupported.update']);
        add(update, 'p', texts['unsupported.other_browser']);
        var button = add(update, 'button', '', 'copy-address');
        button.type = 'button';
        add(button, 'strong', address);
        var hint = add(button, 'span', texts['unsupported.copy']);
        hint.setAttribute('role', 'status');
        button.onclick = function () {
            if (copy('https://' + address)) {
                hint.textContent = texts['unsupported.copied'];
            }
        };
        add(list, 'li', texts['unsupported.ask']);

        var footer = add(page, 'footer', '', 'signed-out-footer');
        add(footer, 'p', texts['signed_out.help']);
        var emergency = add(footer, 'p', texts['signed_out.emergency'] + ' ');
        add(emergency, 'strong', '112');
        emergency.appendChild(document.createTextNode('.'));

        document.title = texts['unsupported.title'];
        document.body.insertBefore(page, document.body.firstChild);
    }

    // The rule of deviceLanguage() in js/i18n.js, which this browser cannot read.
    var language = /^nl\b/i.test(navigator.language) ? 'nl' : 'en';
    getJson('../api/v1/config', function (config) {
        document.documentElement.lang = language;
        getJson('i18n/' + language + '.json', function (texts) {
            if (texts) {
                show(config, texts);
            } else {
                document.getElementById('load-failure').hidden = false;
            }
        });
    });
}());
