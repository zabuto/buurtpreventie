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

    // Two sheets, as on the other pages; decoration, so a screen reader passes it over.
    function addCopyIcon(parent) {
        var namespace = 'http://www.w3.org/2000/svg';
        var icon = document.createElementNS(namespace, 'svg');
        icon.setAttribute('class', 'icon');
        icon.setAttribute('viewBox', '0 0 24 24');
        icon.setAttribute('aria-hidden', 'true');
        var lines = document.createElementNS(namespace, 'path');
        lines.setAttribute('d', 'M11 9h7a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-7a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2zM5 15V5a2 2 0 0 1 2-2h8');
        icon.appendChild(lines);
        parent.appendChild(icon);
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

    function addBrand(page, config, texts) {
        var brand = add(page, 'header', '', 'brand-block');
        if (config && config.logoUrl) {
            var logo = add(brand, 'img', '', 'logo');
            logo.alt = '';
            logo.src = config.logoUrl;
        }
        add(brand, 'span', texts['app.name'], 'brand-kind');
        if (config) {
            add(brand, 'span', config.associationShortName, 'brand-name');
        }
    }

    function addCopyButton(parent, address, texts) {
        var button = add(parent, 'button', '', 'copy-address');
        button.type = 'button';
        add(button, 'strong', address);
        var line = add(button, 'span', '', 'copy-hint');
        addCopyIcon(line);
        var hint = add(line, 'span', texts['unsupported.copy']);
        // A screen reader takes what is in a button for its name, and does not tell a change there.
        var status = add(parent, 'span', '', 'visually-hidden');
        status.setAttribute('role', 'status');
        button.onclick = function () {
            var outcome = texts[copy('https://' + address) ? 'unsupported.copied' : 'unsupported.not_copied'];
            hint.textContent = outcome;
            status.textContent = outcome;
        };
        // Firefox leaves a button that is partly below the edge where it is. Only for Tab: a tap must not move the page.
        button.onkeyup = function (event) {
            if (event.keyCode === 9) {
                button.scrollIntoView({ block: 'nearest' });
            }
        };
    }

    function addFooter(page, texts) {
        var footer = add(page, 'footer', '', 'signed-out-footer');
        add(footer, 'p', texts['signed_out.help']);
        var emergency = add(footer, 'p', texts['signed_out.emergency'] + ' ');
        add(emergency, 'strong', '112');
        emergency.appendChild(document.createTextNode('.'));
    }

    function show(config, texts) {
        var page = document.createElement('div');
        page.className = 'signed-out';

        addBrand(page, config, texts);

        // The element right below main fills the height of the page, so the blocks stand in one of their own.
        var screen = add(add(page, 'main', ''), 'div', '', 'screen screen-unsupported');
        add(screen, 'h1', texts['unsupported.title']);
        add(screen, 'p', texts['unsupported.intro']);
        var card = add(screen, 'section', '', 'card card-plain');
        add(card, 'h2', texts['unsupported.what_to_do']);
        var list = add(card, 'ul', '');
        var update = add(list, 'li', texts['unsupported.update']);
        add(update, 'p', texts['unsupported.other_browser']);
        addCopyButton(update, location.host + location.pathname, texts);
        add(list, 'li', texts['unsupported.ask']);

        addFooter(page, texts);

        document.title = texts['unsupported.title'];
        // The app never starts here, and its element would keep the height of a page empty.
        document.querySelector('bp-app').hidden = true;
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
