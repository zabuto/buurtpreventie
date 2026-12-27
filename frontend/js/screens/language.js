import { html } from '../../vendor/lit-core.min.js';
import { NoConnection } from '../api.js';
import { Screen } from '../components/element.js';
import { failureText } from '../components/message.js';
import { language, t } from '../i18n.js';

/** Each language by its own name, whichever the app speaks. */
const LANGUAGES = [
    { code: 'nl', name: 'Nederlands' },
    { code: 'en', name: 'English' },
];

/**
 * The language of the app and of the mail. A choice works at once: `choose` shows it and keeps it, and leaves everything
 * as it was when it cannot. Sends "attempt", "problem" or "session-ended".
 */
class Language extends Screen {
    static get properties() {
        return { ...super.properties, choose: { attribute: false } };
    }

    constructor() {
        super();
        this.isSwitching = false;
        this.wanted = null;
    }

    get pageTitle() {
        return t('page.language');
    }

    render() {
        return html`
            <div class="screen screen-settings screen-language">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                <p>${t('language.intro')}</p>
                <fieldset class="options">
                    <legend class="visually-hidden">${this.pageTitle}</legend>
                    ${LANGUAGES.map(({ code, name }) => html`
                        <div class="option">
                            <input id="language-${code}" type="radio" name="language" .checked=${language() === code}
                                @change=${() => this.switchTo(code)}>
                            <label for="language-${code}" lang=${code}>${name}</label>
                        </div>
                    `)}
                </fieldset>
                <p class="hint">${t('language.first_time')}</p>
            </div>
        `;
    }

    /** One switch at a time, and the last choice counts: a choice made during a switch follows it. */
    async switchTo(code) {
        this.wanted = code;
        if (this.isSwitching) {
            return;
        }
        this.isSwitching = true;
        this.send('attempt');
        try {
            let chosen;
            do {
                chosen = this.wanted;
                await this.choose(chosen);
            } while (chosen !== this.wanted);
        } catch (error) {
            this.showFailure(error);
        } finally {
            this.isSwitching = false;
        }
    }

    /** Lit leaves a radio as the member set it, so the one of the language on the screen is checked here. */
    showFailure(error) {
        const current = this.querySelector(`#language-${language()}`);
        if (current) {
            current.checked = true;
        }
        if (error.status === 401) {
            this.send('session-ended');
        } else {
            this.send('problem', { text: failureText(error), isOffline: error instanceof NoConnection });
        }
    }
}
customElements.define('bp-language', Language);
