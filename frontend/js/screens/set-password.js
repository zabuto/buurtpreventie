import { html, nothing } from '../../vendor/lit-core.min.js';
import { markCodeWanted } from '../components/confirmation.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { errorMessage } from '../components/message.js';
import { PasswordSaving } from '../components/password-saving.js';
import { t } from '../i18n.js';

/**
 * Offers a password to a member who just logged in with an invitation. That login is proof enough for fifteen minutes;
 * after those the app shows the page Enter the code first, and then this one.
 */
class SetPassword extends Screen {
    static get properties() {
        return { ...super.properties, message: { state: true } };
    }

    constructor() {
        super();
        this.message = '';
        // The login is the proof, so there is nothing to ask here; once it is too old, the app asks for a code, whose mail
        // leaves with the tap on "Save password".
        this.saving = new PasswordSaving(this, '/', {
            isReady: true,
            confirm: async () => true,
            require: async () => {
                if (this.isConnected) {
                    markCodeWanted();
                }
                this.send('member-changed', { recentlyAuthenticated: false });
            },
        });
    }

    get pageTitle() {
        return t('password.question');
    }

    /** The frame of the login has no place for a "problem", so this page shows its own while it is there. */
    send(name, detail) {
        if (name === 'attempt') {
            this.message = '';
        } else if (name === 'problem' && this.isConnected) {
            this.message = detail.text;
        } else {
            super.send(name, detail);
        }
    }

    render() {
        return html`
            <form class="screen screen-set-password" novalidate @submit=${(event) => this.saving.save(event)}>
                <h1 class="heading-done" tabindex="-1">${icon('tick')}<span>${t('password.logged_in')}</span></h1>
                <h2>${this.pageTitle}</h2>
                <p>${t('password.optional')}</p>
                ${this.message ? errorMessage('set-password-error', this.message) : nothing}
                <div class="field">
                    <label for="email">${t('login.email')}</label>
                    <input id="email" type="email" autocomplete="username" readonly .value=${this.member.email}>
                </div>
                <bp-password-field class="field" autocomplete="new-password" .label=${t('password.new')} .hint=${t('password.hint')}
                    .error=${this.saving.fieldError}></bp-password-field>
                <div class="form-actions">
                    <button class="button" type="submit">${t('password.save')}</button>
                    <a class="button button-outline" href="#/">${t('password.not_now')}</a>
                    <p class="hint">${t('password.later')}</p>
                </div>
            </form>
        `;
    }
}
customElements.define('bp-set-password', SetPassword);
