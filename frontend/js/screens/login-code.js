import { html, nothing } from '../../vendor/lit-core.min.js';
import { call } from '../api.js';
import { CODE_LENGTH, codeField, newCodeButton, readDigits } from '../components/code-field.js';
import { takeCodeWanted } from '../components/confirmation.js';
import { Screen } from '../components/element.js';
import { errorMessage, failureText } from '../components/message.js';
import { timeAfter } from '../dates.js';
import { t } from '../i18n.js';
import { canUsePassword, codeRequest, forgetCodeRequest, remembersDevice, requestCode } from '../session.js';

/** What a code that ended says; both make way for a new code. */
const ENDINGS = { expired: 'code.expired', 'used-up': 'code.used_up' };

/**
 * Filling in the code from the mail. It never says whether a mail was sent: that would tell a stranger which addresses
 * belong to a member. Sends "signed-in" with the page to open.
 *
 * With a `member` the code confirms the session there is, as a new login would end "stay logged in" after a wrong code.
 * The mail leaves with a tap, on the page before or on the button here, so a link on another site cannot use up the codes
 * of an hour. It offers the app instead of another way to log in. Sends "member-changed" once the member is confirmed, or
 * "session-ended".
 */
class LoginCode extends Screen {
    static get properties() {
        return {
            ...super.properties,
            request: { state: true },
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
        if (!this.member) {
            return;
        }
        const wasWanted = takeCodeWanted();
        if (!this.hasOwnRequest) {
            this.request = null;
            if (wasWanted) {
                this.sendCode();
            }
        }
    }

    disconnectedCallback() {
        clearInterval(this.ticking);
        super.disconnectedCallback();
    }

    get pageTitle() {
        return t('code.title');
    }

    /** A request that stayed on the device can be of somebody else. */
    get hasOwnRequest() {
        return Boolean(this.request) && this.request.email === this.member.email;
    }

    /** A member confirms the session there is, so another way to log in is no use to them. */
    get offersPassword() {
        return !this.member && canUsePassword();
    }

    get mustWait() {
        return this.waitUntil > Date.now();
    }

    get email() {
        return this.member ? this.member.email : this.request.email;
    }

    render() {
        return html`
            <form class="screen" novalidate @submit=${this.logIn}>
                <h1 tabindex="-1">${this.pageTitle}</h1>
                ${this.request || this.isSending
                    ? html`<p><strong class="block">${this.email}</strong>${t('code.sent')}</p>`
                    : this.renderNotSent()}
                <div class="field">
                    ${codeField({
                        digits: this.digits,
                        isInvalid: this.isInvalid,
                        isEnded: this.ending !== null,
                        descriptionId: this.message ? 'code-error' : 'code-hint',
                        onInput: this.changeDigits,
                    })}
                    ${this.message ? nothing : html`<p class="hint" id="code-hint">${t('code.hint')}</p>`}
                </div>
                ${this.message ? errorMessage('code-error', this.message) : nothing}
                ${this.ending ? this.renderEnded() : html`<button class="button" type="submit">${t('login.submit')}</button>`}
                <div class="screen-actions">
                    ${this.ending ? nothing : this.renderNewCode()}
                    ${this.member ? html`<a class="button-link" href="#/">${t('password.not_now')}</a>` : html`
                        <a class="button-link" href="#/login" @click=${forgetCodeRequest}>${t('code.other_address')}</a>
                    `}
                </div>
            </form>
        `;
    }

    /** Only a member gets here without a request: a visitor asks for the code on the login page. */
    renderNotSent() {
        const [before, after] = t('confirm.not_sent').split('{email}');

        return html`<p>${before}<strong>${this.email}</strong>${after}</p>`;
    }

    renderEnded() {
        return html`
            ${this.mustWait ? nothing : html`<button class="button" type="button" @click=${this.sendNewCode}>${t('code.send_new')}</button>`}
            ${this.offersPassword && this.ending === 'used-up' && !this.mustWait ? html`<p class="message">${t('code.limit')}</p>` : nothing}
            ${this.offersPassword && (this.ending === 'used-up' || this.mustWait) ? this.renderPasswordLink() : nothing}
        `;
    }

    renderPasswordLink() {
        return html`<a class="button button-outline" href="#/login">${t('code.use_password')}</a>`;
    }

    renderNewCode() {
        if (this.mustWait) {
            return this.offersPassword ? this.renderPasswordLink() : nothing;
        }
        const { requestedAt } = this.request || {};

        return html`
            ${this.message || !this.request ? nothing : html`<p class="hint">${t('code.not_received')}</p>`}
            ${newCodeButton({ requestedAt, onSend: this.sendNewCode })}
        `;
    }

    changeDigits(event) {
        this.digits = readDigits(event.target);
        this.message = '';
        this.isInvalid = false;
    }

    async logIn(event) {
        event.preventDefault();
        if (this.isSending || this.ending) {
            return;
        }
        if (this.digits.length < CODE_LENGTH) {
            this.showInvalid(t('code.incomplete'));
            return;
        }
        if (!this.request) {
            await this.end('expired');
            return;
        }

        this.isSending = true;
        this.message = '';
        try {
            // The form stays closed: a code works once, and another page takes its place.
            await (this.member ? this.confirm() : this.openSession());
        } catch (error) {
            this.isSending = false;
            await this.showFailure(error);
        }
    }

    async openSession() {
        const { challengeId, returnTo } = this.request;
        await call('verifyCode', { body: { challengeId, code: this.digits, rememberMe: remembersDevice() } });
        this.send('signed-in', { returnTo });
    }

    async confirm() {
        await call('confirm', { body: { challengeId: this.request.challengeId, code: this.digits } });
        forgetCodeRequest();
        this.send('member-changed', { recentlyAuthenticated: true });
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
            await this.end(error.code === 'login_code_ended' ? 'expired' : 'used-up');
        } else if (this.member && error.status === 401) {
            this.send('session-ended');
        } else if (error.status === 429) {
            this.message = t('code.too_many_tries', { time: timeAfter(error.retryAfter) });
        } else {
            this.message = failureText(error);
        }
    }

    async end(ending) {
        this.ending = ending;
        this.message = t(ENDINGS[ending]);
        await this.focusNextStep();
    }

    /** The button that was tapped is gone, so the focus moves to the field of a code that works, or else what is in its place. */
    async focusNextStep() {
        await this.updateComplete;
        this.querySelector(this.ending ? 'form > .button, .screen-actions > a' : '#code').focus();
    }

    async sendNewCode() {
        if (await this.sendCode()) {
            this.reset();
            await this.updateComplete;
            this.querySelector('#code').focus();
        }
    }

    /** Whether the request for a mail was accepted. After a refusal an earlier code still works, so its field stays. */
    async sendCode() {
        if (this.isSending) {
            return false;
        }
        this.isSending = true;
        try {
            await requestCode(this.email, this.member ? location.hash.slice(1) : this.request.returnTo);
            this.request = codeRequest();
            return true;
        } catch (error) {
            if (error.status === 429) {
                await this.showWait(error.retryAfter);
            } else {
                this.message = failureText(error);
            }
            return false;
        } finally {
            this.isSending = false;
        }
    }

    async showWait(seconds) {
        this.waitUntil = Date.now() + seconds * 1000;
        // Without a request no code can work, so the field closes.
        if (!this.request) {
            this.ending = 'expired';
        }
        const text = this.ending && this.offersPassword ? 'code.too_many_requests' : 'confirm.too_many_requests';
        this.message = t(text, { time: timeAfter(seconds) });
        await this.focusNextStep();
    }
}
customElements.define('bp-login-code', LoginCode);
