import { html, nothing } from '../../vendor/lit-core.min.js';
import { t } from '../i18n.js';
import { Element } from './element.js';
import { icon } from './icons.js';
import { fieldError } from './message.js';

/** As the API asks it of a new password; checked here too, so a short one gets its answer without a request. */
const SHORTEST_PASSWORD_LENGTH = 15;

/** Counts as the API does, where an emoji is one character. */
export function isTooShort(password) {
    return Array.from(password).length < SHORTEST_PASSWORD_LENGTH;
}

/** What the API finds wrong with a new password, or null for a failure about something else. */
export function refusedPassword(error) {
    const violation = (error.violations || []).find(({ field }) => field === 'password');
    if (violation) {
        return violation.message;
    }

    return error.code === 'password_too_weak' ? error.problem.title : null;
}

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
