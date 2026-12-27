import { html } from '../../vendor/lit-core.min.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { t } from '../i18n.js';

const PHONES = [
    {
        value: 'iphone',
        label: 'install.iphone',
        heading: 'install.iphone_heading',
        steps: ['install.iphone_browser', 'install.iphone_share', 'install.iphone_choose', 'install.iphone_add'],
        note: 'install.iphone_note',
    },
    {
        value: 'android',
        label: 'install.android',
        heading: 'install.android_heading',
        steps: ['install.android_browser', 'install.android_menu', 'install.android_choose', 'install.android_install'],
        note: 'install.android_note',
    },
];

/** iOS tells an app on the home screen through `navigator.standalone`, other browsers through the display mode. */
function isInstalled() {
    return navigator.standalone === true || window.matchMedia('(display-mode: standalone)').matches;
}

/** A step with *the words on a button* in bold, and the icon of that button where the text has [its name]. */
function marked(text) {
    return text.split(/(\*[^*]+\*|\[[a-z]+\])/).map((part) => {
        if (part.startsWith('*')) {
            return html`<strong>${part.slice(1, -1)}</strong>`;
        }

        return part.startsWith('[') ? icon(part.slice(1, -1)) : part;
    });
}

/** How to put the app on the home screen, with the steps for the phone of the member chosen. */
class InstallApp extends Screen {
    static get properties() {
        return { ...super.properties, phone: { state: true } };
    }

    constructor() {
        super();
        this.phone = /Android/.test(navigator.userAgent) ? 'android' : 'iphone';
    }

    get pageTitle() {
        return t('page.install_app');
    }

    render() {
        return html`
            <div class="screen screen-settings screen-install-app">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                <p>${t('install.intro')}</p>
                ${isInstalled() ? this.renderInstalled() : this.renderSteps(PHONES.find(({ value }) => value === this.phone))}
            </div>
        `;
    }

    renderInstalled() {
        return html`<p class="message message-ok">${icon('tick')}<span>${t('install.installed')}</span></p>`;
    }

    renderSteps({ heading, steps, note }) {
        return html`
            ${this.renderChoice()}
            <section class="card" aria-labelledby="steps">
                <h2 class="group-heading" id="steps">${t(heading)}</h2>
                <ol class="steps" role="list">
                    ${steps.map((step, index) => html`
                        <li>
                            <span class="step-number" aria-hidden="true"><span>${index + 1}</span></span>
                            <span class="step-text">${marked(t(step))}</span>
                        </li>
                    `)}
                </ol>
            </section>
            <p class="hint">${t(note)}</p>
        `;
    }

    renderChoice() {
        return html`
            <fieldset class="options">
                <legend class="visually-hidden">${t('install.which')}</legend>
                <div class="segments">
                    ${PHONES.map(({ value, label }) => html`
                        <div class="option">
                            <input id="phone-${value}" type="radio" name="phone" .checked=${this.phone === value}
                                @change=${() => { this.phone = value; }}>
                            <label for="phone-${value}">${t(label)}</label>
                        </div>
                    `)}
                </div>
            </fieldset>
        `;
    }
}
customElements.define('bp-install-app', InstallApp);
