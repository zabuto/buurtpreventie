import { html, nothing } from '../../vendor/lit-core.min.js';
import { call, NoConnection } from '../api.js';
import { timeAfter } from '../dates.js';
import { t } from '../i18n.js';
import { codeRequest, forgetCodeRequest, requestCode } from '../session.js';
import { CODE_LENGTH, codeField, newCodeButton, readDigits } from './code-field.js';
import { failureText, fieldError, focusOnError } from './message.js';

let isCodeWanted = false;

/**
 * For the tap on a link to a page with a `Confirmation`: the mail with the code leaves with that tap. Opening the page in
 * another way, such as from a link on another site, sends none, as an address gets only three an hour. A tap with a key
 * that opens a new tab leaves this page where it is.
 */
export function markCodeWanted({ ctrlKey, metaKey, shiftKey } = {}) {
    isCodeWanted = !(ctrlKey || metaKey || shiftKey);
}

/** Whether the page that opens was asked for with such a tap. It counts for one page. */
export function takeCodeWanted() {
    const wasWanted = isCodeWanted;
    isCodeWanted = false;

    return wasWanted;
}

/**
 * The part of a page that asks for a code from the mail before a sensitive action, unless the member logged in or
 * confirmed in the last fifteen minutes. The page renders the parts where they belong once `isReady`, and goes on when
 * `confirm()` gives true. What is wrong with the code shows at the code, any other failure as a "problem".
 */
export class Confirmation {
    constructor(host) {
        this.host = host;
        this.isReady = false;
        this.isNeeded = true;
        this.isSending = false;
        this.reset();
        host.addController(this);
    }

    reset() {
        this.digits = '';
        this.error = '';
        this.isEnded = false;
    }

    hostConnected() {
        this.ticking = setInterval(() => this.host.requestUpdate(), 1000);
        this.open();
    }

    hostDisconnected() {
        clearInterval(this.ticking);
    }

    async open() {
        this.isNeeded = !this.host.member.recentlyAuthenticated;
        if (takeCodeWanted()) {
            try {
                await this.prepare();
            } catch (error) {
                this.showOpenFailure(error);
                return;
            }
        }
        await this.showReady();
    }

    /** The page may replace the heading that has the focus with that of its next step, which then takes the focus over. */
    async showReady() {
        const hadFocus = this.host.contains(document.activeElement);
        this.isReady = true;
        this.host.requestUpdate();
        await this.host.updateComplete;
        if (hadFocus && !this.host.contains(document.activeElement)) {
            await this.focus('h1');
        }
    }

    /** The member in the app dates from the start of the visit, so whether they are recent is asked anew. */
    async prepare() {
        const { recentlyAuthenticated } = await call('me');
        this.setNeeded(!recentlyAuthenticated);
        // A page that was cancelled meanwhile sends no mail.
        if (this.isNeeded && this.host.isConnected) {
            await this.sendCode();
        }
    }

    /** The app around the page follows whether the member is recent too, for a page that is modal until then. */
    setNeeded(isNeeded) {
        this.isNeeded = isNeeded;
        this.host.send('member-changed', { recentlyAuthenticated: !isNeeded });
        this.host.requestUpdate();
    }

    showOpenFailure(error) {
        if (!this.host.isConnected) {
            return;
        }
        if (error.status === 401) {
            this.host.send('session-ended');
        } else {
            this.host.send('failure', { error });
        }
    }

    /** What the mail is for, and the field for its code. Without a code on its way the text tells how to get one. */
    renderCode() {
        if (!this.isNeeded) {
            return nothing;
        }
        const [before, after] = t(this.isSending || codeRequest() ? 'confirm.sent' : 'confirm.not_sent').split('{email}');

        return html`
            <p>${before}<strong>${this.host.member.email}</strong>${after}</p>
            <div class="field">
                ${codeField({
                    digits: this.digits,
                    isInvalid: this.error !== '',
                    isEnded: this.isEnded,
                    descriptionId: this.error ? 'code-error' : 'code-hint',
                    onInput: (event) => this.changeDigits(event),
                })}
                ${this.error ? fieldError('code-error', this.error) : html`<p class="hint" id="code-hint">${t('code.hint')}</p>`}
            </div>
        `;
    }

