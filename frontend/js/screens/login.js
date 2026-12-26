import { html, nothing } from '../../vendor/lit-core.min.js';
import { call } from '../api.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { errorMessage, failureText, infoMessage } from '../components/message.js';
import { timeAfter } from '../dates.js';
import { t } from '../i18n.js';
import { remembersDevice, requestCode } from '../session.js';

/**
 * Logging in with a password, or asking for a code by mail. `email` fills in the address, `returnTo` is the page the
 * code leads to, and `hasExpired` tells that a session ended. Sends "signed-in" and "code-requested".
 */
class Login extends Screen {
    static get properties() {
        return {
            ...super.properties,
            email: { type: String },
            returnTo: { type: String },
            hasExpired: { type: Boolean },
            fieldErrors: { state: true },
            message: { state: true },
            isRefused: { state: true },
            isPasswordShown: { state: true },
            blockedUntil: { state: true },
        };
    }

    constructor() {
        super();
        this.fieldErrors = {};
        this.message = '';
        this.isRefused = false;
        this.isPasswordShown = false;
        this.blockedUntil = 0;
        this.isSending = false;
    }

    disconnectedCallback() {
        clearTimeout(this.unblocking);
        super.disconnectedCallback();
    }

    get pageTitle() {
        return t('login.title');
    }

    get isBlocked() {
        return this.blockedUntil > Date.now();
    }

    render() {
        return html`
            <form class="screen" novalidate @submit=${this.logIn}>
                <h1 tabindex="-1">${this.pageTitle}</h1>
                ${this.hasExpired && !this.message ? infoMessage(t('login.expired')) : nothing}
                ${this.message ? errorMessage('login-error', this.message) : nothing}
                <div class="field">
                    <label for="email">${t('login.email')}</label>
                    <input id="email" type="email" autocomplete="username" autocapitalize="none" spellcheck="false" .value=${this.email || ''}
                        aria-invalid=${this.isInvalid('email')} aria-describedby=${this.descriptionOf('email')}>
                    ${this.renderFieldError('email')}
                </div>
                <div class="field">
                    <label for="password">${t('login.password')}</label>
                    <div class="field-with-button">
                        <input id="password" type=${this.isPasswordShown ? 'text' : 'password'} autocomplete="current-password"
                            autocapitalize="none" spellcheck="false"
                            aria-invalid=${this.isInvalid('password')} aria-describedby=${this.descriptionOf('password')}>
                        <button type="button" aria-label=${t(this.isPasswordShown ? 'login.hide_password' : 'login.show_password')}
                            @click=${() => { this.isPasswordShown = !this.isPasswordShown; }}>${icon(this.isPasswordShown ? 'eye-off' : 'eye')}</button>
                    </div>
                    ${this.renderFieldError('password')}
                </div>
                ${this.isBlocked ? nothing : html`<button class="button" type="submit">${t('login.submit')}</button>`}
                <p class="divider"><span>${t('login.or')}</span></p>
                <button class="button button-outline" type="button" @click=${this.sendCode}>${t('login.send_code')}</button>
                <button class="button-link" type="button" @click=${this.sendCode}>${t('login.forgotten')}</button>
            </form>
        `;
    }

    isInvalid(field) {
        return this.isRefused || this.fieldErrors[field] ? 'true' : nothing;
    }

    descriptionOf(field) {
        if (this.fieldErrors[field]) {
            return `${field}-error`;
        }

        return this.isRefused ? 'login-error' : nothing;
    }

    renderFieldError(field) {
        return this.fieldErrors[field] ? html`<p class="field-error" id="${field}-error">${this.fieldErrors[field]}</p>` : nothing;
    }

    valueOf(field) {
        return this.querySelector(`#${field}`).value;
    }

    /** Shows the errors at their fields and moves the focus to the first of them. */
    async showFieldErrors(errors) {
        this.fieldErrors = errors;
        await this.updateComplete;
        const first = ['email', 'password'].find((field) => errors[field]);
        if (first) {
            this.querySelector(`#${first}`).focus();
        }
    }

    /**
     * Runs one request at a time, so a second tap on a slow connection sends nothing. After a request that worked the
     * form stays closed, because another page takes its place.
     */
    async sendOnce(request, onDone, onFailure) {
        if (this.isSending) {
            return;
        }
        this.isSending = true;
        this.fieldErrors = {};
        this.message = '';
        this.isRefused = false;
        try {
            await request();
        } catch (error) {
            this.isSending = false;
            await onFailure(error);
            return;
        }
        onDone();
    }

    async logIn(event) {
        event.preventDefault();
        const [email, password] = [this.valueOf('email').trim(), this.valueOf('password')];
        if (this.isBlocked) {
            return;
        }
        if (!email || !password) {
            await this.showFieldErrors({
                email: email ? '' : t('login.email_missing'),
                password: password ? '' : t('login.password_missing'),
            });
            return;
        }

        await this.sendOnce(
            () => call('login', { body: { email, password, rememberMe: remembersDevice() } }),
            () => this.send('signed-in'),
            (error) => this.showFailure(error),
        );
    }

    async showFailure(error) {
        if (error.code === 'login_failed') {
            this.message = t('login.failed');
            this.isRefused = true;
            this.querySelector('#password').value = '';
            this.querySelector('#password').focus();
        } else if (error.status === 429) {
            this.message = t('login.blocked');
            this.block(error.retryAfter);
            await this.updateComplete;
            this.querySelector('.button-outline').focus();
        } else if (error.code === 'invalid_input') {
            await this.showFieldErrors(Object.fromEntries(error.violations.map(({ field, message }) => [field, message])));
        } else {
            this.message = failureText(error);
        }
    }

    block(seconds) {
        this.blockedUntil = Date.now() + seconds * 1000;
        clearTimeout(this.unblocking);
        this.unblocking = setTimeout(() => {
            this.message = '';
            this.blockedUntil = 0;
        }, seconds * 1000);
    }

    async sendCode() {
        const email = this.valueOf('email').trim();
        if (!email) {
            await this.showFieldErrors({ email: t('login.email_missing') });
            return;
        }

        await this.sendOnce(
            () => requestCode(email, this.returnTo),
            () => this.send('code-requested'),
            (error) => this.showCodeFailure(error),
        );
    }

    async showCodeFailure(error) {
        if (error.status === 429) {
            this.message = t('code.too_many_requests', { time: timeAfter(error.retryAfter) });
        } else {
            await this.showFailure(error);
        }
    }
}
customElements.define('bp-login', Login);
