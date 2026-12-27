import { html, nothing } from '../../vendor/lit-core.min.js';
import { Screen } from '../components/element.js';
import { t } from '../i18n.js';

const SCHEMES = [
    { value: 'phone', label: 'display.like_phone' },
    { value: 'light', label: 'display.light' },
    { value: 'dark', label: 'display.dark' },
];

const SIZES = [
    { value: 'phone', label: 'display.like_phone' },
    { value: 'large', label: 'display.large' },
    { value: 'extra-large', label: 'display.extra_large' },
];

const DARK_PHONE = window.matchMedia('(prefers-color-scheme: dark)');

/**
 * Light or dark and the size of the text, on this device. A choice works at once; appearance.js applies and keeps it.
 */
class Display extends Screen {
    constructor() {
        super();
        this.followPhone = () => this.requestUpdate();
    }

    connectedCallback() {
        super.connectedCallback();
        DARK_PHONE.addEventListener('change', this.followPhone);
    }

    disconnectedCallback() {
        DARK_PHONE.removeEventListener('change', this.followPhone);
        super.disconnectedCallback();
    }

    get pageTitle() {
        return t('page.display');
    }

    render() {
        const now = t(DARK_PHONE.matches ? 'display.now_dark' : 'display.now_light');

        return html`
            <div class="screen screen-settings screen-display">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                <p>${t('display.at_once')}</p>
                ${this.renderGroup('color-scheme', t('display.scheme'), SCHEMES, now)}
                ${this.renderGroup('text-size', t('display.text_size'), SIZES)}
                <section class="example" aria-labelledby="example">
                    <h2 class="group-heading" id="example">${t('display.example')}</h2>
                    <p>${t('display.example_text')}</p>
                </section>
            </div>
        `;
    }

    /** `detail` stands below the first choice, that of the phone. */
    renderGroup(name, legend, choices, detail) {
        return html`
            <fieldset class="options">
                <legend>${legend}</legend>
                ${choices.map(({ value, label }) => html`
                    <div class="option">
                        <input id="${name}-${value}" type="radio" name=${name} .checked=${window.appearance.chosen(name) === value}
                            @change=${() => window.appearance.choose(name, value)}>
                        <label for="${name}-${value}">
                            <span>${t(label)}${detail && value === 'phone' ? html` <span class="block option-detail">${detail}</span>` : nothing}</span>
                        </label>
                    </div>
                `)}
            </fieldset>
        `;
    }
}
customElements.define('bp-display', Display);
