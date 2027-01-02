import { html, nothing } from '../../vendor/lit-core.min.js';
import { call, NoConnection } from '../api.js';
import { Confirmation } from '../components/confirmation.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { failureText, fieldError, showFieldErrors } from '../components/message.js';
import { dayOf, daysAfter, formatDate, startOf } from '../dates.js';
import { t } from '../i18n.js';
import { describeScopes } from '../scopes.js';

/** An integration that its member forgets stops by itself after a quarter of a year. */
const DEFAULT_LIFETIME_IN_DAYS = 90;

/** As the API limits it. */
const LONGEST_LIFETIME_IN_DAYS = 365;

const LONGEST_NAME = 100;

/** Of "2027-02-14". A date field also takes a year of five or six digits. */
const DATE_TEXT_LENGTH = 10;

const READ_ONLY = ['read'];
const READ_AND_CHANGE = ['read', 'write'];

/**
 * A new integration, in three steps on one address: a code from the mail unless the member is recent, the form, and the
 * secret of what was made. Only this component holds the secret, and only until the member leaves the page. Sends
 * "attempt", "notice", "problem" or "session-ended".
 */
class NewIntegration extends Screen {
    static get properties() {
        return {
            ...super.properties,
            filledIn: { state: true },
            fieldErrors: { state: true },
            created: { state: true },
        };
    }

    constructor() {
        super();
        this.isSending = false;
        this.confirmation = new Confirmation(this);
        this.startAnew = this.startAnew.bind(this);
        this.startAnew();
    }

    /**
     * An empty form, without the secret. A browser may keep a page it leaves in memory and show it as it was, so the page
     * starts anew when that happens; switching to another app does not count.
     */
    startAnew() {
        this.filledIn = { name: '', scopes: READ_ONLY, expiresOn: daysAfter(dayOf(new Date()), DEFAULT_LIFETIME_IN_DAYS) };
        this.fieldErrors = {};
        this.created = null;
    }

    connectedCallback() {
        super.connectedCallback();
        window.addEventListener('pagehide', this.startAnew);
    }

    disconnectedCallback() {
        window.removeEventListener('pagehide', this.startAnew);
        super.disconnectedCallback();
    }

    get pageTitle() {
        return this.created ? this.created.name : t('page.new_integration');
    }

    render() {
        if (this.created) {
            return this.renderCreated();
        }
        if (this.confirmation.isReady && !this.confirmation.isNeeded) {
            return this.renderForm();
        }

        return this.renderConfirmation();
    }

    renderConfirmation() {
        return html`
            <form class="screen screen-integration screen-modal" novalidate @submit=${this.confirm}>
                <h1 tabindex="-1">${this.pageTitle}</h1>
                ${this.confirmation.isReady ? html`
                    ${this.confirmation.renderCode()}
                    <div class="screen-actions">
                        <button class="button" type="submit">${t('integration.confirm')}</button>
                        ${this.confirmation.renderNotReceived()}
                        ${this.confirmation.renderNewCode()}
                    </div>
                ` : html`<p class="hint">${t('confirm.loading')}</p>`}
            </form>
        `;
    }

    renderForm() {
        const { name, expiresOn } = this.filledIn;
        const { name: nameError, expiresAt: dayError } = this.fieldErrors;
        const today = dayOf(new Date());

        return html`
            <form class="screen screen-integration" novalidate @submit=${this.create}>
                <h1 tabindex="-1">${this.pageTitle}</h1>
                <div class="field">
                    <label for="name">${t('integration.name')}</label>
                    <input id="name" type="text" autocomplete="off" maxlength=${LONGEST_NAME} placeholder=${t('integration.name_example')}
                        .value=${name} aria-invalid=${nameError ? 'true' : nothing} aria-describedby=${nameError ? 'name-error' : nothing}>
                    ${nameError ? fieldError('name-error', nameError) : nothing}
                </div>
                <fieldset class="options">
                    <legend>${t('integration.scopes')}</legend>
                    ${this.renderOption('read-only', READ_ONLY)}
                    ${this.renderOption('read-and-change', READ_AND_CHANGE)}
                </fieldset>
                <div class="field">
                    <label for="expiresAt">${t('integration.until')}</label>
                    <input id="expiresAt" type="date" min=${daysAfter(today, 1)} max=${daysAfter(today, LONGEST_LIFETIME_IN_DAYS)}
                        .value=${expiresOn} aria-invalid=${dayError ? 'true' : nothing}
                        aria-describedby=${dayError ? 'expiresAt-error' : 'expiresAt-hint'}>
                    ${dayError ? fieldError('expiresAt-error', dayError) : html`<p class="hint" id="expiresAt-hint">${t('integration.until_hint')}</p>`}
                </div>
                <div class="screen-actions">
                    <button class="button" type="submit">${t('integration.create')}</button>
                </div>
            </form>
        `;
    }

