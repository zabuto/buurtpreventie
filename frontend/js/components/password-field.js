import { html, nothing } from '../../vendor/lit-core.min.js';
import { t } from '../i18n.js';
import { Element } from './element.js';
import { icon } from './icons.js';
import { fieldError } from './message.js';

/**
 * A password with its label, a button that shows what is typed, an optional `hint` and the `error` of the field. A
 * message elsewhere in the form that is about the password too gives its id as `messageId`. The form reads and focuses
 * the field itself, `#password`.
 */
class PasswordField extends Element {
    static get properties() {
        return {
            label: { type: String },
            autocomplete: { type: String },
            hint: { type: String },
            error: { type: String },
            messageId: { type: String },
            isShown: { state: true },
        };
    }

    constructor() {
        super();
        this.isShown = false;
    }

    render() {
        const descriptions = [this.error && 'password-error', this.messageId, this.hint && 'password-hint'].filter(Boolean);

        return html`
            <label for="password">${this.label}</label>
            <div class="field-with-button">
                <input id="password" type=${this.isShown ? 'text' : 'password'} autocomplete=${this.autocomplete}
                    autocapitalize="none" spellcheck="false" aria-invalid=${this.error || this.messageId ? 'true' : nothing}
                    aria-describedby=${descriptions.join(' ') || nothing}>
                <button type="button" aria-label=${t(this.isShown ? 'login.hide_password' : 'login.show_password')}
                    @click=${() => { this.isShown = !this.isShown; }}>${icon(this.isShown ? 'eye-off' : 'eye')}</button>
            </div>
            ${this.error ? fieldError('password-error', this.error) : nothing}
            ${this.hint ? html`<p class="hint" id="password-hint">${this.hint}</p>` : nothing}
        `;
    }
}
customElements.define('bp-password-field', PasswordField);
