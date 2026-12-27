import { html } from '../../vendor/lit-core.min.js';
import { call, NoConnection } from '../api.js';
import { Confirmation } from '../components/confirmation.js';
import { Screen } from '../components/element.js';
import { failureText } from '../components/message.js';
import { isTooShort, refusedPassword } from '../components/password-field.js';
import { t } from '../i18n.js';

/**
 * Choosing a password from Mijn gegevens, after a code from the mail. The rules are in
 * docs/design/walker/mobile/confirm-identity.md. Sends "done" once the password is saved, "attempt", "problem" or
 * "session-ended".
 */
class NewPassword extends Screen {
    static get properties() {
        return { ...super.properties, fieldError: { state: true } };
    }

    constructor() {
        super();
        this.fieldError = '';
        this.isSaving = false;
        this.confirmation = new Confirmation(this);
    }

    get pageTitle() {
        return t('page.new_password');
    }

    render() {
        return html`
            <form class="screen screen-modal" novalidate @submit=${this.save}>
                <h1 tabindex="-1">${this.pageTitle}</h1>
                ${this.confirmation.isReady ? this.renderFields() : html`<p class="hint">${t('confirm.loading')}</p>`}
            </form>
        `;
    }

    /** The hidden address tells a password manager whose password this is. */
    renderFields() {
        return html`
            ${this.confirmation.renderCode()}
            ${this.confirmation.renderNotReceived()}
            <input type="email" autocomplete="username" hidden .value=${this.member.email}>
            <bp-password-field class="field" autocomplete="new-password" .label=${t('password.new')} .hint=${t('password.hint')}
                .error=${this.fieldError}></bp-password-field>
            <div class="screen-actions">
                <button class="button" type="submit">${t('password.save')}</button>
                ${this.confirmation.renderNewCode()}
            </div>
        `;
    }

    async save(event) {
        event.preventDefault();
        if (this.isSaving || !this.confirmation.isReady) {
            return;
        }
        this.isSaving = true;
        this.fieldError = '';
        this.send('attempt');
        try {
            if (await this.confirmation.confirm()) {
                await this.savePassword(this.querySelector('#password').value);
            }
        } finally {
            this.isSaving = false;
        }
    }

    async savePassword(password) {
        if (isTooShort(password)) {
            await this.showFieldError(t('password.too_short'));
            return;
        }
        try {
            await call('setPassword', { body: { password } });
        } catch (error) {
            await this.showFailure(error);
            return;
        }
        this.send('done', { path: '/account/details', text: t('password.saved') });
    }

    async showFieldError(text) {
        this.fieldError = text;
        await this.updateComplete;
        this.querySelector('#password').focus();
    }

    async showFailure(error) {
        const refusal = refusedPassword(error);
        if (error.status === 401) {
            this.send('session-ended');
        } else if (refusal) {
            await this.showFieldError(refusal);
        } else if (error.code === 'reauthentication_required') {
            await this.confirmation.require();
        } else {
            this.send('problem', { text: failureText(error), isOffline: error instanceof NoConnection });
        }
    }
}
customElements.define('bp-new-password', NewPassword);
