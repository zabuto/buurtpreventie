import { html, nothing } from '../../vendor/lit-core.min.js';
import { call } from '../api.js';
import { Screen } from '../components/element.js';
import { errorMessage, failureText, fieldError, infoMessage, showFieldErrors } from '../components/message.js';
import '../components/password-field.js';
import { timeAfter } from '../dates.js';
import { t } from '../i18n.js';
import { canRequestCode, remembersDevice, requestCode } from '../session.js';

/**
 * Logging in with a password, or asking for a code by mail. `email` fills in the address, `returnTo` is the page the
 * code leads to, and `reason` says why the page shows to somebody who did not ask for it. Sends "signed-in" and
 * "code-requested".
 */
class Login extends Screen {
    static get properties() {
        return {
            ...super.properties,
            email: { type: String },
            returnTo: { type: String },
            reason: { type: String },
            fieldErrors: { state: true },
            message: { state: true },
            isRefused: { state: true },
            blockedUntil: { state: true },
        };
    }

    constructor() {
        super();
        this.fieldErrors = {};
        this.message = '';
        this.isRefused = false;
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
                ${this.reason && !this.message ? infoMessage(this.reason) : nothing}
                ${this.message ? errorMessage('login-error', this.message) : nothing}
                <div class="field">
                    <label for="email">${t('login.email')}</label>
                    <input id="email" type="email" autocomplete="username" autocapitalize="none" spellcheck="false" .value=${this.email || ''}
                        aria-invalid=${this.isRefused || this.fieldErrors.email ? 'true' : nothing} aria-describedby=${this.emailDescription}>
                    ${this.fieldErrors.email ? fieldError('email-error', this.fieldErrors.email) : nothing}
                </div>
                <bp-password-field class="field" autocomplete="current-password" .label=${t('login.password')}
                    .error=${this.fieldErrors.password || ''} .messageId=${this.isRefused ? 'login-error' : ''}></bp-password-field>
                ${this.isBlocked ? nothing : html`<button class="button" type="submit">${t('login.submit')}</button>`}
                <p class="divider"><span>${t('login.or')}</span></p>
                <button class="button button-outline" type="button" @click=${this.sendCode}>${t('login.send_code')}</button>
                <button class="button-link" type="button" @click=${this.sendCode}>${t('login.forgotten')}</button>
            </form>
        `;
    }

    get emailDescription() {
        if (this.fieldErrors.email) {
            return 'email-error';
        }

        return this.isRefused ? 'login-error' : nothing;
    }

    valueOf(field) {
        return this.querySelector(`#${field}`).value;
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
            await showFieldErrors(this, {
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
            const text = canRequestCode() ? 'login.blocked' : 'login.blocked_without_code';
            this.message = t(text, { time: timeAfter(error.retryAfter) });
            this.block(error.retryAfter);
            await this.updateComplete;
            this.querySelector('.button-outline').focus();
        } else if (error.code === 'invalid_input') {
            await showFieldErrors(this, Object.fromEntries(error.violations.map(({ field, message }) => [field, message])));
        } else if (error.code === 'invalid_email_address') {
            await showFieldErrors(this, { email: t('login.email_invalid') });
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
            await showFieldErrors(this, { email: t('login.email_missing') });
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
            const text = this.isBlocked ? 'confirm.too_many_requests' : 'code.too_many_requests';
            this.message = t(text, { time: timeAfter(error.retryAfter) });
        } else {
            await this.showFailure(error);
        }
    }
}
customElements.define('bp-login', Login);
