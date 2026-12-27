import { html } from '../../vendor/lit-core.min.js';
import { Confirmation } from '../components/confirmation.js';
import { Screen } from '../components/element.js';
import { PasswordSaving } from '../components/password-saving.js';
import { t } from '../i18n.js';

/**
 * Choosing a password from My details, after a code from the mail. The rules are in
 * docs/design/walker/mobile/confirm-identity.md.
 */
class NewPassword extends Screen {
    constructor() {
        super();
        this.saving = new PasswordSaving(this, '/account/details', new Confirmation(this));
    }

    get pageTitle() {
        return t('page.new_password');
    }

    render() {
        return html`
            <form class="screen screen-modal" novalidate @submit=${(event) => this.saving.save(event)}>
                <h1 tabindex="-1">${this.pageTitle}</h1>
                ${this.saving.confirmation.isReady ? this.renderFields() : html`<p class="hint">${t('confirm.loading')}</p>`}
            </form>
        `;
    }

    /** The hidden address tells a password manager whose password this is. */
    renderFields() {
        const { confirmation, fieldError } = this.saving;

        return html`
            ${confirmation.renderCode()}
            ${confirmation.renderNotReceived()}
            <input type="email" autocomplete="username" hidden .value=${this.member.email}>
            <bp-password-field class="field" autocomplete="new-password" .label=${t('password.new')} .hint=${t('password.hint')}
                .error=${fieldError}></bp-password-field>
            <div class="screen-actions">
                <button class="button" type="submit">${t('password.save')}</button>
                ${confirmation.renderNewCode()}
            </div>
        `;
    }
}
customElements.define('bp-new-password', NewPassword);