    renderOption(id, scopes) {
        return html`
            <div class="option">
                <input id=${id} type="radio" name="scopes" .checked=${this.filledIn.scopes === scopes}>
                <label for=${id}>${describeScopes(scopes)}</label>
            </div>
        `;
    }

    /** A browser saves the value of a field with the open tabs, unless the field has `autocomplete="off"`. */
    renderCreated() {
        const { name, scopes, expiresAt, secret } = this.created;

        return html`
            <div class="screen screen-integration">
                <h1 tabindex="-1">${name}</h1>
                <p class="tile-detail integration-terms">${describeScopes(scopes)} · ${t('integration.works_until', { date: formatDate(expiresAt) })}</p>
                <p class="message message-ok">${icon('tick')}<span><strong>${t('integration.created')}</strong> ${t('integration.mail')}</span></p>
                <p class="message message-warning">${icon('warning')}<span>${t('integration.once')}</span></p>
                <div class="field">
                    <label for="secret">${t('integration.code')}</label>
                    <input class="secret" id="secret" type="text" readonly autocomplete="off" spellcheck="false" .value=${secret}>
                </div>
                <button class="button button-with-icon" type="button" @click=${this.copy}>${icon('copy')}${t('integration.copy')}</button>
                <p class="hint">${t('integration.keep_secret')}</p>
                <div class="screen-actions">
                    <a class="button button-outline" href="#/account/integrations">${t('integration.done')}</a>
                </div>
            </div>
        `;
    }

    async confirm(event) {
        event.preventDefault();
        await this.once(async () => {
            if (this.confirmation.isReady && await this.confirmation.confirm()) {
                await this.focusHeading();
            }
        });
    }

    async create(event) {
        event.preventDefault();
        await this.once(async () => {
            this.readForm();
            const unusable = this.unusableFields();
            if (Object.keys(unusable).length > 0) {
                await showFieldErrors(this, unusable);
                return;
            }
            await this.sendForm();
        });
    }

    /** However often a button is tapped, its request goes out once. */
    async once(send) {
        if (this.isSending) {
            return;
        }
        this.isSending = true;
        this.fieldErrors = {};
        this.send('attempt');
        try {
            await send();
        } finally {
            this.isSending = false;
        }
    }

    /** Kept outside the fields too, as those are gone while the page asks for a code. */
    readForm() {
        this.filledIn = {
            name: this.querySelector('#name').value.trim(),
            scopes: this.querySelector('#read-only').checked ? READ_ONLY : READ_AND_CHANGE,
            expiresOn: this.querySelector('#expiresAt').value,
        };
    }

    /** What the API cannot be asked: a field without a value, or a day that is no date to JavaScript. */
    unusableFields() {
        const { name, expiresOn } = this.filledIn;

        return {
            ...(name ? {} : { name: t('integration.name_missing') }),
            ...(expiresOn ? {} : { expiresAt: t('integration.until_missing') }),
            ...(expiresOn.length > DATE_TEXT_LENGTH ? { expiresAt: t('integration.until_hint') } : {}),
        };
    }

    async sendForm() {
        const { name, scopes, expiresOn } = this.filledIn;
        const terms = { name, scopes, expiresAt: startOf(expiresOn) };
        try {
            const { token } = await call('createIntegration', { body: terms });
            this.created = { ...terms, secret: token };
        } catch (error) {
            await this.showFailure(error);
            return;
        }
        await this.focusHeading();
    }

    async showFailure(error) {
        if (error.status === 401) {
            this.send('session-ended');
        } else if (error.code === 'invalid_token_expiry') {
            await showFieldErrors(this, { expiresAt: error.problem.title });
        } else if (error.code === 'name_holds_secret') {
            await showFieldErrors(this, { name: error.problem.title });
        } else if (error.code === 'invalid_input') {
            await showFieldErrors(this, Object.fromEntries(error.violations.map(({ field, message }) => [field, message])));
        } else if (error.code === 'reauthentication_required') {
            await this.requireCode();
        } else if (error.code === 'api_tokens_disabled') {
            this.send('problem', { text: t('integrations.switched_off') });
        } else {
            this.send('problem', { text: failureText(error), isOffline: error instanceof NoConnection });
        }
    }

    /** The form makes way for the code, and gets the focus nowhere when no code could be sent. */
    async requireCode() {
        await this.confirmation.require();
        if (!this.contains(document.activeElement)) {
            await this.focusHeading();
        }
    }

    /** The address stays the same from step to step, and the button that was tapped is gone. */
    async focusHeading() {
        await this.updateComplete;
        const heading = this.querySelector('h1');
        if (heading) {
            heading.focus();
        }
    }

    /** A browser may refuse, such as without HTTPS. With the code selected, a member copies it in one step. */
    async copy() {
        this.send('attempt');
        try {
            await navigator.clipboard.writeText(this.created.secret);
            this.send('notice', { text: t('integration.copied') });
        } catch {
            const field = this.querySelector('#secret');
            field.focus();
            field.select();
            this.send('problem', { text: t('integration.not_copied') });
        }
    }
}
customElements.define('bp-new-integration', NewIntegration);
