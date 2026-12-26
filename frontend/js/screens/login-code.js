import { html, nothing } from '../../vendor/lit-core.min.js';
import { call } from '../api.js';
import { Screen } from '../components/element.js';
import { errorMessage, failureText } from '../components/message.js';
import { timeAfter } from '../dates.js';
import { t } from '../i18n.js';
import { codeRequest, forgetCodeRequest, remembersDevice, requestCode } from '../session.js';

const LENGTH = 6;
const WAIT = 60 * 1000;

/** What a code that ended says; both make way for a new code. */
const ENDINGS = { expired: 'code.expired', 'used-up': 'code.used_up' };

/**
 * Filling in the code from the mail. It never says whether a mail was sent: that would tell a stranger which addresses
 * belong to a member. Sends "signed-in" with the page to open.
 */
class LoginCode extends Screen {
    static get properties() {
        return {
            ...super.properties,
            digits: { state: true },
            message: { state: true },
            isInvalid: { state: true },
            ending: { state: true },
            waitUntil: { state: true },
        };
    }

    constructor() {
        super();
        this.request = codeRequest();
        this.isSending = false;
        this.reset();
    }

    reset() {
        this.digits = '';
        this.message = '';
        this.isInvalid = false;
        this.ending = null;
        this.waitUntil = 0;
    }

    connectedCallback() {
        super.connectedCallback();
        this.ticking = setInterval(() => this.requestUpdate(), 1000);
    }

    disconnectedCallback() {
        clearInterval(this.ticking);
        super.disconnectedCallback();
    }

    get pageTitle() {
        return t('code.title');
    }

    render() {
        return html`
            <form class="screen" novalidate @submit=${this.logIn}>
                <h1 tabindex="-1">${this.pageTitle}</h1>
                <p><strong class="block">${this.request.email}</strong>${t('code.sent')}</p>
                <div class="field">
                    <label for="code">${t('code.label')}</label>
                    <div class="code ${this.isInvalid ? 'is-wrong' : ''} ${this.ending ? 'is-ended' : ''}">
                        <input id="code" type="text" inputmode="numeric" autocomplete="one-time-code" .value=${this.digits}
                            ?readonly=${this.ending !== null} aria-invalid=${this.isInvalid ? 'true' : nothing}
                            aria-describedby=${this.message ? 'code-error' : 'code-hint'} @input=${this.readDigits}>
                        ${Array.from({ length: LENGTH }, (_, index) => html`
                            <span aria-hidden="true" class=${index === this.digits.length ? 'is-active' : ''}>${this.digits.charAt(index)}</span>
                        `)}
                    </div>
                    ${this.message ? nothing : html`<p class="hint" id="code-hint">${t('code.hint')}</p>`}
                </div>
                ${this.message ? errorMessage('code-error', this.message) : nothing}
                ${this.ending ? this.renderEnded() : html`<button class="button" type="submit">${t('login.submit')}</button>`}
                <div class="screen-actions">
                    ${this.ending ? nothing : this.renderNewCode()}
                    <a class="button button-quiet" href="#/login" @click=${forgetCodeRequest}>${t('code.other_address')}</a>
                </div>
            </form>
        `;
    }

    renderEnded() {
        const mustWait = this.waitUntil > Date.now();

        return html`
            ${mustWait ? nothing : html`<button class="button" type="button" @click=${this.sendNewCode}>${t('code.send_new')}</button>`}
            ${this.ending === 'used-up' && !mustWait ? html`<p class="message">${t('code.limit')}</p>` : nothing}
            ${this.ending === 'used-up' || mustWait ? html`<a class="button button-outline" href="#/login">${t('code.use_password')}</a>` : nothing}
        `;
    }

    renderNewCode() {
        const seconds = Math.ceil((this.request.requestedAt + WAIT - Date.now()) / 1000);
        const wait = `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;

        return html`
            ${this.message ? nothing : html`<p class="hint">${t('code.not_received')}</p>`}
            <button class="button button-outline" type="button" ?disabled=${seconds > 0} @click=${this.sendNewCode}>
                ${seconds > 0 ? t('code.send_new_in', { time: wait }) : t('code.send_new')}
            </button>
        `;
    }

    /** A code pasted from the mail has a space in it. The field is set here too: Lit skips a value it set before. */
    readDigits(event) {
        this.digits = event.target.value.replace(/\D/g, '').slice(0, LENGTH);
        event.target.value = this.digits;
        this.message = '';
        this.isInvalid = false;
    }

    async logIn(event) {
        event.preventDefault();
        if (this.isSending || this.ending) {
            return;
        }
        if (this.digits.length < LENGTH) {
            this.showInvalid(t('code.incomplete'));
            return;
        }

        this.isSending = true;
        this.message = '';
        try {
            const { challengeId, returnTo } = this.request;
            await call('verifyCode', { body: { challengeId, code: this.digits, rememberMe: remembersDevice() } });
            // The form stays closed: a code works once, and another page takes its place.
            this.send('signed-in', { returnTo });
        } catch (error) {
            this.isSending = false;
            await this.showFailure(error);
        }
    }

    showInvalid(message) {
        this.message = message;
        this.isInvalid = true;
        this.querySelector('#code').focus();
    }

    async showFailure(error) {
        const attemptsLeft = error.problem && error.problem.attemptsLeft;
        if (error.code === 'login_code_wrong' && attemptsLeft > 0) {
            this.showInvalid(t('code.wrong', { count: attemptsLeft }));
        } else if (error.code === 'login_code_wrong' || error.code === 'login_code_ended') {
            this.ending = error.code === 'login_code_ended' ? 'expired' : 'used-up';
            this.message = t(ENDINGS[this.ending]);
            await this.focusNextStep();
        } else if (error.status === 429) {
            this.message = t('code.too_many_tries', { time: timeAfter(error.retryAfter) });
        } else {
            this.message = failureText(error);
        }
    }

    /** The button that was tapped is gone, so the focus moves to the one in its place. */
    async focusNextStep() {
        await this.updateComplete;
        this.querySelector('form > .button').focus();
    }

    async sendNewCode() {
        if (this.isSending) {
            return;
        }
        this.isSending = true;
        try {
            await requestCode(this.request.email, this.request.returnTo);
            this.request = codeRequest();
            this.reset();
            await this.updateComplete;
            this.querySelector('#code').focus();
        } catch (error) {
            if (error.status === 429) {
                this.ending = this.ending || 'expired';
                this.waitUntil = Date.now() + error.retryAfter * 1000;
                this.message = t('code.too_many_requests', { time: timeAfter(error.retryAfter) });
                await this.focusNextStep();
            } else {
                this.message = failureText(error);
            }
        } finally {
            this.isSending = false;
        }
    }
}
customElements.define('bp-login-code', LoginCode);