    renderNotReceived() {
        return this.isNeeded ? html`<p class="hint">${t('code.not_received')}</p>` : nothing;
    }

    renderNewCode() {
        const { requestedAt } = codeRequest() || {};

        return this.isNeeded
            ? newCodeButton({ requestedAt, descriptionId: this.isEnded ? 'code-error' : nothing, onSend: () => this.sendNewCode() })
            : nothing;
    }

    changeDigits(event) {
        this.digits = readDigits(event.target);
        this.error = '';
        this.host.requestUpdate();
    }

    /** Whether the member is confirmed. A code works once, so after it the page asks for none for fifteen minutes. */
    async confirm() {
        if (!this.isNeeded) {
            return true;
        }
        const request = codeRequest();
        if (!request) {
            await this.end();
            return false;
        }
        if (this.digits.length < CODE_LENGTH) {
            await this.showError(t('code.incomplete'));
            return false;
        }

        try {
            await call('confirm', { body: { challengeId: request.challengeId, code: this.digits } });
        } catch (error) {
            await this.showFailure(error);
            return false;
        }
        forgetCodeRequest();
        this.reset();
        this.setNeeded(false);

        return true;
    }

    /** A wrong code is a 401 too, so the reason comes before the status. */
    async showFailure(error) {
        const attemptsLeft = error.problem && error.problem.attemptsLeft;
        if (error.code === 'login_code_wrong' && attemptsLeft > 0) {
            await this.showError(t('confirm.wrong', { count: attemptsLeft }));
        } else if (error.code === 'login_code_wrong' || error.code === 'login_code_ended') {
            await this.end();
        } else if (error.status === 401) {
            this.host.send('session-ended');
        } else if (error.status === 429) {
            this.host.send('problem', { text: t('code.too_many_tries', { time: timeAfter(error.retryAfter) }) });
        } else {
            this.host.send('problem', { text: failureText(error), isOffline: error instanceof NoConnection });
        }
    }

    async showError(text) {
        this.error = text;
        await this.focus('#code');
    }

    /** Only a new code helps, so the focus goes to the button that sends one. */
    async end() {
        forgetCodeRequest();
        this.reset();
        this.isEnded = true;
        this.error = t('confirm.ended');
        await this.focus('#new-code');
    }

    /** For a page that finds the fifteen minutes over: sends a code and asks for it, unless the page was cancelled. */
    async require() {
        this.setNeeded(true);
        if (this.host.isConnected && await this.sendCode()) {
            this.host.send('problem', { text: t('confirm.too_late') });
            await this.focus('#code');
        }
    }

    async sendNewCode() {
        this.host.send('attempt');
        if (await this.sendCode()) {
            await this.focus('#code');
        }
    }

    /** Whether the mail is on its way. After a refusal an earlier code still works, so the field keeps what is in it. */
    async sendCode() {
        if (this.isSending) {
            return false;
        }
        this.isSending = true;
        try {
            await requestCode(this.host.member.email, location.hash.slice(1));
            this.reset();
            return true;
        } catch (error) {
            this.showSendFailure(error);
            return false;
        } finally {
            this.isSending = false;
            this.host.requestUpdate();
        }
    }

    /** Nobody waits for the code of a page that was cancelled. */
    showSendFailure(error) {
        if (!this.host.isConnected) {
            return;
        }
        const isLimit = error.status === 429;
        const text = isLimit ? t('confirm.too_many_requests', { time: timeAfter(error.retryAfter) }) : failureText(error);
        this.host.send('problem', { text, isOffline: error instanceof NoConnection });
    }

    async focus(selector) {
        this.host.requestUpdate();
        await this.host.updateComplete;
        const element = this.host.querySelector(selector);
        if (element) {
            focusOnError(element);
        }
    }
}
