import { html, nothing } from '../../vendor/lit-core.min.js';
import { call } from '../api.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { errorMessage, failureText } from '../components/message.js';
import '../components/password-field.js';
import { t } from '../i18n.js';

/** As the API asks it; checked here too, so a short password gets its answer without a request. */
const SHORTEST_PASSWORD = 15;

/**
 * Offers a password to a member who just logged in with an invitation, which is proof enough: it asks for no code.
 * Sends "done" once the password is saved, or "session-ended".
 */
class SetPassword extends Screen {
    static get properties() {
        return { ...super.properties, fieldError: { state: true }, message: { state: true } };
    }

    constructor() {
        super();
        this.fieldError = '';
        this.message = '';
        this.isSending = false;
    }

    get pageTitle() {
        return t('password.question');
    }

    render() {
        return html`
            <form class="screen screen-set-password" novalidate @submit=${this.save}>
                <h1 class="heading-done" tabindex="-1">${icon('tick')}<span>${t('password.logged_in')}</span></h1>
                <h2>${this.pageTitle}</h2>
                <p>${t('password.optional')}</p>
                ${this.message ? errorMessage('set-password-error', this.message) : nothing}
                <div class="field">
                    <label for="email">${t('login.email')}</label>
                    <input id="email" type="email" autocomplete="username" readonly .value=${this.member.email}>
                </div>
                <bp-password-field class="field" autocomplete="new-password" .label=${t('password.new')} .hint=${t('password.hint')}
                    .error=${this.fieldError}></bp-password-field>
                <div class="form-actions">
                    <button class="button" type="submit">${t('password.save')}</button>
                    <a class="button button-outline" href="#/">${t('password.not_now')}</a>
                    <p class="hint">${t('password.later')}</p>
                </div>
            </form>
        `;
    }

    async save(event) {
        event.preventDefault();
        if (this.isSending) {
            return;
        }
        const password = this.querySelector('#password').value;
        this.message = '';
        if (Array.from(password).length < SHORTEST_PASSWORD) {
            await this.showFieldError(t('password.too_short'));
            return;
        }

        this.isSending = true;
        this.fieldError = '';
        try {
            await call('setPassword', { body: { password } });
        } catch (error) {
            this.isSending = false;
            await this.showFailure(error);
            return;
        }
        this.send('done', { path: '/', text: t('password.saved') });
    }

    async showFieldError(text) {
        this.fieldError = text;
        await this.updateComplete;
        this.querySelector('#password').focus();
    }

    async showFailure(error) {
        const violation = (error.violations || []).find(({ field }) => field === 'password');
        if (error.status === 401) {
            this.send('session-ended');
        } else if (error.code === 'password_too_weak') {
            await this.showFieldError(error.problem.title);
        } else if (violation) {
            await this.showFieldError(violation.message);
        } else {
            this.message = error.code === 'reauthentication_required' ? t('password.too_late') : failureText(error);
        }
    }
}
customElements.define('bp-set-password', SetPassword);
