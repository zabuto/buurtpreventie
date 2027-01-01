import { html, nothing } from '../../vendor/lit-core.min.js';
import { call } from '../api.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { errorMessage, failureText } from '../components/message.js';
import { timeAfter } from '../dates.js';
import { t } from '../i18n.js';
import { paragraphsOf } from '../paragraphs.js';
import { replacePage } from '../router.js';
import { remembersDevice } from '../session.js';

/** The page to choose a password on. It takes the place of the address with the secret. */
const AFTER_LOGIN = '/welcome';

/**
 * The page behind the link in an invitation. The `secret` works once, so it goes to the API with the button and not
 * when the page opens. With a `member` the button ends their session, so the page says who is logged in and what the
 * button does. Sends "signed-in", or "invitation-ended" with the reason.
 */
class Welcome extends Screen {
    static get properties() {
        return { ...super.properties, secret: { type: String }, message: { state: true } };
    }

    constructor() {
        super();
        this.message = '';
        this.isSending = false;
    }

    get pageTitle() {
        return t('page.welcome');
    }

    render() {
        return html`
            <div class="screen screen-welcome">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                ${paragraphsOf(this.config.welcomeText).map(({ language, text }) => html`<p class="as-written" lang=${language}>${text}</p>`)}
                <p class="message">${t('welcome.invitation')}</p>
                <p class="tip">${icon('phone')}<span>${t('welcome.tip')}</span></p>
                <div class="screen-actions">
                    ${this.message ? errorMessage('welcome-error', this.message) : nothing}
                    ${this.member ? this.renderSwitch() : html`
                        <button class="button" type="button" @click=${this.logIn}>${t('login.submit')}</button>
                    `}
                </div>
            </div>
        `;
    }

    renderSwitch() {
        const { displayName: name, email } = this.member;

        return html`
            <p class="message">${t('welcome.logged_in', { name, email })}</p>
            <a class="button" href="#/">${t('password.not_now')}</a>
            <button class="button button-outline" type="button" @click=${this.logIn}>${t('welcome.switch')}</button>
        `;
    }

    /** After a login that worked the button stays closed: a second request would find the invitation used. */
    async logIn() {
        if (this.isSending) {
            return;
        }
        this.isSending = true;
        this.message = '';
        try {
            await call('acceptInvitation', { body: { secret: this.secret, rememberMe: remembersDevice() } });
        } catch (error) {
            this.isSending = false;
            this.showFailure(error);
            return;
        }
        replacePage(AFTER_LOGIN);
        this.send('signed-in', { returnTo: AFTER_LOGIN });
    }

    showFailure(error) {
        if (error.code === 'invitation_ended') {
            this.send('invitation-ended', { text: error.problem.title });
        } else if (error.status === 429) {
            this.message = t('welcome.too_many_tries', { time: timeAfter(error.retryAfter) });
        } else {
            this.message = failureText(error);
        }
    }
}
customElements.define('bp-welcome', Welcome);
