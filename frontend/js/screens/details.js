import { html, nothing } from '../../vendor/lit-core.min.js';
import { call, NoConnection } from '../api.js';
import { askForCode } from '../components/confirmation.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { failureText, fieldError } from '../components/message.js';
import { t } from '../i18n.js';
import { initials } from '../initials.js';

const ROLES = { walker: 'role.walker', coordinator: 'role.coordinator', analyst: 'role.analyst', admin: 'role.admin' };

/** As the API keeps a text: without spaces around it, and null when nothing is left. */
function tidy(text) {
    return text.trim() || null;
}

/**
 * What the app knows about the member: the part an admin keeps, and the phone number and address the member keeps, with
 * whether other walkers see those. Sends "member-changed" and "notice" once saved, "attempt", "problem" or
 * "session-ended".
 */
class Details extends Screen {
    static get properties() {
        return { ...super.properties, filledIn: { state: true }, fieldErrors: { state: true } };
    }

    constructor() {
        super();
        this.fieldErrors = {};
        this.isSaving = false;
    }

    connectedCallback() {
        super.connectedCallback();
        const { phone, address, consentContactShare } = this.member;
        this.filledIn = { phone, address, consentContactShare };
    }

    get pageTitle() {
        return t('page.details');
    }

    render() {
        return html`
            <div class="screen screen-details">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                ${this.renderKeptByAdmin()}
                <form class="details-form" novalidate @submit=${this.save} @input=${this.readForm}>
                    ${this.renderField('phone', t('details.phone'), { type: 'tel', autocomplete: 'tel' })}
                    ${this.renderField('address', t('details.address'), { type: 'text', autocomplete: 'address-line1' })}
                    ${this.renderConsent()}
                    <button class="button" type="submit">${t('details.save')}</button>
                </form>
                <ul class="rows rows-main" role="list">
                    <li><a class="row" href="#/account/details/password" @click=${askForCode}><span>${t('page.new_password')}</span>${icon('chevron')}</a></li>
                    <li><a class="row" href="#/account/details/download"><span>${t('page.download')}</span>${icon('chevron')}</a></li>
                </ul>
            </div>
        `;
    }

    renderKeptByAdmin() {
        const { name, email, roles, certified } = this.member;

        return html`
            <div class="kept-by-admin">
                <dl>
                    <div><dt>${t('details.name')}</dt><dd>${name}</dd></div>
                    <div><dt>${t('login.email')}</dt><dd>${email}</dd></div>
                    <div class="half"><dt>${t('details.role')}</dt><dd>${roles.map((role) => t(ROLES[role])).join(', ') || t('role.none')}</dd></div>
                    <div class="half"><dt>${t('details.certificate')}</dt><dd>${t(certified ? 'details.yes' : 'details.no')}</dd></div>
                </dl>
                <p class="details-note">${t('details.kept_by_admin')}</p>
            </div>
        `;
    }

    renderField(name, label, { type, autocomplete }) {
        const error = this.fieldErrors[name];

        return html`
            <div class="field">
                <label for=${name}>${label}</label>
                <input id=${name} type=${type} autocomplete=${autocomplete} .value=${this.member[name] || ''}
                    aria-invalid=${error ? 'true' : nothing} aria-describedby=${error ? `${name}-error` : nothing}>
                ${error ? fieldError(`${name}-error`, error) : nothing}
            </div>
        `;
    }

    renderConsent() {
        return html`
            <div class="consent">
                <div class="check">
                    <input id="consent" type="checkbox" .checked=${this.member.consentContactShare} aria-describedby="consent-hint">
                    <span class="check-box" aria-hidden="true">${icon('tick')}</span>
                    <div>
                        <label for="consent">${t('details.consent')}</label>
                        <p class="details-note" id="consent-hint">${t('details.consent_hint')}</p>
                    </div>
                </div>
                ${this.renderPreview()}
                <p class="details-note">${t('details.others')}</p>
            </div>
        `;
    }

    /** Follows the form, so a walker sees what a choice does before saving it. */
    renderPreview() {
        const { displayName } = this.member;
        const { phone, address, consentContactShare } = this.filledIn;

        return html`
            <section class="preview" aria-labelledby="preview">
                <h2 id="preview">${t('details.preview')}</h2>
                <div class="preview-walker">
                    <span class="preview-initials" aria-hidden="true">${initials(displayName)}</span>
                    <div>
                        <p class="lead">${displayName}</p>
                        ${consentContactShare && phone ? html`<p>${t('details.preview_phone', { phone })}</p>` : nothing}
                        ${consentContactShare && address ? html`<p>${t('details.preview_address', { address })}</p>` : nothing}
                    </div>
                </div>
            </section>
        `;
    }

    readForm() {
        this.filledIn = {
            phone: tidy(this.querySelector('#phone').value.replace(/\s+/g, ' ')),
            address: tidy(this.querySelector('#address').value),
            consentContactShare: this.querySelector('#consent').checked,
        };
    }

    /** What stays as it was stays out of the request, so it cannot undo a change from another device. */
    get changes() {
        return Object.fromEntries(Object.entries(this.filledIn).filter(([field, value]) => value !== this.member[field]));
    }

    async save(event) {
        event.preventDefault();
        if (this.isSaving) {
            return;
        }
        this.isSaving = true;
        this.fieldErrors = {};
        this.send('attempt');
        const { changes } = this;
        try {
            await call('changeMe', { body: changes });
            this.send('member-changed', changes);
            this.send('notice', { text: t('details.saved') });
        } catch (error) {
            await this.showFailure(error);
        } finally {
            this.isSaving = false;
        }
    }

    async showFailure(error) {
        if (error.status === 401) {
            this.send('session-ended');
        } else if (error.code === 'invalid_phone_number') {
            await this.showFieldErrors({ phone: error.problem.title });
        } else if (error.code === 'invalid_input') {
            await this.showFieldErrors(Object.fromEntries(error.violations.map(({ field, message }) => [field, message])));
        } else {
            this.send('problem', { text: failureText(error), isOffline: error instanceof NoConnection });
        }
    }

    /** Shows the errors at their fields and moves the focus to the first of them. */
    async showFieldErrors(errors) {
        this.fieldErrors = errors;
        await this.updateComplete;
        const first = this.querySelector('[aria-invalid]');
        if (first) {
            first.focus();
        }
    }
}
customElements.define('bp-details', Details);
